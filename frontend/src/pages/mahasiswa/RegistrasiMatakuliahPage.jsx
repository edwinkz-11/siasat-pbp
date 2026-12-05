import { useEffect, useState } from "react";
import {
  ambilMatakuliahRequest,
  fetchRegistrasiMatakuliahRequest,
} from "../../api/registrasi-matakuliah";
import MahasiswaPageShell from "../../components/mahasiswa/MahasiswaPageShell";
import Alert from "../../components/ui/Alert";
import EmptyState from "../../components/ui/EmptyState";
import "./RegistrasiMatakuliahPage.css";

function RegistrasiMatakuliahPage() {
  const [data, setData] = useState(null);
  const [isLoading, setIsLoading] = useState(true);
  const [submittingId, setSubmittingId] = useState(null);
  const [loadError, setLoadError] = useState(null);
  const [alert, setAlert] = useState(null);

  useEffect(() => {
    let ignore = false;

    fetchRegistrasiMatakuliahRequest()
      .then((response) => {
        if (!ignore) {
          setData(response.data);
          setLoadError(null);
        }
      })
      .catch((error) => {
        if (!ignore) {
          setLoadError(error.message || "Gagal memuat data registrasi matakuliah.");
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

  async function handleTambah(idKelas) {
    setAlert(null);
    setSubmittingId(idKelas);

    try {
      const response = await ambilMatakuliahRequest(idKelas);
      setData(response.data);
      setAlert({ type: "success", message: response.message });
    } catch (error) {
      setAlert({
        type: "danger",
        message: error.message || "Gagal mengambil matakuliah.",
      });
    } finally {
      setSubmittingId(null);
    }
  }

  const items = data?.items ?? [];

  return (
    <MahasiswaPageShell summary={data?.mahasiswa}>
      <header className="app-page-header">
        <h1 className="app-page-title">Registrasi Matakuliah</h1>
      </header>

      {loadError && <Alert type="danger">{loadError}</Alert>}
      {alert && (
        <div className="rm-alert">
          <Alert type={alert.type}>{alert.message}</Alert>
        </div>
      )}

      {!loadError && isLoading && !data && (
        <EmptyState text="Memuat data registrasi matakuliah..." />
      )}

      {!loadError && data && !data.dibuka && (
        <div className="rm-alert">
          <Alert type="warning">{data.pesan_blokir}</Alert>
        </div>
      )}

      {!loadError && data?.dibuka && (
        <>
          <section className="app-card rm-summary" aria-label="Ringkasan SKS">
            <span>{data.periode_label}</span>
            <span>
              Diambil <strong>{data.total_sks_diambil}</strong> dari{" "}
              {data.beban_sks_maks} sks
            </span>
          </section>

          <section className="app-card app-card--flush">
            <div className="app-table-wrap">
              <table className="app-table rm-table">
                <thead>
                  <tr>
                    <th scope="col">Kode</th>
                    <th scope="col">Matakuliah</th>
                    <th scope="col">Kelas</th>
                    <th scope="col" className="rm-col-num">
                      SKS
                    </th>
                    <th scope="col">Dosen</th>
                    <th scope="col">Jadwal</th>
                    <th scope="col" className="rm-col-num">
                      Sisa kuota
                    </th>
                    <th scope="col">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  {items.length === 0 ? (
                    <tr>
                      <td colSpan={8} className="rm-empty-cell">
                        Belum ada kelas yang dibuka pada periode ini.
                      </td>
                    </tr>
                  ) : (
                    items.map((item) => (
                      <tr key={item.id_kelas}>
                        <td>{item.kode_mk}</td>
                        <td>{item.nama_mk}</td>
                        <td>{item.kode_kelas}</td>
                        <td className="rm-col-num">{item.sks}</td>
                        <td>
                          {item.dosen.length > 0 ? item.dosen.join(", ") : "-"}
                        </td>
                        <td>
                          {item.jadwal.length === 0 ? (
                            "-"
                          ) : (
                            item.jadwal.map((j, idx) => (
                              <div key={`${item.id_kelas}-j-${idx}`}>
                                {j.hari_nama} {j.jam_mulai}-{j.jam_selesai} (
                                {j.kode_ruang})
                              </div>
                            ))
                          )}
                        </td>
                        <td className="rm-col-num">
                          {item.sisa_kuota} / {item.kuota}
                        </td>
                        <td>
                          {item.diambil ? (
                            <span className="rm-status">
                              <span
                                className="rm-status-dot"
                                aria-hidden="true"
                              />
                              Diambil
                            </span>
                          ) : (
                            <button
                              type="button"
                              className="app-button app-button--small"
                              disabled={
                                submittingId !== null || item.sisa_kuota <= 0
                              }
                              onClick={() => handleTambah(item.id_kelas)}
                            >
                              {submittingId === item.id_kelas
                                ? "Menyimpan..."
                                : item.sisa_kuota <= 0
                                  ? "Penuh"
                                  : "Tambah"}
                            </button>
                          )}
                        </td>
                      </tr>
                    ))
                  )}
                </tbody>
              </table>
            </div>
          </section>
        </>
      )}
    </MahasiswaPageShell>
  );
}

export default RegistrasiMatakuliahPage;

