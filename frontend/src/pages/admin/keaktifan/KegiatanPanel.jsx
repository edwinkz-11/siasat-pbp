import { useEffect, useState } from "react";
import { listMahasiswaRequest } from "../../../api/mahasiswa";
import { listKategoriKeaktifanRequest } from "../../../api/kategori-keaktifan";
import {
  createKeaktifanRequest,
  deleteKeaktifanRequest,
  listKeaktifanRequest,
  updateKeaktifanRequest,
} from "../../../api/keaktifan";
import Alert from "../../../components/ui/Alert";
import ConfirmableActions from "../../../components/ui/ConfirmableActions";
import DataTable from "../../../components/ui/DataTable";
import EmptyState from "../../../components/ui/EmptyState";
import FormCard from "../../../components/ui/FormCard";
import FormField from "../../../components/ui/FormField";
import useCrudPage from "../../../hooks/useCrudPage";
import { formatTanggal } from "../tagihan/format";

const EMPTY_VALUES = {
  nim: "",
  id_kategori: "",
  nama_kegiatan: "",
  tanggal_kegiatan: "",
  poin: "10",
  keterangan: "",
};

function toFormValues(kegiatan) {
  return {
    nim: kegiatan.nim,
    id_kategori: String(kegiatan.id_kategori),
    nama_kegiatan: kegiatan.nama_kegiatan,
    tanggal_kegiatan: kegiatan.tanggal_kegiatan,
    poin: String(kegiatan.poin),
    keterangan: kegiatan.keterangan ?? "",
  };
}

function today() {
  const now = new Date();
  const month = String(now.getMonth() + 1).padStart(2, "0");
  const day = String(now.getDate()).padStart(2, "0");

  return `${now.getFullYear()}-${month}-${day}`;
}

function validate(values) {
  const errors = {};
  const poin = Number(values.poin);

  if (!values.nim) {
    errors.nim = ["Mahasiswa wajib dipilih."];
  }

  if (!values.id_kategori) {
    errors.id_kategori = ["Kategori wajib dipilih."];
  }

  if (!values.nama_kegiatan.trim()) {
    errors.nama_kegiatan = ["Nama kegiatan wajib diisi."];
  }

  if (!values.tanggal_kegiatan) {
    errors.tanggal_kegiatan = ["Tanggal kegiatan wajib diisi."];
  } else if (values.tanggal_kegiatan > today()) {
    errors.tanggal_kegiatan = ["Tanggal kegiatan tidak boleh di masa depan."];
  }

  if (values.poin === "" || !Number.isInteger(poin) || poin < 1 || poin > 100) {
    errors.poin = ["Poin harus bilangan bulat 1 sampai 100."];
  }

  return errors;
}

/**
 * Daftar kegiatan sesuai filter dan formulirnya. Dipasang ulang lewat `key` setiap filter berganti.
 */
