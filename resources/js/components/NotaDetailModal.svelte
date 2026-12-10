<script>
  export let open = false;
  export let title = 'Nota Detail Transaksi';
  export let codeLabel = 'No. Transaksi';
  export let codeValue = '-';
  export let dateValue = '-';
  export let partyLabel = 'Pihak Terkait';
  export let partyValue = '-';
  export let extraInfo = []; // [{ label: string, value: string }]
  export let items = []; // [{ nama_barang, nama_satuan, qty, harga_satuan, subtotal, catatan }]
  export let summary = {
    subtotal: 0,
    ppn: 0,
    total: 0
  };
  export let onClose = () => {};

  function formatRp(val) {
    return `Rp ${Number(val || 0).toLocaleString('id-ID')}`;
  }
</script>

{#if open}
  <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
    <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-xl border border-slate-200 bg-white p-6 shadow-xl">
      <div class="flex items-start justify-between border-b border-slate-200 pb-4">
        <div>
          <span class="text-xs font-semibold tracking-wider text-slate-400 uppercase">Nota Detail</span>
          <h3 class="text-lg font-semibold text-slate-900">{title}</h3>
          <p class="mt-0.5 text-sm text-slate-500">{codeLabel}: <span class="font-medium text-slate-800">{codeValue}</span></p>
        </div>
        <button
          type="button"
          on:click={onClose}
          class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-600 hover:bg-slate-50"
        >
          Tutup ✕
        </button>
      </div>

      <!-- Info Header -->
      <div class="mt-4 grid grid-cols-1 gap-3 rounded-lg bg-slate-50 p-4 text-sm sm:grid-cols-2">
        <div>
          <span class="text-xs text-slate-500">Tanggal / Waktu</span>
          <p class="font-medium text-slate-800">{dateValue || '-'}</p>
        </div>
        <div>
          <span class="text-xs text-slate-500">{partyLabel}</span>
          <p class="font-medium text-slate-800">{partyValue || '-'}</p>
        </div>
        {#each extraInfo as info}
          <div>
            <span class="text-xs text-slate-500">{info.label}</span>
            <p class="font-medium text-slate-800">{info.value ?? '-'}</p>
          </div>
        {/each}
      </div>

      <!-- Daftar Item -->
      <div class="mt-5 overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
          <thead class="bg-slate-50 text-xs font-semibold text-slate-600 uppercase">
            <tr>
              <th class="px-3 py-2 text-left">Barang</th>
              <th class="px-3 py-2 text-center">Qty</th>
              <th class="px-3 py-2 text-right">Harga Satuan</th>
              <th class="px-3 py-2 text-right">Subtotal</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            {#if items.length === 0}
              <tr>
                <td colspan="4" class="px-3 py-6 text-center text-slate-400">Tidak ada rincian item.</td>
              </tr>
            {:else}
              {#each items as item}
                <tr>
                  <td class="px-3 py-2.5">
                    <div class="font-medium text-slate-800">{item.nama_barang ?? '-'}</div>
                    <div class="text-xs text-slate-500">
                      Satuan: {item.nama_satuan ?? '-'}
                      {#if item.catatan}
                        • Alasan/Catatan: {item.catatan}
                      {/if}
                    </div>
                  </td>
                  <td class="px-3 py-2.5 text-center text-slate-700">{Number(item.qty || 0)}</td>
                  <td class="px-3 py-2.5 text-right text-slate-700">{formatRp(item.harga_satuan)}</td>
                  <td class="px-3 py-2.5 text-right font-medium text-slate-800">{formatRp(item.subtotal)}</td>
                </tr>
              {/each}
            {/if}
          </tbody>
        </table>
      </div>

      <!-- Ringkasan Nilai -->
      {#if summary}
        <div class="mt-5 flex justify-end">
          <div class="w-full max-w-xs space-y-1.5 rounded-lg border border-slate-200 bg-slate-50/70 p-4 text-sm">
            <div class="flex justify-between text-slate-600">
              <span>Subtotal</span>
              <span>{formatRp(summary.subtotal)}</span>
            </div>
            <div class="flex justify-between text-slate-600">
              <span>PPN (11%)</span>
              <span>{formatRp(summary.ppn)}</span>
            </div>
            <div class="flex justify-between border-t border-slate-200 pt-2 text-base font-semibold text-slate-900">
              <span>Total</span>
              <span>{formatRp(summary.total)}</span>
            </div>
          </div>
        </div>
      {/if}
    </div>
  </div>
{/if}