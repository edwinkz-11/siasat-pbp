import { useEffect, useState } from "react";
import {
  fetchMahasiswaHomeRequest,
  updateMahasiswaAdministrasiRequest,
} from "../../api/mahasiswa-home";
import Alert from "../../components/ui/Alert";
import EmptyState from "../../components/ui/EmptyState";
import "./MahasiswaHomePage.css";

const BANK_OPTIONS = [
  "BCA",
  "BNI",
  "BRI",
  "BSI",
  "BTN",
  "CIMB Niaga",
  "Danamon",
  "Mandiri",
  "OCBC",
  "Permata",
  "Bank Jateng",
  "Lainnya",
].map((bank) => ({ value: bank, label: bank }));

const HUBUNGAN_OPTIONS = [
  "Pribadi",
  "Orang Tua",
  "Wali",
  "Saudara",
  "Lainnya",
].map((hubungan) => ({ value: hubungan, label: hubungan }));

const ADMIN_FIELDS = [
  { name: "tempat_lahir", label: "Tempat lahir", maxLength: 50 },
  { name: "tanggal_lahir", label: "Tanggal lahir", type: "date" },
  {
    name: "no_kk",
    label: "Nomor Kartu Keluarga",
    placeholder: "16 digit",
    maxLength: 16,
    inputMode: "numeric",
  },
  {
    name: "nik",
    label: "NIK",
    placeholder: "16 digit",
    maxLength: 16,
    inputMode: "numeric",
  },
  { name: "no_hp", label: "Nomor Handphone", type: "tel", maxLength: 20 },
  { name: "email_kontak", label: "Email", type: "email", maxLength: 100 },
  {
    name: "no_rekening",
    label: "Nomor Rekening",
    maxLength: 30,
    inputMode: "numeric",
  },
  {
    name: "nama_bank",
    label: "Bank",
    type: "select",
    options: [{ value: "", label: "Pilih bank" }, ...BANK_OPTIONS],
  },
  { name: "atas_nama_rekening", label: "Atas Nama Rekening", maxLength: 100 },
  {
    name: "hubungan_pemilik_rekening",
    label: "Hubungan Pemilik Rekening",
    type: "select",
    options: [{ value: "", label: "Pilih hubungan" }, ...HUBUNGAN_OPTIONS],
  },
];

const EMPTY_FORM = {
  tempat_lahir: "",
  tanggal_lahir: "",
  no_kk: "",
  nik: "",
  no_hp: "",
  email_kontak: "",
  no_rekening: "",
  nama_bank: "",
  atas_nama_rekening: "",
  hubungan_pemilik_rekening: "",
};

const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

function toFormValues(dataAdministrasi) {
  if (!dataAdministrasi) {
    return EMPTY_FORM;
  }

  return {
    tempat_lahir: dataAdministrasi.tempat_lahir ?? "",
    tanggal_lahir: dataAdministrasi.tanggal_lahir ?? "",
    no_kk: "",
    nik: "",
    no_hp: dataAdministrasi.no_hp ?? "",
    email_kontak: dataAdministrasi.email_kontak ?? "",
    no_rekening: "",
    nama_bank: dataAdministrasi.nama_bank ?? "",
    atas_nama_rekening: dataAdministrasi.atas_nama_rekening ?? "",
    hubungan_pemilik_rekening: dataAdministrasi.hubungan_pemilik_rekening ?? "",
  };
}

function formatPeriode(periode) {
  if (!periode) {
    return null;
  }

  const semester =
    periode.tipe_semester.charAt(0) +
    periode.tipe_semester.slice(1).toLowerCase();

  return `${semester} ${periode.tahun_ajaran}`;
}

function validateForm(values) {
  const errors = {};
  const noKk = values.no_kk.trim();
  const nik = values.nik.trim();
  const noRekening = values.no_rekening.trim();
  const email = values.email_kontak.trim();

  if (noKk && !/^\d{16}$/.test(noKk)) {
    errors.no_kk = ["Nomor Kartu Keluarga harus terdiri dari 16 digit angka."];
  }

  if (nik && !/^\d{16}$/.test(nik)) {
    errors.nik = ["NIK harus terdiri dari 16 digit angka."];
  }

  if (noRekening && !/^\d{5,30}$/.test(noRekening)) {
    errors.no_rekening = [
      "Nomor rekening harus terdiri dari 5 sampai 30 digit angka.",
    ];
  }

  if (email && !EMAIL_PATTERN.test(email)) {
    errors.email_kontak = ["Email harus berupa alamat email yang valid."];
  }

  return errors;
}

