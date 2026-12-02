import { useEffect, useState } from "react";
import {
  createMatakuliahRequest,
  deleteMatakuliahRequest,
  listMatakuliahRequest,
  updateMatakuliahRequest,
} from "../../../api/matakuliah";
import { listProdiRequest } from "../../../api/prodi";
import Alert from "../../../components/ui/Alert";
import ConfirmableActions from "../../../components/ui/ConfirmableActions";
import DataTable from "../../../components/ui/DataTable";
import EmptyState from "../../../components/ui/EmptyState";
import FormCard from "../../../components/ui/FormCard";
import FormField from "../../../components/ui/FormField";
import useCrudPage from "../../../hooks/useCrudPage";

const EMPTY_VALUES = {
  kode_mk: "",
  id_prodi: "",
  nama_mk: "",
  sks_teori: "2",
  sks_praktik: "0",
  semester_paket: "",
};

function toFormValues(matakuliah) {
  return {
    kode_mk: matakuliah.kode_mk,
    id_prodi: String(matakuliah.id_prodi),
    nama_mk: matakuliah.nama_mk,
    sks_teori: String(matakuliah.sks_teori),
    sks_praktik: String(matakuliah.sks_praktik),
    semester_paket:
      matakuliah.semester_paket === null
        ? ""
        : String(matakuliah.semester_paket),
  };
}

function isIntegerBetween(value, min, max) {
  const number = Number(value);

  return value !== "" && Number.isInteger(number) && number >= min && number <= max;
}

function validate(values) {
  const errors = {};

  if (!values.kode_mk.trim()) {
    errors.kode_mk = ["Kode mata kuliah wajib diisi."];
  } else if (!/^[A-Za-z0-9]+$/.test(values.kode_mk.trim())) {
    errors.kode_mk = [
      "Kode mata kuliah hanya boleh berisi huruf dan angka tanpa spasi.",
    ];
  }

  if (!values.id_prodi) {
    errors.id_prodi = ["Program studi wajib dipilih."];
  }

  if (!values.nama_mk.trim()) {
    errors.nama_mk = ["Nama mata kuliah wajib diisi."];
  }

  if (!isIntegerBetween(values.sks_teori, 0, 10)) {
    errors.sks_teori = ["SKS teori harus bilangan bulat 0 sampai 10."];
  }

  if (!isIntegerBetween(values.sks_praktik, 0, 10)) {
    errors.sks_praktik = ["SKS praktik harus bilangan bulat 0 sampai 10."];
  }

  if (
    !errors.sks_teori &&
    !errors.sks_praktik &&
    Number(values.sks_teori) + Number(values.sks_praktik) < 1
  ) {
    errors.sks_teori = ["Total SKS harus minimal 1."];
  }

  if (values.semester_paket !== "" && !isIntegerBetween(values.semester_paket, 1, 14)) {
    errors.semester_paket = ["Semester paket harus bilangan bulat 1 sampai 14."];
  }

  return errors;
}

/**
 * Tab Mata Kuliah pada Data Master (endpoint /api/admin/matakuliah).
 * Total SKS dihitung server dari SKS teori ditambah SKS praktik (BR-05).
 * Kode tidak dapat diubah setelah dibuat karena dipakai oleh kelas.
 */
