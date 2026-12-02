export const EMPTY_RINCIAN = { nama_komponen: "", nominal: "" };

export const JENIS_OPTIONS = [
  { value: "REGISTRASI", label: "Registrasi (biaya registrasi dan BPP)" },
  { value: "PELUNASAN", label: "Pelunasan (uang kuliah per SKS)" },
];

export const JENIS_LABEL = {
  REGISTRASI: "Registrasi",
  PELUNASAN: "Pelunasan",
};

export const CHANNEL_OPTIONS = [
  { value: "MOBILE_BANKING", label: "Mobile banking" },
  { value: "INTERNET_BANKING", label: "Internet banking" },
  { value: "ATM", label: "ATM" },
  { value: "TELLER", label: "Teller bank" },
  { value: "LAINNYA", label: "Lainnya" },
];

export const CHANNEL_LABEL = Object.fromEntries(
  CHANNEL_OPTIONS.map((option) => [option.value, option.label]),
);
