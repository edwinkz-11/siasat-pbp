
function escapeCell(value) {
  let text = String(value ?? "");

  if (/^[=+\-@]/.test(text) && Number.isNaN(Number(text))) {
    text = `'${text}`;
  }

  return /[";\n\r]/.test(text) ? `"${text.replace(/"/g, '""')}"` : text;
}

export function downloadCsv(filename, header, rows) {
  const lines = [header, ...rows].map((row) => row.map(escapeCell).join(";"));
  const blob = new Blob([`﻿${lines.join("\r\n")}`], {
    type: "text/csv;charset=utf-8;",
  });
  const url = window.URL.createObjectURL(blob);
  const link = document.createElement("a");

  link.href = url;
  link.download = filename;
  document.body.appendChild(link);
  link.click();
  link.remove();
  window.URL.revokeObjectURL(url);
}
