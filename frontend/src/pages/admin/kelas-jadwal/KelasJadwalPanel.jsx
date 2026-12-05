import { useState } from "react";
import {
  createKelasRequest,
  deleteKelasRequest,
  listKelasRequest,
  updateKelasRequest,
} from "../../../api/kelas";
import Alert from "../../../components/ui/Alert";
import ConfirmableActions from "../../../components/ui/ConfirmableActions";
import DataTable from "../../../components/ui/DataTable";
import EmptyState from "../../../components/ui/EmptyState";
import FormCard from "../../../components/ui/FormCard";
import StatusBadge from "../../../components/ui/StatusBadge";
import useCrudPage from "../../../hooks/useCrudPage";
import KelasForm from "./KelasForm";
import { EMPTY_DOSEN, EMPTY_JADWAL } from "./konstanta";

const EMPTY_VALUES = {
  kode_mk: "",
  id_periode: "",
  kode_kelas: "",
  kuota: "30",
  dosen: [EMPTY_DOSEN],
  jadwal: [EMPTY_JADWAL],
};

function toFormValues(kelas) {
  return {
    kode_mk: kelas.kode_mk,
    id_periode: String(kelas.id_periode),
    kode_kelas: kelas.kode_kelas,
    kuota: String(kelas.kuota),
    dosen: kelas.dosen.map((dosen) => ({
      kode_dosen: dosen.kode_dosen,
      peran: dosen.peran,
    })),
    jadwal: kelas.jadwal.map((jadwal) => ({
      id_ruang: String(jadwal.id_ruang),
      hari: String(jadwal.hari),
      jam_mulai: jadwal.jam_mulai,
      jam_selesai: jadwal.jam_selesai,
    })),
  };
}

function validate(values) {
  const errors = {};
  const kuota = Number(values.kuota);

  if (!values.kode_mk) {
    errors.kode_mk = ["Mata kuliah wajib dipilih."];
  }

  if (!values.id_periode) {
    errors.id_periode = ["Periode wajib dipilih."];
  }

  if (!values.kode_kelas.trim()) {
    errors.kode_kelas = ["Kode kelas wajib diisi."];
  } else if (!/^[A-Za-z0-9]+$/.test(values.kode_kelas.trim())) {
    errors.kode_kelas = [
      "Kode kelas hanya boleh berisi huruf dan angka tanpa spasi.",
    ];
  }

  if (values.kuota === "" || !Number.isInteger(kuota) || kuota < 1 || kuota > 500) {
    errors.kuota = ["Kuota harus bilangan bulat 1 sampai 500."];
  }

  const kodeDosen = new Set();

  values.dosen.forEach((row, index) => {
    if (!row.kode_dosen) {
      errors[`dosen.${index}.kode_dosen`] = ["Dosen wajib dipilih."];
    } else if (kodeDosen.has(row.kode_dosen)) {
      errors[`dosen.${index}.kode_dosen`] = [
        "Dosen yang sama tidak boleh dipilih dua kali.",
      ];
    }

    kodeDosen.add(row.kode_dosen);
  });

  if (
    !Object.keys(errors).some((key) => key.startsWith("dosen.")) &&
    values.dosen.filter((row) => row.peran === "KOORDINATOR").length !== 1
  ) {
    errors.dosen = ["Kelas harus memiliki tepat satu dosen koordinator."];
  }

  values.jadwal.forEach((row, index) => {
    if (!row.id_ruang) {
      errors[`jadwal.${index}.id_ruang`] = ["Ruang wajib dipilih."];
    }

    if (!row.jam_mulai) {
      errors[`jadwal.${index}.jam_mulai`] = ["Jam mulai wajib diisi."];
    } else if (!row.jam_selesai) {
      errors[`jadwal.${index}.jam_selesai`] = ["Jam selesai wajib diisi."];
    } else if (row.jam_selesai <= row.jam_mulai) {
      errors[`jadwal.${index}.jam_selesai`] = [
        "Jam selesai harus setelah jam mulai.",
      ];
    }
  });

  return errors;
}

/**
 * Daftar kelas untuk satu periode (atau semua periode bila `idPeriode` kosong) beserta formulirnya.
 * Panel ini dipasang ulang lewat `key` setiap filter periode berganti, sehingga daftar dimuat ulang.
 * `filterSlot` adalah tempat pilihan periode di toolbar.
 */
