import { Fragment, useEffect, useRef, useState } from "react";
import { useSearchParams } from "react-router";
import {
  createPengajuanKkmRequest,
  fetchMahasiswaKeaktifanRequest,
  openBuktiPengajuanRequest,
} from "../../api/keaktifan-mahasiswa";
import MahasiswaPageShell from "../../components/mahasiswa/MahasiswaPageShell";
import Alert from "../../components/ui/Alert";
import EmptyState from "../../components/ui/EmptyState";
import StatusBadge from "../../components/ui/StatusBadge";
import "./KeaktifanPage.css";

const EMPTY_FORM = {
  jenis_kegiatan: "",
  kegiatan: "",
  posisi: "",
  nama_kegiatan: "",
  waktu_kegiatan: "",
  kategori: "",
  file_bukti: null,
};

const ALLOWED_EXTENSIONS = [".pdf", ".jpg", ".jpeg", ".png"];
const MAX_FILE_BYTES = 5 * 1024 * 1024;

function formatTanggalKegiatan(dateString, kodeTingkat) {
  if (!dateString) {
    return "-";
  }

  const parsed = new Date(`${dateString}T00:00:00`);
  const formatted = Number.isNaN(parsed.getTime())
    ? dateString
    : new Intl.DateTimeFormat("id-ID", {
        day: "numeric",
        month: "long",
        year: "numeric",
      }).format(parsed);

  return kodeTingkat ? `${formatted} (${kodeTingkat})` : formatted;
}

function formatPosisiTingkat(item) {
  if (item.posisi && item.tingkat) {
    return `${item.posisi} · ${item.tingkat}`;
  }

  return item.posisi || item.tingkat || "-";
}

function validatePengajuan(values) {
  const errors = {};

  if (!values.jenis_kegiatan) {
    errors.jenis_kegiatan = ["Jenis Kegiatan wajib dipilih."];
  }
  if (!values.kegiatan) {
    errors.kegiatan = ["Kegiatan wajib dipilih."];
  }
  if (!values.posisi) {
    errors.posisi = ["Posisi wajib dipilih."];
  }
  if (!values.nama_kegiatan.trim()) {
    errors.nama_kegiatan = ["Nama Kegiatan wajib diisi."];
  }
  if (!values.waktu_kegiatan.trim()) {
    errors.waktu_kegiatan = ["Waktu Kegiatan wajib diisi."];
  }
  if (!values.kategori) {
    errors.kategori = ["Kategori wajib dipilih."];
  }

  if (!values.file_bukti) {
    errors.file_bukti = ["File Bukti wajib diunggah."];
  } else {
    const lowerName = values.file_bukti.name.toLowerCase();
    const validExt = ALLOWED_EXTENSIONS.some((ext) => lowerName.endsWith(ext));

    if (!validExt) {
      errors.file_bukti = ["File bukti harus berformat PDF, JPG, atau PNG."];
    } else if (values.file_bukti.size > MAX_FILE_BYTES) {
      errors.file_bukti = ["Ukuran file bukti maksimal 5 MB."];
    }
  }

  return errors;
}

function FieldError({ errors }) {
  if (!errors?.length) {
    return null;
  }

  return <p className="app-field-error">{errors[0]}</p>;
}

