import { useEffect, useState } from "react";
import {
  activatePeriodeRequest,
  createPeriodeRequest,
  deactivatePeriodeRequest,
  deletePeriodeRequest,
  listPeriodeRequest,
  updatePeriodeRequest,
} from "../../api/periode";
import Icon from "../../components/ui/Icon";
import PageHeader from "../../components/ui/PageHeader";
import StatusBadge from "../../components/ui/StatusBadge";

const SEMESTER_OPTIONS = ["GANJIL", "GENAP", "PENDEK"];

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
  { name: "tipe_semester", label: "Tipe semester", type: "select" },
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

function PeriodeField({ field, value, errors, onChange }) {
  const id = `periode-${field.name}`;
  const hasError = Boolean(errors?.length);
  const describedBy = hasError ? `${id}-error` : undefined;

  return (
    <div className="app-field">
      <label htmlFor={id}>{field.label}</label>
      {field.type === "select" ? (
        <select
          id={id}
          name={field.name}
          value={value}
          onChange={onChange}
          aria-invalid={hasError}
          aria-describedby={describedBy}
        >
          {SEMESTER_OPTIONS.map((option) => (
            <option key={option} value={option}>
              {option.charAt(0) + option.slice(1).toLowerCase()}
            </option>
          ))}
        </select>
      ) : (
        <input
          id={id}
          name={field.name}
          type={field.type}
          placeholder={field.placeholder}
          value={value}
          onChange={onChange}
          aria-invalid={hasError}
          aria-describedby={describedBy}
        />
      )}
      {field.hint && !hasError && (
        <p className="app-field-hint">{field.hint}</p>
      )}
      {hasError && (
        <p id={`${id}-error`} className="app-field-error">
          {errors[0]}
        </p>
      )}
    </div>
  );
}

function PeriodeForm({
  title,
  values,
  fieldErrors,
  isSubmitting,
  onChange,
  onSubmit,
  onCancel,
}) {
  return (
    <section className="app-card">
      <h2 className="app-card-title">{title}</h2>
      <form className="app-form app-form--wide" onSubmit={onSubmit} noValidate>
        <div className="app-form-grid">
          {FIELDS.map((field) => (
            <PeriodeField
              key={field.name}
              field={field}
              value={values[field.name]}
              errors={fieldErrors[field.name]}
              onChange={onChange}
            />
          ))}
        </div>
        <div className="app-form-actions">
          <button type="submit" className="app-button" disabled={isSubmitting}>
            {isSubmitting ? "Menyimpan..." : "Simpan periode"}
          </button>
          <button
            type="button"
            className="app-button app-button--ghost"
            onClick={onCancel}
            disabled={isSubmitting}
          >
            Batal
          </button>
        </div>
      </form>
    </section>
  );
}

const CONFIRM_LABELS = {
  activate: "Aktifkan periode ini?",
  delete: "Hapus periode ini?",
};

function PeriodeRow({
  periode,
  pending,
  isBusy,
  onEdit,
  onAskConfirm,
  onCancelConfirm,
  onConfirm,
  onDeactivate,
}) {
  const isPending = pending?.id === periode.id_periode;

  return (
    <tr>
      <td>
        <strong>{periode.tahun_ajaran}</strong>
        <span className="app-table-sub">{periode.tipe_semester}</span>
      </td>
      <td>
        {formatDate(periode.tgl_mulai)}
        <span className="app-table-sub">
          s.d. {formatDate(periode.tgl_selesai)}
        </span>
      </td>
      <td>
        <StatusBadge status={periode.status_reg_ulang} />
        <span className="app-table-sub">
          {formatDateTime(periode.reg_ulang_buka)} -{" "}
          {formatDateTime(periode.reg_ulang_tutup)}
        </span>
      </td>
      <td>
        <StatusBadge status={periode.status_krs} />
        <span className="app-table-sub">
          {formatDateTime(periode.krs_buka)} -{" "}
          {formatDateTime(periode.krs_tutup)}
        </span>
      </td>
      <td>
        <StatusBadge status={periode.is_aktif ? "AKTIF" : "TIDAK_AKTIF"} />
      </td>
      <td>
        {isPending ? (
          <div className="app-row-actions">
            <span className="app-row-confirm">
              {CONFIRM_LABELS[pending.type]}
            </span>
            <button
              type="button"
              className={`app-button app-button--small ${
                pending.type === "delete" ? "app-button--danger" : ""
              }`}
              onClick={onConfirm}
              disabled={isBusy}
            >
              Ya
            </button>
            <button
              type="button"
              className="app-button app-button--small app-button--ghost"
              onClick={onCancelConfirm}
              disabled={isBusy}
            >
              Batal
            </button>
          </div>
        ) : (
          <div className="app-row-actions">
            <button
              type="button"
              className="app-button app-button--small app-button--ghost"
              onClick={() => onEdit(periode)}
              disabled={isBusy}
            >
              Ubah
            </button>
            {periode.is_aktif ? (
              <button
                type="button"
                className="app-button app-button--small app-button--ghost"
                onClick={() => onDeactivate(periode)}
                disabled={isBusy}
              >
                Nonaktifkan
              </button>
            ) : (
              <>
                <button
                  type="button"
                  className="app-button app-button--small"
                  onClick={() => onAskConfirm(periode, "activate")}
                  disabled={isBusy}
                >
                  Aktifkan
                </button>
                <button
                  type="button"
                  className="app-button app-button--small app-button--ghost"
                  onClick={() => onAskConfirm(periode, "delete")}
                  disabled={isBusy}
                >
                  Hapus
                </button>
              </>
            )}
          </div>
        )}
      </td>
    </tr>
  );
}

