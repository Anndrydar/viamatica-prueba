import { useRef, useState } from 'react';
import { Link } from 'react-router-dom';
import { erroresDeCampo } from '../api/client';
import Icon from '../components/Icon';
import { Alert, Badge, Button, PageHeader } from '../components/ui';
import { usuariosService } from '../services/usuariosService';

const PLANTILLA = [
  'nombres,apellidos,identificacion,fecha_nacimiento,username,password',
  'Juan Alberto,Piguave Loor,1203574901,1998-05-15,JuanP2026,Prueba#2026',
].join('\n');

const ESTADOS = {
  CREADO: { tipo: 'activo', texto: 'Creado' },
  DUPLICADO: { tipo: 'neutral', texto: 'Ya existía' },
  ERROR: { tipo: 'bloqueado', texto: 'Error' },
};

export default function Importar() {
  const input = useRef(null);
  const [archivo, setArchivo] = useState(null);
  const [arrastrando, setArrastrando] = useState(false);
  const [resultado, setResultado] = useState(null);
  const [soloProblemas, setSoloProblemas] = useState(false);
  const [error, setError] = useState('');
  const [enviando, setEnviando] = useState(false);

  const seleccionar = (lista) => {
    const elegido = lista?.[0];
    setError('');
    setResultado(null);

    if (!elegido) return;
    if (!/\.(csv|txt)$/i.test(elegido.name)) {
      setError('Selecciona un archivo .csv');
      return;
    }
    if (elegido.size > 2 * 1024 * 1024) {
      setError('El archivo supera 2 MB.');
      return;
    }
    setArchivo(elegido);
  };

  const procesar = async () => {
    setEnviando(true);
    setError('');
    try {
      const respuesta = await usuariosService.importar(archivo);
      setResultado(respuesta.data);
    } catch (err) {
      setError(erroresDeCampo(err).archivo ?? err.message);
    } finally {
      setEnviando(false);
    }
  };

  const descargarPlantilla = () => {
    const url = URL.createObjectURL(new Blob([PLANTILLA], { type: 'text/csv;charset=utf-8' }));
    const enlace = document.createElement('a');
    enlace.href = url;
    enlace.download = 'plantilla_usuarios.csv';
    enlace.click();
    URL.revokeObjectURL(url);
  };

  const filas = resultado?.filas.filter((f) => !soloProblemas || f.estado !== 'CREADO') ?? [];

  return (
    <>
      <PageHeader
        titulo="Carga masiva"
        descripcion="Crea varios usuarios a partir de un archivo CSV."
        acciones={<Button variant="ghost" icon="file" onClick={descargarPlantilla}>Descargar plantilla</Button>}
      />

      <section className="card">
        <div
          className={`dropzone ${arrastrando ? 'dropzone--active' : ''}`}
          onDragOver={(e) => {
            e.preventDefault();
            setArrastrando(true);
          }}
          onDragLeave={() => setArrastrando(false)}
          onDrop={(e) => {
            e.preventDefault();
            setArrastrando(false);
            seleccionar(e.dataTransfer.files);
          }}
        >
          <Icon name="upload" size={24} />
          <p>
            {archivo ? <strong>{archivo.name}</strong> : 'Arrastra el archivo aquí o'}{' '}
            <button type="button" className="link" onClick={() => input.current?.click()}>
              <strong>{archivo ? 'cambiar' : 'selecciónalo'}</strong>
            </button>
          </p>
          <p className="muted small">
            Columnas: nombres, apellidos, identificacion, fecha_nacimiento, username, password. Máximo 1000 filas.
          </p>
          <input
            ref={input}
            type="file"
            accept=".csv,text/csv"
            className="sr-only"
            aria-label="Archivo CSV"
            onChange={(e) => {
              seleccionar(e.target.files);
              e.target.value = '';
            }}
          />
        </div>

        <Alert tipo="error">{error}</Alert>

        <div className="form-actions">
          <Link to="/usuarios" className="link small">Volver a usuarios</Link>
          <Button onClick={procesar} disabled={!archivo} loading={enviando}>Procesar archivo</Button>
        </div>

        <p className="muted small">
          Las filas que ya existen (misma identificación o usuario) se omiten, así que puedes volver a cargar el mismo archivo sin crear duplicados.
        </p>
      </section>

      {resultado && (
        <section className="card card--flush" aria-labelledby="t-resultado">
          <div className="card__header">
            <h2 id="t-resultado" className="card__title">Resultado</h2>
            <label className="switch">
              <input type="checkbox" checked={soloProblemas} onChange={(e) => setSoloProblemas(e.target.checked)} />
              <span>Solo filas no creadas</span>
            </label>
          </div>

          <div className="stats stats--compact">
            <div className="stat"><span className="stat__label">Filas</span><span className="stat__value">{resultado.resumen.total}</span></div>
            <div className="stat"><span className="stat__label">Creados</span><span className="stat__value">{resultado.resumen.creados}</span></div>
            <div className="stat"><span className="stat__label">Ya existían</span><span className="stat__value">{resultado.resumen.duplicados}</span></div>
            <div className={`stat ${resultado.resumen.errores ? 'stat--warning' : ''}`}>
              <span className="stat__label">Con errores</span><span className="stat__value">{resultado.resumen.errores}</span>
            </div>
          </div>

          <div className="table-wrap">
            <table className="table">
              <caption className="sr-only">Detalle por fila</caption>
              <thead>
                <tr>
                  <th scope="col">Fila</th>
                  <th scope="col">Identificación</th>
                  <th scope="col">Usuario</th>
                  <th scope="col">Estado</th>
                  <th scope="col">Detalle</th>
                </tr>
              </thead>
              <tbody>
                {filas.map((fila) => (
                  <tr key={fila.fila}>
                    <td data-label="Fila">{fila.fila}</td>
                    <td data-label="Identificación">{fila.identificacion || '—'}</td>
                    <td data-label="Usuario">{fila.username || '—'}</td>
                    <td data-label="Estado"><Badge tipo={ESTADOS[fila.estado].tipo}>{ESTADOS[fila.estado].texto}</Badge></td>
                    <td data-label="Detalle">
                      {fila.estado === 'CREADO' ? (
                        <span className="cell-sub">{fila.email}</span>
                      ) : (
                        <ul className="errors">
                          {fila.mensajes.map((m) => <li key={m}>{m}</li>)}
                        </ul>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </section>
      )}
    </>
  );
}
