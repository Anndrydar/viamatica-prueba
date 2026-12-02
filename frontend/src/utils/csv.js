/**
 * Intérprete CSV (RFC 4180) sin dependencias (spec 003, RF-2).
 *
 * Soporta: separador "," o ";" (autodetectado), campos entre comillas con
 * comas, separadores y saltos de línea dentro, comillas escapadas (""),
 * BOM UTF-8 y finales de línea \r\n, \n o \r.
 *
 * Cada fila conserva la línea del archivo donde empieza, para que los errores
 * coincidan con lo que el usuario ve en su editor u hoja de cálculo.
 */

const BOM = '﻿';

/**
 * Elige "," o ";" según cuál aparece más en la primera línea, fuera de comillas.
 */
export function detectarSeparador(texto) {
  let comas = 0;
  let puntoComa = 0;
  let enComillas = false;

  for (const c of texto) {
    if (c === '"') enComillas = !enComillas;
    else if (!enComillas && (c === '\n' || c === '\r')) break;
    else if (!enComillas && c === ',') comas += 1;
    else if (!enComillas && c === ';') puntoComa += 1;
  }

  return puntoComa > comas ? ';' : ',';
}

/**
 * @returns {{ separador: string, cabecera: string[], filas: { linea: number, valores: string[] }[] }}
 */
export function parsearCsv(entrada) {
  const texto = entrada.startsWith(BOM) ? entrada.slice(1) : entrada;
  const separador = detectarSeparador(texto);

  const registros = [];
  let campo = '';
  let fila = [];
  let enComillas = false;
  let linea = 1; // línea física actual
  let lineaInicio = 1; // línea donde empezó el registro actual

  const cerrarCampo = () => {
    fila.push(campo);
    campo = '';
  };

  const cerrarFila = () => {
    cerrarCampo();
    registros.push({ linea: lineaInicio, valores: fila });
    fila = [];
  };

  for (let i = 0; i < texto.length; i += 1) {
    const c = texto[i];

    if (enComillas) {
      if (c === '"') {
        if (texto[i + 1] === '"') {
          campo += '"'; // comilla escapada
          i += 1;
        } else {
          enComillas = false;
        }
      } else {
        if (c === '\n' || (c === '\r' && texto[i + 1] !== '\n')) linea += 1;
        campo += c;
      }
      continue;
    }

    if (c === '"') {
      enComillas = true;
    } else if (c === separador) {
      cerrarCampo();
    } else if (c === '\r' || c === '\n') {
      if (c === '\r' && texto[i + 1] === '\n') i += 1; // \r\n cuenta como uno
      cerrarFila();
      linea += 1;
      lineaInicio = linea;
    } else {
      campo += c;
    }
  }

  // Último registro si el archivo no termina en salto de línea.
  if (campo !== '' || fila.length > 0) cerrarFila();

  // Las filas completamente vacías se ignoran.
  const noVacias = registros.filter((r) => r.valores.some((v) => v.trim() !== ''));
  const [primera, ...resto] = noVacias;

  return {
    separador,
    cabecera: primera ? primera.valores.map((v) => v.trim().toLowerCase()) : [],
    filas: resto,
  };
}

/**
 * Genera un CSV (separador ",") escapando lo necesario. Para descargar las
 * filas no creadas y corregirlas.
 */
export function generarCsv(cabecera, filas) {
  const escapar = (valor) => {
    const texto = valor === null || valor === undefined ? '' : String(valor);
    return /[",\r\n;]/.test(texto) ? `"${texto.replace(/"/g, '""')}"` : texto;
  };

  return [cabecera, ...filas].map((fila) => fila.map(escapar).join(',')).join('\r\n');
}
