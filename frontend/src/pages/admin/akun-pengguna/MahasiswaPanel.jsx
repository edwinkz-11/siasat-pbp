import { useEffect, useState } from "react";
import { listDosenRequest } from "../../../api/dosen";
import {
  createMahasiswaRequest,
  deleteMahasiswaRequest,
  listMahasiswaRequest,
  updateMahasiswaRequest,
} from "../../../api/mahasiswa";
import { listProdiRequest } from "../../../api/prodi";
import Alert from "../../../components/ui/Alert";
import ConfirmableActions from "../../../components/ui/ConfirmableActions";
import DataTable from "../../../components/ui/DataTable";
import EmptyState from "../../../components/ui/EmptyState";
import FormCard from "../../../components/ui/FormCard";
import FormField from "../../../components/ui/FormField";
import StatusBadge from "../../../components/ui/StatusBadge";
import useCrudPage from "../../../hooks/useCrudPage";

const STATUS_OPTIONS = ["AKTIF", "CUTI", "NONAKTIF", "LULUS", "DO"].map(
  (value) => ({ value, label: value }),
);

const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

const MAX_ANGKATAN = new Date().getFullYear() + 1;

const EMPTY_VALUES = {
  nim: "",
  nama: "",
  id_prodi: "",
  kode_dosen_pa: "",
  angkatan: String(new Date().getFullYear()),
  status_akademik: "AKTIF",
  email: "",
};

function toFormValues(mahasiswa) {
  return {
    nim: mahasiswa.nim,
    nama: mahasiswa.nama,
    id_prodi: String(mahasiswa.id_prodi),
    kode_dosen_pa: mahasiswa.kode_dosen_pa ?? "",
    angkatan: String(mahasiswa.angkatan),
    status_akademik: mahasiswa.status_akademik,
    email: mahasiswa.email,
  };
}

function validate(values) {
  const errors = {};
  const angkatan = Number(values.angkatan);

  if (!values.nim.trim()) {
    errors.nim = ["NIM wajib diisi."];
  } else if (!/^[A-Za-z0-9]+$/.test(values.nim.trim())) {
    errors.nim = ["NIM hanya boleh berisi huruf dan angka tanpa spasi."];
  }

  if (!values.nama.trim()) {
    errors.nama = ["Nama wajib diisi."];
  }

  if (!values.id_prodi) {
    errors.id_prodi = ["Program studi wajib dipilih."];
  }

  if (
    values.angkatan === "" ||
    !Number.isInteger(angkatan) ||
    angkatan < 1990 ||
    angkatan > MAX_ANGKATAN
  ) {
    errors.angkatan = [`Angkatan harus tahun antara 1990 dan ${MAX_ANGKATAN}.`];
  }

  if (!values.email.trim()) {
    errors.email = ["Email wajib diisi."];
  } else if (!EMAIL_PATTERN.test(values.email.trim())) {
    errors.email = ["Email harus berupa alamat email yang valid."];
  }

  return errors;
}

/**
 * Tab Mahasiswa pada Akun Pengguna (endpoint /api/admin/mahasiswa).
 * Akun role MAHASISWA dibuat bersamaan dengan data mahasiswa (BR-09), username sama dengan NIM.
 * Status akademik diatur di sini dan terpisah dari status aktif akun.
 */
