import { useCallback, useState } from "react";
import { useSearchParams } from "react-router";
import { getPemantauanKelasRequest, getPemantauanRequest } from "../../api/pemantauan";
import { listPeriodeRequest } from "../../api/periode";
import Alert from "../../components/ui/Alert";
import DataTable from "../../components/ui/DataTable";
import EmptyState from "../../components/ui/EmptyState";
import FormField from "../../components/ui/FormField";
import PageHeader from "../../components/ui/PageHeader";
import StatusBadge from "../../components/ui/StatusBadge";
import useFetch from "../../hooks/useFetch";
import { downloadCsv } from "../../utils/downloadCsv";

function kelasColumns(onPilih) {
  return [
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
    { key: "dosen", label: "Dosen", render: (row) => row.dosen.join("; ") || "-" },
    {
      key: "krs",
      label: "KRS",
      render: (row) => (
        <>
          <strong className="app-nowrap">
            {row.krs.disetujui} dari {row.kuota} kursi
          </strong>
          <span className="app-table-sub app-nowrap">
            {row.krs.diajukan} menunggu, {row.krs.ditolak} ditolak
          </span>
        </>
      ),
    },
    { key: "jumlah_pertemuan", label: "Pertemuan", align: "right" },
    {
      key: "nilai",
      label: "Sudah dinilai",
      align: "right",
      render: (row) => (
        <span className="app-nowrap">
          {row.jumlah_dinilai} / {row.krs.disetujui}
        </span>
      ),
    },
    {
      key: "aksi",
      label: "Aksi",
      render: (row) => (
        <button
          type="button"
          className="app-link-button"
          onClick={() => onPilih(row.id_kelas)}
        >
          Lihat
        </button>
      ),
    },
  ];
}

const PESERTA_COLUMNS = [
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
    key: "status",
    label: "Status KRS",
    render: (row) => (
      <>
        <StatusBadge status={row.status_krs} />
        {row.diproses_oleh && (
          <span className="app-table-sub">oleh {row.diproses_oleh}</span>
        )}
        {row.keterangan && (
          <span className="app-table-sub app-wrap">{row.keterangan}</span>
        )}
      </>
    ),
  },
  { key: "hadir", label: "Hadir", align: "right", render: (row) => row.presensi.hadir },
  { key: "izin", label: "Izin", align: "right", render: (row) => row.presensi.izin },
  { key: "sakit", label: "Sakit", align: "right", render: (row) => row.presensi.sakit },
  { key: "alpa", label: "Alpa", align: "right", render: (row) => row.presensi.alpa },
  {
    key: "nilai",
    label: "Nilai",
    align: "right",
    render: (row) =>
      row.nilai_huruf ? (
        <span className="app-nowrap">
          {row.nilai_huruf} ({row.nilai_angka ?? "-"})
        </span>
      ) : (
        "-"
      ),
  },
];

const JUDUL_CSV = [
  "NIM",
  "Nama",
  "Status KRS",
  "Diproses oleh",
  "Keterangan",
  "Hadir",
  "Izin",
  "Sakit",
  "Alpa",
  "Jumlah Pertemuan",
  "Nilai Angka",
  "Nilai Huruf",
];

function unduhCsv({ kelas, peserta }) {
  const nama = `pemantauan-${kelas.kode_mk}${kelas.kode_kelas}-${kelas.periode}`;

  downloadCsv(
    // Kode dan tahun ajaran bisa memuat spasi atau garis miring.
    `${nama.replace(/[^A-Za-z0-9-]+/g, "-")}.csv`,
    JUDUL_CSV,
    peserta.map((row) => [
      row.nim,
      row.nama,
      row.status_krs,
      row.diproses_oleh,
      row.keterangan,
      row.presensi.hadir,
      row.presensi.izin,
      row.presensi.sakit,
      row.presensi.alpa,
      kelas.jumlah_pertemuan,
      row.nilai_angka,
      row.nilai_huruf,
    ]),
  );
}

