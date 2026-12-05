import { useEffect, useState } from "react";
import {
  activatePeriodeRequest,
  createPeriodeRequest,
  deactivatePeriodeRequest,
  deletePeriodeRequest,
  listPeriodeRequest,
  updatePeriodeRequest,
} from "../../api/periode";
import { getDasborRequest } from "../../api/dasbor";
import Alert from "../../components/ui/Alert";
import ConfirmableActions from "../../components/ui/ConfirmableActions";
import DataTable from "../../components/ui/DataTable";
import EmptyState from "../../components/ui/EmptyState";
import FormCard from "../../components/ui/FormCard";
import FormField from "../../components/ui/FormField";
import PageHeader from "../../components/ui/PageHeader";
import StatusBadge from "../../components/ui/StatusBadge";
import useCrudPage from "../../hooks/useCrudPage";

const SEMESTER_OPTIONS = ["GANJIL", "GENAP", "PENDEK"].map((value) => ({
  value,
  label: value.charAt(0) + value.slice(1).toLowerCase(),
}));

const EMPTY_VALUES = {
  tahun_ajaran: "",
  tipe_semester: "GANJIL",
  tgl_mulai: "",
  tgl_selesai: "",
  reg_ulang_buka: "",
  reg_ulang_tutup: "",
  krs_buka: "",
  krs_tutup: "",
};

const FIELDS = [
  {
    name: "tahun_ajaran",
    label: "Tahun ajaran",
    type: "text",
    placeholder: "2026/2027",
    hint: "Dua tahun berurutan, misalnya 2026/2027.",
  },
  {
    name: "tipe_semester",
    label: "Tipe semester",
    type: "select",
    options: SEMESTER_OPTIONS,
  },
  { name: "tgl_mulai", label: "Tanggal mulai", type: "date" },
  { name: "tgl_selesai", label: "Tanggal selesai", type: "date" },
  {
    name: "reg_ulang_buka",
    label: "Registrasi ulang dibuka",
    type: "datetime-local",
  },
  {
    name: "reg_ulang_tutup",
    label: "Registrasi ulang ditutup",
    type: "datetime-local",
  },
  { name: "krs_buka", label: "KRS dibuka", type: "datetime-local" },
  { name: "krs_tutup", label: "KRS ditutup", type: "datetime-local" },
];

const dateFormatter = new Intl.DateTimeFormat("id-ID", {
  day: "numeric",
  month: "short",
  year: "numeric",
});

const dateTimeFormatter = new Intl.DateTimeFormat("id-ID", {
  day: "numeric",
  month: "short",
  year: "numeric",
  hour: "2-digit",
  minute: "2-digit",
});

function formatDate(value) {
  return dateFormatter.format(new Date(`${value}T00:00`));
}

function formatDateTime(value) {
  return dateTimeFormatter.format(new Date(value));
}

function toFormValues(periode) {
  return Object.fromEntries(
    Object.keys(EMPTY_VALUES).map((name) => [name, periode[name]]),
  );
}

function validate(values) {
  const errors = {};

  FIELDS.forEach(({ name, label }) => {
    if (!values[name]) {
      errors[name] = [`${label} wajib diisi.`];
    }
  });

  const tahun = values.tahun_ajaran.match(/^(\d{4})\/(\d{4})$/);

  if (values.tahun_ajaran && !tahun) {
    errors.tahun_ajaran = ["Tahun ajaran harus berformat 2026/2027."];
  } else if (tahun && Number(tahun[2]) !== Number(tahun[1]) + 1) {
    errors.tahun_ajaran = ["Tahun ajaran harus berurutan, misalnya 2026/2027."];
  }

  const pairs = [
    ["tgl_mulai", "tgl_selesai", "Tanggal selesai harus setelah tanggal mulai."],
    [
      "reg_ulang_buka",
      "reg_ulang_tutup",
      "Penutupan registrasi ulang harus setelah pembukaannya.",
    ],
    ["krs_buka", "krs_tutup", "Penutupan KRS harus setelah pembukaannya."],
  ];

  pairs.forEach(([start, end, message]) => {
    if (values[start] && values[end] && values[end] <= values[start]) {
      errors[end] = [message];
    }
  });

  return errors;
}

/**
 * Manajemen periode akademik oleh Admin (endpoint /api/admin/periode).
 * Hanya satu periode yang boleh aktif, dan periode yang sudah dipakai data lain tidak bisa dihapus.
 */
