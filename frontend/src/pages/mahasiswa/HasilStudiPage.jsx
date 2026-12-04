import { useEffect, useState } from "react";
import {
  downloadHasilStudiPdfRequest,
  fetchHasilStudiRequest,
} from "../../api/hasil-studi";
import MahasiswaPageShell from "../../components/mahasiswa/MahasiswaPageShell";
import NilaiTable from "../../components/mahasiswa/NilaiTable";
import Alert from "../../components/ui/Alert";
import EmptyState from "../../components/ui/EmptyState";
import "./HasilStudiPage.css";

function formatDecimal(value) {
  return Number(value ?? 0).toFixed(2);
}

function HasilStudiPage() {
  const [data, setData] = useState(null);
  const [selectedPeriodeId, setSelectedPeriodeId] = useState(null);
  const [isLoading, setIsLoading] = useState(true);
  const [isDownloading, setIsDownloading] = useState(false);
  const [loadError, setLoadError] = useState(null);
  const [alert, setAlert] = useState(null);

  useEffect(() => {
    let ignore = false;

    fetchHasilStudiRequest(selectedPeriodeId)
      .then((response) => {
        if (!ignore) {
          setData(response.data);
          setSelectedPeriodeId(
            (current) => current ?? response.data.selected_id_periode,
          );
          setLoadError(null);
        }
      })
      .catch((error) => {
        if (!ignore) {
          setLoadError(error.message || "Gagal memuat hasil studi.");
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
  }, [selectedPeriodeId]);

  function handlePeriodeChange(event) {
    setAlert(null);
    setLoadError(null);
    setIsLoading(true);
    setSelectedPeriodeId(Number(event.target.value));
  }

  async function handleDownloadPdf() {
    setAlert(null);
    setIsDownloading(true);

    try {
      await downloadHasilStudiPdfRequest(selectedPeriodeId);
    } catch (error) {
      setAlert({
        type: "danger",
        message: error.message || "Gagal mengunduh Kartu Hasil Studi.",
      });
    } finally {
      setIsDownloading(false);
    }
  }

  if (isLoading && !data) {
    return (
      <MahasiswaPageShell>
        <EmptyState text="Memuat hasil studi..." />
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

  const items = data?.items ?? [];
  const periodes = data?.periodes ?? [];
  const selectedPeriode = periodes.find(
    (periode) => periode.id_periode === selectedPeriodeId,
  );
  const daftarTitle = selectedPeriode
    ? `Daftar Nilai ${selectedPeriode.label}`
    : "Daftar Nilai";

  return (
    <MahasiswaPageShell summary={data?.mahasiswa}>
      <h1 className="app-page-title">Hasil Studi</h1>

      {alert && <Alert type={alert.type}>{alert.message}</Alert>}
      {loadError && <Alert>{loadError}</Alert>}

      <section className="app-card hs-filter-card" aria-label="Filter periode">
        <div className="hs-filter">
          <label htmlFor="hasil-studi-periode" className="hs-filter-label">
            Periode
          </label>
          <select
            id="hasil-studi-periode"
            className="hs-periode-select"
            value={selectedPeriodeId ?? ""}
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

        <button
          type="button"
          className="app-button hs-download-button"
          onClick={handleDownloadPdf}
          disabled={isDownloading || isLoading || !data?.has_nilai}
        >
          {isDownloading ? "Mengunduh..." : "Cetak KHS (PDF)"}
        </button>
      </section>

      <section className="hs-stats" aria-label="Ringkasan hasil studi">
        <div className="app-card hs-stat-card">
          <p className="hs-stat-label">Matakuliah</p>
          <p className="hs-stat-value">{data?.matakuliah_count ?? 0}</p>
        </div>
        <div className="app-card hs-stat-card">
          <p className="hs-stat-label">Total SKS</p>
          <p className="hs-stat-value">{data?.total_sks ?? 0}</p>
        </div>
        <div className="app-card hs-stat-card">
          <p className="hs-stat-label">Total Angka Kredit</p>
          <p className="hs-stat-value">{formatDecimal(data?.total_ak)}</p>
        </div>
        <div className="app-card hs-stat-card hs-stat-card--primary">
          <p className="hs-stat-label">IPS</p>
          <p className="hs-stat-value">{formatDecimal(data?.ips)}</p>
        </div>
      </section>

      <section className="hs-section">
        <h2 className="hs-section-title">{daftarTitle}</h2>

        <NilaiTable
          items={items}
          totalSks={data?.total_sks}
          totalAk={data?.total_ak}
          indexLabel="IPS"
          indexValue={data?.ips}
          emptyMessage="Belum ada matakuliah pada periode ini."
        />
      </section>

      <section className="app-card hs-notes-card" aria-label="Keterangan">
        <h2 className="hs-notes-title">Keterangan</h2>
        <ul className="hs-notes-list">
          <li>
            <strong>B/U</strong> : B berarti matakuliah baru diambil, U berarti
            mengulang.
          </li>
          <li>
            <strong>AK</strong> (Angka Kredit) : SKS dikali bobot nilai.
          </li>
          <li>
            <strong>IPS</strong> (Indeks Prestasi Semester) : total AK dibagi
            total SKS pada semester tersebut.
          </li>
        </ul>
      </section>
    </MahasiswaPageShell>
  );
}

export default HasilStudiPage;

