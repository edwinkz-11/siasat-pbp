import HasilStudiPage from "../../pages/mahasiswa/HasilStudiPage";
import JadwalKuliahPage from "../../pages/mahasiswa/JadwalKuliahPage";
import KartuStudiPage from "../../pages/mahasiswa/KartuStudiPage";
import KeaktifanPage from "../../pages/mahasiswa/KeaktifanPage";
import RekapPembayaranPage from "../../pages/mahasiswa/RekapPembayaranPage";
import TagihanPage from "../../pages/mahasiswa/TagihanPage";
import TranskripPage from "../../pages/mahasiswa/TranskripPage";
import UnduhJadwalPage from "../../pages/mahasiswa/UnduhJadwalPage";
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
    element: <KartuStudiPage />,
  },
  {
    path: "hasil-studi",
    label: "Hasil Studi",
    icon: "results",
    group: GROUP,
    element: <HasilStudiPage />,
  },
  {
    path: "jadwal",
    label: "Jadwal Kuliah",
    icon: "schedule",
    group: GROUP,
    element: <JadwalKuliahPage />,
  },
  {
    path: "unduh-jadwal",
    label: "Unduh Jadwal",
    icon: "download",
    group: GROUP,
    element: <UnduhJadwalPage />,
  },
  {
    path: "transkrip",
    label: "Transkrip Nilai",
    icon: "transcript",
    group: GROUP,
    element: <TranskripPage />,
  },
  {
    path: "tagihan",
    label: "Tagihan",
    icon: "billing",
    group: GROUP,
    element: <TagihanPage />,
  },
  {
    path: "rekap-pembayaran",
    label: "Rekap Pembayaran",
    icon: "payment-recap",
    group: GROUP,
    element: <RekapPembayaranPage />,
  },
  {
    path: "keaktifan",
    label: "Keaktifan Mahasiswa",
    icon: "star",
    group: GROUP,
    element: <KeaktifanPage />,
  },
];

export default mahasiswaModules;
