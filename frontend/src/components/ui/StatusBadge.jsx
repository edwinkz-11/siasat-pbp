const STATUS_TONES = {
  success: [
    "AKTIF",
    "DISETUJUI",
    "SELESAI",
    "LUNAS",
    "TERBAYAR",
    "HADIR",
    "DIBUKA",
  ],
  warning: [
    "DIAJUKAN",
    "BELUM",
    "BELUM_LUNAS",
    "CUTI",
    "IZIN",
    "SAKIT",
  ],
  danger: [
    "DITOLAK",
    "BATAL",
    "DO",
    "NONAKTIF",
    "ALPA",
    "KEDALUWARSA",
  ],
  info: ["LULUS"],
};

function resolveTone(status) {
  const found = Object.entries(STATUS_TONES).find(([, statuses]) =>
    statuses.includes(status),
  );

  return found ? found[0] : "neutral";
}

/**
 * Badge berwarna untuk nilai enum status dari database (DISETUJUI, LUNAS, dan lainnya).
 */
function StatusBadge({ status }) {
  if (!status) {
    return null;
  }

  return (
    <span className={`app-badge app-badge--${resolveTone(status)}`}>
      {status.replaceAll("_", " ")}
    </span>
  );
}

export default StatusBadge;
