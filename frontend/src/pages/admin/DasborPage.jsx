import { Link } from "react-router";
import { getDasborRequest } from "../../api/dasbor";
import Alert from "../../components/ui/Alert";
import EmptyState from "../../components/ui/EmptyState";
import PageHeader from "../../components/ui/PageHeader";
import StatusBadge from "../../components/ui/StatusBadge";
import { useAuth } from "../../hooks/useAuth";
import useFetch from "../../hooks/useFetch";
import { formatRupiah, formatTanggal } from "./tagihan/format";

const STATS = [
  { key: "mahasiswa", label: "Mahasiswa", to: "/admin/akun?tab=mahasiswa" },
  { key: "dosen", label: "Dosen", to: "/admin/akun?tab=dosen" },
  { key: "matakuliah", label: "Mata kuliah", to: "/admin/data-master?tab=matakuliah" },
  { key: "kelas", label: "Kelas periode ini", to: "/admin/kelas" },
];

/**
 * Home Admin (endpoint /api/admin/dasbor): angka ringkas, hal yang menunggu tindakan,
 * tagihan periode aktif, dan aktivitas terbaru.
 */
function DasborPage() {
  const { akun } = useAuth();
  const { data: response, error } = useFetch(getDasborRequest);
  const data = response?.data;

  return (
    <div className="app-stack adm">
      <PageHeader
        title={`Halo, ${akun?.username ?? "Admin"}`}
        description={
          data
            ? data.periode
              ? `Periode aktif ${data.periode.label}.`
              : "Belum ada periode aktif. Aktifkan satu periode di menu Periode Akademik."
            : undefined
        }
      />

      {error && <Alert>{error}</Alert>}
      {!data && !error && <EmptyState text="Memuat ringkasan..." />}

      {data && (
        <>
          <div className="app-grid">
            {STATS.map((stat) => (
              <Link key={stat.key} to={stat.to} className="app-card app-card--link">
                <p className="app-stat-label">{stat.label}</p>
                <p className="app-stat-value">{data.jumlah[stat.key]}</p>
              </Link>
            ))}
          </div>

          <section className="app-card">
            <h2 className="app-card-title">Perlu tindakan</h2>
            <ul className="app-list">
              <li>
                <span>Pengajuan KKM menunggu verifikasi</span>
                <Link to="/admin/pengajuan-kkm">{data.kkm.diajukan} pengajuan</Link>
              </li>
              <li>
                <span>Tagihan periode ini belum lunas</span>
                <Link to="/admin/tagihan">
                  {data.tagihan.belum_lunas.jumlah} tagihan
                </Link>
              </li>
              <li>
                <span>KRS periode ini menunggu dosen wali</span>
                <strong>{data.krs_diajukan} matakuliah</strong>
              </li>
              <li>
                <span>Mahasiswa aktif tanpa dosen wali</span>
                <Link to="/admin/akun?tab=mahasiswa&wali=kosong">
                  {data.mahasiswa_tanpa_wali} mahasiswa
                </Link>
              </li>
              <li>
                <span>Kelas periode ini yang nilainya belum lengkap</span>
                <Link to="/admin/pemantauan">{data.kelas_belum_dinilai} kelas</Link>
              </li>
            </ul>
          </section>

          <div className="app-grid app-grid--wide">
            <section className="app-card">
              <h2 className="app-card-title">Tagihan periode ini</h2>
              <dl className="app-description-list app-description-list--stack">
                <dt>Sudah lunas</dt>
                <dd>
                  {formatRupiah(data.tagihan.lunas.nominal)} ({data.tagihan.lunas.jumlah})
                </dd>
                <dt>Belum lunas</dt>
                <dd>
                  {formatRupiah(data.tagihan.belum_lunas.nominal)} (
                  {data.tagihan.belum_lunas.jumlah})
                </dd>
              </dl>
            </section>
            <section className="app-card">
              <h2 className="app-card-title">Pengajuan KKM</h2>
              <dl className="app-description-list app-description-list--stack">
                <dt>Menunggu</dt>
                <dd>{data.kkm.diajukan}</dd>
                <dt>Disetujui</dt>
                <dd>{data.kkm.disetujui}</dd>
                <dt>Ditolak</dt>
                <dd>{data.kkm.ditolak}</dd>
              </dl>
            </section>
          </div>

          <div className="app-grid app-grid--wide">
            <section className="app-card">
              <h2 className="app-card-title">Pembayaran terbaru</h2>
              {data.pembayaran_terbaru.length === 0 ? (
                <p className="app-table-sub">Belum ada pembayaran.</p>
              ) : (
                <ul className="app-list">
                  {data.pembayaran_terbaru.map((item) => (
                    <li key={item.id_pembayaran}>
                      <span>
                        {item.nama}
                        <span className="app-table-sub">
                          {formatTanggal(item.waktu_bayar)}, {item.channel.replaceAll("_", " ")}
                        </span>
                      </span>
                      <strong>{formatRupiah(item.nominal)}</strong>
                    </li>
                  ))}
                </ul>
              )}
            </section>
            <section className="app-card">
              <h2 className="app-card-title">Pengajuan KKM terbaru</h2>
              {data.pengajuan_terbaru.length === 0 ? (
                <p className="app-table-sub">Belum ada pengajuan.</p>
              ) : (
                <ul className="app-list">
                  {data.pengajuan_terbaru.map((item) => (
                    <li key={item.id_pengajuan}>
                      <span className="app-clamp">
                        {item.nama}
                        <span className="app-table-sub">{item.nama_kegiatan}</span>
                      </span>
                      <StatusBadge status={item.status} />
                    </li>
                  ))}
                </ul>
              )}
            </section>
          </div>
        </>
      )}
    </div>
  );
}

export default DasborPage;
