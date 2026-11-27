import { Component } from 'react';

/**
 * Evita la pantalla en blanco ante un error inesperado de renderizado.
 */
export default class ErrorBoundary extends Component {
  constructor(props) {
    super(props);
    this.state = { error: null };
  }

  static getDerivedStateFromError(error) {
    return { error };
  }

  componentDidCatch(error, info) {
    console.error('Error de interfaz:', error, info.componentStack);
  }

  render() {
    if (!this.state.error) return this.props.children;

    return (
      <main className="auth">
        <section className="auth__card" role="alert">
          <h1>Algo salió mal</h1>
          <p className="muted">Ocurrió un error inesperado. Recarga la página para continuar.</p>
          <button type="button" className="btn btn--primary" onClick={() => window.location.reload()}>
            Recargar
          </button>
        </section>
      </main>
    );
  }
}
