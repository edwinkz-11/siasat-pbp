function PageHeader({ title, description }) {
  return (
    <header className="app-page-header">
      <h1 className="app-page-title">{title}</h1>
      {description && <p className="app-page-description">{description}</p>}
    </header>
  );
}

export default PageHeader;
