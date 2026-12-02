import { NavLink } from "react-router";
import Icon from "../ui/Icon";

function Sidebar({ items, roleLabel, isOpen, onNavigate }) {
  return (
    <aside
      id="app-sidebar"
      className={`app-sidebar${isOpen ? " is-open" : ""}`}
    >
      <div className="app-sidebar-brand">
        <img
          className="app-sidebar-logo"
          src="/uksw-logo.png"
          alt="Lambang Universitas Kristen Satya Wacana"
          width="36"
          height="36"
        />
        <div>
          <p className="app-sidebar-title">SIASAT</p>
          <p className="app-sidebar-subtitle">{roleLabel}</p>
        </div>
      </div>

      <nav className="app-nav" aria-label="Menu utama">
        <ul className="app-nav-list">
          {items.map((item) => (
            <li key={item.to}>
              <NavLink
                to={item.to}
                end={item.end}
                onClick={onNavigate}
                className={({ isActive }) =>
                  `app-nav-link${isActive ? " is-active" : ""}`
                }
              >
                <Icon name={item.icon} />
                <span>{item.label}</span>
              </NavLink>
            </li>
          ))}
        </ul>
      </nav>

      <div className="app-sidebar-footer">
        SIASAT versi tugas kuliah. Bukan sistem resmi universitas.
      </div>
    </aside>
  );
}

export default Sidebar;
