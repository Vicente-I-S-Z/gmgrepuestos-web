<?php
/**
 * Configuración del sistema de avisos por correo - GMG Repuestos
 *
 * Cubre dos tipos de aviso:
 *  1. Aviso al ADMINISTRADOR cuando un cliente realiza un pedido nuevo
 *     (queda "pendiente" esperando revisión/aprobación).
 *  2. Aviso al CLIENTE cuando el estado de su pedido cambia (aprobado,
 *     rechazado, etc.).
 *
 * Los correos se envían por SMTP autenticado (backend/SmtpMailer.php),
 * usando una casilla de correo real creada en hPanel (Hostinger), no
 * Gmail ni la función mail() de PHP.
 *
 * Las claves de la casilla (usuario y contraseña) se leen del archivo .env
 * (historia E10-H4). Ver backend/entorno.php.
 */
require_once __DIR__ . '/entorno.php';

// 1. Servidor SMTP de la casilla (hPanel > Correos). La clave es la de la casilla, no la de hPanel.
define('SMTP_HOST', gmgEnv('SMTP_HOST', 'smtp.hostinger.com'));
// Por defecto 465 con SSL. Si Hostinger o la red bloquean el 465, en el .env: SMTP_PORT=587 y SMTP_SECURE=tls.
define('SMTP_PORT', (int)gmgEnv('SMTP_PORT', '465'));
define('SMTP_SECURE', in_array(gmgEnv('SMTP_SECURE', 'ssl'), ['ssl', 'tls'], true) ? gmgEnv('SMTP_SECURE', 'ssl') : 'ssl');
define('SMTP_USER', gmgEnv('SMTP_USER', ''));
define('SMTP_PASS', gmgEnv('SMTP_PASS', ''));

// 2. Remitente de respaldo (se usa SMTP_USER cuando es un correo válido).
define('SMTP_FROM_EMAIL', 'Ventas@gmgrepuestos.cl');
define('SMTP_FROM_NAME', gmgEnv('SMTP_FROM_NAME', 'GMG Repuestos'));

// 3. Quién recibe el aviso de pedido nuevo (varios: separados por comas).
define('ADMIN_NOTIFICATION_EMAIL', 'Ventas@gmgrepuestos.cl');

// 4. En false no se envía ningún correo (así el checkout no espera a un SMTP sin configurar).
define('EMAIL_ENABLED', true);

// 5. Enlace al panel que va en el correo de aviso al administrador.
define('ADMIN_PANEL_URL', 'https://' . ($_SERVER['HTTP_HOST'] ?? 'tudominio.cl') . '/admin/pedidos.php');

// 6. WhatsApp que aparece en los correos al cliente (GMG no hace envíos: todo se coordina por ahí).
define('EMAIL_WHATSAPP_NUMBER', gmgEnv('WHATSAPP_NUMBER', '56900000000'));
?>
