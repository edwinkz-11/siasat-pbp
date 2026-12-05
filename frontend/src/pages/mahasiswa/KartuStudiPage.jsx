import { useEffect, useState } from "react";
import {
  deleteKartuStudiItemRequest,
  downloadKartuStudiPdfRequest,
  fetchKartuStudiRequest,
} from "../../api/kartu-studi";
import MahasiswaPageShell from "../../components/mahasiswa/MahasiswaPageShell";
import Alert from "../../components/ui/Alert";
import ConfirmableActions from "../../components/ui/ConfirmableActions";
import EmptyState from "../../components/ui/EmptyState";
import "./KartuStudiPage.css";

const STATUS_META = {
  DISETUJUI: { label: "Disetujui", tone: "success" },
  DIAJUKAN: { label: "Diajukan", tone: "warning" },
  DITOLAK: { label: "Ditolak", tone: "danger" },
};

function KartuStudiStatus({ status }) {
  const meta = STATUS_META[status] ?? { label: status, tone: "neutral" };

  return (
    <span className={`ks-status ks-status--${meta.tone}`}>
      <span className="ks-status-dot" aria-hidden="true" />
      {meta.label}
    </span>
  );
}

function KartuStudiPage() {
  const [data, setData] = useState(null);
  const [selectedPeriodeId, setSelectedPeriodeId] = useState(null);
  const [reloadCount, setReloadCount] = useState(0);
  const [isLoading, setIsLoading] = useState(true);
  const [isDownloading, setIsDownloading] = useState(false);
  const [deletingId, setDeletingId] = useState(null);
  const [loadError, setLoadError] = useState(null);
  const [alert, setAlert] = useState(null);

  useEffect(() => {
    let ignore = false;

    fetchKartuStudiRequest(selectedPeriodeId)
      .then((response) => {
        if (!ignore) {
          setData(response.data);
          setSelectedPeriodeId((current) =>
            current ?? response.data.selected_id_periode,
          );
          setLoadError(null);
        }
      })
      .catch((error) => {
        if (!ignore) {
          setLoadError(error.message || "Gagal memuat kartu studi.");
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
  }, [selectedPeriodeId, reloadCount]);

  function handlePeriodeChange(event) {
    setAlert(null);
    setLoadError(null);
    setIsLoading(true);
    setSelectedPeriodeId(Number(event.target.value));
  }

  async function handleDelete(idKrs) {
    setAlert(null);
    setDeletingId(idKrs);

    try {
      const response = await deleteKartuStudiItemRequest(idKrs);
      setAlert({ type: "success", message: response.message });
      setIsLoading(true);
      setReloadCount((count) => count + 1);
    } catch (error) {
      setAlert({
        type: "danger",
        message: error.message || "Gagal menghapus matakuliah.",
      });
    } finally {
      setDeletingId(null);
    }
  }

  async function handleDownloadPdf() {
    setAlert(null);
    setIsDownloading(true);

    try {
      await downloadKartuStudiPdfRequest(selectedPeriodeId);
    } catch (error) {
      setAlert({
        type: "danger",
        message: error.message || "Gagal mengunduh Kartu Studi Tetap.",
      });
    } finally {
      setIsDownloading(false);
    }
  }

  if (isLoading && !data) {
    return (
      <MahasiswaPageShell>
        <EmptyState text="Memuat kartu studi..." />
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

  return (
    <MahasiswaPageShell summary={data?.mahasiswa}>
      <h1 className="app-page-title">Kartu Studi</h1>

      {alert && <Alert type={alert.type}>{alert.message}</Alert>}
      {loadError && <Alert>{loadError}</Alert>}

      <div className="ks-filter">
        <label htmlFor="kartu-studi-periode" className="ks-filter-label">
          Periode
        </label>
        <select
          id="kartu-studi-periode"
          className="ks-periode-select"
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

      <section className="app-card app-card--flush">
        <div className="app-table-wrap">
          <table className="app-table ks-table">
            <thead>
              <tr>
                <th scope="col">No</th>
                <th scope="col">Kode</th>
                <th scope="col">Matakuliah</th>
                <th scope="col">B/U</th>
                <th scope="col" className="ks-col-sks">
                  SKS
                </th>
                <th scope="col">Dosen, ruang, waktu</th>
                <th scope="col">Status</th>
                <th scope="col">Aksi</th>
              </tr>
            </thead>
            <tbody>
              {items.length === 0 ? (
                <tr>
                  <td colSpan={8} className="ks-empty-cell">
                    Belum ada matakuliah pada periode ini.
                  </td>
                </tr>
              ) : (
                items.map((item, index) => (
                  <tr key={item.id_krs}>
                    <td>{index + 1}</td>
                    <td>{item.kode_mk}</td>
                    <td>
                      {item.nama_mk} ({item.kode_kelas})
                    </td>
                    <td>{item.jenis_ambil}</td>
                    <td className="ks-col-sks">{item.sks}</td>
                    <td>
                      <div>
                        {item.dosen.length > 0 ? item.dosen.join(", ") : "-"}
                      </div>
                      {item.jadwal.map((jadwal, jadwalIndex) => (
                        <span
                          key={`${item.id_krs}-jadwal-${jadwalIndex}`}
                          className="app-table-sub"
                        >
                          {jadwal.hari_nama} {jadwal.jam_mulai}-
                          {jadwal.jam_selesai} ({jadwal.kode_ruang})
                        </span>
                      ))}
                    </td>
                    <td>
                      <KartuStudiStatus status={item.status} />
                      {item.status === "DITOLAK" && item.keterangan && (
                        <span className="app-table-sub app-wrap">
                          Alasan: {item.keterangan}
                        </span>
                      )}
                    </td>
                    <td>
                      {item.can_hapus ? (
                        <ConfirmableActions
                          actions={[
                            {
                              key: "hapus",
                              label: "Hapus",
                              danger: true,
                              confirm: "Hapus?",
                              onClick: () => handleDelete(item.id_krs),
                            },
                          ]}
                          disabled={deletingId === item.id_krs}
                        />
                      ) : (
                        "-"
                      )}
                    </td>
                  </tr>
                ))
              )}
            </tbody>
            {items.length > 0 && (
              <tfoot>
                <tr>
                  <td />
                  <td />
                  <td>Total</td>
                  <td />
                  <td className="ks-col-sks">{data.total_sks}</td>
                  <td />
                  <td />
                  <td />
                </tr>
              </tfoot>
            )}
          </table>
        </div>
      </section>

      <button
        type="button"
        className="app-button ks-download-button"
        onClick={handleDownloadPdf}
        disabled={isDownloading || isLoading || (data?.approved_count ?? 0) === 0}
      >
        {isDownloading ? "Mengunduh..." : "Unduh Kartu Studi Tetap"}
      </button>
    </MahasiswaPageShell>
  );
}

export default KartuStudiPage;
