import {
  createSkalaNilaiRequest,
  deleteSkalaNilaiRequest,
  listSkalaNilaiRequest,
  updateSkalaNilaiRequest,
} from "../../../api/skala-nilai";
import Alert from "../../../components/ui/Alert";
import ConfirmableActions from "../../../components/ui/ConfirmableActions";
import DataTable from "../../../components/ui/DataTable";
import EmptyState from "../../../components/ui/EmptyState";
import FormCard from "../../../components/ui/FormCard";
import FormField from "../../../components/ui/FormField";
import useCrudPage from "../../../hooks/useCrudPage";

const EMPTY_VALUES = {
  nilai_huruf: "",
  bobot: "0",
  nilai_min: "0",
  nilai_max: "0",
};

const DECIMAL_FIELDS = [
  { name: "bobot", label: "Bobot", max: 4 },
  { name: "nilai_min", label: "Nilai minimum", max: 100 },
  { name: "nilai_max", label: "Nilai maksimum", max: 100 },
];

function toFormValues(skala) {
  return {
    nilai_huruf: skala.nilai_huruf,
    bobot: skala.bobot,
    nilai_min: skala.nilai_min,
    nilai_max: skala.nilai_max,
  };
}

function validate(values) {
  const errors = {};

  if (!values.nilai_huruf.trim()) {
    errors.nilai_huruf = ["Nilai huruf wajib diisi."];
  } else if (!/^[A-Za-z]{1,2}$/.test(values.nilai_huruf.trim())) {
    errors.nilai_huruf = [
      "Nilai huruf hanya boleh 1 atau 2 huruf tanpa angka dan spasi.",
    ];
  }

  DECIMAL_FIELDS.forEach(({ name, label, max }) => {
    const value = values[name];

    if (value === "") {
      errors[name] = [`${label} wajib diisi.`];
    } else if (!/^\d+(\.\d{1,2})?$/.test(value)) {
      errors[name] = [
        `${label} harus angka tidak negatif dengan maksimal 2 angka di belakang koma.`,
      ];
    } else if (Number(value) > max) {
      errors[name] = [`${label} maksimal ${max}.`];
    }
  });

  if (!errors.nilai_min && !errors.nilai_max && Number(values.nilai_min) > Number(values.nilai_max)) {
    errors.nilai_min = ["Nilai minimum tidak boleh lebih besar dari nilai maksimum."];
  }

  return errors;
}

/**
 * Tab Skala Nilai pada Data Master (endpoint /api/admin/skala-nilai).
 * Rentang nilai tidak boleh bertabrakan dengan nilai huruf lain (dicek server).
 * Nilai huruf tidak dapat diubah setelah dibuat karena dipakai oleh data nilai.
 */
function SkalaNilaiPanel() {
  const crud = useCrudPage({
    listRequest: listSkalaNilaiRequest,
    createRequest: createSkalaNilaiRequest,
    updateRequest: updateSkalaNilaiRequest,
    idKey: "nilai_huruf",
    emptyValues: EMPTY_VALUES,
    toFormValues,
    validate,
  });

  const isEditing = crud.form?.mode === "edit";

  const columns = [
    { key: "nilai_huruf", label: "Nilai huruf" },
    { key: "bobot", label: "Bobot", align: "right" },
    {
      key: "rentang",
      label: "Rentang nilai",
      render: (skala) => `${skala.nilai_min} - ${skala.nilai_max}`,
    },
    { key: "jumlah_nilai", label: "Dipakai", align: "right" },
    {
      key: "aksi",
      label: "Aksi",
      render: (skala) => (
        <ConfirmableActions
          disabled={crud.isBusy}
          actions={[
            {
              key: "edit",
              label: "Ubah",
              onClick: () => crud.openEditForm(skala),
            },
            {
              key: "delete",
              label: "Hapus",
              danger: true,
              confirm: "Hapus nilai huruf ini?",
              onClick: () =>
                crud.runAction(() =>
                  deleteSkalaNilaiRequest(skala.nilai_huruf),
                ),
            },
          ]}
        />
      ),
    },
  ];

  const fields = [
    {
      name: "nilai_huruf",
      label: "Nilai huruf",
      placeholder: "AB",
      maxLength: 2,
      disabled: isEditing,
      hint: isEditing
        ? "Nilai huruf tidak dapat diubah karena dipakai oleh data nilai."
        : "1 atau 2 huruf, misalnya A atau AB.",
    },
    ...DECIMAL_FIELDS.map(({ name, label, max }) => ({
      name,
      label,
      type: "number",
      min: 0,
      max,
      step: "0.01",
      hint:
        name === "bobot" ? "Bobot 0 sampai 4, maksimal 2 angka di belakang koma." : undefined,
    })),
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
          Tambah nilai huruf
        </button>
      </div>

      {crud.alert && <Alert type={crud.alert.type}>{crud.alert.message}</Alert>}

      {crud.form && (
        <FormCard
          title={isEditing ? "Ubah nilai huruf" : "Tambah nilai huruf"}
          submitLabel="Simpan nilai huruf"
          isSubmitting={crud.isSubmitting}
          onSubmit={crud.handleSubmit}
          onCancel={crud.closeForm}
        >
          {fields.map((field) => (
            <FormField
              key={field.name}
              idPrefix="skala"
              value={crud.values[field.name]}
              errors={crud.fieldErrors[field.name]}
              onChange={crud.handleChange}
              {...field}
            />
          ))}
        </FormCard>
      )}

      {crud.isLoading && <EmptyState text="Memuat skala nilai..." />}

      {crud.loadError && <Alert>{crud.loadError}</Alert>}

      {crud.items?.length === 0 && (
        <EmptyState
          icon="master-data"
          title="Belum ada skala nilai"
          text="Klik Tambah nilai huruf untuk membuat data pertama."
        />
      )}

      {crud.items?.length > 0 && (
        <DataTable
          columns={columns}
          rows={crud.items}
          getRowKey={(skala) => skala.nilai_huruf}
          minWidth={560}
        />
      )}
    </div>
  );
}

export default SkalaNilaiPanel;
