import { useState } from "react";
import { Link, useNavigate, useSearchParams } from "react-router";
import { toast } from "sonner";
import { resetPasswordRequest } from "../../api/auth";
import AuthLayout from "../../components/auth/AuthLayout";

function ResetPasswordPage() {
  const navigate = useNavigate();
  const [searchParams] = useSearchParams();
  const [email, setEmail] = useState(() => searchParams.get("email") || "");
  const [token, setToken] = useState(() => searchParams.get("token") || "");
  const [password, setPassword] = useState("");
  const [passwordConfirmation, setPasswordConfirmation] = useState("");
  const [isSubmitting, setIsSubmitting] = useState(false);

  async function handleSubmit(event) {
    event.preventDefault();
    setIsSubmitting(true);

    try {
      const result = await resetPasswordRequest({
        email,
        token,
        password,
        password_confirmation: passwordConfirmation,
      });
      toast.success(result.message);
      navigate("/login", { replace: true });
    } catch (error) {
      toast.error(error.message || "Gagal mengatur ulang kata sandi.");
    } finally {
      setIsSubmitting(false);
    }
  }

  return (
    <AuthLayout
      titleId="reset-password-title"
      title="Buat kata sandi baru"
      subtitle="Masukkan token reset dan kata sandi baru minimal 8 karakter."
    >
      <form className="login-form" onSubmit={handleSubmit}>
        <div className="login-fields">
          <div className="login-field">
            <label htmlFor="reset-email">Email akun</label>
            <input
              id="reset-email"
              name="email"
              type="email"
              autoComplete="email"
              value={email}
              onChange={(event) => setEmail(event.target.value)}
              required
            />
          </div>

          <div className="login-field">
            <label htmlFor="reset-token">Token reset</label>
            <input
              id="reset-token"
              name="token"
              type="text"
              value={token}
              onChange={(event) => setToken(event.target.value)}
              required
            />
          </div>

          <div className="login-field">
            <label htmlFor="new-password">Kata sandi baru</label>
            <input
              id="new-password"
              name="password"
              type="password"
              autoComplete="new-password"
              value={password}
              onChange={(event) => setPassword(event.target.value)}
              required
            />
          </div>

          <div className="login-field">
            <label htmlFor="confirm-password">Konfirmasi kata sandi</label>
            <input
              id="confirm-password"
              name="password_confirmation"
              type="password"
              autoComplete="new-password"
              value={passwordConfirmation}
              onChange={(event) => setPasswordConfirmation(event.target.value)}
              required
            />
          </div>
        </div>

        <button className="login-submit" type="submit" disabled={isSubmitting}>
          {isSubmitting ? "Menyimpan..." : "Simpan kata sandi"}
        </button>

        <Link className="forgot-link" to="/login">
          Kembali ke halaman masuk
        </Link>
      </form>
    </AuthLayout>
  );
}

export default ResetPasswordPage;

