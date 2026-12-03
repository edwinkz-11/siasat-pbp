import "./MahasiswaPageShell.css";

function formatPeriodeLabel(periode) {
  if (!periode) {
    return null;
  }

  const semester =
    periode.tipe_semester.charAt(0) +
    periode.tipe_semester.slice(1).toLowerCase();

  return `${semester} ${periode.tahun_ajaran}`;
}

/**
 * Kerangka bersama halaman mahasiswa: banner identitas di atas, area konten, dan footer UKSW.
 */
function MahasiswaPageShell({ summary, children }) {
  const periodeLabel = formatPeriodeLabel(summary?.periode_aktif);
  const semesterLine = [
    summary?.semester_ke != null ? `Semester ${summary.semester_ke}` : null,
    periodeLabel,
  ]
    .filter(Boolean)
    .join(" · ");

  return (
    <div className="mhs-home">
      {summary && (
        <section className="mhs-banner" aria-label="Ringkasan mahasiswa">
          <div className="mhs-banner-inner">
            <p className="mhs-banner-identity">
              <strong>
                {summary.nim} – {summary.nama}
              </strong>{" "}
              <span className="mhs-banner-faculty">
                ({summary.nama_fakultas} - {summary.nama_prodi})
              </span>
            </p>
            <p className="mhs-banner-meta">
              {semesterLine || "Belum ada periode akademik aktif"}
            </p>
            <p className="mhs-banner-meta">
              Beban SKS maksimal:{" "}
              <strong>
                {summary.beban_sks_maks != null ? summary.beban_sks_maks : "-"}
              </strong>
              {summary.beban_sks_maks != null ? " sks" : ""}
            </p>
          </div>
        </section>
      )}

      <div className="mhs-body">{children}</div>

      <footer className="mhs-footer">
        <img
          src="/uksw-logo.png"
          alt="Lambang Universitas Kristen Satya Wacana"
          width="24"
          height="24"
        />
        <strong className="mhs-footer-brand">
          Universitas Kristen Satya Wacana
        </strong>
        <span className="mhs-footer-note">
          SIASAT versi tugas kuliah. Bukan sistem resmi universitas.
        </span>
      </footer>
    </div>
  );
}

export default MahasiswaPageShell;

