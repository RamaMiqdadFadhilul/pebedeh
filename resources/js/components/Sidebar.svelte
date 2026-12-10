<script>
    import { Link, page } from '@inertiajs/svelte';

    let {
        activeUrl = '',
        open = false,
        onClose = () => {}
    } = $props();

    const sections = [
        {
            label: 'MENU UTAMA',
            items: [
                { label: 'Dashboard', href: '/dashboard', icon: '▦' },
            ],
        },
        {
            label: 'MASTER DATA',
            items: [
                { label: 'Role', href: '/master/role', icon: '◇' },
                { label: 'User', href: '/master/user', icon: '♙' },
                { label: 'Satuan', href: '/master/satuan', icon: '≡' },
                { label: 'Vendor', href: '/master/vendor', icon: '▤' },
                { label: 'Barang', href: '/master/barang', icon: '□' },
                { label: 'Margin Penjualan', href: '/master/margin-penjualan', icon: '%' },
            ],
        },
        {
            label: 'TRANSAKSI',
            items: [
                { label: 'Pengadaan', href: '/transaksi/pengadaan', icon: '＋' },
                { label: 'Penerimaan', href: '/transaksi/penerimaan', icon: '↓' },
                { label: 'Penjualan', href: '/transaksi/penjualan', icon: '▣' },
                { label: 'Retur Vendor', href: '/transaksi/retur', icon: '↶' },
            ],
        },
        {
            label: 'PERSEDIAAN & LAPORAN',
            items: [
                { label: 'Kartu Stok', href: '/persediaan/kartu-stok', icon: '▥' },
                { label: 'Laporan', href: '/laporan', icon: '▤' },
            ],
        },
    ];

    function normalizePath(url) {
        if (!url) return '/';
        const clean = String(url).split('?')[0].split('#')[0].replace(/\/+$/, '');
        return clean === '' ? '/' : clean;
    }

    // Di Inertia Svelte v2 (Svelte 5), gunakan page.url (tanpa $)
    let currentPath = $derived(normalizePath(activeUrl || page.url || '/'));

    function isActive(href) {
        const target = normalizePath(href);
        if (target === '/dashboard') {
            return currentPath === '/' || currentPath === '/dashboard';
        }
        return currentPath === target || currentPath.startsWith(`${target}/`);
    }
</script>

{#if open}
    <button
        type="button"
        class="fixed inset-0 z-40 bg-slate-950/40 lg:hidden"
        aria-label="Tutup menu"
        onclick={onClose}
    ></button>
{/if}

<aside
    class={`fixed inset-y-0 left-0 z-50 flex w-64 flex-col border-r border-slate-200 bg-white transition-transform duration-200 lg:translate-x-0 ${
        open ? 'translate-x-0' : '-translate-x-full'
    }`}
>
    <!-- Logo -->
    <div class="flex h-16 shrink-0 items-center gap-3 border-b border-slate-100 px-5">
        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-600 text-lg font-bold text-white">
            I
        </div>

        <div>
            <p class="text-sm font-bold tracking-wide text-slate-900">
                INVENTRA
            </p>
            <p class="text-[11px] text-slate-500">
                Inventory Management
            </p>
        </div>

        <button
            type="button"
            class="ml-auto rounded-lg p-2 text-slate-500 hover:bg-slate-100 lg:hidden"
            onclick={onClose}
        >
            ✕
        </button>
    </div>

    <!-- Navigation -->
    <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-5">
        {#each sections as section}
            <section>
                <p class="mb-2 px-3 text-[10px] font-bold tracking-[0.14em] text-slate-400">
                    {section.label}
                </p>

                <div class="space-y-1">
                    {#each section.items as item}
                        <Link
                            href={item.href}
                            onclick={onClose}
                            class={`flex items-center gap-3 rounded-lg px-3 py-2.5 text-[13px] font-medium transition ${
                                isActive(item.href)
                                    ? 'bg-blue-50 text-blue-700'
                                    : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900'
                            }`}
                        >
                            <span class="flex h-5 w-5 items-center justify-center text-base">
                                {item.icon}
                            </span>

                            <span>{item.label}</span>

                            {#if isActive(item.href)}
                                <span class="ml-auto h-1.5 w-1.5 rounded-full bg-blue-600"></span>
                            {/if}
                        </Link>
                    {/each}
                </div>
            </section>
        {/each}
    </nav>

    <!-- Footer -->
    <div class="border-t border-slate-100 p-4">
        <div class="rounded-xl bg-slate-50 p-3">
            <p class="text-xs font-semibold text-slate-700">
                Inventory System
            </p>
            <p class="mt-1 text-[11px] leading-5 text-slate-500">
                Kelola barang dan transaksi inventori dalam satu tempat.
            </p>
        </div>
    </div>
</aside>

<style>
    @media (min-width: 1024px) {
        aside {
            width: 16rem;
        }
    }
</style>