function PeriodeAkademikPage() {
  const crud = useCrudPage({
    listRequest: listPeriodeRequest,
    createRequest: createPeriodeRequest,
    updateRequest: updatePeriodeRequest,
    idKey: "id_periode",
    emptyValues: EMPTY_VALUES,
    toFormValues,
    validate,
  });

  const [belumDinilai, setBelumDinilai] = useState(0);

  // Dihitung ulang setiap daftar periode dimuat, karena periode aktif bisa berganti.
  useEffect(() => {
    let ignore = false;

    getDasborRequest()
      .then((response) => {
        if (!ignore) {
          setBelumDinilai(response.data.kelas_belum_dinilai);
        }
      })
      .catch(() => {});

    return () => {
      ignore = true;
    };
  }, [crud.items]);

  const peringatan =
    belumDinilai > 0 ? ` ${belumDinilai} kelas belum dinilai lengkap.` : "";

  const columns = [
    {
      key: "periode",
      label: "Periode",
      render: (periode) => (
        <>
          <strong>{periode.tahun_ajaran}</strong>
          <span className="app-table-sub">{periode.tipe_semester}</span>
        </>
      ),
    },
    {
      key: "perkuliahan",
      label: "Perkuliahan",
      render: (periode) => (
        <>
          {formatDate(periode.tgl_mulai)}
          <span className="app-table-sub">
            s.d. {formatDate(periode.tgl_selesai)}
          </span>
        </>
      ),
    },
    {
      key: "reg_ulang",
      label: "Registrasi ulang",
      render: (periode) => (
        <>
          <StatusBadge status={periode.status_reg_ulang} />
          <span className="app-table-sub app-nowrap">
            {formatDateTime(periode.reg_ulang_buka)}
          </span>
          <span className="app-table-sub app-nowrap">
            s.d. {formatDateTime(periode.reg_ulang_tutup)}
          </span>
        </>
      ),
    },
    {
      key: "krs",
      label: "KRS",
      render: (periode) => (
        <>
          <StatusBadge status={periode.status_krs} />
          <span className="app-table-sub app-nowrap">
            {formatDateTime(periode.krs_buka)}
          </span>
          <span className="app-table-sub app-nowrap">
            s.d. {formatDateTime(periode.krs_tutup)}
          </span>
        </>
      ),
    },
    {
      key: "status",
      label: "Status",
      render: (periode) => (
        <StatusBadge status={periode.is_aktif ? "AKTIF" : "TIDAK_AKTIF"} />
      ),
    },
    {
      key: "aksi",
      label: "Aksi",
      render: (periode) => (
        <ConfirmableActions
          disabled={crud.isBusy}
          actions={[
            {
              key: "edit",
              label: "Ubah",
              onClick: () => crud.openEditForm(periode),
            },
            ...(periode.is_aktif
              ? [
                  {
                    key: "deactivate",
                    label: "Nonaktifkan",
                    confirm: `Nonaktifkan?${peringatan}`,
                    onClick: () =>
                      crud.runAction(() =>
                        deactivatePeriodeRequest(periode.id_periode),
                      ),
                  },
                ]
              : [
                  {
                    key: "activate",
                    label: "Aktifkan",
                    primary: true,
                    confirm: `Aktifkan periode ini?${peringatan}`,
                    onClick: () =>
                      crud.runAction(() =>
                        activatePeriodeRequest(periode.id_periode),
                      ),
                  },
                  {
                    key: "delete",
                    label: "Hapus",
                    danger: true,
                    confirm: "Hapus periode ini?",
                    onClick: () =>
                      crud.runAction(() =>
                        deletePeriodeRequest(periode.id_periode),
                      ),
                  },
                ]),
          ]}
        />
      ),
    },
  ];

  return (
    <div className="app-stack">
      <PageHeader
        title="Periode Akademik"
        description="Hanya satu periode yang bisa aktif."
      />

      <div className="app-toolbar">
        <button
          type="button"
          className="app-button"
          onClick={crud.openCreateForm}
          disabled={crud.form !== null}
        >
          Tambah periode
        </button>
      </div>

      {belumDinilai > 0 && (
        <Alert type="warning">
          {belumDinilai} kelas pada periode aktif belum dinilai lengkap. Setelah periode
          diganti atau dinonaktifkan, dosen tidak bisa lagi mengisi nilainya.
        </Alert>
      )}

      {crud.alert && <Alert type={crud.alert.type}>{crud.alert.message}</Alert>}

      {crud.form && (
        <FormCard
          title={
            crud.form.mode === "create" ? "Tambah periode baru" : "Ubah periode"
          }
          submitLabel="Simpan periode"
          isSubmitting={crud.isSubmitting}
          onSubmit={crud.handleSubmit}
          onCancel={crud.closeForm}
        >
          {FIELDS.map((field) => (
            <FormField
              key={field.name}
              idPrefix="periode"
              value={crud.values[field.name]}
              errors={crud.fieldErrors[field.name]}
              onChange={crud.handleChange}
              {...field}
            />
          ))}
        </FormCard>
      )}

      {crud.isLoading && <EmptyState text="Memuat data periode..." />}

      {crud.loadError && <Alert>{crud.loadError}</Alert>}

      {crud.items?.length === 0 && (
        <EmptyState
          icon="period"
          title="Belum ada periode akademik"
          text="Klik Tambah periode untuk membuat periode pertama."
        />
      )}

      {crud.items?.length > 0 && (
        <DataTable
          columns={columns}
          rows={crud.items}
          getRowKey={(periode) => periode.id_periode}
        />
      )}
    </div>
  );
}

export default PeriodeAkademikPage;
