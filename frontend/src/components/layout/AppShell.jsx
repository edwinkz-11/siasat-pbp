import { useEffect, useState } from "react";
import { Outlet, useNavigate } from "react-router";
import { useAuth } from "../../hooks/useAuth";
import { roleLabels } from "../../routes/modules";
import { buildNavItems } from "../../routes/navigation";
import "../../styles/tokens.css";
import "../../styles/layout.css";
import Sidebar from "./Sidebar";
import Topbar from "./Topbar";

/**
 * Kerangka halaman setelah login: topbar penuh, sidebar sesuai role, dan area konten (Outlet).
 * Halaman fitur cukup didaftarkan di routes/modules/<role>.jsx, menu dibuat otomatis.
 */
function AppShell() {
  const navigate = useNavigate();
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

  const items = buildNavItems(akun.role);

  const displayName =
    akun.profil?.nama ?? akun.profil?.nama_dosen ?? akun.username;

  async function handleLogout() {
    setIsMenuOpen(false);

    try {
      await logout();
    } catch {
      // Sesi lokal sudah dibersihkan oleh logout, jadi tetap lanjut ke halaman login.
    }

    navigate("/login", { replace: true });
  }

  return (
    <div className="app-shell">
      <Topbar
        displayName={displayName}
        roleLabel={roleLabels[akun.role]}
        isMenuOpen={isMenuOpen}
        onMenuToggle={() => setIsMenuOpen((open) => !open)}
        onLogout={handleLogout}
      />

      <Sidebar
        items={items}
        isOpen={isMenuOpen}
        onNavigate={() => setIsMenuOpen(false)}
      />
      <div
        className={`app-backdrop${isMenuOpen ? " is-open" : ""}`}
        onClick={() => setIsMenuOpen(false)}
        aria-hidden="true"
      />

      <main className="app-content">
        <Outlet />
      </main>
    </div>
  );
}

export default AppShell;
