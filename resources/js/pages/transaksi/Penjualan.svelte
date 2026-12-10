<script>
  import { router } from '@inertiajs/svelte';
  import DashboardLayout from '@/layouts/DashboardLayout.svelte';
  import NotaDetailModal from '@/components/NotaDetailModal.svelte';

  export let penjualans = [];
  export let detailPenjualans = [];
  export let availableBarangs = []; // sudah difilter stok > 0 & dihitung harga jual dari fn_hitung_harga_jual
  export let margins = [];
  export let users = [];

  let idmargin = margins[0]?.idmargin_penjualan ?? '';
  let iduser = users[0]?.iduser ?? '';
  let selectedIdbarang = availableBarangs[0]?.idbarang ?? '';
  let qtyInput = 1;
  let cart = [];
  let errorMsg = '';

  let notaOpen = false;
  let selectedHeader = null;

  $: activeMarginPersen = Number(
    margins.find((m) => Number(m.idmargin_penjualan) === Number(idmargin))?.persen ?? 0
  );

  // Jika harga_jual sudah dikirim dari backend via fn_hitung_harga_jual, pakai itu;
  // jika belum, hitung selaras formula ROUND(harga + harga * persen / 100)
  function getHargaJualBarang(barang) {
    if (barang?.harga_jual !== undefined && barang?.harga_jual !== null) {
      return Number(barang.harga_jual);
    }
    const dasar = Number(barang?.harga ?? 0);
    return Math.round(dasar + dasar * (activeMarginPersen / 100));
  }

  function addToCart() {
    errorMsg = '';
    const barang = availableBarangs.find((b) => Number(b.idbarang) === Number(selectedIdbarang));
    if (!barang) {
      errorMsg = 'Pilih barang yang memiliki stok tersedia.';
      return;
    }

    const stokTersedia = Number(barang.stock ?? 0);
    const qty = Number(qtyInput || 0);
    if (qty <= 0) {
      errorMsg = 'Jumlah beli minimal 1.';
      return;
    }

    const existingIdx = cart.findIndex((c) => Number(c.idbarang) === Number(barang.idbarang));
    const currentInCart = existingIdx >= 0 ? Number(cart[existingIdx].qty) : 0;

    if (currentInCart + qty > stokTersedia) {
      errorMsg = `Stok "${barang.nama}" tersisa ${stokTersedia} unit.`;
      return;
    }

    const hargaSatuan = getHargaJualBarang(barang);
    if (existingIdx >= 0) {
      cart[existingIdx].qty = currentInCart + qty;
      cart[existingIdx].harga_satuan = hargaSatuan;
      cart = [...cart];
    } else {
      cart = [
        ...cart,
        {
          idbarang: Number(barang.idbarang),
          nama_barang: barang.nama,
          nama_satuan: barang.nama_satuan ?? '-',
          max_stock: stokTersedia,
          qty,
          harga_satuan: hargaSatuan
        }
      ];
    }
    qtyInput = 1;
  }

  function removeCartItem(idx) {
    cart = cart.filter((_, i) => i !== idx);
  }

  $: subtotal = cart.reduce((s, item) => s + Number(item.qty) * Number(item.harga_satuan), 0);
  $: ppn = Math.round(subtotal * 0.11);
  $: grandTotal = subtotal + ppn;

  function checkout() {
    errorMsg = '';
    if (!iduser || !idmargin) {
      errorMsg = 'Pilih user kasir dan margin penjualan.';
      return;
    }
    if (cart.length === 0) {
      errorMsg = 'Keranjang penjualan masih kosong.';
      return;
    }

    router.post('/transaksi/penjualan', {
      iduser: Number(iduser),
      idmargin_penjualan: Number(idmargin),
      items: cart.map((c) => ({
        idbarang: Number(c.idbarang),
        qty: Number(c.qty),
        harga_satuan: Number(c.harga_satuan)
      }))
    }, {
      onSuccess: () => {
        cart = [];
      },
      onError: (errs) => {
        errorMsg = Object.values(errs).flat().join(' ') || 'Gagal memproses penjualan.';
      }
    });
  }

  function openNota(row) {
    selectedHeader = row;
    notaOpen = true;
  }

  $: selectedItems = selectedHeader
    ? detailPenjualans
        .filter((d) => Number(d.idpenjualan) === Number(selectedHeader.idpenjualan))
        .map((d) => ({
          nama_barang: d.nama_barang ?? d.nama,
          nama_satuan: d.nama_satuan,
          qty: d.jumlah ?? d.qty,
          harga_satuan: d.harga_satuan,
          subtotal: d.sub_total ?? Number(d.jumlah ?? d.qty ?? 0) * Number(d.harga_satuan ?? 0)
        }))
    : [];

  function formatRp(v) {
    return `Rp ${Number(v || 0).toLocaleString('id-ID')}`;
  }
</script>

