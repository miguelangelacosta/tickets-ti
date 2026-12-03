# tickets-ti
Prueba Practica aprendiz

# Sistema de Gestión de Tickets TI

Sistema web para el área de Soporte TI de una empresa. Construido como **SPA** (sin recarga de página) con **PHP 8.x puro** (sin framework), **MySQL**, **Bootstrap 5** y **JavaScript vanilla**.

Arquitectura MVC con separación por capas: rutas → controladores → servicios → repositorios → modelos → acceso a datos (PDO).

---

## Requerimientos cumplidos

- Registro de solicitudes de soporte con número automático `TK-AAAA-NNNNNN` (consecutivo anual).
- Consulta de usuarios internos por código (nombre, cargo, área); rechaza inexistentes o inactivos.
- Asignación de tickets a técnicos activos con sugerencia de menor carga y límite de 5 abiertos/en curso.
- Gestión de estados `ABIERTO → EN CURSO → CERRADO` sin saltos, sin reapertura de cerrados, y solución obligatoria al cerrar.
- Historial de cambios de estado y reasignaciones (fecha, hora, estados, observación).
- Cálculo de SLA por prioridad (Alta 4h, Media 24h, Baja 72h) y detección de vencidos / por vencer.
- Indicadores y estadísticas (carga de técnicos, tickets por estado/prioridad, cumplimiento SLA).
- API REST con encabezado `X-API-Key`, respuestas JSON uniformes y códigos HTTP adecuados.
- Seguridad: PDO con consultas preparadas, validación de servidor, protección XSS, excepciones sin trazas SQL, API Key fuera del código público y fuera del JavaScript del navegador.

---

## Tecnologías

| Capa | Tecnología |
|------|------------|
| Backend | PHP 8.x (sin framework), POO, PDO |
| Base de datos | MySQL (InnoDB, transacciones, FK, índices) |
| Frontend | HTML5, CSS3, Bootstrap 5, JavaScript ES6+ |
| Consumo API | Fetch API |
| Servidor | Apache (XAMPP) o Docker Compose |

---

## Estructura de carpetas

```
tickets-ti/
├── backend/                 # Código PHP (API + lógica de negocio)
│   ├── index.php            # Front Controller y enrutador REST
│   └── src/
│       ├── Config/             # app.php, database.php, env.php
│       ├── Core/               # Router, Request, Response, Controller, Model, Repository
│       ├── Controllers/        # Controladores de la API REST
│       ├── Models/             # Entidades del sistema
│       ├── Repositories/       # Consultas SQL con PDO preparados
│       ├── Services/           # Reglas de negocio (TicketService, SlaService, ...)
│       └── Middleware/         # ApiKeyMiddleware
├── frontend/                # SPA (frontend)
│   ├── index.html          # Plantilla de la SPA
│   └── assets/
│       ├── css/style.css
│       └── js/
│           └── app-completo.js  # SPA unificada: API + enrutador + vistas
├── database/
│   └── schema.sql          # DDL, tablas, relaciones, índices y datos de semilla
├── docs/
│   └── Prueba Tecnica practicante TI.pdf
├── .env                    # Credenciales y API Key (NO commitear)
├── .env.example            # Plantilla de variables de entorno
├── .gitignore
├── INSTALACION.md
├── index.php               # Punto de entrada raíz
├── postman_collection.json # Colección de pruebas para Postman
└── README.md
```

---

## Instalación en XAMPP (Windows 11)

1. **Copiar el proyecto** en `C:\xampp\htdocs\tickets-ti`.

2. **Configurar variables de entorno**:
   - Copiar `.env.example` a `.env` y ajustar credenciales si es necesario.
   - Por defecto usa `root` sin contraseña en `127.0.0.1:3306`, base de datos `tickets_ti`.

3. **Crear la base de datos**:
   - Abrir phpMyAdmin o la consola de MySQL de XAMPP.
   - Ejecutar el script `database/schema.sql` para crear tablas, relaciones, índices y datos de semilla.

4. **Habilitar mod_rewrite** en Apache de XAMPP (para URLs amigables de la SPA):
   - En `httpd.conf` de Apache, asegurar que `mod_rewrite` esté cargado.
   - El archivo `.htaccess` ya redirige todas las rutas al punto de entrada.

5. **Acceder**:
   - `http://localhost/tickets-ti/`

---

## API REST

Todos los endpoints requieren el encabezado `X-API-Key` (valor definido en `.env`).

| Método | Endpoint | Descripción |
|--------|----------|-------------|
| GET | `/api/tickets` | Listar tickets (filtros: `estado`, `prioridad`, `tecnico_id`, `usuario_codigo`, `vencido`, `por_vencer`) |
| GET | `/api/tickets/{numero}` | Detalle de un ticket con historial |
| POST | `/api/tickets` | Crear ticket |
| PUT | `/api/tickets/{numero}` | Editar ticket |
| DELETE | `/api/tickets/{numero}` | Eliminar ticket (solo cerrados) |
| PATCH | `/api/tickets/{numero}/estado` | Cambiar estado (requiere `solucion` al cerrar) |
| PATCH | `/api/tickets/{numero}/tecnico` | Reasignar técnico (máx. 5 abiertos/en curso) |
| GET | `/api/usuarios/{codigo}` | Consultar usuario por código |
| GET | `/api/categorias` | Listar categorías activas |
| GET | `/api/tecnicos` | Listar técnicos activos con carga |
| GET | `/api/tecnicos/sugerir` | Sugerir técnico de menor carga |
| GET | `/api/dashboard/indicadores` | Indicadores del dashboard |
| GET | `/api/dashboard/tecnicos-carga` | Carga de trabajo por técnico |

Códigos HTTP: `200`, `201`, `400`, `401`, `404`, `409`, `422`, `500`.

Formato de error uniforme:
```json
{ "error": true, "message": "...", "code": 400 }
```

---

## Seguridad de la API Key

La API Key se almacena en `.env` (fuera del repositorio, listado en `.gitignore`).

Para evitar exponerla en el JavaScript del navegador:
- PHP lee la clave del servidor y la inyecta en tiempo de renderizado en `<meta name="api-key">` dentro de `frontend/index.html`.
- El módulo `assets/js/app-completo.js` lee la clave del DOM en cada petición y la envía en el encabezado `X-API-Key`.
- Los archivos `.js` estáticos **no contienen** la clave.

---

## Reglas de negocio clave

- **Número de ticket**: `TK-AAAA-NNNNNN`, consecutivo anual, generación segura con `SELECT ... FOR UPDATE`.
- **Usuarios**: solo activos pueden ser solicitantes.
- **Técnicos**: solo activos, máximo 5 tickets abiertos/en curso, sugerencia de menor carga.
- **Estados**: `ABIERTO → EN CURSO → CERRADO`, sin saltos, sin reapertura, solución obligatoria al cerrar.
- **SLA**: Alta 4h, Media 24h, Baja 72h.
- **Historial**: auditoría de creación, cambios de estado y reasignaciones.

---

## Pruebas de aceptación

Verificar que:

1. Se crea un ticket con número `TK-AAAA-NNNNNN` único.
2. Usuario inexistente o inactivo no puede crear tickets.
3. No se permite saltar estados ni reabrir cerrados.
4. Se requiere solución al cerrar.
5. No se asigna un 6.º ticket abierto/en curso a un técnico.
6. SLA se calcula según prioridad.
7. Endpoints requieren `X-API-Key` (401 sin ella).
8. La clave no aparece en archivos `.js` estáticos.

---

## Autor

Desarrollado como prueba técnica para practicante de desarrollo de software.