import { useEffect, useState } from "react";
import {
  confirmRegistrasiUlangRequest,
  fetchRegistrasiUlangRequest,
} from "../../api/registrasi-ulang";
import MahasiswaPageShell from "../../components/mahasiswa/MahasiswaPageShell";
import Alert from "../../components/ui/Alert";
import ConfirmableActions from "../../components/ui/ConfirmableActions";
import EmptyState from "../../components/ui/EmptyState";
import "./RegistrasiUlangPage.css";

const STATUS_META = {
  BELUM: { label: "Belum", tone: "warning" },
  SELESAI: { label: "Selesai", tone: "success" },
};

function formatDateTime(value) {
  if (!value) {
    return "";
  }

  const parsed = new Date(value.includes("T") ? value : value.replace(" ", "T"));

  if (Number.isNaN(parsed.getTime())) {
    return value;
  }

  const tanggal = new Intl.DateTimeFormat("id-ID", {
    day: "numeric",
    month: "short",
    year: "numeric",
  }).format(parsed);
  const jam = String(parsed.getHours()).padStart(2, "0");
  const menit = String(parsed.getMinutes()).padStart(2, "0");

  return `${tanggal}, ${jam}:${menit}`;
}

function RegistrasiUlangPage() {
  const [data, setData] = useState(null);
  const [isLoading, setIsLoading] = useState(true);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [loadError, setLoadError] = useState(null);
  const [alert, setAlert] = useState(null);

  useEffect(() => {
    let ignore = false;

    fetchRegistrasiUlangRequest()
      .then((response) => {
        if (!ignore) {
          setData(response.data);
          setLoadError(null);
        }
      })
      .catch((error) => {
        if (!ignore) {
          setLoadError(error.message || "Gagal memuat data registrasi ulang.");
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

  async function handleConfirm() {
    setAlert(null);
    setIsSubmitting(true);

    try {
      const response = await confirmRegistrasiUlangRequest();
      setData(response.data);
      setAlert({ type: "success", message: response.message });
    } catch (error) {
      setAlert({
        type: "danger",
        message: error.message || "Gagal mengonfirmasi registrasi ulang.",
      });
    } finally {
      setIsSubmitting(false);
    }
  }

  const registrasi = data?.registrasi ?? null;
  const statusMeta = STATUS_META[registrasi?.status] ?? {
    label: registrasi?.status ?? "-",
    tone: "warning",
  };

  return (
    <MahasiswaPageShell summary={data?.mahasiswa}>
      <header className="app-page-header">
        <h1 className="app-page-title">Registrasi Ulang</h1>
      </header>

      {loadError && <Alert type="danger">{loadError}</Alert>}
      {alert && (
        <div className="ru-alert">
          <Alert type={alert.type}>{alert.message}</Alert>
        </div>
      )}

      {!loadError && (
        <section className="app-card ru-card" aria-busy={isLoading}>
          {isLoading ? (
            <p className="app-page-description">
              Memuat data registrasi ulang...
            </p>
          ) : !registrasi ? (
            <EmptyState
              icon="registration"
              title="Belum ada periode akademik aktif"
              description="Registrasi ulang tersedia saat periode akademik aktif sudah ditetapkan."
            />
          ) : (
            <>
              <dl className="app-description-list ru-list">
                <dt>Periode</dt>
                <dd>{registrasi.periode_label}</dd>

                <dt>Jadwal</dt>
                <dd>
                  {formatDateTime(registrasi.reg_ulang_buka)} sampai{" "}
                  {formatDateTime(registrasi.reg_ulang_tutup)}
                </dd>

                <dt>Semester ke</dt>
                <dd>{registrasi.semester_ke}</dd>

                <dt>Beban SKS maksimum</dt>
                <dd>{registrasi.beban_sks_maks} sks</dd>

                <dt>Status</dt>
                <dd className="ru-status-cell">
                  <span className={`ru-status ru-status--${statusMeta.tone}`}>
                    <span className="ru-status-dot" aria-hidden="true" />
                    {statusMeta.label}
                  </span>
                  {registrasi.tgl_registrasi && (
                    <span className="ru-timestamp">
                      {formatDateTime(registrasi.tgl_registrasi)}
                    </span>
                  )}
                </dd>
              </dl>

              {registrasi.status === "SELESAI" ? (
                <div className="app-alert app-alert--warning ru-alert">
                  Registrasi ulang periode ini sudah selesai.
                </div>
              ) : !registrasi.bisa_konfirmasi ? (
                <div className="app-alert app-alert--warning ru-alert">
                  {registrasi.pesan_blokir}
                </div>
              ) : (
                <div className="ru-actions">
                  <ConfirmableActions
                    disabled={isSubmitting}
                    actions={[
                      {
                        key: "confirm",
                        label: isSubmitting
                          ? "Memproses..."
                          : "Konfirmasi Registrasi Ulang",
                        primary: true,
                        confirm:
                          "Yakin ingin mengonfirmasi registrasi ulang untuk periode ini?",
                        onClick: handleConfirm,
                      },
                    ]}
                  />
                </div>
              )}
            </>
          )}
        </section>
      )}
    </MahasiswaPageShell>
  );
}

export default RegistrasiUlangPage;

