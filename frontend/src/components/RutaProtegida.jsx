import { Navigate, Outlet, useLocation } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import { Loading } from './ui';

/**
 * Protege rutas en el cliente. Es solo experiencia de usuario:
 * la autorización real la aplica el backend (policies + middleware).
 */
export default function RutaProtegida({ soloAdmin = false }) {
  const { usuario, cargando, esAdmin } = useAuth();
  const location = useLocation();

  if (cargando) return <Loading full texto="Verificando sesión…" />;

  if (!usuario) {
    return <Navigate to="/login" replace state={{ desde: location.pathname }} />;
  }

  if (soloAdmin && !esAdmin) {
    return <Navigate to="/bienvenida" replace />;
  }

  return <Outlet />;
}

export function RutaPublica() {
  const { usuario, cargando } = useAuth();

  if (cargando) return <Loading full texto="Verificando sesión…" />;
  if (usuario) return <Navigate to="/bienvenida" replace />;

  return <Outlet />;
}
