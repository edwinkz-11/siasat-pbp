const DANGER_GRADES = new Set(["D", "E"]);

function formatDecimal(value) {
  return Number(value ?? 0).toFixed(2);
}

/**
 * Tabel daftar nilai matakuliah beserta ringkasan Total SKS, Total AK, dan IPS/IPK.
 */
function NilaiTable({
  items,
  totalSks,
  totalAk,
  indexLabel,
  indexValue,
  emptyMessage,
}) {
  return (
    <div className="app-card app-card--flush">
      <div className="app-table-wrap">
        <table className="app-table hs-table">
          <thead>
            <tr>
              <th scope="col">No</th>
              <th scope="col">Kode</th>
              <th scope="col">Matakuliah</th>
              <th scope="col" className="hs-col-center">
                B/U
              </th>
              <th scope="col" className="hs-col-center">
                SKS
              </th>
              <th scope="col" className="hs-col-center">
                Nilai
              </th>
              <th scope="col" className="hs-col-right">
                Bobot
              </th>
              <th scope="col" className="hs-col-right">
                AK
              </th>
            </tr>
          </thead>
          <tbody>
            {items.length === 0 ? (
              <tr>
                <td colSpan={8} className="hs-empty-cell">
                  {emptyMessage}
                </td>
              </tr>
            ) : (
              items.map((item, index) => (
                <tr key={item.id_krs}>
                  <td>{index + 1}</td>
                  <td>{item.kode_mk}</td>
                  <td>{item.nama_mk}</td>
                  <td className="hs-col-center">{item.jenis_ambil}</td>
                  <td className="hs-col-center">{item.sks}</td>
                  <td className="hs-col-center">
                    {item.nilai_huruf ? (
                      <span
                        className={`hs-grade-badge ${
                          DANGER_GRADES.has(item.nilai_huruf)
                            ? "hs-grade-badge--danger"
                            : "hs-grade-badge--safe"
                        }`}
                      >
                        {item.nilai_huruf}
                      </span>
                    ) : (
                      ""
                    )}
                  </td>
                  <td className="hs-col-right">
                    {item.bobot != null ? formatDecimal(item.bobot) : ""}
                  </td>
                  <td className="hs-col-right">
                    {item.ak != null ? formatDecimal(item.ak) : ""}
                  </td>
                </tr>
              ))
            )}
          </tbody>
          {items.length > 0 && (
            <tfoot>
              <tr>
                <td colSpan={4}>Total</td>
                <td className="hs-col-center">{totalSks}</td>
                <td colSpan={2} />
                <td className="hs-col-right">{formatDecimal(totalAk)}</td>
              </tr>
              <tr>
                <td colSpan={7} className="hs-tfoot-ips-label">
                  {indexLabel} (total AK / total SKS)
                </td>
                <td className="hs-col-right hs-tfoot-ips-value">
                  {formatDecimal(indexValue)}
                </td>
              </tr>
            </tfoot>
          )}
        </table>
      </div>
    </div>
  );
}

export default NilaiTable;
