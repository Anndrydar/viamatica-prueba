const fechaHora = new Intl.DateTimeFormat('es-EC', {
  dateStyle: 'medium',
  timeStyle: 'short',
});

const soloFecha = new Intl.DateTimeFormat('es-EC', { dateStyle: 'medium' });

const numero = new Intl.NumberFormat('es-EC');

export function formatearFechaHora(valor) {
  if (!valor) return '—';
  // Las fechas sin zona vienen en UTC desde Laravel.
  const texto = typeof valor === 'string' && !/[zZ]|[+-]\d\d:?\d\d$/.test(valor)
    ? `${valor.replace(' ', 'T')}Z`
    : valor;
  const fecha = new Date(texto);
  return Number.isNaN(fecha.getTime()) ? '—' : fechaHora.format(fecha);
}

export function formatearFecha(valor) {
  if (!valor) return '—';
  const fecha = new Date(`${valor}T00:00:00`);
  return Number.isNaN(fecha.getTime()) ? '—' : soloFecha.format(fecha);
}

export const formatearNumero = (valor) => numero.format(valor ?? 0);

export function nombreCompleto(usuario) {
  const persona = usuario?.persona;
  return persona ? `${persona.nombres} ${persona.apellidos}` : usuario?.username ?? '';
}

export function iniciales(usuario) {
  const persona = usuario?.persona;
  if (!persona) return (usuario?.username ?? '?').slice(0, 2).toUpperCase();
  return `${persona.nombres[0] ?? ''}${persona.apellidos[0] ?? ''}`.toUpperCase();
}

export function estadoUsuario(usuario) {
  if (usuario.bloqueado) return { clave: 'bloqueado', texto: 'Bloqueado' };
  // Spec 007: cuenta importada cuyo titular aún no crea su contraseña.
  if (usuario.pendiente_activacion) return { clave: 'pendiente', texto: 'Pendiente de activación' };
  if (!usuario.estado) return { clave: 'inactivo', texto: 'Inactivo' };
  return { clave: 'activo', texto: 'Activo' };
}
