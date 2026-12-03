# 📋 INSTALACIÓN Y DESPLIEGUE — Sistema de Gestión de Tickets TI

> **Proyecto:** Sistema de Gestión de Tickets TI  
> **Versión:** 1.0 (Etapa 4 — Documentación)  
> **Entornos soportados:** XAMPP (desarrollo local) y Docker (producción/portátil)  
> **Base de datos:** `tickets_ti` (MySQL/MariaDB, InnoDB, UTF8MB4)

---

## 1. Requisitos del sistema

### Para entorno XAMPP (Windows/Linux/macOS)

| Componente | Versión mínima | Notas |
|------------|----------------|-------|
| XAMPP | 8.2+ | Incluye Apache, MySQL/MariaDB, PHP 8.x |
| PHP | 8.0+ | Con extensiones PDO, pdo_mysql, mbstring |
| MySQL / MariaDB | 5.7 / 10.4+ | Motor InnoDB, juego de caracteres utf8mb4 |
| Apache | 2.4+ | Con `mod_rewrite` habilitado |
| Navegador web | Cualquier versión moderna | Para acceder a la SPA |

### Para entorno Docker

| Componente | Versión | Notas |
|------------|---------|-------|
| Docker | 20.10+ | |
| Docker Compose | 1.29+ / v2 | |
| Git | Cualquier | Para clonar el repositorio |

---

## 2. Estructura del proyecto

```
tickets-ti/
├── .env                    # Variables de entorno reales (NO commitear)
├── .env.example            # Plantilla de variables de entorno
├── .gitignore              # Archivos excluidos de Git
├── database/
│   └── schema.sql          # Script SQL: tablas, relaciones, índices, datos semilla
├── docs/
│   └── Prueba Tecnica practicante TI.pdf
├── public/
│   ├── .htaccess           # Reescritura de URLs para la SPA
│   ├── index.php           # Front Controller y enrutador REST
│   ├── index.html          # Plantilla de la SPA (inyecta API Key)
│   └── assets/
│       ├── css/style.css
│       └── js/
│           └── app-completo.js  # SPA unificada: API + enrutador + vistas
├── src/
│   ├── Config/
│   │   ├── database.php    # Clase Database (Singleton PDO)
│   │   ├── app.php         # Constantes de la aplicación
│   │   └── env.php         # Función env() para variables de entorno
│   ├── Core/
│   │   ├── Router.php
│   │   ├── Request.php
│   │   ├── Response.php
│   │   ├── Controller.php
│   │   ├── Model.php
│   │   └── Repository.php
│   ├── Controllers/
│   │   ├── TicketController.php
│   │   ├── UsuarioController.php
│   │   ├── TecnicoController.php
│   │   └── DashboardController.php
│   ├── Models/
│   │   ├── Ticket.php
│   │   ├── Usuario.php
│   │   ├── Tecnico.php
│   │   ├── Categoria.php
│   │   ├── TicketHistorial.php
│   │   └── Consecutivo.php
│   ├── Repositories/
│   │   ├── TicketRepository.php
│   │   ├── UsuarioRepository.php
│   │   ├── TecnicoRepository.php
│   │   ├── CategoriaRepository.php
│   │   ├── TicketHistorialRepository.php
│   │   └── ConsecutivoRepository.php
│   ├── Services/
│   │   ├── TicketService.php
│   │   ├── SlaService.php
│   │   ├── HistorialService.php
│   │   ├── TecnicoService.php
│   │   └── UsuarioService.php
│   └── Middleware/
│       └── ApiKeyMiddleware.php
├── INSTALACION.md
├── postman_collection.json # Colección de pruebas para Postman
└── README.md
```

---

## 3. Instalación en XAMPP (Windows 11 / localhost)

### Paso 1: Copiar el proyecto

Copie la carpeta `tickets-ti` en el directorio de documentos de XAMPP:

```
C:\xampp\htdocs\tickets-ti
```

### Paso 2: Configurar variables de entorno

1. Copie el archivo `.env.example` a `.env`:
   ```cmd
   copy .env.example .env
   ```

