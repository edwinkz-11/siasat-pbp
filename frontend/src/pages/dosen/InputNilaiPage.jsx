import { useEffect, useState } from "react";
import { fetchNilaiRequest, saveNilaiRequest } from "../../api/dosen-portal";
import KelasSelect from "../../components/dosen/KelasSelect";
import Alert from "../../components/ui/Alert";
import EmptyState from "../../components/ui/EmptyState";
import PageHeader from "../../components/ui/PageHeader";
import { useKelasDosen } from "../../hooks/useKelasDosen";
import { downloadCsv } from "../../utils/downloadCsv";
import "./DosenPages.css";

/**
 * Tabel input nilai satu kelas. Pasang dengan key={idKelas}.
 */
function NilaiKelas({ idKelas }) {
  const [rows, setRows] = useState([]);
  const [inputs, setInputs] = useState({});
  const [isLoading, setIsLoading] = useState(true);
  const [isSaving, setIsSaving] = useState(false);
  const [loadError, setLoadError] = useState(null);
  const [alert, setAlert] = useState(null);
  const [reload, setReload] = useState(0);

  useEffect(() => {
    let ignore = false;

    fetchNilaiRequest(idKelas)
      .then((response) => {
        if (!ignore) {
          const data = response.data ?? [];
          setRows(data);
          setInputs(
            Object.fromEntries(
              data.map((item) => [item.id_krs, item.nilai_angka ?? ""]),
            ),
          );
          setLoadError(null);
        }
      })
      .catch((error) => {
        if (!ignore) {
          setLoadError(error.message || "Gagal memuat daftar nilai.");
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

  function handleChange(idKrs, value) {
    setInputs((current) => ({ ...current, [idKrs]: value }));
  }

  async function handleSubmit(event) {
    event.preventDefault();
    setAlert(null);

    const nilai = [];
    for (const item of rows) {
      const raw = String(inputs[item.id_krs] ?? "").trim();
      if (raw === "") {
        continue;
      }
      const angka = Number(raw);
      if (!Number.isFinite(angka) || angka < 0 || angka > 100) {
        setAlert({
          type: "danger",
          message: `Nilai ${item.nama} harus berupa angka 0 sampai 100.`,
        });
        return;
      }
      nilai.push({ id_krs: item.id_krs, nilai_angka: angka });
    }

    if (nilai.length === 0) {
      setAlert({ type: "danger", message: "Isi nilai minimal satu mahasiswa." });
      return;
    }

    setIsSaving(true);
    try {
      const response = await saveNilaiRequest(idKelas, nilai);
      setAlert({ type: "success", message: response.message });
      setReload((current) => current + 1);
    } catch (error) {
      setAlert({
        type: "danger",
        message: error.message || "Gagal menyimpan nilai.",
      });
    } finally {
      setIsSaving(false);
    }
  }

  function handleDownload() {
    downloadCsv(
      `nilai-kelas-${idKelas}.csv`,
      ["NIM", "Nama", "Nilai Angka", "Nilai Huruf"],
      rows.map((item) => [
        item.nim,
        item.nama,
        item.nilai_angka ?? "",
        item.nilai_huruf ?? "",
      ]),
    );
  }

  if (isLoading) {
    return <EmptyState text="Memuat daftar nilai..." />;
  }

  if (loadError) {
    return <Alert>{loadError}</Alert>;
  }

  return (
    <section className="app-card">
      <h2 className="app-card-title">Daftar Nilai</h2>
      {alert && <Alert type={alert.type}>{alert.message}</Alert>}
      {rows.length === 0 ? (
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
                  <th>Nilai Angka (0-100)</th>
                  <th>Nilai Huruf</th>
                </tr>
              </thead>
              <tbody>
                {rows.map((item, index) => (
                  <tr key={item.id_krs}>
                    <td>{index + 1}</td>
                    <td>{item.nim}</td>
                    <td>{item.nama}</td>
                    <td>
                      <input
                        type="number"
                        className="dsn-input dsn-input--small"
                        aria-label={`Nilai angka ${item.nama}`}
                        min="0"
                        max="100"
                        step="0.01"
                        value={inputs[item.id_krs] ?? ""}
                        onChange={(event) =>
                          handleChange(item.id_krs, event.target.value)
                        }
                        disabled={isSaving}
                      />
                    </td>
                    <td>
                      {item.nilai_huruf ? (
                        <span className="dsn-badge">{item.nilai_huruf}</span>
                      ) : (
                        "-"
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          <p className="dsn-muted">
            Nilai huruf dihitung otomatis dari skala nilai setelah disimpan.
          </p>
          <div className="dsn-actions">
            <button type="submit" className="app-button" disabled={isSaving}>
              {isSaving ? "Menyimpan..." : "Simpan nilai"}
            </button>
            <button
              type="button"
              className="app-button app-button--ghost"
              onClick={handleDownload}
              disabled={isSaving}
            >
              Unduh CSV
            </button>
          </div>
        </form>
      )}
    </section>
  );
}

function InputNilaiPage() {
  const { kelas, isLoading, error, idKelas, setIdKelas } = useKelasDosen();

  return (
    <div className="app-stack">
      <PageHeader
        title="Input Nilai"
        description="Isi nilai angka mahasiswa pada kelas yang Anda ampu."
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
            id="nilai-kelas"
          />
        </section>
      )}

      {idKelas && <NilaiKelas key={idKelas} idKelas={idKelas} />}
    </div>
  );
}

export default InputNilaiPage;
