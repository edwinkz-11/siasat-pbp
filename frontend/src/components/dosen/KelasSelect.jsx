import "../../pages/dosen/DosenPages.css";

/**
 * Pilihan kelas yang diampu dosen. Dipakai di halaman Presensi dan Input Nilai.
 */
function KelasSelect({ kelas, value, onChange, id = "dosen-kelas" }) {
  return (
    <div className="dsn-filter">
      <label htmlFor={id} className="dsn-label">
        Kelas
      </label>
      <select
        id={id}
        className="dsn-select"
        value={value ?? ""}
        onChange={(event) => onChange(Number(event.target.value))}
        disabled={kelas.length === 0}
      >
        {kelas.map((item) => (
          <option key={item.id_kelas} value={item.id_kelas}>
            {item.kode_mk} - {item.nama_mk} (Kelas {item.kode_kelas})
          </option>
        ))}
      </select>
    </div>
  );
}

export default KelasSelect;
