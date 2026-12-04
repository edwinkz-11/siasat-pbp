import { useEffect, useState } from "react";
import {
  downloadTranskripPdfRequest,
  fetchTranskripRequest,
} from "../../api/transkrip";
import MahasiswaPageShell from "../../components/mahasiswa/MahasiswaPageShell";
import NilaiTable from "../../components/mahasiswa/NilaiTable";
import Alert from "../../components/ui/Alert";
import EmptyState from "../../components/ui/EmptyState";
import "./HasilStudiPage.css";

function TranskripPage() {
  const [data, setData] = useState(null);
  const [isLoading, setIsLoading] = useState(true);
  const [isDownloading, setIsDownloading] = useState(false);
  const [loadError, setLoadError] = useState(null);
  const [alert, setAlert] = useState(null);

  useEffect(() => {
    let ignore = false;

    fetchTranskripRequest()
      .then((response) => {
        if (!ignore) {
          setData(response.data);
          setLoadError(null);
        }
      })
      .catch((error) => {
        if (!ignore) {
          setLoadError(error.message || "Gagal memuat transkrip nilai.");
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

  async function handleDownloadPdf() {
    setAlert(null);
    setIsDownloading(true);

    try {
      await downloadTranskripPdfRequest();
    } catch (error) {
      setAlert({
        type: "danger",
        message: error.message || "Gagal mengunduh Transkrip Nilai.",
      });
    } finally {
      setIsDownloading(false);
    }
  }

  if (isLoading && !data) {
    return (
      <MahasiswaPageShell>
        <EmptyState text="Memuat transkrip nilai..." />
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

  return (
    <MahasiswaPageShell summary={data?.mahasiswa}>
      <h1 className="app-page-title">Transkrip Nilai</h1>

      {alert && <Alert type={alert.type}>{alert.message}</Alert>}

      <NilaiTable
        items={data?.items ?? []}
        totalSks={data?.total_sks}
        totalAk={data?.total_ak}
        indexLabel="IPK"
        indexValue={data?.ipk}
        emptyMessage="Belum ada nilai pada transkrip."
      />

      <div>
        <button
          type="button"
          className="app-button hs-download-button"
          onClick={handleDownloadPdf}
          disabled={isDownloading || !data?.has_nilai}
        >
          {isDownloading ? "Mengunduh..." : "Cetak Transkrip (PDF)"}
        </button>
      </div>
    </MahasiswaPageShell>
  );
}

export default TranskripPage;

