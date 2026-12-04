import { useEffect, useState } from "react";
import { Link, useParams } from "react-router";
import { fetchKelasPesertaRequest } from "../../api/jadwal";
import MahasiswaPageShell from "../../components/mahasiswa/MahasiswaPageShell";
import Alert from "../../components/ui/Alert";
import EmptyState from "../../components/ui/EmptyState";
import "./KartuStudiPage.css";
import "./JadwalPage.css";

function DaftarPesertaPage() {
  const { idKelas } = useParams();
  const [data, setData] = useState(null);
  const [isLoading, setIsLoading] = useState(true);
  const [loadError, setLoadError] = useState(null);

  useEffect(() => {
    let ignore = false;

    fetchKelasPesertaRequest(idKelas)
      .then((response) => {
        if (!ignore) {
          setData(response.data);
          setLoadError(null);
        }
      })
      .catch((error) => {
        if (!ignore) {
          setLoadError(error.message || "Gagal memuat daftar peserta.");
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

  if (isLoading && !data) {
    return (
      <MahasiswaPageShell>
        <EmptyState text="Memuat daftar peserta..." />
      </MahasiswaPageShell>
    );
  }

  if (loadError && !data) {
    return (
      <MahasiswaPageShell>
        <h1 className="app-page-title">Daftar Peserta</h1>
        <Link className="jd-link jd-back-link" to="/mahasiswa/jadwal">
          Kembali ke jadwal
        </Link>
        <Alert>{loadError}</Alert>
      </MahasiswaPageShell>
    );
  }

  const kelas = data.kelas;
  const peserta = data.peserta ?? [];

  return (
    <MahasiswaPageShell summary={data?.mahasiswa}>
      <h1 className="app-page-title">Daftar Peserta</h1>

      <Link className="jd-link jd-back-link" to="/mahasiswa/jadwal">
        Kembali ke jadwal
      </Link>

      <p className="jd-course-heading">
        {kelas.kode_mk} - {kelas.nama_mk}
      </p>

      <h2 className="jd-section-title">
        Kelas {kelas.kode_kelas} ({peserta.length} peserta)
      </h2>

      <section className="app-card app-card--flush">
        <div className="app-table-wrap">
          <table className="app-table ks-table jd-table--narrow">
            <thead>
              <tr>
                <th scope="col">No</th>
                <th scope="col">NIM</th>
                <th scope="col">Nama</th>
              </tr>
            </thead>
            <tbody>
              {peserta.length === 0 ? (
                <tr>
                  <td colSpan={3} className="ks-empty-cell">
                    Belum ada peserta terdaftar.
                  </td>
                </tr>
              ) : (
                peserta.map((item, index) => (
                  <tr
                    key={item.nim}
                    className={item.is_self ? "jd-row-self" : undefined}
                  >
                    <td>{index + 1}</td>
                    <td>{item.nim}</td>
                    <td>{item.nama}</td>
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

export default DaftarPesertaPage;

