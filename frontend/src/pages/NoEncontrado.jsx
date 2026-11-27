import { Link } from 'react-router-dom';

export default function NoEncontrado() {
  return (
    <main className="auth">
      <section className="auth__card">
        <h1>Página no encontrada</h1>
        <p className="muted">La dirección no existe o no tienes acceso.</p>
        <Link to="/" className="link auth__link">Ir al inicio</Link>
      </section>
    </main>
  );
}