function KegiatanList({ filters, mahasiswaOptions, kategoriOptions, filterSlot }) {
  const [listRequest] = useState(() => () => listKeaktifanRequest(filters));

  const crud = useCrudPage({
    listRequest,
    createRequest: createKeaktifanRequest,
    updateRequest: updateKeaktifanRequest,
    idKey: "id_keaktifan",
    emptyValues: EMPTY_VALUES,
    toFormValues,
    validate,
  });

  const isEditing = crud.form?.mode === "edit";
  const totalPoin = (crud.items ?? []).reduce(
    (total, item) => total + item.poin,
    0,
  );

  const columns = [
    {
      key: "mahasiswa",
      label: "Mahasiswa",
      render: (kegiatan) => (
        <>
          <strong>{kegiatan.nama}</strong>
          <span className="app-table-sub">{kegiatan.nim}</span>
        </>
      ),
    },
    {
      key: "kegiatan",
      label: "Kegiatan",
      render: (kegiatan) => (
        <>
          <strong>{kegiatan.nama_kegiatan}</strong>
          {kegiatan.keterangan && (
            <span className="app-table-sub">{kegiatan.keterangan}</span>
          )}
        </>
      ),
    },
    { key: "nama_kategori", label: "Kategori" },
    {
      key: "tanggal_kegiatan",
      label: "Tanggal",
      render: (kegiatan) => formatTanggal(kegiatan.tanggal_kegiatan),
    },
    { key: "poin", label: "Poin", align: "right" },
    {
      key: "aksi",
      label: "Aksi",
      render: (kegiatan) => (
        <ConfirmableActions
          disabled={crud.isBusy}
          actions={[
            {
              key: "edit",
              label: "Ubah",
              onClick: () => crud.openEditForm(kegiatan),
            },
            {
              key: "delete",
              label: "Hapus",
              danger: true,
              confirm: "Hapus kegiatan ini?",
              onClick: () =>
                crud.runAction(() =>
                  deleteKeaktifanRequest(kegiatan.id_keaktifan),
                ),
            },
          ]}
        />
      ),
    },
  ];

  return (
    <div className="app-stack">
      <div className="app-toolbar">
        <button
          type="button"
          className="app-button"
          onClick={crud.openCreateForm}
          disabled={crud.form !== null}
        >
          Tambah kegiatan
        </button>
      </div>

      {filterSlot}

      {crud.alert && <Alert type={crud.alert.type}>{crud.alert.message}</Alert>}

      {crud.form && (
        <FormCard
          title={isEditing ? "Ubah kegiatan" : "Tambah kegiatan"}
          submitLabel="Simpan kegiatan"
          isSubmitting={crud.isSubmitting}
          onSubmit={crud.handleSubmit}
          onCancel={crud.closeForm}
        >
          <FormField
            idPrefix="kegiatan"
            name="nim"
            label="Mahasiswa"
            type="select"
            options={[
              { value: "", label: "Pilih mahasiswa" },
              ...mahasiswaOptions,
            ]}
            value={crud.values.nim}
            errors={crud.fieldErrors.nim}
            onChange={crud.handleChange}
            disabled={isEditing}
            hint={
              isEditing
                ? "Mahasiswa tidak dapat diubah. Hapus kegiatan ini lalu catat ulang jika salah orang."
                : undefined
            }
          />
          <FormField
            idPrefix="kegiatan"
            name="id_kategori"
            label="Kategori"
            type="select"
            options={[
              { value: "", label: "Pilih kategori" },
              ...kategoriOptions,
            ]}
            value={crud.values.id_kategori}
            errors={crud.fieldErrors.id_kategori}
            onChange={crud.handleChange}
          />
          <FormField
            idPrefix="kegiatan"
            name="nama_kegiatan"
            label="Nama kegiatan"
            maxLength={150}
            value={crud.values.nama_kegiatan}
            errors={crud.fieldErrors.nama_kegiatan}
            onChange={crud.handleChange}
          />
          <FormField
            idPrefix="kegiatan"
            name="tanggal_kegiatan"
            label="Tanggal kegiatan"
            type="date"
            max={today()}
            value={crud.values.tanggal_kegiatan}
            errors={crud.fieldErrors.tanggal_kegiatan}
            onChange={crud.handleChange}
          />
          <FormField
            idPrefix="kegiatan"
            name="poin"
            label="Poin"
            type="number"
            min={1}
            max={100}
            step={1}
            value={crud.values.poin}
            errors={crud.fieldErrors.poin}
            onChange={crud.handleChange}
            hint="Bilangan bulat 1 sampai 100."
          />
          <FormField
            idPrefix="kegiatan"
            name="keterangan"
            label="Keterangan"
            maxLength={255}
            value={crud.values.keterangan}
            errors={crud.fieldErrors.keterangan}
            onChange={crud.handleChange}
            hint="Boleh dikosongkan."
          />
        </FormCard>
      )}

      {crud.isLoading && <EmptyState text="Memuat data kegiatan..." />}

      {crud.loadError && <Alert>{crud.loadError}</Alert>}

      {crud.items?.length === 0 && (
        <EmptyState
          icon="activity"
          title="Belum ada kegiatan"
          text="Tidak ada kegiatan yang cocok dengan filter ini. Klik Tambah kegiatan untuk mencatat yang pertama."
        />
      )}

      {crud.items?.length > 0 && (
        <>
          <p className="app-table-sub" data-testid="total-poin">
            {crud.items.length} kegiatan, total {totalPoin} poin
          </p>
          <DataTable
            columns={columns}
            rows={crud.items}
            getRowKey={(kegiatan) => kegiatan.id_keaktifan}
            minWidth={820}
          />
        </>
      )}
    </div>
  );
}

/**
 * Tab Kegiatan Mahasiswa pada halaman Keaktifan (endpoint /api/admin/keaktifan).
 * Panel memuat pilihan mahasiswa dan kategori setiap dibuka, supaya kategori baru langsung tersedia.
 */
function KegiatanPanel() {
  const [options, setOptions] = useState(null);
  const [loadError, setLoadError] = useState("");
  const [filters, setFilters] = useState({ id_kategori: "", q: "" });
  const [draftSearch, setDraftSearch] = useState("");

  useEffect(() => {
    let ignore = false;

    Promise.all([listMahasiswaRequest(), listKategoriKeaktifanRequest()])
      .then(([mahasiswa, kategori]) => {
        if (ignore) {
          return;
        }

        setOptions({
          mahasiswa: mahasiswa.data.map((item) => ({
            value: item.nim,
            label: `${item.nim} - ${item.nama}`,
          })),
          kategori: kategori.data.map((item) => ({
            value: String(item.id_kategori),
            label: item.nama_kategori,
          })),
        });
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

  if (loadError) {
    return <Alert>{loadError}</Alert>;
  }

  if (!options) {
    return <EmptyState text="Memuat pilihan kegiatan..." />;
  }

  return (
    <KegiatanList
      key={`${filters.id_kategori}|${filters.q}`}
      filters={filters}
      mahasiswaOptions={options.mahasiswa}
      kategoriOptions={options.kategori}
      filterSlot={
        <form
          className="app-card app-filter-form"
          role="search"
          onSubmit={(event) => {
            event.preventDefault();
            setFilters((current) => ({ ...current, q: draftSearch.trim() }));
          }}
        >
          <FormField
            idPrefix="kegiatan-filter"
            name="id_kategori"
            label="Kategori"
            type="select"
            value={filters.id_kategori}
            onChange={(event) =>
              setFilters((current) => ({
                ...current,
                id_kategori: event.target.value,
              }))
            }
            options={[{ value: "", label: "Semua kategori" }, ...options.kategori]}
          />
          <FormField
            idPrefix="kegiatan-filter"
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
  );
}

export default KegiatanPanel;
