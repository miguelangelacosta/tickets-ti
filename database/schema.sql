-- =============================================================================
-- SISTEMA DE GESTIÓN DE TICKETS TI
-- Script de instalación de la base de datos MySQL / MariaDB
--
-- Base de datos: tickets_ti
-- Archivo:     database/schema.sql
-- Motor:       InnoDB
-- Codificación: UTF8MB4
--
-- DESCRIPCIÓN:
--   Script completo, reproducible y funcional para instalar la base de datos
--   desde cero. Incluye:
--     1. Creación de la base de datos y las tablas.
--     2. Claves primarias, foráneas, UNIQUE y NOT NULL.
--     3. Índices para consultas y filtros.
--     4. Tabla de consecutivos anuales (formato TK-AAAA-NNNNNN).
--     5. Datos de semilla (usuarios, técnicos, categorías, tickets e historial).
--
-- COMPATIBILIDAD:
--   Ejecutable desde phpMyAdmin (pestaña SQL) o desde la consola de MySQL.
--   Usado tanto en XAMPP como en Docker (docker-compose monta este archivo).
--
--   Ejecución en consola (XAMPP):
--       mysql -u root tickets_ti < database/schema.sql
--
-- =============================================================================

-- Evitar errores por claves foráneas al recrear las tablas en orden descendente.
SET FOREIGN_KEY_CHECKS = 0;

-- -----------------------------------------------------------------------------
-- Base de datos
-- -----------------------------------------------------------------------------
CREATE DATABASE IF NOT EXISTS tickets_ti
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE tickets_ti;

-- Establecer codificación UTF-8 para la conexión
SET NAMES utf8mb4;

-- -----------------------------------------------------------------------------
-- Limpieza para instalación reproducible (ordena de hijas a padres)
-- -----------------------------------------------------------------------------
DROP TABLE IF EXISTS ticket_historial;
DROP TABLE IF EXISTS tickets;
DROP TABLE IF EXISTS tecnicos;
DROP TABLE IF EXISTS categorias;
DROP TABLE IF EXISTS usuarios;
DROP TABLE IF EXISTS consecutivos_anuales;

SET FOREIGN_KEY_CHECKS = 1;

