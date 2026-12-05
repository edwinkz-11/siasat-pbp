import PageHeader from "../../components/ui/PageHeader";
import "./DosenPages.css";

const LANGKAH = [
  {
    judul: "Home",
    isi: "Menampilkan ringkasan akun Anda sebagai dosen: kode dosen, NIDN, nama, dan data akun.",
  },
  {
    judul: "Kelas Saya",
    isi: "Daftar kelas yang Anda ampu. Secara bawaan menampilkan periode akademik aktif, dan Anda bisa memilih periode lain untuk melihat kelas semester sebelumnya. Klik Detail untuk melihat jadwal dan daftar mahasiswa yang KRS-nya sudah disetujui.",
  },
  {
    judul: "Presensi",
    isi: "Pilih kelas, lalu buat pertemuan (nomor, tanggal, dan materi). Klik Isi presensi untuk menandai status tiap mahasiswa (Hadir, Izin, Sakit, atau Alpa), lalu Simpan. Tombol Buka dan Tutup mengatur jendela presensi; presensi yang sudah ditutup tidak bisa diubah sebelum dibuka kembali. Rekap kehadiran per mahasiswa tampil di bagian bawah dan bisa diunduh sebagai CSV.",
  },
  {
    judul: "Materi Kelas",
    isi: "Isi tautan materi dan tautan pertemuan daring (meet), serta bagikan berkas kepada peserta kelas.",
  },
  {
    judul: "Input Nilai",
    isi: "Pilih kelas, isi nilai angka 0 sampai 100 untuk tiap mahasiswa, lalu Simpan nilai. Nilai huruf dan bobot dihitung otomatis dari skala nilai. Daftar nilai bisa diunduh sebagai CSV.",
  },
  {
    judul: "Persetujuan KRS",
    isi: "Menampilkan KRS mahasiswa bimbingan Anda (dosen PA) yang menunggu persetujuan. Pilih Setujui, atau Tolak dengan alasan penolakan (opsional). KRS yang sudah diproses tidak bisa diproses ulang.",
  },
  {
    judul: "Ganti Password",
    isi: "Ubah kata sandi akun. Kata sandi baru minimal 8 karakter dan harus berbeda dari kata sandi lama.",
  },
];

function PanduanDosenPage() {
  return (
    <div className="app-stack">
      <PageHeader
        title="Panduan"
        description="Cara memakai menu-menu SIASAT untuk dosen."
      />
      <section className="app-card">
        <ol className="dsn-list">
          {LANGKAH.map((item) => (
            <li key={item.judul}>
              <strong>{item.judul}.</strong> {item.isi}
            </li>
          ))}
        </ol>
      </section>
    </div>
  );
}

export default PanduanDosenPage;
