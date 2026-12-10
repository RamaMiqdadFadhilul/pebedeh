<script>
  import { router } from '@inertiajs/svelte';
  import DashboardLayout from '@/layouts/DashboardLayout.svelte';
  import NotaDetailModal from '@/components/NotaDetailModal.svelte';

  export let penerimaans = [];
  export let detailPenerimaans = [];
  export let pengadaans = [];
  export let detailPengadaans = [];
  export let users = [];

  let idpengadaan = pengadaans[0]?.idpengadaan ?? '';
  let iduser = users[0]?.iduser ?? '';
  let errorMsg = '';

  // Daftar qty terima per iddetail_pengadaan
  let terimaMap = {};

  $: currentPengadaanDetails = detailPengadaans.filter(
    (d) => Number(d.idpengadaan) === Number(idpengadaan)
  );

  $: {
    const nextMap = { ...terimaMap };
    for (const d of currentPengadaanDetails) {
      const key = d.iddetail_pengadaan;
      const sisa = Math.max(0, Number(d.jumlah ?? d.qty ?? 0) - Number(d.qty_diterima ?? 0));
      if (nextMap[key] === undefined) {
        nextMap[key] = sisa;
      }
    }
    terimaMap = nextMap;
  }

  let notaOpen = false;
  let selectedHeader = null;

  function submitPenerimaan() {
    errorMsg = '';
    if (!idpengadaan || !iduser) {
      errorMsg = 'Pilih pengadaan dan user terlebih dahulu.';
      return;
    }

    const payloadItems = [];
    for (const d of currentPengadaanDetails) {
      const qtyOrder = Number(d.jumlah ?? d.qty ?? 0);
      const sudahTerima = Number(d.qty_diterima ?? 0);
      const sisa = Math.max(0, qtyOrder - sudahTerima);
      const qtyInput = Number(terimaMap[d.iddetail_pengadaan] ?? 0);

      if (qtyInput < 0) {
        errorMsg = 'Jumlah penerimaan tidak boleh negatif.';
        return;
      }
      if (qtyInput > sisa) {
        errorMsg = `Jumlah terima "${d.nama_barang ?? d.nama}" (${qtyInput}) melebihi sisa pesanan (${sisa}).`;
        return;
      }
      if (qtyInput > 0) {
        payloadItems.push({
          iddetail_pengadaan: Number(d.iddetail_pengadaan),
          idbarang: Number(d.idbarang),
          qty: qtyInput,
          harga_satuan: Number(d.harga_satuan ?? 0)
        });
      }
    }

    if (payloadItems.length === 0) {
      errorMsg = 'Masukkan minimal satu barang dengan qty terima lebih dari 0.';
      return;
    }

    router.post('/transaksi/penerimaan', {
      idpengadaan: Number(idpengadaan),
      iduser: Number(iduser),
      items: payloadItems
    }, {
      onError: (errs) => {
        errorMsg = Object.values(errs).flat().join(' ') || 'Gagal menyimpan penerimaan.';
      }
    });
  }

  function openNota(row) {
    selectedHeader = row;
    notaOpen = true;
  }

  $: selectedItems = selectedHeader
    ? detailPenerimaans
        .filter((d) => Number(d.idpenerimaan) === Number(selectedHeader.idpenerimaan))
        .map((d) => ({
          nama_barang: d.nama_barang ?? d.nama,
          nama_satuan: d.nama_satuan,
          qty: d.jumlah_terima ?? d.qty ?? 0,
          harga_satuan: d.harga_satuan ?? 0,
          subtotal: Number(d.jumlah_terima ?? d.qty ?? 0) * Number(d.harga_satuan ?? 0)
        }))
    : [];
</script>

