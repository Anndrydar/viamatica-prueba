import BarrasDiarias from '../components/BarrasDiarias';
import { Alert, Button, Loading, PageHeader } from '../components/ui';
import { useAsync } from '../hooks/useAsync';
import { dashboardService } from '../services/dashboardService';
import { formatearNumero } from '../utils/formato';

function Indicador({ etiqueta, valor, detalle, tono }) {
  return (
    <div className={`stat ${tono ? `stat--${tono}` : ''}`}>
      <span className="stat__label">{etiqueta}</span>
      <span className="stat__value">{formatearNumero(valor)}</span>
      {detalle && <span className="stat__detail">{detalle}</span>}
    </div>
  );
}

export default function Dashboard() {
  // Los indicadores se calculan en el servidor (función fn_indicadores_dashboard).
  const { datos, cargando, error, recargar } = useAsync(() => dashboardService.indicadores());

  if (cargando && !datos) return <Loading />;

  return (
    <>
      <PageHeader
        titulo="Dashboard"
        descripcion="Cuentas, sesiones e intentos fallidos."
        acciones={<Button variant="ghost" onClick={recargar} loading={cargando}>Actualizar</Button>}
      />

      <Alert tipo="error">{error}</Alert>

      {datos && (
        <>
          <h2 className="section-title">Cuentas</h2>
          <div className="stats">
            <Indicador etiqueta="Total" valor={datos.cuentas.total} />
            <Indicador etiqueta="Activas" valor={datos.cuentas.activas} />
            <Indicador etiqueta="Inactivas" valor={datos.cuentas.inactivas} />
            <Indicador
              etiqueta="Bloqueadas"
              valor={datos.cuentas.bloqueadas}
              tono={datos.cuentas.bloqueadas > 0 ? 'warning' : undefined}
              detalle={datos.cuentas.bloqueadas > 0 ? 'Requieren desbloqueo' : undefined}
            />
          </div>

          <h2 className="section-title">Actividad</h2>
          <div className="stats">
            <Indicador etiqueta="Sesiones activas" valor={datos.sesiones.activas} />
            <Indicador etiqueta="Sesiones hoy" valor={datos.sesiones.hoy} detalle={`${formatearNumero(datos.sesiones.ultimos_7_dias)} en 7 días`} />
            <Indicador
              etiqueta="Intentos fallidos hoy"
              valor={datos.intentos_fallidos.hoy}
              detalle={`${formatearNumero(datos.intentos_fallidos.ultimos_7_dias)} en 7 días`}
            />
          </div>

          <div className="grid grid--2">
            <section className="card">
              <BarrasDiarias titulo="Sesiones iniciadas por día" datos={datos.actividad_7_dias} campo="sesiones" unidad="sesiones" />
            </section>
            <section className="card">
              <BarrasDiarias titulo="Intentos fallidos por día" datos={datos.actividad_7_dias} campo="intentos_fallidos" unidad="intentos" />
            </section>
          </div>
        </>
      )}
    </>
  );
}
