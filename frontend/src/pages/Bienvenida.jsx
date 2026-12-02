import { useEffect, useState } from 'react';
import TipoUsuarioBadge from '../components/TipoUsuarioBadge';
import { useAuth } from '../context/AuthContext';
import { Alert, Badge, EmptyState, Loading, PageHeader } from '../components/ui';
import { formatearFecha, formatearFechaHora } from '../utils/formato';

const MOTIVOS = {
  CIERRE_MANUAL: 'Cerrada por el usuario',
  EXPIRADA: 'Expiró',
  RECUPERACION_PASSWORD: 'Cerrada al recuperar la contraseña',
  CAMBIO_PASSWORD: 'Cerrada por cambio de contraseña',
  CUENTA_DESACTIVADA: 'Cerrada al desactivar la cuenta',
};

export default function Bienvenida() {
  const { perfil, recargarPerfil } = useAuth();
  const [error, setError] = useState('');
  const [cargando, setCargando] = useState(true);

  // Refresca al entrar para mostrar datos actuales.
  useEffect(() => {
    recargarPerfil()
      .catch((err) => setError(err.message))
      .finally(() => setCargando(false));
  }, [recargarPerfil]);

  if (!perfil && cargando) return <Loading />;

  const { usuario, ultima_sesion: ultimaSesion, intentos_fallidos: intentos } = perfil;
  const persona = usuario.persona;

  return (
    <>
      <PageHeader
        titulo={`Hola, ${persona?.nombres.split(' ')[0] ?? usuario.username}`}
        descripcion="Este es el resumen de tu cuenta."
      />

      <Alert tipo="error">{error}</Alert>

      <div className="grid grid--3">
        <section className="card" aria-labelledby="t-datos">
          <h2 id="t-datos" className="card__title">Tus datos</h2>
          <dl className="details">
            <div><dt>Nombre</dt><dd>{persona ? `${persona.nombres} ${persona.apellidos}` : '—'}</dd></div>
            <div><dt>Identificación</dt><dd>{persona?.identificacion ?? '—'}</dd></div>
            <div><dt>Nacimiento</dt><dd>{formatearFecha(persona?.fecha_nacimiento)}</dd></div>
            <div><dt>Usuario</dt><dd>{usuario.username}</dd></div>
            <div><dt>Correo</dt><dd>{usuario.email}</dd></div>
            <div><dt>Tipo de usuario</dt><dd><TipoUsuarioBadge tipo={usuario.tipo_usuario} /></dd></div>
          </dl>
        </section>

        <section className="card" aria-labelledby="t-sesion">
          <h2 id="t-sesion" className="card__title">Última sesión</h2>
          {ultimaSesion ? (
            <dl className="details">
              <div><dt>Inicio</dt><dd>{formatearFechaHora(ultimaSesion.iniciada_at)}</dd></div>
              <div><dt>Cierre</dt><dd>{formatearFechaHora(ultimaSesion.cerrada_at)}</dd></div>
              <div><dt>Estado</dt><dd>{MOTIVOS[ultimaSesion.motivo_cierre] ?? ultimaSesion.motivo_cierre ?? 'Abierta'}</dd></div>
              <div><dt>IP</dt><dd>{ultimaSesion.ip ?? '—'}</dd></div>
            </dl>
          ) : (
            <EmptyState titulo="Es tu primera sesión">No hay sesiones anteriores registradas.</EmptyState>
          )}
        </section>

        <section className="card" aria-labelledby="t-intentos">
          <h2 id="t-intentos" className="card__title">Intentos fallidos</h2>
          <div className="stat-inline">
            <div>
              <span className="stat-inline__value">{intentos.consecutivos}</span>
              <span className="stat-inline__label">consecutivos (máx. 3)</span>
            </div>
            <div>
              <span className="stat-inline__value">{intentos.total}</span>
              <span className="stat-inline__label">en total</span>
            </div>
          </div>
          {intentos.recientes.length ? (
            <ul className="list">
              {intentos.recientes.map((intento, i) => (
                <li key={i} className="list__item">
                  <span>{formatearFechaHora(intento.created_at)}</span>
                  <Badge tipo={intento.resultado === 'BLOQUEADO' ? 'bloqueado' : 'neutral'}>
                    {intento.resultado === 'BLOQUEADO' ? 'Bloqueó la cuenta' : 'Contraseña incorrecta'}
                  </Badge>
                </li>
              ))}
            </ul>
          ) : (
            <p className="muted small">No hay intentos fallidos registrados.</p>
          )}
        </section>
      </div>
    </>
  );
}
