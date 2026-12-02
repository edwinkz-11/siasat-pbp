import "./Tabs.css";

/**
 * Deretan tab. `tabs` berbentuk [{ key, label }], `activeKey` menandai tab yang terbuka.
 */
function Tabs({ tabs, activeKey, onChange, label = "Bagian halaman" }) {
  return (
    <div className="app-tabs" role="tablist" aria-label={label}>
      {tabs.map((tab) => (
        <button
          key={tab.key}
          type="button"
          role="tab"
          aria-selected={tab.key === activeKey}
          className={`app-tab ${tab.key === activeKey ? "is-active" : ""}`}
          onClick={() => onChange(tab.key)}
        >
          {tab.label}
        </button>
      ))}
    </div>
  );
}

export default Tabs;
