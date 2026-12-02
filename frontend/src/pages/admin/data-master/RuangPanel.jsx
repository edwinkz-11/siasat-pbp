import {
  createRuangRequest,
  deleteRuangRequest,
  listRuangRequest,
  updateRuangRequest,
} from "../../../api/ruang";
import Alert from "../../../components/ui/Alert";
import ConfirmableActions from "../../../components/ui/ConfirmableActions";
import DataTable from "../../../components/ui/DataTable";
import EmptyState from "../../../components/ui/EmptyState";
import FormCard from "../../../components/ui/FormCard";
import FormField from "../../../components/ui/FormField";
import useCrudPage from "../../../hooks/useCrudPage";

const EMPTY_VALUES = { kode_ruang: "", nama_ruang: "", kapasitas: "40" };

const FIELDS = [
  {
    name: "kode_ruang",
    label: "Kode ruang",
    placeholder: "FTI-401",
    maxLength: 20,
    hint: "Huruf, angka, dan tanda hubung tanpa spasi, maksimal 20 karakter.",
  },
  {
    name: "nama_ruang",
    label: "Nama ruang",
    placeholder: "Ruang Teori 401",
    maxLength: 50,
  },
  {
    name: "kapasitas",
    label: "Kapasitas (orang)",
    type: "number",
    min: 1,
    max: 1000,
    step: 1,
  },
];

function toFormValues(ruang) {
  return {
    kode_ruang: ruang.kode_ruang,
    nama_ruang: ruang.nama_ruang,
    kapasitas: String(ruang.kapasitas),
  };
}

function validate(values) {
  const errors = {};
  const kapasitas = Number(values.kapasitas);

  if (!values.kode_ruang.trim()) {
    errors.kode_ruang = ["Kode ruang wajib diisi."];
  } else if (!/^[A-Za-z0-9-]+$/.test(values.kode_ruang.trim())) {
    errors.kode_ruang = [
      "Kode ruang hanya boleh berisi huruf, angka, dan tanda hubung tanpa spasi.",
    ];
  }

  if (!values.nama_ruang.trim()) {
    errors.nama_ruang = ["Nama ruang wajib diisi."];
  }

  if (
    values.kapasitas === "" ||
    !Number.isInteger(kapasitas) ||
    kapasitas < 1 ||
    kapasitas > 1000
  ) {
    errors.kapasitas = ["Kapasitas harus bilangan bulat 1 sampai 1000."];
  }

  return errors;
}

/**
 * Tab Ruang pada Data Master (endpoint /api/admin/ruang).
 * Ruang yang sudah dipakai jadwal kelas tidak dapat dihapus.
 */
function RuangPanel() {
  const crud = useCrudPage({
    listRequest: listRuangRequest,
    createRequest: createRuangRequest,
    updateRequest: updateRuangRequest,
    idKey: "id_ruang",
    emptyValues: EMPTY_VALUES,
    toFormValues,
    validate,
  });

  const columns = [
    { key: "kode_ruang", label: "Kode" },
    { key: "nama_ruang", label: "Nama ruang" },
    { key: "kapasitas", label: "Kapasitas", align: "right" },
    { key: "jumlah_jadwal", label: "Jadwal", align: "right" },
    {
      key: "aksi",
      label: "Aksi",
      render: (ruang) => (
        <ConfirmableActions
          disabled={crud.isBusy}
          actions={[
            {
              key: "edit",
              label: "Ubah",
              onClick: () => crud.openEditForm(ruang),
            },
            {
              key: "delete",
              label: "Hapus",
              danger: true,
              confirm: "Hapus ruang ini?",
              onClick: () =>
                crud.runAction(() => deleteRuangRequest(ruang.id_ruang)),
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
          Tambah ruang
        </button>
      </div>

      {crud.alert && <Alert type={crud.alert.type}>{crud.alert.message}</Alert>}

      {crud.form && (
        <FormCard
          title={crud.form.mode === "create" ? "Tambah ruang" : "Ubah ruang"}
          submitLabel="Simpan ruang"
          isSubmitting={crud.isSubmitting}
          onSubmit={crud.handleSubmit}
          onCancel={crud.closeForm}
        >
          {FIELDS.map((field) => (
            <FormField
              key={field.name}
              idPrefix="ruang"
              value={crud.values[field.name]}
              errors={crud.fieldErrors[field.name]}
              onChange={crud.handleChange}
              {...field}
            />
          ))}
        </FormCard>
      )}

      {crud.isLoading && <EmptyState text="Memuat data ruang..." />}

      {crud.loadError && <Alert>{crud.loadError}</Alert>}

      {crud.items?.length === 0 && (
        <EmptyState
          icon="master-data"
          title="Belum ada ruang"
          text="Klik Tambah ruang untuk membuat data pertama."
        />
      )}

      {crud.items?.length > 0 && (
        <DataTable
          columns={columns}
          rows={crud.items}
          getRowKey={(ruang) => ruang.id_ruang}
          minWidth={560}
        />
      )}
    </div>
  );
}

export default RuangPanel;