2. Edite `.env` y ajuste los valores si es necesario. Por defecto para XAMPP:
   ```ini
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_NAME=tickets_ti
   DB_USER=root
   DB_PASS=

   API_KEY=tickets-ti-dev-key-2026

   APP_ENV=development
   APP_DEBUG=false
   ```

> ⚠️ **Importante:** El archivo `.env` contiene credenciales sensibles. **No lo commitee a Git.** Ya está excluido en `.gitignore`.

### Paso 3: Crear la base de datos

#### Opción A: Desde phpMyAdmin (recomendado para desarrollo)

1. Inicie Apache y MySQL desde el panel de control de XAMPP.
2. Abra su navegador y vaya a: `http://localhost/phpmyadmin/`
3. Haga clic en **Nueva** (o "New") para crear una base de datos.
   - Nombre: `tickets_ti`
   - Cotejamiento: `utf8mb4_unicode_ci`
   - Haga clic en **Crear**.
4. Seleccione la base de datos `tickets_ti` recién creada en el panel izquierdo.
5. Haga clic en la pestaña **SQL**.
6. Abra el archivo `database/schema.sql` con un editor de texto y copie TODO su contenido.
7. Pegue el contenido en el cuadro de texto de phpMyAdmin.
8. Haga clic en **Continuar** (o "Go") para ejecutar el script.

#### Opción B: Desde la consola de MySQL (XAMPP)

Abra una terminal en el directorio del proyecto y ejecute:

```cmd
C:\xampp\mysql\bin\mysql.exe -u root tickets_ti < C:\xampp\htdocs\tickets-ti\database\schema.sql
```

> ✅ El script es idempotente para una instalación limpia: borra las tablas si existen y las vuelve a crear con los datos de semilla.

### Paso 4: Habilitar mod_rewrite en Apache

El archivo `public/.htaccess` ya está configurado para redirigir todas las rutas a `index.php`. Solo necesita asegurarse de que `mod_rewrite` esté activado:

1. Abra el archivo `C:\xampp\apache\conf\httpd.conf`.
2. Busque la línea:
   ```apache
   #LoadModule rewrite_module modules/mod_rewrite.so
   ```
3. Quite el comentario (elimine el `#`):
   ```apache
   LoadModule rewrite_module modules/mod_rewrite.so
   ```
4. Guarde el archivo y **reinicie Apache** desde el panel de control de XAMPP.

### Paso 5: Verificar la instalación

1. Abra su navegador y vaya a:
   ```
   http://localhost/tickets-ti/public/
   ```
2. Debería ver la SPA del Sistema de Gestión de Tickets TI cargada.
3. Navegue por las secciones: Tickets, Consultar Usuarios, Técnicos, Indicadores.

---

## 4. Datos de semilla incluidos

El script `database/schema.sql` inserta automáticamente los siguientes datos:

| Entidad | Cantidad | Detalles |
|---------|----------|----------|
| Usuarios | 12 | Códigos `EMP-001` a `EMP-012`. 1 inactivo (`EMP-003`, María Fernández). |
| Categorías | 4 | Hardware, Software, Red, Otro (todas activas). |
| Técnicos | 4 | Vinculados a usuarios 1, 4, 5, 8. 1 inactivo (Lucía Ramírez). |
| Consecutivo anual | 1 | Año 2026, `ultimo_valor = 25`. |
| Tickets | 25 | Números `TK-2026-000001` a `TK-2026-000025`. |
| Historial | 14 | Auditoría de creación y cambios de estado. |

**Tickets por estado:** ABIERTO (14), EN CURSO (6), CERRADO (5).  
**Tickets por prioridad:** Alta (9), Media (8), Baja (8).  
**Tickets vencidos:** 14 (no cerrados, límite SLA superado).  
**Tickets dentro de SLA:** 6.

---

## 5. Endpoints de la API REST

Todos los endpoints requieren el encabezado `X-API-Key` (valor definido en `.env`).