function MahasiswaHomePage() {
  const [home, setHome] = useState(null);
  const [values, setValues] = useState(EMPTY_FORM);
  const [fieldErrors, setFieldErrors] = useState({});
  const [alert, setAlert] = useState(null);
  const [loadError, setLoadError] = useState(null);
  const [isLoading, setIsLoading] = useState(true);
  const [isSubmitting, setIsSubmitting] = useState(false);

  useEffect(() => {
    let ignore = false;

    fetchMahasiswaHomeRequest()
      .then((response) => {
        if (!ignore) {
          setHome(response.data);
          setValues(toFormValues(response.data.data_administrasi));
        }
      })
      .catch((error) => {
        if (!ignore) {
          setLoadError(error.message || "Gagal memuat data beranda.");
        }
      })
      .finally(() => {
        if (!ignore) {
          setIsLoading(false);
        }
      });

    return () => {
      ignore = true;
    };
  }, []);

  function handleChange(event) {
    const { name, value } = event.target;

    setValues((current) => ({ ...current, [name]: value }));
    setFieldErrors((current) =>
      current[name] ? { ...current, [name]: undefined } : current,
    );
  }

  async function handleSubmit(event) {
    event.preventDefault();
    setAlert(null);

    const clientErrors = validateForm(values);

    if (Object.keys(clientErrors).length > 0) {
      setFieldErrors(clientErrors);
      return;
    }

    setFieldErrors({});
    setIsSubmitting(true);

    try {
      const response = await updateMahasiswaAdministrasiRequest(values);
      setValues(toFormValues(response.data));
      setAlert({ type: "success", message: response.message });
    } catch (error) {
      setFieldErrors(error.errors ?? {});
      setAlert({
        type: "danger",
        message: error.message || "Gagal menyimpan data administrasi.",
      });
    } finally {
      setIsSubmitting(false);
    }
  }

  if (isLoading) {
    return (
      <div className="mhs-home">
        <div className="mhs-body">
          <EmptyState text="Memuat beranda mahasiswa..." />
        </div>
      </div>
    );
  }

  if (loadError || !home) {
    return (
      <div className="mhs-home">
        <div className="mhs-body">
          <Alert>{loadError || "Data beranda tidak tersedia."}</Alert>
        </div>
      </div>
    );
  }

  const periodeLabel = formatPeriode(home.periode_aktif);
  const semesterLine = [
    home.semester_ke != null ? `Semester ${home.semester_ke}` : null,
    periodeLabel,
  ]
    .filter(Boolean)
    .join(" · ");

  const progressPercent =
    home.sks_min_lulus > 0
      ? Math.min(100, Math.max(0, (home.sks_ditempuh / home.sks_min_lulus) * 100))
      : 0;

  return (
    <div className="mhs-home">
      <section className="mhs-banner" aria-label="Ringkasan mahasiswa">
        <div className="mhs-banner-inner">
          <p className="mhs-banner-identity">
            <strong>
              {home.nim} – {home.nama}
            </strong>{" "}
            <span className="mhs-banner-faculty">
              ({home.nama_fakultas} - {home.nama_prodi})
            </span>
          </p>
          <p className="mhs-banner-meta">
            {semesterLine || "Belum ada periode akademik aktif"}
          </p>
          <p className="mhs-banner-meta">
            Beban SKS maksimal:{" "}
            <strong>
              {home.beban_sks_maks != null ? home.beban_sks_maks : "-"}
            </strong>
            {home.beban_sks_maks != null ? " sks" : ""}
          </p>
        </div>
      </section>

      <div className="mhs-body">
        <h1 className="app-page-title">Home</h1>

        <section className="app-card mhs-progress-card">
          <div className="mhs-progress-meta">
            <p>
              Masa studi: <strong>{home.sks_ditempuh}</strong> dari{" "}
              {home.sks_min_lulus} sks
            </p>
            <p>
              Dosen wali: <strong>{home.nama_dosen_pa ?? "-"}</strong>
            </p>
          </div>
          <div
            className="mhs-progress-track"
            role="progressbar"
            aria-label="Progres masa studi"
            aria-valuenow={home.sks_ditempuh}
            aria-valuemin={0}
            aria-valuemax={home.sks_min_lulus}
          >
            <div
              className="mhs-progress-fill"
              style={{ width: `${progressPercent}%` }}
            />
          </div>
        </section>

        <section aria-labelledby="data-administrasi-heading">
          <h2 id="data-administrasi-heading" className="mhs-section-title">
            Data administrasi
          </h2>

          <div className="app-card">
            <form className="mhs-admin-form" onSubmit={handleSubmit} noValidate>
              {alert && <Alert type={alert.type}>{alert.message}</Alert>}

              {ADMIN_FIELDS.map((field) => {
                const {
                  name,
                  label,
                  type = "text",
                  options = [],
                  ...inputProps
                } = field;
                const id = `mhs-admin-${name}`;
                const error = fieldErrors[name]?.[0];
                const describedBy = error ? `${id}-error` : undefined;

                return (
                  <div key={name} className="mhs-form-row">
                    <label htmlFor={id}>{label}</label>
                    {type === "select" ? (
                      <select
                        id={id}
                        name={name}
                        value={values[name]}
                        onChange={handleChange}
                        aria-invalid={Boolean(error)}
                        aria-describedby={describedBy}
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
                        value={values[name]}
                        onChange={handleChange}
                        aria-invalid={Boolean(error)}
                        aria-describedby={describedBy}
                        {...inputProps}
                      />
                    )}
                    {error && (
                      <p
                        id={`${id}-error`}
                        className="app-field-error mhs-form-error"
                      >
                        {error}
                      </p>
                    )}
                  </div>
                );
              })}

              <div className="mhs-form-row">
                <div className="mhs-form-actions">
                  <p className="mhs-form-note">
                    No KK, NIK, dan rekening disimpan terenkripsi. Kosongkan jika
                    tidak ingin mengubahnya.
                  </p>
                  <button
                    type="submit"
                    className="app-button"
                    disabled={isSubmitting}
                  >
                    {isSubmitting ? "Menyimpan..." : "Simpan"}
                  </button>
                </div>
              </div>
            </form>
          </div>
        </section>
      </div>

      <footer className="mhs-footer">
        <img
          src="/uksw-logo.png"
          alt="Lambang Universitas Kristen Satya Wacana"
          width="24"
          height="24"
        />
        <strong className="mhs-footer-brand">
          Universitas Kristen Satya Wacana
        </strong>
        <span className="mhs-footer-note">
          SIASAT versi tugas kuliah. Bukan sistem resmi universitas.
        </span>
      </footer>
    </div>
  );
}

export default MahasiswaHomePage;

