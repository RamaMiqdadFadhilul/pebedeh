<script>
  import { router } from '@inertiajs/svelte';
  import DashboardLayout from '@/layouts/DashboardLayout.svelte';
  import DataTable from '@/components/DataTable.svelte';
  import ConfirmDialog from '@/components/ConfirmDialog.svelte';

  export let vendors = [];

  let modalOpen = false;
  let editingRow = null;
  let form = { nama_vendor: '', badan_hukum: 'P', status: 1 };

  let deleteOpen = false;
  let targetDelete = null;

  const badanHukumMap = {
    P: { label: 'PT', variant: 'info' },
    C: { label: 'CV', variant: 'info' },
    U: { label: 'UD', variant: 'neutral' },
    PT: { label: 'PT', variant: 'info' },
    CV: { label: 'CV', variant: 'info' },
    UD: { label: 'UD', variant: 'neutral' }
  };

  const columns = [
    { key: 'nama_vendor', label: 'Nama Vendor' },
    {
      key: 'badan_hukum',
      label: 'Badan Hukum',
      align: 'center',
      badge: (val) => {
        const key = String(val ?? '').trim().toUpperCase();
        return badanHukumMap[key] ?? { label: val || '-', variant: 'neutral' };
      }
    },
    {
      key: 'status',
      label: 'Status',
      align: 'center',
      badge: (val) =>
        Number(val) === 1
          ? { label: 'Aktif', variant: 'success' }
          : { label: 'Nonaktif', variant: 'danger' }
    }
  ];

  function openCreate() {
    editingRow = null;
    form = { nama_vendor: '', badan_hukum: 'P', status: 1 };
    modalOpen = true;
  }

  function openEdit(row) {
    editingRow = row;
    form = {
      nama_vendor: row.nama_vendor ?? '',
      badan_hukum: String(row.badan_hukum ?? 'P').trim().toUpperCase(),
      status: Number(row.status ?? 1)
    };
    modalOpen = true;
  }

  function submitForm() {
    if (!form.nama_vendor.trim()) return;
    const payload = {
      nama_vendor: form.nama_vendor.trim(),
      badan_hukum: form.badan_hukum,
      status: Number(form.status)
    };
    if (editingRow) {
      router.put(`/master/vendor/${editingRow.idvendor}`, payload, {
        onSuccess: () => (modalOpen = false)
      });
    } else {
      router.post('/master/vendor', payload, {
        onSuccess: () => (modalOpen = false)
      });
    }
  }

  function toggleStatus(row) {
    const nextStatus = Number(row.status) === 1 ? 0 : 1;
    router.patch(`/master/vendor/${row.idvendor}/status`, { status: nextStatus });
  }

  function askDelete(row) {
    targetDelete = row;
    deleteOpen = true;
  }

  function confirmDelete() {
    if (!targetDelete) return;
    router.delete(`/master/vendor/${targetDelete.idvendor}`, {
      onFinish: () => {
        deleteOpen = false;
        targetDelete = null;
      }
    });
  }
</script>

<DashboardLayout title="Master Vendor">
  <DataTable
    title="Data Master Vendor"
    subtitle="Kelola vendor, badan hukum, status aktif/nonaktif, dan filter status"
    rowKey="idvendor"
    {columns}
    rows={vendors}
    searchKeys={['nama_vendor', 'badan_hukum']}
    showStatusFilter={true}
    statusKey="status"
    activeValue={1}
    createLabel="+ Tambah Vendor"
    onCreate={openCreate}
    onEdit={openEdit}
    onToggleStatus={toggleStatus}
    onDelete={askDelete}
  />

  {#if modalOpen}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
      <div class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-lg">
        <h3 class="text-base font-semibold text-slate-900">
          {editingRow ? 'Edit Vendor' : 'Tambah Vendor'}
        </h3>
        <form on:submit|preventDefault={submitForm} class="mt-4 space-y-4">
          <div>
            <label class="block text-sm font-medium text-slate-700">Nama Vendor</label>
            <input
              type="text"
              bind:value={form.nama_vendor}
              required
              class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
            />
          </div>

          <div>
            <label class="block text-sm font-medium text-slate-700">Badan Hukum</label>
            <select
              bind:value={form.badan_hukum}
              class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
            >
              <option value="P">PT</option>
              <option value="C">CV</option>
              <option value="U">UD</option>
            </select>
          </div>

          <div>
            <label class="block text-sm font-medium text-slate-700">Status</label>
            <select
              bind:value={form.status}
              class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
            >
              <option value={1}>Aktif</option>
              <option value={0}>Nonaktif</option>
            </select>
          </div>

          <div class="flex justify-end gap-2">
            <button
              type="button"
              on:click={() => (modalOpen = false)}
              class="rounded-lg border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50"
            >
              Batal
            </button>
            <button
              type="submit"
              class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800"
            >
              Simpan
            </button>
          </div>
        </form>
      </div>
    </div>
  {/if}

  <ConfirmDialog
    open={deleteOpen}
    title="Hapus Vendor"
    message={`Hapus vendor "${targetDelete?.nama_vendor ?? ''}"?`}
    confirmLabel="Hapus"
    danger={true}
    onConfirm={confirmDelete}
    onCancel={() => (deleteOpen = false)}
  />
</DashboardLayout>