| Método | Endpoint | Descripción | Código HTTP |
|--------|----------|-------------|-------------|
| GET | `/api/tickets` | Listar tickets (filtros: estado, prioridad, tecnico_id, usuario_codigo, vencido, por_vencer) | 200 |
| GET | `/api/tickets/{numero}` | Detalle de un ticket con historial | 200 / 404 |
| POST | `/api/tickets` | Crear ticket | 201 / 400 / 401 |
| PATCH | `/api/tickets/{numero}/estado` | Cambiar estado (requiere `solucion` al cerrar) | 200 / 400 / 404 |
| PATCH | `/api/tickets/{numero}/tecnico` | Reasignar técnico (máx. 5 abiertos/en curso) | 200 / 400 / 404 |
| GET | `/api/usuarios/{codigo}` | Consultar usuario por código | 200 / 400 / 404 |
| GET | `/api/tecnicos` | Listar técnicos activos con carga | 200 |
| GET | `/api/tecnicos/sugerir` | Sugerir técnico de menor carga | 200 |
| GET | `/api/dashboard/indicadores` | Indicadores del dashboard | 200 |
| GET | `/api/dashboard/tecnicos-carga` | Carga de trabajo por técnico | 200 |

### Formato de respuesta (éxito)

```json
{
  "error": false,
  "data": { ... }
}
```

### Formato de respuesta (error)

```json
{
  "error": true,
  "message": "Descripción del error",
  "code": 400
}
```

---

## 6. Formato de número de ticket

Los tickets se numeran automáticamente con el formato:

```
TK-AAAA-NNNNNN
```

Ejemplos: `TK-2026-000001`, `TK-2026-000026`, `TK-2026-000100`.

- El consecutivo se reinicia cada año.
- La generación es segura para entornos concurrentes (transacción + `SELECT ... FOR UPDATE` sobre la tabla `consecutivos_anuales`).
- No se utiliza `MAX(id) + 1`.

---

## 7. SLA (Acuerdo de Nivel de Servicio)

| Prioridad | Tiempo límite | Cálculo |
|-----------|---------------|---------|
| Alta | 4 horas | Desde `fecha_creacion` + 4h |
| Media | 24 horas | Desde `fecha_creacion` + 24h |
| Baja | 72 horas | Desde `fecha_creacion` + 72h |

La fecha límite se almacena en `tickets.fecha_limite_sla`. Un ticket se considera vencido si su estado no es `CERRADO` y `fecha_limite_sla < NOW()`.

---

## 8. Pruebas de verificación

Después de la instalación, verifique lo siguiente:

### 8.1. Base de datos

Desde phpMyAdmin o consola MySQL:

```sql
-- Verificar tablas
SHOW TABLES;

-- Verificar conteo de registros
SELECT COUNT(*) AS usuarios FROM usuarios;
SELECT COUNT(*) AS categorias FROM categorias;
SELECT COUNT(*) AS tecnicos FROM tecnicos;
SELECT COUNT(*) AS tickets FROM tickets;
SELECT COUNT(*) AS historial FROM ticket_historial;

-- Verificar usuarios inactivos
SELECT * FROM usuarios WHERE activo = 0;

-- Verificar técnicos inactivos
SELECT * FROM tecnicos WHERE activo = 0;

-- Verificar tickets por estado
SELECT estado, COUNT(*) FROM tickets GROUP BY estado;

-- Verificar tickets vencidos
SELECT COUNT(*) FROM tickets WHERE estado <> 'CERRADO' AND fecha_limite_sla < NOW();

-- Verificar que no hay números de ticket duplicados
SELECT numero, COUNT(*) FROM tickets GROUP BY numero HAVING COUNT(*) > 1;

-- Verificar integridad referencial (debe devolver 0 filas)
SELECT t.numero FROM tickets t LEFT JOIN usuarios u ON u.codigo = t.usuario_codigo WHERE u.codigo IS NULL;
```

### 8.2. API REST

Use `curl` o Postman para probar los endpoints. Ejemplo con `curl`:

```bash
# Listar tickets (requiere X-API-Key)
curl -H "X-API-Key: tickets-ti-dev-key-2026" \
  http://localhost/tickets-ti/public/index.php/api/tickets

# Consultar un usuario
curl -H "X-API-Key: tickets-ti-dev-key-2026" \
  http://localhost/tickets-ti/public/index.php/api/usuarios/EMP-001

# Crear un ticket
curl -X POST -H "X-API-Key: tickets-ti-dev-key-2026" \
  -H "Content-Type: application/json" \
  -d '{"usuario_codigo":"EMP-001","categoria_id":1,"prioridad":"Alta","titulo":"Prueba","descripcion":"Ticket de prueba"}' \
  http://localhost/tickets-ti/public/index.php/api/tickets
```

