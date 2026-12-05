import InputNilaiPage from "../../pages/dosen/InputNilaiPage";
import KelasSayaPage from "../../pages/dosen/KelasSayaPage";
import MateriPage from "../../pages/dosen/MateriPage";
import PersetujuanKrsPage from "../../pages/dosen/PersetujuanKrsPage";
import PresensiPage from "../../pages/dosen/PresensiPage";

const GROUP = "Akademik";

const dosenModules = [
  {
    path: "kelas",
    label: "Kelas Saya",
    icon: "classroom",
    group: GROUP,
    element: <KelasSayaPage />,
  },
  {
    path: "presensi",
    label: "Presensi",
    icon: "attendance",
    group: GROUP,
    element: <PresensiPage />,
  },
  {
    path: "materi",
    label: "Materi Kelas",
    icon: "file",
    group: GROUP,
    element: <MateriPage />,
  },
  {
    path: "nilai",
    label: "Input Nilai",
    icon: "grading",
    group: GROUP,
    element: <InputNilaiPage />,
  },
  {
    path: "persetujuan-krs",
    label: "Persetujuan KRS",
    icon: "approval",
    group: GROUP,
    element: <PersetujuanKrsPage />,
  },
];

export default dosenModules;