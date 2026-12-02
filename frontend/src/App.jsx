import { lazy, Suspense } from 'react';
import { Navigate, Route, Routes } from 'react-router-dom';
import Layout from './components/Layout';
import RutaProtegida, { RutaPublica } from './components/RutaProtegida';
import { Loading } from './components/ui';
import Login from './pages/Login';

// Las vistas internas se cargan bajo demanda.
const Bienvenida = lazy(() => import('./pages/Bienvenida'));
const MiCuenta = lazy(() => import('./pages/MiCuenta'));
const Dashboard = lazy(() => import('./pages/Dashboard'));
const Usuarios = lazy(() => import('./pages/Usuarios'));
const Importar = lazy(() => import('./pages/Importar'));
const RecuperarPassword = lazy(() => import('./pages/RecuperarPassword'));
const RestablecerPassword = lazy(() => import('./pages/RestablecerPassword'));
const NoEncontrado = lazy(() => import('./pages/NoEncontrado'));

export default function App() {
  return (
    <Suspense fallback={<Loading full />}>
      <Routes>
        <Route element={<RutaPublica />}>
          <Route path="/login" element={<Login />} />
          <Route path="/recuperar-password" element={<RecuperarPassword />} />
        </Route>

        {/* Accesible con o sin sesión: llega desde el correo. */}
        <Route path="/restablecer-password" element={<RestablecerPassword />} />
        {/* Spec 007: enlace del correo de activación de cuentas importadas. */}
        <Route path="/activar-cuenta" element={<RestablecerPassword modo="activacion" />} />

        <Route element={<RutaProtegida />}>
          <Route element={<Layout />}>
            <Route path="/bienvenida" element={<Bienvenida />} />
            <Route path="/mi-cuenta" element={<MiCuenta />} />

            <Route element={<RutaProtegida soloAdmin />}>
              <Route path="/dashboard" element={<Dashboard />} />
              <Route path="/usuarios" element={<Usuarios />} />
              <Route path="/usuarios/importar" element={<Importar />} />
            </Route>
          </Route>
        </Route>

        <Route path="/" element={<Navigate to="/bienvenida" replace />} />
        <Route path="*" element={<NoEncontrado />} />
      </Routes>
    </Suspense>
  );
}