### 8.3. Frontend SPA

1. Vaya a `http://localhost/tickets-ti/public/`
2. Verifique que cargue la vista de tickets.
3. Pruebe crear un nuevo ticket.
4. Pruebe cambiar el estado de un ticket (ABIERTO → EN CURSO → CERRADO).
5. Pruebe asignar un técnico a un ticket.
6. Verifique el dashboard con los indicadores.

---

## 9. Solución de problemas comunes

| Problema | Causa probable | Solución |
|----------|---------------|----------|
| `Error de conexión a la base de datos` | Credenciales incorrectas en `.env` o MySQL no iniciado | Verifique `DB_HOST`, `DB_USER`, `DB_PASS` en `.env`. Inicie MySQL desde XAMPP. |
| `404 Endpoint no encontrado` | `mod_rewrite` no habilitado o ruta incorrecta | Habilite `mod_rewrite` en `httpd.conf` y reinicie Apache. Use `public/index.php` en la URL si es necesario. |
| `401 Sin API Key` | Falta el encabezado `X-API-Key` en la petición | Agregue el encabezado con el valor definido en `.env`. |
| `400 El usuario está inactivo` | El usuario solicitante tiene `activo = 0` | Use un usuario activo (verifique en `usuarios` donde `activo = 1`). |
| `400 El técnico ya tiene 5 tickets abiertos/en curso` | Límite de carga por técnico alcanzado | Asigne el ticket a otro técnico con carga disponible, o cierre algunos tickets del técnico actual. |
| `No se muestra la SPA` | Archivo `index.html` no encontrado o ruta incorrecta | Verifique que `public/index.html` exista y que Apache apunte al directorio `public/`. |
| `Error de sintaxis PHP` | Versión de PHP inferior a 8.0 | El proyecto requiere PHP 8.x. Verifique la versión en XAMPP. |

---

## 11. Seguridad

| Medida | Implementación |
|--------|---------------|
| Credenciales | Almacenadas en `.env`, excluidas de Git mediante `.gitignore` |
| API Key | Enviada en encabezado `X-API-Key`, inyectada en el HTML desde PHP, nunca hardcodeada en JS |
| Inyección SQL | Consultas preparadas con PDO (`ATTR_EMULATE_PREPARES => false`) |
| Errores | Excepciones capturadas, mensajes genéricos al cliente, trazas en `error_log` |
| XSS | Escape de salida con `htmlspecialchars` en vistas y `escapeHtml` en JavaScript |
| Cotejamiento | `utf8mb4_unicode_ci` en todas las tablas |

---

## 12. Comandos rápidos (XAMPP)

### Iniciar servicios
```cmd
# Desde el panel de control de XAMPP: inicie Apache y MySQL
```

### Ejecutar script SQL desde consola
```cmd
C:\xampp\mysql\bin\mysql.exe -u root tickets_ti < C:\xampp\htdocs\tickets-ti\database\schema.sql
```

### Verificar conexión PHP → MySQL
```cmd
php -r "require 'src/Config/env.php'; require 'src/Config/database.php'; \$db = App\Config\Database::getConnection(); echo 'Conexión OK: ' . \$db->query('SELECT DATABASE()')->fetchColumn();"
```

### Acceder a la aplicación
```
http://localhost/tickets-ti/public/
```

### Acceder a phpMyAdmin
```
http://localhost/phpmyadmin/
```

---

## 13. Resumen de archivos creados y modificados

