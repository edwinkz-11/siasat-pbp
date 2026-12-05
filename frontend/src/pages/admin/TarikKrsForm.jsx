import { useEffect, useRef, useState } from "react";
import { tarikKrsRequest } from "../../api/pemantauan";
import Alert from "../../components/ui/Alert";
import FormCard from "../../components/ui/FormCard";
import FormField from "../../components/ui/FormField";

/**
 * Formulir penarikan persetujuan KRS. Alasan wajib karena tersimpan di Riwayat.
 */
function TarikKrsForm({ idKelas, peserta, onSelesai, onBatal }) {
  const [alasan, setAlasan] = useState("");
  const [errors, setErrors] = useState({});
  const [pesan, setPesan] = useState("");
  const [isSubmitting, setIsSubmitting] = useState(false);
  const wadah = useRef(null);

  // Form berada di atas tabel, jadi dibawa ke layar saat dibuka dari baris paling bawah.
  useEffect(() => {
    wadah.current.scrollIntoView({ block: "center" });
    wadah.current.querySelector("input").focus({ preventScroll: true });
  }, []);

  async function handleSubmit(event) {
    event.preventDefault();
    setPesan("");
    setIsSubmitting(true);

    try {
      const response = await tarikKrsRequest(idKelas, peserta.id_krs, { alasan });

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
        title={`Tarik persetujuan KRS ${peserta.nama} (${peserta.nim})`}
        submitLabel="Tarik persetujuan"
        isSubmitting={isSubmitting}
        onSubmit={handleSubmit}
        onCancel={onBatal}
      >
        <FormField
          idPrefix="tarik"
          name="alasan"
          label="Alasan"
          maxLength={255}
          value={alasan}
          errors={errors.alasan}
          onChange={(event) => {
            setAlasan(event.target.value);
            setErrors({});
          }}
        />
      </FormCard>
      <p className="app-note">
        KRS kembali menunggu keputusan dosen wali. Sampai disetujui lagi, mahasiswa
        tidak bisa membuka materi dan presensi kelas ini.
      </p>
    </div>
  );
}

export default TarikKrsForm;
