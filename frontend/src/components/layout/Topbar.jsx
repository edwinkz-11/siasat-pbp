import Icon from "../ui/Icon";

function Topbar({
  title,
  displayName,
  roleLabel,
  isMenuOpen,
  onMenuToggle,
  onLogout,
}) {
  const initial = displayName?.trim().charAt(0).toUpperCase() || "?";

  return (
    <header className="app-topbar">
      <div className="app-topbar-left">
        <button
          type="button"
          className="app-icon-button"
          aria-label="Buka atau tutup menu"
          aria-controls="app-sidebar"
          aria-expanded={isMenuOpen}
          onClick={onMenuToggle}
        >
          <Icon name="menu" />
        </button>
        <h2 className="app-topbar-title">{title}</h2>
      </div>

      <div className="app-topbar-right">
        <div className="app-user">
          <span className="app-user-name">{displayName}</span>
          <span className="app-user-role">{roleLabel}</span>
        </div>
        <span className="app-avatar" aria-hidden="true">
          {initial}
        </span>
        <button
          type="button"
          className="app-button app-button--ghost"
          onClick={onLogout}
        >
          <Icon name="logout" />
          Keluar
        </button>
      </div>
    </header>
  );
}

export default Topbar;