function KelasJadwalPanel({ idPeriode, options, filterSlot }) {
  const [listRequest] = useState(() => () => listKelasRequest(idPeriode));

  const crud = useCrudPage({
    listRequest,
    createRequest: createKelasRequest,
    updateRequest: updateKelasRequest,
    idKey: "id_kelas",
    emptyValues: EMPTY_VALUES,
    toFormValues,
    validate,
  });

  const isEditing = crud.form?.mode === "edit";
  const bentrok = crud.fieldErrors.bentrok_mahasiswa;

  // Persetujuan hanya berlaku untuk jadwal yang diperingatkan, jadi dibatalkan bila jadwal diubah.
  const formCrud = {
    ...crud,
    setFieldValue(name, value) {
      crud.setFieldValue(name, value);

      if (name === "jadwal") {
        crud.setFieldValue("konfirmasi_bentrok", "");
        crud.setFieldValue("bentrok_mahasiswa", undefined);
      }
    },
  };

  const semuaKolom = [
    {
      key: "kelas",
      label: "Kelas",
      render: (kelas) => (
        <>
          <strong>
            {kelas.kode_mk} - {kelas.kode_kelas}
          </strong>
          <span className="app-table-sub">
            {kelas.nama_mk} ({kelas.sks} SKS)
          </span>
        </>
      ),
    },
    {
      key: "periode",
      label: "Periode",
      render: (kelas) => (
        <>
          {kelas.tahun_ajaran} {kelas.tipe_semester}
          {kelas.periode_aktif && <StatusBadge status="AKTIF" />}
        </>
      ),
    },
    {
      key: "dosen",
      label: "Dosen",
      render: (kelas) =>
        kelas.dosen.map((dosen) => (
          <div className="app-nowrap" key={dosen.kode_dosen}>
            {dosen.nama_dosen}
            {/* Penanda hanya perlu bila ada lebih dari satu pengampu. */}
            {kelas.dosen.length > 1 && dosen.peran === "KOORDINATOR" && (
              <span className="app-table-sub">Koordinator</span>
            )}
          </div>
        )),
    },
    {
      key: "jadwal",
      label: "Jadwal",
      render: (kelas) =>
        kelas.jadwal.map((jadwal) => (
          <div className="app-nowrap" key={jadwal.id_jadwal}>
            {jadwal.hari_nama} {jadwal.jam_mulai}-{jadwal.jam_selesai},{" "}
            {jadwal.kode_ruang}
          </div>
        )),
    },
    {
      key: "peserta",
      label: "Peserta",
      align: "right",
      render: (kelas) => `${kelas.jumlah_peserta} / ${kelas.kuota}`,
    },
    {
      key: "aksi",
      label: "Aksi",
      render: (kelas) => (
        <ConfirmableActions
          disabled={crud.isBusy}
          actions={[
            {
              key: "edit",
              label: "Ubah",
              onClick: () => crud.openEditForm(kelas),
            },
            {
              key: "delete",
              label: "Hapus",
              danger: true,
              confirm: "Hapus kelas ini?",
              onClick: () =>
                crud.runAction(() => deleteKelasRequest(kelas.id_kelas)),
            },
          ]}
        />
      ),
    },
  ];

  // Saat satu periode dipilih, nilainya sama di setiap baris dan sudah terbaca di pilihan.
  const columns = semuaKolom.filter(
    (column) => column.key !== "periode" || !idPeriode,
  );

  return (
    <div className="app-stack">
      <div className="app-toolbar">
        <button
          type="button"
          className="app-button"
          onClick={crud.openCreateForm}
          disabled={crud.form !== null}
        >
          Tambah kelas
        </button>
        {filterSlot}
      </div>

      {crud.alert && <Alert type={crud.alert.type}>{crud.alert.message}</Alert>}

      {crud.form && (
        <FormCard
          title={isEditing ? "Ubah kelas" : "Tambah kelas"}
          submitLabel="Simpan kelas"
          isSubmitting={crud.isSubmitting}
          onSubmit={crud.handleSubmit}
          onCancel={crud.closeForm}
        >
          <KelasForm
            crud={formCrud}
            isEditing={isEditing}
            matakuliahOptions={options.matakuliah}
            periodeOptions={options.periode}
            dosenOptions={options.dosen}
            ruangOptions={options.ruang}
          />

          {bentrok && (
            <Alert>
              <strong>Perubahan ini membuat jadwal mahasiswa bentrok:</strong>
              <ul>
                {bentrok.map((pesan) => (
                  <li key={pesan}>{pesan}</li>
                ))}
              </ul>
              <label>
                <input
                  type="checkbox"
                  checked={crud.values.konfirmasi_bentrok === 1}
                  onChange={(event) =>
                    // Lewat crud.values saja, supaya daftar di atas tetap terlihat.
                    crud.handleChange({
                      target: {
                        name: "konfirmasi_bentrok",
                        value: event.target.checked ? 1 : "",
                      },
                    })
                  }
                />{" "}
                Saya sudah membaca daftar ini, simpan tetap.
              </label>
            </Alert>
          )}
        </FormCard>
      )}

      {crud.isLoading && <EmptyState text="Memuat data kelas..." />}

      {crud.loadError && <Alert>{crud.loadError}</Alert>}

      {crud.items?.length === 0 && (
        <EmptyState
          icon="classroom"
          title="Belum ada kelas"
          text="Tidak ada kelas pada periode ini. Klik Tambah kelas untuk membuat yang pertama."
        />
      )}

      {crud.items?.length > 0 && (
        <DataTable
          columns={columns}
          rows={crud.items}
          getRowKey={(kelas) => kelas.id_kelas}
        />
      )}
    </div>
  );
}

export default KelasJadwalPanel;
