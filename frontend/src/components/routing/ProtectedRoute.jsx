import { Navigate } from "react-router";
import { useAuth } from "../../hooks/useAuth";
import { getRoleHomePath } from "../../routes/roleHomePath";

function ProtectedRoute({ allowedRoles, children }) {
  const { akun, isLoading } = useAuth();

  if (isLoading) {
    return (
      <main className="login-page">
        <p className="login-disclaimer">Memuat sesi akun...</p>
      </main>
    );
  }

  if (!akun) {
    return <Navigate to="/login" replace />;
  }

  if (allowedRoles && !allowedRoles.includes(akun.role)) {
    return <Navigate to={getRoleHomePath(akun.role)} replace />;
  }

  return children;
}

export default ProtectedRoute;