function TranskripKkmSection({ rumpun, totalPoin }) {
  return (
    <>
      <div className="app-card app-card--flush">
        <div className="app-table-wrap">
          <table className="app-table kkm-table">
            <thead>
              <tr>
                <th className="kkm-col-no">No</th>
                <th>Kegiatan</th>
                <th>Posisi dan tingkat</th>
                <th>Waktu</th>
                <th className="kkm-col-right">Poin</th>
              </tr>
            </thead>
            <tbody>
              {rumpun.map((group) => (
                <Fragment key={group.id_kategori}>
                  <tr className="kkm-group-row">
                    <td>{group.kode}</td>
                    <td colSpan={3}>{group.nama_kategori}</td>
                    <td className="kkm-col-right">{group.total_poin} POIN</td>
                  </tr>
                  {group.items.length === 0 ? (
                    <tr>
                      <td />
                      <td colSpan={4} className="kkm-group-empty">
                        Belum ada kegiatan pada rumpun ini.
                      </td>
                    </tr>
                  ) : (
                    group.items.map((item) => (
                      <tr key={item.id_keaktifan}>
                        <td />
                        <td>
                          {item.nama_kegiatan}
                          {item.keterangan && (
                            <span className="app-table-sub">
                              {item.keterangan}
                            </span>
                          )}
                        </td>
                        <td>{formatPosisiTingkat(item)}</td>
                        <td>
                          {formatTanggalKegiatan(
                            item.tanggal_kegiatan,
                            item.kode_tingkat,
                          )}
                        </td>
                        <td className="kkm-col-right">{item.poin}</td>
                      </tr>
                    ))
                  )}
                </Fragment>
              ))}
            </tbody>
            <tfoot>
              <tr>
                <td colSpan={4}>TOTAL POIN</td>
                <td className="kkm-col-right">{totalPoin}</td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>

      <p className="kkm-footnote">
        Huruf di samping tanggal menunjukkan tingkat kegiatan: F fakultas, K
        kampus, U universitas, L lokal, R regional, N nasional, I internasional.
      </p>
    </>
  );
}

function PengajuanListSection({ pengajuan, onOpenForm, onOpenBukti }) {
  return (
    <>
      <div className="kkm-toolbar">
        <button
          type="button"
          className="app-button kkm-new-button"
          onClick={onOpenForm}
        >
          Pengajuan Baru
        </button>
      </div>

      <div className="app-card app-card--flush">
        <div className="app-table-wrap">
          <table className="app-table kkm-table">
            <thead>
              <tr>
                <th className="kkm-col-no">No</th>
                <th>Jenis Keaktifan</th>
                <th>Nama Kegiatan</th>
                <th>Waktu Pelaksanaan</th>
                <th>Kategori</th>
                <th>File Bukti</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              {pengajuan.length === 0 ? (
                <tr>
                  <td colSpan={7} className="kkm-empty-cell">
                    Belum ada pengajuan.
                  </td>
                </tr>
              ) : (
                pengajuan.map((item, index) => (
                  <tr key={item.id_pengajuan}>
                    <td>{index + 1}</td>
                    <td>
                      <strong>{item.jenis_kegiatan}</strong>
                      <span className="app-table-sub">
                        {item.kegiatan} · {item.posisi}
                      </span>
                    </td>
                    <td>{item.nama_kegiatan}</td>
                    <td>{item.waktu_kegiatan}</td>
                    <td>{item.kategori}</td>
                    <td>
                      <button
                        type="button"
                        className="kkm-file-link"
                        onClick={() => onOpenBukti(item.id_pengajuan)}
                      >
                        {item.nama_file_bukti}
                      </button>
                    </td>
                    <td>
                      <StatusBadge status={item.status} />
                      {item.status === "DITOLAK" && item.alasan_penolakan && (
                        <span className="app-table-sub app-wrap">
                          Alasan: {item.alasan_penolakan}
                        </span>
                      )}
                    </td>
                  </tr>
                ))
              )}
            </tbody>
          </table>
        </div>
      </div>
    </>
  );
}

