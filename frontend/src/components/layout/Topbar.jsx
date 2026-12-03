import Icon from "../ui/Icon";

function Topbar({ displayName, roleLabel, isMenuOpen, onMenuToggle, onLogout }) {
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

        <div className="app-topbar-brand">
          <img
            className="app-topbar-logo"
            src="/uksw-logo.png"
            alt="Lambang Universitas Kristen Satya Wacana"
            width="36"
            height="36"
          />
          <div className="app-topbar-brand-text">
            <p className="app-topbar-title">SIASAT</p>
            <p className="app-topbar-subtitle">
              Universitas Kristen Satya Wacana
            </p>
          </div>
        </div>
      </div>

      <div className="app-topbar-right">
        <div className="app-user">
          <span className="app-user-name">{displayName}</span>
          <span className="app-user-role">{roleLabel}</span>
        </div>

        <button
          type="button"
          className="app-logout-button"
          onClick={onLogout}
        >
          <Icon name="logout" />
          <span>Logout</span>
        </button>
      </div>
    </header>
  );
}

export default Topbar;
