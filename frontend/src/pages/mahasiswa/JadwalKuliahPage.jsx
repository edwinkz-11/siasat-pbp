import { useEffect, useState } from "react";
import { Link } from "react-router";
import { downloadKelasFileRequest, fetchJadwalRequest } from "../../api/jadwal";
import MahasiswaPageShell from "../../components/mahasiswa/MahasiswaPageShell";
import Alert from "../../components/ui/Alert";
import EmptyState from "../../components/ui/EmptyState";
import "./KartuStudiPage.css";
import "./JadwalPage.css";

function renderLines(items, renderItem, keyPrefix) {
  if (!items || items.length === 0) {
    return "-";
  }

  return (
    <div className="jd-stack-lines">
      {items.map((item, idx) => (
        <span key={`${keyPrefix}-${idx}`}>{renderItem(item)}</span>
      ))}
    </div>
  );
}

function JadwalKuliahPage() {
  const [data, setData] = useState(null);
  const [selectedPeriodeId, setSelectedPeriodeId] = useState(null);
  const [isLoading, setIsLoading] = useState(true);
  const [loadError, setLoadError] = useState(null);
  const [alert, setAlert] = useState(null);

  useEffect(() => {
    let ignore = false;

    fetchJadwalRequest(selectedPeriodeId)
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
          setLoadError(error.message || "Gagal memuat jadwal kuliah.");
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

  async function handleDownloadRps(idKelas, file) {
    setAlert(null);

    try {
      await downloadKelasFileRequest(idKelas, file.id_file, file.nama_file);
    } catch (error) {
      setAlert({
        type: "danger",
        message: error.message || "Gagal mengunduh file RPS.",
      });
    }
  }

  if (isLoading && !data) {
    return (
      <MahasiswaPageShell>
        <EmptyState text="Memuat jadwal kuliah..." />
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
      <h1 className="app-page-title">Jadwal Kuliah</h1>

      {alert && <Alert type={alert.type}>{alert.message}</Alert>}
      {loadError && <Alert>{loadError}</Alert>}

      <div className="ks-filter">
        <label htmlFor="jadwal-periode" className="ks-filter-label">
          Periode
        </label>
        <select
          id="jadwal-periode"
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

      {data?.selected_periode_label && (
        <p className="jd-periode-caption">{data.selected_periode_label}</p>
      )}

      <section className="app-card app-card--flush">
        <div className="app-table-wrap">
          <table className="app-table ks-table jd-table jd-table--jadwal">
            <thead>
              <tr>
                <th scope="col">No</th>
                <th scope="col">Kode</th>
                <th scope="col">Matakuliah</th>
                <th scope="col">Kode Dosen</th>
                <th scope="col">Nama Dosen</th>
                <th scope="col">Hari</th>
                <th scope="col">Jam</th>
                <th scope="col">Ruang</th>
                <th scope="col" className="jd-col-center">
                  Kehadiran (Hadir/Pertemuan)
                </th>
                <th scope="col">File RPS</th>
                <th scope="col">Presensi</th>
              </tr>
            </thead>
            <tbody>
              {items.length === 0 ? (
                <tr>
                  <td colSpan={11} className="ks-empty-cell">
                    Belum ada jadwal kuliah pada periode ini.
                  </td>
                </tr>
              ) : (
                items.map((item, index) => (
                  <tr key={item.id_krs}>
                    <td>{index + 1}</td>
                    <td>
                      {item.is_active_period ? (
                        <Link
                          className="jd-link"
                          to={`/mahasiswa/kelas/${item.id_kelas}/peserta`}
                        >
                          {item.kode_mk}
                          {item.kode_kelas}
                        </Link>
                      ) : (
                        <>
                          {item.kode_mk}
                          {item.kode_kelas}
                        </>
                      )}
                    </td>
                    <td>
                      {item.nama_mk} {item.kode_kelas}
                    </td>
                    <td>
                      {renderLines(
                        item.dosen,
                        (dosen) => dosen.kode_dosen,
                        `kd-${item.id_krs}`,
                      )}
                    </td>
                    <td>
                      {renderLines(
                        item.dosen,
                        (dosen) => dosen.nama_dosen,
                        `nd-${item.id_krs}`,
                      )}
                    </td>
                    <td>
                      {renderLines(
                        item.jadwal,
                        (jadwal) => jadwal.hari_nama,
                        `hr-${item.id_krs}`,
                      )}
                    </td>
                    <td>
                      {renderLines(
                        item.jadwal,
                        (jadwal) => `${jadwal.jam_mulai}-${jadwal.jam_selesai}`,
                        `jm-${item.id_krs}`,
                      )}
                    </td>
                    <td>
                      {renderLines(
                        item.jadwal,
                        (jadwal) => jadwal.kode_ruang,
                        `rg-${item.id_krs}`,
                      )}
                    </td>
                    <td className="jd-col-center">
                      {item.hadir_count} dari {item.pertemuan_count}
                    </td>
                    <td>
                      {item.rps_files.length > 0 && (
                        <div className="jd-stack-lines">
                          {item.rps_files.map((file) => (
                            <button
                              key={file.id_file}
                              type="button"
                              className="jd-text-button"
                              title={file.nama_file}
                              onClick={() =>
                                handleDownloadRps(item.id_kelas, file)
                              }
                            >
                              {file.nama_file}
                            </button>
                          ))}
                        </div>
                      )}
                    </td>
                    <td>
                      {!item.is_active_period ? (
                        <span className="jd-status-muted">-</span>
                      ) : item.status === "DISETUJUI" ? (
                        <Link
                          className="jd-link"
                          to={`/mahasiswa/kelas/${item.id_kelas}`}
                        >
                          Presensi
                        </Link>
                      ) : (
                        <span className="jd-status-muted">Diajukan</span>
                      )}
                    </td>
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

export default JadwalKuliahPage;

