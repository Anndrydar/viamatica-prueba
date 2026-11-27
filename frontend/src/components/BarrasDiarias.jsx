import { useId, useState } from 'react';

const DIAS = new Intl.DateTimeFormat('es-EC', { weekday: 'short', day: 'numeric' });

/**
 * Barras verticales de una sola serie (7 días). Sin librería de gráficos:
 * barras con extremo redondeado sobre la línea base, tooltip al pasar
 * el cursor o enfocar, y una tabla equivalente para lectores de pantalla.
 */
export default function BarrasDiarias({ titulo, datos, campo, unidad }) {
  const [activo, setActivo] = useState(null);
  const id = useId();
  const maximo = Math.max(1, ...datos.map((d) => d[campo]));

  const etiqueta = (fecha) => DIAS.format(new Date(`${fecha}T00:00:00`));

  return (
    <figure className="bars" aria-labelledby={`${id}-t`}>
      <figcaption id={`${id}-t`} className="card__title">{titulo}</figcaption>

      <div className="bars__plot" aria-hidden="true">
        {datos.map((d, i) => (
          <div
            key={d.fecha}
            className="bars__col"
            onMouseEnter={() => setActivo(i)}
            onMouseLeave={() => setActivo(null)}
          >
            {activo === i && (
              <div className="bars__tip">
                <strong>{d[campo]}</strong> {unidad}
                <span>{etiqueta(d.fecha)}</span>
              </div>
            )}
            <div
              className="bars__bar"
              style={{ height: `${(d[campo] / maximo) * 100}%` }}
              data-zero={d[campo] === 0 || undefined}
            />
            <span className="bars__label">{etiqueta(d.fecha)}</span>
          </div>
        ))}
      </div>

      <table className="sr-only">
        <caption>{titulo}</caption>
        <thead><tr><th scope="col">Día</th><th scope="col">{unidad}</th></tr></thead>
        <tbody>
          {datos.map((d) => (
            <tr key={d.fecha}><td>{etiqueta(d.fecha)}</td><td>{d[campo]}</td></tr>
          ))}
        </tbody>
      </table>
    </figure>
  );
}
