import { useState } from "react";
import { usulanTagihanRequest } from "../../../api/tagihan";
import Alert from "../../../components/ui/Alert";
import FormField from "../../../components/ui/FormField";
import "./Tagihan.css";
import { EMPTY_RINCIAN, JENIS_OPTIONS } from "./konstanta";
import { formatRupiah, totalRincian } from "./format";

/**
 * Isi formulir tagihan: mahasiswa, periode, jenis, jatuh tempo, dan baris rincian biaya.
 * Tombol "Isi dari biaya prodi" mengambil usulan rincian dari server, lalu admin bebas mengubahnya.
 * Total yang tampil hanya pratinjau, server selalu menghitung total dari jumlah rincian (BR-06).
 */
function TagihanForm({ crud, isEditing, mahasiswaOptions, periodeOptions }) {
  const { values, fieldErrors, handleChange, setFieldValue } = crud;
  const [usulanState, setUsulanState] = useState({
    isLoading: false,
    error: "",
    catatan: [],
  });

  function changeRow(index, name, value) {
    setFieldValue(
      "detail",
      values.detail.map((row, rowIndex) =>
        rowIndex === index ? { ...row, [name]: value } : row,
      ),
    );
  }

  async function isiDariBiayaProdi() {
    if (!values.nim || !values.id_periode || !values.jenis) {
      setUsulanState({
        isLoading: false,
        error: "Pilih mahasiswa, periode, dan jenis tagihan terlebih dahulu.",
        catatan: [],
      });

      return;
    }

    setUsulanState({ isLoading: true, error: "", catatan: [] });

    try {
      const response = await usulanTagihanRequest({
        nim: values.nim,
        id_periode: values.id_periode,
        jenis: values.jenis,
      });

      if (response.data.detail.length > 0) {
        setFieldValue(
          "detail",
          response.data.detail.map((row) => ({
            nama_komponen: row.nama_komponen,
            nominal: String(row.nominal),
          })),
        );
      }

      setUsulanState({
        isLoading: false,
        error: "",
        catatan: response.data.catatan,
      });
    } catch (error) {
      setUsulanState({
        isLoading: false,
        error: error.message,
        catatan: [],
      });
    }
  }

  const detailError = fieldErrors.detail?.[0];

  return (
    <>
      <FormField
        idPrefix="tagihan"
        name="nim"
        label="Mahasiswa"
        type="select"
        options={[{ value: "", label: "Pilih mahasiswa" }, ...mahasiswaOptions]}
        value={values.nim}
        errors={fieldErrors.nim}
        onChange={handleChange}
        disabled={isEditing}
      />
      <FormField
        idPrefix="tagihan"
        name="id_periode"
        label="Periode akademik"
        type="select"
        options={[{ value: "", label: "Pilih periode" }, ...periodeOptions]}
        value={values.id_periode}
        errors={fieldErrors.id_periode}
        onChange={handleChange}
        disabled={isEditing}
      />
      <FormField
        idPrefix="tagihan"
        name="jenis"
        label="Jenis tagihan"
        type="select"
        options={JENIS_OPTIONS}
        value={values.jenis}
        errors={fieldErrors.jenis}
        onChange={handleChange}
        disabled={isEditing}
        hint={
          isEditing
            ? "Mahasiswa, periode, dan jenis tidak dapat diubah. Batalkan tagihan ini lalu terbitkan yang baru jika salah."
            : "Registrasi untuk biaya awal semester, pelunasan untuk uang kuliah per SKS."
        }
      />
      <FormField
        idPrefix="tagihan"
        name="jatuh_tempo"
        label="Jatuh tempo"
        type="date"
        value={values.jatuh_tempo}
        errors={fieldErrors.jatuh_tempo}
        onChange={handleChange}
        hint="Boleh dikosongkan."
      />

      <section className="tagihan-form-section">
        <h3>Rincian biaya</h3>

        {!isEditing && (
          <div className="tagihan-usulan">
            <button
              type="button"
              className="app-button app-button--small app-button--ghost"
              onClick={isiDariBiayaProdi}
              disabled={usulanState.isLoading}
            >
              {usulanState.isLoading ? "Memuat..." : "Isi dari biaya prodi"}
            </button>
            <span className="app-field-hint">
              Registrasi memakai biaya registrasi dan BPP prodi. Pelunasan
              memakai SKS pada KRS yang sudah disetujui.
            </span>
          </div>
        )}

        {usulanState.error && <Alert>{usulanState.error}</Alert>}
        {usulanState.catatan.map((catatan) => (
          <Alert key={catatan} type="warning">
            {catatan}
          </Alert>
        ))}

        {values.detail.map((row, index) => (
          <div className="tagihan-form-row" key={index}>
            <FormField
              idPrefix="tagihan"
              name={`detail.${index}.nama_komponen`}
              label="Nama komponen"
              value={row.nama_komponen}
              errors={fieldErrors[`detail.${index}.nama_komponen`]}
              onChange={(event) =>
                changeRow(index, "nama_komponen", event.target.value)
              }
              maxLength={100}
              placeholder="Contoh: BPP"
            />
            <FormField
              idPrefix="tagihan"
              name={`detail.${index}.nominal`}
              label="Nominal (Rp)"
              type="number"
              min={1}
              step="any"
              value={row.nominal}
              errors={fieldErrors[`detail.${index}.nominal`]}
              onChange={(event) =>
                changeRow(index, "nominal", event.target.value)
              }
            />
            <button
              type="button"
              className="app-button app-button--small app-button--danger tagihan-form-row-action"
              onClick={() =>
                setFieldValue(
                  "detail",
                  values.detail.filter((_, rowIndex) => rowIndex !== index),
                )
              }
              disabled={values.detail.length === 1}
            >
              Hapus
            </button>
          </div>
        ))}

        {detailError && <p className="app-field-error">{detailError}</p>}

        <div className="tagihan-form-footer">
          <button
            type="button"
            className="app-button app-button--small"
            onClick={() =>
              setFieldValue("detail", [...values.detail, { ...EMPTY_RINCIAN }])
            }
            disabled={values.detail.length >= 20}
          >
            Tambah komponen
          </button>
          <strong className="tagihan-total">
            Total: {formatRupiah(totalRincian(values.detail))}
          </strong>
        </div>
      </section>
    </>
  );
}

export default TagihanForm;
