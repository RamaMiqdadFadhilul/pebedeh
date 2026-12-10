<script>
  export let open = false;
  export let title = 'Konfirmasi';
  export let message = 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
  export let confirmLabel = 'Ya, Lanjutkan';
  export let cancelLabel = 'Batal';
  export let danger = false;

  export let onConfirm = () => {};
  export let onCancel = () => {};
</script>

{#if open}
  <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
    <div class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-lg">
      <h3 class="text-base font-semibold text-slate-900">{title}</h3>
      <p class="mt-2 text-sm text-slate-600">{message}</p>

      <div class="mt-6 flex items-center justify-end gap-2">
        <button
          type="button"
          on:click={onCancel}
          class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
        >
          {cancelLabel}
        </button>
        <button
          type="button"
          on:click={onConfirm}
          class="rounded-lg px-4 py-2 text-sm font-medium text-white {danger
            ? 'bg-rose-600 hover:bg-rose-700'
            : 'bg-slate-900 hover:bg-slate-800'}"
        >
          {confirmLabel}
        </button>
      </div>
    </div>
  </div>
{/if}