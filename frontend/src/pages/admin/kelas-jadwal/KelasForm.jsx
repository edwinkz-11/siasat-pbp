import FormField from "../../../components/ui/FormField";
import "./KelasForm.css";
import {
  EMPTY_DOSEN,
  EMPTY_JADWAL,
  HARI_OPTIONS,
  PERAN_OPTIONS,
} from "./konstanta";

/**
 * Isi formulir kelas: data kelas, baris dosen pengampu, dan baris jadwal.
 * Nilai dan error dikelola oleh useCrudPage milik halaman, komponen ini hanya menampilkannya.
 */
function KelasForm({
  crud,
  isEditing,
  matakuliahOptions,
  periodeOptions,
  dosenOptions,
  ruangOptions,
}) {
  const { values, fieldErrors, handleChange, setFieldValue } = crud;

  function changeRow(listName, index, name, value) {
    setFieldValue(
      listName,
      values[listName].map((row, rowIndex) =>
        rowIndex === index ? { ...row, [name]: value } : row,
      ),
    );
  }

  function addRow(listName, emptyRow) {
    setFieldValue(listName, [...values[listName], { ...emptyRow }]);
  }

  function removeRow(listName, index) {
    setFieldValue(
      listName,
      values[listName].filter((_, rowIndex) => rowIndex !== index),
    );
  }

  function rowProps(listName, index, name) {
    return {
      idPrefix: "kelas",
      name: `${listName}.${index}.${name}`,
      value: values[listName][index][name],
      errors: fieldErrors[`${listName}.${index}.${name}`],
      onChange: (event) => changeRow(listName, index, name, event.target.value),
    };
  }

  const dosenError = fieldErrors.dosen?.[0];
  const jadwalError = fieldErrors.jadwal?.[0];

  return (
    <>
      <FormField
        idPrefix="kelas"
        name="kode_mk"
        label="Mata kuliah"
        type="select"
        options={[{ value: "", label: "Pilih mata kuliah" }, ...matakuliahOptions]}
        value={values.kode_mk}
        errors={fieldErrors.kode_mk}
        onChange={handleChange}
        disabled={isEditing}
      />
      <FormField
        idPrefix="kelas"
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
        idPrefix="kelas"
        name="kode_kelas"
        label="Kode kelas"
        placeholder="A"
        maxLength={5}
        value={values.kode_kelas}
        errors={fieldErrors.kode_kelas}
        onChange={handleChange}
        disabled={isEditing}
        hint={
          isEditing
            ? "Mata kuliah, periode, dan kode kelas tidak dapat diubah karena dipakai KRS."
            : "Unik untuk setiap mata kuliah dalam satu periode."
        }
      />
      <FormField
        idPrefix="kelas"
        name="kuota"
        label="Kuota"
        type="number"
        min={1}
        max={500}
        step={1}
        value={values.kuota}
        errors={fieldErrors.kuota}
        onChange={handleChange}
      />

      <section className="kelas-form-section">
        <h3>Dosen pengampu</h3>
        {values.dosen.map((row, index) => (
          <div className="kelas-form-row kelas-form-row--dosen" key={index}>
            <FormField
              {...rowProps("dosen", index, "kode_dosen")}
              label="Dosen"
              type="select"
              options={[{ value: "", label: "Pilih dosen" }, ...dosenOptions]}
            />
            <FormField
              {...rowProps("dosen", index, "peran")}
              label="Peran"
              type="select"
              options={PERAN_OPTIONS}
            />
            <button
              type="button"
              className="app-button app-button--small app-button--danger kelas-form-row-action"
              onClick={() => removeRow("dosen", index)}
              disabled={values.dosen.length === 1}
            >
              Hapus
            </button>
          </div>
        ))}
        {dosenError && <p className="app-field-error">{dosenError}</p>}
        <div>
          <button
            type="button"
            className="app-button app-button--small"
            onClick={() => addRow("dosen", { ...EMPTY_DOSEN, peran: "ANGGOTA" })}
          >
            Tambah dosen
          </button>
        </div>
      </section>

      <section className="kelas-form-section">
        <h3>Jadwal</h3>
        {values.jadwal.map((row, index) => (
          <div className="kelas-form-row" key={index}>
            <FormField
              {...rowProps("jadwal", index, "hari")}
              label="Hari"
              type="select"
              options={HARI_OPTIONS}
            />
            <FormField
              {...rowProps("jadwal", index, "jam_mulai")}
              label="Jam mulai"
              type="time"
              errors={undefined}
            />
            <FormField
              {...rowProps("jadwal", index, "jam_selesai")}
              label="Jam selesai"
              type="time"
              errors={fieldErrors[`jadwal.${index}.jam_selesai`]}
            />
            <FormField
              {...rowProps("jadwal", index, "id_ruang")}
              label="Ruang"
              type="select"
              options={[{ value: "", label: "Pilih ruang" }, ...ruangOptions]}
            />
            <button
              type="button"
              className="app-button app-button--small app-button--danger kelas-form-row-action"
              onClick={() => removeRow("jadwal", index)}
              disabled={values.jadwal.length === 1}
            >
              Hapus
            </button>
            {fieldErrors[`jadwal.${index}.jam_mulai`] && (
              <p className="app-field-error kelas-form-row-error">
                {fieldErrors[`jadwal.${index}.jam_mulai`][0]}
              </p>
            )}
          </div>
        ))}
        {jadwalError && <p className="app-field-error">{jadwalError}</p>}
        <div>
          <button
            type="button"
            className="app-button app-button--small"
            onClick={() => addRow("jadwal", EMPTY_JADWAL)}
          >
            Tambah jadwal
          </button>
        </div>
      </section>
    </>
  );
}

export default KelasForm;
