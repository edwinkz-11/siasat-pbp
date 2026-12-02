import { useEffect, useRef } from "react";
import "./Tabs.css";

/**
 * Deretan tab. `tabs` berbentuk [{ key, label }], `activeKey` menandai tab yang terbuka.
 * Di layar sempit deretan tab dapat digeser, dan tab aktif otomatis digeser ke area terlihat.
 */
function Tabs({ tabs, activeKey, onChange, label = "Bagian halaman" }) {
  const listRef = useRef(null);

  useEffect(() => {
    const list = listRef.current;
    const active = list?.querySelector(".is-active");

    if (list && active) {
      list.scrollLeft = Math.max(
        0,
        active.offsetLeft - (list.clientWidth - active.offsetWidth) / 2,
      );
    }
  }, [activeKey]);

  return (
    <div className="app-tabs" role="tablist" aria-label={label} ref={listRef}>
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
