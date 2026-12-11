<script>
  import { router } from '@inertiajs/svelte';
  import DashboardLayout from '@/layouts/DashboardLayout.svelte';
  import NotaDetailModal from '@/components/NotaDetailModal.svelte';

  export let pengadaans = [];
  export let detailPengadaans = [];
  export let vendors = [];
  export let users = [];
  export let barangs = [];

  let idvendor = vendors[0]?.idvendor ?? '';
  let iduser = users[0]?.iduser ?? '';
  let items = [{ idbarang: barangs[0]?.idbarang ?? '', qty: 1, harga_satuan: Number(barangs[0]?.harga ?? 0) }];
  let errorMsg = '';

  // Nota Detail state
  let notaOpen = false;
  let selectedHeader = null;

  function handleBarangChange(idx) {
    const found = barangs.find((b) => Number(b.idbarang) === Number(items[idx].idbarang));
    if (found) {
      items[idx].harga_satuan = Number(found.harga ?? 0);
      items = [...items];
    }
  }

  function addItem() {
    const first = barangs[0];
    items = [...items, { idbarang: first?.idbarang ?? '', qty: 1, harga_satuan: Number(first?.harga ?? 0) }];
  }

  function removeItem(idx) {
    if (items.length === 1) return;
    items = items.filter((_, i) => i !== idx);
  }

  $: subtotalPreview = items.reduce((sum, it) => sum + Number(it.qty || 0) * Number(it.harga_satuan || 0), 0);
  $: ppnPreview = Math.round(subtotalPreview * 0.11);
  $: totalPreview = subtotalPreview + ppnPreview;

  function submitPengadaan() {
    errorMsg = '';
    if (!idvendor || !iduser) {
      errorMsg = 'Pilih vendor dan user terlebih dahulu.';
      return;
    }
    const valid = items.every((it) => it.idbarang && Number(it.qty) > 0 && Number(it.harga_satuan) >= 0);
    if (!valid) {
      errorMsg = 'Pastikan semua item memiliki barang, qty > 0, dan harga valid.';
      return;
    }

    router.post('/transaksi/pengadaan', {
      idvendor: Number(idvendor),
      iduser: Number(iduser),
      items: items.map((it) => ({
        idbarang: Number(it.idbarang),
        qty: Number(it.qty),
        harga_satuan: Number(it.harga_satuan)
      }))
    }, {
      onError: (errs) => {
        errorMsg = Object.values(errs).flat().join(' ') || 'Gagal menyimpan pengadaan.';
      }
    });
  }

  function openNota(row) {
    selectedHeader = row;
    notaOpen = true;
  }

  $: selectedItems = selectedHeader
    ? detailPengadaans
        .filter((d) => Number(d.idpengadaan) === Number(selectedHeader.idpengadaan))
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

