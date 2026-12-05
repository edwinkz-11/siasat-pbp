import AkunPenggunaPage from "../../pages/admin/AkunPenggunaPage";
import DataAdministrasiPage from "../../pages/admin/DataAdministrasiPage";
import DataMasterPage from "../../pages/admin/DataMasterPage";
import KeaktifanPage from "../../pages/admin/KeaktifanPage";
import KelasJadwalPage from "../../pages/admin/KelasJadwalPage";
import PengajuanKkmPage from "../../pages/admin/PengajuanKkmPage";
import PemantauanPage from "../../pages/admin/PemantauanPage";
import PeriodeAkademikPage from "../../pages/admin/PeriodeAkademikPage";
import RekapPage from "../../pages/admin/RekapPage";
import TagihanPage from "../../pages/admin/TagihanPage";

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
    path: "keaktifan",
    label: "Keaktifan",
    icon: "activity",
    group: GROUP,
    element: <KeaktifanPage />,
  },
  {
    path: "pengajuan-kkm",
    label: "Pengajuan KKM",
    icon: "approval",
    group: GROUP,
    element: <PengajuanKkmPage />,
  },
  {
    path: "pemantauan",
    label: "Pemantauan Kelas",
    icon: "classroom",
    group: GROUP,
    element: <PemantauanPage />,
  },
  {
    path: "administrasi",
    label: "Data Administrasi",
    icon: "file",
    group: GROUP,
    element: <DataAdministrasiPage />,
  },
  {
    path: "tagihan",
    label: "Tagihan",
    icon: "billing",
    group: GROUP,
    element: <TagihanPage />,
  },
  {
    path: "rekap",
    label: "Rekap",
    icon: "payment-recap",
    group: GROUP,
    element: <RekapPage />,
  },
];

export default adminModules;
