import { Toaster } from "sonner";

function AuthLayout({ titleId, title, subtitle, children }) {
  return (
    <main className="login-page">
      <div className="login-stack">
        <section className="login-card" aria-labelledby={titleId}>
          <header className="login-brand">
            <img
              className="login-seal"
              src="/uksw-logo.png"
              alt="Lambang Universitas Kristen Satya Wacana"
              width="126"
              height="126"
            />
            <p className="brand-name">SIASAT</p>
            <p className="brand-school">Universitas Kristen Satya Wacana</p>
          </header>

          <div className="login-intro">
            <h1 id={titleId}>{title}</h1>
            <p>{subtitle}</p>
          </div>

          <Toaster
            className="login-toast-slot"
            position="top-center"
            richColors
            toastOptions={{ duration: 5000 }}
            style={{
              position: "relative",
              top: "auto",
              right: "auto",
              bottom: "auto",
              left: "auto",
              width: "100%",
              minHeight: "52px",
              margin: "18px 0 16px",
              transform: "none",
              "--width": "100%",
            }}
          />

          {children}
        </section>

        <footer className="login-disclaimer">
          SIASAT versi tugas kuliah. Bukan sistem resmi universitas.
        </footer>
      </div>
    </main>
  );
}

export default AuthLayout;

