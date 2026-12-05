import { listRiwayatRequest } from "../../api/riwayat";
import Alert from "../../components/ui/Alert";
import DataTable from "../../components/ui/DataTable";
import EmptyState from "../../components/ui/EmptyState";
import PageHeader from "../../components/ui/PageHeader";
import useFetch from "../../hooks/useFetch";
import { formatTanggal } from "./tagihan/format";

const COLUMNS = [
  {
    key: "waktu",
    label: "Waktu",
    render: (row) => <span className="app-nowrap">{formatTanggal(row.waktu)}</span>,
  },
  { key: "username", label: "Admin" },
  {
    key: "aksi",
    label: "Perubahan",
    render: (row) => (
      <>
        <strong>{row.aksi}</strong>
        {(row.keterangan || row.sasaran) && (
          <span className="app-table-sub app-wrap">
            {row.keterangan ?? row.sasaran}
          </span>
        )}
      </>
    ),
  },
];

function RiwayatPage() {
  const { data: response, error } = useFetch(listRiwayatRequest);

  return (
    <div className="app-stack">
      <PageHeader title="Riwayat" description="200 perubahan terakhir oleh Admin." />

      {error && <Alert>{error}</Alert>}
      {!response && !error && <EmptyState text="Memuat riwayat..." />}
      {response?.data.length === 0 && <EmptyState title="Belum ada perubahan" />}
      {response?.data.length > 0 && (
        <DataTable
          columns={COLUMNS}
          rows={response.data}
          getRowKey={(row) => row.id_riwayat}
          minWidth={320}
        />
      )}
    </div>
  );
}

export default RiwayatPage;
