import { useEffect, useState } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import { erroresDeCampo } from '../api/client';
import { authService } from '../services/authService';
import { Alert, Button, Loading, PasswordField } from '../components/ui';
import ReglasPassword from '../components/ReglasPassword';
import { passwordValida } from '../utils/validaciones';

// Spec 007: la misma pantalla sirve para recuperar y para activar una cuenta
// importada (mismo endpoint y mismo token de un solo uso); cambian los textos.
const TEXTOS = {
  recuperacion: {
    titulo: 'Nueva contraseña',
    intro: null,
    boton: 'Guardar contraseña',
    listo: 'Tu contraseña se actualizó. Por seguridad se cerraron tus sesiones abiertas.',
    invalido: 'Este enlace ya se usó o venció. Si ya cambiaste tu contraseña, inicia sesión. Si no, solicita un nuevo enlace.',
  },
  activacion: {
    titulo: 'Activa tu cuenta',
    intro: 'Crea tu contraseña para empezar a usar el sistema. Solo tú la conocerás.',
    boton: 'Crear contraseña y activar',
    listo: 'Tu cuenta está activa. Ya puedes iniciar sesión con tu usuario y tu nueva contraseña.',
    invalido: 'Este enlace ya se usó o venció. Si ya activaste tu cuenta, inicia sesión. Si no, pide al administrador que te lo reenvíe o solicita un nuevo enlace.',
  },
};

export default function RestablecerPassword({ modo = 'recuperacion' }) {
  const textos = TEXTOS[modo];
  const [params] = useSearchParams();
  const token = params.get('token') ?? '';
  const email = params.get('email') ?? '';

  const [password, setPassword] = useState('');
  const [confirmacion, setConfirmacion] = useState('');
  const [errores, setErrores] = useState({});
  const [error, setError] = useState('');
  const [listo, setListo] = useState(false);
  const [enviando, setEnviando] = useState(false);

  // RF-10: antes de mostrar el formulario se pregunta si el enlace sigue
  // vigente, para no pedir la contraseña con un enlace ya usado o vencido.
  const [vigencia, setVigencia] = useState(token && email ? 'verificando' : 'invalido');

  useEffect(() => {
    if (!token || !email) return;
    let activo = true;
    authService.verificarEnlace({ email, token })
      .then((valido) => activo && setVigencia(valido ? 'valido' : 'invalido'))
      // Sin respuesta (red, límite): se muestra el formulario; el servidor valida al enviar.
      .catch(() => activo && setVigencia('valido'));
    return () => { activo = false; };
  }, [email, token]);

  const enlaceInvalido = vigencia === 'invalido';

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
        <h1 id="titulo-restablecer">{textos.titulo}</h1>
        {textos.intro && !listo && <p className="muted">{textos.intro}</p>}

        {vigencia === 'verificando' && <Loading texto="Verificando el enlace…" />}

        {enlaceInvalido && !listo && <Alert tipo="error">{textos.invalido}</Alert>}

        {listo && <Alert tipo="success">{textos.listo}</Alert>}

        {vigencia === 'valido' && !listo && (
          <>
            <p className="muted">Para <strong>{email}</strong></p>
            <Alert tipo="error">{error}</Alert>
            <form onSubmit={enviar} noValidate className="stack">
              <PasswordField
                label={modo === 'activacion' ? 'Tu contraseña' : 'Nueva contraseña'}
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
                {textos.boton}
              </Button>
            </form>
          </>
        )}

        {enlaceInvalido && !listo ? (
          <div className="stack">
            <Link to="/login" className="btn btn--primary btn--block">Ir al inicio de sesión</Link>
            <Link to="/recuperar-password" className="link auth__link">¿No tienes contraseña? Solicitar un nuevo enlace</Link>
          </div>
        ) : (
          <Link to="/login" className="link auth__link">Ir al inicio de sesión</Link>
        )}
      </section>
    </main>
  );
}
