import PlaceholderPage from "../../pages/PlaceholderPage";

/**
 * Daftar fitur untuk role DOSEN. Satu entri = satu menu sidebar + satu rute /dosen/<path>.
 * Saat fitur selesai, ganti `element` dengan halaman aslinya.
 */
const dosenModules = [
  {
    path: "kelas",
    label: "Kelas Saya",
    icon: "classroom",
    element: <PlaceholderPage title="Kelas Saya" icon="classroom" />,
  },
  {
    path: "presensi",
    label: "Presensi",
    icon: "check",
    element: <PlaceholderPage title="Presensi" icon="check" />,
  },
  {
    path: "nilai",
    label: "Input Nilai",
    icon: "award",
    element: <PlaceholderPage title="Input Nilai" icon="award" />,
  },
  {
    path: "persetujuan-krs",
    label: "Persetujuan KRS",
    icon: "clipboard",
    element: <PlaceholderPage title="Persetujuan KRS" icon="clipboard" />,
  },
];

export default dosenModules;
