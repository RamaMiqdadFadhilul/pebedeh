<script>
  import { router } from '@inertiajs/svelte';
  import DashboardLayout from '@/layouts/DashboardLayout.svelte';
  import DataTable from '@/components/DataTable.svelte';
  import ConfirmDialog from '@/components/ConfirmDialog.svelte';

  export let roles = [];

  let modalOpen = false;
  let editingRow = null;
  let namaRole = '';

  let deleteOpen = false;
  let targetDelete = null;

  const columns = [
    { key: 'nama_role', label: 'Nama Role' }
  ];

  function openCreate() {
    editingRow = null;
    namaRole = '';
    modalOpen = true;
  }

  function openEdit(row) {
    editingRow = row;
    namaRole = row.nama_role ?? '';
    modalOpen = true;
  }

  function submitForm() {
    if (!namaRole.trim()) return;
    if (editingRow) {
      router.put(`/master/role/${editingRow.idrole}`, { nama_role: namaRole.trim() }, {
        onSuccess: () => (modalOpen = false)
      });
    } else {
      router.post('/master/role', { nama_role: namaRole.trim() }, {
        onSuccess: () => (modalOpen = false)
      });
    }
  }

  function askDelete(row) {
    targetDelete = row;
    deleteOpen = true;
  }

  function confirmDelete() {
    if (!targetDelete) return;
    router.delete(`/master/role/${targetDelete.idrole}`, {
      onFinish: () => {
        deleteOpen = false;
        targetDelete = null;
      }
    });
  }
</script>

<DashboardLayout title="Master Role">
  <DataTable
    title="Data Master Role"
    subtitle="Kelola data role sesuai PDM"
    rowKey="idrole"
    {columns}
    rows={roles}
    searchKeys={['nama_role']}
    createLabel="+ Tambah Role"
    onCreate={openCreate}
    onEdit={openEdit}
    onDelete={askDelete}
  />

  {#if modalOpen}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
      <div class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-lg">
        <h3 class="text-base font-semibold text-slate-900">
          {editingRow ? 'Edit Role' : 'Tambah Role'}
        </h3>
        <form on:submit|preventDefault={submitForm} class="mt-4 space-y-4">
          <div>
            <label class="block text-sm font-medium text-slate-700">Nama Role</label>
            <input
              type="text"
              bind:value={namaRole}
              required
              class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
            />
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
    title="Hapus Role"
    message={`Hapus role "${targetDelete?.nama_role ?? ''}"?`}
    confirmLabel="Hapus"
    danger={true}
    onConfirm={confirmDelete}
    onCancel={() => (deleteOpen = false)}
  />
</DashboardLayout>