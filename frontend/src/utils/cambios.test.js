import { describe, expect, it } from 'vitest';
import { calcularCambios, resumenCreacion } from './cambios';

const CAMPOS = ['nombres', 'apellidos', 'identificacion', 'fecha_nacimiento', 'username', 'password', 'estado'];

const original = {
  nombres: 'Juan Alberto',
  apellidos: 'Piguave Loor',
  identificacion: '1203574901',
  fecha_nacimiento: '1998-05-15',
  username: 'JuanP2026',
  password: '',
  estado: true,
};

describe('calcularCambios (spec 006)', () => {
  it('CA-4: lista solo los campos modificados con su valor anterior y nuevo', () => {
    const cambios = calcularCambios(original, { ...original, nombres: 'Juan Carlos', estado: false }, CAMPOS);

    expect(cambios).toEqual([
      { campo: 'nombres', etiqueta: 'Nombres', antes: 'Juan Alberto', despues: 'Juan Carlos' },
      { campo: 'estado', etiqueta: 'Cuenta', antes: 'Activa', despues: 'Inactiva' },
    ]);
  });

  it('CA-5: sin cambios devuelve una lista vacía', () => {
    expect(calcularCambios(original, { ...original }, CAMPOS)).toEqual([]);
  });

  it('espacios de más o vacío frente a null no cuentan como cambio', () => {
    const cambios = calcularCambios(
      { ...original, fecha_nacimiento: null },
      { ...original, nombres: '  Juan   Alberto ', fecha_nacimiento: '' },
      CAMPOS,
    );

    expect(cambios).toEqual([]);
  });

  it('CA-6: una contraseña nueva se informa sin mostrar su valor', () => {
    const [cambio] = calcularCambios(original, { ...original, password: 'Secreta#2027' }, CAMPOS);

    expect(cambio).toEqual({ campo: 'password', etiqueta: 'Contraseña', antes: '—', despues: 'Se cambiará (oculta)' });
    expect(JSON.stringify(cambio)).not.toContain('Secreta#2027');
  });

  it('respeta la lista de campos permitidos', () => {
    expect(calcularCambios(original, { ...original, estado: false }, ['nombres'])).toEqual([]);
  });
});

describe('resumenCreacion', () => {
  it('muestra todos los datos y oculta la contraseña', () => {
    const resumen = resumenCreacion({ ...original, password: 'Prueba#2026' }, ['nombres', 'username', 'password']);

    expect(resumen).toEqual([
      { campo: 'nombres', etiqueta: 'Nombres', valor: 'Juan Alberto' },
      { campo: 'username', etiqueta: 'Usuario', valor: 'JuanP2026' },
      { campo: 'password', etiqueta: 'Contraseña', valor: 'Definida (oculta)' },
    ]);
  });
});
