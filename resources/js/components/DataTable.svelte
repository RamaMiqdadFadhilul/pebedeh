<script>
  import SearchInput from './SearchInput.svelte';
  import StatusBadge from './StatusBadge.svelte';

  /**
   * columns item:
   * {
   *   key: string,
   *   label: string,
   *   align?: 'left' | 'center' | 'right',
   *   format?: (value, row) => string,
   *   badge?: (value, row) => { label: string; variant: 'success'|'danger'|'warning'|'info'|'neutral' } | null
   * }
   */
  export let title = '';
  export let subtitle = '';
  export let columns = [];
  export let rows = [];
  export let rowKey = 'id';

  export let searchable = true;
  export let searchPlaceholder = 'Cari data...';
  export let searchKeys = [];

  export let showStatusFilter = false;
  export let statusKey = 'status';
  export let activeValue = 1;

  export let createLabel = '+ Tambah';
  export let onCreate = null;
  export let onEdit = null;
  export let onDelete = null;
  export let onToggleStatus = null;

  let searchQuery = '';
  let statusFilter = 'all'; // 'all' | 'active' | 'inactive'

  function getVal(obj, path) {
    if (!obj || !path) return undefined;
    return path.split('.').reduce((acc, part) => (acc && acc[part] !== undefined ? acc[part] : undefined), obj);
  }

  function checkActive(row) {
    const raw = getVal(row, statusKey);
    return Number(raw) === Number(activeValue) || raw === true || raw === 'aktif' || raw === '1';
  }

  $: filteredRows = rows.filter((row) => {
    if (showStatusFilter && statusFilter !== 'all') {
      const active = checkActive(row);
      if (statusFilter === 'active' && !active) return false;
      if (statusFilter === 'inactive' && active) return false;
    }

    if (searchable && searchQuery.trim() !== '') {
      const q = searchQuery.toLowerCase().trim();
      const keys = searchKeys.length > 0 ? searchKeys : columns.map((c) => c.key);
      const match = keys.some((k) => {
        const v = getVal(row, k);
        return v !== null && v !== undefined && String(v).toLowerCase().includes(q);
      });
      if (!match) return false;
    }

    return true;
  });

  function alignClass(align) {
    if (align === 'right') return 'text-right';
    if (align === 'center') return 'text-center';
    return 'text-left';
  }

  $: hasActions = Boolean(onEdit || onDelete || onToggleStatus);
</script>

<div class="rounded-xl border border-slate-200 bg-white shadow-sm">
  <!-- Header -->
  <div class="flex flex-col gap-4 border-b border-slate-200 p-5 lg:flex-row lg:items-center lg:justify-between">
    <div>
      {#if title}
        <h2 class="text-lg font-semibold text-slate-900">{title}</h2>
      {/if}
      {#if subtitle}
        <p class="mt-0.5 text-sm text-slate-500">{subtitle}</p>
      {/if}
    </div>

    <div class="flex flex-wrap items-center gap-2.5">
      {#if showStatusFilter}
        <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-0.5 text-xs font-medium">
          <button
            type="button"
            on:click={() => (statusFilter = 'all')}
            class="rounded-md px-3 py-1.5 transition {statusFilter === 'all'
              ? 'bg-white text-slate-900 shadow-xs'
              : 'text-slate-600 hover:text-slate-900'}"
          >
            Semua
          </button>
          <button
            type="button"
            on:click={() => (statusFilter = 'active')}
            class="rounded-md px-3 py-1.5 transition {statusFilter === 'active'
              ? 'bg-white text-emerald-700 shadow-xs'
              : 'text-slate-600 hover:text-slate-900'}"
          >
            Aktif
          </button>
          <button
            type="button"
            on:click={() => (statusFilter = 'inactive')}
            class="rounded-md px-3 py-1.5 transition {statusFilter === 'inactive'
              ? 'bg-white text-rose-700 shadow-xs'
              : 'text-slate-600 hover:text-slate-900'}"
          >
            Nonaktif
          </button>
        </div>
      {/if}

      {#if searchable}
        <SearchInput bind:value={searchQuery} placeholder={searchPlaceholder} />
      {/if}

      {#if onCreate}
        <button
          type="button"
          on:click={onCreate}
          class="rounded-lg bg-slate-900 px-3.5 py-1.5 text-sm font-medium text-white hover:bg-slate-800"
        >
          {createLabel}
        </button>
      {/if}
    </div>
  </div>

  <!-- Table -->
  <div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
      <thead class="bg-slate-50 text-xs font-semibold tracking-wider text-slate-600 uppercase">
        <tr>
          <th class="w-12 px-4 py-3 text-center">No</th>
          {#each columns as col}
            <th class="px-4 py-3 {alignClass(col.align)}">{col.label}</th>
          {/each}
          {#if hasActions}
            <th class="px-4 py-3 text-right">Aksi</th>
          {/if}
        </tr>
      </thead>

      <tbody class="divide-y divide-slate-100 bg-white">
        {#if filteredRows.length === 0}
          <tr>
            <td colspan={columns.length + (hasActions ? 2 : 1)} class="px-4 py-8 text-center text-slate-500">
              Tidak ada data yang ditampilkan.
            </td>
          </tr>
        {:else}
          {#each filteredRows as row, i (getVal(row, rowKey) ?? i)}
            {@const active = checkActive(row)}
            <tr class="hover:bg-slate-50/80">
              <td class="px-4 py-3 text-center text-slate-400">{i + 1}</td>

              {#each columns as col}
                {@const val = getVal(row, col.key)}
                {@const badge = col.badge ? col.badge(val, row) : null}
                <td class="px-4 py-3 text-slate-700 {alignClass(col.align)}">
                  {#if badge}
                    <StatusBadge label={badge.label} variant={badge.variant} />
                  {:else if col.format}
                    {col.format(val, row)}
                  {:else}
                    {val ?? '-'}
                  {/if}
                </td>
              {/each}

              {#if hasActions}
                <td class="px-4 py-3 text-right whitespace-nowrap">
                  <div class="inline-flex items-center justify-end gap-1.5">
                    {#if onToggleStatus}
                      <button
                        type="button"
                        on:click={() => onToggleStatus(row)}
                        class="rounded-md border px-2.5 py-1 text-xs font-medium transition {active
                          ? 'border-amber-200 bg-amber-50 text-amber-700 hover:bg-amber-100'
                          : 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100'}"
                      >
                        {active ? 'Nonaktifkan' : 'Aktifkan'}
                      </button>
                    {/if}

                    {#if onEdit}
                      <button
                        type="button"
                        on:click={() => onEdit(row)}
                        class="rounded-md border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50"
                      >
                        Edit
                      </button>
                    {/if}

                    {#if onDelete}
                      <button
                        type="button"
                        on:click={() => onDelete(row)}
                        class="rounded-md border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-medium text-rose-700 hover:bg-rose-100"
                      >
                        Hapus
                      </button>
                    {/if}
                  </div>
                </td>
              {/if}
            </tr>
          {/each}
        {/if}
      </tbody>
    </table>
  </div>
</div>