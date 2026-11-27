import { useState } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import { erroresDeCampo } from '../api/client';
import { authService } from '../services/authService';
import { Alert, Button, PasswordField } from '../components/ui';
import ReglasPassword from '../components/ReglasPassword';
import { passwordValida } from '../utils/validaciones';

export default function RestablecerPassword() {
  const [params] = useSearchParams();
  const token = params.get('token') ?? '';
  const email = params.get('email') ?? '';

  const [password, setPassword] = useState('');
  const [confirmacion, setConfirmacion] = useState('');
  const [errores, setErrores] = useState({});
  const [error, setError] = useState('');
  const [listo, setListo] = useState(false);
  const [enviando, setEnviando] = useState(false);

  const enlaceInvalido = !token || !email;

  const enviar = async (e) => {
    e.preventDefault();
    setError('');

    const nuevos = {};
    if (!passwordValida(password)) nuevos.password = 'La contraseña no cumple los requisitos.';
    if (password !== confirmacion) nuevos.password_confirmation = 'Las contraseñas no coinciden.';
    setErrores(nuevos);
    if (Object.keys(nuevos).length) return;

    setEnviando(true);
    try {
      await authService.restablecerPassword({
        email,
        token,
        password,
        password_confirmation: confirmacion,
      });
      setListo(true);
    } catch (err) {
      const campos = erroresDeCampo(err);
      setErrores(campos);
      setError(campos.token ?? (Object.keys(campos).length ? '' : err.message));
    } finally {
      setEnviando(false);
    }
  };

  return (
    <main className="auth">
      <section className="auth__card" aria-labelledby="titulo-restablecer">
        <h1 id="titulo-restablecer">Nueva contraseña</h1>

        {enlaceInvalido && (
          <Alert tipo="error">El enlace no es válido. Solicita uno nuevo.</Alert>
        )}

        {listo && (
          <Alert tipo="success">
            Tu contraseña se actualizó. Por seguridad se cerraron tus sesiones abiertas.
          </Alert>
        )}

        {!enlaceInvalido && !listo && (
          <>
            <p className="muted">Para <strong>{email}</strong></p>
            <Alert tipo="error">{error}</Alert>
            <form onSubmit={enviar} noValidate className="stack">
              <PasswordField
                label="Nueva contraseña"
                autoComplete="new-password"
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                error={errores.password}
                autoFocus
              />
              <ReglasPassword valor={password} />
              <PasswordField
                label="Confirmar contraseña"
                autoComplete="new-password"
                value={confirmacion}
                onChange={(e) => setConfirmacion(e.target.value)}
                error={errores.password_confirmation}
              />
              <Button type="submit" loading={enviando} className="btn btn--primary btn--block">
                Guardar contraseña
              </Button>
            </form>
          </>
        )}

        <Link to={enlaceInvalido ? '/recuperar-password' : '/login'} className="link auth__link">
          {enlaceInvalido ? 'Solicitar un nuevo enlace' : 'Ir al inicio de sesión'}
        </Link>
      </section>
    </main>
  );
}
