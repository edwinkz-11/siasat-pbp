import { useEffect, useState } from "react";
import { listFakultasRequest } from "../../../api/fakultas";
import {
  createProdiRequest,
  deleteProdiRequest,
  listProdiRequest,
  updateProdiRequest,
} from "../../../api/prodi";
import Alert from "../../../components/ui/Alert";
import ConfirmableActions from "../../../components/ui/ConfirmableActions";
import DataTable from "../../../components/ui/DataTable";
import EmptyState from "../../../components/ui/EmptyState";
import FormCard from "../../../components/ui/FormCard";
import FormField from "../../../components/ui/FormField";
import useCrudPage from "../../../hooks/useCrudPage";

const JENJANG_OPTIONS = ["D3", "D4", "S1", "S2", "S3"].map((value) => ({
  value,
  label: value,
}));

const EMPTY_VALUES = {
  id_fakultas: "",
  kode_prodi: "",
  nama_prodi: "",
  jenjang: "S1",
  sks_min_lulus: "144",
  biaya_registrasi: "0",
  biaya_bpp: "0",
  biaya_per_sks: "0",
};

const BIAYA_FIELDS = [
  { name: "biaya_registrasi", label: "Biaya registrasi" },
  { name: "biaya_bpp", label: "Biaya BPP" },
  { name: "biaya_per_sks", label: "Biaya per SKS" },
];

const MAX_BIAYA = 9999999999.99;

const rupiah = new Intl.NumberFormat("id-ID", {
  style: "currency",
  currency: "IDR",
  minimumFractionDigits: 0,
  maximumFractionDigits: 2,
});

function toFormValues(prodi) {
  return {
    id_fakultas: String(prodi.id_fakultas),
    kode_prodi: prodi.kode_prodi,
    nama_prodi: prodi.nama_prodi,
    jenjang: prodi.jenjang,
    sks_min_lulus: String(prodi.sks_min_lulus),
    biaya_registrasi: prodi.biaya_registrasi,
    biaya_bpp: prodi.biaya_bpp,
    biaya_per_sks: prodi.biaya_per_sks,
  };
}

function validate(values) {
  const errors = {};

  if (!values.id_fakultas) {
    errors.id_fakultas = ["Fakultas wajib dipilih."];
  }

  if (!values.kode_prodi.trim()) {
    errors.kode_prodi = ["Kode program studi wajib diisi."];
  } else if (!/^[A-Za-z0-9]+$/.test(values.kode_prodi.trim())) {
    errors.kode_prodi = [
      "Kode program studi hanya boleh berisi huruf dan angka tanpa spasi.",
    ];
  }

  if (!values.nama_prodi.trim()) {
    errors.nama_prodi = ["Nama program studi wajib diisi."];
  }

  const sks = Number(values.sks_min_lulus);

  if (!values.sks_min_lulus || !Number.isInteger(sks) || sks < 1 || sks > 400) {
    errors.sks_min_lulus = ["SKS minimal lulus harus bilangan bulat 1 sampai 400."];
  }

  BIAYA_FIELDS.forEach(({ name, label }) => {
    const value = values[name];

    if (value === "") {
      errors[name] = [`${label} wajib diisi.`];
    } else if (!/^\d+(\.\d{1,2})?$/.test(value)) {
      errors[name] = [
        `${label} harus angka tidak negatif dengan maksimal 2 angka di belakang koma.`,
      ];
    } else if (Number(value) > MAX_BIAYA) {
      errors[name] = [`${label} terlalu besar.`];
    }
  });

  return errors;
}

/**
 * Tab Program Studi pada Data Master (endpoint /api/admin/prodi).
 * Program studi yang dipakai mata kuliah atau mahasiswa tidak dapat dihapus.
 */