-- =============================================================================
-- TABLA: usuarios
-- Personas de la organización que pueden solicitar soporte.
-- Un usuario puede ser o no técnico (tabla tecnicos).
-- =============================================================================
CREATE TABLE usuarios (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  codigo VARCHAR(20) NOT NULL COMMENT 'Código único del empleado (ej. EMP-001)',
  nombre VARCHAR(100) NOT NULL COMMENT 'Nombre completo del usuario',
  cargo VARCHAR(100) NOT NULL COMMENT 'Puesto o cargo dentro de la empresa',
  area VARCHAR(100) NOT NULL COMMENT 'Área o departamento al que pertenece',
  activo TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = activo, 0 = inactivo (no puede crear tickets)',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_usuarios_codigo (codigo),
  KEY idx_usuarios_activo (activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- TABLA: categorias
-- Categorías de los tickets (Hardware, Software, Red, Otro).
-- =============================================================================
CREATE TABLE categorias (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(100) NOT NULL COMMENT 'Nombre de la categoría',
  descripcion TEXT COMMENT 'Descripción de la categoría',
  activo TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = activo, 0 = inactivo',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_categorias_nombre (nombre),
  KEY idx_categorias_activo (activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- TABLA: tecnicos
-- Personal de soporte encargado de atender los tickets.
-- Cada técnico está vinculado a un usuario (1:1).
-- =============================================================================
CREATE TABLE tecnicos (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  usuario_id INT UNSIGNED NOT NULL COMMENT 'Usuario asociado al técnico',
  especialidad VARCHAR(100) COMMENT 'Área de especialidad del técnico',
  activo TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = activo, 0 = inactivo',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_tecnicos_usuario_id (usuario_id),
  KEY idx_tecnicos_activo (activo),
  CONSTRAINT fk_tecnicos_usuario
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
    ON DELETE RESTRICT
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- TABLA: consecutivos_anuales
-- Consecutivo de tickets por año.
-- Permite generar números con formato TK-AAAA-NNNNNN (ej. TK-2026-000001).
--
-- Requisitos cumplidos:
--   - Reinicio del consecutivo por año (clave primaria = anio).
--   - No permite números duplicados (el número de ticket es PK de tickets).
--   - Generación concurrente segura: desde PHP se usa transacción +
--     SELECT ... FOR UPDATE sobre esta tabla (ver ConsecutivoRepository).
--   - Se prepara para ser usada con transacciones y SELECT FOR UPDATE.
-- =============================================================================
CREATE TABLE consecutivos_anuales (
  anio YEAR NOT NULL COMMENT 'Año del consecutivo',
  ultimo_valor INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Último consecutivo asignado del año',
  PRIMARY KEY (anio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- TABLA: tickets
-- Solicitudes de soporte registradas en el sistema.
-- El número de ticket es la clave primaria (formato TK-AAAA-NNNNNN),
-- lo que garantiza su unicidad sin depender de MAX(id) + 1.
-- =============================================================================
CREATE TABLE tickets (
  numero VARCHAR(20) NOT NULL COMMENT 'Número único del ticket (TK-AAAA-NNNNNN)',
  usuario_codigo VARCHAR(20) NOT NULL COMMENT 'Código del usuario solicitante',
  categoria_id INT UNSIGNED NOT NULL COMMENT 'Categoría del ticket',
  tecnico_id INT UNSIGNED COMMENT 'Técnico asignado (nullable)',
  estado ENUM('ABIERTO','EN CURSO','CERRADO') NOT NULL DEFAULT 'ABIERTO',
  prioridad ENUM('Alta','Media','Baja') NOT NULL COMMENT 'Prioridad que define el SLA',
  titulo VARCHAR(200) NOT NULL COMMENT 'Título breve del ticket',
  descripcion TEXT NOT NULL COMMENT 'Descripción detallada de la solicitud',
  fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha y hora de creación',
  fecha_limite_sla DATETIME NOT NULL COMMENT 'Fecha límite de solución según SLA',
  fecha_cierre DATETIME COMMENT 'Fecha y hora de cierre (solo si estado = CERRADO)',
  solucion TEXT COMMENT 'Descripción de la solución aplicada',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (numero),
  KEY idx_tickets_usuario_codigo (usuario_codigo),
  KEY idx_tickets_categoria_id (categoria_id),
  KEY idx_tickets_tecnico_id (tecnico_id),
  KEY idx_tickets_estado (estado),
  KEY idx_tickets_prioridad (prioridad),
  KEY idx_tickets_tecnico_estado (tecnico_id, estado),
  KEY idx_tickets_fecha_limite_sla (fecha_limite_sla),
  KEY idx_tickets_fecha_creacion (fecha_creacion),
  CONSTRAINT fk_tickets_usuario_codigo
    FOREIGN KEY (usuario_codigo) REFERENCES usuarios(codigo)
    ON DELETE RESTRICT
    ON UPDATE CASCADE,
  CONSTRAINT fk_tickets_categoria
    FOREIGN KEY (categoria_id) REFERENCES categorias(id)
    ON DELETE RESTRICT
    ON UPDATE CASCADE,
  CONSTRAINT fk_tickets_tecnico
    FOREIGN KEY (tecnico_id) REFERENCES tecnicos(id)
    ON DELETE SET NULL
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- TABLA: ticket_historial
-- Auditoría de modificaciones de los tickets.
-- Registra creación, cambios de estado y reasignaciones de técnico.
-- =============================================================================
CREATE TABLE ticket_historial (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ticket_numero VARCHAR(20) NOT NULL COMMENT 'Ticket relacionado',
  fecha_hora DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha y hora del cambio',
  estado_anterior ENUM('ABIERTO','EN CURSO','CERRADO') COMMENT 'Estado previo al cambio (nullable en creación)',
  estado_nuevo ENUM('ABIERTO','EN CURSO','CERRADO') COMMENT 'Estado resultante del cambio',
  observacion TEXT COMMENT 'Observación del cambio',
  tecnico_id INT UNSIGNED COMMENT 'Técnico responsable del cambio (nullable)',
  tipo_cambio ENUM('creacion','estado','asignacion') NOT NULL COMMENT 'Tipo de cambio registrado',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_historial_ticket (ticket_numero),
  KEY idx_historial_fecha (fecha_hora),
  KEY idx_historial_tecnico (tecnico_id),
  CONSTRAINT fk_historial_ticket
    FOREIGN KEY (ticket_numero) REFERENCES tickets(numero)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT fk_historial_tecnico
    FOREIGN KEY (tecnico_id) REFERENCES tecnicos(id)
    ON DELETE SET NULL
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- DATOS DE SEMILLA (seed data)
-- =============================================================================

-- -----------------------------------------------------
-- Usuarios: 12 registros, al menos uno inactivo (EMP-003)
-- Los usuarios 1, 4, 5 y 8 tienen registro de técnico asociado.
-- -----------------------------------------------------
INSERT INTO usuarios (codigo, nombre, cargo, area, activo) VALUES
('EMP-001', 'Ana García Pérez',      'Analista de Sistemas',      'Soporte TI',           1),
('EMP-002', 'Carlos Ruiz López',    'Contador',                'Finanzas',             1),
('EMP-003', 'María Fernández',      'Asistente Administrativo','Recursos Humanos',     0), -- usuario inactivo
('EMP-004', 'José Martínez',        'Ingeniero de Redes',      'Infraestructura',      1),
('EMP-005', 'Lucía Ramírez',        'Diseñadora Gráfica',      'Marketing',            1),
('EMP-006', 'Pedro Sánchez',        'Auxiliar de Oficina',     'Administración',       1),
('EMP-007', 'Sofía Herrera',        'Arquitecta de Software',  'Desarrollo',           1),
('EMP-008', 'Diego Morales',        'Soporte de Usuario',      'Mesa de Ayuda',        1),
('EMP-009', 'Elena Vargas',         'Coordinadora de Proyectos','PMO',                 1),
('EMP-010', 'Roberto Castro',       'Administrador de BD',     'Infraestructura',      1),
('EMP-011', 'Claudia Méndez',       'Analista de Calidad',     'QA',                   1),
('EMP-012', 'Luis Ortega',          'Pasante',                 'Soporte TI',           1);

-- -----------------------------------------------------
-- Categorías: exactamente 4 (Hardware, Software, Red, Otro)
-- -----------------------------------------------------
INSERT INTO categorias (nombre, descripcion, activo) VALUES
('Hardware', 'Problemas con equipos físicos y periféricos', 1),
('Software', 'Instalación, configuración y errores de software', 1),
('Red',      'Conectividad, internet y servicios de red',   1),
('Otro',     'Solicitudes diversas no clasificadas',        1);

-- -----------------------------------------------------
-- Técnicos: 4 registros, al menos uno inactivo (id=3, Lucía Ramírez)
-- -----------------------------------------------------
INSERT INTO tecnicos (usuario_id, especialidad, activo) VALUES
(1, 'Soporte general y hardware',                    1), -- id=1 activo
(4, 'Redes e infraestructura',                       1), -- id=2 activo
(5, 'Soporte de aplicaciones',                       0), -- id=3 inactivo
(8, 'Atención al usuario y mesa de ayuda',           1); -- id=4 activo

-- -----------------------------------------------------
-- Consecutivo anual para 2026.
-- Se siembra en 25 porque se insertan 25 tickets
-- numerados de TK-2026-000001 a TK-2026-000025.
-- El próximo ticket generado desde PHP será TK-2026-000026.
-- -----------------------------------------------------
INSERT INTO consecutivos_anuales (anio, ultimo_valor) VALUES
(2026, 25);

-- -----------------------------------------------------
-- Tickets: 25 registros.
-- Estados: ABIERTO, EN CURSO, CERRADO.
-- Prioridades: Alta, Media, Baja.
-- SLA vencido: fecha_limite_sla < NOW() y estado <> CERRADO.
-- SLA vigente: fecha_limite_sla > NOW() y estado <> CERRADO.
-- Fechas de creación en noviembre de 2026 (vencidos) y
-- 1 de diciembre de 2026 (vigentes). Hoy es 01/12/2026.
-- -----------------------------------------------------
INSERT INTO tickets (
  numero, usuario_codigo, categoria_id, tecnico_id,
  estado, prioridad, titulo, descripcion,
  fecha_creacion, fecha_limite_sla, fecha_cierre, solucion,
  created_at, updated_at
) VALUES
-- SLA VENCIDO (estado <> CERRADO y límite ya superado)
('TK-2026-000001', 'EMP-001', 1, 1, 'ABIERTO',  'Alta',  'No enciende la PC de escritorio oficina 101',
 'La computadora de escritorio no enciende tras un apagón.', '2026-11-20 08:00:00', '2026-11-20 12:00:00', NULL, NULL, '2026-11-20 08:00:00', '2026-11-20 08:00:00'),

('TK-2026-000002', 'EMP-002', 2, NULL, 'ABIERTO',  'Media', 'Error al generar reporte contable',
 'El módulo de contabilidad muestra error al generar el reporte mensual.', '2026-11-25 14:00:00', '2026-11-26 14:00:00', NULL, NULL, '2026-11-25 14:00:00', '2026-11-25 14:00:00'),

('TK-2026-000003', 'EMP-004', 3, 2, 'EN CURSO',   'Alta',  'Pérdida de conectividad en el piso 3',
 'Usuarios del piso 3 reportan falta de conexión a la red.', '2026-11-28 10:00:00', '2026-11-28 14:00:00', NULL, NULL, '2026-11-28 10:00:00', '2026-11-28 10:00:00'),

('TK-2026-000004', 'EMP-006', 1, 1, 'CERRADO',    'Baja',  'Monitor parpadeante',
 'El monitor de la estación de trabajo parpadea intermitentemente.', '2026-11-10 09:00:00', '2026-11-13 09:00:00', '2026-11-12 16:00:00', 'Se reemplazó el cable de video del monitor.', '2026-11-10 09:00:00', '2026-11-12 16:00:00'),

('TK-2026-000007', 'EMP-010', 3, 2, 'EN CURSO',   'Alta',  'Intermitencia en el VPN corporativo',
 'La conexión VPN se corta constantemente desde casa.', '2026-11-15 11:00:00', '2026-11-15 15:00:00', NULL, NULL, '2026-11-15 11:00:00', '2026-11-15 11:00:00'),

('TK-2026-000009', 'EMP-001', 1, 1, 'ABIERTO',    'Baja',  'Teclado sin algunas teclas',
 'Varias teclas del teclado no responden.', '2026-11-22 10:00:00', '2026-11-25 10:00:00', NULL, NULL, '2026-11-22 10:00:00', '2026-11-22 10:00:00'),

('TK-2026-000013', 'EMP-010', 2, 4, 'ABIERTO',    'Alta',  'Base de datos no responde',
 'El servidor de base de datos no responde a consultas.', '2026-11-18 16:00:00', '2026-11-18 20:00:00', NULL, NULL, '2026-11-18 16:00:00', '2026-11-18 16:00:00'),

('TK-2026-000014', 'EMP-011', 4, NULL, 'ABIERTO',  'Baja',  'Solicitud de licencia de software',
 'Solicitud de licencia para herramienta de diseño.', '2026-11-24 09:00:00', '2026-11-27 09:00:00', NULL, NULL, '2026-11-24 09:00:00', '2026-11-24 09:00:00'),

('TK-2026-000016', 'EMP-004', 2, 4, 'ABIERTO',    'Alta',  'Error al importar datos de Excel',
 'La importación masiva de datos al sistema falla.', '2026-11-16 09:00:00', '2026-11-16 13:00:00', NULL, NULL, '2026-11-16 09:00:00', '2026-11-16 09:00:00'),

('TK-2026-000017', 'EMP-006', 3, 2, 'ABIERTO',    'Media', 'WiFi débil en sala de juntas',
 'La señal WiFi en la sala de juntas es muy débil.', '2026-11-27 11:00:00', '2026-11-28 11:00:00', NULL, NULL, '2026-11-27 11:00:00', '2026-11-27 11:00:00'),

('TK-2026-000019', 'EMP-009', 1, 1, 'EN CURSO',   'Alta',  'Laptop con sobrecalentamiento',
 'La laptop se sobrecalienta y se apaga sola.', '2026-11-12 14:00:00', '2026-11-12 18:00:00', NULL, NULL, '2026-11-12 14:00:00', '2026-11-12 14:00:00'),

('TK-2026-000022', 'EMP-001', 4, NULL, 'ABIERTO',  'Baja',  'Solicitud de nuevo usuario de red',
 'Se solicita crear un nuevo usuario de red para personal nuevo.', '2026-11-26 09:00:00', '2026-11-29 09:00:00', NULL, NULL, '2026-11-26 09:00:00', '2026-11-26 09:00:00'),

('TK-2026-000023', 'EMP-006', 1, 1, 'ABIERTO',    'Media', 'PC muy lento',
 'La computadora de escritorio está muy lenta.', '2026-11-19 10:00:00', '2026-11-20 10:00:00', NULL, NULL, '2026-11-19 10:00:00', '2026-11-19 10:00:00'),

('TK-2026-000024', 'EMP-007', 2, 4, 'EN CURSO',   'Baja',  'Error en módulo de inventario',
 'El módulo de inventario muestra error al guardar productos.', '2026-11-23 16:00:00', '2026-11-26 16:00:00', NULL, NULL, '2026-11-23 16:00:00', '2026-11-23 16:00:00'),

('TK-2026-000025', 'EMP-002', 3, 2, 'ABIERTO',    'Alta',  'Caída de internet en sede principal',
 'No hay servicio de internet en la sede principal.', '2026-11-14 07:00:00', '2026-11-14 11:00:00', NULL, NULL, '2026-11-14 07:00:00', '2026-11-14 07:00:00'),

-- SLA VIGENTE (estado <> CERRADO y límite aún no superado; hoy es 01/12/2026)
('TK-2026-000005', 'EMP-007', 2, 4, 'ABIERTO',  'Media', 'Aplicación web lenta',
 'La aplicación web interna responde muy lento.', '2026-12-01 09:00:00', '2026-12-02 09:00:00', NULL, NULL, '2026-12-01 09:00:00', '2026-12-01 09:00:00'),

('TK-2026-000006', 'EMP-009', 4, NULL, 'ABIERTO', 'Baja',  'Acceso al servidor de archivos',
 'Solicitud de acceso a carpeta compartida del servidor.', '2026-11-30 16:00:00', '2026-12-03 16:00:00', NULL, NULL, '2026-11-30 16:00:00', '2026-11-30 16:00:00'),

('TK-2026-000010', 'EMP-006', 4, NULL, 'ABIERTO', 'Media', 'Configuración de firma de correo',
 'Solicitud de configuración de firma automática en Outlook.', '2026-12-01 10:00:00', '2026-12-02 10:00:00', NULL, NULL, '2026-12-01 10:00:00', '2026-12-01 10:00:00'),

('TK-2026-000011', 'EMP-007', 3, 2, 'EN CURSO',   'Baja',  'Cambio de puerto de red en oficina',
 'Se solicita cambiar el puerto de red de una oficina.', '2026-11-29 15:00:00', '2026-12-02 15:00:00', NULL, NULL, '2026-11-29 15:00:00', '2026-11-29 15:00:00'),

('TK-2026-000015', 'EMP-002', 1, 1, 'EN CURSO',   'Media', 'Impresora no imprime en color',
 'La impresora de oficina solo imprime en blanco y negro.', '2026-12-01 08:00:00', '2026-12-02 08:00:00', NULL, NULL, '2026-12-01 08:00:00', '2026-12-01 08:00:00'),

('TK-2026-000020', 'EMP-010', 2, NULL, 'ABIERTO', 'Media', 'Actualización de ERP fallida',
 'La actualización del módulo ERP falló durante la instalación.', '2026-12-01 11:00:00', '2026-12-02 11:00:00', NULL, NULL, '2026-12-01 11:00:00', '2026-12-01 11:00:00'),

-- Tickets CERRADO (con fecha de cierre y solución)
('TK-2026-000008', 'EMP-011', 2, 4, 'CERRADO',   'Media', 'Error de reporte en módulo de nómina',
 'El reporte de nómina muestra valores incorrectos.', '2026-11-20 08:00:00', '2026-11-21 08:00:00', '2026-11-21 07:30:00', 'Se aplicó un parche al reporte de nómina y se corrigieron los valores.', '2026-11-20 08:00:00', '2026-11-21 07:30:00'),

('TK-2026-000012', 'EMP-009', 1, 1, 'CERRADO',   'Alta',  'Laptop no enciende tras caída',
 'La laptop no enciende después de una caída accidental.', '2026-11-05 09:00:00', '2026-11-05 13:00:00', '2026-11-06 11:00:00', 'Se reemplazó la placa base de la laptop.', '2026-11-05 09:00:00', '2026-11-06 11:00:00'),

('TK-2026-000018', 'EMP-007', 4, NULL, 'CERRADO', 'Baja',  'Solicitud de accesos a la intranet',
 'Solicitud de accesos a la intranet corporativa.', '2026-11-08 10:00:00', '2026-11-11 10:00:00', '2026-11-09 14:00:00', 'Accesos a la intranet configurados correctamente.', '2026-11-08 10:00:00', '2026-11-09 14:00:00'),

('TK-2026-000021', 'EMP-011', 3, 2, 'CERRADO',   'Alta',  'Switch de piso 2 no responde',
 'El switch de red del piso 2 dejó de responder.', '2026-11-03 08:00:00', '2026-11-03 12:00:00', '2026-11-04 10:00:00', 'Se reemplazó el switch defectuoso y se restauró la conectividad.', '2026-11-03 08:00:00', '2026-11-04 10:00:00');

-- -----------------------------------------------------
-- Historial de cambios de tickets
-- Registra creación, cambios de estado y reasignaciones.
-- -----------------------------------------------------
INSERT INTO ticket_historial (
  ticket_numero, fecha_hora, estado_anterior, estado_nuevo,
  observacion, tecnico_id, tipo_cambio, created_at
) VALUES
-- TK-2026-000004 (CERRADO): creado -> EN CURSO -> CERRADO
('TK-2026-000004', '2026-11-10 09:00:00', NULL, 'ABIERTO', 'Ticket creado', 1, 'creacion', '2026-11-10 09:00:00'),
('TK-2026-000004', '2026-11-11 10:00:00', 'ABIERTO', 'EN CURSO', 'Técnico inicia diagnóstico del monitor', 1, 'estado', '2026-11-11 10:00:00'),
('TK-2026-000004', '2026-11-12 16:00:00', 'EN CURSO', 'CERRADO', 'Resuelto: se reemplazó el cable de video', 1, 'estado', '2026-11-12 16:00:00'),

-- TK-2026-000008 (CERRADO): creado -> EN CURSO -> CERRADO
('TK-2026-000008', '2026-11-20 08:00:00', NULL, 'ABIERTO', 'Ticket creado', 4, 'creacion', '2026-11-20 08:00:00'),
('TK-2026-000008', '2026-11-20 16:00:00', 'ABIERTO', 'EN CURSO', 'En análisis del reporte de nómina', 4, 'estado', '2026-11-20 16:00:00'),
('TK-2026-000008', '2026-11-21 07:30:00', 'EN CURSO', 'CERRADO', 'Parche aplicado al reporte de nómina', 4, 'estado', '2026-11-21 07:30:00'),

-- TK-2026-000012 (CERRADO): creado -> CERRADO
('TK-2026-000012', '2026-11-05 09:00:00', NULL, 'ABIERTO', 'Ticket creado', 1, 'creacion', '2026-11-05 09:00:00'),
('TK-2026-000012', '2026-11-06 11:00:00', 'ABIERTO', 'CERRADO', 'Hardware reemplazado: placa base', 1, 'estado', '2026-11-06 11:00:00'),

-- TK-2026-000018 (CERRADO): creado -> CERRADO (sin técnico asignado)
('TK-2026-000018', '2026-11-08 10:00:00', NULL, 'ABIERTO', 'Ticket creado', NULL, 'creacion', '2026-11-08 10:00:00'),
('TK-2026-000018', '2026-11-09 14:00:00', 'ABIERTO', 'CERRADO', 'Accesos a la intranet configurados', NULL, 'estado', '2026-11-09 14:00:00'),

-- TK-2026-000021 (CERRADO): creado -> CERRADO
('TK-2026-000021', '2026-11-03 08:00:00', NULL, 'ABIERTO', 'Ticket creado', 2, 'creacion', '2026-11-03 08:00:00'),
('TK-2026-000021', '2026-11-04 10:00:00', 'ABIERTO', 'CERRADO', 'Switch reemplazado, conectividad restaurada', 2, 'estado', '2026-11-04 10:00:00'),

-- TK-2026-000001 (ABIERTO, vencido): creado
('TK-2026-000001', '2026-11-20 08:00:00', NULL, 'ABIERTO', 'Ticket creado', 1, 'creacion', '2026-11-20 08:00:00'),

-- TK-2026-000005 (ABIERTO, vigente): creado
('TK-2026-000005', '2026-12-01 09:00:00', NULL, 'ABIERTO', 'Ticket creado', 4, 'creacion', '2026-12-01 09:00:00');

-- =============================================================================
-- FIN DEL SCRIPT
-- =============================================================================
