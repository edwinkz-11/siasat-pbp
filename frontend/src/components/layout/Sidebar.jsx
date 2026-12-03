import { NavLink } from "react-router";
import Icon from "../ui/Icon";

function Sidebar({ items, isOpen, onNavigate }) {
  return (
    <aside
      id="app-sidebar"
      className={`app-sidebar${isOpen ? " is-open" : ""}`}
    >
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
    </aside>
  );
}

export default Sidebar;
