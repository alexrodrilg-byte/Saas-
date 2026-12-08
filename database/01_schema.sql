-- =====================================================================
--  BodegaNube  ·  Esquema de base de datos (MariaDB 10.5+)
--  Modelo multi-bodega: cada bodega es un "inquilino" (tenant) aislado
--  mediante la columna bodega_id presente en todas las tablas de datos.
-- =====================================================================

SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS bodeganube
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bodeganube;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS movimientos, productos, empleados, niveles, secciones,
                     bodega_usuarios, bodegas, usuarios, roles, planes;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Catálogo de planes (por ahora solo existe el plan gratuito)
-- ---------------------------------------------------------------------
CREATE TABLE planes (
  id              TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  codigo          VARCHAR(20)  NOT NULL,
  nombre          VARCHAR(50)  NOT NULL,
  max_bodegas     SMALLINT UNSIGNED NOT NULL COMMENT 'Bodegas que un usuario puede crear con este plan',
  max_usuarios    SMALLINT UNSIGNED NOT NULL COMMENT 'Usuarios con acceso por bodega',
  max_productos   INT UNSIGNED NOT NULL COMMENT 'Productos por bodega',
  precio_mensual  DECIMAL(8,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (id),
  UNIQUE KEY uq_planes_codigo (codigo)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Roles dentro de una bodega. nivel menor = más autoridad (jerarquía)
-- ---------------------------------------------------------------------
CREATE TABLE roles (
  id           TINYINT UNSIGNED NOT NULL,
  codigo       VARCHAR(20)  NOT NULL,
  nombre       VARCHAR(40)  NOT NULL,
  nivel        TINYINT UNSIGNED NOT NULL,
  descripcion  VARCHAR(200) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_roles_codigo (codigo),
  UNIQUE KEY uq_roles_nivel (nivel)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Cuentas de usuario de la plataforma
-- es_admin_general = 1 -> administrador de toda la plataforma SaaS
-- ---------------------------------------------------------------------
CREATE TABLE usuarios (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  usuario          VARCHAR(40)  NOT NULL,
  email            VARCHAR(120) NOT NULL,
  nombre_completo  VARCHAR(100) NOT NULL,
  password_hash    VARCHAR(255) NOT NULL,
  es_admin_general TINYINT(1)   NOT NULL DEFAULT 0,
  estado           ENUM('activo','suspendido') NOT NULL DEFAULT 'activo',
  created_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ultimo_acceso    DATETIME     NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_usuarios_usuario (usuario),
  UNIQUE KEY uq_usuarios_email (email)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Bodegas (inquilinos del SaaS)
-- ---------------------------------------------------------------------
CREATE TABLE bodegas (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre          VARCHAR(100) NOT NULL,
  descripcion     VARCHAR(255) NULL,
  plan_id         TINYINT UNSIGNED NOT NULL,
  propietario_id  INT UNSIGNED NOT NULL,
  estado          ENUM('activa','suspendida') NOT NULL DEFAULT 'activa',
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_bodegas_propietario (propietario_id),
  CONSTRAINT fk_bodegas_plan  FOREIGN KEY (plan_id) REFERENCES planes (id),
  CONSTRAINT fk_bodegas_prop  FOREIGN KEY (propietario_id) REFERENCES usuarios (id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Membresía: qué usuario tiene acceso a qué bodega y con qué rol
-- (relación N:M entre usuarios y bodegas)
-- ---------------------------------------------------------------------
CREATE TABLE bodega_usuarios (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  bodega_id     INT UNSIGNED NOT NULL,
  usuario_id    INT UNSIGNED NOT NULL,
  rol_id        TINYINT UNSIGNED NOT NULL,
  agregado_por  INT UNSIGNED NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_membresia (bodega_id, usuario_id),
  KEY ix_membresia_usuario (usuario_id),
  CONSTRAINT fk_bu_bodega  FOREIGN KEY (bodega_id)    REFERENCES bodegas (id)  ON DELETE CASCADE,
  CONSTRAINT fk_bu_usuario FOREIGN KEY (usuario_id)   REFERENCES usuarios (id) ON DELETE CASCADE,
  CONSTRAINT fk_bu_rol     FOREIGN KEY (rol_id)       REFERENCES roles (id),
  CONSTRAINT fk_bu_agrego  FOREIGN KEY (agregado_por) REFERENCES usuarios (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Ubicaciones físicas de cada bodega
-- ---------------------------------------------------------------------
CREATE TABLE secciones (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  bodega_id  INT UNSIGNED NOT NULL,
  nombre     VARCHAR(50) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_secciones (bodega_id, nombre),
  CONSTRAINT fk_secciones_bodega FOREIGN KEY (bodega_id) REFERENCES bodegas (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE niveles (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  bodega_id  INT UNSIGNED NOT NULL,
  nombre     VARCHAR(50) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_niveles (bodega_id, nombre),
  CONSTRAINT fk_niveles_bodega FOREIGN KEY (bodega_id) REFERENCES bodegas (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Inventario
-- ---------------------------------------------------------------------
CREATE TABLE productos (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  bodega_id     INT UNSIGNED NOT NULL,
  nombre        VARCHAR(100) NOT NULL,
  sku           VARCHAR(50)  NULL,
  categoria     ENUM('Herramienta','Consumible') NOT NULL DEFAULT 'Herramienta',
  stock_actual  INT NOT NULL DEFAULT 0,
  seccion_id    INT UNSIGNED NULL,
  nivel_id      INT UNSIGNED NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_productos_sku (bodega_id, sku),
  KEY ix_productos_nombre (bodega_id, nombre),
  CONSTRAINT fk_prod_bodega  FOREIGN KEY (bodega_id)  REFERENCES bodegas (id)   ON DELETE CASCADE,
  CONSTRAINT fk_prod_seccion FOREIGN KEY (seccion_id) REFERENCES secciones (id) ON DELETE SET NULL,
  CONSTRAINT fk_prod_nivel   FOREIGN KEY (nivel_id)   REFERENCES niveles (id)   ON DELETE SET NULL
) ENGINE=InnoDB;

-- Técnicos / empleados que retiran material (no son usuarios del sistema)
CREATE TABLE empleados (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  bodega_id   INT UNSIGNED NOT NULL,
  nombre      VARCHAR(100) NOT NULL,
  activo      TINYINT(1) NOT NULL DEFAULT 1,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_empleados_bodega (bodega_id),
  CONSTRAINT fk_emp_bodega FOREIGN KEY (bodega_id) REFERENCES bodegas (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE movimientos (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  bodega_id      INT UNSIGNED NOT NULL,
  producto_id    INT UNSIGNED NOT NULL,
  empleado_id    INT UNSIGNED NULL,
  usuario_id     INT UNSIGNED NULL COMMENT 'Usuario del sistema que registró el movimiento',
  tipo_movimiento ENUM('entrada','salida') NOT NULL,
  cantidad       INT UNSIGNED NOT NULL,
  observaciones  VARCHAR(255) NULL,
  fecha_hora     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_mov_fecha (bodega_id, fecha_hora),
  KEY ix_mov_producto (producto_id),
  KEY ix_mov_empleado (empleado_id),
  CONSTRAINT fk_mov_bodega   FOREIGN KEY (bodega_id)   REFERENCES bodegas (id)   ON DELETE CASCADE,
  CONSTRAINT fk_mov_producto FOREIGN KEY (producto_id) REFERENCES productos (id) ON DELETE CASCADE,
  CONSTRAINT fk_mov_empleado FOREIGN KEY (empleado_id) REFERENCES empleados (id) ON DELETE CASCADE,
  CONSTRAINT fk_mov_usuario  FOREIGN KEY (usuario_id)  REFERENCES usuarios (id)  ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Datos base del sistema
-- ---------------------------------------------------------------------
INSERT INTO planes (id, codigo, nombre, max_bodegas, max_usuarios, max_productos, precio_mensual) VALUES
  (1, 'gratuito', 'Plan Gratuito', 1, 5, 1000, 0.00);

INSERT INTO roles (id, codigo, nombre, nivel, descripcion) VALUES
  (1, 'propietario',   'Propietario',   1, 'Control total: accesos, ajustes y eliminación de la bodega.'),
  (2, 'administrador', 'Administrador', 2, 'Gestiona inventario, movimientos, ubicaciones, técnicos y reportes. Puede dar acceso de Consulta.'),
  (3, 'consulta',      'Consulta',      3, 'Solo puede buscar y ver el inventario.');
