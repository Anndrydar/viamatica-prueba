import { describe, expect, it } from 'vitest';
import { aFilaApi, analizarCsv, enLotes, validarFila } from './importacion';

const CABECERA = 'nombres,apellidos,identificacion,fecha_nacimiento,username,password';
const valida = 'Juan Alberto,Piguave Loor,1203574901,1998-05-15,JuanP2026,Prueba#2026';

describe('analizarCsv (spec 003)', () => {
  it('CA-2: informa las columnas obligatorias que faltan', () => {
    const { columnasFaltantes, filas } = analizarCsv('nombres,apellidos,identificacion,password\nJuan,Loor,1203574901,X');

    expect(columnasFaltantes).toEqual(['username']);
    expect(filas).toEqual([]);
  });

  it('CA-1: marca cada fila como válida o con errores, con su línea', () => {
    const { filas } = analizarCsv([
      CABECERA,
      valida,
      'Fila,Con Error,123,,usuario,clave',
    ].join('\n'));

    expect(filas[0]).toMatchObject({ linea: 2, estado: 'VALIDA', mensajes: [] });
    expect(filas[1].linea).toBe(3);
    expect(filas[1].estado).toBe('ERROR');
    expect(filas[1].mensajes.length).toBeGreaterThanOrEqual(2);
  });

  it('detecta identificación y username repetidos dentro del archivo', () => {
    const { filas } = analizarCsv([
      CABECERA,
      valida,
      'Otro Nombre,Otro Apellido,1203574901,,OtroUser2026,Prueba#2026',
      'Tercero Uno,Apellido Dos,0923456781,,juanp2026,Prueba#2026',
    ].join('\n'));

    expect(filas[1]).toMatchObject({ estado: 'DUPLICADA', mensajes: ['Identificación repetida dentro del archivo.'] });
    expect(filas[2]).toMatchObject({ estado: 'DUPLICADA', mensajes: ['Username repetido dentro del archivo.'] });
  });

  it('la fecha de nacimiento es opcional pero, si viene, debe ser válida', () => {
    const { filas } = analizarCsv([
      CABECERA,
      'Juan Alberto,Piguave Loor,1203574901,,JuanP2026,Prueba#2026',
      'Ana Maria,Lopez Paz,0923456781,2026-02-30,AnaL2026X,Prueba#2026',
    ].join('\n'));

    expect(filas[0].estado).toBe('VALIDA');
    expect(filas[1].estado).toBe('ERROR');
  });

  it('acepta columnas en cualquier orden y quita espacios sobrantes', () => {
    const { filas } = analizarCsv([
      'password,username,identificacion,apellidos,nombres',
      'Prueba#2026,  JuanP2026 ,1203574901,Piguave   Loor,Juan',
    ].join('\n'));

    expect(filas[0].estado).toBe('VALIDA');
    expect(filas[0].datos).toMatchObject({ username: 'JuanP2026', apellidos: 'Piguave Loor' });
  });
});

describe('sin contraseñas (spec 007)', () => {
  it('CA-1: descarta la columna password y no la incluye en los datos', () => {
    const { columnasDescartadas, filas } = analizarCsv([CABECERA, valida].join('\n'));

    expect(columnasDescartadas).toEqual(['password']);
    expect(filas[0].estado).toBe('VALIDA');
    expect(filas[0].datos).not.toHaveProperty('password');
    expect(JSON.stringify(aFilaApi(filas[0]))).not.toContain('Prueba#2026');
  });

  it('acepta un CSV que ya no trae la columna password', () => {
    const { columnasFaltantes, filas } = analizarCsv([
      'nombres,apellidos,identificacion,fecha_nacimiento,username',
      'Juan Alberto,Piguave Loor,1203574901,1998-05-15,JuanP2026',
    ].join('\n'));

    expect(columnasFaltantes).toEqual([]);
    expect(filas[0].estado).toBe('VALIDA');
  });
});

describe('validarFila', () => {
  it('rechaza identificaciones con cuatro dígitos iguales seguidos', () => {
    const errores = validarFila({
      nombres: 'Juan', apellidos: 'Loor', identificacion: '1111222233', username: 'JuanP2026',
    });

    expect(errores).toEqual(['La identificación debe tener 10 dígitos, sin cuatro iguales seguidos.']);
  });
});

describe('enLotes', () => {
  it('divide 450 filas en lotes de 200, 200 y 50', () => {
    const lotes = enLotes(Array.from({ length: 450 }, (_, i) => i));

    expect(lotes.map((l) => l.length)).toEqual([200, 200, 50]);
  });
});
