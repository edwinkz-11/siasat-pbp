import AkunPenggunaPage from "../../pages/admin/AkunPenggunaPage";
import DataMasterPage from "../../pages/admin/DataMasterPage";
import KelasJadwalPage from "../../pages/admin/KelasJadwalPage";
import PeriodeAkademikPage from "../../pages/admin/PeriodeAkademikPage";
import PlaceholderPage from "../../pages/PlaceholderPage";

/**
 * Daftar fitur untuk role ADMIN. Satu entri = satu menu sidebar + satu rute /admin/<path>.
 * `group` menentukan judul kelompok menu di sidebar. Saat fitur selesai, ganti `element`
 * dengan halaman aslinya.
 */
const GROUP = "Manajemen";

const adminModules = [
  {
    path: "data-master",
    label: "Data Master",
    icon: "master-data",
    group: GROUP,
    element: <DataMasterPage />,
  },
  {
    path: "periode",
    label: "Periode Akademik",
    icon: "period",
    group: GROUP,
    element: <PeriodeAkademikPage />,
  },
  {
    path: "kelas",
    label: "Kelas dan Jadwal",
    icon: "classroom",
    group: GROUP,
    element: <KelasJadwalPage />,
  },
  {
    path: "akun",
    label: "Akun Pengguna",
    icon: "users",
    group: GROUP,
    element: <AkunPenggunaPage />,
  },
  {
    path: "tagihan",
    label: "Tagihan",
    icon: "billing",
    group: GROUP,
    element: <PlaceholderPage title="Tagihan" icon="billing" />,
  },
];

export default adminModules;
