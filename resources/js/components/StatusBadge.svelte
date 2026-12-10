<script>
  /**
   * variant: 'success' | 'danger' | 'warning' | 'info' | 'neutral'
   */
  export let label = '';
  export let variant = 'neutral';

  const variants = {
    success: 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20',
    danger: 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20',
    warning: 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20',
    info: 'bg-sky-50 text-sky-700 ring-1 ring-inset ring-sky-600/20',
    neutral: 'bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-500/20'
  };
</script>

<span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {variants[variant] ?? variants.neutral}">
  {label}
</span>