import { useState } from "react";

/**
 * Deretan tombol aksi pada satu baris tabel. Aksi yang punya `confirm` meminta konfirmasi
 * Ya atau Batal di tempat sebelum dijalankan.
 *
 * Bentuk aksi: { key, label, onClick, primary?, danger?, confirm? }
 */
function ConfirmableActions({ actions, disabled = false }) {
  const [pendingKey, setPendingKey] = useState(null);
  const pending = actions.find((action) => action.key === pendingKey);

  if (pending) {
    return (
      <div className="app-row-actions">
        <span className="app-row-confirm">{pending.confirm}</span>
        <button
          type="button"
          className={`app-button app-button--small ${
            pending.danger ? "app-button--danger" : ""
          }`}
          onClick={() => {
            setPendingKey(null);
            pending.onClick();
          }}
          disabled={disabled}
        >
          Ya
        </button>
        <button
          type="button"
          className="app-button app-button--small app-button--ghost"
          onClick={() => setPendingKey(null)}
          disabled={disabled}
        >
          Batal
        </button>
      </div>
    );
  }

  return (
    <div className="app-row-actions">
      {actions.map((action) => (
        <button
          key={action.key}
          type="button"
          className={`app-button app-button--small ${
            action.primary ? "" : "app-button--ghost"
          }`}
          onClick={() =>
            action.confirm ? setPendingKey(action.key) : action.onClick()
          }
          disabled={disabled}
        >
          {action.label}
        </button>
      ))}
    </div>
  );
}

export default ConfirmableActions;
