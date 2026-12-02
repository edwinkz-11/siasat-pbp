import PlaceholderPage from "../../pages/PlaceholderPage";

/**
 * Daftar fitur untuk role ADMIN. Satu entri = satu menu sidebar + satu rute /admin/<path>.
 * Saat fitur selesai, ganti `element` dengan halaman aslinya.
 */
const adminModules = [
  {
    path: "data-master",
    label: "Data Master",
    icon: "database",
    element: <PlaceholderPage title="Data Master" icon="database" />,
  },
  {
    path: "periode",
    label: "Periode Akademik",
    icon: "calendar",
    element: <PlaceholderPage title="Periode Akademik" icon="calendar" />,
  },
  {
    path: "akun",
    label: "Akun Pengguna",
    icon: "users",
    element: <PlaceholderPage title="Akun Pengguna" icon="users" />,
  },
  {
    path: "tagihan",
    label: "Tagihan",
    icon: "wallet",
    element: <PlaceholderPage title="Tagihan" icon="wallet" />,
  },
];

export default adminModules;
