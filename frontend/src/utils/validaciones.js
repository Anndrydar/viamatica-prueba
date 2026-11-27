// Mismas reglas que el backend. El servidor sigue siendo la fuente de verdad;
// aquí solo se adelanta el error para no esperar la respuesta.
export const REGLAS_PASSWORD = [
  { id: 'largo', texto: 'Mínimo 8 caracteres', ok: (v) => v.length >= 8 },
  { id: 'mayus', texto: 'Una letra mayúscula', ok: (v) => /[A-Z]/.test(v) },
  { id: 'signo', texto: 'Un signo (por ejemplo # o !)', ok: (v) => /[^A-Za-z0-9\s]/.test(v) },
  { id: 'espacio', texto: 'Sin espacios', ok: (v) => v.length > 0 && !/\s/.test(v) },
];

export const passwordValida = (v) => REGLAS_PASSWORD.every((r) => r.ok(v));

export const usernameValido = (v) => /^(?=.*[A-Z])(?=.*\d)[A-Za-z0-9]{8,20}$/.test(v);

export const identificacionValida = (v) => /^\d{10}$/.test(v) && !/(\d)\1{3}/.test(v);

export const emailValido = (v) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v);

export function validarUsuario(datos, { crear, esAdmin }) {
  const errores = {};
  const nombre = /^[\p{L}\s'-]+$/u;

  if (!datos.nombres?.trim()) errores.nombres = 'Ingresa los nombres.';
  else if (!nombre.test(datos.nombres.trim())) errores.nombres = 'Solo letras y espacios.';

  if (!datos.apellidos?.trim()) errores.apellidos = 'Ingresa los apellidos.';
  else if (!nombre.test(datos.apellidos.trim())) errores.apellidos = 'Solo letras y espacios.';

  if (crear || esAdmin) {
    if (!identificacionValida(datos.identificacion ?? '')) {
      errores.identificacion = '10 dígitos, sin cuatro dígitos iguales seguidos.';
    }
  }

  if (!usernameValido(datos.username ?? '')) {
    errores.username = 'De 8 a 20 letras o números, con al menos una mayúscula y un número.';
  }

  if (crear || datos.password) {
    if (!passwordValida(datos.password ?? '')) {
      errores.password = 'La contraseña no cumple los requisitos.';
    }
  }

  return errores;
}
