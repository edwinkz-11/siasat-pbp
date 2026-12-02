import { useEffect, useState } from "react";
import { Outlet, useLocation, useNavigate } from "react-router";
import { useAuth } from "../../hooks/useAuth";
import { roleLabels } from "../../routes/modules";
import { buildNavSections } from "../../routes/navigation";
import "../../styles/tokens.css";
import "../../styles/layout.css";
import Sidebar from "./Sidebar";
import Topbar from "./Topbar";

/**
 * Kerangka halaman setelah login: sidebar sesuai role, topbar, dan area konten (Outlet).
 * Halaman fitur cukup didaftarkan di routes/modules/<role>.jsx, menu dibuat otomatis.
 */
function AppShell() {
  const navigate = useNavigate();
  const { pathname } = useLocation();
  const { akun, logout } = useAuth();
  const [isMenuOpen, setIsMenuOpen] = useState(false);

  useEffect(() => {
    if (!isMenuOpen) {
      return undefined;
    }

    function handleKeyDown(event) {
      if (event.key === "Escape") {
        setIsMenuOpen(false);
      }
    }

    window.addEventListener("keydown", handleKeyDown);

    return () => window.removeEventListener("keydown", handleKeyDown);
  }, [isMenuOpen]);

  const sections = buildNavSections(akun.role);

  // Home ada di urutan pertama dan cocok dengan semua path, jadi cari dari belakang
  // supaya menu yang paling spesifik yang dipakai sebagai judul.
  const activeTitle =
    sections
      .flatMap((section) => section.items)
      .reverse()
      .find(
        (item) => pathname === item.to || pathname.startsWith(`${item.to}/`),
      )?.label ?? "Home";

  const displayName =
    akun.profil?.nama ?? akun.profil?.nama_dosen ?? akun.username;

  async function handleLogout() {
    setIsMenuOpen(false);

    try {
      await logout();
    } catch {
      // Token lokal sudah dihapus oleh logout, jadi tetap lanjut ke halaman login.
    }

    navigate("/login", { replace: true });
  }

  return (
    <div className="app-shell">
      <Sidebar
        sections={sections}
        roleLabel={roleLabels[akun.role]}
        isOpen={isMenuOpen}
        onNavigate={() => setIsMenuOpen(false)}
        onLogout={handleLogout}
      />
      <div
        className={`app-backdrop${isMenuOpen ? " is-open" : ""}`}
        onClick={() => setIsMenuOpen(false)}
        aria-hidden="true"
      />

      <div className="app-main">
        <Topbar
          title={activeTitle}
          displayName={displayName}
          roleLabel={roleLabels[akun.role]}
          isMenuOpen={isMenuOpen}
          onMenuToggle={() => setIsMenuOpen((open) => !open)}
        />
        <main className="app-content">
          <Outlet />
        </main>
      </div>
    </div>
  );
}

export default AppShell;
