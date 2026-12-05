import { useEffect, useState } from "react";
import {
  bukaPresensiRequest,
  createPertemuanRequest,
  fetchPertemuanRequest,
  tutupPresensiRequest,
} from "../../api/dosen-portal";
import KelasSelect from "../../components/dosen/KelasSelect";
import PresensiForm from "../../components/dosen/PresensiForm";
import RekapPresensi from "../../components/dosen/RekapPresensi";
import Alert from "../../components/ui/Alert";
import EmptyState from "../../components/ui/EmptyState";
import PageHeader from "../../components/ui/PageHeader";
import { useKelasDosen } from "../../hooks/useKelasDosen";
import "./DosenPages.css";

function todayLocal() {
  const now = new Date();
  const month = String(now.getMonth() + 1).padStart(2, "0");
  const day = String(now.getDate()).padStart(2, "0");
  return `${now.getFullYear()}-${month}-${day}`;
}

function statusJendela(pertemuan) {
  if (pertemuan.presensi_ditutup_at) {
    return "Ditutup";
  }
  if (pertemuan.presensi_dibuka_at) {
    return "Dibuka";
  }
  return "Belum dibuka";
}

/**
 * Daftar pertemuan satu kelas, pembuatan pertemuan, dan pengisian presensi.
 * Pasang dengan key={idKelas}.
 */
