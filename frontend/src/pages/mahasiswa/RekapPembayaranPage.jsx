import { useEffect, useState } from "react";
import {
  downloadMahasiswaRekapPembayaranPdfRequest,
  fetchMahasiswaRekapPembayaranRequest,
} from "../../api/tagihan";
import MahasiswaPageShell from "../../components/mahasiswa/MahasiswaPageShell";
import Alert from "../../components/ui/Alert";
import EmptyState from "../../components/ui/EmptyState";
import "./RekapPembayaranPage.css";

const INITIAL_FILTERS = {
  idPeriode: "",
  bulan: "",
  dariTanggal: "",
  sampaiTanggal: "",
  status: "",
};

const STATUS_TONE = {
  LUNAS: "success",
  BELUM_LUNAS: "warning",
};

function formatRupiah(value) {
  return `Rp ${Math.round(Number(value ?? 0)).toLocaleString("id-ID")}`;
}

function StatIcon({ kind }) {
  if (kind === "paid") {
    return (
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.9" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
        <circle cx="12" cy="12" r="9" />
        <path d="m9 12 2 2 4-4" />
      </svg>
    );
  }

  if (kind === "unpaid") {
    return (
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.9" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
        <rect x="3" y="5" width="18" height="14" rx="2" />
        <path d="M7 10h10M7 14h5" />
      </svg>
    );
  }

  return (
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.9" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
      <path d="M19 7V5a2 2 0 0 0-2-2H5a2 2 0 0 0 0 4h14a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5" />
      <path d="M16 14h.01" />
    </svg>
  );
}