function MahasiswaPanel() {
  const [prodiOptions, setProdiOptions] = useState([]);
  const [dosenOptions, setDosenOptions] = useState([]);

  const crud = useCrudPage({
    listRequest: listMahasiswaRequest,
    createRequest: createMahasiswaRequest,
    updateRequest: updateMahasiswaRequest,
    idKey: "nim",
    emptyValues: EMPTY_VALUES,
    toFormValues,
    validate,
  });

  useEffect(() => {
    let ignore = false;

    Promise.all([listProdiRequest(), listDosenRequest()])
      .then(([prodiResponse, dosenResponse]) => {
        if (!ignore) {
          setProdiOptions(
            prodiResponse.data.map((prodi) => ({
              value: String(prodi.id_prodi),
              label: `${prodi.kode_prodi} - ${prodi.nama_prodi} (${prodi.jenjang})`,
            })),
          );
          setDosenOptions(
            dosenResponse.data.map((dosen) => ({
              value: dosen.kode_dosen,
              label: `${dosen.kode_dosen} - ${dosen.nama_dosen}`,
            })),
          );
        }
      })
      .catch(() => {
        if (!ignore) {
          setProdiOptions([]);
          setDosenOptions([]);
        }
      });

    return () => {
      ignore = true;
    };
  }, []);

  const isEditing = crud.form?.mode === "edit";

  const columns = [
    { key: "nim", label: "NIM" },
    {
      key: "nama",
      label: "Mahasiswa",
      render: (mahasiswa) => (
        <>
          <strong>{mahasiswa.nama}</strong>
          <span className="app-table-sub">
            {mahasiswa.kode_prodi} - {mahasiswa.nama_prodi}, angkatan{" "}
            {mahasiswa.angkatan}
          </span>
        </>
      ),
    },
    {
      key: "status_akademik",
      label: "Status akademik",
      render: (mahasiswa) => <StatusBadge status={mahasiswa.status_akademik} />,
    },
    {
      key: "dosen_pa",
      label: "Dosen PA",
      render: (mahasiswa) => mahasiswa.nama_dosen_pa ?? "-",
    },
    {
      key: "akun",
      label: "Akun",
      render: (mahasiswa) => (
        <>
          <StatusBadge status={mahasiswa.is_aktif ? "AKTIF" : "NONAKTIF"} />
          <span className="app-table-sub">{mahasiswa.email}</span>
        </>
      ),
    },
    {
      key: "aksi",
      label: "Aksi",
      render: (mahasiswa) => (
        <ConfirmableActions
          disabled={crud.isBusy}
          actions={[
            {
              key: "edit",
              label: "Ubah",
              onClick: () => crud.openEditForm(mahasiswa),
            },
            {
              key: "delete",
              label: "Hapus",
              danger: true,
              confirm: "Hapus mahasiswa beserta akunnya?",
              onClick: () =>
                crud.runAction(() => deleteMahasiswaRequest(mahasiswa.nim)),
            },
          ]}
        />
      ),
    },
  ];

  const fields = [
    {
      name: "nim",
      label: "NIM",
      placeholder: "672026001",
      maxLength: 15,
      disabled: isEditing,
      hint: isEditing
        ? "NIM tidak dapat diubah."
        : "NIM menjadi username akun. Password awal: password123.",
    },
    {
      name: "nama",
      label: "Nama",
      placeholder: "Andi Pratama",
      maxLength: 100,
    },
    {
      name: "id_prodi",
      label: "Program studi",
      type: "select",
      options: [{ value: "", label: "Pilih program studi" }, ...prodiOptions],
    },
    {
      name: "kode_dosen_pa",
      label: "Dosen pembimbing akademik",
      type: "select",
      options: [{ value: "", label: "Belum ditentukan" }, ...dosenOptions],
    },
    {
      name: "angkatan",
      label: "Angkatan",
      type: "number",
      min: 1990,
      max: MAX_ANGKATAN,
      step: 1,
    },
    {
      name: "status_akademik",
      label: "Status akademik",
      type: "select",
      options: STATUS_OPTIONS,
      hint: "Terpisah dari status aktif akun. Mengubahnya tidak menutup login.",
    },
    {
      name: "email",
      label: "Email",
      type: "email",
      placeholder: "672026001@student.siasat.test",
      maxLength: 100,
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
          Tambah mahasiswa
        </button>
      </div>

      {crud.alert && <Alert type={crud.alert.type}>{crud.alert.message}</Alert>}

      {crud.form && (
        <FormCard
          title={isEditing ? "Ubah mahasiswa" : "Tambah mahasiswa"}
          submitLabel="Simpan mahasiswa"
          isSubmitting={crud.isSubmitting}
          onSubmit={crud.handleSubmit}
          onCancel={crud.closeForm}
        >
          {fields.map((field) => (
            <FormField
              key={field.name}
              idPrefix="mahasiswa"
              value={crud.values[field.name]}
              errors={crud.fieldErrors[field.name]}
              onChange={crud.handleChange}
              {...field}
            />
          ))}
        </FormCard>
      )}

      {crud.isLoading && <EmptyState text="Memuat data mahasiswa..." />}

      {crud.loadError && <Alert>{crud.loadError}</Alert>}

      {crud.items?.length === 0 && (
        <EmptyState
          icon="users"
          title="Belum ada mahasiswa"
          text="Klik Tambah mahasiswa untuk membuat data pertama."
        />
      )}

      {crud.items?.length > 0 && (
        <DataTable
          columns={columns}
          rows={crud.items}
          getRowKey={(mahasiswa) => mahasiswa.nim}
        />
      )}
    </div>
  );
}

export default MahasiswaPanel;
