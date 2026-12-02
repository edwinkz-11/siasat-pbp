import { useEffect, useState } from "react";

/**
 * Logika bersama halaman manajemen data admin: memuat daftar, membuka formulir tambah atau ubah,
 * validasi sisi klien, mengirim ke server, dan menjalankan aksi baris (hapus, aktifkan, dan lainnya).
 *
 * Fungsi request harus berupa fungsi tetap (misalnya hasil import), bukan fungsi yang dibuat ulang
 * pada setiap render. Daftar dimuat ulang dari server setelah setiap perubahan berhasil, supaya
 * tampilan selalu sama dengan data di database.
 *
 * Opsi:
 * - listRequest()                  -> Promise<{ data: array }>
 * - createRequest(values)          -> Promise<{ message }>
 * - updateRequest(id, values)      -> Promise<{ message }>
 * - idKey                          nama kolom id pada tiap baris
 * - emptyValues                    nilai awal formulir tambah
 * - toFormValues(item)             mengubah baris menjadi nilai formulir ubah
 * - validate(values)               mengembalikan { kolom: [pesan] }, kosong jika valid
 */
function useCrudPage({
  listRequest,
  createRequest,
  updateRequest,
  idKey,
  emptyValues,
  toFormValues,
  validate,
}) {
  const [items, setItems] = useState(null);
  const [loadError, setLoadError] = useState("");
  const [alert, setAlert] = useState(null);
  const [form, setForm] = useState(null);
  const [values, setValues] = useState(emptyValues);
  const [fieldErrors, setFieldErrors] = useState({});
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [isBusy, setIsBusy] = useState(false);

  useEffect(() => {
    let ignore = false;

    listRequest()
      .then((response) => {
        if (!ignore) {
          setItems(response.data);
        }
      })
      .catch((error) => {
        if (!ignore) {
          setLoadError(error.message);
        }
      });

    return () => {
      ignore = true;
    };
  }, [listRequest]);

  async function reload() {
    const response = await listRequest();

    setItems(response.data);
    setLoadError("");
  }

  function openCreateForm() {
    setAlert(null);
    setFieldErrors({});
    setValues(emptyValues);
    setForm({ mode: "create" });
  }

  function openEditForm(item) {
    setAlert(null);
    setFieldErrors({});
    setValues(toFormValues(item));
    setForm({ mode: "edit", id: item[idKey] });
  }

  function closeForm() {
    setForm(null);
    setFieldErrors({});
  }

  /**
   * Mengisi satu nilai formulir dan menghapus pesan error kolom itu serta isian bersarangnya
   * (misalnya mengubah "jadwal" membersihkan error "jadwal.0.jam_mulai").
   */
  function setFieldValue(name, value) {
    setValues((current) => ({ ...current, [name]: value }));
    setFieldErrors((current) => {
      const keys = Object.keys(current).filter(
        (key) => key === name || key.startsWith(`${name}.`),
      );

      if (keys.length === 0) {
        return current;
      }

      const next = { ...current };

      keys.forEach((key) => {
        delete next[key];
      });

      return next;
    });
  }

  function handleChange(event) {
    setFieldValue(event.target.name, event.target.value);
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
      const response =
        form.mode === "create"
          ? await createRequest(values)
          : await updateRequest(form.id, values);

      await reload();
      setForm(null);
      setAlert({ type: "success", message: response.message });
    } catch (error) {
      setFieldErrors(error.errors ?? {});
      setAlert(
        error.errors ? null : { type: "danger", message: error.message },
      );
    } finally {
      setIsSubmitting(false);
    }
  }

  async function runAction(action) {
    setAlert(null);
    setIsBusy(true);

    try {
      const response = await action();

      await reload();
      setAlert({ type: "success", message: response.message });
    } catch (error) {
      setAlert({ type: "danger", message: error.message });
    } finally {
      setIsBusy(false);
    }
  }

  return {
    items,
    loadError,
    isLoading: items === null && !loadError,
    alert,
    form,
    values,
    fieldErrors,
    isSubmitting,
    isBusy,
    openCreateForm,
    openEditForm,
    closeForm,
    handleChange,
    setFieldValue,
    handleSubmit,
    runAction,
    reload,
    setAlert,
  };
}

export default useCrudPage;
