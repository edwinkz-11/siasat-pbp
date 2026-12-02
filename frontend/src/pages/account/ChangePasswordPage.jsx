import { useState } from "react";
import { changePasswordRequest } from "../../api/auth";
import PageHeader from "../../components/ui/PageHeader";

const EMPTY_VALUES = {
  current_password: "",
  password: "",
  password_confirmation: "",
};

function validate(values) {
  const errors = {};

  if (!values.current_password) {
    errors.current_password = ["Kata sandi lama wajib diisi."];
  }

  if (values.password.length < 8) {
    errors.password = ["Kata sandi baru minimal 8 karakter."];
  } else if (values.password === values.current_password) {
    errors.password = ["Kata sandi baru harus berbeda dari kata sandi lama."];
  }

  if (values.password !== values.password_confirmation) {
    errors.password_confirmation = ["Konfirmasi kata sandi tidak sama."];
  }

  return errors;
}

function PasswordField({
  name,
  label,
  autoComplete,
  hint,
  value,
  errors,
  onChange,
}) {
  const id = `change-password-${name}`;
  const hasError = Boolean(errors?.length);

  return (
    <div className="app-field">
      <label htmlFor={id}>{label}</label>
      <input
        id={id}
        name={name}
        type="password"
        autoComplete={autoComplete}
        value={value}
        onChange={onChange}
        aria-invalid={hasError}
        aria-describedby={hasError ? `${id}-error` : undefined}
        required
      />
      {hint && !hasError && <p className="app-field-hint">{hint}</p>}
      {hasError && (
        <p id={`${id}-error`} className="app-field-error">
          {errors[0]}
        </p>
      )}
    </div>
  );
}

/**
 * Ganti kata sandi akun yang sedang masuk. Dipakai semua role (POST /api/auth/change-password).
 */
function ChangePasswordPage() {
  const [values, setValues] = useState(EMPTY_VALUES);
  const [fieldErrors, setFieldErrors] = useState({});
  const [alert, setAlert] = useState(null);
  const [isSubmitting, setIsSubmitting] = useState(false);

  function handleChange(event) {
    const { name, value } = event.target;

    setValues((current) => ({ ...current, [name]: value }));
  }

  async function handleSubmit(event) {
    event.preventDefault();
    setAlert(null);

    const clientErrors = validate(values);

    if (Object.keys(clientErrors).length > 0) {
      setFieldErrors(clientErrors);

      return;
    }

    setFieldErrors({});
    setIsSubmitting(true);

    try {
      const data = await changePasswordRequest(values);

      setValues(EMPTY_VALUES);
      setAlert({ type: "success", message: data.message });
    } catch (error) {
      setFieldErrors(error.errors ?? {});
      setAlert({ type: "danger", message: error.message });
    } finally {
      setIsSubmitting(false);
    }
  }

  return (
    <div className="app-stack">
      <PageHeader
        title="Ganti Password"
        description="Gunakan kata sandi yang sulit ditebak dan jangan dibagikan ke orang lain."
      />

      <section className="app-card">
        <form className="app-form" onSubmit={handleSubmit} noValidate>
          {alert && (
            <div
              className={`app-alert app-alert--${alert.type}`}
              role={alert.type === "danger" ? "alert" : "status"}
            >
              {alert.message}
            </div>
          )}

          <PasswordField
            name="current_password"
            label="Kata sandi lama"
            autoComplete="current-password"
            value={values.current_password}
            errors={fieldErrors.current_password}
            onChange={handleChange}
          />
          <PasswordField
            name="password"
            label="Kata sandi baru"
            autoComplete="new-password"
            hint="Minimal 8 karakter dan berbeda dari kata sandi lama."
            value={values.password}
            errors={fieldErrors.password}
            onChange={handleChange}
          />
          <PasswordField
            name="password_confirmation"
            label="Konfirmasi kata sandi baru"
            autoComplete="new-password"
            value={values.password_confirmation}
            errors={fieldErrors.password_confirmation}
            onChange={handleChange}
          />

          <div>
            <button
              type="submit"
              className="app-button"
              disabled={isSubmitting}
            >
              {isSubmitting ? "Menyimpan..." : "Simpan kata sandi"}
            </button>
          </div>
        </form>
      </section>
    </div>
  );
}

export default ChangePasswordPage;