function PengajuanFormSection({ katalog, onSuccess, onCancel }) {
  const [values, setValues] = useState(EMPTY_FORM);
  const [fieldErrors, setFieldErrors] = useState({});
  const [submitError, setSubmitError] = useState("");
  const [isSubmitting, setIsSubmitting] = useState(false);
  const fileInputRef = useRef(null);

  const tree = katalog?.tree ?? {};
  const levels = katalog?.levels ?? [];
  const jenisOptions = Object.keys(tree);
  const kegiatanOptions = values.jenis_kegiatan
    ? Object.keys(tree[values.jenis_kegiatan] ?? {})
    : [];
  const posisiOptions =
    values.jenis_kegiatan && values.kegiatan
      ? (tree[values.jenis_kegiatan]?.[values.kegiatan] ?? [])
      : [];

  function clearFieldError(name) {
    setFieldErrors((current) => {
      if (!current[name]) {
        return current;
      }
      const next = { ...current };
      delete next[name];
      return next;
    });
  }

  function handleJenisChange(event) {
    const nextJenis = event.target.value;
    setValues((current) => ({
      ...current,
      jenis_kegiatan: nextJenis,
      kegiatan: "",
      posisi: "",
    }));
    clearFieldError("jenis_kegiatan");
    clearFieldError("kegiatan");
    clearFieldError("posisi");
  }

  function handleKegiatanChange(event) {
    const nextKegiatan = event.target.value;
    setValues((current) => ({
      ...current,
      kegiatan: nextKegiatan,
      posisi: "",
    }));
    clearFieldError("kegiatan");
    clearFieldError("posisi");
  }

  function handleChange(event) {
    const { name, value } = event.target;
    setValues((current) => ({ ...current, [name]: value }));
    clearFieldError(name);
  }

  function handleFileChange(event) {
    const file = event.target.files?.[0] ?? null;
    setValues((current) => ({ ...current, file_bukti: file }));
    clearFieldError("file_bukti");
  }

  async function handleSubmit(event) {
    event.preventDefault();
    setSubmitError("");

    const errors = validatePengajuan(values);
    if (Object.keys(errors).length > 0) {
      setFieldErrors(errors);
      return;
    }

    const payload = new FormData();
    payload.append("jenis_kegiatan", values.jenis_kegiatan);
    payload.append("kegiatan", values.kegiatan);
    payload.append("posisi", values.posisi);
    payload.append("nama_kegiatan", values.nama_kegiatan.trim());
    payload.append("waktu_kegiatan", values.waktu_kegiatan.trim());
    payload.append("kategori", values.kategori);
    payload.append("file_bukti", values.file_bukti);

    setIsSubmitting(true);

    try {
      const response = await createPengajuanKkmRequest(payload);
      onSuccess(response.data, response.message);
    } catch (error) {
      if (error.errors) {
        setFieldErrors(error.errors);
      } else {
        setSubmitError(error.message || "Gagal menyimpan pengajuan poin KKM.");
      }
    } finally {
      setIsSubmitting(false);
    }
  }

  return (
    <div className="app-card kkm-form-card">
      <form className="kkm-form" onSubmit={handleSubmit} noValidate>
        {submitError && <Alert>{submitError}</Alert>}

        <div className="kkm-form-row">
          <label htmlFor="kkm-jenis" className="kkm-form-label">
            Jenis Kegiatan <span className="kkm-required">*</span>
          </label>
          <div className="kkm-form-control">
            <select
              id="kkm-jenis"
              name="jenis_kegiatan"
              value={values.jenis_kegiatan}
              onChange={handleJenisChange}
              aria-invalid={Boolean(fieldErrors.jenis_kegiatan)}
            >
              <option value="">Pilih</option>
              {jenisOptions.map((item) => (
                <option key={item} value={item}>
                  {item}
                </option>
              ))}
            </select>
            <FieldError errors={fieldErrors.jenis_kegiatan} />
          </div>
        </div>

        <div className="kkm-form-row">
          <label htmlFor="kkm-kegiatan" className="kkm-form-label">
            Kegiatan <span className="kkm-required">*</span>
          </label>
          <div className="kkm-form-control">
            <select
              id="kkm-kegiatan"
              name="kegiatan"
              value={values.kegiatan}
              onChange={handleKegiatanChange}
              disabled={!values.jenis_kegiatan}
              aria-invalid={Boolean(fieldErrors.kegiatan)}
            >
              <option value="">Pilih</option>
              {kegiatanOptions.map((item) => (
                <option key={item} value={item}>
                  {item}
                </option>
              ))}
            </select>
            <FieldError errors={fieldErrors.kegiatan} />
          </div>
        </div>

        <div className="kkm-form-row">
          <label htmlFor="kkm-posisi" className="kkm-form-label">
            Posisi <span className="kkm-required">*</span>
          </label>
          <div className="kkm-form-control">
            <select
              id="kkm-posisi"
              name="posisi"
              value={values.posisi}
              onChange={handleChange}
              disabled={!values.kegiatan}
              aria-invalid={Boolean(fieldErrors.posisi)}
            >
              <option value="">Pilih</option>
              {posisiOptions.map((item) => (
                <option key={item} value={item}>
                  {item}
                </option>
              ))}
            </select>
            <FieldError errors={fieldErrors.posisi} />
          </div>
        </div>

        <div className="kkm-form-row">
          <label htmlFor="kkm-nama" className="kkm-form-label">
            Nama Kegiatan <span className="kkm-required">*</span>
          </label>
          <div className="kkm-form-control">
            <textarea
              id="kkm-nama"
              name="nama_kegiatan"
              rows={4}
              maxLength={500}
              value={values.nama_kegiatan}
              onChange={handleChange}
              aria-invalid={Boolean(fieldErrors.nama_kegiatan)}
            />
            <FieldError errors={fieldErrors.nama_kegiatan} />
          </div>
        </div>

        <div className="kkm-form-row">
          <label htmlFor="kkm-waktu" className="kkm-form-label">
            Waktu Kegiatan <span className="kkm-required">*</span>
          </label>
          <div className="kkm-form-control">
            <input
              id="kkm-waktu"
              name="waktu_kegiatan"
              type="text"
              maxLength={100}
              value={values.waktu_kegiatan}
              onChange={handleChange}
              aria-invalid={Boolean(fieldErrors.waktu_kegiatan)}
            />
            <FieldError errors={fieldErrors.waktu_kegiatan} />
          </div>
        </div>

        <div className="kkm-form-row">
          <span className="kkm-form-label" id="kkm-kategori-label">
            Kategori
          </span>
          <div className="kkm-form-control">
            <div
              className="kkm-radio-group"
              role="radiogroup"
              aria-labelledby="kkm-kategori-label"
            >
              {levels.map((level) => (
                <label key={level} className="kkm-radio-option">
                  <input
                    type="radio"
                    name="kategori"
                    value={level}
                    checked={values.kategori === level}
                    onChange={handleChange}
                  />
                  <span>{level}</span>
                </label>
              ))}
            </div>
            <FieldError errors={fieldErrors.kategori} />
          </div>
        </div>

        <div className="kkm-form-row">
          <label htmlFor="kkm-file" className="kkm-form-label">
            File Bukti <span className="kkm-required">*</span>
          </label>
          <div className="kkm-form-control">
            <input
              ref={fileInputRef}
              id="kkm-file"
              name="file_bukti"
              type="file"
              accept=".pdf,.jpg,.jpeg,.png"
              className="kkm-file-input"
              onChange={handleFileChange}
            />
            <div
              className={`kkm-file-box${fieldErrors.file_bukti ? " is-invalid" : ""}`}
            >
              <button
                type="button"
                className="kkm-file-btn"
                onClick={() => fileInputRef.current?.click()}
              >
                Choose File
              </button>
              <span className="kkm-file-name">
                {values.file_bukti ? values.file_bukti.name : "No file chosen"}
              </span>
            </div>
            <p className="app-field-hint">Format PDF, JPG, atau PNG.</p>
            <FieldError errors={fieldErrors.file_bukti} />
          </div>
        </div>

        <div className="kkm-form-row">
          <div className="kkm-form-actions">
            <button
              type="submit"
              className="app-button"
              disabled={isSubmitting}
            >
              {isSubmitting ? "Menyimpan..." : "Simpan"}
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
        </div>
      </form>
    </div>
  );
}

