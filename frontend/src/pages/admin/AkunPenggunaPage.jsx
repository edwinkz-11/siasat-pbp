import { useSearchParams } from "react-router";
import PageHeader from "../../components/ui/PageHeader";
import Tabs from "../../components/ui/Tabs";
import AkunPanel from "./akun-pengguna/AkunPanel";
import DosenPanel from "./akun-pengguna/DosenPanel";
import MahasiswaPanel from "./akun-pengguna/MahasiswaPanel";

/**
 * Halaman Akun Pengguna. Dosen dan mahasiswa dikelola bersama akunnya,
 * sedangkan tab Semua Akun mengatur status aktif, reset password, dan akun admin.
 * Tab yang terbuka disimpan di alamat (?tab=mahasiswa).
 */
const TABS = [
  { key: "dosen", label: "Dosen" },
  { key: "mahasiswa", label: "Mahasiswa" },
  { key: "akun", label: "Semua Akun" },
];

function AkunPenggunaPage() {
  const [searchParams, setSearchParams] = useSearchParams();
  const requestedTab = searchParams.get("tab");
  const activeKey = TABS.some((tab) => tab.key === requestedTab)
    ? requestedTab
    : TABS[0].key;

  return (
    <div className="app-stack">
      <PageHeader
        title="Akun Pengguna"
        description="Kelola dosen, mahasiswa, dan akun masuk mereka. Password awal setiap akun baru adalah password123."
      />

      <Tabs
        tabs={TABS}
        activeKey={activeKey}
        onChange={(key) => setSearchParams({ tab: key }, { replace: true })}
        label="Jenis pengguna"
      />

      {activeKey === "dosen" && <DosenPanel />}
      {activeKey === "mahasiswa" && <MahasiswaPanel />}
      {activeKey === "akun" && <AkunPanel />}
    </div>
  );
}

export default AkunPenggunaPage;
