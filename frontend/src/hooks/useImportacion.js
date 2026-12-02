import { useCallback, useEffect, useRef, useState } from 'react';
import { usuariosService } from '../services/usuariosService';
import { generarCsv } from '../utils/csv';
import {
  analizarCsv, aFilaApi, COLUMNAS, enLotes, MAX_BYTES, MAX_FILAS,
} from '../utils/importacion';

const REINTENTOS_429 = 3;

const esperar = (ms) => new Promise((resolver) => { setTimeout(resolver, ms); });

/**
 * Estado del asistente de carga masiva (spec 003):
 *   seleccionar → revisar → procesando → resultado
 *
 * El archivo se lee en el navegador (file.text()); al servidor solo llegan
 * las filas válidas como JSON, en lotes de 200.
 */
export function useImportacion() {
  const [paso, setPaso] = useState('seleccionar');
  const [archivo, setArchivo] = useState(null);
  const [errorArchivo, setErrorArchivo] = useState('');
  const [analisis, setAnalisis] = useState(null);
  const [progreso, setProgreso] = useState({ lote: 0, lotes: 0, enviadas: 0, total: 0, esperando: 0 });
  const [resultado, setResultado] = useState(null);
  const montado = useRef(false);

  // Se marca en el montaje (no solo al crear la ref): en desarrollo, StrictMode
  // monta, desmonta y vuelve a montar; sin esto quedaba en false y no se
  // enviaba ningún lote.
  useEffect(() => {
    montado.current = true;
    return () => { montado.current = false; };
  }, []);

  const reiniciar = useCallback(() => {
    setPaso('seleccionar');
    setArchivo(null);
    setErrorArchivo('');
    setAnalisis(null);
    setResultado(null);
  }, []);

  const seleccionar = useCallback(async (seleccionado) => {
    setErrorArchivo('');
    if (!seleccionado) return;

    if (!/\.(csv|txt)$/i.test(seleccionado.name)) {
      setErrorArchivo('El archivo debe ser .csv. En Excel: Archivo → Guardar como → CSV UTF-8.');
      return;
    }
    if (seleccionado.size > MAX_BYTES) {
      setErrorArchivo('El archivo supera los 2 MB. Divídelo en varios archivos más pequeños.');
      return;
    }

    let texto;
    try {
      texto = await seleccionado.text(); // lectura local: el archivo no se sube
    } catch {
      setErrorArchivo('No se pudo leer el archivo. Verifica que no esté abierto en otro programa.');
      return;
    }

    const analizado = analizarCsv(texto);

    if (analizado.columnasFaltantes.length) {
      setErrorArchivo(`Faltan columnas obligatorias: ${analizado.columnasFaltantes.join(', ')}. Descarga la plantilla para ver el formato.`);
      return;
    }
    if (!analizado.filas.length) {
      setErrorArchivo('El archivo no tiene filas para procesar.');
      return;
    }

    setArchivo({ nombre: seleccionado.name, tamano: seleccionado.size });
    setAnalisis(analizado);
    setPaso('revisar');
  }, []);

  // Envía un lote; ante un 429 espera lo que indique el servidor y reintenta.
  const enviarLote = useCallback(async (lote) => {
    for (let intento = 1; ; intento += 1) {
      try {
        return (await usuariosService.importarLote(lote)).data.filas;
      } catch (err) {
        if (err.status !== 429 || intento >= REINTENTOS_429) throw err;

        for (let s = err.retryAfter || 5; s > 0 && montado.current; s -= 1) {
          setProgreso((p) => ({ ...p, esperando: s }));
          await esperar(1000);
        }
        setProgreso((p) => ({ ...p, esperando: 0 }));
      }
    }
  }, []);

  const procesar = useCallback(async () => {
    const validas = analisis.filas.filter((f) => f.estado === 'VALIDA');
    const lotes = enLotes(validas.map(aFilaApi));
    const delServidor = [];

    setPaso('procesando');
    setProgreso({ lote: 0, lotes: lotes.length, enviadas: 0, total: validas.length, esperando: 0 });

    for (let i = 0; i < lotes.length && montado.current; i += 1) {
      setProgreso((p) => ({ ...p, lote: i + 1 }));
      try {
        delServidor.push(...await enviarLote(lotes[i]));
      } catch (err) {
        // Un lote fallido no detiene los demás: sus filas quedan como error.
        delServidor.push(...lotes[i].map((f) => ({
          fila: f.fila, estado: 'ERROR', mensajes: [`No se pudo enviar: ${err.message}`],
        })));
      }
      setProgreso((p) => ({ ...p, enviadas: p.enviadas + lotes[i].length }));
    }

    if (!montado.current) return;

    // Resultado final: lo del servidor + lo que el navegador ya había descartado.
    const porLinea = new Map(analisis.filas.map((f) => [f.linea, f]));
    const filas = [
      ...delServidor,
      ...analisis.filas
        .filter((f) => f.estado !== 'VALIDA')
        .map((f) => ({
          fila: f.linea,
          estado: f.estado === 'DUPLICADA' ? 'DUPLICADO' : 'ERROR',
          mensajes: f.mensajes,
        })),
    ]
      .map((f) => ({ ...f, datos: porLinea.get(f.fila)?.datos ?? {} }))
      .sort((a, b) => a.fila - b.fila);

    const contar = (estado) => filas.filter((f) => f.estado === estado).length;
    setResultado({
      filas,
      resumen: { total: filas.length, creados: contar('CREADO'), duplicados: contar('DUPLICADO'), errores: contar('ERROR') },
    });
    setPaso('resultado');
  }, [analisis, enviarLote]);

  // Descarga las filas no creadas con el motivo, para corregirlas y reintentar.
  const descargarNoCreadas = useCallback(() => {
    const noCreadas = resultado.filas.filter((f) => f.estado !== 'CREADO');
    const csv = generarCsv(
      [...COLUMNAS, 'motivo'],
      noCreadas.map((f) => [...COLUMNAS.map((c) => f.datos[c] ?? ''), f.mensajes.join(' | ')]),
    );

    const url = URL.createObjectURL(new Blob([`﻿${csv}`], { type: 'text/csv;charset=utf-8' }));
    const enlace = document.createElement('a');
    enlace.href = url;
    enlace.download = 'filas_no_creadas.csv';
    enlace.click();
    URL.revokeObjectURL(url);
  }, [resultado]);

  return {
    paso,
    archivo,
    errorArchivo,
    analisis,
    progreso,
    resultado,
    maxFilas: MAX_FILAS,
    seleccionar,
    procesar,
    reiniciar,
    descargarNoCreadas,
  };
}
