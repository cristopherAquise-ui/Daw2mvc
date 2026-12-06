<?php

class DataBase
{
    public static function connect(): mysqli
    {
        $ruta = getenv('STARBITES_DB_CONFIG');
        $ruta = $ruta ?: __DIR__ . '/database.local.php';
        if (!is_file($ruta) || !is_readable($ruta)) {
            self::noDisponible('Falta el archivo de configuración de la base de datos.');
        }

        $datos = require $ruta;
        if (!is_array($datos) || !isset($datos['host'], $datos['usuario'], $datos['clave'], $datos['base'], $datos['puerto'])) {
            self::noDisponible('La configuración de la base de datos está incompleta.');
        }

        try {
            $conexion = @new mysqli($datos['host'], $datos['usuario'], $datos['clave'], $datos['base'], (int) $datos['puerto']);
            if ($conexion->connect_errno || !$conexion->set_charset('utf8mb4')) {
                self::noDisponible('Falló la conexión a MySQL.');
            }

            return $conexion;
        } catch (mysqli_sql_exception $error) {
            self::noDisponible('Falló la conexión a MySQL.');
        }
    }

    private static function noDisponible(string $mensaje): void
    {
        error_log('StarBites: ' . $mensaje);
        http_response_code(503);
        exit('La base de datos no está disponible.');
    }
}