function PresensiKelas({ idKelas }) {
  const [pertemuan, setPertemuan] = useState([]);
  const [isLoading, setIsLoading] = useState(true);
  const [loadError, setLoadError] = useState(null);
  const [alert, setAlert] = useState(null);
  const [reload, setReload] = useState(0);
  const [selectedId, setSelectedId] = useState(null);
  const [busyId, setBusyId] = useState(null);
  const [isCreating, setIsCreating] = useState(false);
  const [form, setForm] = useState({
    pertemuan_ke: "",
    tanggal: todayLocal(),
    materi: "",
  });

  useEffect(() => {
    let ignore = false;

    fetchPertemuanRequest(idKelas)
      .then((response) => {
        if (!ignore) {
          setPertemuan(response.data ?? []);
          setLoadError(null);
        }
      })
      .catch((error) => {
        if (!ignore) {
          setLoadError(error.message || "Gagal memuat daftar pertemuan.");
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
  }, [idKelas, reload]);

  const nextKe =
    pertemuan.reduce((max, item) => Math.max(max, item.pertemuan_ke), 0) + 1;
  const pertemuanKeValue =
    form.pertemuan_ke === "" ? String(nextKe) : form.pertemuan_ke;

  function handleFormChange(event) {
    const { name, value } = event.target;
    setForm((current) => ({ ...current, [name]: value }));
  }

  async function handleCreate(event) {
    event.preventDefault();
    setAlert(null);
    setIsCreating(true);

    try {
      const response = await createPertemuanRequest(idKelas, {
        pertemuan_ke: Number(pertemuanKeValue),
        tanggal: form.tanggal,
        materi: form.materi.trim() || null,
      });
      setAlert({ type: "success", message: response.message });
      setForm((current) => ({ ...current, pertemuan_ke: "", materi: "" }));
      setSelectedId(response.data?.id_pertemuan ?? null);
      setReload((current) => current + 1);
    } catch (error) {
      const firstError = error.errors
        ? Object.values(error.errors).flat()[0]
        : null;
      setAlert({
        type: "danger",
        message: firstError || error.message || "Gagal membuat pertemuan.",
      });
    } finally {
      setIsCreating(false);
    }
  }

  async function handleJendela(item, action) {
    setAlert(null);
    setBusyId(item.id_pertemuan);

    try {
      const request =
        action === "buka" ? bukaPresensiRequest : tutupPresensiRequest;
      const response = await request(idKelas, item.id_pertemuan);
      setAlert({ type: "success", message: response.message });
      setReload((current) => current + 1);
    } catch (error) {
      setAlert({
        type: "danger",
        message: error.message || "Gagal mengubah status presensi.",
      });
    } finally {
      setBusyId(null);
    }
  }

  if (isLoading) {
    return <EmptyState text="Memuat daftar pertemuan..." />;
  }

  if (loadError) {
    return <Alert>{loadError}</Alert>;
  }

  return (
    <>
      {alert && <Alert type={alert.type}>{alert.message}</Alert>}

      <section className="app-card">
        <h2 className="app-card-title">Buat Pertemuan</h2>
        <form className="dsn-inline-form" onSubmit={handleCreate} noValidate>
          <div className="dsn-filter">
            <label htmlFor="pertemuan-ke" className="dsn-label">
              Pertemuan ke
            </label>
            <input
              id="pertemuan-ke"
              name="pertemuan_ke"
              type="number"
              min="1"
              max="32"
              className="dsn-input dsn-input--small"
              value={pertemuanKeValue}
              onChange={handleFormChange}
              disabled={isCreating}
            />
          </div>
          <div className="dsn-filter">
            <label htmlFor="pertemuan-tanggal" className="dsn-label">
              Tanggal
            </label>
            <input
              id="pertemuan-tanggal"
              name="tanggal"
              type="date"
              className="dsn-input"
              value={form.tanggal}
              onChange={handleFormChange}
              disabled={isCreating}
            />
          </div>
          <div className="dsn-filter dsn-filter--grow">
            <label htmlFor="pertemuan-materi" className="dsn-label">
              Materi (opsional)
            </label>
            <input
              id="pertemuan-materi"
              name="materi"
              type="text"
              maxLength={255}
              className="dsn-input"
              value={form.materi}
              onChange={handleFormChange}
              disabled={isCreating}
            />
          </div>
          <button type="submit" className="app-button" disabled={isCreating}>
            {isCreating ? "Menyimpan..." : "Buat pertemuan"}
          </button>
        </form>
      </section>

      <section className="app-card">
        <h2 className="app-card-title">Daftar Pertemuan</h2>
        {pertemuan.length === 0 ? (
          <EmptyState text="Belum ada pertemuan. Buat pertemuan pertama di atas." />
        ) : (
          <div className="dsn-table-wrap">
            <table className="dsn-table">
              <thead>
                <tr>
                  <th>Ke</th>
                  <th>Tanggal</th>
                  <th>Materi</th>
                  <th>Hadir</th>
                  <th>Presensi</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                {pertemuan.map((item) => {
                  const status = statusJendela(item);
                  const isBusy = busyId === item.id_pertemuan;
                  return (
                    <tr
                      key={item.id_pertemuan}
                      className={
                        item.id_pertemuan === selectedId
                          ? "dsn-row--active"
                          : undefined
                      }
                    >
                      <td>{item.pertemuan_ke}</td>
                      <td>{String(item.tanggal).slice(0, 10)}</td>
                      <td>{item.materi || "-"}</td>
                      <td>{item.jumlah_hadir}</td>
                      <td>
                        <span className="dsn-badge">{status}</span>
                      </td>
                      <td>
                        <div className="dsn-row-actions">
                          <button
                            type="button"
                            className="app-button dsn-button--small"
                            onClick={() => setSelectedId(item.id_pertemuan)}
                          >
                            Isi presensi
                          </button>
                          {status === "Dibuka" ? (
                            <button
                              type="button"
                              className="app-button app-button--ghost dsn-button--small"
                              onClick={() => handleJendela(item, "tutup")}
                              disabled={isBusy}
                            >
                              Tutup
                            </button>
                          ) : (
                            <button
                              type="button"
                              className="app-button app-button--ghost dsn-button--small"
                              onClick={() => handleJendela(item, "buka")}
                              disabled={isBusy}
                            >
                              Buka
                            </button>
                          )}
                        </div>
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
        )}
      </section>

      <RekapPresensi idKelas={idKelas} reloadKey={reload} />

      {selectedId && (
        <PresensiForm
          key={selectedId}
          idKelas={idKelas}
          idPertemuan={selectedId}
          onSaved={() => setReload((current) => current + 1)}
        />
      )}
    </>
  );
}

function PresensiPage() {
  const { kelas, isLoading, error, idKelas, setIdKelas } = useKelasDosen();

  return (
    <div className="app-stack">
      <PageHeader
        title="Presensi"
        description="Buat pertemuan lalu isi kehadiran mahasiswa pada kelas yang Anda ampu."
      />

      {isLoading && <EmptyState text="Memuat daftar kelas..." />}
      {error && <Alert>{error}</Alert>}

      {!isLoading && !error && kelas.length === 0 && (
        <EmptyState text="Belum ada kelas yang Anda ampu pada periode aktif." />
      )}

      {kelas.length > 0 && (
        <section className="app-card">
          <KelasSelect
            kelas={kelas}
            value={idKelas}
            onChange={setIdKelas}
            id="presensi-kelas"
          />
        </section>
      )}

      {idKelas && <PresensiKelas key={idKelas} idKelas={idKelas} />}
    </div>
  );
}

export default PresensiPage;
