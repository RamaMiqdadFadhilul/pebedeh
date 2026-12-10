<script>
  import { router } from '@inertiajs/svelte';
  import DashboardLayout from '@/layouts/DashboardLayout.svelte';
  import NotaDetailModal from '@/components/NotaDetailModal.svelte';

  export let returs = [];
  export let detailReturs = [];
  export let penerimaans = [];
  export let detailPenerimaans = [];
  export let users = [];

  let idpenerimaan = penerimaans[0]?.idpenerimaan ?? '';
  let iduser = users[0]?.iduser ?? '';
  let alasanUmum = '';
  let errorMsg = '';

  // { [iddetail_penerimaan]: { qty: number, alasan: string } }
  let returInputs = {};

  $: currentPenerimaanDetails = detailPenerimaans.filter(
    (d) => Number(d.idpenerimaan) === Number(idpenerimaan)
  );

  $: {
    const next = { ...returInputs };
    for (const d of currentPenerimaanDetails) {
      const key = d.iddetail_penerimaan;
      if (!next[key]) {
        next[key] = { qty: 0, alasan: '' };
      }
    }
    returInputs = next;
  }

  let notaOpen = false;
  let selectedHeader = null;

  function submitRetur() {
    errorMsg = '';
    if (!idpenerimaan || !iduser) {
      errorMsg = 'Pilih penerimaan dan user terlebih dahulu.';
      return;
    }

    const items = [];
    for (const d of currentPenerimaanDetails) {
      const diterima = Number(d.jumlah_terima ?? d.qty ?? 0);
      const sudahDiretur = Number(d.qty_diretur ?? 0);
      const maxRetur = Math.max(0, diterima - sudahDiretur);
      const inp = returInputs[d.iddetail_penerimaan] ?? { qty: 0, alasan: '' };
      const qty = Number(inp.qty || 0);
      const alasan = (inp.alasan || alasanUmum || '').trim();

      if (qty < 0) {
        errorMsg = 'Jumlah retur tidak boleh negatif.';
        return;
      }
      if (qty > maxRetur) {
        errorMsg = `Jumlah retur "${d.nama_barang ?? d.nama}" (${qty}) melebihi batas maksimal (${maxRetur}).`;
        return;
      }
      if (qty > 0) {
        if (!alasan) {
          errorMsg = `Alasan retur wajib diisi untuk barang "${d.nama_barang ?? d.nama}".`;
          return;
        }
        items.push({
        iddetail_penerimaan: Number(d.iddetail_penerimaan),
        qty,
        alasan
        });
      }
    }

    if (items.length === 0) {
      errorMsg = 'Masukkan minimal satu item dengan qty retur > 0.';
      return;
    }

    router.post('/transaksi/retur', {
      idpenerimaan: Number(idpenerimaan),
      iduser: Number(iduser),
      alasan: alasanUmum.trim(),
      items
    }, {
      onError: (errs) => {
        errorMsg = Object.values(errs).flat().join(' ') || 'Gagal menyimpan retur.';
      }
    });
  }

  function openNota(row) {
    selectedHeader = row;
    notaOpen = true;
  }

  $: selectedItems = selectedHeader
    ? detailReturs
        .filter((d) => Number(d.idretur) === Number(selectedHeader.idretur))
        .map((d) => ({
          nama_barang: d.nama_barang ?? d.nama,
          nama_satuan: d.nama_satuan,
          qty: d.jumlah ?? d.qty ?? 0,
          harga_satuan: d.harga_satuan ?? 0,
          subtotal: Number(d.jumlah ?? d.qty ?? 0) * Number(d.harga_satuan ?? 0),
          catatan: d.alasan ?? d.keterangan ?? ''
        }))
    : [];
</script>

