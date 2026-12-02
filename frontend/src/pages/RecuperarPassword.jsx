import { useState } from 'react';
import { Link } from 'react-router-dom';
import { authService } from '../services/authService';
import { Alert, Button, Field } from '../components/ui';
import { emailValido } from '../utils/validaciones';
import { useCuentaRegresiva } from '../hooks/useCuentaRegresiva';

export default function RecuperarPassword() {
  const [email, setEmail] = useState('');
  const [errorCampo, setErrorCampo] = useState('');
  const [error, setError] = useState('');
  const [mensaje, setMensaje] = useState('');
  const [enviando, setEnviando] = useState(false);
  const espera = useCuentaRegresiva();

  const enviar = async (e) => {
    e.preventDefault();
    setError('');

    if (!emailValido(email.trim())) {
      setErrorCampo('Ingresa un correo válido.');
      return;
    }

    setEnviando(true);
    try {
      // El backend responde igual exista o no el correo (evita enumeración).
      const respuesta = await authService.solicitarRecuperacion(email.trim());
      setMensaje(respuesta.message);
    } catch (err) {
      if (err.status === 429) espera.iniciar(err.retryAfter);
      setError(err.message);
    } finally {
      setEnviando(false);
    }
  };

  return (
    <main className="auth">
      <section className="auth__card" aria-labelledby="titulo-recuperar">
        <h1 id="titulo-recuperar">Recuperar contraseña</h1>

        {mensaje ? (
          <>
            <Alert tipo="success">{mensaje}</Alert>
            <p className="muted">El enlace vence en 15 minutos y solo puede usarse una vez.</p>
          </>
        ) : (
          <>
            <p className="muted">Te enviaremos un enlace para crear una nueva contraseña.</p>
            <Alert tipo="error">{error}</Alert>
            <form onSubmit={enviar} noValidate className="stack">
              <Field
                label="Correo"
                type="email"
                autoComplete="email"
                value={email}
                onChange={(e) => {
                  setEmail(e.target.value);
                  setErrorCampo('');
                }}
                error={errorCampo}
                autoFocus
              />
              <Button type="submit" loading={enviando} disabled={espera.activa} className="btn btn--primary btn--block">
                {espera.activa ? `Podrás intentar en ${espera.segundos} s` : 'Enviar enlace'}
              </Button>
            </form>
          </>
        )}

        <Link to="/login" className="link auth__link">Volver al inicio de sesión</Link>
      </section>
    </main>
  );
}
