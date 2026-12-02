import { useCallback, useEffect, useState } from 'react';

/**
 * Cuenta regresiva en segundos (spec 004): tras un 429, el botón queda
 * deshabilitado y muestra cuánto falta para poder reintentar.
 *
 *   const espera = useCuentaRegresiva();
 *   catch (err) { if (err.status === 429) espera.iniciar(err.retryAfter); }
 *   <Button disabled={espera.activa}>{espera.activa ? `Espera ${espera.segundos} s` : 'Ingresar'}</Button>
 */
export function useCuentaRegresiva() {
  const [hasta, setHasta] = useState(0);
  const [segundos, setSegundos] = useState(0);

  useEffect(() => {
    if (!hasta) return undefined;

    const actualizar = () => {
      const restante = Math.ceil((hasta - Date.now()) / 1000);
      if (restante <= 0) {
        setHasta(0);
        setSegundos(0);
      } else {
        setSegundos(restante);
      }
    };

    actualizar();
    const id = setInterval(actualizar, 250);
    return () => clearInterval(id);
  }, [hasta]);

  const iniciar = useCallback((s) => {
    if (s > 0) setHasta(Date.now() + s * 1000);
  }, []);

  return { activa: segundos > 0, segundos, iniciar };
}
