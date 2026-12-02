import { useSearchParams } from "react-router";
import PageHeader from "../../components/ui/PageHeader";
import Tabs from "../../components/ui/Tabs";
import FakultasPanel from "./data-master/FakultasPanel";
import ProdiPanel from "./data-master/ProdiPanel";

/**
 * Tab Data Master. Tambahkan tab baru di sini saat panelnya selesai dibuat.
 * Tab yang terbuka disimpan di alamat (?tab=prodi) supaya tetap sama setelah halaman dimuat ulang.
 */
const TABS = [
  { key: "fakultas", label: "Fakultas" },
  { key: "prodi", label: "Program Studi" },
];

function DataMasterPage() {
  const [searchParams, setSearchParams] = useSearchParams();
  const requestedTab = searchParams.get("tab");
  const activeKey = TABS.some((tab) => tab.key === requestedTab)
    ? requestedTab
    : TABS[0].key;

  return (
    <div className="app-stack">
      <PageHeader
        title="Data Master"
        description="Kelola data dasar akademik. Data yang sudah dipakai oleh data lain tidak dapat dihapus."
      />

      <Tabs
        tabs={TABS}
        activeKey={activeKey}
        onChange={(key) => setSearchParams({ tab: key }, { replace: true })}
        label="Jenis data master"
      />

      {activeKey === "fakultas" && <FakultasPanel />}
      {activeKey === "prodi" && <ProdiPanel />}
    </div>
  );
}

export default DataMasterPage;
