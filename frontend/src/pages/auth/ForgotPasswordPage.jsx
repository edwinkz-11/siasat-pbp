import { useState } from "react";
import { Link } from "react-router";
import { toast } from "sonner";
import { forgotPasswordRequest } from "../../api/auth";
import AuthLayout from "../../components/auth/AuthLayout";

function ForgotPasswordPage() {
  const [email, setEmail] = useState("");
  const [isSubmitting, setIsSubmitting] = useState(false);

  async function handleSubmit(event) {
    event.preventDefault();
    setIsSubmitting(true);

    try {
      const result = await forgotPasswordRequest({ email });
      toast.success(result.message);
      setEmail("");
    } catch (error) {
      toast.error(error.message || "Gagal memproses permintaan reset.");
    } finally {
      setIsSubmitting(false);
    }
  }

  return (
    <AuthLayout
      titleId="forgot-password-title"
      title="Atur ulang kata sandi"
      subtitle="Masukkan email akun. Tautan berlaku 1 jam dan hanya sekali pakai."
    >
      <form className="login-form" onSubmit={handleSubmit}>
        <div className="login-fields">
          <div className="login-field">
            <label htmlFor="email">Email akun</label>
            <input
              id="email"
              name="email"
              type="email"
              autoComplete="email"
              value={email}
              onChange={(event) => setEmail(event.target.value)}
              required
            />
          </div>
        </div>

        <button className="login-submit" type="submit" disabled={isSubmitting}>
          {isSubmitting ? "Mengirim..." : "Kirim tautan reset"}
        </button>

        <Link className="forgot-link" to="/login">
          Kembali ke halaman masuk
        </Link>
      </form>
    </AuthLayout>
  );
}

export default ForgotPasswordPage;

