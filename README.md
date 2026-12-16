# Restaurant Management System

Aplicación web de gestión de un restaurante ficticio, creada como Trabajo de Fin de Grado Superior de Desarrollo de Aplicaciones Web (DAW) en 2026.

**Autores del proyecto original:** Rubén Cabrero Borrego y Víctor (desarrollo colaborativo en frontend y backend). Esta edición de portfolio incorpora ajustes posteriores de privacidad, seguridad y documentación con asistencia de IA. No se asigna a una persona el trabajo realizado conjuntamente.

## Funcionalidades

- Carta digital, categorías, ingredientes, alérgenos y carrito.
- Registro e inicio de sesión; gestión de pedidos y reservas personales.
- Panel administrativo para platos, mesas, pedidos, reservas y configuración.
- API REST, persistencia relacional y entorno reproducible con Docker.
- Asistente opcional de consulta de carta con Python/FastAPI y OpenAI. En esta edición no realiza reservas desde el chat; se gestionan mediante el formulario autenticado.

## Arquitectura

```mermaid
flowchart LR
    U[Interfaz React + Vite] -->|HTTP / JSON| A[API Symfony 7.4]
    A -->|Doctrine ORM| D[(MySQL 8)]
    U -. consultas opcionales .-> C[FastAPI]
    C --> A
    C --> O[API de OpenAI]
    N[n8n opcional - sin flujos incluidos]
```

| Capa | Tecnologías |
| --- | --- |
| Frontend | React 19, JavaScript, Vite, CSS |
| Backend | Symfony 7.4, PHP 8.2, Doctrine ORM, Apache |
| Datos | MySQL 8, migraciones y fixtures ficticios |
| Infraestructura | Docker Compose |
| IA | Python, FastAPI, OpenAI opcional |

## Arranque local

Requisitos: Docker con Compose v2, Node.js 22 LTS (o versión compatible con Vite 7) y npm.

1. Copia `.env.example` a `.env` y establece contraseñas propias para MySQL y el administrador de demo. Genera un APP_SECRET aleatorio de al menos 32 caracteres. Para evitar problemas en la URL de conexión, usa contraseñas de base de datos alfanuméricas aleatorias largas (p. ej. hexadecimales). No publiques el archivo `.env`.
2. Arranca los servicios:

```bash
docker compose up -d --build
docker compose exec backend composer install
docker compose exec backend chown -R www-data:www-data var public/uploads
docker compose exec backend php bin/console doctrine:migrations:migrate --no-interaction
docker compose exec backend php bin/console doctrine:fixtures:load --no-interaction
```

**La carga de fixtures borra los datos existentes.** Ejecútala solo en la base de datos local desechable de demostración.

3. En otra terminal:

```bash
cd frontend
npm ci
npm run dev -- --host localhost
```

- Frontend: http://localhost:5173
- Backend: http://localhost:8000
- Panel: http://localhost:5173/admin/login
- Inicia sesión con DEMO_ADMIN_EMAIL y DEMO_ADMIN_PASSWORD definidos en .env.

La configuración publica los servicios solamente en la interfaz local. No está diseñada para desplegarse directamente en Internet.

### Asistente de IA opcional

Configura OPENAI_API_KEY solo si quieres usar el proveedor externo. No introduzcas datos personales reales ni información sensible.

```bash
docker compose --profile ia up -d --build
```

El servicio n8n puede arrancarse con el perfil `automatizacion`; el ZIP original no contiene flujos de n8n exportados, por lo que no se presenta como integración operativa.

## Seguridad y privacidad

- El volcado original de base de datos, capturas de defensa y cuentas originales no forman parte de esta edición.
- Las cuentas de demostración se generan localmente con fixtures; no hay credenciales de administrador predefinidas.
- Token firmado con caducidad de una hora, validado en el servidor; controles de rol para administración y comprobación de propiedad sobre datos personales.
- Las subidas se limitan a JPEG, PNG y WebP con tamaño máximo de 5 MB.
- El token se guarda en sessionStorage, no en localStorage. Cerrar sesión elimina la copia del navegador; no revoca de inmediato un token robado.
- No se realizan transacciones desde el chatbot. El formulario web autentica las operaciones.
- El proyecto sigue siendo una demostración académica: faltan pruebas integrales, limitación de peticiones, revocación de tokens, comprobación de concurrencia y revisión de seguridad antes de producción.
- Los recursos gráficos proceden del TFG original; las fuentes con licencia no verificada se han retirado. la autorización de los autores para compartir el proyecto no garantiza derechos sobre recursos de terceros. Verificar sus licencias antes de redistribuirlos comercialmente.

## Validación

```bash
docker compose exec backend php tests/token_smoke.php
docker compose exec backend php bin/console lint:yaml config
docker compose exec backend php bin/console doctrine:schema:validate
cd frontend
npm run build
```

Se incluye un flujo de integración continua con comprobaciones de sintaxis PHP, prueba del token y compilación del frontend. La ejecución completa con Docker debe verificarse en un entorno que disponga de Docker.

## Contacto

Rubén Cabrero Borrego — [LinkedIn](https://www.linkedin.com/in/ruben-cabrero-borrego-abb0b1131/)
