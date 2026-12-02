import { useEffect, useState } from "react";
import { listMahasiswaRequest } from "../../api/mahasiswa";
import { listPeriodeRequest } from "../../api/periode";
import Alert from "../../components/ui/Alert";
import EmptyState from "../../components/ui/EmptyState";
import FormField from "../../components/ui/FormField";
import PageHeader from "../../components/ui/PageHeader";
import TagihanPanel from "./tagihan/TagihanPanel";

const STATUS_OPTIONS = [
  { value: "", label: "Semua status" },
  { value: "BELUM_LUNAS", label: "Belum lunas" },
  { value: "LUNAS", label: "Lunas" },
  { value: "BATAL", label: "Batal" },
];

const JENIS_FILTER_OPTIONS = [
  { value: "", label: "Semua jenis" },
  { value: "REGISTRASI", label: "Registrasi" },
  { value: "PELUNASAN", label: "Pelunasan" },
];

const EMPTY_FILTERS = { id_periode: "", status: "", jenis: "", q: "" };

/**
 * Halaman Tagihan (endpoint /api/admin/tagihan).
 * Admin menerbitkan tagihan per mahasiswa dan periode. Rincian dapat diisi otomatis dari biaya prodi
 * lalu diubah, dan total selalu dihitung server dari jumlah rincian (BR-06). Dari halaman ini admin
 * juga menerbitkan virtual account, mencatat pembayaran bank, dan membatalkan tagihan yang belum lunas.
 */
function TagihanPage() {
  const [options, setOptions] = useState(null);
  const [loadError, setLoadError] = useState("");
  const [filters, setFilters] = useState(EMPTY_FILTERS);
  const [draftSearch, setDraftSearch] = useState("");

  useEffect(() => {
    let ignore = false;

    Promise.all([listMahasiswaRequest(), listPeriodeRequest()])
      .then(([mahasiswa, periode]) => {
        if (ignore) {
          return;
        }

        const aktif = periode.data.find((item) => item.is_aktif);

        setOptions({
          mahasiswa: mahasiswa.data
            .filter((item) => ["AKTIF", "CUTI"].includes(item.status_akademik))
            .map((item) => ({
              value: item.nim,
              label: `${item.nim} - ${item.nama}`,
            })),
          periode: periode.data.map((item) => ({
            value: String(item.id_periode),
            label: `${item.tahun_ajaran} ${item.tipe_semester}${item.is_aktif ? " (aktif)" : ""}`,
          })),
          defaultPeriode: aktif ? String(aktif.id_periode) : "",
        });

        setFilters((current) => ({
          ...current,
          id_periode: aktif ? String(aktif.id_periode) : "",
        }));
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

  function changeFilter(event) {
    setFilters((current) => ({
      ...current,
      [event.target.name]: event.target.value,
    }));
  }

  function submitSearch(event) {
    event.preventDefault();
    setFilters((current) => ({ ...current, q: draftSearch.trim() }));
  }

  return (
    <div className="app-stack">
      <PageHeader
        title="Tagihan"
        description="Terbitkan tagihan registrasi dan pelunasan, buat virtual account, catat pembayaran dari bank, dan batalkan tagihan yang keliru."
      />

      {loadError && <Alert>{loadError}</Alert>}

      {!options && !loadError && <EmptyState text="Memuat data tagihan..." />}

      {options && (
        <TagihanPanel
          key={`${filters.id_periode}|${filters.status}|${filters.jenis}|${filters.q}`}
          filters={filters}
          defaultPeriode={options.defaultPeriode}
          mahasiswaOptions={options.mahasiswa}
          periodeOptions={options.periode}
          filterSlot={
            <form
              className="app-card tagihan-filter-form"
              onSubmit={submitSearch}
              role="search"
            >
              <FormField
                idPrefix="tagihan-filter"
                name="id_periode"
                label="Periode"
                type="select"
                value={filters.id_periode}
                onChange={changeFilter}
                options={[
                  { value: "", label: "Semua periode" },
                  ...options.periode,
                ]}
              />
              <FormField
                idPrefix="tagihan-filter"
                name="status"
                label="Status"
                type="select"
                value={filters.status}
                onChange={changeFilter}
                options={STATUS_OPTIONS}
              />
              <FormField
                idPrefix="tagihan-filter"
                name="jenis"
                label="Jenis"
                type="select"
                value={filters.jenis}
                onChange={changeFilter}
                options={JENIS_FILTER_OPTIONS}
              />
              <FormField
                idPrefix="tagihan-filter"
                name="q"
                label="Cari nama atau NIM"
                type="search"
                value={draftSearch}
                onChange={(event) => setDraftSearch(event.target.value)}
              />
              <div className="app-form-actions">
                <button type="submit" className="app-button app-button--ghost">
                  Cari
                </button>
              </div>
            </form>
          }
        />
      )}
    </div>
  );
}

export default TagihanPage;
