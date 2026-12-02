/**
 * Kartu formulir dua kolom dengan tombol simpan dan batal. Isian (FormField) dikirim sebagai children.
 */
function FormCard({
  title,
  children,
  onSubmit,
  onCancel,
  isSubmitting = false,
  submitLabel = "Simpan",
}) {
  return (
    <section className="app-card">
      <h2 className="app-card-title">{title}</h2>
      <form className="app-form app-form--wide" onSubmit={onSubmit} noValidate>
        <div className="app-form-grid">{children}</div>
        <div className="app-form-actions">
          <button type="submit" className="app-button" disabled={isSubmitting}>
            {isSubmitting ? "Menyimpan..." : submitLabel}
          </button>
          <button
            type="button"
            className="app-button app-button--ghost"
            onClick={onCancel}
            disabled={isSubmitting}
          >
            Batal
          </button>
        </div>
      </form>
    </section>
  );
}

export default FormCard;
