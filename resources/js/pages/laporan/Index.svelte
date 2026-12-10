<script>
  import DashboardLayout from '@/layouts/DashboardLayout.svelte';
  import StatCard from '@/components/StatCard.svelte';
  import NotaDetailModal from '@/components/NotaDetailModal.svelte';

  export let pengadaans = [];
  export let detailPengadaans = [];
  export let penerimaans = [];
  export let detailPenerimaans = [];
  export let penjualans = [];
  export let detailPenjualans = [];
  export let returs = [];
  export let detailReturs = [];

  let activeTab = 'penjualan'; // 'penjualan' | 'pengadaan' | 'penerimaan' | 'retur'
  let startDate = '';
  let endDate = '';

  // Nota Detail state
  let notaOpen = false;
  let notaConfig = null;

  function formatRp(val) {
    return `Rp ${Number(val || 0).toLocaleString('id-ID')}`;
  }

  function extractDateOnly(raw) {
    if (!raw) return '';
    return String(raw).slice(0, 10);
  }

  function withinDateRange(rawDate) {
    const d = extractDateOnly(rawDate);
    if (!d) return true;
    if (startDate && d < startDate) return false;
    if (endDate && d > endDate) return false;
    return true;
  }

  $: filteredPenjualans = penjualans.filter((r) => withinDateRange(r.created_at ?? r.timestamp));
  $: filteredPengadaans = pengadaans.filter((r) => withinDateRange(r.timestamp ?? r.created_at));
  $: filteredPenerimaans = penerimaans.filter((r) => withinDateRange(r.created_at ?? r.timestamp));
  $: filteredReturs = returs.filter((r) => withinDateRange(r.created_at ?? r.timestamp));

  $: totalNilaiPenjualan = filteredPenjualans.reduce((s, r) => s + Number(r.total_nilai || 0), 0);
  $: totalNilaiPengadaan = filteredPengadaans.reduce((s, r) => s + Number(r.total_nilai || 0), 0);

  function openNotaPenjualan(row) {
    const items = detailPenjualans
      .filter((d) => Number(d.idpenjualan) === Number(row.idpenjualan))
      .map((d) => ({
        nama_barang: d.nama_barang ?? d.nama,
        nama_satuan: d.nama_satuan,
        qty: d.jumlah ?? d.qty ?? 0,
        harga_satuan: d.harga_satuan ?? 0,
        subtotal: d.sub_total ?? Number(d.jumlah ?? d.qty ?? 0) * Number(d.harga_satuan ?? 0)
      }));

    notaConfig = {
      title: 'Nota Detail Penjualan',
      codeLabel: 'ID Penjualan',
      codeValue: `#${row.idpenjualan}`,
      dateValue: row.created_at ?? '-',
      partyLabel: 'Kasir / User',
      partyValue: row.username ?? '-',
      extraInfo: [{ label: 'Margin', value: row.persen ? `${row.persen}%` : '-' }],
      items,
      summary: {
        subtotal: row.subtotal_nilai ?? 0,
        ppn: row.ppn ?? 0,
        total: row.total_nilai ?? 0
      }
    };
    notaOpen = true;
  }

  function openNotaPengadaan(row) {
    const items = detailPengadaans
      .filter((d) => Number(d.idpengadaan) === Number(row.idpengadaan))
      .map((d) => ({
        nama_barang: d.nama_barang ?? d.nama,
        nama_satuan: d.nama_satuan,
        qty: d.jumlah ?? d.qty ?? 0,
        harga_satuan: d.harga_satuan ?? 0,
        subtotal: d.sub_total ?? Number(d.jumlah ?? d.qty ?? 0) * Number(d.harga_satuan ?? 0)
      }));

    notaConfig = {
      title: 'Nota Detail Pengadaan',
      codeLabel: 'ID Pengadaan',
      codeValue: `#${row.idpengadaan}`,
      dateValue: row.timestamp ?? row.created_at ?? '-',
      partyLabel: 'Vendor',
      partyValue: row.nama_vendor ?? '-',
      extraInfo: [{ label: 'Petugas / User', value: row.username ?? '-' }],
      items,
      summary: {
        subtotal: row.subtotal_nilai ?? 0,
        ppn: row.ppn ?? 0,
        total: row.total_nilai ?? 0
      }
    };
    notaOpen = true;
  }

  function openNotaPenerimaan(row) {
    const items = detailPenerimaans
      .filter((d) => Number(d.idpenerimaan) === Number(row.idpenerimaan))
      .map((d) => ({
        nama_barang: d.nama_barang ?? d.nama,
        nama_satuan: d.nama_satuan,
        qty: d.jumlah_terima ?? d.qty ?? 0,
        harga_satuan: d.harga_satuan ?? 0,
        subtotal: Number(d.jumlah_terima ?? d.qty ?? 0) * Number(d.harga_satuan ?? 0)
      }));

    notaConfig = {
      title: 'Nota Detail Penerimaan',
      codeLabel: 'ID Penerimaan',
      codeValue: `#${row.idpenerimaan}`,
      dateValue: row.created_at ?? '-',
      partyLabel: 'Vendor',
      partyValue: row.nama_vendor ?? '-',
      extraInfo: [
        { label: 'Ref Pengadaan', value: `PO #${row.idpengadaan}` },
        { label: 'Petugas / User', value: row.username ?? '-' }
      ],
      items,
      summary: null
    };
    notaOpen = true;
  }

  function openNotaRetur(row) {
    const items = detailReturs
      .filter((d) => Number(d.idretur) === Number(row.idretur))
      .map((d) => ({
        nama_barang: d.nama_barang ?? d.nama,
        nama_satuan: d.nama_satuan,
        qty: d.jumlah ?? d.qty ?? 0,
        harga_satuan: d.harga_satuan ?? 0,
        subtotal: Number(d.jumlah ?? d.qty ?? 0) * Number(d.harga_satuan ?? 0),
        catatan: d.alasan ?? d.keterangan ?? ''
      }));

    notaConfig = {
      title: 'Nota Detail Retur Vendor',
      codeLabel: 'ID Retur',
      codeValue: `#${row.idretur}`,
      dateValue: row.created_at ?? '-',
      partyLabel: 'Petugas / User',
      partyValue: row.username ?? '-',
      extraInfo: [
        { label: 'Ref Penerimaan', value: `GRN #${row.idpenerimaan}` },
        { label: 'Alasan', value: row.alasan ?? row.keterangan ?? '-' }
      ],
      items,
      summary: null
    };
    notaOpen = true;
  }