function MatakuliahPanel() {
  const [prodiOptions, setProdiOptions] = useState([]);

  const crud = useCrudPage({
    listRequest: listMatakuliahRequest,
    createRequest: createMatakuliahRequest,
    updateRequest: updateMatakuliahRequest,
    idKey: "kode_mk",
    emptyValues: EMPTY_VALUES,
    toFormValues,
    validate,
  });

  useEffect(() => {
    let ignore = false;

    listProdiRequest()
      .then((response) => {
        if (!ignore) {
          setProdiOptions(
            response.data.map((prodi) => ({
              value: String(prodi.id_prodi),
              label: `${prodi.kode_prodi} - ${prodi.nama_prodi} (${prodi.jenjang})`,
            })),
          );
        }
      })
      .catch(() => {
        if (!ignore) {
          setProdiOptions([]);
        }
      });

    return () => {
      ignore = true;
    };
  }, []);

  const isEditing = crud.form?.mode === "edit";
  const totalSks =
    (Number(crud.values.sks_teori) || 0) + (Number(crud.values.sks_praktik) || 0);

  const columns = [
    { key: "kode_mk", label: "Kode" },
    {
      key: "nama_mk",
      label: "Mata kuliah",
      render: (matakuliah) => (
        <>
          <strong>{matakuliah.nama_mk}</strong>
          <span className="app-table-sub">
            {matakuliah.kode_prodi} - {matakuliah.nama_prodi}
          </span>
        </>
      ),
    },
    {
      key: "sks",
      label: "SKS",
      render: (matakuliah) => (
        <>
          {matakuliah.sks}
          <span className="app-table-sub">
            Teori {matakuliah.sks_teori} - Praktik {matakuliah.sks_praktik}
          </span>
        </>
      ),
    },
    {
      key: "semester_paket",
      label: "Semester",
      render: (matakuliah) => matakuliah.semester_paket ?? "-",
    },
    { key: "jumlah_kelas", label: "Kelas", align: "right" },
    {
      key: "aksi",
      label: "Aksi",
      render: (matakuliah) => (
        <ConfirmableActions
          disabled={crud.isBusy}
          actions={[
            {
              key: "edit",
              label: "Ubah",
              onClick: () => crud.openEditForm(matakuliah),
            },
            {
              key: "delete",
              label: "Hapus",
              danger: true,
              confirm: "Hapus mata kuliah ini?",
              onClick: () =>
                crud.runAction(() =>
                  deleteMatakuliahRequest(matakuliah.kode_mk),
                ),
            },
          ]}
        />
      ),
    },
  ];

  const fields = [
    {
      name: "kode_mk",
      label: "Kode mata kuliah",
      placeholder: "TC101",
      maxLength: 15,
      disabled: isEditing,
      hint: isEditing
        ? "Kode tidak dapat diubah karena dipakai oleh kelas."
        : "Huruf dan angka tanpa spasi, maksimal 15 karakter.",
    },
    {
      name: "id_prodi",
      label: "Program studi",
      type: "select",
      options: [{ value: "", label: "Pilih program studi" }, ...prodiOptions],
    },
    {
      name: "nama_mk",
      label: "Nama mata kuliah",
      placeholder: "Algoritma dan Pemrograman",
      maxLength: 150,
    },
    {
      name: "semester_paket",
      label: "Semester paket (opsional)",
      type: "number",
      min: 1,
      max: 14,
      step: 1,
    },
    {
      name: "sks_teori",
      label: "SKS teori",
      type: "number",
      min: 0,
      max: 10,
      step: 1,
    },
    {
      name: "sks_praktik",
      label: "SKS praktik",
      type: "number",
      min: 0,
      max: 10,
      step: 1,
      hint: `Total SKS: ${totalSks} (teori ditambah praktik).`,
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
          Tambah mata kuliah
        </button>
      </div>

      {crud.alert && <Alert type={crud.alert.type}>{crud.alert.message}</Alert>}

      {crud.form && (
        <FormCard
          title={isEditing ? "Ubah mata kuliah" : "Tambah mata kuliah"}
          submitLabel="Simpan mata kuliah"
          isSubmitting={crud.isSubmitting}
          onSubmit={crud.handleSubmit}
          onCancel={crud.closeForm}
        >
          {fields.map((field) => (
            <FormField
              key={field.name}
              idPrefix="matakuliah"
              value={crud.values[field.name]}
              errors={crud.fieldErrors[field.name]}
              onChange={crud.handleChange}
              {...field}
            />
          ))}
        </FormCard>
      )}

      {crud.isLoading && <EmptyState text="Memuat data mata kuliah..." />}

      {crud.loadError && <Alert>{crud.loadError}</Alert>}

      {crud.items?.length === 0 && (
        <EmptyState
          icon="master-data"
          title="Belum ada mata kuliah"
          text="Klik Tambah mata kuliah untuk membuat data pertama."
        />
      )}

      {crud.items?.length > 0 && (
        <DataTable
          columns={columns}
          rows={crud.items}
          getRowKey={(matakuliah) => matakuliah.kode_mk}
        />
      )}
    </div>
  );
}

export default MatakuliahPanel;
