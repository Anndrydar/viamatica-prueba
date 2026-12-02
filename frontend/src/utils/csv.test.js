import { describe, expect, it } from 'vitest';
import { detectarSeparador, generarCsv, parsearCsv } from './csv';

// Spec 003, RF-2: casos que el intérprete debe soportar.
describe('parsearCsv', () => {
  it('lee una cabecera y filas separadas por coma', () => {
    const { cabecera, filas } = parsearCsv('nombres,apellidos\nJuan,Piguave\nAna,Lopez');

    expect(cabecera).toEqual(['nombres', 'apellidos']);
    expect(filas).toEqual([
      { linea: 2, valores: ['Juan', 'Piguave'] },
      { linea: 3, valores: ['Ana', 'Lopez'] },
    ]);
  });

  it('detecta el separador punto y coma (Excel en español)', () => {
    const { separador, filas } = parsearCsv('nombres;apellidos\nJuan;Piguave');

    expect(separador).toBe(';');
    expect(filas[0].valores).toEqual(['Juan', 'Piguave']);
  });

  it('respeta comas y punto y coma dentro de comillas', () => {
    const { filas } = parsearCsv('a,b\n"Piguave, Loor","x;y"');

    expect(filas[0].valores).toEqual(['Piguave, Loor', 'x;y']);
  });

  it('interpreta comillas escapadas ("")', () => {
    const { filas } = parsearCsv('a\n"Dijo ""hola"""');

    expect(filas[0].valores).toEqual(['Dijo "hola"']);
  });

  it('admite saltos de línea dentro de comillas y conserva la línea de inicio', () => {
    const { filas } = parsearCsv('a,b\n"linea uno\nlinea dos",x\nsiguiente,y');

    expect(filas[0]).toEqual({ linea: 2, valores: ['linea uno\nlinea dos', 'x'] });
    expect(filas[1].linea).toBe(4); // la fila 2 ocupó dos líneas físicas
  });

  it('quita el BOM de UTF-8 que agrega Excel', () => {
    const { cabecera } = parsearCsv('﻿nombres,apellidos\nJuan,Piguave');

    expect(cabecera[0]).toBe('nombres');
  });

  it('acepta finales de línea de Windows (\\r\\n)', () => {
    const { filas } = parsearCsv('a,b\r\n1,2\r\n3,4\r\n');

    expect(filas.map((f) => f.valores)).toEqual([['1', '2'], ['3', '4']]);
    expect(filas.map((f) => f.linea)).toEqual([2, 3]);
  });

  it('ignora filas vacías pero mantiene la numeración real de líneas', () => {
    const { filas } = parsearCsv('a\n1\n\n   \n2');

    expect(filas).toEqual([
      { linea: 2, valores: ['1'] },
      { linea: 5, valores: ['2'] },
    ]);
  });

  it('normaliza la cabecera a minúsculas y sin espacios', () => {
    const { cabecera } = parsearCsv(' Nombres , APELLIDOS \nJuan,Piguave');

    expect(cabecera).toEqual(['nombres', 'apellidos']);
  });

  it('devuelve vacío para un archivo vacío', () => {
    expect(parsearCsv('')).toEqual({ separador: ',', cabecera: [], filas: [] });
  });
});

describe('detectarSeparador', () => {
  it('no cuenta separadores dentro de comillas', () => {
    expect(detectarSeparador('"a;b;c",d,e')).toBe(',');
  });
});

describe('generarCsv', () => {
  it('escapa comas, comillas y saltos de línea, y se puede volver a leer', () => {
    const csv = generarCsv(['nombre', 'nota'], [['Piguave, Loor', 'Dijo "hola"\nadiós']]);
    const { filas } = parsearCsv(csv);

    expect(filas[0].valores).toEqual(['Piguave, Loor', 'Dijo "hola"\nadiós']);
  });
});
