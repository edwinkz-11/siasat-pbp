import { NavLink } from "react-router";
import Icon from "../ui/Icon";

/**
 * Sidebar dengan menu bergrup. Tombol Logout ditaruh di akhir kelompok terakhir (Pengaturan).
 */
function Sidebar({ sections, roleLabel, isOpen, onNavigate, onLogout }) {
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
        {sections.map((section, sectionIndex) => {
          const headingId = `app-nav-heading-${sectionIndex}`;
          const isLastSection = sectionIndex === sections.length - 1;

          return (
            <section
              key={section.title}
              className="app-nav-section"
              aria-labelledby={headingId}
            >
              <h2 id={headingId} className="app-nav-heading">
                {section.title}
              </h2>
              <ul className="app-nav-list">
                {section.items.map((item) => (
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
                {isLastSection && (
                  <li>
                    <button
                      type="button"
                      className="app-nav-link app-nav-button"
                      onClick={onLogout}
                    >
                      <Icon name="logout" />
                      <span>Logout</span>
                    </button>
                  </li>
                )}
              </ul>
            </section>
          );
        })}
      </nav>

      <div className="app-sidebar-footer">
        SIASAT versi tugas kuliah. Bukan sistem resmi universitas.
      </div>
    </aside>
  );
}

export default Sidebar;