</script>

<DashboardLayout title="Laporan Transaksi">
  <div class="space-y-6">
    <!-- Ringkasan -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
      <StatCard title="Total Penjualan" value={formatRp(totalNilaiPenjualan)} subtitle="{filteredPenjualans.length} transaksi" />
      <StatCard title="Total Pengadaan" value={formatRp(totalNilaiPengadaan)} subtitle="{filteredPengadaans.length} transaksi" />
      <StatCard title="Total Penerimaan" value="{filteredPenerimaans.length} kali" subtitle="Barang masuk" />
      <StatCard title="Total Retur Vendor" value="{filteredReturs.length} kali" subtitle="Barang dikembalikan" />
    </div>

    <!-- Filter & Tab -->
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
      <div class="flex flex-col gap-4 border-b border-slate-200 p-5 lg:flex-row lg:items-center lg:justify-between">
        <div class="inline-flex flex-wrap rounded-lg border border-slate-200 bg-slate-50 p-0.5 text-xs font-medium">
          <button
            type="button"
            on:click={() => (activeTab = 'penjualan')}
            class="rounded-md px-3 py-1.5 {activeTab === 'penjualan' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600'}"
          >
            Penjualan
          </button>
          <button
            type="button"
            on:click={() => (activeTab = 'pengadaan')}
            class="rounded-md px-3 py-1.5 {activeTab === 'pengadaan' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600'}"
          >
            Pengadaan
          </button>
          <button
            type="button"
            on:click={() => (activeTab = 'penerimaan')}
            class="rounded-md px-3 py-1.5 {activeTab === 'penerimaan' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600'}"
          >
            Penerimaan
          </button>
          <button
            type="button"
            on:click={() => (activeTab = 'retur')}
            class="rounded-md px-3 py-1.5 {activeTab === 'retur' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600'}"
          >
            Retur
          </button>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs">
          <label class="text-slate-500">Dari</label>
          <input type="date" bind:value={startDate} class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-slate-800" />
          <label class="text-slate-500">Sampai</label>
          <input type="date" bind:value={endDate} class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-slate-800" />
          {#if startDate || endDate}
            <button
              type="button"
              on:click={() => {
                startDate = '';
                endDate = '';
              }}
              class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-slate-600 hover:bg-slate-50"
            >
              Reset
            </button>
          {/if}
        </div>
      </div>

      <!-- Tabel Laporan Aktif -->
      <div class="overflow-x-auto">
        {#if activeTab === 'penjualan'}
          <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-xs font-semibold text-slate-600 uppercase">
              <tr>
                <th class="px-4 py-3 text-left">ID</th>
                <th class="px-4 py-3 text-left">Tanggal</th>
                <th class="px-4 py-3 text-left">Kasir</th>
                <th class="px-4 py-3 text-right">Subtotal</th>
                <th class="px-4 py-3 text-right">PPN</th>
                <th class="px-4 py-3 text-right">Total</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              {#each filteredPenjualans as r}
                <tr on:click={() => openNotaPenjualan(r)} class="cursor-pointer hover:bg-slate-50">
                  <td class="px-4 py-3 font-medium">#{r.idpenjualan}</td>
                  <td class="px-4 py-3 text-slate-600">{r.created_at ?? '-'}</td>
                  <td class="px-4 py-3 text-slate-700">{r.username ?? '-'}</td>
                  <td class="px-4 py-3 text-right">{formatRp(r.subtotal_nilai)}</td>
                  <td class="px-4 py-3 text-right">{formatRp(r.ppn)}</td>
                  <td class="px-4 py-3 text-right font-semibold text-slate-900">{formatRp(r.total_nilai)}</td>
                </tr>
              {/each}
            </tbody>
          </table>
        {:else if activeTab === 'pengadaan'}
          <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-xs font-semibold text-slate-600 uppercase">
              <tr>
                <th class="px-4 py-3 text-left">ID</th>
                <th class="px-4 py-3 text-left">Tanggal</th>
                <th class="px-4 py-3 text-left">Vendor</th>
                <th class="px-4 py-3 text-left">User</th>
                <th class="px-4 py-3 text-right">Total</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              {#each filteredPengadaans as r}
                <tr on:click={() => openNotaPengadaan(r)} class="cursor-pointer hover:bg-slate-50">
                  <td class="px-4 py-3 font-medium">#{r.idpengadaan}</td>
                  <td class="px-4 py-3 text-slate-600">{r.timestamp ?? r.created_at ?? '-'}</td>
                  <td class="px-4 py-3 text-slate-700">{r.nama_vendor ?? '-'}</td>
                  <td class="px-4 py-3 text-slate-700">{r.username ?? '-'}</td>
                  <td class="px-4 py-3 text-right font-semibold text-slate-900">{formatRp(r.total_nilai)}</td>
                </tr>
              {/each}
            </tbody>
          </table>
        {:else if activeTab === 'penerimaan'}
          <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-xs font-semibold text-slate-600 uppercase">
              <tr>
                <th class="px-4 py-3 text-left">ID</th>
                <th class="px-4 py-3 text-left">Tanggal</th>
                <th class="px-4 py-3 text-left">Ref PO</th>
                <th class="px-4 py-3 text-left">Vendor</th>
                <th class="px-4 py-3 text-left">User</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              {#each filteredPenerimaans as r}
                <tr on:click={() => openNotaPenerimaan(r)} class="cursor-pointer hover:bg-slate-50">
                  <td class="px-4 py-3 font-medium">#{r.idpenerimaan}</td>
                  <td class="px-4 py-3 text-slate-600">{r.created_at ?? '-'}</td>
                  <td class="px-4 py-3 text-slate-700">PO #{r.idpengadaan}</td>
                  <td class="px-4 py-3 text-slate-700">{r.nama_vendor ?? '-'}</td>
                  <td class="px-4 py-3 text-slate-700">{r.username ?? '-'}</td>
                </tr>
              {/each}
            </tbody>
          </table>
        {:else}
          <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-xs font-semibold text-slate-600 uppercase">
              <tr>
                <th class="px-4 py-3 text-left">ID</th>
                <th class="px-4 py-3 text-left">Tanggal</th>
                <th class="px-4 py-3 text-left">Ref Penerimaan</th>
                <th class="px-4 py-3 text-left">User</th>
                <th class="px-4 py-3 text-left">Alasan</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              {#each filteredReturs as r}
                <tr on:click={() => openNotaRetur(r)} class="cursor-pointer hover:bg-slate-50">
                  <td class="px-4 py-3 font-medium">#{r.idretur}</td>
                  <td class="px-4 py-3 text-slate-600">{r.created_at ?? '-'}</td>
                  <td class="px-4 py-3 text-slate-700">GRN #{r.idpenerimaan}</td>
                  <td class="px-4 py-3 text-slate-700">{r.username ?? '-'}</td>
                  <td class="px-4 py-3 text-slate-600">{r.alasan ?? r.keterangan ?? '-'}</td>
                </tr>
              {/each}
            </tbody>
          </table>
        {/if}
      </div>
    </div>
  </div>

  {#if notaConfig}
    <NotaDetailModal
      open={notaOpen}
      title={notaConfig.title}
      codeLabel={notaConfig.codeLabel}
      codeValue={notaConfig.codeValue}
      dateValue={notaConfig.dateValue}
      partyLabel={notaConfig.partyLabel}
      partyValue={notaConfig.partyValue}
      extraInfo={notaConfig.extraInfo}
      items={notaConfig.items}
      summary={notaConfig.summary}
      onClose={() => (notaOpen = false)}
    />
  {/if}
</DashboardLayout>