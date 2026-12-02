import { useRef, useState } from 'react';
import { Link } from 'react-router-dom';
import Icon from '../components/Icon';
import { Alert, Badge, Button, ConfirmDialog, PageHeader } from '../components/ui';
import { useImportacion } from '../hooks/useImportacion';
import { generarCsv } from '../utils/csv';
import { COLUMNAS } from '../utils/importacion';

// Spec 007: sin contraseñas; cada usuario crea la suya con su enlace.
const PLANTILLA = generarCsv(COLUMNAS, [
  ['Juan Alberto', 'Piguave Loor', '1203574901', '1998-05-15', 'JuanP2026'],
]);

const ESTADOS = {
  VALIDA: { tipo: 'activo', texto: 'Lista' },
  CREADO: { tipo: 'activo', texto: 'Creado' },
  DUPLICADA: { tipo: 'neutral', texto: 'Repetida' },
  DUPLICADO: { tipo: 'neutral', texto: 'Ya existía' },
  ERROR: { tipo: 'bloqueado', texto: 'Con errores' },
};

const PASOS = [
  { id: 'seleccionar', texto: 'Seleccionar archivo' },
  { id: 'revisar', texto: 'Revisar' },
  { id: 'resultado', texto: 'Resultado' },
];

function Pasos({ actual }) {
  const indice = PASOS.findIndex((p) => p.id === (actual === 'procesando' ? 'resultado' : actual));

  return (
    <ol className="steps" aria-label="Pasos de la carga masiva">
      {PASOS.map((p, i) => (
        <li
          key={p.id}
          className={`steps__item ${i < indice ? 'steps__item--hecho' : ''} ${i === indice ? 'steps__item--actual' : ''}`}
          aria-current={i === indice ? 'step' : undefined}
        >
          <span className="steps__numero">{i < indice ? <Icon name="check" size={14} /> : i + 1}</span>
          <span>{p.texto}</span>
        </li>
      ))}
    </ol>
  );
}

function descargarPlantilla() {
  const url = URL.createObjectURL(new Blob([`﻿${PLANTILLA}`], { type: 'text/csv;charset=utf-8' }));
  const enlace = document.createElement('a');
  enlace.href = url;
  enlace.download = 'plantilla_usuarios.csv';
  enlace.click();
  URL.revokeObjectURL(url);
}

function TablaFilas({ filas, conDatos }) {
  return (
    <div className="table-wrap">
      <table className="table">
        <caption className="sr-only">Detalle por fila</caption>
        <thead>
          <tr>
            <th scope="col">Línea</th>
            {conDatos && <th scope="col">Nombre</th>}
            <th scope="col">Identificación</th>
            <th scope="col">Usuario</th>
            <th scope="col">Estado</th>
            <th scope="col">Detalle</th>
          </tr>
        </thead>
        <tbody>
          {filas.map((f) => {
            const datos = f.datos ?? {};
            return (
              <tr key={f.linea ?? f.fila}>
                <td data-label="Línea">{f.linea ?? f.fila}</td>
                {conDatos && <td data-label="Nombre">{[datos.nombres, datos.apellidos].filter(Boolean).join(' ') || '—'}</td>}
                <td data-label="Identificación">{datos.identificacion || '—'}</td>
                <td data-label="Usuario">{datos.username || '—'}</td>
                <td data-label="Estado"><Badge tipo={ESTADOS[f.estado].tipo}>{ESTADOS[f.estado].texto}</Badge></td>
                <td data-label="Detalle">
                  {f.estado === 'CREADO' && (
                    <span className="cell-sub">
                      {f.email}
                      {f.activacion_enviada && ' · enlace de activación enviado'}
                    </span>
                  )}
                  {f.estado === 'VALIDA' && <span className="cell-sub">Sin observaciones</span>}
                  {f.mensajes?.length > 0 && (
                    <ul className={f.estado === 'ERROR' ? 'errors' : 'notes'}>
                      {f.mensajes.map((m) => <li key={m}>{m}</li>)}
                    </ul>
                  )}
                </td>
              </tr>
            );
          })}
        </tbody>
      </table>
    </div>
  );
}