function ProdiPanel() {
  const [fakultasOptions, setFakultasOptions] = useState([]);

  const crud = useCrudPage({
    listRequest: listProdiRequest,
    createRequest: createProdiRequest,
    updateRequest: updateProdiRequest,
    idKey: "id_prodi",
    emptyValues: EMPTY_VALUES,
    toFormValues,
    validate,
  });

  useEffect(() => {
    let ignore = false;

    listFakultasRequest()
      .then((response) => {
        if (!ignore) {
          setFakultasOptions(
            response.data.map((fakultas) => ({
              value: String(fakultas.id_fakultas),
              label: `${fakultas.kode_fakultas} - ${fakultas.nama_fakultas}`,
            })),
          );
        }
      })
      .catch(() => {
        if (!ignore) {
          setFakultasOptions([]);
        }
      });

    return () => {
      ignore = true;
    };
  }, []);

  const columns = [
    { key: "kode_prodi", label: "Kode" },
    {
      key: "nama_prodi",
      label: "Program studi",
      render: (prodi) => (
        <>
          <strong>{prodi.nama_prodi}</strong>
          <span className="app-table-sub">
            {prodi.jenjang} - minimal {prodi.sks_min_lulus} SKS
          </span>
        </>
      ),
    },
    {
      key: "fakultas",
      label: "Fakultas",
      render: (prodi) => (
        <>
          {prodi.kode_fakultas}
          <span className="app-table-sub">{prodi.nama_fakultas}</span>
        </>
      ),
    },
    {
      key: "biaya",
      label: "Biaya",
      render: (prodi) => (
        <>
          Registrasi {rupiah.format(prodi.biaya_registrasi)}
          <span className="app-table-sub">
            BPP {rupiah.format(prodi.biaya_bpp)}
          </span>
          <span className="app-table-sub">
            Per SKS {rupiah.format(prodi.biaya_per_sks)}
          </span>
        </>
      ),
    },
    {
      key: "dipakai",
      label: "Dipakai oleh",
      render: (prodi) => (
        <>
          {prodi.jumlah_mahasiswa} mahasiswa
          <span className="app-table-sub">
            {prodi.jumlah_matakuliah} mata kuliah
          </span>
        </>
      ),
    },
    {
      key: "aksi",
      label: "Aksi",
      render: (prodi) => (
        <ConfirmableActions
          disabled={crud.isBusy}
          actions={[
            {
              key: "edit",
              label: "Ubah",
              onClick: () => crud.openEditForm(prodi),
            },
            {
              key: "delete",
              label: "Hapus",
              danger: true,
              confirm: "Hapus program studi ini?",
              onClick: () =>
                crud.runAction(() => deleteProdiRequest(prodi.id_prodi)),
            },
          ]}
        />
      ),
    },
  ];

  const selectableFakultas = [
    { value: "", label: "Pilih fakultas" },
    ...fakultasOptions,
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
          Tambah program studi
        </button>
      </div>

      {crud.alert && <Alert type={crud.alert.type}>{crud.alert.message}</Alert>}

      {crud.form && (
        <FormCard
          title={
            crud.form.mode === "create"
              ? "Tambah program studi"
              : "Ubah program studi"
          }
          submitLabel="Simpan program studi"
          isSubmitting={crud.isSubmitting}
          onSubmit={crud.handleSubmit}
          onCancel={crud.closeForm}
        >
          {[
            {
              name: "id_fakultas",
              label: "Fakultas",
              type: "select",
              options: selectableFakultas,
            },
            {
              name: "kode_prodi",
              label: "Kode program studi",
              placeholder: "672",
              maxLength: 10,
              hint: "Huruf dan angka tanpa spasi, maksimal 10 karakter.",
            },
            {
              name: "nama_prodi",
              label: "Nama program studi",
              placeholder: "Teknik Informatika",
              maxLength: 100,
            },
            {
              name: "jenjang",
              label: "Jenjang",
              type: "select",
              options: JENJANG_OPTIONS,
            },
            {
              name: "sks_min_lulus",
              label: "SKS minimal lulus",
              type: "number",
              min: 1,
              max: 400,
              step: 1,
            },
            ...BIAYA_FIELDS.map((field) => ({
              ...field,
              type: "number",
              min: 0,
              step: "0.01",
              hint:
                field.name === "biaya_registrasi"
                  ? "Dalam rupiah, maksimal 2 angka di belakang koma."
                  : undefined,
            })),
          ].map((field) => (
            <FormField
              key={field.name}
              idPrefix="prodi"
              value={crud.values[field.name]}
              errors={crud.fieldErrors[field.name]}
              onChange={crud.handleChange}
              {...field}
            />
          ))}
        </FormCard>
      )}

      {crud.isLoading && <EmptyState text="Memuat data program studi..." />}

      {crud.loadError && <Alert>{crud.loadError}</Alert>}

      {crud.items?.length === 0 && (
        <EmptyState
          icon="master-data"
          title="Belum ada program studi"
          text="Klik Tambah program studi untuk membuat data pertama."
        />
      )}

      {crud.items?.length > 0 && (
        <DataTable
          columns={columns}
          rows={crud.items}
          getRowKey={(prodi) => prodi.id_prodi}
        />
      )}
    </div>
  );
}

export default ProdiPanel;
