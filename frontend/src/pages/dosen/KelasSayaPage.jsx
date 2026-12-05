import { useEffect, useState } from "react";
import { Link, useSearchParams } from "react-router";
import { fetchKelasPeriodeRequest } from "../../api/dosen-extra";
import { fetchKelasDetailRequest } from "../../api/dosen-portal";
import Alert from "../../components/ui/Alert";
import EmptyState from "../../components/ui/EmptyState";
import PageHeader from "../../components/ui/PageHeader";
import "./DosenPages.css";

// Samakan dengan path menu dosen di routes/navigation.js.
const PRESENSI_PATH = "/dosen/presensi";
const NILAI_PATH = "/dosen/nilai";

function formatJam(value) {
  return value ? String(value).slice(0, 5) : "-";
}

function labelPeriode(periode) {
  return `${periode.tahun_ajaran} ${periode.tipe_semester}${
    periode.is_aktif ? " (aktif)" : ""
  }`;
}

/**
 * Detail satu kelas: jadwal dan daftar mahasiswa. Pasang dengan key={idKelas}.
 */
function KelasDetail({ idKelas }) {
  const [data, setData] = useState(null);
  const [isLoading, setIsLoading] = useState(true);
  const [loadError, setLoadError] = useState(null);

  useEffect(() => {
    let ignore = false;

    fetchKelasDetailRequest(idKelas)
      .then((response) => {
        if (!ignore) {
          setData(response.data);
        }
      })
      .catch((error) => {
        if (!ignore) {
          setLoadError(error.message || "Gagal memuat detail kelas.");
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

  if (isLoading) {
    return <EmptyState text="Memuat detail kelas..." />;
  }

  if (loadError) {
    return <Alert>{loadError}</Alert>;
  }

  const jadwal = data?.jadwal ?? [];
  const mahasiswa = data?.mahasiswa ?? [];

  return (
    <section className="app-card">
      <h2 className="app-card-title">
        {data?.kelas?.nama_mk} (Kelas {data?.kelas?.kode_kelas})
      </h2>
      <p className="dsn-muted">
        {data?.kelas?.kode_mk} · {data?.kelas?.sks} SKS · Kuota{" "}
        {data?.kelas?.kuota}
      </p>

      <h3 className="dsn-subtitle">Jadwal</h3>
      {jadwal.length === 0 ? (
        <p className="dsn-muted">Belum ada jadwal.</p>
      ) : (
        <ul className="dsn-list">
          {jadwal.map((item, index) => (
            <li key={`${item.hari}-${item.jam_mulai}-${index}`}>
              {item.hari}, {formatJam(item.jam_mulai)} -{" "}
              {formatJam(item.jam_selesai)}
              {item.nama_ruang ? ` · ${item.nama_ruang}` : ""}
            </li>
          ))}
        </ul>
      )}

      <h3 className="dsn-subtitle">Mahasiswa ({mahasiswa.length})</h3>
      {mahasiswa.length === 0 ? (
        <p className="dsn-muted">
          Belum ada mahasiswa dengan KRS disetujui di kelas ini.
        </p>
      ) : (
        <div className="dsn-table-wrap">
          <table className="dsn-table">
            <thead>
              <tr>
                <th>No</th>
                <th>NIM</th>
                <th>Nama</th>
                <th>Angkatan</th>
              </tr>
            </thead>
            <tbody>
              {mahasiswa.map((item, index) => (
                <tr key={item.nim}>
                  <td>{index + 1}</td>
                  <td>{item.nim}</td>
                  <td>{item.nama}</td>
                  <td>{item.angkatan}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </section>
  );
}

function KelasSayaPage() {
  const [searchParams, setSearchParams] = useSearchParams();
  const [idPeriode, setIdPeriode] = useState(null);
  const [state, setState] = useState({
    kelas: [],
    periode: null,
    daftarPeriode: [],
    isLoading: true,
    error: null,
  });

  useEffect(() => {
    let ignore = false;

    fetchKelasPeriodeRequest(idPeriode)
      .then((response) => {
        if (!ignore) {
          setState({
            kelas: response.data ?? [],
            periode: response.periode_aktif ?? null,
            daftarPeriode: response.daftar_periode ?? [],
            isLoading: false,
            error: null,
          });
        }
      })
      .catch((error) => {
        if (!ignore) {
          setState((current) => ({
            ...current,
            kelas: [],
            isLoading: false,
            error: error.message || "Gagal memuat daftar kelas.",
          }));
        }
      });

    return () => {
      ignore = true;
    };
  }, [idPeriode]);

  const { kelas, periode, daftarPeriode, isLoading, error } = state;
  const paramId = Number(searchParams.get("kelas")) || null;
  const idKelas = kelas.some((item) => item.id_kelas === paramId)
    ? paramId
    : (kelas[0]?.id_kelas ?? null);
  const isPeriodeAktif = Boolean(periode?.is_aktif);

  function handleSelectKelas(id) {
    setSearchParams({ kelas: String(id) }, { replace: true });
  }

  function handlePeriodeChange(event) {
    setState((current) => ({ ...current, isLoading: true, error: null }));
    setIdPeriode(Number(event.target.value));
  }

  return (
    <div className="app-stack">
      <PageHeader
        title="Kelas Saya"
        description={
          periode
            ? `Kelas yang Anda ampu pada ${periode.tahun_ajaran} ${periode.tipe_semester}${
                isPeriodeAktif ? "." : " (bukan periode aktif)."
              }`
            : "Kelas yang Anda ampu pada periode akademik aktif."
        }
      />

      {daftarPeriode.length > 1 && (
        <section className="app-card">
          <div className="dsn-filter">
            <label htmlFor="kelas-periode" className="dsn-label">
              Periode
            </label>
            <select
              id="kelas-periode"
              className="dsn-select"
              value={periode?.id_periode ?? ""}
              onChange={handlePeriodeChange}
              disabled={isLoading}
            >
              {!periode && (
                <option value="" disabled>
                  Pilih periode
                </option>
              )}
              {daftarPeriode.map((item) => (
                <option key={item.id_periode} value={item.id_periode}>
                  {labelPeriode(item)}
                </option>
              ))}
            </select>
          </div>
        </section>
      )}

      {isLoading && <EmptyState text="Memuat daftar kelas..." />}
      {error && <Alert>{error}</Alert>}

      {!isLoading && !error && kelas.length === 0 && (
        <EmptyState text="Belum ada kelas yang Anda ampu pada periode ini." />
      )}

      {!isLoading && kelas.length > 0 && (
        <section className="app-card">
          <div className="dsn-table-wrap">
            <table className="dsn-table">
              <thead>
                <tr>
                  <th>Kode MK</th>
                  <th>Mata Kuliah</th>
                  <th>Kelas</th>
                  <th>SKS</th>
                  <th>Peran</th>
                  <th>Mahasiswa</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                {kelas.map((item) => (
                  <tr
                    key={item.id_kelas}
                    className={
                      item.id_kelas === idKelas ? "dsn-row--active" : undefined
                    }
                  >
                    <td>{item.kode_mk}</td>
                    <td>{item.nama_mk}</td>
                    <td>{item.kode_kelas}</td>
                    <td>{item.sks}</td>
                    <td>{item.peran}</td>
                    <td>
                      {item.jumlah_mahasiswa} / {item.kuota}
                    </td>
                    <td>
                      <div className="dsn-row-actions">
                        <button
                          type="button"
                          className="app-button app-button--ghost dsn-button--small"
                          onClick={() => handleSelectKelas(item.id_kelas)}
                        >
                          Detail
                        </button>
                        {isPeriodeAktif && (
                          <>
                            <Link
                              className="dsn-link"
                              to={`${PRESENSI_PATH}?kelas=${item.id_kelas}`}
                            >
                              Presensi
                            </Link>
                            <Link
                              className="dsn-link"
                              to={`${NILAI_PATH}?kelas=${item.id_kelas}`}
                            >
                              Nilai
                            </Link>
                          </>
                        )}
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </section>
      )}

      {!isLoading && idKelas && <KelasDetail key={idKelas} idKelas={idKelas} />}
    </div>
  );
}

export default KelasSayaPage;
