import { useState } from 'react';
import { Link, useLocation, useNavigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import { useCuentaRegresiva } from '../hooks/useCuentaRegresiva';
import { Alert, Button, ConfirmDialog, Field, PasswordField } from '../components/ui';
import { formatearFechaHora } from '../utils/formato';

export default function Login() {
  const { login, aviso, limpiarAviso } = useAuth();
  const navigate = useNavigate();
  const location = useLocation();
  const [form, setForm] = useState({ login: '', password: '' });
  const [errores, setErrores] = useState({});
  const [error, setError] = useState('');
  const [enviando, setEnviando] = useState(false);
  // Spec 005: sesión abierta en otro lugar que el titular puede cerrar.
  const [sesionAbierta, setSesionAbierta] = useState(null);
  // Spec 004: tras un 429 se espera antes de reintentar.
  const espera = useCuentaRegresiva();

  const cambiar = (e) => {
    setForm((f) => ({ ...f, [e.target.name]: e.target.value }));
    setErrores((er) => ({ ...er, [e.target.name]: undefined }));
  };

  const ingresar = async (extra = {}) => {
    setEnviando(true);
    try {
      await login({ login: form.login.trim(), password: form.password, ...extra });
      navigate(location.state?.desde ?? '/bienvenida', { replace: true });
    } catch (err) {
      if (err.status === 409 && err.data?.puede_reemplazar) {
        // La contraseña es correcta: se conserva para confirmar el reemplazo.
        setSesionAbierta(err.data.sesion_activa ?? {});
        return;
      }
      // 401 credenciales, 423 bloqueada, 429 demasiados intentos.
      if (err.status === 429) espera.iniciar(err.retryAfter);
      setError(err.message);
      setForm((f) => ({ ...f, password: '' }));
    } finally {
      setEnviando(false);
    }
  };

  const enviar = (e) => {
    e.preventDefault();
    setError('');
    limpiarAviso();

    const nuevos = {};
    if (!form.login.trim()) nuevos.login = 'Ingresa tu usuario o correo.';
    if (!form.password) nuevos.password = 'Ingresa tu contraseña.';
    setErrores(nuevos);
    if (Object.keys(nuevos).length) return;

    ingresar();
  };

  const reemplazarSesion = async () => {
    await ingresar({ cerrar_sesion_anterior: true });
    setSesionAbierta(null);
  };

  const cancelarReemplazo = () => {
    setSesionAbierta(null);
    setForm((f) => ({ ...f, password: '' }));
  };

  return (
    <main className="auth">
      <section className="auth__card" aria-labelledby="titulo-login">
        <h1 id="titulo-login">Iniciar sesión</h1>
        <p className="muted">Ingresa con tu usuario o correo.</p>

        {/* Spec 001: confirmación de la salida voluntaria. */}
        {!aviso && !error && location.state?.avisoSalida && (
          <Alert tipo={location.state.avisoSalida.tipo}>{location.state.avisoSalida.texto}</Alert>
        )}
        <Alert tipo="warning">{aviso}</Alert>
        <Alert tipo="error">{error}</Alert>

        <form onSubmit={enviar} noValidate className="stack">
          <Field
            label="Usuario o correo"
            name="login"
            autoComplete="username"
            value={form.login}
            onChange={cambiar}
            error={errores.login}
            autoFocus
          />
          <PasswordField
            name="password"
            autoComplete="current-password"
            value={form.password}
            onChange={cambiar}
            error={errores.password}
          />
          <Button
            type="submit"
            loading={enviando && !sesionAbierta}
            disabled={espera.activa}
            className="btn btn--primary btn--block"
          >
            {espera.activa ? `Podrás intentar en ${espera.segundos} s` : 'Ingresar'}
          </Button>
        </form>

        <Link to="/recuperar-password" className="link auth__link">¿Olvidaste tu contraseña?</Link>
      </section>

      <ConfirmDialog
        abierto={Boolean(sesionAbierta)}
        titulo="Ya tienes una sesión abierta"
        mensaje={`Tu cuenta tiene una sesión abierta en otro navegador o equipo${
          sesionAbierta?.iniciada_at ? `, iniciada el ${formatearFechaHora(sesionAbierta.iniciada_at)}` : ''
        }. Solo se permite una sesión a la vez. Si continúas, esa sesión se cerrará y entrarás aquí.`}
        textoConfirmar="Cerrar la otra sesión e ingresar"
        cargando={enviando}
        onConfirm={reemplazarSesion}
        onClose={cancelarReemplazo}
      />
    </main>
  );
}
