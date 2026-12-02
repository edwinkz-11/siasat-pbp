import { useSearchParams } from "react-router";
import PageHeader from "../../components/ui/PageHeader";
import Tabs from "../../components/ui/Tabs";
import KategoriPanel from "./keaktifan/KategoriPanel";
import KegiatanPanel from "./keaktifan/KegiatanPanel";

/**
 * Tab Keaktifan. Tab yang terbuka disimpan di alamat (?tab=kategori) supaya tetap sama
 * setelah halaman dimuat ulang.
 */
const TABS = [
  { key: "kegiatan", label: "Kegiatan Mahasiswa" },
  { key: "kategori", label: "Kategori" },
];

function KeaktifanPage() {
  const [searchParams, setSearchParams] = useSearchParams();
  const requestedTab = searchParams.get("tab");
  const activeKey = TABS.some((tab) => tab.key === requestedTab)
    ? requestedTab
    : TABS[0].key;

  return (
    <div className="app-stack">
      <PageHeader
        title="Keaktifan"
        description="Catat kegiatan non-akademik mahasiswa beserta poinnya. Kategori yang sudah dipakai kegiatan tidak dapat dihapus."
      />

      <Tabs
        tabs={TABS}
        activeKey={activeKey}
        onChange={(key) => setSearchParams({ tab: key }, { replace: true })}
        label="Bagian keaktifan"
      />

      {activeKey === "kegiatan" && <KegiatanPanel />}
      {activeKey === "kategori" && <KategoriPanel />}
    </div>
  );
}

export default KeaktifanPage;
