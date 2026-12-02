import { useState } from "react";
import {
  batalkanTagihanRequest,
  catatPembayaranRequest,
  terbitkanVaRequest,
} from "../../../api/tagihan";
import Alert from "../../../components/ui/Alert";
import ConfirmableActions from "../../../components/ui/ConfirmableActions";
import FormField from "../../../components/ui/FormField";
import StatusBadge from "../../../components/ui/StatusBadge";
import "./Tagihan.css";
import { CHANNEL_LABEL, CHANNEL_OPTIONS, JENIS_LABEL } from "./konstanta";
import { formatRupiah, formatTanggal } from "./format";

/**
 * Rincian satu tagihan beserta virtual account dan riwayat pembayarannya.
 * Aksi yang tersedia mengikuti status: tagihan belum lunas dapat diubah, diberi virtual account,
 * dicatat pembayarannya, atau dibatalkan. Tagihan lunas dan batal hanya dapat dilihat.
 *
 * `onUpdated(data, message)` dipanggil setelah aksi berhasil, `onEdit(data)` membuka formulir ubah.
 */
function TagihanDetail({ detail, onClose, onEdit, onUpdated, onError }) {
  const [masaBerlaku, setMasaBerlaku] = useState("7");
  const [vaError, setVaError] = useState("");
  const [bayar, setBayar] = useState({
    channel: "MOBILE_BANKING",
    ref_bank: "",
    nominal_bayar: String(detail.total_tagihan),
  });
  const [bayarErrors, setBayarErrors] = useState({});
  const [isBusy, setIsBusy] = useState(false);

  const belumLunas = detail.status === "BELUM_LUNAS";

  async function jalankan(action, onValidationError) {
    setIsBusy(true);

    try {
      const response = await action();

      onUpdated(response.data, response.message);
    } catch (error) {
      if (onValidationError && error.errors) {
        onValidationError(error.errors);
      } else {
        onError(error.message);
      }
    } finally {
      setIsBusy(false);
    }
  }

  function terbitkanVa(event) {
    event.preventDefault();
    setVaError("");

    const hari = Number(masaBerlaku);

    if (!Number.isInteger(hari) || hari < 1 || hari > 30) {
      setVaError("Masa berlaku harus bilangan bulat 1 sampai 30 hari.");

      return;
    }

    jalankan(
      () => terbitkanVaRequest(detail.id_tagihan, hari),
      (errors) => setVaError(errors.masa_berlaku_hari?.[0] ?? ""),
    );
  }

  function catatPembayaran(event) {
    event.preventDefault();
    setBayarErrors({});

    const errors = {};

    if (!bayar.ref_bank.trim()) {
      errors.ref_bank = ["Referensi bank wajib diisi."];
    }

    if (!(Number(bayar.nominal_bayar) > 0)) {
      errors.nominal_bayar = ["Nominal bayar harus lebih dari nol."];
    }

    if (Object.keys(errors).length > 0) {
      setBayarErrors(errors);

      return;
    }

    jalankan(
      () => catatPembayaranRequest(detail.id_tagihan, bayar),
      setBayarErrors,
    );
  }

  function changeBayar(event) {
    setBayar((current) => ({
      ...current,
      [event.target.name]: event.target.value,
    }));
    setBayarErrors((current) => ({ ...current, [event.target.name]: undefined }));
  }

  return (
    <section className="app-card tagihan-detail" aria-label="Detail tagihan">
      <div className="tagihan-detail-head">
        <div>
          <h2 className="app-card-title">{detail.no_tagihan}</h2>
          <StatusBadge status={detail.status} />
        </div>
        <div className="app-row-actions">
          {belumLunas && (
            <ConfirmableActions
              disabled={isBusy}
              actions={[
                {
                  key: "edit",
                  label: "Ubah rincian",
                  onClick: () => onEdit(detail),
                },
                {
                  key: "batal",
                  label: "Batalkan tagihan",
                  danger: true,
                  confirm: "Batalkan tagihan ini?",
                  onClick: () =>
                    jalankan(() => batalkanTagihanRequest(detail.id_tagihan)),
                },
              ]}
            />
          )}
          <button
            type="button"
            className="app-button app-button--small app-button--ghost"
            onClick={onClose}
          >
            Tutup
          </button>
        </div>
      </div>

      <dl className="tagihan-detail-meta">
        <div>
          <dt>Mahasiswa</dt>
          <dd>
            {detail.nama} ({detail.nim})
          </dd>
        </div>
        <div>
          <dt>Program studi</dt>
          <dd>{detail.nama_prodi}</dd>
        </div>
        <div>
          <dt>Periode</dt>
          <dd>{detail.periode}</dd>
        </div>
        <div>
          <dt>Jenis</dt>
          <dd>{JENIS_LABEL[detail.jenis] ?? detail.jenis}</dd>
        </div>
        <div>
          <dt>Jatuh tempo</dt>
          <dd>{formatTanggal(detail.jatuh_tempo)}</dd>
        </div>
        <div>
          <dt>Tanggal lunas</dt>
          <dd>{formatTanggal(detail.tgl_lunas)}</dd>
        </div>
      </dl>

      <div className="tagihan-detail-section">
        <h3>Rincian biaya</h3>
        <div className="tagihan-scroll">
          <table className="tagihan-lines">
          <thead>
            <tr>
              <th scope="col">Komponen</th>
              <th scope="col">Nominal</th>
            </tr>
          </thead>
          <tbody>
            {detail.detail.map((row) => (
              <tr key={row.nama_komponen}>
                <td>{row.nama_komponen}</td>
                <td>{formatRupiah(row.nominal)}</td>
              </tr>
            ))}
          </tbody>
          <tfoot>
            <tr>
              <td>Total tagihan</td>
              <td>{formatRupiah(detail.total_tagihan)}</td>
            </tr>
          </tfoot>
        </table>
        </div>
      </div>

      <div className="tagihan-detail-section">
        <h3>Virtual account</h3>

        {detail.va_aktif && (
          <div className="tagihan-va-box">
            <div>
              <span className="app-table-sub">Nomor virtual account aktif</span>
              <div className="tagihan-va-number">{detail.va_aktif.nomor_va}</div>
              <span className="app-table-sub">
                {formatRupiah(detail.va_aktif.nominal)}, berlaku sampai{" "}
                {formatTanggal(detail.va_aktif.expired_at)}
              </span>
            </div>
          </div>
        )}

        {belumLunas && !detail.va_aktif && (
          <form className="tagihan-inline-form" onSubmit={terbitkanVa} noValidate>
            <FormField
              idPrefix="va"
              name="masa_berlaku_hari"
              label="Masa berlaku (hari)"
              type="number"
              min={1}
              max={30}
              step={1}
              value={masaBerlaku}
              errors={vaError ? [vaError] : undefined}
              onChange={(event) => {
                setMasaBerlaku(event.target.value);
                setVaError("");
              }}
            />
            <div className="app-form-actions">
              <button type="submit" className="app-button" disabled={isBusy}>
                Terbitkan virtual account
              </button>
            </div>
          </form>
        )}

        {detail.virtual_account.length === 0 && !belumLunas && (
          <p className="app-table-sub">Belum pernah diterbitkan.</p>
        )}

        {detail.virtual_account.length > 0 && (
          <div className="tagihan-scroll">
            <table className="tagihan-lines">
            <thead>
              <tr>
                <th scope="col">Nomor VA</th>
                <th scope="col">Berlaku sampai</th>
                <th scope="col">Status</th>
              </tr>
            </thead>
            <tbody>
              {detail.virtual_account.map((va) => (
                <tr key={va.id_va}>
                  <td>{va.nomor_va}</td>
                  <td>{formatTanggal(va.expired_at)}</td>
                  <td>
                    <StatusBadge status={va.status} />
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
          </div>
        )}
      </div>

      {belumLunas && detail.va_aktif && (
        <div className="tagihan-detail-section">
          <h3>Catat pembayaran</h3>
          <p className="app-table-sub">
            Isi sesuai bukti dari bank. Nominal harus sama dengan nominal
            virtual account, dan tagihan menjadi lunas setelah dicatat.
          </p>
          <form
            className="tagihan-inline-form"
            onSubmit={catatPembayaran}
            noValidate
          >
            <FormField
              idPrefix="bayar"
              name="channel"
              label="Channel"
              type="select"
              options={CHANNEL_OPTIONS}
              value={bayar.channel}
              errors={bayarErrors.channel}
              onChange={changeBayar}
            />
            <FormField
              idPrefix="bayar"
              name="ref_bank"
              label="Referensi bank"
              maxLength={50}
              value={bayar.ref_bank}
              errors={bayarErrors.ref_bank}
              onChange={changeBayar}
            />
            <FormField
              idPrefix="bayar"
              name="nominal_bayar"
              label="Nominal bayar (Rp)"
              type="number"
              min={1}
              step="any"
              value={bayar.nominal_bayar}
              errors={bayarErrors.nominal_bayar}
              onChange={changeBayar}
            />
            <div className="app-form-actions">
              <button type="submit" className="app-button" disabled={isBusy}>
                {isBusy ? "Menyimpan..." : "Catat pembayaran"}
              </button>
            </div>
          </form>
        </div>
      )}

      {detail.pembayaran.length > 0 && (
        <div className="tagihan-detail-section">
          <h3>Riwayat pembayaran</h3>
          <div className="tagihan-scroll">
            <table className="tagihan-lines">
            <thead>
              <tr>
                <th scope="col">Waktu</th>
                <th scope="col">Channel</th>
                <th scope="col">Referensi</th>
                <th scope="col">Nominal</th>
              </tr>
            </thead>
            <tbody>
              {detail.pembayaran.map((row) => (
                <tr key={row.id_pembayaran}>
                  <td>{formatTanggal(row.waktu_bayar)}</td>
                  <td>{CHANNEL_LABEL[row.channel] ?? row.channel}</td>
                  <td>{row.ref_bank}</td>
                  <td>{formatRupiah(row.nominal_bayar)}</td>
                </tr>
              ))}
            </tbody>
          </table>
          </div>
        </div>
      )}

      {detail.status === "BATAL" && (
        <Alert type="warning">
          Tagihan ini dibatalkan. Terbitkan tagihan baru jika mahasiswa masih
          harus membayar.
        </Alert>
      )}
    </section>
  );
}

export default TagihanDetail;
