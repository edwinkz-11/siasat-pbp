import { useState } from "react";
import StatusBadge from "../../../components/ui/StatusBadge";
import Tabs from "../../../components/ui/Tabs";
import { formatRupiah, formatTanggal } from "../tagihan/format";
import { JENIS_LABEL } from "../tagihan/konstanta";
import "../tagihan/Tagihan.css";

const BAGIAN = [
  { key: "registrasi", label: "Registrasi ulang" },
  { key: "krs", label: "KRS" },
  { key: "tagihan", label: "Tagihan" },
  { key: "keaktifan", label: "Keaktifan" },
];

function Tabel({ kolom, baris, getKey, kosong }) {
  if (baris.length === 0) {
    return <p className="app-table-sub">{kosong}</p>;
  }

  return (
    <div className="tagihan-scroll">
      <table className="tagihan-lines">
        <thead>
          <tr>
            {kolom.map((item) => (
              <th key={item.label} scope="col">
                {item.label}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {baris.map((row) => (
            <tr key={getKey(row)}>
              {kolom.map((item) => (
                <td key={item.label}>{item.render(row)}</td>
              ))}
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}

/**
 * Catatan administrasi lengkap satu mahasiswa (hanya baca). Bagian yang terbuka dipilih lewat tab kecil.
 */
function AdministrasiDetail({ detail, onClose }) {
  const [aktif, setAktif] = useState("registrasi");

  return (
    <section className="app-card tagihan-detail" aria-label="Detail mahasiswa">
      <div className="tagihan-detail-head">
        <div>
          <h2 className="app-card-title">{detail.nama}</h2>
          <StatusBadge status={detail.status_akademik} />
        </div>
        <button
          type="button"
          className="app-button app-button--small app-button--ghost"
          onClick={onClose}
        >
          Tutup
        </button>
      </div>

      <dl className="tagihan-detail-meta">
        <div>
          <dt>NIM</dt>
          <dd>{detail.nim}</dd>
        </div>
        <div>
          <dt>Program studi</dt>
          <dd>{detail.nama_prodi}</dd>
        </div>
        <div>
          <dt>Angkatan</dt>
          <dd>{detail.angkatan}</dd>
        </div>
        <div>
          <dt>Email</dt>
          <dd>{detail.email}</dd>
        </div>
        <div>
          <dt>Dosen PA</dt>
          <dd>{detail.nama_dosen_pa ?? "-"}</dd>
        </div>
        <div>
          <dt>Belum dibayar</dt>
          <dd>{formatRupiah(detail.total_belum_dibayar)}</dd>
        </div>
        <div>
          <dt>Total poin keaktifan</dt>
          <dd>{detail.total_poin}</dd>
        </div>
      </dl>

      <Tabs
        tabs={BAGIAN.map((bagian) => ({
          key: bagian.key,
          label: `${bagian.label} (${detail[bagian.key].length})`,
        }))}
        activeKey={aktif}
        onChange={setAktif}
        label="Bagian catatan"
      />

      {aktif === "registrasi" && (
        <Tabel
          kosong="Belum ada data registrasi ulang."
          baris={detail.registrasi}
          getKey={(row) => row.periode}
          kolom={[
            { label: "Periode", render: (row) => row.periode },
            { label: "Semester", render: (row) => row.semester_ke },
            { label: "Maks. SKS", render: (row) => row.beban_sks_maks },
            {
              label: "Status",
              render: (row) => <StatusBadge status={row.status} />,
            },
            {
              label: "Tanggal",
              render: (row) => formatTanggal(row.tgl_registrasi),
            },
          ]}
        />
      )}

      {aktif === "krs" && (
        <Tabel
          kosong="Belum ada data KRS."
          baris={detail.krs}
          getKey={(row) => `${row.periode}-${row.kode_mk}`}
          kolom={[
            { label: "Periode", render: (row) => row.periode },
            {
              label: "Mata kuliah",
              render: (row) => `${row.kode_mk} - ${row.nama_mk}`,
            },
            { label: "Kelas", render: (row) => row.kode_kelas },
            { label: "SKS", render: (row) => row.sks },
            {
              label: "Status",
              render: (row) => <StatusBadge status={row.status} />,
            },
          ]}
        />
      )}

      {aktif === "tagihan" && (
        <Tabel
          kosong="Belum ada tagihan."
          baris={detail.tagihan}
          getKey={(row) => row.id_tagihan}
          kolom={[
            { label: "Nomor", render: (row) => row.no_tagihan },
            { label: "Periode", render: (row) => row.periode },
            {
              label: "Jenis",
              render: (row) => JENIS_LABEL[row.jenis] ?? row.jenis,
            },
            {
              label: "Jatuh tempo",
              render: (row) => formatTanggal(row.jatuh_tempo),
            },
            { label: "Total", render: (row) => formatRupiah(row.total_tagihan) },
            {
              label: "Status",
              render: (row) => <StatusBadge status={row.status} />,
            },
          ]}
        />
      )}

      {aktif === "keaktifan" && (
        <Tabel
          kosong="Belum ada kegiatan."
          baris={detail.keaktifan}
          getKey={(row) => row.id_keaktifan}
          kolom={[
            {
              label: "Tanggal",
              render: (row) => formatTanggal(row.tanggal_kegiatan),
            },
            { label: "Kegiatan", render: (row) => row.nama_kegiatan },
            { label: "Kategori", render: (row) => row.nama_kategori },
            { label: "Poin", render: (row) => row.poin },
          ]}
        />
      )}
    </section>
  );
}

export default AdministrasiDetail;
