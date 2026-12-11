<script>
    import { page } from '@inertiajs/svelte';
    import Sidebar from '../components/Sidebar.svelte';
    import Topbar from '../components/Topbar.svelte';

    let {
        children,
        title = 'Dashboard',
        breadcrumb = ['Dashboard'],
        activeUrl = '',
    } = $props();

    let sidebarOpen = $state(false);

    // Pesan error dari server (mis. gagal hapus karena data masih dipakai)
    let deleteError = $derived(page?.props?.errors?.delete ?? '');
    let resolvedActiveUrl = $derived(
        activeUrl || page?.url || (typeof window !== 'undefined' ? window.location.pathname : '/dashboard')
    );
</script>

<div class="min-h-screen bg-slate-50 text-slate-800">

    <Sidebar
        activeUrl={resolvedActiveUrl}
        open={sidebarOpen}
        onClose={() => sidebarOpen = false}
    />

    <div class="min-h-screen lg:pl-64">

        <Topbar
            {title}
            {breadcrumb}
            onMenuClick={() => sidebarOpen = true}
        />

        <main class="px-4 py-6 sm:px-6 lg:px-8">
            {#if deleteError}
                <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                    {deleteError}
                </div>
            {/if}
            {@render children?.()}
        </main>

    </div>
</div>