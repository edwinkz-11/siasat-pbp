import { useEffect, useState } from "react";
import {
  downloadJadwalPdfRequest,
  fetchUnduhJadwalRequest,
} from "../../api/jadwal";
import MahasiswaPageShell from "../../components/mahasiswa/MahasiswaPageShell";
import Alert from "../../components/ui/Alert";
import EmptyState from "../../components/ui/EmptyState";
import "./KartuStudiPage.css";
import "./JadwalPage.css";

function UnduhJadwalPage() {
  const [data, setData] = useState(null);
  const [appliedFilters, setAppliedFilters] = useState({
    idPeriode: null,
    kodeKelas: "",
    semesterPaket: "",
  });
  const [draftPeriodeId, setDraftPeriodeId] = useState(null);
  const [draftKelas, setDraftKelas] = useState("");
  const [draftSemesterPaket, setDraftSemesterPaket] = useState("");
  const [isLoading, setIsLoading] = useState(true);
  const [isDownloading, setIsDownloading] = useState(false);
  const [loadError, setLoadError] = useState(null);
  const [alert, setAlert] = useState(null);

  useEffect(() => {
    let ignore = false;

    fetchUnduhJadwalRequest(appliedFilters)
      .then((response) => {
        if (ignore) return;
        setData(response.data);
        setDraftPeriodeId((current) =>
          current ?? response.data.selected_id_periode,
        );
        setLoadError(null);
      })
      .catch((error) => {
        if (!ignore) {
          setLoadError(error.message || "Gagal memuat rekap jadwal.");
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

  function handlePeriodeChange(event) {
    setDraftPeriodeId(Number(event.target.value));
    setDraftKelas("");
    setDraftSemesterPaket("");
  }

  function handleApply(event) {
    event.preventDefault();
    setAlert(null);
    setLoadError(null);
    setIsLoading(true);
    setAppliedFilters({
      idPeriode: draftPeriodeId,
      kodeKelas: draftKelas,
      semesterPaket: draftSemesterPaket,
    });
  }

  async function handleDownloadPdf() {
    setAlert(null);
    setIsDownloading(true);

    try {
      await downloadJadwalPdfRequest(draftPeriodeId);
    } catch (error) {
      setAlert({
        type: "danger",
        message: error.message || "Gagal mengunduh jadwal kuliah PDF.",
      });
    } finally {
      setIsDownloading(false);
    }
  }

  if (isLoading && !data) {
    return (
      <MahasiswaPageShell>
        <EmptyState text="Memuat rekap jadwal..." />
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
  const kelasOptions = data?.kelas_options ?? [];
  const semesterPaketOptions = data?.semester_paket_options ?? [];
  const items = data?.items ?? [];
  const mahasiswa = data?.mahasiswa;
  const subtitle = [
    data?.selected_periode_label,
    mahasiswa ? `${mahasiswa.nim} - ${mahasiswa.nama}` : null,
  ]
    .filter(Boolean)
    .join(" · ");

  return (
    <MahasiswaPageShell summary={mahasiswa}>
      <h1 className="app-page-title">Rekap Jadwal</h1>

      {alert && <Alert type={alert.type}>{alert.message}</Alert>}
      {loadError && <Alert>{loadError}</Alert>}

      <form className="uj-filters" onSubmit={handleApply}>
        <div className="ks-filter">
          <label htmlFor="unduh-jadwal-periode" className="ks-filter-label">
            Periode
          </label>
          <select
            id="unduh-jadwal-periode"
            className="ks-periode-select"
            value={draftPeriodeId ?? ""}
            onChange={handlePeriodeChange}
            disabled={isLoading || periodes.length === 0}
          >
            {periodes.map((periode) => (
              <option key={periode.id_periode} value={periode.id_periode}>
                {periode.label}
              </option>
            ))}
          </select>
        </div>

        <div className="ks-filter">
          <label htmlFor="unduh-jadwal-kelas" className="ks-filter-label">
            Kelas
          </label>
          <select
            id="unduh-jadwal-kelas"
            className="ks-periode-select"
            value={draftKelas}
            onChange={(event) => setDraftKelas(event.target.value)}
            disabled={isLoading}
          >
            <option value="">Semua kelas</option>
            {kelasOptions.map((kodeKelas) => (
              <option key={kodeKelas} value={kodeKelas}>
                {kodeKelas}
              </option>
            ))}
          </select>
        </div>

        <div className="ks-filter">
          <label htmlFor="unduh-jadwal-semester" className="ks-filter-label">
            Semester paket
          </label>
          <select
            id="unduh-jadwal-semester"
            className="ks-periode-select uj-select-compact"
            value={draftSemesterPaket}
            onChange={(event) => setDraftSemesterPaket(event.target.value)}
            disabled={isLoading}
          >
            <option value="">Semua</option>
            {semesterPaketOptions.map((semester) => (
              <option key={semester} value={String(semester)}>
                {semester}
              </option>
            ))}
          </select>
        </div>

        <button
          type="submit"
          className="app-button uj-action-button"
          disabled={isLoading || periodes.length === 0}
        >
          {isLoading ? "Memuat..." : "Terapkan"}
        </button>

        <button
          type="button"
          className="app-button app-button--ghost uj-action-button"
          onClick={handleDownloadPdf}
          disabled={isDownloading || isLoading || draftPeriodeId == null}
        >
          {isDownloading ? "Mengunduh..." : "Unduh PDF"}
        </button>
      </form>

      {subtitle && <p className="jd-periode-caption">{subtitle}</p>}

      <section className="app-card app-card--flush">
        <div className="app-table-wrap">
          <table className="app-table ks-table">
            <thead>
              <tr>
                <th scope="col">Hari</th>
                <th scope="col">Jam</th>
                <th scope="col">Mata kuliah / kegiatan</th>
                <th scope="col">Kelas</th>
                <th scope="col">Ruang</th>
                <th scope="col">Pengampu</th>
              </tr>
            </thead>
            <tbody>
              {items.length === 0 ? (
                <tr>
                  <td colSpan={6} className="ks-empty-cell">
                    Belum ada jadwal kuliah yang sesuai pada periode ini.
                  </td>
                </tr>
              ) : (
                items.map((item) => (
                  <tr key={item.id_jadwal}>
                    <td>{item.hari_nama}</td>
                    <td className="uj-jam-cell">
                      {item.jam_mulai} - {item.jam_selesai}
                    </td>
                    <td>
                      {item.kode_mk} {item.nama_mk}
                    </td>
                    <td>{item.kode_kelas}</td>
                    <td>{item.kode_ruang}</td>
                    <td>{item.pengampu}</td>
                  </tr>
                ))
              )}
            </tbody>
          </table>
        </div>
      </section>
    </MahasiswaPageShell>
  );
}

export default UnduhJadwalPage;

