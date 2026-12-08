<?php
/**
 * Configuración de BodegaNube.
 * Para no editar este archivo en el servidor, crea config/config.local.php
 * devolviendo un arreglo con las claves que quieras sobrescribir
 * (ver config.local.example.php).
 */
return [
    'app_name' => 'BodegaNube',
    'db_host'  => getenv('DB_HOST') ?: '127.0.0.1',
    'db_name'  => getenv('DB_NAME') ?: 'bodeganube',
    'db_user'  => getenv('DB_USER') ?: 'bodeganube',
    'db_pass'  => getenv('DB_PASS') ?: 'Bodega#Nube2026',
    'timezone' => 'America/Mexico_City',
    'db_tz'    => '-06:00',   // México (sin horario de verano)
    'debug'    => false,      // true solo para depurar
];
