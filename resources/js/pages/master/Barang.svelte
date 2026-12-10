<script>
  import { router } from '@inertiajs/svelte';
  import DashboardLayout from '@/layouts/DashboardLayout.svelte';
  import DataTable from '@/components/DataTable.svelte';
  import ConfirmDialog from '@/components/ConfirmDialog.svelte';

  export let barangs = [];
  export let satuans = [];

  let modalOpen = false;
  let editingRow = null;
  let form = {
    nama: '',
    jenis: 'F',
    idsatuan: '',
    harga: 0,
    status: 1
  };

  let deleteOpen = false;
  let targetDelete = null;

  const jenisMap = {
    F: { label: 'Food (F)', variant: 'info' },
    B: { label: 'Beverage (B)', variant: 'success' },
    H: { label: 'Household (H)', variant: 'neutral' }
  };

  const columns = [
    { key: 'nama', label: 'Nama Barang' },
    {
      key: 'jenis',
      label: 'Jenis',
      align: 'center',
      badge: (val) => {
        const key = String(val ?? '').trim().toUpperCase();
        return jenisMap[key] ?? { label: val || '-', variant: 'neutral' };
      }
    },
    { key: 'nama_satuan', label: 'Satuan' },
    {
      key: 'harga',
      label: 'Harga Dasar',
      align: 'right',
      format: (val) => `Rp ${Number(val || 0).toLocaleString('id-ID')}`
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
    form = {
      nama: '',
      jenis: 'F',
      idsatuan: satuans[0]?.idsatuan ?? '',
      harga: 0,
      status: 1
    };
    modalOpen = true;
  }

  function openEdit(row) {
    editingRow = row;
    form = {
      nama: row.nama ?? '',
      jenis: String(row.jenis ?? 'F').trim().toUpperCase(),
      idsatuan: row.idsatuan ?? '',
      harga: Number(row.harga ?? 0),
      status: Number(row.status ?? 1)
    };
    modalOpen = true;
  }

  function submitForm() {
    if (!form.nama.trim() || !form.idsatuan) return;
    const payload = {
      nama: form.nama.trim(),
      jenis: form.jenis,
      idsatuan: Number(form.idsatuan),
      harga: Number(form.harga),
      status: Number(form.status)
    };
    if (editingRow) {
      router.put(`/master/barang/${editingRow.idbarang}`, payload, {
        onSuccess: () => (modalOpen = false)
      });
    } else {
      router.post('/master/barang', payload, {
        onSuccess: () => (modalOpen = false)
      });
    }
  }

  function toggleStatus(row) {
    const nextStatus = Number(row.status) === 1 ? 0 : 1;
    router.patch(`/master/barang/${row.idbarang}/status`, { status: nextStatus });
  }

  function askDelete(row) {
    targetDelete = row;
    deleteOpen = true;
  }

  function confirmDelete() {
    if (!targetDelete) return;
    router.delete(`/master/barang/${targetDelete.idbarang}`, {
      onFinish: () => {
        deleteOpen = false;
        targetDelete = null;
      }
    });
  }
</script>

<DashboardLayout title="Master Barang">
  <DataTable
    title="Data Master Barang"
    subtitle="Kelola barang, satuan, harga dasar, status aktif/nonaktif, dan filter status"
    rowKey="idbarang"
    {columns}
    rows={barangs}
    searchKeys={['nama', 'nama_satuan', 'jenis']}
    showStatusFilter={true}
    statusKey="status"
    activeValue={1}
    createLabel="+ Tambah Barang"
    onCreate={openCreate}
    onEdit={openEdit}
    onToggleStatus={toggleStatus}
    onDelete={askDelete}
  />

  {#if modalOpen}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
      <div class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-lg">
        <h3 class="text-base font-semibold text-slate-900">
          {editingRow ? 'Edit Barang' : 'Tambah Barang'}
        </h3>
        <form on:submit|preventDefault={submitForm} class="mt-4 space-y-4">
          <div>
            <label class="block text-sm font-medium text-slate-700">Nama Barang</label>
            <input
              type="text"
              bind:value={form.nama}
              required
              class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
            />
          </div>

          <div>
            <label class="block text-sm font-medium text-slate-700">Jenis</label>
            <select
              bind:value={form.jenis}
              class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
            >
              <option value="F">Food (F)</option>
              <option value="B">Beverage (B)</option>
              <option value="H">Household (H)</option>
            </select>
          </div>

          <div>
            <label class="block text-sm font-medium text-slate-700">Satuan</label>
            <select
              bind:value={form.idsatuan}
              required
              class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
            >
              {#each satuans as s}
                <option value={s.idsatuan}>{s.nama_satuan}</option>
              {/each}
            </select>
          </div>

          <div>
            <label class="block text-sm font-medium text-slate-700">Harga Dasar (Rp)</label>
            <input
              type="number"
              min="0"
              step="1"
              bind:value={form.harga}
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
    title="Hapus Barang"
    message={`Hapus barang "${targetDelete?.nama ?? ''}"?`}
    confirmLabel="Hapus"
    danger={true}
    onConfirm={confirmDelete}
    onCancel={() => (deleteOpen = false)}
  />
</DashboardLayout>