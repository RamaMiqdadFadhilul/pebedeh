<script>
    let {
        title = 'Dashboard',
        breadcrumb = ['Dashboard'],
        onMenuClick = () => {}
    } = $props();

    const today = new Intl.DateTimeFormat('id-ID', {
        weekday: 'long',
        day: '2-digit',
        month: 'long',
        year: 'numeric',
    }).format(new Date());
</script>

<header class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-slate-200 bg-white/95 px-4 backdrop-blur sm:px-6 lg:px-8">

    <!-- Left -->
    <div class="flex min-w-0 items-center gap-3">

        <button
            class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden"
            aria-label="Buka menu"
            onclick={onMenuClick}
        >
            ☰
        </button>

        <div class="min-w-0">

            <div class="hidden items-center gap-2 text-[11px] text-slate-400 sm:flex">
                {#each breadcrumb as crumb, i}
                    {#if i > 0}
                        <span>/</span>
                    {/if}

                    <span>{crumb}</span>
                {/each}
            </div>

            <h1 class="truncate text-base font-semibold text-slate-900 sm:text-lg">
                {title}
            </h1>

        </div>

    </div>

    <!-- Right -->
    <div class="flex shrink-0 items-center gap-3">

        <div class="hidden text-right sm:block">
            <p class="text-xs font-medium capitalize text-slate-700">
                {today}
            </p>

            <p class="text-[11px] text-slate-400">
                Inventory Management System
            </p>
        </div>

        <div class="flex h-9 w-9 items-center justify-center rounded-full bg-blue-50 text-sm font-semibold text-blue-700">
            A
        </div>

    </div>

</header>