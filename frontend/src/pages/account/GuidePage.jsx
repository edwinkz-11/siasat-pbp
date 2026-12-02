import PageHeader from "../../components/ui/PageHeader";

const GUIDE_ITEMS = [
  {
    title: "Masuk ke SIASAT",
    text: "Gunakan username atau email beserta kata sandi akunmu. Mahasiswa dapat memakai NIM sebagai username.",
  },
  {
    title: "Memakai menu",
    text: "Menu di sebelah kiri dikelompokkan sesuai fungsinya. Beberapa menu masih dalam pengembangan dan akan terisi bertahap.",
  },
  {
    title: "Mengganti kata sandi",
    text: "Buka Ganti Password di kelompok Pengaturan. Kata sandi baru minimal 8 karakter dan harus berbeda dari kata sandi lama.",
  },
  {
    title: "Lupa kata sandi",
    text: "Di halaman login, pilih Lupa kata sandi lalu masukkan email akunmu untuk mengatur ulang kata sandi.",
  },
  {
    title: "Akun tidak aktif",
    text: "Jika muncul pesan bahwa akun tidak aktif, hubungi bagian administrasi.",
  },
  {
    title: "Keluar",
    text: "Pilih Logout di bagian bawah menu setelah selesai, terutama jika memakai komputer bersama.",
  },
];

/**
 * Panduan singkat penggunaan SIASAT. Isi berupa teks statis, mudah diubah di GUIDE_ITEMS.
 */
function GuidePage() {
  return (
    <div className="app-stack">
      <PageHeader
        title="Panduan"
        description="Petunjuk singkat menggunakan SIASAT."
      />

      <section className="app-card">
        <ul className="app-guide-list">
          {GUIDE_ITEMS.map((item) => (
            <li key={item.title}>
              <h3>{item.title}</h3>
              <p>{item.text}</p>
            </li>
          ))}
        </ul>
      </section>
    </div>
  );
}

export default GuidePage;