function DetailKelas({ idKelas, onKembali }) {
  const request = useCallback(() => getPemantauanKelasRequest(idKelas), [idKelas]);
  const { data: response, error } = useFetch(request);
  const detail = response?.data;

  return (
    <div className="app-stack">
      <div>
        <button type="button" className="app-link-button" onClick={onKembali}>
          Kembali ke daftar kelas
        </button>
      </div>

      {error && <Alert>{error}</Alert>}
      {!response && !error && <p className="app-note">Memuat peserta...</p>}

      {detail && (
        <>
          <section className="app-card">
            <h2 className="app-card-title">
              {detail.kelas.nama_mk}, kelas {detail.kelas.kode_kelas}
            </h2>
            <p className="app-note">
              {[
                detail.kelas.periode,
                detail.kelas.dosen.join("; ") || "Belum ada dosen",
                `${detail.kelas.jumlah_pertemuan} pertemuan`,
              ].join(" | ")}
            </p>
            {detail.peserta.length > 0 && (
              <div>
                <button
                  type="button"
                  className="app-button app-button--ghost"
                  onClick={() => unduhCsv(detail)}
                >
                  Unduh CSV
                </button>
              </div>
            )}
          </section>

          {detail.peserta.length === 0 ? (
            <EmptyState title="Belum ada mahasiswa di kelas ini" />
          ) : (
            <DataTable
              columns={PESERTA_COLUMNS}
              rows={detail.peserta}
              getRowKey={(row) => row.id_krs}
            />
          )}
        </>
      )}
    </div>
  );
}

function DaftarKelas({ idPeriode, onPilih }) {
  const request = useCallback(() => getPemantauanRequest(idPeriode), [idPeriode]);
  const { data: response, error } = useFetch(request);

  return (
    <div className="app-stack">
      {error && <Alert>{error}</Alert>}
      {!response && !error && <p className="app-note">Memuat kelas...</p>}
      {response && response.data.length === 0 && (
        <EmptyState title="Belum ada kelas pada periode ini" />
      )}
      {response && response.data.length > 0 && (
        <DataTable
          columns={kelasColumns(onPilih)}
          rows={response.data}
          getRowKey={(row) => row.id_kelas}
        />
      )}
    </div>
  );
}

function PemantauanPage() {
  const [searchParams, setSearchParams] = useSearchParams();
  // Nilai dari alamat hanya dipakai bila berupa angka, supaya tidak menjadi bagian jalur lain.
  const kelasParam = searchParams.get("kelas") ?? "";
  const idKelas = /^\d{1,18}$/.test(kelasParam) ? kelasParam : null;
  const idPeriode = searchParams.get("periode") ?? "";
  const { data: periodeResponse, error: periodeError } = useFetch(listPeriodeRequest);
  const [filter, setFilter] = useState(idPeriode);

  function params(next) {
    setSearchParams(Object.fromEntries(Object.entries(next).filter(([, value]) => value)));
  }

  function gantiPeriode(event) {
    setFilter(event.target.value);
    params({ periode: event.target.value });
  }

  return (
    <div className="app-stack">
      <PageHeader
        title="Pemantauan Kelas"
        description="Status KRS, presensi, dan nilai tiap kelas. Halaman ini hanya menampilkan data."
      />

      {periodeError && <Alert>{periodeError}</Alert>}

      {idKelas ? (
        <DetailKelas
          key={idKelas}
          idKelas={idKelas}
          onKembali={() => params({ periode: filter })}
        />
      ) : (
        <>
          <section className="app-card">
            <div className="app-grid app-grid--wide">
              <FormField
                label="Periode"
                type="select"
                name="periode"
                value={filter}
                onChange={gantiPeriode}
                options={[
                  { value: "", label: "Periode aktif" },
                  ...(periodeResponse?.data ?? []).map((periode) => ({
                    value: periode.id_periode,
                    label: `${periode.tahun_ajaran} ${periode.tipe_semester}`,
                  })),
                ]}
              />
            </div>
          </section>

          <DaftarKelas
            key={filter}
            idPeriode={filter}
            onPilih={(id) => params({ periode: filter, kelas: String(id) })}
          />
        </>
      )}
    </div>
  );
}

export default PemantauanPage;
