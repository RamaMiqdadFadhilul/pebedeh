<script>
  import { router } from '@inertiajs/svelte';
  import DashboardLayout from '@/layouts/DashboardLayout.svelte';
  import DataTable from '@/components/DataTable.svelte';
  import ConfirmDialog from '@/components/ConfirmDialog.svelte';

  export let satuans = [];

  let modalOpen = false;
  let editingRow = null;
  let form = { nama_satuan: '', status: 1 };

  let deleteOpen = false;
  let targetDelete = null;

  const columns = [
    { key: 'idsatuan', label: 'ID', align: 'center' },
    { key: 'nama_satuan', label: 'Nama Satuan' },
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
    form = { nama_satuan: '', status: 1 };
    modalOpen = true;
  }

  function openEdit(row) {
    editingRow = row;
    form = { nama_satuan: row.nama_satuan ?? '', status: Number(row.status ?? 1) };
    modalOpen = true;
  }

  function submitForm() {
    if (!form.nama_satuan.trim()) return;
    const payload = { nama_satuan: form.nama_satuan.trim(), status: Number(form.status) };
    if (editingRow) {
      router.put(`/master/satuan/${editingRow.idsatuan}`, payload, {
        onSuccess: () => (modalOpen = false)
      });
    } else {
      router.post('/master/satuan', payload, {
        onSuccess: () => (modalOpen = false)
      });
    }
  }

  function toggleStatus(row) {
    const nextStatus = Number(row.status) === 1 ? 0 : 1;
    router.patch(`/master/satuan/${row.idsatuan}/status`, { status: nextStatus });
  }

  function askDelete(row) {
    targetDelete = row;
    deleteOpen = true;
  }

  function confirmDelete() {
    if (!targetDelete) return;
    router.delete(`/master/satuan/${targetDelete.idsatuan}`, {
      onFinish: () => {
        deleteOpen = false;
        targetDelete = null;
      }
    });
  }
</script>

<DashboardLayout title="Master Satuan">
  <DataTable
    title="Data Master Satuan"
    subtitle="Kelola satuan barang, status aktif/nonaktif, dan filter status"
    rowKey="idsatuan"
    {columns}
    rows={satuans}
    searchKeys={['nama_satuan']}
    showStatusFilter={true}
    statusKey="status"
    activeValue={1}
    createLabel="+ Tambah Satuan"
    onCreate={openCreate}
    onEdit={openEdit}
    onToggleStatus={toggleStatus}
    onDelete={askDelete}
  />

  {#if modalOpen}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
      <div class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-lg">
        <h3 class="text-base font-semibold text-slate-900">
          {editingRow ? 'Edit Satuan' : 'Tambah Satuan'}
        </h3>
        <form on:submit|preventDefault={submitForm} class="mt-4 space-y-4">
          <div>
            <label class="block text-sm font-medium text-slate-700">Nama Satuan</label>
            <input
              type="text"
              bind:value={form.nama_satuan}
              required
              class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
            />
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
    title="Hapus Satuan"
    message={`Hapus satuan "${targetDelete?.nama_satuan ?? ''}"?`}
    confirmLabel="Hapus"
    danger={true}
    onConfirm={confirmDelete}
    onCancel={() => (deleteOpen = false)}
  />
</DashboardLayout>