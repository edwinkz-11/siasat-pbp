import { useEffect, useState } from "react";
import {
  fetchMahasiswaTagihanRequest,
  simulasiBayarMahasiswaRequest,
  terbitkanVaMahasiswaRequest,
} from "../../api/tagihan";
import MahasiswaPageShell from "../../components/mahasiswa/MahasiswaPageShell";
import Alert from "../../components/ui/Alert";
import EmptyState from "../../components/ui/EmptyState";
import "./TagihanPage.css";

const BANKS = ["BRI", "BCA", "BNI", "Mandiri", "Bank Jateng"];

const STATUS_META = {
  BELUM_LUNAS: { label: "Belum lunas", tone: "warning" },
  LUNAS: { label: "Lunas", tone: "success" },
};

function formatRupiah(value) {
  return `Rp ${Math.round(Number(value ?? 0)).toLocaleString("id-ID")}`;
}

function formatHarusDibayar(value) {
  const num = Math.round(Number(value ?? 0));
  return num === 0 ? "0" : formatRupiah(num);
}

function formatTanggalPendek(value) {
  if (!value) {
    return null;
  }

  const parsed = new Date(
    value.includes("T") || value.includes(" ") ? value : `${value}T00:00:00`,
  );

  if (Number.isNaN(parsed.getTime())) {
    return value;
  }

  return new Intl.DateTimeFormat("id-ID", {
    day: "numeric",
    month: "short",
    year: "numeric",
  }).format(parsed);
}

function formatDateTimeBerlaku(value) {
  if (!value) {
    return "";
  }

  const parsed = new Date(value.replace(" ", "T"));

  if (Number.isNaN(parsed.getTime())) {
    return value;
  }

  const tanggal = formatTanggalPendek(value);
  const jam = String(parsed.getHours()).padStart(2, "0");
  const menit = String(parsed.getMinutes()).padStart(2, "0");

  return `${tanggal}, ${jam}:${menit}`;
}

