export const HARI_OPTIONS = [
  { value: "1", label: "Senin" },
  { value: "2", label: "Selasa" },
  { value: "3", label: "Rabu" },
  { value: "4", label: "Kamis" },
  { value: "5", label: "Jumat" },
  { value: "6", label: "Sabtu" },
  { value: "7", label: "Minggu" },
];

export const PERAN_OPTIONS = [
  { value: "KOORDINATOR", label: "Koordinator" },
  { value: "ANGGOTA", label: "Anggota" },
];

export const EMPTY_DOSEN = { kode_dosen: "", peran: "KOORDINATOR" };

export const EMPTY_JADWAL = {
  id_ruang: "",
  hari: "1",
  jam_mulai: "07:00",
  jam_selesai: "09:30",
};
