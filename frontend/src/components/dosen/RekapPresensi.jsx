import { useEffect, useState } from "react";
import { PRESENSI_STATUS } from "../../api/dosen-portal";
import { fetchRekapPresensiRequest } from "../../api/dosen-extra";
import { downloadCsv } from "../../utils/downloadCsv";
import Alert from "../ui/Alert";
import EmptyState from "../ui/EmptyState";
import "../../pages/dosen/DosenPages.css";
import "./RekapPresensi.css";

// Batas minimal kehadiran (persen). Ubah sesuai aturan kampus.
const BATAS_HADIR = 75;

/**
 * Rekap kehadiran per mahasiswa untuk satu kelas.
 * reloadKey diganti oleh induk setiap presensi disimpan agar rekap ikut diperbarui.
 */
function RekapPresensi({ idKelas, reloadKey = 0 }) {
  const [data, setData] = useState(null);
  const [isLoading, setIsLoading] = useState(true);
  const [loadError, setLoadError] = useState(null);

  useEffect(() => {
    let ignore = false;

    fetchRekapPresensiRequest(idKelas)
      .then((response) => {
        if (!ignore) {
          setData(response.data);
          setLoadError(null);
        }
      })
      .catch((error) => {
        if (!ignore) {
          setLoadError(error.message || "Gagal memuat rekap presensi.");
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
  }, [idKelas, reloadKey]);

  function handleDownload() {
    const header = [
      "NIM",
      "Nama",
      ...PRESENSI_STATUS,
      "Total Pertemuan",
      "Persen Hadir",
    ];
    const rows = (data?.mahasiswa ?? []).map((item) => [
      item.nim,
      item.nama,
      ...PRESENSI_STATUS.map((status) => item[status.toLowerCase()]),
      data.total_pertemuan,
      item.persen_hadir,
    ]);

    downloadCsv(`rekap-presensi-kelas-${idKelas}.csv`, header, rows);
  }

  if (isLoading) {
    return <EmptyState text="Memuat rekap presensi..." />;
  }

  if (loadError) {
    return <Alert>{loadError}</Alert>;
  }

  const mahasiswa = data?.mahasiswa ?? [];

  return (
    <section className="app-card">
      <h2 className="app-card-title">Rekap Kehadiran</h2>
      {mahasiswa.length === 0 ? (
        <EmptyState text="Belum ada mahasiswa dengan KRS disetujui di kelas ini." />
      ) : (
        <>
          <div className="dsn-table-wrap">
            <table className="dsn-table">
              <thead>
                <tr>
                  <th>NIM</th>
                  <th>Nama</th>
                  {PRESENSI_STATUS.map((status) => (
                    <th key={status}>{status}</th>
                  ))}
                  <th>Hadir (%)</th>
                </tr>
              </thead>
              <tbody>
                {mahasiswa.map((item) => {
                  const rendah =
                    data.total_pertemuan > 0 &&
                    item.persen_hadir < BATAS_HADIR;
                  return (
                    <tr
                      key={item.id_krs}
                      className={rendah ? "rekap-low" : undefined}
                    >
                      <td>{item.nim}</td>
                      <td>{item.nama}</td>
                      {PRESENSI_STATUS.map((status) => (
                        <td key={status}>{item[status.toLowerCase()]}</td>
                      ))}
                      <td>{item.persen_hadir}%</td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
          <p className="rekap-note">
            Total pertemuan: {data.total_pertemuan}. Merah berarti kehadiran di
            bawah {BATAS_HADIR}%.
          </p>
          <div className="dsn-actions">
            <button
              type="button"
              className="app-button app-button--ghost"
              onClick={handleDownload}
            >
              Unduh CSV
            </button>
          </div>
        </>
      )}
    </section>
  );
}

export default RekapPresensi;
