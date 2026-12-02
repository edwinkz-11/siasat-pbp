import { useEffect, useState } from "react";
import { listDosenRequest } from "../../api/dosen";
import { listMatakuliahRequest } from "../../api/matakuliah";
import { listPeriodeRequest } from "../../api/periode";
import { listRuangRequest } from "../../api/ruang";
import Alert from "../../components/ui/Alert";
import EmptyState from "../../components/ui/EmptyState";
import FormField from "../../components/ui/FormField";
import PageHeader from "../../components/ui/PageHeader";
import KelasJadwalPanel from "./kelas-jadwal/KelasJadwalPanel";

/**
 * Halaman Kelas dan Jadwal (endpoint /api/admin/kelas).
 * Halaman ini memuat pilihan untuk formulir (mata kuliah, periode, dosen, ruang) dan filter periode.
 * Kelas, dosen pengampu, dan jadwal disimpan dalam satu langkah. Server menolak ruang atau dosen
 * yang bentrok pada periode yang sama (FR-20). Kelas yang sudah punya peserta KRS tidak dapat dihapus.
 */
function KelasJadwalPage() {
  const [options, setOptions] = useState(null);
  const [loadError, setLoadError] = useState("");
  const [periodeFilter, setPeriodeFilter] = useState("");

  useEffect(() => {
    let ignore = false;

    Promise.all([
      listMatakuliahRequest(),
      listPeriodeRequest(),
      listDosenRequest(),
      listRuangRequest(),
    ])
      .then(([matakuliah, periode, dosen, ruang]) => {
        if (ignore) {
          return;
        }

        setOptions({
          matakuliah: matakuliah.data.map((item) => ({
            value: item.kode_mk,
            label: `${item.kode_mk} - ${item.nama_mk} (${item.sks} SKS)`,
          })),
          periode: periode.data.map((item) => ({
            value: String(item.id_periode),
            label: `${item.tahun_ajaran} ${item.tipe_semester}${item.is_aktif ? " (aktif)" : ""}`,
          })),
          dosen: dosen.data.map((item) => ({
            value: item.kode_dosen,
            label: `${item.kode_dosen} - ${item.nama_dosen}`,
          })),
          ruang: ruang.data.map((item) => ({
            value: String(item.id_ruang),
            label: `${item.kode_ruang} - ${item.nama_ruang} (${item.kapasitas} orang)`,
          })),
        });

        const aktif = periode.data.find((item) => item.is_aktif);

        setPeriodeFilter(aktif ? String(aktif.id_periode) : "");
      })
      .catch((error) => {
        if (!ignore) {
          setLoadError(error.message);
        }
      });

    return () => {
      ignore = true;
    };
  }, []);

  return (
    <div className="app-stack">
      <PageHeader
        title="Kelas dan Jadwal"
        description="Buat kelas per periode, tetapkan dosen pengampu, lalu atur hari, jam, dan ruangnya. Ruang dan dosen tidak boleh bentrok pada periode yang sama."
      />

      {loadError && <Alert>{loadError}</Alert>}

      {!options && !loadError && <EmptyState text="Memuat pilihan kelas..." />}

      {options && (
        <KelasJadwalPanel
          key={periodeFilter}
          idPeriode={periodeFilter}
          options={options}
          filterSlot={
            <FormField
              idPrefix="kelas"
              name="filter_periode"
              label="Tampilkan periode"
              type="select"
              value={periodeFilter}
              onChange={(event) => setPeriodeFilter(event.target.value)}
              options={[{ value: "", label: "Semua periode" }, ...options.periode]}
            />
          }
        />
      )}
    </div>
  );
}

export default KelasJadwalPage;
