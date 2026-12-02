import PlaceholderPage from "../../pages/PlaceholderPage";

/**
 * Daftar fitur untuk role DOSEN. Satu entri = satu menu sidebar + satu rute /dosen/<path>.
 * `group` menentukan judul kelompok menu di sidebar. Saat fitur selesai, ganti `element`
 * dengan halaman aslinya.
 */
const GROUP = "Akademik";

const dosenModules = [
  {
    path: "kelas",
    label: "Kelas Saya",
    icon: "classroom",
    group: GROUP,
    element: <PlaceholderPage title="Kelas Saya" icon="classroom" />,
  },
  {
    path: "presensi",
    label: "Presensi",
    icon: "attendance",
    group: GROUP,
    element: <PlaceholderPage title="Presensi" icon="attendance" />,
  },
  {
    path: "nilai",
    label: "Input Nilai",
    icon: "grading",
    group: GROUP,
    element: <PlaceholderPage title="Input Nilai" icon="grading" />,
  },
  {
    path: "persetujuan-krs",
    label: "Persetujuan KRS",
    icon: "approval",
    group: GROUP,
    element: <PlaceholderPage title="Persetujuan KRS" icon="approval" />,
  },
];

export default dosenModules;
