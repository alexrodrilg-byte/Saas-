# Guía de despliegue en Amazon EC2 (Amazon Linux 2023)

## 1. Crear la instancia
- AMI: **Amazon Linux 2023**, tipo `t3.micro` o `t2.micro` (capa gratuita).
- Grupo de seguridad: **SSH (22)** solo desde tu IP, **HTTP (80)** desde cualquier lugar (y **HTTPS 443** si usarás dominio).
- Asigna una **IP elástica** para que la dirección no cambie al reiniciar.

## 2. Instalar Apache, PHP y MariaDB
```bash
sudo dnf update -y
sudo dnf install -y httpd php8.2 php8.2-mysqlnd php8.2-mbstring mariadb105-server unzip
sudo systemctl enable --now httpd mariadb php-fpm
sudo mysql_secure_installation        # define la clave de root de MariaDB
```

## 3. Subir y descomprimir el proyecto
```bash
# desde tu computadora
scp -i tu-llave.pem bodeganube.zip ec2-user@IP_PUBLICA:~
# en el servidor
sudo unzip ~/bodeganube.zip -d /var/www/html/
sudo chown -R apache:apache /var/www/html
```
(Si lo descomprimes dentro de una subcarpeta, el sistema detecta la ruta automáticamente.)

## 4. Crear la base de datos
```bash
cd /var/www/html/database
sudo mysql < 01_schema.sql
sudo mysql < 02_datos_demo.sql
sudo mysql -e "CREATE USER 'bodeganube'@'localhost' IDENTIFIED BY 'TU_CLAVE_SEGURA';
               GRANT ALL ON bodeganube.* TO 'bodeganube'@'localhost'; FLUSH PRIVILEGES;"
```

## 5. Configurar credenciales
```bash
cd /var/www/html/config
sudo cp config.local.example.php config.local.php
sudo nano config.local.php            # pon db_user, db_pass
```

## 6. Permitir .htaccess (protege config/, includes/, database/)
En `/etc/httpd/conf/httpd.conf`, dentro de `<Directory "/var/www/html">` cambia
`AllowOverride None` por `AllowOverride All`; luego:
```bash
sudo systemctl restart httpd
```

## 7. Probar
Abre `http://IP_PUBLICA/` (vista cliente) y `http://IP_PUBLICA/login.php` (acceso).

## Problemas comunes
| Síntoma | Solución |
|---|---|
| Página en blanco / error 500 | `sudo tail /var/log/httpd/error_log`; activa `'debug' => true` en `config.local.php` temporalmente |
| "Servicio no disponible" | Revisa usuario/clave de la base en `config.local.php` y que `mariadb` esté activo |
| No abre desde internet | Revisa que el grupo de seguridad permita el puerto 80 |
| Se pueden abrir `/config/` o `/database/` | Falta `AllowOverride All` (paso 6) |
