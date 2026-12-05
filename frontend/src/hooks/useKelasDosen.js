import { useEffect, useState } from "react";
import { useSearchParams } from "react-router";
import { fetchKelasRequest } from "../api/dosen-portal";

/**
 * Memuat daftar kelas yang diampu dosen (periode aktif) dan menyimpan kelas
 * terpilih di query string (?kelas=ID), sehingga bisa di-link dari halaman lain.
 */
export function useKelasDosen() {
  const [state, setState] = useState({
    kelas: [],
    periode: null,
    isLoading: true,
    error: null,
  });
  const [searchParams, setSearchParams] = useSearchParams();

  useEffect(() => {
    let ignore = false;

    fetchKelasRequest()
      .then((response) => {
        if (!ignore) {
          setState({
            kelas: response.data ?? [],
            periode: response.periode_aktif ?? null,
            isLoading: false,
            error: null,
          });
        }
      })
      .catch((error) => {
        if (!ignore) {
          setState({
            kelas: [],
            periode: null,
            isLoading: false,
            error: error.message || "Gagal memuat daftar kelas.",
          });
        }
      });

    return () => {
      ignore = true;
    };
  }, []);

  const paramId = Number(searchParams.get("kelas")) || null;
  const idKelas = state.kelas.some((item) => item.id_kelas === paramId)
    ? paramId
    : (state.kelas[0]?.id_kelas ?? null);

  function setIdKelas(id) {
    setSearchParams({ kelas: String(id) }, { replace: true });
  }

  return { ...state, idKelas, setIdKelas };
}
