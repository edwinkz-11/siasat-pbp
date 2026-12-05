import { useCallback, useMemo, useState } from "react";
import { useSearchParams } from "react-router";
import { listPeriodeRequest } from "../../api/periode";
import { getRekapRequest, unduhRekapPdfRequest } from "../../api/rekap";
import Alert from "../../components/ui/Alert";
import DataTable from "../../components/ui/DataTable";
import EmptyState from "../../components/ui/EmptyState";
import FormField from "../../components/ui/FormField";
import PageHeader from "../../components/ui/PageHeader";
import StatusBadge from "../../components/ui/StatusBadge";
import Tabs from "../../components/ui/Tabs";
import useFetch from "../../hooks/useFetch";
import { formatRupiah, formatTanggal } from "./tagihan/format";

const TABS = [
  { key: "pembayaran", label: "Pembayaran" },
  { key: "jadwal", label: "Jadwal" },
];

const COLUMNS = {
  pembayaran: [
    {
      key: "tagihan",
      label: "Tagihan",
      render: (row) => (
        <>
          <strong className="app-nowrap">{row.no_tagihan}</strong>
          <span className="app-table-sub">
            {row.jenis === "REGISTRASI" ? "Registrasi" : "Pelunasan"}, {row.periode}
          </span>
        </>
      ),
    },
    {
      key: "mahasiswa",
      label: "Mahasiswa",
      render: (row) => (
        <>
          <strong>{row.nama}</strong>
          <span className="app-table-sub">{row.nim}</span>
        </>
      ),
    },
    {
      key: "total",
      label: "Total",
      align: "right",
      render: (row) => (
        <span className="app-nowrap">{formatRupiah(row.total_tagihan)}</span>
      ),
    },
    {
      key: "status",
      label: "Status",
      render: (row) => <StatusBadge status={row.status} />,
    },
    {
      key: "dibayar",
      label: "Dibayar",
      render: (row) => (
        <>
          {formatTanggal(row.waktu_bayar)}
          {row.channel && (
            <span className="app-table-sub">
              {row.channel.replaceAll("_", " ")}
            </span>
          )}
        </>
      ),
    },
  ],
  jadwal: [
    {
      key: "waktu",
      label: "Waktu",
      render: (row) => (
        <>
          <strong>{row.hari_nama}</strong>
          <span className="app-table-sub app-nowrap">
            {row.jam_mulai} - {row.jam_selesai}
          </span>
        </>
      ),
    },
    {
      key: "mk",
      label: "Mata kuliah",
      render: (row) => (
        <>
          <strong>{row.nama_mk}</strong>
          <span className="app-table-sub">
            {row.kode_mk}, kelas {row.kode_kelas}, {row.sks} SKS
          </span>
        </>
      ),
    },
    { key: "kode_ruang", label: "Ruang" },
    { key: "dosen", label: "Dosen", render: (row) => row.dosen.join("; ") },
  ],
};

/**
 * Isi satu rekap sesuai filter. Dipasang ulang lewat `key` setiap filter berganti.
 */
function RekapHasil({ jenis, filters }) {
  const request = useCallback(
    () => getRekapRequest(jenis, filters),
    [jenis, filters],
  );
  const { data: response, error } = useFetch(request);
  const [downloadError, setDownloadError] = useState("");
  const [isDownloading, setIsDownloading] = useState(false);

  async function handleDownload() {
    setDownloadError("");
    setIsDownloading(true);

    try {
      await unduhRekapPdfRequest(jenis, filters);
    } catch (failure) {
      setDownloadError(failure.message);
    } finally {
      setIsDownloading(false);
    }
  }

  if (error) {
    return <Alert>{error}</Alert>;
  }

  if (!response) {
    return <EmptyState text="Memuat rekap..." />;
  }

  const { data: rows, meta } = response;

  return (
    <>
      <div className="app-toolbar app-toolbar--between">
        <p className="app-table-sub">
          {meta.periode}, {rows.length} baris
        </p>
        <button
          type="button"
          className="app-button app-button--ghost"
          onClick={handleDownload}
          disabled={isDownloading || rows.length === 0}
        >
          {isDownloading ? "Menyiapkan PDF..." : "Unduh PDF"}
        </button>
      </div>

      {downloadError && <Alert>{downloadError}</Alert>}

      {jenis === "pembayaran" && (
        <div className="app-grid">
          {[
            ["Total tagihan", meta.total_tagihan],
            ["Sudah lunas", meta.total_lunas],
            ["Belum lunas", meta.total_belum_lunas],
          ].map(([label, value]) => (
            <section className="app-card" key={label}>
              <p className="app-stat-label">{label}</p>
              <p className="app-stat-value">{formatRupiah(value)}</p>
            </section>
          ))}
        </div>
      )}

      {rows.length === 0 ? (
        <EmptyState
          icon="payment-recap"
          title="Tidak ada data"
          text="Tidak ada data untuk filter ini."
        />
      ) : (
        <DataTable
          columns={COLUMNS[jenis]}
          rows={rows}
          getRowKey={(row) => row.id_tagihan ?? row.id_jadwal}
          minWidth={720}
        />
      )}
    </>
  );
}

/**
 * Rekap pembayaran dan jadwal (endpoint /api/admin/rekap). Tab disimpan di alamat (?tab=jadwal).
 */
function RekapPage() {
  const [searchParams, setSearchParams] = useSearchParams();
  const jenis = searchParams.get("tab") === "jadwal" ? "jadwal" : "pembayaran";
  const { data: periode, error } = useFetch(listPeriodeRequest);
  const [filters, setFilters] = useState({ id_periode: "", status: "" });

  function handleFilter(event) {
    const { name, value } = event.target;
    setFilters((current) => ({ ...current, [name]: value }));
  }

  // Objek filter harus tetap sama antar render, supaya rekap tidak dimuat ulang tanpa perubahan.
  const activeFilters = useMemo(
    () =>
      jenis === "pembayaran" ? filters : { id_periode: filters.id_periode },
    [jenis, filters],
  );

  return (
    <div className="app-stack">
      <PageHeader
        title="Rekap"
        description="Rekap pembayaran tagihan (tagihan batal tidak dihitung) dan jadwal kuliah per periode."
      />

      <Tabs
        tabs={TABS}
        activeKey={jenis}
        onChange={(key) => setSearchParams({ tab: key }, { replace: true })}
        label="Jenis rekap"
      />

      {error && <Alert>{error}</Alert>}

      <div className="app-card app-filter-form">
        <FormField
          idPrefix="rekap"
          name="id_periode"
          label="Periode"
          type="select"
          value={filters.id_periode}
          onChange={handleFilter}
          options={[
            {
              value: "",
              label: jenis === "jadwal" ? "Periode aktif" : "Semua periode",
            },
            ...(periode?.data ?? []).map((item) => ({
              value: String(item.id_periode),
              label: `${item.tahun_ajaran} ${item.tipe_semester}`,
            })),
          ]}
        />
        {jenis === "pembayaran" && (
          <FormField
            idPrefix="rekap"
            name="status"
            label="Status"
            type="select"
            value={filters.status}
            onChange={handleFilter}
            options={[
              { value: "", label: "Semua status" },
              { value: "LUNAS", label: "Lunas" },
              { value: "BELUM_LUNAS", label: "Belum lunas" },
            ]}
          />
        )}
      </div>

      <RekapHasil
        key={`${jenis}|${JSON.stringify(activeFilters)}`}
        jenis={jenis}
        filters={activeFilters}
      />
    </div>
  );
}

export default RekapPage;
