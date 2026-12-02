import { useNavigate } from "react-router";
import { useAuth } from "../../hooks/useAuth";

function RoleHomePage({ title }) {
  const navigate = useNavigate();
  const { akun, logout } = useAuth();

  async function handleLogout() {
    await logout();
    navigate("/login", { replace: true });
  }

  return (
    <main className="login-page">
      <section className="login-card role-home">
        <header className="login-brand">
          <img
            className="login-seal"
            src="/uksw-logo.png"
            alt="Lambang Universitas Kristen Satya Wacana"
            width="96"
            height="96"
          />
          <p className="brand-name">SIASAT</p>
          <p className="brand-school">{title}</p>
        </header>

        <div className="role-home-details">
          <p>
            <strong>Username:</strong> {akun?.username}
          </p>
          <p>
            <strong>Email:</strong> {akun?.email}
          </p>
          <p>
            <strong>Peran:</strong> {akun?.role}
          </p>
          {akun?.profil?.nama && (
            <p>
              <strong>Nama:</strong> {akun.profil.nama}
            </p>
          )}
          {akun?.profil?.nama_dosen && (
            <p>
              <strong>Nama:</strong> {akun.profil.nama_dosen}
            </p>
          )}
        </div>

        <button
          className="login-submit"
          type="button"
          onClick={handleLogout}
        >
          Keluar
        </button>
      </section>
    </main>
  );
}

export default RoleHomePage;

