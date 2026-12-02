import { useState } from "react";
import {
  activateAkunRequest,
  createAkunRequest,
  deactivateAkunRequest,
  deleteAkunRequest,
  listAkunRequest,
  resetPasswordAkunRequest,
} from "../../../api/akun";
import Alert from "../../../components/ui/Alert";
import ConfirmableActions from "../../../components/ui/ConfirmableActions";
import DataTable from "../../../components/ui/DataTable";
import EmptyState from "../../../components/ui/EmptyState";
import FormCard from "../../../components/ui/FormCard";
import FormField from "../../../components/ui/FormField";
import StatusBadge from "../../../components/ui/StatusBadge";
import useCrudPage from "../../../hooks/useCrudPage";

const ROLE_OPTIONS = [
  { value: "", label: "Semua role" },
  { value: "ADMIN", label: "Admin" },
  { value: "DOSEN", label: "Dosen" },
  { value: "MAHASISWA", label: "Mahasiswa" },
];

const EMPTY_VALUES = { username: "", email: "" };

const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

/**
 * Akun hanya dibuat dari sini untuk role ADMIN, sehingga tidak ada pengeditan lewat formulir.
 */
function updateNotSupported() {
  return Promise.reject(new Error("Akun tidak dapat diubah dari formulir."));
}

function toFormValues(akun) {
  return { username: akun.username, email: akun.email };
}

function validate(values) {
  const errors = {};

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

function formatLastLogin(value) {
  if (!value) {
    return "Belum pernah masuk";
  }

  return new Intl.DateTimeFormat("id-ID", {
    dateStyle: "medium",
    timeStyle: "short",
  }).format(new Date(value.replace(" ", "T")));
}

/**
 * Tab Semua Akun pada Akun Pengguna (endpoint /api/admin/akun).
 * Admin dapat mengaktifkan, menonaktifkan, mereset password, dan menambah akun admin.
 * Akun dosen dan mahasiswa dibuat dan dihapus lewat data masing-masing.
 */
function AkunPanel() {
  const [roleFilter, setRoleFilter] = useState("");

  const crud = useCrudPage({
    listRequest: listAkunRequest,
    createRequest: createAkunRequest,
    updateRequest: updateNotSupported,
    idKey: "id_akun",
    emptyValues: EMPTY_VALUES,
    toFormValues,
    validate,
  });

  const rows = (crud.items ?? []).filter(
    (akun) => roleFilter === "" || akun.role === roleFilter,
  );

  const columns = [
    {
      key: "username",
      label: "Akun",
      render: (akun) => (
        <>
          <strong>{akun.username}</strong>
          <span className="app-table-sub">{akun.email}</span>
        </>
      ),
    },
    { key: "nama", label: "Nama", render: (akun) => akun.nama ?? "-" },
    {
      key: "role",
      label: "Role",
      render: (akun) => <span className="app-badge app-badge--neutral">{akun.role}</span>,
    },
    {
      key: "status",
      label: "Status",
      render: (akun) => (
        <StatusBadge status={akun.is_aktif ? "AKTIF" : "NONAKTIF"} />
      ),
    },
    {
      key: "last_login",
      label: "Terakhir masuk",
      render: (akun) => formatLastLogin(akun.last_login),
    },
    {
      key: "aksi",
      label: "Aksi",
      render: (akun) => {
        const actions = [
          akun.is_aktif
            ? {
                key: "deactivate",
                label: "Nonaktifkan",
                confirm: "Nonaktifkan akun ini?",
                onClick: () =>
                  crud.runAction(() => deactivateAkunRequest(akun.id_akun)),
              }
            : {
                key: "activate",
                label: "Aktifkan",
                onClick: () =>
                  crud.runAction(() => activateAkunRequest(akun.id_akun)),
              },
          {
            key: "reset",
            label: "Reset password",
            confirm: "Reset ke password123?",
            onClick: () =>
              crud.runAction(() => resetPasswordAkunRequest(akun.id_akun)),
          },
        ];

        if (akun.role === "ADMIN") {
          actions.push({
            key: "delete",
            label: "Hapus",
            danger: true,
            confirm: "Hapus akun admin ini?",
            onClick: () => crud.runAction(() => deleteAkunRequest(akun.id_akun)),
          });
        }

        return <ConfirmableActions disabled={crud.isBusy} actions={actions} />;
      },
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
          Tambah akun admin
        </button>
        <FormField
          idPrefix="akun"
          name="role_filter"
          label="Tampilkan role"
          type="select"
          value={roleFilter}
          onChange={(event) => setRoleFilter(event.target.value)}
          options={ROLE_OPTIONS}
        />
      </div>

      {crud.alert && <Alert type={crud.alert.type}>{crud.alert.message}</Alert>}

      {crud.form && (
        <FormCard
          title="Tambah akun admin"
          submitLabel="Simpan akun"
          isSubmitting={crud.isSubmitting}
          onSubmit={crud.handleSubmit}
          onCancel={crud.closeForm}
        >
          <FormField
            idPrefix="akun"
            name="username"
            label="Username"
            placeholder="admin2"
            maxLength={50}
            hint="Password awal akun: password123."
            value={crud.values.username}
            errors={crud.fieldErrors.username}
            onChange={crud.handleChange}
          />
          <FormField
            idPrefix="akun"
            name="email"
            label="Email"
            type="email"
            placeholder="admin2@siasat.test"
            maxLength={100}
            value={crud.values.email}
            errors={crud.fieldErrors.email}
            onChange={crud.handleChange}
          />
        </FormCard>
      )}

      {crud.isLoading && <EmptyState text="Memuat data akun..." />}

      {crud.loadError && <Alert>{crud.loadError}</Alert>}

      {crud.items && rows.length === 0 && (
        <EmptyState
          icon="users"
          title="Tidak ada akun"
          text="Tidak ada akun dengan role yang dipilih."
        />
      )}

      {rows.length > 0 && (
        <DataTable
          columns={columns}
          rows={rows}
          getRowKey={(akun) => akun.id_akun}
        />
      )}
    </div>
  );
}

export default AkunPanel;