/**
 * Manajemen periode akademik oleh Admin (endpoint /api/admin/periode).
 * Hanya satu periode yang boleh aktif, dan periode yang sudah dipakai data lain tidak bisa dihapus.
 */
function PeriodeAkademikPage() {
  const [periodeList, setPeriodeList] = useState(null);
  const [loadError, setLoadError] = useState("");
  const [alert, setAlert] = useState(null);
  const [form, setForm] = useState(null);
  const [values, setValues] = useState(EMPTY_VALUES);
  const [fieldErrors, setFieldErrors] = useState({});
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [pending, setPending] = useState(null);
  const [isBusy, setIsBusy] = useState(false);

  useEffect(() => {
    let ignore = false;

    listPeriodeRequest()
      .then((response) => {
        if (!ignore) {
          setPeriodeList(response.data);
        }
      })
      .catch((error) => {
        if (!ignore) {
          setLoadError(error.message);
        }
      });

    return () => {
      ignore = true;
    };
  }, []);

  async function refreshList() {
    const response = await listPeriodeRequest();

    setPeriodeList(response.data);
    setLoadError("");
  }

  function openCreateForm() {
    setAlert(null);
    setPending(null);
    setFieldErrors({});
    setValues(EMPTY_VALUES);
    setForm({ mode: "create" });
  }

  function openEditForm(periode) {
    setAlert(null);
    setPending(null);
    setFieldErrors({});
    setValues(toFormValues(periode));
    setForm({ mode: "edit", id: periode.id_periode });
  }

  function closeForm() {
    setForm(null);
    setFieldErrors({});
  }

  function handleChange(event) {
    const { name, value } = event.target;

    setValues((current) => ({ ...current, [name]: value }));
  }

  async function handleSubmit(event) {
    event.preventDefault();
    setAlert(null);

    const clientErrors = validate(values);

    if (Object.keys(clientErrors).length > 0) {
      setFieldErrors(clientErrors);

      return;
    }

    setFieldErrors({});
    setIsSubmitting(true);

    try {
      const response =
        form.mode === "create"
          ? await createPeriodeRequest(values)
          : await updatePeriodeRequest(form.id, values);

      await refreshList();
      setForm(null);
      setAlert({ type: "success", message: response.message });
    } catch (error) {
      setFieldErrors(error.errors ?? {});
      setAlert(
        error.errors ? null : { type: "danger", message: error.message },
      );
    } finally {
      setIsSubmitting(false);
    }
  }

  async function runAction(action) {
    setAlert(null);
    setIsBusy(true);

    try {
      const response = await action();

      await refreshList();
      setAlert({ type: "success", message: response.message });
    } catch (error) {
      setAlert({ type: "danger", message: error.message });
    } finally {
      setPending(null);
      setIsBusy(false);
    }
  }

  function handleConfirm() {
    const request =
      pending.type === "activate"
        ? activatePeriodeRequest
        : deletePeriodeRequest;

    return runAction(() => request(pending.id));
  }

  function handleDeactivate(periode) {
    return runAction(() => deactivatePeriodeRequest(periode.id_periode));
  }

  const isLoading = periodeList === null && !loadError;

  return (
    <div className="app-stack">
      <PageHeader
        title="Periode Akademik"
        description="Atur tahun ajaran, jadwal registrasi ulang, dan masa pengisian KRS. Hanya satu periode yang boleh aktif."
      />

      <div className="app-toolbar">
        <button
          type="button"
          className="app-button"
          onClick={openCreateForm}
          disabled={form !== null}
        >
          Tambah periode
        </button>
      </div>

      {alert && (
        <div
          className={`app-alert app-alert--${alert.type}`}
          role={alert.type === "danger" ? "alert" : "status"}
        >
          {alert.message}
        </div>
      )}

      {form && (
        <PeriodeForm
          title={
            form.mode === "create" ? "Tambah periode baru" : "Ubah periode"
          }
          values={values}
          fieldErrors={fieldErrors}
          isSubmitting={isSubmitting}
          onChange={handleChange}
          onSubmit={handleSubmit}
          onCancel={closeForm}
        />
      )}

      {isLoading && (
        <section className="app-card app-empty">
          <p className="app-empty-text">Memuat data periode...</p>
        </section>
      )}

      {loadError && (
        <div className="app-alert app-alert--danger" role="alert">
          {loadError}
        </div>
      )}

      {periodeList?.length === 0 && (
        <section className="app-card app-empty">
          <Icon name="period" />
          <p className="app-empty-title">Belum ada periode akademik</p>
          <p className="app-empty-text">
            Klik Tambah periode untuk membuat periode pertama.
          </p>
        </section>
      )}

      {periodeList?.length > 0 && (
        <section className="app-card app-card--flush">
          <div className="app-table-wrap">
            <table className="app-table">
              <thead>
                <tr>
                  <th scope="col">Periode</th>
                  <th scope="col">Perkuliahan</th>
                  <th scope="col">Registrasi ulang</th>
                  <th scope="col">KRS</th>
                  <th scope="col">Status</th>
                  <th scope="col">Aksi</th>
                </tr>
              </thead>
              <tbody>
                {periodeList.map((periode) => (
                  <PeriodeRow
                    key={periode.id_periode}
                    periode={periode}
                    pending={pending}
                    isBusy={isBusy}
                    onEdit={openEditForm}
                    onAskConfirm={(item, type) =>
                      setPending({ id: item.id_periode, type })
                    }
                    onCancelConfirm={() => setPending(null)}
                    onConfirm={handleConfirm}
                    onDeactivate={handleDeactivate}
                  />
                ))}
              </tbody>
            </table>
          </div>
        </section>
      )}
    </div>
  );
}

export default PeriodeAkademikPage;
