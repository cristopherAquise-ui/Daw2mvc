<?php
/**
 * Parámetros generales de la aplicación.
 *
 * La URL base se calcula a partir de la petición para que el mismo código
 * funcione en XAMPP, con el servidor embebido de PHP y en un hosting.
 */
$protocolo = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host      = $_SERVER['HTTP_HOST'] ?? 'localhost';
$script    = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$carpeta   = rtrim(str_replace('\\', '/', dirname($script)), '/');

if ($carpeta === '.' || $carpeta === '/') {
    $carpeta = '';
}

define('url', $protocolo . '://' . $host . $carpeta . '/');
define('default_controller', 'inicio');
define('default_action', 'index');
