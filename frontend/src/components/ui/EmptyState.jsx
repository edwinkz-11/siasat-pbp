import Icon from "./Icon";

/**
 * Kartu kosong untuk daftar tanpa data atau proses memuat. Ikon dan judul bersifat opsional.
 */
function EmptyState({ icon, title, text }) {
  return (
    <section className="app-card app-empty">
      {icon && <Icon name={icon} />}
      {title && <p className="app-empty-title">{title}</p>}
      {text && <p className="app-empty-text">{text}</p>}
    </section>
  );
}

export default EmptyState;
