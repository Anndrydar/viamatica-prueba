import { useCallback, useEffect, useState } from 'react';
import { usuariosService } from '../services/usuariosService';
import { useDebounce } from './useDebounce';

const FILTROS_INICIALES = {
  buscar: '',
  estado: '',
  rol: '',
  ordenar_por: 'id',
  direccion: 'desc',
  page: 1,
  per_page: 10,
};

/**
 * Estado del listado: filtros, orden y paginación se resuelven en el servidor.
 * Cancela la solicitud anterior si el usuario sigue escribiendo.
 */
export function useUsuarios() {
  const [filtros, setFiltros] = useState(FILTROS_INICIALES);
  const [resultado, setResultado] = useState(null);
  const [cargando, setCargando] = useState(true);
  const [error, setError] = useState('');
  const [version, setVersion] = useState(0);

  const buscar = useDebounce(filtros.buscar);

  useEffect(() => {
    const controlador = new AbortController();
    setCargando(true);
    setError('');

    usuariosService
      .listar({ ...filtros, buscar }, controlador.signal)
      .then(setResultado)
      .catch((err) => {
        if (err.name !== 'AbortError') setError(err.message);
      })
      .finally(() => {
        if (!controlador.signal.aborted) setCargando(false);
      });

    return () => controlador.abort();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [buscar, filtros.estado, filtros.rol, filtros.ordenar_por, filtros.direccion, filtros.page, filtros.per_page, version]);

  // Cualquier cambio de filtro vuelve a la primera página.
  const cambiarFiltro = useCallback((campo, valor) => {
    setFiltros((f) => ({ ...f, [campo]: valor, page: campo === 'page' ? valor : 1 }));
  }, []);

  const ordenar = useCallback((columna) => {
    setFiltros((f) => ({
      ...f,
      ordenar_por: columna,
      direccion: f.ordenar_por === columna && f.direccion === 'asc' ? 'desc' : 'asc',
      page: 1,
    }));
  }, []);

  const limpiar = useCallback(() => setFiltros(FILTROS_INICIALES), []);
  const recargar = useCallback(() => setVersion((v) => v + 1), []);

  return { filtros, resultado, cargando, error, cambiarFiltro, ordenar, limpiar, recargar };
}