function KeaktifanPage() {
  const [searchParams, setSearchParams] = useSearchParams();
  const [data, setData] = useState(null);
  const [isLoading, setIsLoading] = useState(true);
  const [loadError, setLoadError] = useState("");
  const [alert, setAlert] = useState(null);
  const [isFormOpen, setIsFormOpen] = useState(false);

  const activeTab =
    searchParams.get("tab") === "pengajuan" ? "pengajuan" : "transkrip";

  useEffect(() => {
    let ignore = false;

    fetchMahasiswaKeaktifanRequest()
      .then((response) => {
        if (!ignore) {
          setData(response.data);
          setLoadError("");
        }
      })
      .catch((error) => {
        if (!ignore) {
          setLoadError(error.message || "Gagal memuat data keaktifan.");
        }
      })
      .finally(() => {
        if (!ignore) {
          setIsLoading(false);
        }
      });

    return () => {
      ignore = true;
    };
  }, []);

  function switchTab(nextTab) {
    setAlert(null);
    setIsFormOpen(false);
    setSearchParams(
      nextTab === "pengajuan" ? { tab: "pengajuan" } : {},
      { replace: true },
    );
  }

  function handleFormSuccess(created, message) {
    setData((current) =>
      current
        ? { ...current, pengajuan: [created, ...(current.pengajuan ?? [])] }
        : current,
    );
    setIsFormOpen(false);
    setAlert({
      type: "success",
      message: message || "Pengajuan poin KKM berhasil disimpan.",
    });
  }

  async function handleOpenBukti(idPengajuan) {
    setAlert(null);

    try {
      await openBuktiPengajuanRequest(idPengajuan);
    } catch (error) {
      setAlert({
        type: "danger",
        message: error.message || "Gagal membuka file bukti.",
      });
    }
  }

  if (isLoading && !data) {
    return (
      <MahasiswaPageShell>
        <EmptyState text="Memuat kredit keaktifan mahasiswa..." />
      </MahasiswaPageShell>
    );
  }

  if (loadError && !data) {
    return (
      <MahasiswaPageShell>
        <Alert>{loadError}</Alert>
      </MahasiswaPageShell>
    );
  }

  let pageTitle = "Kredit Keaktifan Mahasiswa";
  if (activeTab === "pengajuan") {
    pageTitle = isFormOpen
      ? "Input Pengajuan Poin Keaktifan Mahasiswa"
      : "Pengajuan Poin Keaktifan Mahasiswa";
  }

  return (
    <MahasiswaPageShell summary={data?.mahasiswa}>
      <div className="kkm-stack">
        <h1 className="app-page-title">{pageTitle}</h1>

      <div className="kkm-tabs" role="tablist" aria-label="Menu keaktifan KKM">
        <button
          type="button"
          role="tab"
          aria-selected={activeTab === "transkrip"}
          className={`kkm-tab${activeTab === "transkrip" ? " is-active" : ""}`}
          onClick={() => switchTab("transkrip")}
        >
          Transkrip KKM
        </button>
        <button
          type="button"
          role="tab"
          aria-selected={activeTab === "pengajuan"}
          className={`kkm-tab${activeTab === "pengajuan" ? " is-active" : ""}`}
          onClick={() => switchTab("pengajuan")}
        >
          Pengajuan Poin KKM
        </button>
      </div>

      {alert && <Alert type={alert.type}>{alert.message}</Alert>}

      {activeTab === "transkrip" && (
        <TranskripKkmSection
          rumpun={data?.rumpun ?? []}
          totalPoin={data?.total_poin ?? 0}
        />
      )}

      {activeTab === "pengajuan" && !isFormOpen && (
        <PengajuanListSection
          pengajuan={data?.pengajuan ?? []}
          onOpenForm={() => {
            setAlert(null);
            setIsFormOpen(true);
          }}
          onOpenBukti={handleOpenBukti}
        />
      )}

      {activeTab === "pengajuan" && isFormOpen && (
        <PengajuanFormSection
          katalog={data?.katalog}
          onSuccess={handleFormSuccess}
          onCancel={() => setIsFormOpen(false)}
        />
      )}
      </div>
    </MahasiswaPageShell>
  );
}

export default KeaktifanPage;
