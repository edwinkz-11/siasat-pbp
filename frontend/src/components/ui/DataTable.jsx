/**
 * Tabel data di dalam kartu. Tiap kolom berbentuk { key, label, render?, align? }.
 * `render(row)` boleh mengembalikan elemen apa saja, jika tidak ada nilai row[key] yang ditampilkan.
 * `minWidth` menjaga tabel tetap terbaca dan membuatnya bisa digeser di layar sempit.
 */
function DataTable({ columns, rows, getRowKey, minWidth = 860 }) {
  return (
    <section className="app-card app-card--flush">
      <div className="app-table-wrap">
        <table className="app-table app-table--data" style={{ minWidth }}>
          <thead>
            <tr>
              {columns.map((column) => (
                <th
                  key={column.key}
                  scope="col"
                  style={column.align ? { textAlign: column.align } : undefined}
                >
                  {column.label}
                </th>
              ))}
            </tr>
          </thead>
          <tbody>
            {rows.map((row) => (
              <tr key={getRowKey(row)}>
                {columns.map((column) => (
                  <td
                    key={column.key}
                    style={
                      column.align ? { textAlign: column.align } : undefined
                    }
                  >
                    {column.render ? column.render(row) : row[column.key]}
                  </td>
                ))}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </section>
  );
}

export default DataTable;
