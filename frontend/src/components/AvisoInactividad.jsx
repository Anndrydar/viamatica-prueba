import { useEffect, useState } from 'react';
import { tokenStore } from '../api/client';
import { useAuth } from '../context/AuthContext';
import { perfilService } from '../services/perfilService';
import { Button, Modal } from './ui';

const AVISO_MS = 2 * 60 * 1000; // avisar 2 minutos antes
const REVISION_MS = 1000;

function formatearRestante(ms) {
  const total = Math.max(0, Math.ceil(ms / 1000));
  const minutos = Math.floor(total / 60);
  const segundos = String(total % 60).padStart(2, '0');
  return `${minutos}:${segundos}`;
}

/**
 * Spec 005 (RF-7): pregunta "¿Sigues ahí?" antes de que el servidor cierre la
 * sesión por inactividad. La actividad se lee de localStorage, así que cuenta
 * la de todas las pestañas abiertas.
 */
export default function AvisoInactividad() {
  const { cerrarPorMotivo, logout } = useAuth();
  const [restante, setRestante] = useState(null);
  const [renovando, setRenovando] = useState(false);

  useEffect(() => {
    const revisar = () => {
      const limite = tokenStore.ultimaActividad() + tokenStore.minutosInactividad() * 60 * 1000;
      const ms = limite - Date.now();

      if (ms <= 0) {
        cerrarPorMotivo('Tu sesión se cerró por inactividad. Inicia sesión nuevamente.');
        return;
      }

      setRestante(ms <= AVISO_MS ? ms : null);
    };

    revisar();
    const id = setInterval(revisar, REVISION_MS);
    return () => clearInterval(id);
  }, [cerrarPorMotivo]);

  const continuar = async () => {
    setRenovando(true);
    try {
      // Cualquier solicitud autenticada renueva la actividad en el servidor.
      await perfilService.obtener();
      setRestante(null);
    } catch {
      // Si ya expiró, el cliente HTTP emite el aviso de sesión cerrada.
    } finally {
      setRenovando(false);
    }
  };

  return (
    <Modal
      abierto={restante !== null}
      titulo="¿Sigues ahí?"
      onClose={continuar}
      ancho="sm"
      pie={(
        <>
          <Button variant="ghost" onClick={logout} disabled={renovando}>Cerrar sesión</Button>
          <Button onClick={continuar} loading={renovando}>Continuar</Button>
        </>
      )}
    >
      <p className="muted">
        Por seguridad, tu sesión se cerrará por inactividad en{' '}
        <strong aria-live="polite">{formatearRestante(restante ?? 0)}</strong>.
      </p>
    </Modal>
  );
}
