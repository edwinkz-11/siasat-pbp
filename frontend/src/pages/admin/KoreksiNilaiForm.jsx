import { useEffect, useRef, useState } from "react";
import { koreksiNilaiRequest } from "../../api/pemantauan";
import Alert from "../../components/ui/Alert";
import FormCard from "../../components/ui/FormCard";
import FormField from "../../components/ui/FormField";

/**
 * Formulir koreksi satu nilai. Alasan wajib karena tersimpan di Riwayat.
 */
function KoreksiNilaiForm({ idKelas, peserta, onSelesai, onBatal }) {
  const [values, setValues] = useState({
    nilai_angka: peserta.nilai_angka === null ? "" : String(peserta.nilai_angka),
    alasan: "",
  });
  const [errors, setErrors] = useState({});
  const [pesan, setPesan] = useState("");
  const [isSubmitting, setIsSubmitting] = useState(false);

  const wadah = useRef(null);

  // Form berada di atas tabel, jadi dibawa ke layar saat dibuka dari baris paling bawah.
  useEffect(() => {
    wadah.current.scrollIntoView({ block: "center" });
    wadah.current.querySelector("input").focus({ preventScroll: true });
  }, []);

  function handleChange(event) {
    const { name, value } = event.target;

    setValues((current) => ({ ...current, [name]: value }));
    setErrors((current) => ({ ...current, [name]: undefined }));
  }

  async function handleSubmit(event) {
    event.preventDefault();
    setPesan("");
    setIsSubmitting(true);

    try {
      const response = await koreksiNilaiRequest(idKelas, peserta.id_krs, {
        // Kosong dikirim null; Number("") akan menjadi nilai 0.
        nilai_angka: values.nilai_angka === "" ? null : Number(values.nilai_angka),
        alasan: values.alasan,
      });

      await onSelesai(response.message);
    } catch (error) {
      setErrors(error.errors ?? {});
      setPesan(error.errors ? "" : error.message);
      setIsSubmitting(false);
    }
  }

  return (
    <div className="app-stack" ref={wadah}>
      {pesan && <Alert>{pesan}</Alert>}
      <FormCard
        title={`Koreksi nilai ${peserta.nama} (${peserta.nim})`}
        submitLabel="Simpan koreksi"
        isSubmitting={isSubmitting}
        onSubmit={handleSubmit}
        onCancel={onBatal}
      >
        <FormField
          idPrefix="koreksi"
          name="nilai_angka"
          label="Nilai angka (0 sampai 100)"
          type="number"
          min={0}
          max={100}
          step="0.01"
          value={values.nilai_angka}
          errors={errors.nilai_angka}
          onChange={handleChange}
        />
        <FormField
          idPrefix="koreksi"
          name="alasan"
          label="Alasan koreksi"
          maxLength={255}
          value={values.alasan}
          errors={errors.alasan}
          onChange={handleChange}
        />
      </FormCard>
      <p className="app-note">
        Selama periode kelas ini masih aktif, dosen masih bisa mengubah nilai ini.
      </p>
    </div>
  );
}

export default KoreksiNilaiForm;
