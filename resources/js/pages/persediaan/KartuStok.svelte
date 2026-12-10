<script>
  import DashboardLayout from '@/layouts/DashboardLayout.svelte';
  import SearchInput from '@/components/SearchInput.svelte';
  import StatusBadge from '@/components/StatusBadge.svelte';

  export let kartuStoks = [];
  export let barangs = [];
  export let ringkasanStok = [];

  let selectedBarang = '';
  let jenisMutasi = 'all'; // 'all' | 'masuk' | 'keluar'
  let searchQuery = '';

  function getMutasiInfo(row) {
    const raw = String(
      row.jenis_transaksi ?? row.jenis ?? row.tipe ?? row.status_mutasi ?? ''
    ).toLowerCase();

    if (raw.includes('masuk') || raw === 'in' || raw === 'm' || Number(row.masuk ?? 0) > 0) {
      return { label: 'Masuk', variant: 'success', isIn: true };
    }
    if (raw.includes('keluar') || raw === 'out' || raw === 'k' || Number(row.keluar ?? 0) > 0) {
      return { label: 'Keluar', variant: 'warning', isIn: false };
    }
    return { label: raw || 'Mutasi', variant: 'neutral', isIn: true };
  }

  $: filteredRows = kartuStoks.filter((row) => {
    if (selectedBarang && Number(row.idbarang) !== Number(selectedBarang)) {
      return false;
    }

    const mutasi = getMutasiInfo(row);
    if (jenisMutasi === 'masuk' && !mutasi.isIn) return false;
    if (jenisMutasi === 'keluar' && mutasi.isIn) return false;

    if (searchQuery.trim() !== '') {
      const q = searchQuery.toLowerCase().trim();
      const namaBarang = String(row.nama_barang ?? row.nama ?? '').toLowerCase();
      const keterangan = String(row.keterangan ?? row.catatan ?? row.idtransaksi ?? '').toLowerCase();
      if (!namaBarang.includes(q) && !keterangan.includes(q)) return false;
    }

    return true;
  });

  $: currentStockSaldo = selectedBarang
    ? Number(ringkasanStok.find((r) => Number(r.idbarang) === Number(selectedBarang))?.stock ?? 0)
    : ringkasanStok.reduce((sum, r) => sum + Number(r.stock ?? 0), 0);
</script>

