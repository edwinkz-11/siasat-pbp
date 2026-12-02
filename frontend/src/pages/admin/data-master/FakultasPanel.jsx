import {
  createFakultasRequest,
  deleteFakultasRequest,
  listFakultasRequest,
  updateFakultasRequest,
} from "../../../api/fakultas";
import Alert from "../../../components/ui/Alert";
import ConfirmableActions from "../../../components/ui/ConfirmableActions";
import DataTable from "../../../components/ui/DataTable";
import EmptyState from "../../../components/ui/EmptyState";
import FormCard from "../../../components/ui/FormCard";
import FormField from "../../../components/ui/FormField";
import useCrudPage from "../../../hooks/useCrudPage";

const EMPTY_VALUES = { kode_fakultas: "", nama_fakultas: "" };

const FIELDS = [
  {
    name: "kode_fakultas",
    label: "Kode fakultas",
    placeholder: "FTI",
    maxLength: 10,
    hint: "Huruf dan angka tanpa spasi, maksimal 10 karakter.",
  },
  {
    name: "nama_fakultas",
    label: "Nama fakultas",
    placeholder: "Fakultas Teknologi Informasi",
    maxLength: 100,
  },
];

function toFormValues(fakultas) {
  return {
    kode_fakultas: fakultas.kode_fakultas,
    nama_fakultas: fakultas.nama_fakultas,
  };
}

function validate(values) {
  const errors = {};

  if (!values.kode_fakultas.trim()) {
    errors.kode_fakultas = ["Kode fakultas wajib diisi."];
  } else if (!/^[A-Za-z0-9]+$/.test(values.kode_fakultas.trim())) {
    errors.kode_fakultas = [
      "Kode fakultas hanya boleh berisi huruf dan angka tanpa spasi.",
    ];
  }

  if (!values.nama_fakultas.trim()) {
    errors.nama_fakultas = ["Nama fakultas wajib diisi."];
  }

  return errors;
}

/**
 * Tab Fakultas pada Data Master (endpoint /api/admin/fakultas).
 * Fakultas yang masih memiliki program studi tidak dapat dihapus.
 */
function FakultasPanel() {
  const crud = useCrudPage({
    listRequest: listFakultasRequest,
    createRequest: createFakultasRequest,
    updateRequest: updateFakultasRequest,
    idKey: "id_fakultas",
    emptyValues: EMPTY_VALUES,
    toFormValues,
    validate,
  });

  const columns = [
    { key: "kode_fakultas", label: "Kode" },
    { key: "nama_fakultas", label: "Nama fakultas" },
    {
      key: "jumlah_prodi",
      label: "Program studi",
      align: "right",
    },
    {
      key: "aksi",
      label: "Aksi",
      render: (fakultas) => (
        <ConfirmableActions
          disabled={crud.isBusy}
          actions={[
            {
              key: "edit",
              label: "Ubah",
              onClick: () => crud.openEditForm(fakultas),
            },
            {
              key: "delete",
              label: "Hapus",
              danger: true,
              confirm: "Hapus fakultas ini?",
              onClick: () =>
                crud.runAction(() =>
                  deleteFakultasRequest(fakultas.id_fakultas),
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
          Tambah fakultas
        </button>
      </div>

      {crud.alert && <Alert type={crud.alert.type}>{crud.alert.message}</Alert>}

      {crud.form && (
        <FormCard
          title={
            crud.form.mode === "create" ? "Tambah fakultas" : "Ubah fakultas"
          }
          submitLabel="Simpan fakultas"
          isSubmitting={crud.isSubmitting}
          onSubmit={crud.handleSubmit}
          onCancel={crud.closeForm}
        >
          {FIELDS.map((field) => (
            <FormField
              key={field.name}
              idPrefix="fakultas"
              value={crud.values[field.name]}
              errors={crud.fieldErrors[field.name]}
              onChange={crud.handleChange}
              {...field}
            />
          ))}
        </FormCard>
      )}

      {crud.isLoading && <EmptyState text="Memuat data fakultas..." />}

      {crud.loadError && <Alert>{crud.loadError}</Alert>}

      {crud.items?.length === 0 && (
        <EmptyState
          icon="master-data"
          title="Belum ada fakultas"
          text="Klik Tambah fakultas untuk membuat data pertama."
        />
      )}

      {crud.items?.length > 0 && (
        <DataTable
          columns={columns}
          rows={crud.items}
          getRowKey={(fakultas) => fakultas.id_fakultas}
          minWidth={560}
        />
      )}
    </div>
  );
}

export default FakultasPanel;
