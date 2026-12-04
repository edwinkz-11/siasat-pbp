import { useEffect, useState } from "react";
import { Link, useParams } from "react-router";
import {
  downloadKelasFileRequest,
  fetchKelasPresensiRequest,
  markHadirRequest,
  savePesanPertemuanRequest,
} from "../../api/jadwal";
import MahasiswaPageShell from "../../components/mahasiswa/MahasiswaPageShell";
import Alert from "../../components/ui/Alert";
import EmptyState from "../../components/ui/EmptyState";
import "./KartuStudiPage.css";
import "./JadwalPage.css";

const BULAN_PENDEK = [
  "Jan",
  "Feb",
  "Mar",
  "Apr",
  "Mei",
  "Jun",
  "Jul",
  "Agu",
  "Sep",
  "Okt",
  "Nov",
  "Des",
];

const STATUS_PRESENSI = {
  HADIR: { label: "Hadir", tone: "success" },
  IZIN: { label: "Izin", tone: "warning" },
  SAKIT: { label: "Sakit", tone: "warning" },
  ALPA: { label: "Alpa", tone: "danger" },
};

function formatTanggalIndo(dateValue) {
  if (!dateValue) {
    return "-";
  }

  const [datePart] = String(dateValue).split(" ");
  const [year, month, day] = datePart.split("-").map(Number);

  if (!year || !month || !day) {
    return String(dateValue);
  }

  return `${day} ${BULAN_PENDEK[month - 1]} ${year}`;
}

function formatWaktuIndo(dateTimeValue) {
  if (!dateTimeValue) {
    return "-";
  }

  const normalized = String(dateTimeValue).replace("T", " ");
  const [datePart, timePart = ""] = normalized.split(" ");
  const tanggal = formatTanggalIndo(datePart);
  const jam = timePart.slice(0, 5);

  return jam ? `${tanggal}, ${jam}` : tanggal;
}

