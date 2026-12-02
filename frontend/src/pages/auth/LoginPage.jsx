import { useState } from "react";
import { Link, Navigate, useNavigate } from "react-router";
import { toast } from "sonner";
import AuthLayout from "../../components/auth/AuthLayout";
import { useAuth } from "../../hooks/useAuth";
import { getRoleHomePath } from "../../routes/roleHomePath";

function LoginPage() {
  const navigate = useNavigate();
  const { akun, isLoading, login } = useAuth();
  const [username, setUsername] = useState("");
  const [password, setPassword] = useState("");
  const [isSubmitting, setIsSubmitting] = useState(false);

  if (!isLoading && akun) {
    return <Navigate to={getRoleHomePath(akun.role)} replace />;
  }

  async function handleSubmit(event) {
    event.preventDefault();
    setIsSubmitting(true);

    try {
      const loggedInAkun = await login({ username, password });
      toast.success("Berhasil masuk.");
      navigate(getRoleHomePath(loggedInAkun.role), { replace: true });
    } catch (error) {
      toast.error(error.message || "Gagal masuk ke akun.");
    } finally {
      setIsSubmitting(false);
    }
  }

  return (
    <AuthLayout
      titleId="login-title"
      title="Masuk ke akun"
      subtitle="Mahasiswa dapat memakai NIM sebagai username."
    >
      <form className="login-form" onSubmit={handleSubmit}>
        <div className="login-fields">
          <div className="login-field">
            <label htmlFor="username">Username atau email</label>
            <input
              id="username"
              name="username"
              type="text"
              autoComplete="username"
              value={username}
              onChange={(event) => setUsername(event.target.value)}
              required
            />
          </div>

          <div className="login-field">
            <label htmlFor="password">Kata sandi</label>
            <input
              id="password"
              name="password"
              type="password"
              autoComplete="current-password"
              value={password}
              onChange={(event) => setPassword(event.target.value)}
              required
            />
          </div>
        </div>

        <button className="login-submit" type="submit" disabled={isSubmitting}>
          {isSubmitting ? "Memproses..." : "Masuk"}
        </button>

        <Link className="forgot-link" to="/forgot-password">
          Lupa kata sandi
        </Link>
      </form>
    </AuthLayout>
  );
}

export default LoginPage;

