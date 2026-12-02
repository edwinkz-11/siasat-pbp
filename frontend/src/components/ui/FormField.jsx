/**
 * Satu isian formulir lengkap dengan label, petunjuk, dan pesan error dari server.
 *
 * - type "select" memakai `options` berbentuk [{ value, label }].
 * - `errors` adalah larik pesan untuk kolom ini (bentuk error Laravel).
 * - Props lain (placeholder, min, max, step, maxLength, dan seterusnya) diteruskan ke elemen isian.
 */
function FormField({
  name,
  label,
  type = "text",
  value,
  onChange,
  errors,
  hint,
  options = [],
  idPrefix = "field",
  ...inputProps
}) {
  const id = `${idPrefix}-${name}`;
  const hasError = Boolean(errors?.length);
  const describedBy = hasError ? `${id}-error` : undefined;

  return (
    <div className="app-field">
      <label htmlFor={id}>{label}</label>
      {type === "select" ? (
        <select
          id={id}
          name={name}
          value={value}
          onChange={onChange}
          aria-invalid={hasError}
          aria-describedby={describedBy}
          {...inputProps}
        >
          {options.map((option) => (
            <option key={option.value} value={option.value}>
              {option.label}
            </option>
          ))}
        </select>
      ) : (
        <input
          id={id}
          name={name}
          type={type}
          value={value}
          onChange={onChange}
          aria-invalid={hasError}
          aria-describedby={describedBy}
          {...inputProps}
        />
      )}
      {hint && !hasError && <p className="app-field-hint">{hint}</p>}
      {hasError && (
        <p id={`${id}-error`} className="app-field-error">
          {errors[0]}
        </p>
      )}
    </div>
  );
}

export default FormField;