export default function Importar() {
  const input = useRef(null);
  const [arrastrando, setArrastrando] = useState(false);
  const [soloProblemas, setSoloProblemas] = useState(false);
  // Spec 006 (RF-8): confirmar antes de crear las cuentas.
  const [confirmarCarga, setConfirmarCarga] = useState(false);
  const importacion = useImportacion();
  const { paso, analisis, progreso, resultado } = importacion;

  const conteo = (estado) => analisis?.filas.filter((f) => f.estado === estado).length ?? 0;
  const validas = conteo('VALIDA');

  return (
    <>
      <PageHeader
        titulo="Carga masiva"
        descripcion="Crea varios usuarios a partir de un archivo CSV. Revisarás los datos antes de guardarlos."
        acciones={<Button variant="ghost" icon="file" onClick={descargarPlantilla}>Descargar plantilla</Button>}
      />

      <Pasos actual={paso} />

      {/* Paso 1: seleccionar */}
      {paso === 'seleccionar' && (
        <section className="card">
          <div
            className={`dropzone ${arrastrando ? 'dropzone--active' : ''}`}
            onDragOver={(e) => { e.preventDefault(); setArrastrando(true); }}
            onDragLeave={() => setArrastrando(false)}
            onDrop={(e) => {
              e.preventDefault();
              setArrastrando(false);
              importacion.seleccionar(e.dataTransfer.files?.[0]);
            }}
          >
            <Icon name="upload" size={24} />
            <p>
              Arrastra el archivo aquí o{' '}
              <button type="button" className="link" onClick={() => input.current?.click()}>
                <strong>selecciónalo</strong>
              </button>
            </p>
            <p className="muted small">
              Columnas: nombres, apellidos, identificacion, username y, opcional, fecha_nacimiento (AAAA-MM-DD).
              Máximo {importacion.maxFilas} filas. No incluyas contraseñas.
            </p>
            <input
              ref={input}
              type="file"
              accept=".csv,text/csv"
              className="sr-only"
              aria-label="Archivo CSV"
              onChange={(e) => {
                importacion.seleccionar(e.target.files?.[0]);
                e.target.value = '';
              }}
            />
          </div>

          <Alert tipo="error">{importacion.errorArchivo}</Alert>

          <p className="muted small">
            <Icon name="check" size={14} /> El archivo se lee en tu navegador: no se sube al servidor. Solo se envían las filas válidas, después de que las revises.
          </p>
          <p className="muted small">
            <Icon name="check" size={14} /> Cada persona recibirá un correo para crear su propia contraseña. Nadie más la conocerá, ni siquiera tú.
          </p>
          <Link to="/usuarios" className="link small">Volver a usuarios</Link>
        </section>
      )}

      {/* Paso 2: revisar */}
      {paso === 'revisar' && analisis && (
        <section className="card card--flush" aria-labelledby="t-revisar">
          <div className="card__header">
            <div>
              <h2 id="t-revisar" className="card__title">Revisa los datos de {importacion.archivo?.nombre}</h2>
              <p className="muted small">Solo se crearán las filas marcadas como “Lista”. Corrige las demás en tu archivo y vuelve a cargarlo.</p>
            </div>
            <label className="switch">
              <input type="checkbox" checked={soloProblemas} onChange={(e) => setSoloProblemas(e.target.checked)} />
              <span>Solo filas con problemas</span>
            </label>
          </div>

          <div className="stats stats--compact">
            <div className="stat"><span className="stat__label">Filas leídas</span><span className="stat__value">{analisis.filas.length}</span></div>
            <div className="stat"><span className="stat__label">Listas para crear</span><span className="stat__value">{validas}</span></div>
            <div className={`stat ${conteo('ERROR') ? 'stat--warning' : ''}`}>
              <span className="stat__label">Con errores</span><span className="stat__value">{conteo('ERROR')}</span>
            </div>
            <div className="stat"><span className="stat__label">Repetidas en el archivo</span><span className="stat__value">{conteo('DUPLICADA')}</span></div>
          </div>

          {analisis.columnasDescartadas.length > 0 && (
            <div className="card__body">
              <Alert tipo="info">
                Tu archivo trae la columna <strong>{analisis.columnasDescartadas.join(', ')}</strong>: se descartó y no se enviará.
                Cada persona creará su contraseña con el enlace de activación que recibirá por correo.
              </Alert>
            </div>
          )}

          {analisis.excedeMaximo && (
            <div className="card__body">
              <Alert tipo="warning">El archivo tiene más de {importacion.maxFilas} filas: solo se revisarán las primeras {importacion.maxFilas}.</Alert>
            </div>
          )}

          <TablaFilas
            conDatos
            filas={analisis.filas
              .filter((f) => !soloProblemas || f.estado !== 'VALIDA')
              .map((f) => ({ ...f, fila: f.linea }))}
          />

          <div className="card__footer form-actions">
            <Button variant="ghost" onClick={importacion.reiniciar}>Elegir otro archivo</Button>
            <Button icon="upload" onClick={() => setConfirmarCarga(true)} disabled={validas === 0}>
              {validas === 0 ? 'No hay filas listas' : `Crear ${validas} usuario${validas === 1 ? '' : 's'}`}
            </Button>
          </div>
        </section>
      )}

      {/* Procesando */}
      {paso === 'procesando' && (
        <section className="card" aria-live="polite">
          <h2 className="card__title">Creando usuarios…</h2>
          <progress className="progress" max={progreso.total} value={progreso.enviadas} aria-label="Avance de la carga" />
          <p className="muted small">
            {progreso.enviadas} de {progreso.total} filas enviadas · lote {progreso.lote} de {progreso.lotes}
          </p>
          {progreso.esperando > 0 && (
            <Alert tipo="warning">El servidor pidió esperar. Reintentando en {progreso.esperando} s…</Alert>
          )}
          <p className="muted small">No cierres esta página hasta que termine.</p>
        </section>
      )}

      {/* Paso 3: resultado */}
      {paso === 'resultado' && resultado && (
        <section className="card card--flush" aria-labelledby="t-resultado">
          <div className="card__header">
            <h2 id="t-resultado" className="card__title">Resultado</h2>
            <label className="switch">
              <input type="checkbox" checked={soloProblemas} onChange={(e) => setSoloProblemas(e.target.checked)} />
              <span>Solo filas no creadas</span>
            </label>
          </div>

          <div className="stats stats--compact">
            <div className="stat"><span className="stat__label">Creados</span><span className="stat__value">{resultado.resumen.creados}</span></div>
            <div className="stat"><span className="stat__label">Ya existían</span><span className="stat__value">{resultado.resumen.duplicados}</span></div>
            <div className={`stat ${resultado.resumen.errores ? 'stat--warning' : ''}`}>
              <span className="stat__label">Con errores</span><span className="stat__value">{resultado.resumen.errores}</span>
            </div>
          </div>

          <TablaFilas filas={resultado.filas.filter((f) => !soloProblemas || f.estado !== 'CREADO')} />

          <div className="card__footer form-actions">
            <Link to="/usuarios" className="link small">Ver usuarios</Link>
            <div className="form-actions__group">
              {resultado.resumen.creados < resultado.resumen.total && (
                <Button variant="ghost" icon="file" onClick={importacion.descargarNoCreadas}>
                  Descargar filas no creadas
                </Button>
              )}
              <Button onClick={() => { setSoloProblemas(false); importacion.reiniciar(); }}>Cargar otro archivo</Button>
            </div>
          </div>
        </section>
      )}
      <ConfirmDialog
        abierto={confirmarCarga}
        titulo={`¿Crear ${validas} usuario${validas === 1 ? '' : 's'}?`}
        mensaje={[
          `Se crearán ${validas} cuenta${validas === 1 ? '' : 's'} de tipo Usuario a partir de ${importacion.archivo?.nombre ?? 'el archivo'}.`,
          (analisis?.filas.length ?? 0) - validas > 0
            ? `${(analisis?.filas.length ?? 0) - validas} fila${(analisis?.filas.length ?? 0) - validas === 1 ? '' : 's'} con errores o repetidas no se enviará${(analisis?.filas.length ?? 0) - validas === 1 ? '' : 'n'}.`
            : '',
          'Cada persona recibirá un correo para activar su cuenta y crear su contraseña.',
        ].filter(Boolean).join(' ')}
        textoConfirmar={`Sí, crear ${validas} usuario${validas === 1 ? '' : 's'}`}
        textoCancelar="Volver a revisar"
        onConfirm={() => {
          setConfirmarCarga(false);
          importacion.procesar();
        }}
        onClose={() => setConfirmarCarga(false)}
      />
    </>
  );
}
