<?php
/**
 * Configuración central del sitio - GMG Repuestos
 *
 * Aquí se define lo que todas las páginas necesitan: zona horaria, idioma,
 * conexión a la base de datos y claves de Mercado Pago.
 *
 * Las contraseñas y claves NO se escriben en este archivo: se leen del
 * archivo ".env" (ver backend/entorno.php y docs/procedimiento_de_despliegue.md).
 */

// Hora de Chile (el servidor de Hostinger usa UTC); ajusta solo el horario de verano.
date_default_timezone_set('America/Santiago');

// Idioma y codificación para Chile (historia E10-H14): textos en español de
// Chile (es-CL) y caracteres UTF-8 en todo el sitio.
mb_internal_encoding('UTF-8');
setlocale(LC_TIME, 'es_CL.UTF-8', 'es_CL', 'es_ES.UTF-8', 'es_ES', 'Spanish_Chile.1252');
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('Content-Language: es-CL');
}

// Lectura de claves desde el archivo .env y protecciones de conexión (HTTPS y
// cabeceras de seguridad, historia E10-H1).
require_once __DIR__ . '/entorno.php';
require_once __DIR__ . '/seguridad.php';

// Base de datos: se toma del .env de cada ambiente.
$host = gmgEnv('DB_HOST', 'localhost');
$usuario = gmgEnv('DB_USER', '');
$contrasena = gmgEnv('DB_PASS', '');
$base_datos = gmgEnv('DB_NAME', '');

// Sin excepciones de mysqli (desde PHP 8.1 tumban la página con error 500): el código
// revisa el resultado de cada consulta y los errores van al log, nunca a la página.
mysqli_report(MYSQLI_REPORT_ERROR);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

$conexion = new mysqli($host, $usuario, $contrasena, $base_datos);

// El detalle técnico va solo al log; al visitante nunca se le muestran datos de la conexión.
if ($conexion->connect_error) {
    error_log('[GMG] Error de conexión a la base de datos: ' . $conexion->connect_error);
    http_response_code(503);
    die("El sitio no está disponible en este momento. Inténtalo nuevamente en unos minutos.");
}

// utf8mb4 como la base (con "utf8" fallan los emojis).
$conexion->set_charset("utf8mb4");

// MySQL tiene su propia zona horaria (UTC): se alinea con la de PHP para que las fechas guardadas sean hora de Chile.
$conexion->query("SET time_zone = '" . date('P') . "'");

// Mercado Pago (del .env): credenciales sandbox en pruebas y reales en producción.
define('MP_PUBLIC_KEY', gmgEnv('MP_PUBLIC_KEY', ''));
define('MP_ACCESS_TOKEN', gmgEnv('MP_ACCESS_TOKEN', ''));
