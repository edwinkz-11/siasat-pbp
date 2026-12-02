import { createElement } from "react";
import { ICONS } from "./icons";

/**
 * Ikon garis 24x24. Nama ikon yang tersedia ada di ./icons.js.
 */
function Icon({ name }) {
  const nodes = ICONS[name] ?? ICONS.file;

  return (
    <svg
      className="app-icon"
      viewBox="0 0 24 24"
      aria-hidden="true"
      focusable="false"
    >
      {nodes.map(([tag, attributes], index) =>
        createElement(tag, { ...attributes, key: index }),
      )}
    </svg>
  );
}

export default Icon;
