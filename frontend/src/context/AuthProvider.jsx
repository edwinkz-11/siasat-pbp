import { useCallback, useEffect, useState } from "react";
import { fetchMeRequest, loginRequest, logoutRequest } from "../api/auth";
import { AuthContext } from "./auth-context";

export function AuthProvider({ children }) {
  const [akun, setAkun] = useState(null);
  const [isLoading, setIsLoading] = useState(true);

  useEffect(() => {
    let active = true;

    fetchMeRequest()
      .then((data) => {
        if (active) {
          setAkun(data.akun);
        }
      })
      .catch(() => {
        if (active) {
          setAkun(null);
        }
      })
      .finally(() => {
        if (active) {
          setIsLoading(false);
        }
      });

    return () => {
      active = false;
    };
  }, []);

  const login = useCallback(async (credentials) => {
    const data = await loginRequest(credentials);
    setAkun(data.akun);
    return data.akun;
  }, []);

  const logout = useCallback(async () => {
    try {
      await logoutRequest();
    } finally {
      setAkun(null);
    }
  }, []);

  return (
    <AuthContext.Provider value={{ akun, isLoading, login, logout }}>
      {children}
    </AuthContext.Provider>
  );
}
