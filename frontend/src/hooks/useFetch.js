import { useEffect, useState } from "react";

/**
 * Memuat data sekali saat dipasang. `request` harus berupa fungsi tetap; komponen yang
 * filternya berubah dipasang ulang lewat `key`.
 */
function useFetch(request) {
  const [state, setState] = useState({ data: null, error: "" });

  useEffect(() => {
    let ignore = false;

    request()
      .then((data) => {
        if (!ignore) {
          setState({ data, error: "" });
        }
      })
      .catch((error) => {
        if (!ignore) {
          setState({ data: null, error: error.message });
        }
      });

    return () => {
      ignore = true;
    };
  }, [request]);

  return state;
}

export default useFetch;