<DashboardLayout title="Kartu Stok Persediaan">
  <div class="space-y-6">
    <!-- Ringkasan Saldo Stok per Barang -->
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
      <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h2 class="text-base font-semibold text-slate-900">Ringkasan Saldo Stok Terkini</h2>
          <p class="mt-0.5 text-xs text-slate-500">
            Saldo dihitung dari posisi stok terakhir pada `v_kartu_stok` (diperbarui otomatis oleh Trigger `AFTER INSERT`).
          </p>
        </div>
        <div class="rounded-lg bg-slate-100 px-3.5 py-2 text-right">
          <span class="block text-[11px] text-slate-500">
            {selectedBarang ? 'Saldo Barang Terpilih' : 'Total Saldo Semua Barang'}
          </span>
          <span class="text-base font-bold text-slate-900">{currentStockSaldo} unit</span>
        </div>
      </div>

      <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
        {#each ringkasanStok as item}
          <button
            type="button"
            on:click={() => (selectedBarang = Number(selectedBarang) === Number(item.idbarang) ? '' : String(item.idbarang))}
            class="rounded-lg border p-3 text-left transition {Number(selectedBarang) === Number(item.idbarang)
              ? 'border-slate-900 bg-slate-50 ring-1 ring-slate-900'
              : 'border-slate-200 bg-white hover:bg-slate-50'}"
          >
            <div class="truncate text-xs font-semibold text-slate-800">{item.nama_barang ?? item.nama}</div>
            <div class="mt-1 flex items-baseline justify-between">
              <span class="text-lg font-bold text-slate-900">{Number(item.stock ?? 0)}</span>
              <span class="text-[11px] text-slate-500">{item.nama_satuan ?? 'unit'}</span>
            </div>
          </button>
        {/each}
      </div>
    </div>

    <!-- Riwayat Mutasi Kartu Stok -->
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
      <div class="flex flex-col gap-4 border-b border-slate-200 p-5 lg:flex-row lg:items-center lg:justify-between">
        <div>
          <h2 class="text-base font-semibold text-slate-900">Riwayat Mutasi Kartu Stok</h2>
          <p class="mt-0.5 text-xs text-slate-500">Catatan masuk/keluar dari penerimaan, penjualan, dan retur</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
          <select
            bind:value={selectedBarang}
            class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm text-slate-800 focus:border-slate-500 focus:outline-none"
          >
            <option value="">Semua Barang</option>
            {#each barangs as b}
              <option value={String(b.idbarang)}>{b.nama}</option>
            {/each}
          </select>

          <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-0.5 text-xs font-medium">
            <button
              type="button"
              on:click={() => (jenisMutasi = 'all')}
              class="rounded-md px-3 py-1.5 transition {jenisMutasi === 'all'
                ? 'bg-white text-slate-900 shadow-xs'
                : 'text-slate-600 hover:text-slate-900'}"
            >
              Semua
            </button>
            <button
              type="button"
              on:click={() => (jenisMutasi = 'masuk')}
              class="rounded-md px-3 py-1.5 transition {jenisMutasi === 'masuk'
                ? 'bg-white text-emerald-700 shadow-xs'
                : 'text-slate-600 hover:text-slate-900'}"
            >
              Masuk
            </button>
            <button
              type="button"
              on:click={() => (jenisMutasi = 'keluar')}
              class="rounded-md px-3 py-1.5 transition {jenisMutasi === 'keluar'
                ? 'bg-white text-amber-700 shadow-xs'
                : 'text-slate-600 hover:text-slate-900'}"
            >
              Keluar
            </button>
          </div>

          <SearchInput bind:value={searchQuery} placeholder="Cari barang / catatan..." />
        </div>
      </div>

      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
          <thead class="bg-slate-50 text-xs font-semibold tracking-wider text-slate-600 uppercase">
            <tr>
              <th class="px-4 py-3 text-center">ID</th>
              <th class="px-4 py-3 text-left">Waktu</th>
              <th class="px-4 py-3 text-left">Barang</th>
              <th class="px-4 py-3 text-center">Mutasi</th>
              <th class="px-4 py-3 text-right">Masuk</th>
              <th class="px-4 py-3 text-right">Keluar</th>
              <th class="px-4 py-3 text-right">Saldo Stok</th>
              <th class="px-4 py-3 text-left">Keterangan</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 bg-white">
            {#if filteredRows.length === 0}
              <tr>
                <td colspan="8" class="px-4 py-8 text-center text-slate-500">
                  Belum ada data mutasi kartu stok.
                </td>
              </tr>
            {:else}
              {#each filteredRows as row}
                {@const mutasi = getMutasiInfo(row)}
                <tr class="hover:bg-slate-50/80">
                  <td class="px-4 py-3 text-center text-slate-500">#{row.idkartu_stok}</td>
                  <td class="px-4 py-3 text-slate-600">{row.created_at ?? row.timestamp ?? '-'}</td>
                  <td class="px-4 py-3 font-medium text-slate-800">{row.nama_barang ?? row.nama ?? '-'}</td>
                  <td class="px-4 py-3 text-center">
                    <StatusBadge label={mutasi.label} variant={mutasi.variant} />
                  </td>
                  <td class="px-4 py-3 text-right font-medium text-emerald-700">
                    {Number(row.masuk ?? (mutasi.isIn ? row.jumlah ?? row.qty ?? 0 : 0))}
                  </td>
                  <td class="px-4 py-3 text-right font-medium text-amber-700">
                    {Number(row.keluar ?? (!mutasi.isIn ? row.jumlah ?? row.qty ?? 0 : 0))}
                  </td>
                  <td class="px-4 py-3 text-right font-semibold text-slate-900">
                    {Number(row.stock ?? 0)}
                  </td>
                  <td class="px-4 py-3 text-slate-600">{row.keterangan ?? row.catatan ?? row.idtransaksi ?? '-'}</td>
                </tr>
              {/each}
            {/if}
          </tbody>
        </table>
      </div>
    </div>
  </div>
</DashboardLayout>