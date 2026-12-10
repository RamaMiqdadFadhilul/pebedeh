<script>
  import { router } from '@inertiajs/svelte';
  import DashboardLayout from '@/layouts/DashboardLayout.svelte';
  import DataTable from '@/components/DataTable.svelte';
  import ConfirmDialog from '@/components/ConfirmDialog.svelte';

  export let users = [];
  export let roles = [];

  let modalOpen = false;
  let editingRow = null;
  let form = { username: '', password: '', idrole: '' };

  let deleteOpen = false;
  let targetDelete = null;

  const columns = [
    { key: 'iduser', label: 'ID', align: 'center' },
    { key: 'username', label: 'Username' },
    { key: 'nama_role', label: 'Role' }
  ];

  function openCreate() {
    editingRow = null;
    form = { username: '', password: '', idrole: roles[0]?.idrole ?? '' };
    modalOpen = true;
  }

  function openEdit(row) {
    editingRow = row;
    form = { username: row.username ?? '', password: '', idrole: row.idrole ?? '' };
    modalOpen = true;
  }

  function submitForm() {
    if (!form.username.trim() || !form.idrole) return;
    if (!editingRow && !form.password.trim()) return;

    if (editingRow) {
      router.put(`/master/user/${editingRow.iduser}`, form, {
        onSuccess: () => (modalOpen = false)
      });
    } else {
      router.post('/master/user', form, {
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
    router.delete(`/master/user/${targetDelete.iduser}`, {
      onFinish: () => {
        deleteOpen = false;
        targetDelete = null;
      }
    });
  }
</script>

<DashboardLayout title="Master User">
  <DataTable
    title="Data Master User"
    subtitle="Kelola data user dan relasi role (password disembunyikan)"
    rowKey="iduser"
    {columns}
    rows={users}
    searchKeys={['username', 'nama_role']}
    createLabel="+ Tambah User"
    onCreate={openCreate}
    onEdit={openEdit}
    onDelete={askDelete}
  />

  {#if modalOpen}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
      <div class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-lg">
        <h3 class="text-base font-semibold text-slate-900">
          {editingRow ? 'Edit User' : 'Tambah User'}
        </h3>
        <form on:submit|preventDefault={submitForm} class="mt-4 space-y-4">
          <div>
            <label class="block text-sm font-medium text-slate-700">Username</label>
            <input
              type="text"
              bind:value={form.username}
              required
              class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
            />
          </div>

          <div>
            <label class="block text-sm font-medium text-slate-700">
              Password {editingRow ? '(kosongkan jika tidak diubah)' : ''}
            </label>
            <input
              type="password"
              bind:value={form.password}
              required={!editingRow}
              class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
            />
          </div>

          <div>
            <label class="block text-sm font-medium text-slate-700">Role</label>
            <select
              bind:value={form.idrole}
              required
              class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
            >
              {#each roles as r}
                <option value={r.idrole}>{r.nama_role}</option>
              {/each}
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
    title="Hapus User"
    message={`Hapus user "${targetDelete?.username ?? ''}"?`}
    confirmLabel="Hapus"
    danger={true}
    onConfirm={confirmDelete}
    onCancel={() => (deleteOpen = false)}
  />
</DashboardLayout>