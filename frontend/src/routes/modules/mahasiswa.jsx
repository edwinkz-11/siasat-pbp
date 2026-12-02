import PlaceholderPage from "../../pages/PlaceholderPage";

/**
 * Daftar fitur untuk role MAHASISWA. Satu entri = satu menu sidebar + satu rute /mahasiswa/<path>.
 * `group` menentukan judul kelompok menu di sidebar. Saat fitur selesai, ganti `element`
 * dengan halaman aslinya.
 */
const GROUP = "Akademik & Biaya";

const mahasiswaModules = [
  {
    path: "registrasi-ulang",
    label: "Registrasi Ulang",
    icon: "registration",
    group: GROUP,
    element: <PlaceholderPage title="Registrasi Ulang" icon="registration" />,
  },
  {
    path: "tagihan",
    label: "Tagihan",
    icon: "billing",
    group: GROUP,
    element: <PlaceholderPage title="Tagihan" icon="billing" />,
  },
  {
    path: "registrasi-matakuliah",
    label: "Registrasi Matakuliah",
    icon: "course-registration",
    group: GROUP,
    element: (
      <PlaceholderPage
        title="Registrasi Matakuliah"
        icon="course-registration"
      />
    ),
  },
  {
    path: "kartu-studi",
    label: "Kartu Studi",
    icon: "study-card",
    group: GROUP,
    element: <PlaceholderPage title="Kartu Studi" icon="study-card" />,
  },
  {
    path: "jadwal",
    label: "Jadwal Kuliah",
    icon: "schedule",
    group: GROUP,
    element: <PlaceholderPage title="Jadwal Kuliah" icon="schedule" />,
  },
  {
    path: "hasil-studi",
    label: "Hasil Studi",
    icon: "results",
    group: GROUP,
    element: <PlaceholderPage title="Hasil Studi" icon="results" />,
  },
  {
    path: "transkrip",
    label: "Transkrip Nilai",
    icon: "transcript",
    group: GROUP,
    element: <PlaceholderPage title="Transkrip Nilai" icon="transcript" />,
  },
  {
    path: "keaktifan",
    label: "Keaktifan Mahasiswa",
    icon: "activity",
    group: GROUP,
    element: <PlaceholderPage title="Keaktifan Mahasiswa" icon="activity" />,
  },
];

export default mahasiswaModules;
