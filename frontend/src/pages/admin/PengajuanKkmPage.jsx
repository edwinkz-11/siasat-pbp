import { useCallback, useState } from "react";
import { useSearchParams } from "react-router";
import {
  listPengajuanKkmRequest,
  setujuiPengajuanKkmRequest,
  tolakPengajuanKkmRequest,
  unduhBuktiPengajuanKkmRequest,
} from "../../api/pengajuan-kkm";
import Alert from "../../components/ui/Alert";
import EmptyState from "../../components/ui/EmptyState";
import FormCard from "../../components/ui/FormCard";
import FormField from "../../components/ui/FormField";
import PageHeader from "../../components/ui/PageHeader";
import StatusBadge from "../../components/ui/StatusBadge";
import Tabs from "../../components/ui/Tabs";
import useFetch from "../../hooks/useFetch";
import { formatTanggal } from "./tagihan/format";

const TABS = [
  { key: "DIAJUKAN", label: "Menunggu" },
  { key: "DISETUJUI", label: "Disetujui" },
  { key: "DITOLAK", label: "Ditolak" },
];

function today() {
  const now = new Date();
  const month = String(now.getMonth() + 1).padStart(2, "0");
  const day = String(now.getDate()).padStart(2, "0");

  return `${now.getFullYear()}-${month}-${day}`;
}

/**
 * Formulir keputusan untuk satu pengajuan. `mode` bernilai "setujui" atau "tolak".
 */
function KeputusanForm({ pengajuan, mode, onDone, onCancel }) {
  const [values, setValues] = useState({
    tanggal_kegiatan: "",
    poin: "",
    alasan: "",
  });
  const [errors, setErrors] = useState({});
  const [message, setMessage] = useState("");
  const [isSubmitting, setIsSubmitting] = useState(false);

  function handleChange(event) {
    const { name, value } = event.target;
    setValues((current) => ({ ...current, [name]: value }));
  }

  async function handleSubmit(event) {
    event.preventDefault();
    setIsSubmitting(true);
    setErrors({});
    setMessage("");

    try {
      const response =
        mode === "setujui"
          ? await setujuiPengajuanKkmRequest(pengajuan.id_pengajuan, {
              tanggal_kegiatan: values.tanggal_kegiatan,
              poin: values.poin === "" ? "" : Number(values.poin),
            })
          : await tolakPengajuanKkmRequest(pengajuan.id_pengajuan, {
              alasan: values.alasan.trim(),
            });
      onDone(response.message);
    } catch (error) {
      setErrors(error.errors ?? {});
      setMessage(error.errors ? "" : error.message);
      setIsSubmitting(false);
    }
  }

  return (
    <FormCard
      title={`${mode === "setujui" ? "Setujui" : "Tolak"} pengajuan ${pengajuan.nama}`}
      submitLabel={mode === "setujui" ? "Setujui" : "Tolak pengajuan"}
      isSubmitting={isSubmitting}
      onSubmit={handleSubmit}
      onCancel={onCancel}
    >
      {message && <Alert>{message}</Alert>}
      {mode === "setujui" ? (
        <>
          <FormField
            idPrefix="kkm"
            name="tanggal_kegiatan"
            label="Tanggal kegiatan"
            type="date"
            max={today()}
            value={values.tanggal_kegiatan}
            errors={errors.tanggal_kegiatan}
            onChange={handleChange}
            hint={`Keterangan mahasiswa: ${pengajuan.waktu_kegiatan}`}
          />
          <FormField
            idPrefix="kkm"
            name="poin"
            label="Poin"
            type="number"
            min={1}
            max={100}
            step={1}
            value={values.poin}
            errors={errors.poin}
            onChange={handleChange}
            hint="Bilangan bulat 1 sampai 100."
          />
        </>
      ) : (
        <FormField
          idPrefix="kkm"
          name="alasan"
          label="Alasan penolakan"
          maxLength={255}
          value={values.alasan}
          errors={errors.alasan}
          onChange={handleChange}
        />
      )}
    </FormCard>
  );
}

/**
 * Satu pengajuan dalam bentuk kartu, karena isinya terlalu panjang untuk baris tabel.
 */
