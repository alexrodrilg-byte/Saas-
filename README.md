# BodegaNube — Inventario de bodega como SaaS

Migración del sistema local "Bodega · Todo Energía" a un **SaaS multi-bodega** construido
estrictamente con **HTML5, CSS, JavaScript, Bootstrap, PHP y MariaDB** (sin frameworks ni Composer).

## Qué incluye
- Registro de usuarios y **creación de bodegas** (plan gratuito: 1 bodega por cuenta, 5 personas, 1,000 productos).
- **Jerarquía de accesos por bodega**: Propietario → Administrador → Consulta. Cada nivel solo gestiona niveles inferiores.
- **Administrador general** de la plataforma (panel para ver/suspender bodegas y usuarios).
- Inventario con búsqueda en vivo, productos (CRUD), movimientos con control de stock, ubicaciones, técnicos y reportes imprimibles.
- Seguridad: contraseñas con `password_hash`, consultas preparadas (PDO), tokens CSRF, escape de HTML, aislamiento por `bodega_id`.

## Instalación rápida (resumen)
1. Importar `database/01_schema.sql` y luego `database/02_datos_demo.sql` en MariaDB.
2. Crear un usuario MySQL para la base `bodeganube`.
3. Copiar `config/config.local.example.php` → `config/config.local.php` y poner tus credenciales.
4. Publicar la carpeta en Apache + PHP 8.1+ (extensiones `pdo_mysql`; `mbstring` opcional).

La guía completa para Amazon EC2 está en `docs/GUIA_DESPLIEGUE_EC2.md`.

## Cuentas de demostración
| Rol | Usuario | Contraseña |
|---|---|---|
| Administrador general (plataforma) | `admingeneral` | `Admin2026!` |
| Propietario de la bodega demo | `propietario` | `Propietario2026!` |
| Administrador de la bodega demo | `administrador` | `Administrador2026!` |
| Consulta de la bodega demo | `consulta` | `Consulta2026!` |

> Cambia estas contraseñas (o elimina las cuentas demo) si publicas el sistema más allá de la entrega escolar.
