import { parsearCsv } from './csv';
import { identificacionValida, usernameValido } from './validaciones';

/**
 * Reglas de la carga masiva en el navegador (spec 003).
 * Son las mismas del formulario y del backend; el servidor vuelve a validar.
 */
// Spec 007: sin contraseñas. Cada usuario crea la suya con su enlace de activación.
export const COLUMNAS = ['nombres', 'apellidos', 'identificacion', 'fecha_nacimiento', 'username'];
export const COLUMNAS_OBLIGATORIAS = ['nombres', 'apellidos', 'identificacion', 'username'];
// Columnas que se descartan en el navegador y nunca se envían.
export const COLUMNAS_DESCARTADAS = ['password', 'contraseña', 'clave'];
export const MAX_FILAS = 1000;
export const MAX_BYTES = 2 * 1024 * 1024;
export const TAMANO_LOTE = 200;

const NOMBRE = /^[\p{L}\s'-]+$/u;
const FECHA = /^\d{4}-\d{2}-\d{2}$/;

const limpiar = (valor) => (typeof valor === 'string' ? valor.replace(/\s+/g, ' ').trim() : '');

function fechaValida(texto) {
  if (!FECHA.test(texto)) return false;
  const fecha = new Date(`${texto}T00:00:00`);
  if (Number.isNaN(fecha.getTime()) || fecha.toISOString().slice(0, 10) !== texto) return false;
  const hoy = new Date();
  hoy.setHours(0, 0, 0, 0);
  return fecha < hoy && fecha > new Date('1900-01-01T00:00:00');
}

/**
 * Devuelve la lista de errores de una fila (vacía si es válida).
 */
export function validarFila(datos) {
  const errores = [];

  if (!datos.nombres) errores.push('Faltan los nombres.');
  else if (!NOMBRE.test(datos.nombres)) errores.push('Los nombres solo pueden contener letras y espacios.');

  if (!datos.apellidos) errores.push('Faltan los apellidos.');
  else if (!NOMBRE.test(datos.apellidos)) errores.push('Los apellidos solo pueden contener letras y espacios.');

  if (!identificacionValida(datos.identificacion)) {
    errores.push('La identificación debe tener 10 dígitos, sin cuatro iguales seguidos.');
  }

  if (datos.fecha_nacimiento && !fechaValida(datos.fecha_nacimiento)) {
    errores.push('La fecha de nacimiento debe tener el formato AAAA-MM-DD y ser anterior a hoy.');
  }

  if (!usernameValido(datos.username)) {
    errores.push('El username debe tener de 8 a 20 letras o números, con una mayúscula y un número.');
  }

  return errores;
}

/**
 * Interpreta y valida el contenido de un CSV.
 *
 * @returns {{
 *   columnasFaltantes: string[],
 *   columnasDescartadas: string[],
 *   excedeMaximo: boolean,
 *   filas: { linea: number, datos: object, estado: 'VALIDA'|'ERROR'|'DUPLICADA', mensajes: string[] }[]
 * }}
 */
export function analizarCsv(texto) {
  const { cabecera, filas } = parsearCsv(texto);
  const columnasFaltantes = COLUMNAS_OBLIGATORIAS.filter((c) => !cabecera.includes(c));
  const columnasDescartadas = cabecera.filter((c) => COLUMNAS_DESCARTADAS.includes(c));

  if (columnasFaltantes.length || filas.length === 0) {
    return { columnasFaltantes, columnasDescartadas, excedeMaximo: false, filas: [] };
  }

  const indices = Object.fromEntries(COLUMNAS.map((c) => [c, cabecera.indexOf(c)]));
  const vistos = { identificacion: new Set(), username: new Set() };

  const analizadas = filas.slice(0, MAX_FILAS).map(({ linea, valores }) => {
    const datos = Object.fromEntries(
      COLUMNAS.map((c) => [c, indices[c] >= 0 ? limpiar(valores[indices[c]]) : '']),
    );

    const usernameClave = datos.username.toLowerCase();
    let duplicada = null;
    if (datos.identificacion && vistos.identificacion.has(datos.identificacion)) {
      duplicada = 'Identificación repetida dentro del archivo.';
    } else if (usernameClave && vistos.username.has(usernameClave)) {
      duplicada = 'Username repetido dentro del archivo.';
    }
    if (datos.identificacion) vistos.identificacion.add(datos.identificacion);
    if (usernameClave) vistos.username.add(usernameClave);

    if (duplicada) return { linea, datos, estado: 'DUPLICADA', mensajes: [duplicada] };

    const errores = validarFila(datos);
    return { linea, datos, estado: errores.length ? 'ERROR' : 'VALIDA', mensajes: errores };
  });

  return { columnasFaltantes, columnasDescartadas, excedeMaximo: filas.length > MAX_FILAS, filas: analizadas };
}

/**
 * Convierte una fila analizada al formato que espera el API.
 */
export function aFilaApi({ linea, datos }) {
  return { fila: linea, ...datos, fecha_nacimiento: datos.fecha_nacimiento || null };
}

/**
 * Divide una lista en lotes de tamaño fijo.
 */
export function enLotes(lista, tamano = TAMANO_LOTE) {
  const lotes = [];
  for (let i = 0; i < lista.length; i += tamano) lotes.push(lista.slice(i, i + tamano));
  return lotes;
}
