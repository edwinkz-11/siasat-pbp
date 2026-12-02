import PlaceholderPage from "../../pages/PlaceholderPage";

/**
 * Daftar fitur untuk role MAHASISWA. Satu entri = satu menu sidebar + satu rute /mahasiswa/<path>.
 * Saat fitur selesai, ganti `element` dengan halaman aslinya.
 */
const mahasiswaModules = [
  {
    path: "registrasi-ulang",
    label: "Registrasi Ulang",
    icon: "check",
    element: <PlaceholderPage title="Registrasi Ulang" icon="check" />,
  },
  {
    path: "krs",
    label: "KRS",
    icon: "clipboard",
    element: <PlaceholderPage title="KRS" icon="clipboard" />,
  },
  {
    path: "jadwal",
    label: "Jadwal Kuliah",
    icon: "calendar",
    element: <PlaceholderPage title="Jadwal Kuliah" icon="calendar" />,
  },
  {
    path: "nilai",
    label: "Nilai dan KHS",
    icon: "award",
    element: <PlaceholderPage title="Nilai dan KHS" icon="award" />,
  },
  {
    path: "tagihan",
    label: "Tagihan",
    icon: "wallet",
    element: <PlaceholderPage title="Tagihan" icon="wallet" />,
  },
  {
    path: "keaktifan",
    label: "Keaktifan",
    icon: "activity",
    element: <PlaceholderPage title="Keaktifan" icon="activity" />,
  },
  {
    path: "profil",
    label: "Profil",
    icon: "user",
    element: <PlaceholderPage title="Profil" icon="user" />,
  },
];

export default mahasiswaModules;
