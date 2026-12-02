import { useCallback, useEffect, useState } from "react";
import { fetchMeRequest, loginRequest, logoutRequest } from "../api/auth";
import { getStoredToken, setStoredToken } from "../api/client";
import { AuthContext } from "./auth-context";

export function AuthProvider({ children }) {
  const [akun, setAkun] = useState(null);
  const [isLoading, setIsLoading] = useState(() => Boolean(getStoredToken()));

  useEffect(() => {
    let active = true;
    const token = getStoredToken();

    if (!token) {
      return undefined;
    }

    fetchMeRequest()
      .then((data) => {
        if (active) {
          setAkun(data.akun);
        }
      })
      .catch(() => {
        if (active) {
          setStoredToken(null);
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
    setStoredToken(data.token);
    setAkun(data.akun);
    return data.akun;
  }, []);

  const logout = useCallback(async () => {
    try {
      if (getStoredToken()) {
        await logoutRequest();
      }
    } finally {
      setStoredToken(null);
      setAkun(null);
    }
  }, []);

  return (
    <AuthContext.Provider value={{ akun, isLoading, login, logout }}>
      {children}
    </AuthContext.Provider>
  );
}

