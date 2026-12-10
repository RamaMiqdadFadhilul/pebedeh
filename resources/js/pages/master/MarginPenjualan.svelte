<script>
  import { router } from '@inertiajs/svelte';
  import DashboardLayout from '@/layouts/DashboardLayout.svelte';
  import DataTable from '@/components/DataTable.svelte';
  import ConfirmDialog from '@/components/ConfirmDialog.svelte';

  export let margins = [];
  export let users = [];

  let modalOpen = false;
  let editingRow = null;
  let form = {
    persen: 10,
    status: 1,
    iduser: ''
  };

  let deleteOpen = false;
  let targetDelete = null;

  const columns = [
    {
      key: 'persen',
      label: 'Persentase Margin',
      align: 'right',
      format: (val) => `${Number(val || 0)}%`
    },
    {
      key: 'status',
      label: 'Status Margin',
      align: 'center',
      badge: (val) =>
        Number(val) === 1
          ? { label: 'Aktif', variant: 'success' }
          : { label: 'Nonaktif', variant: 'danger' }
    },
    { key: 'username', label: 'User' }
  ];

  function openCreate() {
    editingRow = null;
    form = { persen: 10, status: 1, iduser: users[0]?.iduser ?? '' };
    modalOpen = true;
  }

  function openEdit(row) {
    editingRow = row;
    form = {
      persen: Number(row.persen ?? 0),
      status: Number(row.status ?? 1),
      iduser: row.iduser ?? ''
    };
    modalOpen = true;
  }

  function submitForm() {
    if (!form.iduser) return;
    const payload = {
      persen: Number(form.persen),
      status: Number(form.status),
      iduser: Number(form.iduser)
    };
    if (editingRow) {
      router.put(`/master/margin-penjualan/${editingRow.idmargin_penjualan}`, payload, {
        onSuccess: () => (modalOpen = false)
      });
    } else {
      router.post('/master/margin-penjualan', payload, {
        onSuccess: () => (modalOpen = false)
      });
    }
  }

  function toggleStatus(row) {
    const nextStatus = Number(row.status) === 1 ? 0 : 1;
    router.patch(`/master/margin-penjualan/${row.idmargin_penjualan}/status`, { status: nextStatus });
  }

  function askDelete(row) {
    targetDelete = row;
    deleteOpen = true;
  }

  function confirmDelete() {
    if (!targetDelete) return;
    router.delete(`/master/margin-penjualan/${targetDelete.idmargin_penjualan}`, {
      onFinish: () => {
        deleteOpen = false;
        targetDelete = null;
      }
    });
  }
</script>

<DashboardLayout title="Master Margin Penjualan">
  <DataTable
    title="Data Master Margin Penjualan"
    subtitle="Kelola persentase margin penjualan, status aktif/nonaktif, dan relasi user"
    rowKey="idmargin_penjualan"
    {columns}
    rows={margins}
    searchKeys={['username', 'persen']}
    showStatusFilter={true}
    statusKey="status"
    activeValue={1}
    createLabel="+ Tambah Margin"
    onCreate={openCreate}
    onEdit={openEdit}
    onToggleStatus={toggleStatus}
    onDelete={askDelete}
  />

  {#if modalOpen}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
      <div class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-lg">
        <h3 class="text-base font-semibold text-slate-900">
          {editingRow ? 'Edit Margin Penjualan' : 'Tambah Margin Penjualan'}
        </h3>
        <form on:submit|preventDefault={submitForm} class="mt-4 space-y-4">
          <div>
            <label class="block text-sm font-medium text-slate-700">Persentase Margin (%)</label>
            <input
              type="number"
              min="0"
              max="100"
              step="0.5"
              bind:value={form.persen}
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

          <div>
            <label class="block text-sm font-medium text-slate-700">User</label>
            <select
              bind:value={form.iduser}
              required
              class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
            >
              {#each users as u}
                <option value={u.iduser}>{u.username}</option>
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
    title="Hapus Margin Penjualan"
    message={`Hapus margin ${targetDelete?.persen ?? ''}%?`}
    confirmLabel="Hapus"
    danger={true}
    onConfirm={confirmDelete}
    onCancel={() => (deleteOpen = false)}
  />
</DashboardLayout>