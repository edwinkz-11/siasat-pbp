import { useState } from "react";
import {
  createDosenRequest,
  deleteDosenRequest,
  listDosenRequest,
  updateDosenRequest,
} from "../../../api/dosen";
import Alert from "../../../components/ui/Alert";
import ConfirmableActions from "../../../components/ui/ConfirmableActions";
import DataTable from "../../../components/ui/DataTable";
import EmptyState from "../../../components/ui/EmptyState";
import FormCard from "../../../components/ui/FormCard";
import FormField from "../../../components/ui/FormField";
import StatusBadge from "../../../components/ui/StatusBadge";
import useCrudPage from "../../../hooks/useCrudPage";

const EMPTY_VALUES = {
  kode_dosen: "",
  nama_dosen: "",
  nidn: "",
  username: "",
  email: "",
};

function toFormValues(dosen) {
  return {
    kode_dosen: dosen.kode_dosen,
    nama_dosen: dosen.nama_dosen,
    nidn: dosen.nidn ?? "",
    username: dosen.username,
    email: dosen.email,
  };
}

const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

function validate(values) {
  const errors = {};

  if (!values.kode_dosen.trim()) {
    errors.kode_dosen = ["Kode dosen wajib diisi."];
  } else if (!/^[A-Za-z0-9]+$/.test(values.kode_dosen.trim())) {
    errors.kode_dosen = [
      "Kode dosen hanya boleh berisi huruf dan angka tanpa spasi.",
    ];
  }

  if (!values.nama_dosen.trim()) {
    errors.nama_dosen = ["Nama dosen wajib diisi."];
  }

  if (values.nidn.trim() && !/^[0-9]+$/.test(values.nidn.trim())) {
    errors.nidn = ["NIDN hanya boleh berisi angka."];
  }

  if (!values.username.trim()) {
    errors.username = ["Username wajib diisi."];
  } else if (!/^[A-Za-z0-9._-]+$/.test(values.username.trim())) {
    errors.username = [
      "Username hanya boleh berisi huruf, angka, titik, garis bawah, dan tanda hubung.",
    ];
  }

  if (!values.email.trim()) {
    errors.email = ["Email wajib diisi."];
  } else if (!EMAIL_PATTERN.test(values.email.trim())) {
    errors.email = ["Email harus berupa alamat email yang valid."];
  }

  return errors;
}

/**
 * Tab Dosen pada Akun Pengguna (endpoint /api/admin/dosen).
 * Akun role DOSEN dibuat bersamaan dengan data dosen (BR-09) memakai password awal.
 * Kode dan username tidak dapat diubah setelah dibuat.
 */
function DosenPanel() {
  const crud = useCrudPage({
    listRequest: listDosenRequest,
    createRequest: createDosenRequest,
    updateRequest: updateDosenRequest,
    idKey: "kode_dosen",
    emptyValues: EMPTY_VALUES,
    toFormValues,
    validate,
  });

  const [cari, setCari] = useState("");
  const isEditing = crud.form?.mode === "edit";

  const columns = [
    { key: "kode_dosen", label: "Kode" },
    {
      key: "nama_dosen",
      label: "Dosen",
      render: (dosen) => (
        <>
          <strong>{dosen.nama_dosen}</strong>
          <span className="app-table-sub">NIDN {dosen.nidn ?? "-"}</span>
        </>
      ),
    },
    {
      key: "akun",
      label: "Akun",
      render: (dosen) => (
        <>
          {dosen.username}
          <span className="app-table-sub">{dosen.email}</span>
        </>
      ),
    },
    {
      key: "status",
      label: "Status akun",
      render: (dosen) => (
        <StatusBadge status={dosen.is_aktif ? "AKTIF" : "NONAKTIF"} />
      ),
    },
    {
      key: "dipakai",
      label: "Dipakai oleh",
      render: (dosen) => (
        <>
          {dosen.jumlah_kelas} kelas
          <span className="app-table-sub">
            {dosen.jumlah_mahasiswa_pa} mahasiswa PA
          </span>
        </>
      ),
    },
    {
      key: "aksi",
      label: "Aksi",
      render: (dosen) => (
        <ConfirmableActions
          disabled={crud.isBusy}
          actions={[
            {
              key: "edit",
              label: "Ubah",
              onClick: () => crud.openEditForm(dosen),
            },
            {
              key: "delete",
              label: "Hapus",
              danger: true,
              confirm: "Hapus dosen beserta akunnya?",
              onClick: () =>
                crud.runAction(() => deleteDosenRequest(dosen.kode_dosen)),
            },
          ]}
        />
      ),
    },
  ];

  const kata = cari.trim().toLowerCase();
  const tampil = (crud.items ?? []).filter(
    (dosen) =>
      `${dosen.kode_dosen} ${dosen.nama_dosen}`.toLowerCase().includes(kata),
  );

  const fields = [
    {
      name: "kode_dosen",
      label: "Kode dosen",
      placeholder: "D004",
      maxLength: 10,
      disabled: isEditing,
      hint: isEditing
        ? "Kode tidak dapat diubah karena dipakai oleh data lain."
        : "Huruf dan angka tanpa spasi, maksimal 10 karakter.",
    },
    {
      name: "nama_dosen",
      label: "Nama dosen",
      placeholder: "Budi Santoso, M.Kom.",
      maxLength: 100,
    },
    {
      name: "nidn",
      label: "NIDN (opsional)",
      placeholder: "0600000001",
      maxLength: 20,
    },
    {
      name: "username",
      label: "Username akun",
      placeholder: "dosen4",
      maxLength: 50,
      disabled: isEditing,
      hint: isEditing
        ? "Username tidak dapat diubah."
        : "Password awal akun: password123.",
    },
    {
      name: "email",
      label: "Email",
      type: "email",
      placeholder: "dosen4@siasat.test",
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
          Tambah dosen
        </button>
        <FormField
          idPrefix="dosen"
          name="cari"
          label="Cari nama atau kode dosen"
          type="search"
          value={cari}
          onChange={(event) => setCari(event.target.value)}
        />
      </div>

      {crud.alert && <Alert type={crud.alert.type}>{crud.alert.message}</Alert>}

      {crud.form && (
        <FormCard
          title={isEditing ? "Ubah dosen" : "Tambah dosen"}
          submitLabel="Simpan dosen"
          isSubmitting={crud.isSubmitting}
          onSubmit={crud.handleSubmit}
          onCancel={crud.closeForm}
        >
          {fields.map((field) => (
            <FormField
              key={field.name}
              idPrefix="dosen"
              value={crud.values[field.name]}
              errors={crud.fieldErrors[field.name]}
              onChange={crud.handleChange}
              {...field}
            />
          ))}
        </FormCard>
      )}

      {crud.isLoading && <EmptyState text="Memuat data dosen..." />}

      {crud.loadError && <Alert>{crud.loadError}</Alert>}

      {crud.items?.length === 0 && (
        <EmptyState
          icon="users"
          title="Belum ada dosen"
          text="Klik Tambah dosen untuk membuat data pertama."
        />
      )}

      {crud.items?.length > 0 && tampil.length === 0 && (
        <EmptyState title="Tidak ada dosen yang cocok" />
      )}

      {tampil.length > 0 && (
        <DataTable
          columns={columns}
          rows={tampil}
          getRowKey={(dosen) => dosen.kode_dosen}
        />
      )}
    </div>
  );
}

export default DosenPanel;
