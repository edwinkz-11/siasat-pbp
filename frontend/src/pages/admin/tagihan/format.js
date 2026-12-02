const rupiah = new Intl.NumberFormat("id-ID", {
  style: "currency",
  currency: "IDR",
  minimumFractionDigits: 0,
  maximumFractionDigits: 2,
});

/**
 * Nominal uang dalam rupiah, misalnya 2500000 menjadi "Rp 2.500.000".
 */
export function formatRupiah(value) {
  return rupiah.format(Number(value) || 0).replace(/\s/g, " ");
}

/**
 * Tanggal "2026-12-31" atau "2026-12-31 14:05:00" menjadi "31/12/2026" atau "31/12/2026 14:05".
 * Server mengirim waktu apa adanya dari database, jadi tidak ada konversi zona waktu di sini.
 */
export function formatTanggal(value) {
  if (!value) {
    return "-";
  }

  const [tanggal, waktu] = value.replace("T", " ").split(" ");
  const [tahun, bulan, hari] = tanggal.split("-");
  const hasil = `${hari}/${bulan}/${tahun}`;

  return waktu ? `${hasil} ${waktu.slice(0, 5)}` : hasil;
}

/**
 * Jumlah semua nominal pada baris rincian formulir. Isian kosong atau bukan angka dihitung nol.
 */
export function totalRincian(rows) {
  return rows.reduce((total, row) => {
    const nominal = Number(row.nominal);

    return total + (Number.isFinite(nominal) ? nominal : 0);
  }, 0);
}
