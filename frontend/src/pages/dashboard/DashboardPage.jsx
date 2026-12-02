import PageHeader from "../../components/ui/PageHeader";
import StatusBadge from "../../components/ui/StatusBadge";
import { useAuth } from "../../hooks/useAuth";

function formatDateTime(value) {
  if (!value) {
    return "-";
  }

  return new Date(value).toLocaleString("id-ID", {
    dateStyle: "medium",
    timeStyle: "short",
  });
}

function StatCard({ label, children }) {
  return (
    <article className="app-card">
      <p className="app-stat-label">{label}</p>
      <p className="app-stat-value">{children ?? "-"}</p>
    </article>
  );
}

function ProfileStats({ role, profil }) {
  if (role === "MAHASISWA" && profil) {
    return (
      <div className="app-grid">
        <StatCard label="NIM">{profil.nim}</StatCard>
        <StatCard label="Program Studi">
          {profil.nama_prodi} ({profil.jenjang})
        </StatCard>
        <StatCard label="Angkatan">{profil.angkatan}</StatCard>
        <StatCard label="Status Akademik">
          <StatusBadge status={profil.status_akademik} />
        </StatCard>
        <StatCard label="Dosen PA">{profil.kode_dosen_pa}</StatCard>
      </div>
    );
  }

  if (role === "DOSEN" && profil) {
    return (
      <div className="app-grid">
        <StatCard label="Kode Dosen">{profil.kode_dosen}</StatCard>
        <StatCard label="NIDN">{profil.nidn}</StatCard>
      </div>
    );
  }

  return null;
}

/**
 * Dashboard awal tiap role. Untuk sementara hanya menampilkan data akun dari respons login,
 * ringkasan fitur (KRS, tagihan, dan lainnya) menyusul setelah endpoint-nya ada.
 */
function DashboardPage() {
  const { akun } = useAuth();
  const displayName =
    akun.profil?.nama ?? akun.profil?.nama_dosen ?? akun.username;

  return (
    <div className="app-stack">
      <PageHeader
        title={`Halo, ${displayName}`}
        description="Selamat datang di SIASAT. Gunakan menu di sebelah kiri untuk membuka fitur."
      />

      <ProfileStats role={akun.role} profil={akun.profil} />

      <section className="app-card">
        <h2 className="app-card-title">Informasi akun</h2>
        <dl className="app-description-list">
          <dt>Username</dt>
          <dd>{akun.username}</dd>
          <dt>Email</dt>
          <dd>{akun.email}</dd>
          <dt>Peran</dt>
          <dd>{akun.role.charAt(0) + akun.role.slice(1).toLowerCase()}</dd>
          <dt>Login terakhir</dt>
          <dd>{formatDateTime(akun.last_login)}</dd>
        </dl>
      </section>
    </div>
  );
}

export default DashboardPage;
