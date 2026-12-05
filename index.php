<?php
/**
 * Front controller de Star Bites.
 *
 * Toda petición entra por aquí. El router busca el controlador y la acción
 * indicados en la URL (?controller=...&action=...).
 */
include_once("config/parameters.php");
include_once("helpers/formato.php");

$controllerParam = $_GET['controller'] ?? '';
$esApi = is_string($controllerParam) && strcasecmp($controllerParam, 'api') === 0;

if ($esApi) {
    session_name('StarBitesAdmin');
    ini_set('session.use_strict_mode', '1');
}

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => $esApi ? parse_url(url, PHP_URL_PATH) : '/',
    'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

/**
 * Muestra una página de error manteniendo el layout de la web.
 */
function showError($codigo, $mensaje)
{
    http_response_code($codigo);

    $codigoError  = $codigo;
    $mensajeError = $mensaje;
    $vista        = __DIR__ . '/views/error.php';

    include __DIR__ . '/views/main.php';
    exit;
}

// Si no se indica controlador, se carga el de por defecto.
if ($controllerParam === '') {
    header("Location: " . url . "?controller=" . default_controller);
    exit;
}

// ucfirst pone la primera letra en mayúscula: ?controller=usuario -> UsuarioController
$nombre_controller = ucfirst($controllerParam) . "Controller";
$controllerFile    = __DIR__ . "/controllers/" . $nombre_controller . ".php";

if (!file_exists($controllerFile)) {
    showError(404, "No existe el controller " . $nombre_controller);
}

include_once $controllerFile;

if (!class_exists($nombre_controller)) {
    showError(500, "El fichero existe pero no contiene la clase " . $nombre_controller);
}

$controller = new $nombre_controller();

$action = default_action;
if (isset($_GET['action']) && $_GET['action'] !== '') {
    $action = $_GET['action'];
}

if (!is_callable([$controller, $action])) {
    showError(404, "No existe la action \"" . $action . "\" en " . $nombre_controller);
}

// La API responde siempre en JSON.
if ($esApi) {
    header("Content-Type: application/json; charset=utf-8");
}

$controller->$action();
