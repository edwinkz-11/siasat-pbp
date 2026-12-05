import { useEffect, useState } from "react";
import {
  fetchKrsMenungguRequest,
  setujuiKrsRequest,
  tolakKrsRequest,
} from "../../api/dosen-portal";
import Alert from "../../components/ui/Alert";
import EmptyState from "../../components/ui/EmptyState";
import PageHeader from "../../components/ui/PageHeader";
import "./DosenPages.css";

function PersetujuanKrsPage() {
  const [rows, setRows] = useState([]);
  const [isLoading, setIsLoading] = useState(true);
  const [loadError, setLoadError] = useState(null);
  const [alert, setAlert] = useState(null);
  const [busyId, setBusyId] = useState(null);
  const [rejectingId, setRejectingId] = useState(null);
  const [keterangan, setKeterangan] = useState("");

  useEffect(() => {
    let ignore = false;

    fetchKrsMenungguRequest()
      .then((response) => {
        if (!ignore) {
          setRows(response.data ?? []);
        }
      })
      .catch((error) => {
        if (!ignore) {
          setLoadError(error.message || "Gagal memuat daftar KRS.");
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

  async function proses(item, action) {
    setAlert(null);
    setBusyId(item.id_krs);

    try {
      const response =
        action === "setujui"
          ? await setujuiKrsRequest(item.id_krs)
          : await tolakKrsRequest(item.id_krs, keterangan.trim());
      setRows((current) =>
        current.filter((row) => row.id_krs !== item.id_krs),
      );
      setRejectingId(null);
      setKeterangan("");
      setAlert({
        type: "success",
        message: `${response.message} (${item.nim} - ${item.nama_mk})`,
      });
    } catch (error) {
      const firstError = error.errors
        ? Object.values(error.errors).flat()[0]
        : null;
      setAlert({
        type: "danger",
        message: firstError || error.message || "Gagal memproses KRS.",
      });
    } finally {
      setBusyId(null);
    }
  }

  function handleStartReject(item) {
    setAlert(null);
    setKeterangan("");
    setRejectingId(item.id_krs);
  }

  return (
    <div className="app-stack">
      <PageHeader
        title="Persetujuan KRS"
        description="KRS mahasiswa bimbingan Anda yang menunggu persetujuan."
      />

      {alert && <Alert type={alert.type}>{alert.message}</Alert>}
      {loadError && <Alert>{loadError}</Alert>}
      {isLoading && <EmptyState text="Memuat daftar KRS..." />}

      {!isLoading && !loadError && rows.length === 0 && (
        <EmptyState text="Tidak ada KRS yang menunggu persetujuan." />
      )}

      {rows.length > 0 && (
        <section className="app-card">
          <div className="dsn-table-wrap">
            <table className="dsn-table">
              <thead>
                <tr>
                  <th>NIM</th>
                  <th>Nama</th>
                  <th>Kode MK</th>
                  <th>Mata Kuliah</th>
                  <th>SKS</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                {rows.map((item) => {
                  const isBusy = busyId === item.id_krs;
                  const isRejecting = rejectingId === item.id_krs;
                  return (
                    <tr key={item.id_krs}>
                      <td>{item.nim}</td>
                      <td>{item.nama}</td>
                      <td>{item.kode_mk}</td>
                      <td>{item.nama_mk}</td>
                      <td>{item.sks}</td>
                      <td>
                        {isRejecting ? (
                          <div className="dsn-reject">
                            <input
                              type="text"
                              className="dsn-input"
                              placeholder="Alasan penolakan (opsional)"
                              aria-label={`Alasan menolak ${item.nama_mk}`}
                              maxLength={100}
                              value={keterangan}
                              onChange={(event) =>
                                setKeterangan(event.target.value)
                              }
                              disabled={isBusy}
                            />
                            <div className="dsn-row-actions">
                              <button
                                type="button"
                                className="app-button dsn-button--small"
                                onClick={() => proses(item, "tolak")}
                                disabled={isBusy}
                              >
                                {isBusy ? "Memproses..." : "Kirim penolakan"}
                              </button>
                              <button
                                type="button"
                                className="app-button app-button--ghost dsn-button--small"
                                onClick={() => setRejectingId(null)}
                                disabled={isBusy}
                              >
                                Batal
                              </button>
                            </div>
                          </div>
                        ) : (
                          <div className="dsn-row-actions">
                            <button
                              type="button"
                              className="app-button dsn-button--small"
                              onClick={() => proses(item, "setujui")}
                              disabled={isBusy}
                            >
                              {isBusy ? "Memproses..." : "Setujui"}
                            </button>
                            <button
                              type="button"
                              className="app-button app-button--ghost dsn-button--small"
                              onClick={() => handleStartReject(item)}
                              disabled={isBusy}
                            >
                              Tolak
                            </button>
                          </div>
                        )}
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
        </section>
      )}
    </div>
  );
}

export default PersetujuanKrsPage;
