import { formatearFecha } from './formato';

/**
 * Spec 006: resumen de lo que se va a guardar en el CRUD de usuarios.
 */
export const ETIQUETAS = {
  nombres: 'Nombres',
  apellidos: 'Apellidos',
  identificacion: 'Identificación',
  fecha_nacimiento: 'Fecha de nacimiento',
  username: 'Usuario',
  password: 'Contraseña',
  estado: 'Cuenta',
};

// Espacios de más o vacío frente a null no son cambios reales.
const normalizar = (valor) => {
  if (valor === null || valor === undefined) return '';
  if (typeof valor === 'string') return valor.replace(/\s+/g, ' ').trim();
  return valor;
};

/**
 * Texto legible de un valor. La contraseña nunca se muestra.
 */
export function formatearValor(campo, valor) {
  if (campo === 'password') return valor ? 'Se cambiará (oculta)' : '—';
  if (campo === 'estado') return valor ? 'Activa' : 'Inactiva';
  if (campo === 'fecha_nacimiento') return valor ? formatearFecha(valor) : '—';
  const texto = normalizar(valor);
  return texto === '' ? '—' : texto;
}

/**
 * Campos que difieren entre los datos originales y los del formulario.
 *
 * @returns {{ campo: string, etiqueta: string, antes: string, despues: string }[]}
 */
export function calcularCambios(original, actual, campos) {
  return campos
    .filter((campo) => (campo === 'password'
      ? Boolean(actual.password) // escribir una contraseña nueva siempre es un cambio
      : normalizar(original[campo]) !== normalizar(actual[campo])))
    .map((campo) => ({
      campo,
      etiqueta: ETIQUETAS[campo],
      antes: campo === 'password' ? '—' : formatearValor(campo, original[campo]),
      despues: formatearValor(campo, actual[campo]),
    }));
}

/**
 * Resumen de un usuario nuevo (todos los campos con valor legible).
 */
export function resumenCreacion(datos, campos) {
  return campos.map((campo) => ({
    campo,
    etiqueta: ETIQUETAS[campo],
    // En un usuario nuevo la contraseña se "define", no se "cambia".
    valor: campo === 'password' ? 'Definida (oculta)' : formatearValor(campo, datos[campo]),
  }));
}
