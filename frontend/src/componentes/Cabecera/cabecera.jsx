import { useEffect, useState } from "react";
import { Link, useNavigate } from "react-router-dom";
import "./cabecera.css";
import Logo from "../../assets/media/logoBlanco.png";
import { useCarrito } from "../../context/CarritoContext";

function Cabecera() {
  const [menuOpen, setMenuOpen] = useState(false);
  const [animarCarrito, setAnimarCarrito] = useState(false);
  const navigate = useNavigate();

  const { totalProductos } = useCarrito();

  const usuarioGuardado = sessionStorage.getItem("usuario");
  const usuario = usuarioGuardado ? JSON.parse(usuarioGuardado) : null;

  useEffect(() => {
    if (totalProductos > 0) {
      setAnimarCarrito(true);
      const timer = setTimeout(() => setAnimarCarrito(false), 280);
      return () => clearTimeout(timer);
    }
  }, [totalProductos]);

  const cerrarSesion = () => {
    sessionStorage.removeItem("usuario");
    sessionStorage.removeItem("api_token");
    navigate("/");
    window.location.reload();
  };

  return (
    <header className="cabecera">
      <div className="cabecera-izquierda">
        <Link to="/">
          <img src={Logo} alt="Logo Sons of Burger" className="logo" />
        </Link>

        <button
          className={`hamburguesa ${menuOpen ? "abierto" : ""}`}
          onClick={() => setMenuOpen(!menuOpen)}
          aria-label="Abrir menú"
          type="button"
        >
          <span />
          <span />
          <span />
        </button>
      </div>

      <nav className={`menu-principal ${menuOpen ? "activo" : ""}`}>
        <Link to="/" onClick={() => setMenuOpen(false)}>Inicio</Link>
        <Link to="/carta" onClick={() => setMenuOpen(false)}>Carta</Link>
        <Link to="/reservas" onClick={() => setMenuOpen(false)}>Reservas</Link>
        {usuario && (
          <Link to="/mis-reservas" className="enlace-mis-reservas" onClick={() => setMenuOpen(false)}>
            Mis Reservas
          </Link>
        )}
        <Link to="/contacto" onClick={() => setMenuOpen(false)}>Contacto</Link>
        {usuario && (
          <Link to="/mis-pedidos" onClick={() => setMenuOpen(false)}>Mis pedidos</Link>
        )}

        {usuario && usuario.rol === "ADMIN" && (
          <Link to="/admin" className="enlace-admin" onClick={() => setMenuOpen(false)}>
            Panel Admin
          </Link>
        )}
      </nav>

      <nav className="acceso-usuario" style={{ display: "flex", alignItems: "center", gap: "10px" }}>
        <div className="contenedor-acceso">
          <button className="boton-acceso" type="button">
            {usuario
              ? `HOLA, ${usuario.nombre.split(" ")[0].toUpperCase()}`
              : "Acceder"}
          </button>

          <div className="menu-desplegable-acceso">
            {usuario ? (
              <>
                <button
                  onClick={cerrarSesion}
                  className="opcion-acceso btn-cerrar-sesion"
                  type="button"
                  style={{
                    background: "none",
                    border: "none",
                    cursor: "pointer",
                    width: "100%",
                    textAlign: "left",
                  }}
                >
                  Cerrar sesión
                </button>
              </>
            ) : (
              <>
                <Link to="/login" className="opcion-acceso">
                  Iniciar sesión
                </Link>

                <Link to="/registrarse" className="opcion-acceso">
                  Registrarse
                </Link>
              </>
            )}
          </div>
        </div>

        {usuario && (
          <Link
            to="/carrito"
            className={`enlace-carrito-svg ${animarCarrito ? "animar" : ""}`}
          >
            <svg 
              width="26" 
              height="26" 
              viewBox="0 0 24 24" 
              fill="none" 
              stroke="currentColor" 
              strokeWidth="2" 
              strokeLinecap="round" 
              strokeLinejoin="round"
            >
              <circle cx="9" cy="21" r="1"></circle>
              <circle cx="20" cy="21" r="1"></circle>
              <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
            </svg>
            {totalProductos > 0 && (
              <span className="carrito-badge">{totalProductos}</span>
            )}
          </Link>
        )}
      </nav>
    </header>
  );
}

export default Cabecera;

/*
CAMBIOS REALIZADOS EN ESTE ARCHIVO

1. Se mantiene la lógica visual de la cabecera ya existente.
2. Se mejora la lectura del usuario desde sessionStorage para evitar errores si no hay sesión.
3. Se sustituyen los enlaces <a> por <Link> para trabajar correctamente con React Router.
4. Se mantiene el saludo personalizado mostrando el primer nombre del usuario.
5. Si el usuario tiene rol ADMIN, se muestra acceso al panel de administración.
6. Se mantiene el menú desplegable de acceso con login, registro o cierre de sesión.
7. Se añade useNavigate para redirigir al inicio al cerrar sesión.
8. Con este cambio la cabecera refleja correctamente el estado de autenticación del usuario.
*/