function PengajuanCard({ pengajuan, onDecide }) {
  const [downloadError, setDownloadError] = useState("");

  async function handleDownload() {
    setDownloadError("");

    try {
      await unduhBuktiPengajuanKkmRequest(
        pengajuan.id_pengajuan,
        pengajuan.nama_file_bukti,
      );
    } catch (failure) {
      setDownloadError(failure.message);
    }
  }

  return (
    <article className="app-card">
      <div className="app-card-head">
        <h2 className="app-card-title app-wrap">{pengajuan.nama_kegiatan}</h2>
        <StatusBadge status={pengajuan.status} />
      </div>
      <dl className="app-description-list app-description-list--stack">
        <dt>Mahasiswa</dt>
        <dd>
          {pengajuan.nama} ({pengajuan.nim})
        </dd>
        <dt>Jenis</dt>
        <dd>{pengajuan.jenis_kegiatan}</dd>
        <dt>Kegiatan</dt>
        <dd>{pengajuan.kegiatan}</dd>
        <dt>Posisi</dt>
        <dd>{pengajuan.posisi}</dd>
        <dt>Waktu dan tingkat</dt>
        <dd>
          {pengajuan.waktu_kegiatan}, {pengajuan.tingkat}
        </dd>
        <dt>Bukti</dt>
        <dd>
          <button type="button" className="app-link-button" onClick={handleDownload}>
            Unduh {pengajuan.nama_file_bukti}
          </button>
          {downloadError && <p className="app-field-error">{downloadError}</p>}
        </dd>
        {pengajuan.status === "DISETUJUI" && (
          <>
            <dt>Poin</dt>
            <dd>
              {pengajuan.poin}, tanggal {formatTanggal(pengajuan.tanggal_kegiatan)}
            </dd>
          </>
        )}
        {pengajuan.status === "DITOLAK" && (
          <>
            <dt>Alasan</dt>
            <dd>{pengajuan.alasan_penolakan ?? "-"}</dd>
          </>
        )}
      </dl>
      {pengajuan.status === "DIAJUKAN" && (
        <div className="app-form-actions app-card-foot">
          <button
            type="button"
            className="app-button app-button--small"
            onClick={() => onDecide(pengajuan, "setujui")}
          >
            Setujui
          </button>
          <button
            type="button"
            className="app-button app-button--small app-button--ghost"
            onClick={() => onDecide(pengajuan, "tolak")}
          >
            Tolak
          </button>
        </div>
      )}
    </article>
  );
}

function PengajuanList({ status, q, onChanged }) {
  const request = useCallback(
    () => listPengajuanKkmRequest({ status, q }),
    [status, q],
  );
  const { data: response, error } = useFetch(request);
  const [decision, setDecision] = useState(null);

  if (error) {
    return <Alert>{error}</Alert>;
  }

  if (!response) {
    return <EmptyState text="Memuat pengajuan..." />;
  }

  if (response.data.length === 0) {
    return (
      <EmptyState
        icon="approval"
        title="Tidak ada pengajuan"
        text="Tidak ada pengajuan dengan filter ini."
      />
    );
  }

  return response.data.map((pengajuan) =>
    decision?.id === pengajuan.id_pengajuan ? (
      <KeputusanForm
        key={pengajuan.id_pengajuan}
        pengajuan={pengajuan}
        mode={decision.mode}
        onDone={onChanged}
        onCancel={() => setDecision(null)}
      />
    ) : (
      <PengajuanCard
        key={pengajuan.id_pengajuan}
        pengajuan={pengajuan}
        onDecide={(item, mode) => setDecision({ id: item.id_pengajuan, mode })}
      />
    ),
  );
}

/**
 * Verifikasi pengajuan poin KKM (endpoint /api/admin/pengajuan-kkm).
 * Tab status disimpan di alamat (?tab=) supaya tetap sama setelah halaman dimuat ulang.
 */
function PengajuanKkmPage() {
  const [searchParams, setSearchParams] = useSearchParams();
  const requestedTab = searchParams.get("tab");
  const status = TABS.some((tab) => tab.key === requestedTab)
    ? requestedTab
    : TABS[0].key;
  const [draftSearch, setDraftSearch] = useState("");
  const [q, setQ] = useState("");
  const [success, setSuccess] = useState("");
  const [version, setVersion] = useState(0);

  return (
    <div className="app-stack">
      <PageHeader
        title="Pengajuan KKM"
        description="Periksa bukti kegiatan, lalu setujui dengan poin atau tolak dengan alasan."
      />

      <Tabs
        tabs={TABS}
        activeKey={status}
        onChange={(key) => {
          setSuccess("");
          setSearchParams({ tab: key }, { replace: true });
        }}
        label="Status pengajuan"
      />

      <form
        className="app-card app-filter-form"
        role="search"
        onSubmit={(event) => {
          event.preventDefault();
          setQ(draftSearch.trim());
          setVersion((current) => current + 1);
        }}
      >
        <FormField
          idPrefix="kkm-filter"
          name="q"
          label="Cari nama atau NIM"
          type="search"
          maxLength={100}
          value={draftSearch}
          onChange={(event) => setDraftSearch(event.target.value)}
        />
        <div className="app-form-actions">
          <button type="submit" className="app-button app-button--ghost">
            Cari
          </button>
        </div>
      </form>

      {success && <Alert type="success">{success}</Alert>}

      <PengajuanList
        key={`${status}|${q}|${version}`}
        status={status}
        q={q}
        onChanged={(message) => {
          setSuccess(message);
          setVersion((current) => current + 1);
        }}
      />
    </div>
  );
}

export default PengajuanKkmPage;