| Archivo | Acción | Descripción |
|---------|--------|-------------|
| `database/schema.sql` | Creado (Etapa 2) | Script SQL completo: tablas, relaciones, índices, datos semilla |
| `src/Config/database.php` | Existente (Etapa 3) | Clase `Database` Singleton con PDO |
| `src/Config/app.php` | Existente (Etapa 3) | Constantes de la aplicación |
| `src/Config/env.php` | Existente (Etapa 3) | Función `env()` para variables de entorno |
| `src/Controllers/TicketController.php` | Modificado (Etapa 3) | Corrección de formato de respuesta en `index()` y `show()` |
| `public/.htaccess` | Existente | Reescritura de URLs para la SPA |
| `.env.example` | Existente | Plantilla de variables de entorno |
| `.gitignore` | Existente | Excluye `.env`, `vendor/`, logs |

---

## 13. Ejemplos de llamada a cada endpoint

Todos los ejemplos usan `http://localhost/tickets-ti/public/index.php` como base y requieren el encabezado `X-API-Key: tickets-ti-dev-key-2026`.

### Listar tickets (paginados)
```bash
curl -H "X-API-Key: tickets-ti-dev-key-2026" \
  "http://localhost/tickets-ti/public/index.php/api/tickets?page=1&per_page=10"
```

Respuesta:
```json
{
  "error": false,
  "data": [...],
  "meta": { "page": 1, "per_page": 10, "total": 25 }
}
```

### Filtrar tickets
```bash
curl -H "X-API-Key: tickets-ti-dev-key-2026" \
  "http://localhost/tickets-ti/public/index.php/api/tickets?estado=ABIERTO&prioridad=Alta&q=PC"
```

### Detalle de ticket con historial
```bash
curl -H "X-API-Key: tickets-ti-dev-key-2026" \
  "http://localhost/tickets-ti/public/index.php/api/tickets/TK-2026-000001"
```

### Crear ticket
```bash
curl -X POST -H "X-API-Key: tickets-ti-dev-key-2026" \
  -H "Content-Type: application/json" \
  -d '{"usuario_codigo":"EMP-001","categoria_id":1,"prioridad":"Alta","titulo":"Prueba","descripcion":"Ticket de prueba"}' \
  http://localhost/tickets-ti/public/index.php/api/tickets
```

### Cambiar estado (ABIERTO → EN CURSO)
```bash
curl -X PATCH -H "X-API-Key: tickets-ti-dev-key-2026" \
  -H "Content-Type: application/json" \
  -d '{"estado":"EN CURSO","observacion":"Iniciando diagnóstico"}' \
  http://localhost/tickets-ti/public/index.php/api/tickets/TK-2026-000001/estado
```

### Cerrar ticket (requiere solución)
```bash
curl -X PATCH -H "X-API-Key: tickets-ti-dev-key-2026" \
  -H "Content-Type: application/json" \
  -d '{"estado":"CERRADO","solucion":"Problema resuelto"}' \
  http://localhost/tickets-ti/public/index.php/api/tickets/TK-2026-000001/estado
```

### Reasignar técnico
```bash
curl -X PATCH -H "X-API-Key: tickets-ti-dev-key-2026" \
  -H "Content-Type: application/json" \
  -d '{"tecnico_id":1}' \
  http://localhost/tickets-ti/public/index.php/api/tickets/TK-2026-000001/tecnico
```

### Consultar usuario por código
```bash
curl -H "X-API-Key: tickets-ti-dev-key-2026" \
  "http://localhost/tickets-ti/public/index.php/api/usuarios/EMP-001"
```

### Listar técnicos activos con carga
```bash
curl -H "X-API-Key: tickets-ti-dev-key-2026" \
  "http://localhost/tickets-ti/public/index.php/api/tecnicos"
```

### Indicadores del dashboard
```bash
curl -H "X-API-Key: tickets-ti-dev-key-2026" \
  "http://localhost/tickets-ti/public/index.php/api/dashboard/indicadores"
```

---

## 14. Soporte

Para cualquier problema durante la instalación:

1. Verifique que Apache y MySQL estén ejecutándose en XAMPP.
2. Revise los registros de error de Apache: `C:\xampp\apache\logs\error.log`.
3. Revise los registros de PHP: consulte `error_log` configurado en `php.ini`.
4. Confirme que el script `database/schema.sql` se ejecutó sin errores.
5. Verifique que el archivo `.env` exista y tenga los valores correctos.

---

© Sistema de Gestión de Tickets TI — Prueba Técnica Practicante TI
