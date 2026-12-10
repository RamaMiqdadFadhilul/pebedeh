<script>
    import DashboardLayout from '../layouts/DashboardLayout.svelte';

    let {
        stats = {
            totalBarang: 0,
            totalStok: 0,
            totalPenjualan: 0,
            totalPengadaan: 0,
        },
        salesTrend = [],
        recentActivities = [],
        lowStockItems = [],
    } = $props();

    const currency = (value) => {
        return new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            maximumFractionDigits: 0,
        }).format(value ?? 0);
    };

    const number = (value) => {
        return new Intl.NumberFormat('id-ID').format(value ?? 0);
    };

    const maxSales = $derived(
        Math.max(...salesTrend.map((item) => Number(item.total) || 0), 1)
    );

    const statCards = $derived([
        {
            label: 'Total Barang',
            value: number(stats.totalBarang),
            description: 'Jenis barang terdaftar',
            icon: '📦',
            color: 'blue',
        },
        {
            label: 'Stok Tersedia',
            value: number(stats.totalStok),
            description: 'Total unit dalam persediaan',
            icon: '🏬',
            color: 'emerald',
        },
        {
            label: 'Transaksi Penjualan',
            value: number(stats.totalPenjualan),
            description: 'Total transaksi tercatat',
            icon: '🛒',
            color: 'violet',
        },
        {
            label: 'Transaksi Pengadaan',
            value: number(stats.totalPengadaan),
            description: 'Total pengadaan tercatat',
            icon: '🚚',
            color: 'amber',
        },
    ]);
</script>

<DashboardLayout
    title="Dashboard"
    breadcrumb={['Dashboard']}
    activeUrl="/dashboard"
>
    {#snippet children()}
        <div class="space-y-6">

            <!-- Welcome -->
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-slate-900">
                    Selamat Datang, Administrator!
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    Berikut ringkasan aktivitas dan kondisi inventori saat ini.
                </p>
            </div>

            <!-- Statistic Cards -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {#each statCards as card}
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-start justify-between">
                            <div>
                                <p class="text-sm font-medium text-slate-500">
                                    {card.label}
                                </p>
                                <h3 class="mt-3 text-2xl font-bold text-slate-900">
                                    {card.value}
                                </h3>
                            </div>

                            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100 text-xl">
                                {card.icon}
                            </div>
                        </div>

                        <p class="mt-3 text-xs text-slate-400">
                            {card.description}
                        </p>
                    </div>
                {/each}
            </div>

            <!-- Sales Chart and Stock Alert -->
            <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">

                <!-- Sales Chart -->
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-2">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="font-semibold text-slate-900">
                                Tren Penjualan
                            </h3>
                            <p class="mt-1 text-xs text-slate-500">
                                Ringkasan penjualan berdasarkan periode
                            </p>
                        </div>

                        <span class="rounded-lg bg-blue-50 px-3 py-1.5 text-xs font-medium text-blue-700">
                            Penjualan
                        </span>
                    </div>

                    {#if salesTrend.length > 0}
                        <div class="mt-8 flex h-56 items-end justify-around gap-3 border-b border-l border-slate-200 px-3 pb-0">
                            {#each salesTrend as item}
                                <div class="flex h-full flex-1 flex-col items-center justify-end gap-2">
                                    <span class="text-[10px] font-medium text-slate-500">
                                        {number(item.total)}
                                    </span>

                                    <div
                                        class="w-full max-w-12 rounded-t-md bg-blue-500 transition-all hover:bg-blue-600"
                                        style={`height: ${(Number(item.total) / maxSales) * 75}%`}
                                        title={`${item.label}: ${currency(item.total)}`}
                                    ></div>

                                    <span class="mb-2 text-xs text-slate-500">
                                        {item.label}
                                    </span>
                                </div>
                            {/each}
                        </div>
                    {:else}
                        <div class="mt-6 flex h-56 items-center justify-center rounded-lg bg-slate-50">
                            <div class="text-center">
                                <div class="text-3xl">📊</div>
                                <p class="mt-2 text-sm font-medium text-slate-600">
                                    Belum ada data penjualan
                                </p>
                                <p class="mt-1 text-xs text-slate-400">
                                    Grafik akan muncul setelah transaksi tersedia.
                                </p>
                            </div>
                        </div>
                    {/if}
                </div>

                <!-- Low Stock -->
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="font-semibold text-slate-900">
                                Perhatian Stok
                            </h3>
                            <p class="mt-1 text-xs text-slate-500">
                                Barang dengan stok rendah
                            </p>
                        </div>

                        <span class="rounded-lg bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700">
                            {lowStockItems.length} Barang
                        </span>
                    </div>

                    <div class="mt-5 space-y-4">
                        {#if lowStockItems.length > 0}
                            {#each lowStockItems as item}
                                <div class="flex items-center justify-between gap-3 border-b border-slate-100 pb-3 last:border-0">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium text-slate-800">
                                            {item.nama_barang}
                                        </p>
                                        <p class="mt-1 text-xs text-slate-400">
                                            {item.kode_barang ?? '-'}
                                        </p>
                                    </div>

                                    <span class="shrink-0 rounded-lg bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-600">
                                        {number(item.stock)} unit
                                    </span>
                                </div>
                            {/each}
                        {:else}
                            <div class="py-12 text-center">
                                <div class="text-3xl">✅</div>
                                <p class="mt-2 text-sm font-medium text-slate-600">
                                    Tidak ada peringatan stok
                                </p>
                                <p class="mt-1 text-xs text-slate-400">
                                    Data stok rendah akan muncul di sini.
                                </p>
                            </div>
                        {/if}
                    </div>
                </div>
            </div>

            <!-- Recent Activities -->
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div>
                        <h3 class="font-semibold text-slate-900">
                            Aktivitas Transaksi Terbaru
                        </h3>
                        <p class="mt-1 text-xs text-slate-500">
                            Riwayat aktivitas inventori terbaru
                        </p>
                    </div>

                    <a
                        href="/transaksi/penjualan"
                        class="text-sm font-medium text-blue-600 hover:text-blue-700"
                    >
                        Lihat Transaksi →
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-5 py-3 font-semibold">Transaksi</th>
                                <th class="px-5 py-3 font-semibold">Nomor</th>
                                <th class="px-5 py-3 font-semibold">Tanggal</th>
                                <th class="px-5 py-3 font-semibold">Total</th>
                                <th class="px-5 py-3 font-semibold">Jenis</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            {#if recentActivities.length > 0}
                                {#each recentActivities as activity}
                                    <tr class="hover:bg-slate-50">
                                        <td class="whitespace-nowrap px-5 py-4 font-medium text-slate-800">
                                            {activity.nama_transaksi}
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-4 text-slate-500">
                                            {activity.nomor}
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-4 text-slate-500">
                                            {activity.tanggal}
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-4 font-medium text-slate-700">
                                            {activity.total !== null && activity.total !== undefined
                                                ? currency(activity.total)
                                                : '-'}
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-4">
                                            <span class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-700">
                                                {activity.jenis}
                                            </span>
                                        </td>
                                    </tr>
                                {/each}
                            {:else}
                                <tr>
                                    <td colspan="5" class="px-5 py-12 text-center">
                                        <p class="text-sm font-medium text-slate-600">
                                            Belum ada aktivitas transaksi
                                        </p>
                                        <p class="mt-1 text-xs text-slate-400">
                                            Transaksi terbaru akan ditampilkan di sini.
                                        </p>
                                    </td>
                                </tr>
                            {/if}
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    {/snippet}
</DashboardLayout>