<DashboardLayout title="Transaksi Retur Vendor">
  <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-6">
      <h2 class="text-base font-semibold text-slate-900">Buat Retur Barang ke Vendor</h2>
      <p class="mt-0.5 text-xs text-slate-500">
        Dibatasi sisa qty diterima &amp; wajib alasan. Trigger `trg_after_insert_detail_retur` mencatat mutasi keluar.
      </p>

      {#if errorMsg}
        <div class="mt-3 rounded-lg border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700">{errorMsg}</div>
      {/if}

      <form on:submit|preventDefault={submitRetur} class="mt-4 space-y-4">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
          <div>
            <label class="block text-xs font-medium text-slate-700">Referensi Penerimaan</label>
            <select bind:value={idpenerimaan} class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
              {#each penerimaans as rec}
                <option value={rec.idpenerimaan}>GRN #{rec.idpenerimaan} (PO #{rec.idpengadaan})</option>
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

        <div>
          <label class="block text-xs font-medium text-slate-700">Alasan Retur (Umum / Catatan)</label>
          <input
            type="text"
            bind:value={alasanUmum}
            placeholder="Contoh: Barang rusak saat pengiriman"
            class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
          />
        </div>

        <div class="overflow-x-auto rounded-lg border border-slate-200">
          <table class="min-w-full divide-y divide-slate-200 text-xs">
            <thead class="bg-slate-50 font-semibold text-slate-600 uppercase">
              <tr>
                <th class="px-3 py-2 text-left">Barang</th>
                <th class="px-3 py-2 text-center">Maks Retur</th>
                <th class="px-3 py-2 text-right">Qty Retur</th>
                <th class="px-3 py-2 text-left">Alasan Item</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              {#each currentPenerimaanDetails as d}
                {@const maxRetur = Math.max(0, Number(d.jumlah_terima ?? d.qty ?? 0) - Number(d.qty_diretur ?? 0))}
                <tr>
                  <td class="px-3 py-2 font-medium text-slate-800">{d.nama_barang ?? d.nama}</td>
                  <td class="px-3 py-2 text-center text-slate-600">{maxRetur}</td>
                  <td class="px-3 py-2 text-right">
                    <input
                      type="number"
                      min="0"
                      max={maxRetur}
                      bind:value={returInputs[d.iddetail_penerimaan].qty}
                      class="w-16 rounded border border-slate-300 px-2 py-1 text-right text-xs"
                    />
                  </td>
                  <td class="px-3 py-2">
                    <input
                      type="text"
                      bind:value={returInputs[d.iddetail_penerimaan].alasan}
                      placeholder={alasanUmum || 'Wajib jika qty > 0'}
                      class="w-full rounded border border-slate-300 px-2 py-1 text-xs"
                    />
                  </td>
                </tr>
              {/each}
            </tbody>
          </table>
        </div>

        <button type="submit" class="w-full rounded-lg bg-slate-900 py-2 text-sm font-medium text-white hover:bg-slate-800">
          Simpan Retur
        </button>
      </form>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-6">
      <h2 class="text-base font-semibold text-slate-900">Riwayat Retur Vendor</h2>
      <p class="mt-0.5 text-xs text-slate-500">Klik baris untuk membuka Nota Detail</p>

      <div class="mt-4 overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
          <thead class="bg-slate-50 text-xs font-semibold text-slate-600 uppercase">
            <tr>
              <th class="px-3 py-2.5 text-left">ID</th>
              <th class="px-3 py-2.5 text-left">Ref Penerimaan</th>
              <th class="px-3 py-2.5 text-left">User</th>
              <th class="px-3 py-2.5 text-left">Alasan</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            {#each returs as r}
              <tr on:click={() => openNota(r)} class="cursor-pointer hover:bg-slate-50">
                <td class="px-3 py-2.5 font-medium text-slate-800">#{r.idretur}</td>
                <td class="px-3 py-2.5 text-slate-700">GRN #{r.idpenerimaan}</td>
                <td class="px-3 py-2.5 text-slate-700">{r.username ?? '-'}</td>
                <td class="px-3 py-2.5 text-slate-600">{r.alasan ?? r.keterangan ?? '-'}</td>
              </tr>
            {/each}
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <NotaDetailModal
    open={notaOpen}
    title="Nota Detail Retur Vendor"
    codeLabel="ID Retur"
    codeValue={selectedHeader ? `#${selectedHeader.idretur}` : '-'}
    dateValue={selectedHeader?.created_at ?? '-'}
    partyLabel="Petugas / User"
    partyValue={selectedHeader?.username ?? '-'}
    extraInfo={[
      { label: 'Ref Penerimaan', value: selectedHeader ? `GRN #${selectedHeader.idpenerimaan}` : '-' },
      { label: 'Catatan / Alasan', value: selectedHeader?.alasan ?? selectedHeader?.keterangan ?? '-' }
    ]}
    items={selectedItems}
    summary={null}
    onClose={() => (notaOpen = false)}
  />
</DashboardLayout>