<DashboardLayout title="Kasir Penjualan">
  <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
    <!-- Form Kasir Ringkas -->
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-6">
      <h2 class="text-base font-semibold text-slate-900">Kasir Penjualan</h2>
      <p class="mt-0.5 text-xs text-slate-500">Hanya barang dengan stok &gt; 0 yang ditampilkan. Harga &amp; PPN 11% selaras Function DB.</p>

      {#if errorMsg}
        <div class="mt-3 rounded-lg border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700">{errorMsg}</div>
      {/if}

      <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
        <div>
          <label class="block text-xs font-medium text-slate-700">Kasir / User</label>
          <select bind:value={iduser} class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            {#each users as u}
              <option value={u.iduser}>{u.username}</option>
            {/each}
          </select>
        </div>
        <div>
          <label class="block text-xs font-medium text-slate-700">Margin Penjualan</label>
          <select bind:value={idmargin} class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            {#each margins as m}
              <option value={m.idmargin_penjualan}>{m.persen}% {Number(m.status) === 1 ? '(Aktif)' : ''}</option>
            {/each}
          </select>
        </div>
      </div>

      <div class="mt-4 flex flex-col gap-2 sm:flex-row sm:items-end">
        <div class="flex-1">
          <label class="block text-xs font-medium text-slate-700">Pilih Barang (Stok &gt; 0)</label>
          <select bind:value={selectedIdbarang} class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            {#if availableBarangs.length === 0}
              <option value="">Tidak ada barang dengan stok tersedia</option>
            {:else}
              {#each availableBarangs as b}
                <option value={b.idbarang}>
                  {b.nama} — Stok: {b.stock} ({formatRp(getHargaJualBarang(b))})
                </option>
              {/each}
            {/if}
          </select>
        </div>
        <div class="w-24">
          <label class="block text-xs font-medium text-slate-700">Qty</label>
          <input type="number" min="1" bind:value={qtyInput} class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
        </div>
        <button
          type="button"
          on:click={addToCart}
          class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800"
        >
          + Tambah
        </button>
      </div>

      <!-- Keranjang -->
      <div class="mt-4 overflow-x-auto rounded-lg border border-slate-200">
        <table class="min-w-full divide-y divide-slate-200 text-xs">
          <thead class="bg-slate-50 font-semibold text-slate-600 uppercase">
            <tr>
              <th class="px-3 py-2 text-left">Barang</th>
              <th class="px-3 py-2 text-center">Qty</th>
              <th class="px-3 py-2 text-right">Harga</th>
              <th class="px-3 py-2 text-right">Subtotal</th>
              <th class="px-2 py-2"></th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            {#if cart.length === 0}
              <tr>
                <td colspan="5" class="px-3 py-5 text-center text-slate-400">Belum ada item di transaksi.</td>
              </tr>
            {:else}
              {#each cart as item, i}
                <tr>
                  <td class="px-3 py-2 font-medium text-slate-800">{item.nama_barang}</td>
                  <td class="px-3 py-2 text-center">{item.qty}</td>
                  <td class="px-3 py-2 text-right">{formatRp(item.harga_satuan)}</td>
                  <td class="px-3 py-2 text-right font-medium">{formatRp(item.qty * item.harga_satuan)}</td>
                  <td class="px-2 py-2 text-right">
                    <button type="button" on:click={() => removeCartItem(i)} class="text-rose-600">✕</button>
                  </td>
                </tr>
              {/each}
            {/if}
          </tbody>
        </table>
      </div>

      <!-- Ringkasan Kasir -->
      <div class="mt-4 space-y-1 rounded-lg bg-slate-50 p-3.5 text-sm">
        <div class="flex justify-between text-slate-600"><span>Subtotal</span><span>{formatRp(subtotal)}</span></div>
        <div class="flex justify-between text-slate-600"><span>PPN (11%)</span><span>{formatRp(ppn)}</span></div>
        <div class="flex justify-between border-t border-slate-200 pt-2 text-base font-bold text-slate-900">
          <span>Total Bayar</span><span>{formatRp(grandTotal)}</span>
        </div>
      </div>

      <button
        type="button"
        on:click={checkout}
        class="mt-4 w-full rounded-lg bg-emerald-600 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700"
      >
        Simpan Transaksi Penjualan
      </button>
    </div>

    <!-- Riwayat Penjualan -->
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-6">
      <h2 class="text-base font-semibold text-slate-900">Riwayat Penjualan</h2>
      <p class="mt-0.5 text-xs text-slate-500">Klik baris untuk membuka Nota Detail</p>

      <div class="mt-4 overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
          <thead class="bg-slate-50 text-xs font-semibold text-slate-600 uppercase">
            <tr>
              <th class="px-3 py-2.5 text-left">ID</th>
              <th class="px-3 py-2.5 text-left">Kasir</th>
              <th class="px-3 py-2.5 text-right">Total</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            {#each penjualans as sale}
              <tr on:click={() => openNota(sale)} class="cursor-pointer hover:bg-slate-50">
                <td class="px-3 py-2.5 font-medium text-slate-800">#{sale.idpenjualan}</td>
                <td class="px-3 py-2.5 text-slate-700">{sale.username ?? '-'}</td>
                <td class="px-3 py-2.5 text-right font-semibold text-slate-900">{formatRp(sale.total_nilai)}</td>
              </tr>
            {/each}
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <NotaDetailModal
    open={notaOpen}
    title="Nota Detail Penjualan"
    codeLabel="ID Penjualan"
    codeValue={selectedHeader ? `#${selectedHeader.idpenjualan}` : '-'}
    dateValue={selectedHeader?.created_at ?? '-'}
    partyLabel="Kasir / User"
    partyValue={selectedHeader?.username ?? '-'}
    extraInfo={[{ label: 'Margin', value: selectedHeader?.persen ? `${selectedHeader.persen}%` : '-' }]}
    items={selectedItems}
    summary={{
      subtotal: selectedHeader?.subtotal_nilai ?? 0,
      ppn: selectedHeader?.ppn ?? 0,
      total: selectedHeader?.total_nilai ?? 0
    }}
    onClose={() => (notaOpen = false)}
  />
</DashboardLayout>