<script>
  export let value = '';
  export let placeholder = 'Cari data...';
</script>

<div class="relative w-full sm:w-60">
  <svg
    class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400"
    xmlns="http://www.w3.org/2000/svg"
    fill="none"
    viewBox="0 0 24 24"
    stroke="currentColor"
    stroke-width="2"
  >
    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z" />
  </svg>
  <input
    type="text"
    bind:value
    {placeholder}
    class="w-full rounded-lg border border-slate-300 bg-white py-1.5 pr-8 pl-9 text-sm text-slate-800 placeholder-slate-400 focus:border-slate-500 focus:outline-none"
  />
  {#if value}
    <button
      type="button"
      on:click={() => (value = '')}
      aria-label="Hapus pencarian"
      class="absolute top-1/2 right-2.5 -translate-y-1/2 text-xs text-slate-400 hover:text-slate-600"
    >
      ✕
    </button>
  {/if}
</div>