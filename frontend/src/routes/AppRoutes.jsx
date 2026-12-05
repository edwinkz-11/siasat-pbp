import { Navigate, Route, Routes } from "react-router";
import AppShell from "../components/layout/AppShell";
import ProtectedRoute from "../components/routing/ProtectedRoute";
import DasborPage from "../pages/admin/DasborPage";
import ForgotPasswordPage from "../pages/auth/ForgotPasswordPage";
import LoginPage from "../pages/auth/LoginPage";
import ResetPasswordPage from "../pages/auth/ResetPasswordPage";
import DashboardPage from "../pages/dashboard/DashboardPage";
import DaftarPesertaPage from "../pages/mahasiswa/DaftarPesertaPage";
import MahasiswaHomePage from "../pages/mahasiswa/MahasiswaHomePage";
import PresensiPage from "../pages/mahasiswa/PresensiPage";
import { roleModules } from "./modules";

const ROLE_HOME_PAGES = {
  MAHASISWA: <MahasiswaHomePage />,
  DOSEN: <DashboardPage />,
  ADMIN: <DasborPage />,
};

function renderRoleRoutes(role, basePath) {
  return (
    <Route
      path={basePath}
      element={
        <ProtectedRoute allowedRoles={[role]}>
          <AppShell />
        </ProtectedRoute>
      }
    >
      <Route index element={ROLE_HOME_PAGES[role]} />
      {roleModules[role].map((module) => (
        <Route key={module.path} path={module.path} element={module.element} />
      ))}
      {role === "MAHASISWA" && (
        <>
          <Route path="kelas/:idKelas" element={<PresensiPage />} />
          <Route
            path="kelas/:idKelas/peserta"
            element={<DaftarPesertaPage />}
          />
        </>
      )}
      <Route path="*" element={<Navigate to={basePath} replace />} />
    </Route>
  );
}

function AppRoutes() {
  return (
    <Routes>
      <Route path="/" element={<Navigate to="/login" replace />} />
      <Route path="/login" element={<LoginPage />} />
      <Route path="/forgot-password" element={<ForgotPasswordPage />} />
      <Route path="/reset-password" element={<ResetPasswordPage />} />

      {renderRoleRoutes("MAHASISWA", "/mahasiswa")}
      {renderRoleRoutes("DOSEN", "/dosen")}
      {renderRoleRoutes("ADMIN", "/admin")}

      <Route path="*" element={<Navigate to="/login" replace />} />
    </Routes>
  );
}

export default AppRoutes;
