const ICON_PATHS = {
  home: "M3 11l9-8 9 8M5 10v10h14V10M10 20v-6h4v6",
  clipboard: "M9 4h6v3H9zM7 5H5v16h14V5h-2M9 12h6M9 16h6",
  calendar: "M4 6h16v14H4zM4 10h16M8 3v4M16 3v4",
  award: "M12 3l2.5 5 5.5.8-4 3.9.9 5.5-4.9-2.6-4.9 2.6.9-5.5-4-3.9 5.5-.8z",
  wallet: "M3 7h18v12H3zM3 7l2-3h14l2 3M16 13h3",
  activity: "M3 12h4l3-8 4 16 3-8h4",
  user: "M12 12a4 4 0 100-8 4 4 0 000 8zM4 21c0-4 4-6 8-6s8 2 8 6",
  users:
    "M9 11a3.5 3.5 0 100-7 3.5 3.5 0 000 7zM2 20c0-3.5 3-5 7-5s7 1.5 7 5M17 4.5a3.5 3.5 0 010 6.5M18 15c2.5.5 4 2 4 5",
  check: "M4 12l5 5L20 6",
  file: "M6 3h8l4 4v14H6zM14 3v4h4M9 13h6M9 17h6",
  database:
    "M4 6c0-1.5 3.5-3 8-3s8 1.5 8 3-3.5 3-8 3-8-1.5-8-3zM4 6v12c0 1.5 3.5 3 8 3s8-1.5 8-3V6M4 12c0 1.5 3.5 3 8 3s8-1.5 8-3",
  classroom: "M3 4h18v12H3zM8 20h8M12 16v4",
  menu: "M4 6h16M4 12h16M4 18h16",
  logout: "M9 4H5v16h4M16 8l4 4-4 4M20 12H9",
};

function Icon({ name }) {
  return (
    <svg
      className="app-icon"
      viewBox="0 0 24 24"
      aria-hidden="true"
      focusable="false"
    >
      <path d={ICON_PATHS[name] ?? ICON_PATHS.file} />
    </svg>
  );
}

export default Icon;
