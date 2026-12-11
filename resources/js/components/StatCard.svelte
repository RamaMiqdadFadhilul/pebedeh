<script>
    let { title = '', value = '', subtitle = '' } = $props();
</script>

<div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
    <p class="text-sm font-medium text-slate-500">{title}</p>
    <h3 class="mt-3 text-2xl font-bold text-slate-900">{value}</h3>
    {#if subtitle}
        <p class="mt-3 text-xs text-slate-400">{subtitle}</p>
    {/if}
</div>