function PresensiPage() {
  const { idKelas } = useParams();
  const [data, setData] = useState(null);
  const [isLoading, setIsLoading] = useState(true);
  const [loadError, setLoadError] = useState(null);
  const [alert, setAlert] = useState(null);
  const [submittingHadirId, setSubmittingHadirId] = useState(null);
  const [expandedPesanId, setExpandedPesanId] = useState(null);
  const [pesanDrafts, setPesanDrafts] = useState({});
  const [pesanErrors, setPesanErrors] = useState({});
  const [savingPesanId, setSavingPesanId] = useState(null);

  useEffect(() => {
    let ignore = false;

    fetchKelasPresensiRequest(idKelas)
      .then((response) => {
        if (!ignore) {
          setData(response.data);
          setLoadError(null);
        }
      })
      .catch((error) => {
        if (!ignore) {
          setLoadError(error.message || "Gagal memuat data presensi.");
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
  }, [idKelas]);

  async function handleHadir(idPertemuan) {
    setAlert(null);
    setSubmittingHadirId(idPertemuan);

    try {
      const response = await markHadirRequest(idKelas, idPertemuan);
      const updated = response.data;

      setData((prev) => {
        if (!prev) {
          return prev;
        }

        const nextPertemuan = prev.pertemuan.map((item) =>
          item.id_pertemuan === idPertemuan
            ? {
                ...item,
                status: updated.status,
                waktu_presensi: updated.waktu_presensi,
                can_hadir: false,
              }
            : item,
        );

        const hadirCount = nextPertemuan.filter(
          (item) => item.status === "HADIR",
        ).length;

        return {
          ...prev,
          kelas: { ...prev.kelas, hadir_count: hadirCount },
          pertemuan: nextPertemuan,
        };
      });
    } catch (error) {
      setAlert({
        type: "danger",
        message: error.message || "Gagal mencatat presensi.",
      });
    } finally {
      setSubmittingHadirId(null);
    }
  }

  function handleTogglePesan(item) {
    const id = item.id_pertemuan;

    setPesanErrors((prev) => ({ ...prev, [id]: null }));

    if (expandedPesanId === id) {
      setExpandedPesanId(null);
      return;
    }

    setPesanDrafts((prev) => ({
      ...prev,
      [id]: prev[id] ?? item.pesan ?? "",
    }));
    setExpandedPesanId(id);
  }

  async function handleKirimPesan(idPertemuan) {
    const draft = (pesanDrafts[idPertemuan] ?? "").trim();

    if (!draft) {
      setPesanErrors((prev) => ({
        ...prev,
        [idPertemuan]: "Pesan tidak boleh kosong.",
      }));
      return;
    }

    setAlert(null);
    setPesanErrors((prev) => ({ ...prev, [idPertemuan]: null }));
    setSavingPesanId(idPertemuan);

    try {
      const response = await savePesanPertemuanRequest(
        idKelas,
        idPertemuan,
        draft,
      );

      setData((prev) => {
        if (!prev) {
          return prev;
        }

        return {
          ...prev,
          pertemuan: prev.pertemuan.map((item) =>
            item.id_pertemuan === idPertemuan
              ? { ...item, pesan: response.data.pesan }
              : item,
          ),
        };
      });
      setExpandedPesanId(null);
    } catch (error) {
      setPesanErrors((prev) => ({
        ...prev,
        [idPertemuan]: error.message || "Gagal mengirim pesan.",
      }));
    } finally {
      setSavingPesanId(null);
    }
  }

  async function handleDownloadFile(file) {
    setAlert(null);

    try {
      await downloadKelasFileRequest(idKelas, file.id_file, file.nama_file);
    } catch (error) {
      setAlert({
        type: "danger",
        message: error.message || "Gagal mengunduh berkas.",
      });
    }
  }

  if (isLoading && !data) {
    return (
      <MahasiswaPageShell>
        <EmptyState text="Memuat data presensi..." />
      </MahasiswaPageShell>
    );
  }

  if (loadError && !data) {
    return (
      <MahasiswaPageShell>
        <h1 className="app-page-title">Presensi</h1>
        <Link
          className="app-button app-button--ghost jd-back-button"
          to="/mahasiswa/jadwal"
        >
          Kembali ke jadwal
        </Link>
        <Alert>{loadError}</Alert>
      </MahasiswaPageShell>
    );
  }

  const kelas = data.kelas;
  const pertemuan = data.pertemuan ?? [];
  const files = data.files ?? [];
  const ruangList = [...new Set((kelas.jadwal ?? []).map((j) => j.kode_ruang))];

  return (
    <MahasiswaPageShell summary={data?.mahasiswa}>
      <h1 className="app-page-title">Presensi</h1>

      <Link
        className="app-button app-button--ghost jd-back-button"
        to="/mahasiswa/jadwal"
      >
        Kembali ke jadwal
      </Link>

      {alert && <Alert type={alert.type}>{alert.message}</Alert>}

      <section className="app-card pr-summary-card">
        <div className="pr-course-header">
          <h2 className="pr-course-title">{kelas.nama_mk}</h2>
          <span className="pr-course-badge">
            {kelas.kode_mk}
            {kelas.kode_kelas}
          </span>
        </div>

        <hr className="pr-divider" />

        <div className="pr-meta-grid">
          <div className="pr-meta-item">
            <span className="pr-meta-label">Periode</span>
            <span className="pr-meta-value">{kelas.periode_label}</span>
          </div>

          <div className="pr-meta-item">
            <span className="pr-meta-label">Jadwal</span>
            <div className="pr-meta-value jd-stack-lines">
              {kelas.jadwal?.length > 0
                ? kelas.jadwal.map((j, idx) => (
                    <span key={`jd-${idx}`}>
                      {j.hari_nama}, {j.jam_mulai}-{j.jam_selesai}
                    </span>
                  ))
                : "-"}
            </div>
          </div>

          <div className="pr-meta-item">
            <span className="pr-meta-label">Ruang</span>
            <div className="pr-meta-value jd-stack-lines">
              {ruangList.length > 0
                ? ruangList.map((ruang) => <span key={ruang}>{ruang}</span>)
                : "-"}
            </div>
          </div>

          <div className="pr-meta-item">
            <span className="pr-meta-label">Dosen</span>
            <div className="pr-meta-value jd-stack-lines">
              {kelas.dosen?.length > 0
                ? kelas.dosen.map((d) => (
                    <span key={d.kode_dosen}>{d.nama_dosen}</span>
                  ))
                : "-"}
            </div>
          </div>

          <div className="pr-meta-item">
            <span className="pr-meta-label">Kehadiran</span>
            <span className="pr-meta-value">
              {kelas.hadir_count} dari {kelas.pertemuan_count}
            </span>
          </div>
        </div>
      </section>

      <section className="app-card app-card--flush">
        <div className="app-table-wrap">
          <table className="app-table ks-table">
            <thead>
              <tr>
                <th scope="col">No</th>
                <th scope="col">Nama Pertemuan</th>
                <th scope="col">RPS / Materi Belajar</th>
                <th scope="col">Link Materi</th>
                <th scope="col">Join Meet</th>
                <th scope="col">Jam Masuk</th>
                <th scope="col">Kehadiran</th>
                <th scope="col">Pesan</th>
              </tr>
            </thead>
            <tbody>
              {pertemuan.length === 0 ? (
                <tr>
                  <td colSpan={8} className="ks-empty-cell">
                    Belum ada pertemuan untuk kelas ini.
                  </td>
                </tr>
              ) : (
                pertemuan.map((item) => {
                  const statusMeta = item.status
                    ? (STATUS_PRESENSI[item.status] ?? {
                        label: item.status,
                        tone: "neutral",
                      })
                    : null;
                  const isExpanded = expandedPesanId === item.id_pertemuan;

                  return (
                    <tr key={item.id_pertemuan}>
                      <td>{item.pertemuan_ke}</td>
                      <td>
                        Pertemuan ke-{item.pertemuan_ke}
                        <span className="app-table-sub">
                          {formatTanggalIndo(item.tanggal)}
                        </span>
                      </td>
                      <td>{item.materi || "-"}</td>
                      <td>
                        {item.link_materi ? (
                          <a
                            className="jd-link"
                            href={item.link_materi}
                            target="_blank"
                            rel="noopener noreferrer"
                          >
                            Buka materi
                          </a>
                        ) : (
                          "-"
                        )}
                      </td>
                      <td>
                        {item.join_meet ? (
                          <a
                            className="jd-link"
                            href={item.join_meet}
                            target="_blank"
                            rel="noopener noreferrer"
                          >
                            Join Meet
                          </a>
                        ) : (
                          "-"
                        )}
                      </td>
                      <td>
                        {item.waktu_presensi
                          ? formatWaktuIndo(item.waktu_presensi)
                          : "-"}
                      </td>
                      <td>
                        {statusMeta ? (
                          <span
                            className={`ks-status ks-status--${statusMeta.tone}`}
                          >
                            <span
                              className="ks-status-dot"
                              aria-hidden="true"
                            />
                            {statusMeta.label}
                          </span>
                        ) : item.can_hadir ? (
                          <button
                            type="button"
                            className="app-button pr-hadir-button"
                            disabled={submittingHadirId === item.id_pertemuan}
                            onClick={() => handleHadir(item.id_pertemuan)}
                          >
                            {submittingHadirId === item.id_pertemuan
                              ? "Menyimpan..."
                              : "Hadir"}
                          </button>
                        ) : (
                          <span className="jd-status-muted">
                            {item.is_closed ? "Ditutup" : "-"}
                          </span>
                        )}
                      </td>
                      <td className="pr-pesan-cell">
                        <button
                          type="button"
                          className="jd-text-button"
                          onClick={() => handleTogglePesan(item)}
                        >
                          {item.pesan && !isExpanded ? "Ubah" : "Isi"}
                        </button>

                        {!isExpanded && item.pesan && (
                          <p className="pr-pesan-saved">{item.pesan}</p>
                        )}

                        {isExpanded && (
                          <div className="pr-pesan-form">
                            <textarea
                              className="pr-pesan-textarea"
                              rows={3}
                              maxLength={1000}
                              aria-label={`Pesan pertemuan ke-${item.pertemuan_ke}`}
                              value={pesanDrafts[item.id_pertemuan] ?? ""}
                              onChange={(event) => {
                                const value = event.target.value;
                                setPesanDrafts((prev) => ({
                                  ...prev,
                                  [item.id_pertemuan]: value,
                                }));
                              }}
                            />
                            {pesanErrors[item.id_pertemuan] && (
                              <p className="pr-pesan-error">
                                {pesanErrors[item.id_pertemuan]}
                              </p>
                            )}
                            <div className="pr-pesan-footer">
                              <p className="pr-pesan-hint">
                                Terlihat oleh dosen pengampu beserta nama kamu.
                              </p>
                              <button
                                type="button"
                                className="app-button app-button--ghost app-button--small"
                                disabled={savingPesanId === item.id_pertemuan}
                                onClick={() =>
                                  handleKirimPesan(item.id_pertemuan)
                                }
                              >
                                {savingPesanId === item.id_pertemuan
                                  ? "Mengirim..."
                                  : "Kirim"}
                              </button>
                            </div>
                          </div>
                        )}
                      </td>
                    </tr>
                  );
                })
              )}
            </tbody>
          </table>
        </div>
      </section>

      <h2 className="jd-section-title">Berkas materi</h2>

      <section className="app-card">
        {files.length === 0 ? (
          <p className="pr-empty-files">Belum ada berkas.</p>
        ) : (
          <ul className="pr-files-list">
            {files.map((file) => (
              <li key={file.id_file} className="pr-files-item">
                <span>{file.nama_file}</span>
                <button
                  type="button"
                  className="jd-text-button"
                  onClick={() => handleDownloadFile(file)}
                >
                  Unduh
                </button>
              </li>
            ))}
          </ul>
        )}
      </section>
    </MahasiswaPageShell>
  );
}

export default PresensiPage;

