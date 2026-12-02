import {
  createKategoriKeaktifanRequest,
  deleteKategoriKeaktifanRequest,
  listKategoriKeaktifanRequest,
  updateKategoriKeaktifanRequest,
} from "../../../api/kategori-keaktifan";
import Alert from "../../../components/ui/Alert";
import ConfirmableActions from "../../../components/ui/ConfirmableActions";
import DataTable from "../../../components/ui/DataTable";
import EmptyState from "../../../components/ui/EmptyState";
import FormCard from "../../../components/ui/FormCard";
import FormField from "../../../components/ui/FormField";
import useCrudPage from "../../../hooks/useCrudPage";

const EMPTY_VALUES = { nama_kategori: "" };

function toFormValues(kategori) {
  return { nama_kategori: kategori.nama_kategori };
}

function validate(values) {
  const errors = {};

  if (!values.nama_kategori.trim()) {
    errors.nama_kategori = ["Nama kategori wajib diisi."];
  }

  return errors;
}

/**
 * Tab Kategori pada halaman Keaktifan (endpoint /api/admin/kategori-keaktifan).
 * Kategori yang sudah dipakai kegiatan tidak dapat dihapus.
 */
function KategoriPanel() {
  const crud = useCrudPage({
    listRequest: listKategoriKeaktifanRequest,
    createRequest: createKategoriKeaktifanRequest,
    updateRequest: updateKategoriKeaktifanRequest,
    idKey: "id_kategori",
    emptyValues: EMPTY_VALUES,
    toFormValues,
    validate,
  });

  const columns = [
    { key: "nama_kategori", label: "Kategori" },
    { key: "jumlah_kegiatan", label: "Kegiatan", align: "right" },
    {
      key: "aksi",
      label: "Aksi",
      render: (kategori) => (
        <ConfirmableActions
          disabled={crud.isBusy}
          actions={[
            {
              key: "edit",
              label: "Ubah",
              onClick: () => crud.openEditForm(kategori),
            },
            {
              key: "delete",
              label: "Hapus",
              danger: true,
              confirm: "Hapus kategori ini?",
              onClick: () =>
                crud.runAction(() =>
                  deleteKategoriKeaktifanRequest(kategori.id_kategori),
                ),
            },
          ]}
        />
      ),
    },
  ];

  return (
    <div className="app-stack">
      <div className="app-toolbar">
        <button
          type="button"
          className="app-button"
          onClick={crud.openCreateForm}
          disabled={crud.form !== null}
        >
          Tambah kategori
        </button>
      </div>

      {crud.alert && <Alert type={crud.alert.type}>{crud.alert.message}</Alert>}

      {crud.form && (
        <FormCard
          title={
            crud.form.mode === "create" ? "Tambah kategori" : "Ubah kategori"
          }
          submitLabel="Simpan kategori"
          isSubmitting={crud.isSubmitting}
          onSubmit={crud.handleSubmit}
          onCancel={crud.closeForm}
        >
          <FormField
            idPrefix="kategori"
            name="nama_kategori"
            label="Nama kategori"
            maxLength={50}
            placeholder="Contoh: Organisasi"
            value={crud.values.nama_kategori}
            errors={crud.fieldErrors.nama_kategori}
            onChange={crud.handleChange}
          />
        </FormCard>
      )}

      {crud.isLoading && <EmptyState text="Memuat data kategori..." />}

      {crud.loadError && <Alert>{crud.loadError}</Alert>}

      {crud.items?.length === 0 && (
        <EmptyState
          icon="activity"
          title="Belum ada kategori"
          text="Klik Tambah kategori untuk membuat data pertama."
        />
      )}

      {crud.items?.length > 0 && (
        <DataTable
          columns={columns}
          rows={crud.items}
          getRowKey={(kategori) => kategori.id_kategori}
          minWidth={480}
        />
      )}
    </div>
  );
}

export default KategoriPanel;
