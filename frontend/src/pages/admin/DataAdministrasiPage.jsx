import { useEffect, useState } from "react";
import { listAdministrasiRequest, showAdministrasiRequest } from "../../api/administrasi";
import { listProdiRequest } from "../../api/prodi";
import Alert from "../../components/ui/Alert";
import DataTable from "../../components/ui/DataTable";
import EmptyState from "../../components/ui/EmptyState";
import FormField from "../../components/ui/FormField";
import PageHeader from "../../components/ui/PageHeader";
import StatusBadge from "../../components/ui/StatusBadge";
import AdministrasiDetail from "./administrasi/AdministrasiDetail";
import { formatRupiah } from "./tagihan/format";

const STATUS_OPTIONS = [
  { value: "", label: "Semua status" },
  { value: "AKTIF", label: "Aktif" },
  { value: "CUTI", label: "Cuti" },
  { value: "NONAKTIF", label: "Nonaktif" },
  { value: "LULUS", label: "Lulus" },
  { value: "DO", label: "Drop out" },
];

const EMPTY_FILTERS = { id_prodi: "", status_akademik: "", q: "" };

/**
 * Halaman Data Administrasi (endpoint /api/admin/administrasi), hanya untuk dibaca.
 * Setiap baris merangkum satu mahasiswa: status akademik, registrasi dan SKS periode aktif,
 * tagihan yang belum dibayar, dan poin keaktifan. Tombol Detail membuka catatan lengkapnya.
 */
function DataAdministrasiPage() {
  const [prodiOptions, setProdiOptions] = useState([]);
  const [filters, setFilters] = useState(EMPTY_FILTERS);
  const [draftSearch, setDraftSearch] = useState("");
  const [result, setResult] = useState(null);
  const [loadError, setLoadError] = useState("");
  const [detail, setDetail] = useState(null);
  const [detailError, setDetailError] = useState("");

  useEffect(() => {
    let ignore = false;

    listProdiRequest()
      .then((response) => {
        if (!ignore) {
          setProdiOptions(
            response.data.map((item) => ({
              value: String(item.id_prodi),
              label: item.nama_prodi,
            })),
          );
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
  }, []);

  useEffect(() => {
    let ignore = false;

    listAdministrasiRequest(filters)
      .then((response) => {
        if (!ignore) {
          setResult(response);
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
  }, [filters]);

  function changeFilter(event) {
    setResult(null);
    setFilters((current) => ({
      ...current,
      [event.target.name]: event.target.value,
    }));
  }

  async function bukaDetail(nim) {
    setDetailError("");

    try {
      const response = await showAdministrasiRequest(nim);

      setDetail(response.data);
    } catch (error) {
      setDetailError(error.message);
    }
  }

  const columns = [
    {
      key: "mahasiswa",
      label: "Mahasiswa",
      render: (row) => (
        <>
          <strong>{row.nama}</strong>
          <span className="app-table-sub">
            {row.nim}, angkatan {row.angkatan}
          </span>
        </>
      ),
    },
    { key: "nama_prodi", label: "Program studi" },
    {
      key: "status_akademik",
      label: "Status",
      render: (row) => <StatusBadge status={row.status_akademik} />,
    },
    {
      key: "status_registrasi",
      label: "Registrasi",
      render: (row) =>
        row.status_registrasi ? (
          <StatusBadge status={row.status_registrasi} />
        ) : (
          "-"
        ),
    },
    { key: "sks_disetujui", label: "SKS", align: "right" },
    {
      key: "tagihan",
      label: "Belum dibayar",
      align: "right",
      render: (row) =>
        row.tagihan_belum_lunas > 0 ? (
          <>
            {formatRupiah(row.total_belum_dibayar)}
            <span className="app-table-sub">
              {row.tagihan_belum_lunas} tagihan
            </span>
          </>
        ) : (
          "-"
        ),
    },
    { key: "total_poin", label: "Poin", align: "right" },
    {
      key: "aksi",
      label: "Aksi",
      render: (row) => (
        <button
          type="button"
          className="app-button app-button--small"
          onClick={() => bukaDetail(row.nim)}
        >
          Detail
        </button>
      ),
    },
  ];

  return (
    <div className="app-stack">
      <PageHeader
        title="Data Administrasi"
        description={
          result?.meta.periode_aktif
            ? `Ringkasan administrasi mahasiswa. Registrasi dan SKS mengacu pada periode aktif ${result.meta.periode_aktif}.`
            : "Ringkasan administrasi mahasiswa. Registrasi dan SKS terisi setelah ada periode aktif."
        }
      />

      <form
        className="app-card app-filter-form"
        role="search"
        onSubmit={(event) => {
          event.preventDefault();
          setResult(null);
          setFilters((current) => ({ ...current, q: draftSearch.trim() }));
        }}
      >
        <FormField
          idPrefix="administrasi-filter"
          name="id_prodi"
          label="Program studi"
          type="select"
          value={filters.id_prodi}
          onChange={changeFilter}
          options={[{ value: "", label: "Semua program studi" }, ...prodiOptions]}
        />
        <FormField
          idPrefix="administrasi-filter"
          name="status_akademik"
          label="Status akademik"
          type="select"
          value={filters.status_akademik}
          onChange={changeFilter}
          options={STATUS_OPTIONS}
        />
        <FormField
          idPrefix="administrasi-filter"
          name="q"
          label="Cari nama atau NIM"
          type="search"
          value={draftSearch}
          onChange={(event) => setDraftSearch(event.target.value)}
        />
        <div className="app-form-actions">
          <button type="submit" className="app-button app-button--ghost">
            Cari
          </button>
        </div>
      </form>

      {loadError && <Alert>{loadError}</Alert>}
      {detailError && <Alert>{detailError}</Alert>}

      {detail && (
        <AdministrasiDetail
          key={detail.nim}
          detail={detail}
          onClose={() => setDetail(null)}
        />
      )}

      {!result && !loadError && <EmptyState text="Memuat data administrasi..." />}

      {result?.data.length === 0 && (
        <EmptyState
          icon="file"
          title="Tidak ada mahasiswa"
          text="Tidak ada mahasiswa yang cocok dengan filter ini."
        />
      )}

      {result?.data.length > 0 && (
        <DataTable
          columns={columns}
          rows={result.data}
          getRowKey={(row) => row.nim}
          minWidth={980}
        />
      )}
    </div>
  );
}

export default DataAdministrasiPage;
