import { useEffect, useState } from "react";
import {
  PRESENSI_STATUS,
  fetchPresensiRequest,
  savePresensiRequest,
} from "../../api/dosen-portal";
import Alert from "../ui/Alert";
import EmptyState from "../ui/EmptyState";
import "../../pages/dosen/DosenPages.css";

/**
 * Formulir presensi satu pertemuan. Pasang dengan key={idPertemuan} agar
 * state ter-reset saat pertemuan berganti.
 */
function PresensiForm({ idKelas, idPertemuan, onSaved }) {
  const [data, setData] = useState(null);
  const [statuses, setStatuses] = useState({});
  const [isLoading, setIsLoading] = useState(true);
  const [isSaving, setIsSaving] = useState(false);
  const [loadError, setLoadError] = useState(null);
  const [alert, setAlert] = useState(null);

  useEffect(() => {
    let ignore = false;

    fetchPresensiRequest(idKelas, idPertemuan)
      .then((response) => {
        if (!ignore) {
          const mahasiswa = response.data?.mahasiswa ?? [];
          setData(response.data);
          setStatuses(
            Object.fromEntries(
              mahasiswa.map((item) => [item.id_krs, item.status ?? ""]),
            ),
          );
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
  }, [idKelas, idPertemuan]);

  function handleChange(idKrs, value) {
    setStatuses((current) => ({ ...current, [idKrs]: value }));
  }

  function handleSemuaHadir() {
    setStatuses((current) =>
      Object.fromEntries(
        Object.keys(current).map((idKrs) => [idKrs, PRESENSI_STATUS[0]]),
      ),
    );
  }

  async function handleSubmit(event) {
    event.preventDefault();
    setAlert(null);

    const presensi = Object.entries(statuses)
      .filter(([, status]) => status !== "")
      .map(([idKrs, status]) => ({ id_krs: Number(idKrs), status }));

    if (presensi.length === 0) {
      setAlert({ type: "danger", message: "Pilih status minimal satu mahasiswa." });
      return;
    }

    setIsSaving(true);
    try {
      const response = await savePresensiRequest(idKelas, idPertemuan, presensi);
      setAlert({ type: "success", message: response.message });
      onSaved?.();
    } catch (error) {
      setAlert({
        type: "danger",
        message: error.message || "Gagal menyimpan presensi.",
      });
    } finally {
      setIsSaving(false);
    }
  }

  if (isLoading) {
    return <EmptyState text="Memuat data presensi..." />;
  }

  if (loadError) {
    return <Alert>{loadError}</Alert>;
  }

  const mahasiswa = data?.mahasiswa ?? [];
  const pertemuan = data?.pertemuan;

  return (
    <section className="app-card">
      <h2 className="app-card-title">
        Presensi Pertemuan ke-{pertemuan?.pertemuan_ke}
        {pertemuan?.tanggal ? ` (${String(pertemuan.tanggal).slice(0, 10)})` : ""}
      </h2>
      {alert && <Alert type={alert.type}>{alert.message}</Alert>}
      {mahasiswa.length === 0 ? (
        <EmptyState text="Belum ada mahasiswa dengan KRS disetujui di kelas ini." />
      ) : (
        <form onSubmit={handleSubmit} noValidate>
          <div className="dsn-table-wrap">
            <table className="dsn-table">
              <thead>
                <tr>
                  <th>No</th>
                  <th>NIM</th>
                  <th>Nama</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                {mahasiswa.map((item, index) => (
                  <tr key={item.id_krs}>
                    <td>{index + 1}</td>
                    <td>{item.nim}</td>
                    <td>{item.nama}</td>
                    <td>
                      <select
                        className="dsn-select dsn-select--small"
                        aria-label={`Status presensi ${item.nama}`}
                        value={statuses[item.id_krs] ?? ""}
                        onChange={(event) =>
                          handleChange(item.id_krs, event.target.value)
                        }
                        disabled={isSaving}
                      >
                        <option value="">Belum diisi</option>
                        {PRESENSI_STATUS.map((status) => (
                          <option key={status} value={status}>
                            {status}
                          </option>
                        ))}
                      </select>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          <div className="dsn-actions">
            <button type="submit" className="app-button" disabled={isSaving}>
              {isSaving ? "Menyimpan..." : "Simpan presensi"}
            </button>
            <button
              type="button"
              className="app-button app-button--ghost"
              onClick={handleSemuaHadir}
              disabled={isSaving}
            >
              Tandai semua hadir
            </button>
          </div>
        </form>
      )}
    </section>
  );
}

export default PresensiForm;