function RekapPembayaranPage() {
  const [data, setData] = useState(null);
  const [draftFilters, setDraftFilters] = useState(INITIAL_FILTERS);
  const [appliedFilters, setAppliedFilters] = useState(INITIAL_FILTERS);
  const [isLoading, setIsLoading] = useState(true);
  const [isDownloading, setIsDownloading] = useState(false);
  const [loadError, setLoadError] = useState(null);
  const [alert, setAlert] = useState(null);

  useEffect(() => {
    let ignore = false;

    fetchMahasiswaRekapPembayaranRequest(appliedFilters)
      .then((response) => {
        if (!ignore) {
          setData(response.data);
          setLoadError(null);
        }
      })
      .catch((error) => {
        if (!ignore) {
          setLoadError(error.message || "Gagal memuat rekap pembayaran.");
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
  }, [appliedFilters]);

  function updateField(key, value) {
    setDraftFilters((prev) => ({ ...prev, [key]: value }));
  }

  function handleApply(event) {
    event.preventDefault();
    setAlert(null);
    setIsLoading(true);
    setAppliedFilters({ ...draftFilters });
  }

  function handleReset() {
    setAlert(null);
    setDraftFilters(INITIAL_FILTERS);
    setIsLoading(true);
    setAppliedFilters({ ...INITIAL_FILTERS });
  }

  async function handleDownloadPdf() {
    setAlert(null);
    setIsDownloading(true);

    try {
      await downloadMahasiswaRekapPembayaranPdfRequest(appliedFilters);
    } catch (error) {
      setAlert({
        type: "danger",
        message: error.message || "Gagal mengunduh rekap pembayaran PDF.",
      });
    } finally {
      setIsDownloading(false);
    }
  }

  if (isLoading && !data) {
    return (
      <MahasiswaPageShell>
        <EmptyState text="Memuat rekap pembayaran..." />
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

  const periodes = data?.periodes ?? [];
  const summary = data?.summary ?? {
    total_tagihan: 0,
    sudah_dibayar: 0,
    belum_dibayar: 0,
  };
  const filterLabels = data?.filter_labels ?? {
    periode: "Semua periode",
    status: "Semua status",
  };
  const items = data?.items ?? [];

  return (
    <MahasiswaPageShell summary={data?.mahasiswa}>
      <div className="rp-stack">
        <h1 className="app-page-title">Rekap Pembayaran</h1>

        {alert && <Alert type={alert.type}>{alert.message}</Alert>}
        {!alert && loadError && <Alert type="danger">{loadError}</Alert>}

        <section className="app-card">
          <form className="rp-filter-card" onSubmit={handleApply}>
            <div className="rp-filter-grid">
              <label className="rp-field">
                <span className="rp-label">Semester</span>
                <select
                  className="rp-control"
                  value={draftFilters.idPeriode}
                  onChange={(event) => updateField("idPeriode", event.target.value)}
                >
                  <option value="">Semua</option>
                  {periodes.map((periode) => (
                    <option key={periode.id_periode} value={periode.id_periode}>
                      {periode.label}
                    </option>
                  ))}
                </select>
              </label>

              <label className="rp-field">
                <span className="rp-label">Bulan</span>
                <input
                  type="month"
                  className="rp-control"
                  value={draftFilters.bulan}
                  onChange={(event) => updateField("bulan", event.target.value)}
                />
              </label>

              <label className="rp-field">
                <span className="rp-label">Dari tanggal</span>
                <input
                  type="date"
                  className="rp-control"
                  value={draftFilters.dariTanggal}
                  onChange={(event) => updateField("dariTanggal", event.target.value)}
                />
              </label>

              <label className="rp-field">
                <span className="rp-label">Sampai tanggal</span>
                <input
                  type="date"
                  className="rp-control"
                  value={draftFilters.sampaiTanggal}
                  onChange={(event) => updateField("sampaiTanggal", event.target.value)}
                />
              </label>

              <label className="rp-field">
                <span className="rp-label">Status</span>
                <select
                  className="rp-control"
                  value={draftFilters.status}
                  onChange={(event) => updateField("status", event.target.value)}
                >
                  <option value="">Semua</option>
                  <option value="LUNAS">Lunas</option>
                  <option value="BELUM_LUNAS">Belum lunas</option>
                </select>
              </label>
            </div>

            <p className="rp-filter-note">
              Jika Bulan diisi, rentang tanggal tidak dipakai.
            </p>

            <div className="rp-filter-actions">
              <div className="rp-filter-actions-left">
                <button
                  type="submit"
                  className="rp-btn-primary"
                  disabled={isLoading}
                >
                  Terapkan
                </button>
                <button
                  type="button"
                  className="rp-btn-outline"
                  onClick={handleReset}
                  disabled={isLoading}
                >
                  Atur ulang
                </button>
              </div>

              <button
                type="button"
                className="rp-btn-outline"
                onClick={handleDownloadPdf}
                disabled={isDownloading || isLoading}
              >
                {isDownloading ? "Mengunduh..." : "Unduh PDF"}
              </button>
            </div>
          </form>
        </section>

        <section className="rp-stats" aria-label="Ringkasan pembayaran">
          <article className="app-card rp-stat-card">
            <div className="rp-stat-icon rp-stat-icon--info">
              <StatIcon kind="total" />
            </div>
            <div className="rp-stat-body">
              <p className="rp-stat-value">{formatRupiah(summary.total_tagihan)}</p>
              <p className="rp-stat-label">Total tagihan</p>
            </div>
          </article>

          <article className="app-card rp-stat-card">
            <div className="rp-stat-icon rp-stat-icon--success">
              <StatIcon kind="paid" />
            </div>
            <div className="rp-stat-body">
              <p className="rp-stat-value">{formatRupiah(summary.sudah_dibayar)}</p>
              <p className="rp-stat-label">Sudah dibayar</p>
            </div>
          </article>

          <article className="app-card rp-stat-card">
            <div className="rp-stat-icon rp-stat-icon--warning">
              <StatIcon kind="unpaid" />
            </div>
            <div className="rp-stat-body">
              <p className="rp-stat-value">{formatRupiah(summary.belum_dibayar)}</p>
              <p className="rp-stat-label">Belum dibayar</p>
            </div>
          </article>
        </section>

        <p className="rp-result-meta">
          Menampilkan: {filterLabels.periode}, {filterLabels.status} ({items.length} transaksi)
        </p>

        <section className="app-card rp-table-card">
          <div className="rp-table-wrap">
            <table className="rp-table">
              <thead>
                <tr>
                  <th scope="col">Tanggal</th>
                  <th scope="col">Jenis pembayaran</th>
                  <th scope="col" className="rp-col-num">
                    Nominal
                  </th>
                  <th scope="col">Metode</th>
                  <th scope="col">Status</th>
                </tr>
              </thead>
              <tbody>
                {items.length === 0 ? (
                  <tr>
                    <td colSpan={5} className="rp-empty-cell">
                      Belum ada transaksi pembayaran yang sesuai filter.
                    </td>
                  </tr>
                ) : (
                  items.map((item) => {
                    const tone = STATUS_TONE[item.status] ?? "warning";

                    return (
                      <tr key={item.id_tagihan}>
                        <td>{item.tanggal_pendek}</td>
                        <td>{item.jenis_label}</td>
                        <td className="rp-col-num">{formatRupiah(item.nominal)}</td>
                        <td>{item.metode}</td>
                        <td>
                          <span className={`rp-status rp-status--${tone}`}>
                            <span className="rp-status-dot" aria-hidden="true" />
                            {item.status_label}
                          </span>
                        </td>
                      </tr>
                    );
                  })
                )}
              </tbody>
            </table>
          </div>
        </section>
      </div>
    </MahasiswaPageShell>
  );
}

export default RekapPembayaranPage;
