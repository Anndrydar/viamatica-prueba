import { useCallback, useEffect, useState } from 'react';

// Carga de datos con estados de carga y error.
export function useAsync(funcion, dependencias = []) {
  const [estado, setEstado] = useState({ datos: null, cargando: true, error: '' });

  // eslint-disable-next-line react-hooks/exhaustive-deps
  const ejecutar = useCallback(funcion, dependencias);

  const cargar = useCallback(() => {
    setEstado((e) => ({ ...e, cargando: true, error: '' }));
    return ejecutar()
      .then((datos) => setEstado({ datos, cargando: false, error: '' }))
      .catch((err) => setEstado((e) => ({ ...e, cargando: false, error: err.message })));
  }, [ejecutar]);

  useEffect(() => {
    cargar();
  }, [cargar]);

  return { ...estado, recargar: cargar };
}