function TagihanPage() {
  const [data, setData] = useState(null);
  const [isLoading, setIsLoading] = useState(true);
  const [loadError, setLoadError] = useState(null);
  const [alert, setAlert] = useState(null);
  const [busyKey, setBusyKey] = useState(null);

  useEffect(() => {
    let ignore = false;

    fetchMahasiswaTagihanRequest()
      .then((response) => {
        if (!ignore) {
          setData(response.data);
          setLoadError(null);
        }
      })
      .catch((error) => {
        if (!ignore) {
          setLoadError(error.message || "Gagal memuat tagihan.");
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

  function replaceTagihan(updatedItem) {
    setData((prev) => {
      if (!prev) {
        return prev;
      }

      return {
        ...prev,
        items: prev.items.map((item) =>
          item.id_tagihan === updatedItem.id_tagihan ? updatedItem : item,
        ),
      };
    });
  }

  async function handleSelectBank(idTagihan, bank) {
    setAlert(null);
    setBusyKey(`va-${idTagihan}`);

    try {
      const response = await terbitkanVaMahasiswaRequest(idTagihan, bank);
      replaceTagihan(response.data);
      setAlert({ type: "success", message: response.message });
    } catch (error) {
      setAlert({
        type: "danger",
        message: error.message || "Gagal menerbitkan Virtual Account.",
      });
    } finally {
      setBusyKey(null);
    }
  }

  async function handleSimulasiBayar(idTagihan) {
    setAlert(null);
    setBusyKey(`pay-${idTagihan}`);

    try {
      const response = await simulasiBayarMahasiswaRequest(idTagihan);
      replaceTagihan(response.data);
      setAlert({ type: "success", message: response.message });
    } catch (error) {
      setAlert({
        type: "danger",
        message: error.message || "Simulasi pembayaran gagal.",
      });
    } finally {
      setBusyKey(null);
    }
  }

  if (isLoading && !data) {
    return (
      <MahasiswaPageShell>
        <EmptyState text="Memuat tagihan uang kuliah..." />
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

  return (
    <MahasiswaPageShell summary={data?.mahasiswa}>
      <h1 className="app-page-title">Tagihan Uang Kuliah</h1>

      {alert && <Alert type={alert.type}>{alert.message}</Alert>}

      {items.length === 0 ? (
        <section className="app-card">
          <EmptyState text="Belum ada tagihan pada periode aktif." />
        </section>
      ) : (
        items.map((item) => {
          const statusMeta = STATUS_META[item.status] ?? {
            label: item.status,
            tone: "warning",
          };
          const isBelumLunas = item.status === "BELUM_LUNAS";
          const isBusy =
            busyKey === `va-${item.id_tagihan}` ||
            busyKey === `pay-${item.id_tagihan}`;
          const jatuhTempoLabel = formatTanggalPendek(item.jatuh_tempo);

          return (
            <section
              key={item.id_tagihan}
              className="app-card tg-card"
              aria-label={`Tagihan ${item.periode_label}`}
            >
              <div className="tg-card-head">
                <h2 className="tg-card-title">{item.periode_label}</h2>
                <span className={`tg-status tg-status--${statusMeta.tone}`}>
                  <span className="tg-status-dot" aria-hidden="true" />
                  {statusMeta.label}
                </span>
              </div>

              <p className="tg-card-subtitle">
                {item.no_tagihan}
                {jatuhTempoLabel ? ` · Jatuh tempo ${jatuhTempoLabel}` : ""}
              </p>

              <div className="tg-table-wrap">
                <table className="tg-table">
                  <thead>
                    <tr>
                      <th scope="col">Komponen</th>
                      <th scope="col" className="tg-col-num">
                        Total tagihan
                      </th>
                      <th scope="col" className="tg-col-num">
                        Terbayar
                      </th>
                      <th scope="col" className="tg-col-num">
                        Harus dibayar
                      </th>
                    </tr>
                  </thead>
                  <tbody>
                    {item.detail.map((row) => (
                      <tr key={row.id_detail}>
                        <td>{row.nama_komponen}</td>
                        <td className="tg-col-num">
                          {formatRupiah(row.nominal)}
                        </td>
                        <td className="tg-col-num">
                          {formatRupiah(row.terbayar)}
                        </td>
                        <td className="tg-col-num">
                          {formatHarusDibayar(row.harus_dibayar)}
                        </td>
                      </tr>
                    ))}
                  </tbody>
                  <tfoot>
                    <tr>
                      <td>Jumlah</td>
                      <td className="tg-col-num">
                        {formatRupiah(item.total_tagihan)}
                      </td>
                      <td className="tg-col-num">
                        {formatRupiah(item.total_terbayar)}
                      </td>
                      <td className="tg-col-num">
                        {formatHarusDibayar(item.total_harus_dibayar)}
                      </td>
                    </tr>
                  </tfoot>
                </table>
              </div>

              {isBelumLunas && item.va_aktif && (
                <>
                  <div className="tg-va-box">
                    <p className="tg-va-label">
                      Nomor Virtual Account
                      {item.va_aktif.bank ? ` ${item.va_aktif.bank}` : ""}
                    </p>
                    <p className="tg-va-number">{item.va_aktif.nomor_va}</p>
                    <p className="tg-va-meta">
                      {formatRupiah(item.va_aktif.nominal)} · berlaku sampai{" "}
                      {formatDateTimeBerlaku(item.va_aktif.expired_at)}
                    </p>
                  </div>

                  <div className="tg-actions-row">
                    <button
                      type="button"
                      className="tg-btn-outline"
                      onClick={() => handleSimulasiBayar(item.id_tagihan)}
                      disabled={isBusy}
                    >
                      {busyKey === `pay-${item.id_tagihan}`
                        ? "Memproses..."
                        : "Simulasi bayar (demo)"}
                    </button>
                  </div>
                </>
              )}

              {isBelumLunas && (
                <div className="tg-bank-section">
                  <p className="tg-bank-title">Bayar lewat bank</p>
                  <div className="tg-bank-list">
                    {BANKS.map((bank) => {
                      const isSelected = item.va_aktif?.bank === bank;

                      return (
                        <button
                          key={bank}
                          type="button"
                          className={`tg-bank-btn${isSelected ? " is-selected" : ""}`}
                          onClick={() =>
                            handleSelectBank(item.id_tagihan, bank)
                          }
                          disabled={isBusy}
                        >
                          {bank}
                        </button>
                      );
                    })}
                  </div>
                </div>
              )}
            </section>
          );
        })
      )}
    </MahasiswaPageShell>
  );
}

export default TagihanPage;