<DashboardLayout title="Transaksi Pengadaan">
  <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
    <!-- Form Input Pengadaan -->
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-5">
      <h2 class="text-base font-semibold text-slate-900">Buat Pengadaan Baru</h2>
      <p class="mt-0.5 text-xs text-slate-500">Disimpan melalui Stored Procedure `sp_insert_pengadaan` & `sp_insert_detail_pengadaan`</p>

      {#if errorMsg}
        <div class="mt-3 rounded-lg border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700">{errorMsg}</div>
      {/if}

      <form on:submit|preventDefault={submitPengadaan} class="mt-4 space-y-4">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
          <div>
            <label class="block text-xs font-medium text-slate-700">Vendor Aktif</label>
            <select bind:value={idvendor} class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
              {#each vendors as v}
                <option value={v.idvendor}>{v.nama_vendor}</option>
              {/each}
            </select>
          </div>
          <div>
            <label class="block text-xs font-medium text-slate-700">Petugas / User</label>
            <select bind:value={iduser} class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
              {#each users as u}
                <option value={u.iduser}>{u.username}</option>
              {/each}
            </select>
          </div>
        </div>

        <div class="space-y-2.5">
          <div class="flex items-center justify-between">
            <span class="text-xs font-semibold text-slate-700 uppercase">Item Barang</span>
            <button type="button" on:click={addItem} class="text-xs font-medium text-slate-900 underline">+ Tambah Item</button>
          </div>

          {#each items as item, idx}
            <div class="grid grid-cols-12 gap-2 rounded-lg border border-slate-200 p-2.5">
              <div class="col-span-6">
                <label class="block text-[11px] text-slate-500">Barang</label>
                <select
                  bind:value={item.idbarang}
                  on:change={() => handleBarangChange(idx)}
                  class="mt-0.5 w-full rounded border border-slate-300 bg-white px-2 py-1.5 text-xs"
                >
                  {#each barangs as b}
                    <option value={b.idbarang}>{b.nama}</option>
                  {/each}
                </select>
              </div>
              <div class="col-span-2">
                <label class="block text-[11px] text-slate-500">Qty</label>
                <input type="number" min="1" bind:value={item.qty} class="mt-0.5 w-full rounded border border-slate-300 px-2 py-1.5 text-xs" />
              </div>
              <div class="col-span-3">
                <label class="block text-[11px] text-slate-500">Harga</label>
                <input type="number" min="0" bind:value={item.harga_satuan} class="mt-0.5 w-full rounded border border-slate-300 px-2 py-1.5 text-xs" />
              </div>
              <div class="col-span-1 flex items-end justify-center">
                {#if items.length > 1}
                  <button type="button" on:click={() => removeItem(idx)} class="py-1.5 text-xs text-rose-600">✕</button>
                {/if}
              </div>
            </div>
          {/each}
        </div>

        <div class="space-y-1 rounded-lg bg-slate-50 p-3 text-xs">
          <div class="flex justify-between text-slate-600"><span>Subtotal</span><span>{formatRp(subtotalPreview)}</span></div>
          <div class="flex justify-between text-slate-600"><span>PPN (11%)</span><span>{formatRp(ppnPreview)}</span></div>
          <div class="flex justify-between border-t border-slate-200 pt-1.5 text-sm font-semibold text-slate-900">
            <span>Estimasi Total</span><span>{formatRp(totalPreview)}</span>
          </div>
        </div>

        <button type="submit" class="w-full rounded-lg bg-slate-900 py-2 text-sm font-medium text-white hover:bg-slate-800">
          Simpan Pengadaan
        </button>
      </form>
    </div>

    <!-- Riwayat Pengadaan (Klik untuk Nota Detail) -->
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-7">
      <div class="flex items-center justify-between">
        <div>
          <h2 class="text-base font-semibold text-slate-900">Riwayat Pengadaan</h2>
          <p class="mt-0.5 text-xs text-slate-500">Klik baris transaksi untuk membuka Nota Detail</p>
        </div>
      </div>

      <div class="mt-4 overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
          <thead class="bg-slate-50 text-xs font-semibold text-slate-600 uppercase">
            <tr>
              <th class="px-3 py-2.5 text-left">ID</th>
              <th class="px-3 py-2.5 text-left">Vendor</th>
              <th class="px-3 py-2.5 text-left">User</th>
              <th class="px-3 py-2.5 text-left">Status Penerimaan</th>
              <th class="px-3 py-2.5 text-right">Total</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            {#each pengadaans as p}
              <tr on:click={() => openNota(p)} class="cursor-pointer hover:bg-slate-50">
                <td class="px-3 py-2.5 font-medium text-slate-800">#{p.idpengadaan}</td>
                <td class="px-3 py-2.5 text-slate-700">{p.nama_vendor ?? '-'}</td>
                <td class="px-3 py-2.5 text-slate-700">{p.username ?? '-'}</td>
                <td class="px-3 py-2.5">
                  <div class="min-w-36">
                    <div class="mb-1 flex items-center justify-between gap-2">
                      <span class="text-xs font-medium {p.status_penerimaan === 'Selesai Diterima' ? 'text-emerald-700' : p.status_penerimaan === 'Diterima Sebagian' ? 'text-amber-700' : 'text-slate-600'}">{p.status_penerimaan}</span>
                      <span class="text-[11px] text-slate-500">{Number(p.qty_diterima ?? 0)} / {Number(p.qty_dipesan ?? 0)}</span>
                    </div>
                    <div class="h-1.5 overflow-hidden rounded-full bg-slate-100">
                      <div
                        class="h-full rounded-full bg-emerald-500"
                        style="width: {p.qty_dipesan > 0 ? Math.min(100, (Number(p.qty_diterima ?? 0) / Number(p.qty_dipesan)) * 100) : 0}%"
                      ></div>
                    </div>
                  </div>
                </td>
                <td class="px-3 py-2.5 text-right font-medium text-slate-900">{formatRp(p.total_nilai)}</td>
              </tr>
            {/each}
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <NotaDetailModal
    open={notaOpen}
    title="Nota Detail Pengadaan"
    codeLabel="ID Pengadaan"
    codeValue={selectedHeader ? `#${selectedHeader.idpengadaan}` : '-'}
    dateValue={selectedHeader?.timestamp ?? selectedHeader?.created_at ?? '-'}
    partyLabel="Vendor"
    partyValue={selectedHeader?.nama_vendor ?? '-'}
    extraInfo={[{ label: 'Petugas / User', value: selectedHeader?.username ?? '-' }]}
    items={selectedItems}
    summary={{
      subtotal: selectedHeader?.subtotal_nilai ?? subtotalPreview,
      ppn: selectedHeader?.ppn ?? 0,
      total: selectedHeader?.total_nilai ?? 0
    }}
    onClose={() => (notaOpen = false)}
  />
</DashboardLayout>