<DashboardLayout title="Transaksi Penerimaan">
  <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-6">
      <h2 class="text-base font-semibold text-slate-900">Catat Penerimaan Barang</h2>
      <p class="mt-0.5 text-xs text-slate-500">
        Trigger `trg_after_insert_detail_penerimaan` otomatis menambah stok masuk di `kartu_stok`.
      </p>

      {#if errorMsg}
        <div class="mt-3 rounded-lg border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700">{errorMsg}</div>
      {/if}

      <form on:submit|preventDefault={submitPenerimaan} class="mt-4 space-y-4">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
          <div>
            <label class="block text-xs font-medium text-slate-700">Referensi Pengadaan</label>
            <select bind:value={idpengadaan} class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
              {#each pengadaans as p}
                <option value={p.idpengadaan}>PO #{p.idpengadaan} - {p.nama_vendor ?? ''}</option>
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

        <div class="overflow-x-auto rounded-lg border border-slate-200">
          <table class="min-w-full divide-y divide-slate-200 text-xs">
            <thead class="bg-slate-50 font-semibold text-slate-600 uppercase">
              <tr>
                <th class="px-3 py-2 text-left">Barang</th>
                <th class="px-3 py-2 text-center">Order</th>
                <th class="px-3 py-2 text-center">Sisa</th>
                <th class="px-3 py-2 text-right">Qty Terima</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              {#each currentPengadaanDetails as d}
                {@const orderQty = Number(d.jumlah ?? d.qty ?? 0)}
                {@const sisaQty = Math.max(0, orderQty - Number(d.qty_diterima ?? 0))}
                <tr>
                  <td class="px-3 py-2 font-medium text-slate-800">{d.nama_barang ?? d.nama}</td>
                  <td class="px-3 py-2 text-center text-slate-600">{orderQty}</td>
                  <td class="px-3 py-2 text-center text-slate-600">{sisaQty}</td>
                  <td class="px-3 py-2 text-right">
                    <input
                      type="number"
                      min="0"
                      max={sisaQty}
                      bind:value={terimaMap[d.iddetail_pengadaan]}
                      class="w-20 rounded border border-slate-300 px-2 py-1 text-right text-xs"
                    />
                  </td>
                </tr>
              {/each}
            </tbody>
          </table>
        </div>

        <button type="submit" class="w-full rounded-lg bg-slate-900 py-2 text-sm font-medium text-white hover:bg-slate-800">
          Simpan Penerimaan
        </button>
      </form>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-6">
      <h2 class="text-base font-semibold text-slate-900">Riwayat Penerimaan</h2>
      <p class="mt-0.5 text-xs text-slate-500">Klik baris untuk membuka Nota Detail</p>

      <div class="mt-4 overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
          <thead class="bg-slate-50 text-xs font-semibold text-slate-600 uppercase">
            <tr>
              <th class="px-3 py-2.5 text-left">ID</th>
              <th class="px-3 py-2.5 text-left">Ref PO</th>
              <th class="px-3 py-2.5 text-left">Vendor</th>
              <th class="px-3 py-2.5 text-left">User</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            {#each penerimaans as rec}
              <tr on:click={() => openNota(rec)} class="cursor-pointer hover:bg-slate-50">
                <td class="px-3 py-2.5 font-medium text-slate-800">#{rec.idpenerimaan}</td>
                <td class="px-3 py-2.5 text-slate-700">PO #{rec.idpengadaan}</td>
                <td class="px-3 py-2.5 text-slate-700">{rec.nama_vendor ?? '-'}</td>
                <td class="px-3 py-2.5 text-slate-700">{rec.username ?? '-'}</td>
              </tr>
            {/each}
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <NotaDetailModal
    open={notaOpen}
    title="Nota Detail Penerimaan"
    codeLabel="ID Penerimaan"
    codeValue={selectedHeader ? `#${selectedHeader.idpenerimaan}` : '-'}
    dateValue={selectedHeader?.created_at ?? '-'}
    partyLabel="Vendor"
    partyValue={selectedHeader?.nama_vendor ?? '-'}
    extraInfo={[
      { label: 'Referensi Pengadaan', value: selectedHeader ? `PO #${selectedHeader.idpengadaan}` : '-' },
      { label: 'Petugas / User', value: selectedHeader?.username ?? '-' }
    ]}
    items={selectedItems}
    summary={null}
    onClose={() => (notaOpen = false)}
  />
</DashboardLayout>