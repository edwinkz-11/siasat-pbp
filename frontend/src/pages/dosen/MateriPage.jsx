import { useEffect, useState } from "react";
import {
  deleteFileKelasRequest,
  fetchMateriRequest,
  saveTautanRequest,
  uploadFileKelasRequest,
} from "../../api/materi-dosen";
import KelasSelect from "../../components/dosen/KelasSelect";
import Alert from "../../components/ui/Alert";
import ConfirmableActions from "../../components/ui/ConfirmableActions";
import EmptyState from "../../components/ui/EmptyState";
import PageHeader from "../../components/ui/PageHeader";
import { useKelasDosen } from "../../hooks/useKelasDosen";
import "./DosenPages.css";

function pesanGalat(error) {
  const rincian = Object.values(error.errors ?? {}).flat();

  return rincian.length ? rincian.join(" ") : error.message;
}

function FormTautan({ idKelas, pertemuan, onResult }) {
  const [linkMateri, setLinkMateri] = useState(pertemuan.link_materi ?? "");
  const [joinMeet, setJoinMeet] = useState(pertemuan.join_meet ?? "");
  const [isSaving, setIsSaving] = useState(false);
  const idMateri = `materi-${pertemuan.id_pertemuan}`;
  const idMeet = `meet-${pertemuan.id_pertemuan}`;

  async function handleSubmit(event) {
    event.preventDefault();
    setIsSaving(true);

    try {
      const response = await saveTautanRequest(idKelas, pertemuan.id_pertemuan, {
        link_materi: linkMateri.trim(),
        join_meet: joinMeet.trim(),
      });
      onResult({ type: "success", message: response.message });
    } catch (error) {
      onResult({ type: "danger", message: pesanGalat(error) });
    } finally {
      setIsSaving(false);
    }
  }

  return (
    <form className="dsn-inline-form" onSubmit={handleSubmit} noValidate>
      <strong className="app-nowrap">Pertemuan {pertemuan.pertemuan_ke}</strong>
      <div className="dsn-filter dsn-filter--grow">
        <label htmlFor={idMateri} className="dsn-label">
          Link materi
        </label>
        <input
          id={idMateri}
          type="url"
          className="dsn-input"
          maxLength={255}
          placeholder="https://"
          value={linkMateri}
          onChange={(event) => setLinkMateri(event.target.value)}
        />
      </div>
      <div className="dsn-filter dsn-filter--grow">
        <label htmlFor={idMeet} className="dsn-label">
          Link meet
        </label>
        <input
          id={idMeet}
          type="url"
          className="dsn-input"
          maxLength={255}
          placeholder="https://"
          value={joinMeet}
          onChange={(event) => setJoinMeet(event.target.value)}
        />
      </div>
      <button type="submit" className="app-button" disabled={isSaving}>
        {isSaving ? "Menyimpan..." : "Simpan"}
      </button>
    </form>
  );
}

/**
 * Link dan berkas satu kelas. Pasang dengan key={idKelas}.
 */
function MateriKelas({ idKelas }) {
  const [data, setData] = useState(null);
  const [loadError, setLoadError] = useState("");
  const [alert, setAlert] = useState(null);
  const [reload, setReload] = useState(0);
  const [isBusy, setIsBusy] = useState(false);

  useEffect(() => {
    let ignore = false;

    fetchMateriRequest(idKelas)
      .then((response) => {
        if (!ignore) {
          setData(response.data);
          setLoadError("");
        }
      })
      .catch((error) => {
        if (!ignore) {
          setLoadError(error.message);
        }
      });

    return () => {
      ignore = true;
    };
  }, [idKelas, reload]);

  async function jalankan(aksi) {
    setAlert(null);
    setIsBusy(true);

    try {
      const response = await aksi();
      setAlert({ type: "success", message: response.message });
      setReload((current) => current + 1);
    } catch (error) {
      setAlert({ type: "danger", message: pesanGalat(error) });
    } finally {
      setIsBusy(false);
    }
  }

  async function handleUpload(event) {
    event.preventDefault();
    const form = event.currentTarget;
    const file = form.elements.file.files[0];

    if (!file) {
      setAlert({ type: "danger", message: "Pilih berkas terlebih dahulu." });
      return;
    }

    await jalankan(() => uploadFileKelasRequest(idKelas, file));
    form.reset();
  }

  if (loadError) {
    return <Alert>{loadError}</Alert>;
  }

  if (!data) {
    return <EmptyState text="Memuat materi..." />;
  }

  return (
    <>
      {alert && <Alert type={alert.type}>{alert.message}</Alert>}

      <section className="app-card app-stack">
        <h2 className="app-card-title">Link per pertemuan</h2>
        {data.pertemuan.length === 0 ? (
          <p className="dsn-muted">
            Belum ada pertemuan. Buat pertemuan lewat menu Presensi.
          </p>
        ) : (
          data.pertemuan.map((item) => (
            <FormTautan
              key={item.id_pertemuan}
              idKelas={idKelas}
              pertemuan={item}
              onResult={setAlert}
            />
          ))
        )}
      </section>

      <section className="app-card app-stack">
        <h2 className="app-card-title">Berkas kelas</h2>
        <form className="dsn-inline-form" onSubmit={handleUpload}>
          <div className="dsn-filter dsn-filter--grow">
            <label htmlFor="berkas-kelas" className="dsn-label">
              Berkas (maksimal 5 MB)
            </label>
            <input
              id="berkas-kelas"
              name="file"
              type="file"
              className="dsn-input"
              style={{ width: "100%" }}
              accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip,.txt,.jpg,.jpeg,.png"
            />
          </div>
          <button type="submit" className="app-button" disabled={isBusy}>
            Unggah
          </button>
        </form>

        {data.files.length === 0 ? (
          <p className="dsn-muted">Belum ada berkas.</p>
        ) : (
          <ul className="app-list">
            {data.files.map((file) => (
              <li key={file.id_file} className="app-card-head">
                <span className="app-wrap">{file.nama_file}</span>
                <ConfirmableActions
                  disabled={isBusy}
                  actions={[
                    {
                      key: "hapus",
                      label: "Hapus",
                      danger: true,
                      confirm: "Hapus berkas?",
                      onClick: () =>
                        jalankan(() => deleteFileKelasRequest(idKelas, file.id_file)),
                    },
                  ]}
                />
              </li>
            ))}
          </ul>
        )}
      </section>
    </>
  );
}

function MateriPage() {
  const { kelas, isLoading, error, idKelas, setIdKelas } = useKelasDosen();

  return (
    <div className="app-stack">
      <PageHeader
        title="Materi Kelas"
        description="Isi link materi dan link meet, serta bagikan berkas kepada peserta kelas."
      />

      {isLoading && <EmptyState text="Memuat daftar kelas..." />}
      {error && <Alert>{error}</Alert>}

      {!isLoading && !error && kelas.length === 0 && (
        <EmptyState text="Belum ada kelas yang Anda ampu pada periode aktif." />
      )}

      {kelas.length > 0 && (
        <>
          <section className="app-card">
            <KelasSelect
              kelas={kelas}
              value={idKelas}
              onChange={setIdKelas}
              id="materi-kelas"
            />
          </section>
          <MateriKelas key={idKelas} idKelas={idKelas} />
        </>
      )}
    </div>
  );
}

export default MateriPage;
