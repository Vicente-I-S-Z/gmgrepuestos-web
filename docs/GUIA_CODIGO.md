# Guía del código de GMG Repuestos

Guía de estudio para la presentación del Capstone. Explica cómo está armado el sitio, por dónde pasa cada flujo importante y por qué se tomaron las decisiones de seguridad. Al final hay preguntas y respuestas como las que podría hacer la comisión.

Para no perderse: cuando dice `archivo.php: funcion()`, búsquenla con Ctrl+Shift+F en VS Code.

---

## 1. Mini introducción a PHP

### 1.1 Qué es y dónde corre

PHP es un lenguaje que **corre en el servidor**, no en el navegador. Cuando alguien abre `index.php`:

1. El navegador le pide la página al servidor (Hostinger).
2. El servidor ejecuta el PHP: consulta la base de datos, arma el HTML.
3. El navegador recibe **solo el HTML resultante**. El cliente nunca ve el código PHP ni las claves.

JavaScript (`js/`) es lo contrario: corre **en el navegador** del cliente (carrito, chat, carruseles). Por eso todo lo importante (precios, stock, descuentos, permisos) se valida en PHP: lo que corre en el navegador se puede manipular.

### 1.2 Sintaxis básica

```php
<?php
$nombre = 'Óptica Swift';          // variables: siempre con $
$precio = 81000;                   // números
$stock  = null;                    // "sin valor"

$producto = ['id' => 7, 'nombre' => $nombre];   // arreglo asociativo (como un objeto JSON)
echo $producto['nombre'];                       // echo imprime en la página

function gmgFormatoPrecio($valor) {             // funciones propias
    return '$' . number_format($valor, 0, ',', '.');   // el punto "." une textos
}

if ($stock === null || $stock > 0) { ... }      // === compara valor y tipo
foreach ($productos as $p) { ... }              // recorrer listas
$x = $_POST['cantidad'] ?? 1;                   // ?? = "si no existe, usa 1"
```

PHP se puede mezclar con HTML. Así están hechas las páginas públicas:

```php
<h1><?php echo gmgH($producto['nombre']); ?></h1>
```

### 1.3 Variables especiales que usa el proyecto

| Variable | Qué trae | Dónde se usa |
| --- | --- | --- |
| `$_GET` | Datos de la dirección (`producto.php?id=7`) | Ficha de producto, filtros, buscador |
| `$_POST` | Datos de un formulario o `fetch` | Checkout, chat, panel |
| `$_FILES` | Archivos subidos | Fotos del chat y del panel |
| `$_SESSION` | Datos que se recuerdan entre páginas del mismo visitante | Login del panel, límite del chat, CSRF |
| `$_SERVER` | Datos de la petición (IP, método, host) | Seguridad, límites por IP |

### 1.4 Cómo se conecta a la base de datos (mysqli)

El proyecto usa `mysqli` con **sentencias preparadas**: la consulta y los datos viajan separados, así que un texto malicioso nunca se ejecuta como SQL.

```php
$stmt = $conexion->prepare("SELECT nombre, stock FROM repuestos WHERE id_repuesto = ?");
$stmt->bind_param("i", $id);       // "i" = entero, "s" = texto, "d" = decimal
$stmt->execute();
$fila = $stmt->get_result()->fetch_assoc();
$stmt->close();
```

`$conexion` se crea una sola vez en `backend/config.php`, y todas las páginas lo cargan con `require_once`.

### 1.5 Otras piezas que verán seguido

- `require_once 'backend/config.php';` carga otro archivo una sola vez (así se comparten funciones).
- `header('Location: login.php'); exit;` redirige a otra página y corta la ejecución.
- `json_encode([...])` responde en JSON a JavaScript (el chat, el checkout y las sugerencias funcionan así).
- `htmlspecialchars()` convierte `<` en `&lt;` para que un texto no se interprete como HTML. El proyecto lo envuelve en `gmgH()` y `gmgAdminH()`.
- `password_hash()` y `password_verify()` guardan y comprueban contraseñas sin guardarlas en texto plano.
- `error_log('[GMG] ...')` escribe errores en el registro del servidor, nunca en la pantalla del cliente.

---

## 2. Cómo está organizado el proyecto

**Stack:** PHP 8 sin framework, MariaDB/MySQL, HTML, CSS y JavaScript sin librerías ni compilación. Hosting compartido en Hostinger (Apache/LiteSpeed con `.htaccess`). La IA es la Responses API de OpenAI.

| Carpeta | Qué contiene |
| --- | --- |
| raíz | Páginas públicas: `index.php` (tienda), `producto.php` (ficha), `checkout.php` (crea el pedido y el pago), `mercadopago_return.php` (vuelta del pago), `mi-pedido.php`, `login.php`, páginas legales |
| `admin/` | Panel: dashboard, productos, pedidos, pagos, códigos, catálogo, avisos, usuarios, reportes, importar CSV |
| `backend/` | Lógica que usan todas las páginas (configuración, seguridad, datos, chat, correos) |
| `backend/parciales/` | Trozos de HTML repetidos (carrito, chat, modal de cliente) |
| `js/` | `cart.js` (carrito y checkout), `chat.js` (asistente), `tienda.js` (buscador y carruseles), `model-carousel.js`, `analitica.js` |
| `css/` | `style.css` (tienda), `chat.css`, `admin.css`, `model-carousel.css` |

### Archivos clave de `backend/`

| Archivo | Para qué sirve |
| --- | --- |
| `config.php` | Lo carga todo el sitio: zona horaria de Chile, UTF-8, lee el `.env`, aplica seguridad y abre `$conexion` |
| `entorno.php` | Lee el archivo `.env` (claves fuera del código). `gmgEnv()`, `gmgAmbiente()` |
| `seguridad.php` | HTTPS, cabeceras de seguridad (CSP), cookie de sesión segura, límites por IP |
| `auth.php` | Login del panel: `requerirAdmin()`, roles admin y vendedor, cierre por inactividad |
| `admin_ui.php` | Menú del panel, CSRF (`gmgCsrfCampo()`, `gmgCsrfValido()`), etiquetas de estado |
| `datos.php` | Consultas reutilizables (productos, pedidos, clientes), validación de RUT y teléfono |
| `pagina_publica.php` | Cabecera y pie comunes de la tienda, `gmgH()` |
| `pedido_estado.php` | Aprobar o rechazar pedidos y descontar stock |
| `pagos.php` | Registro de intentos de pago de Mercado Pago |
| `chat.php` | Punto de entrada del asistente (recibe el mensaje y responde JSON) |
| `chat_helpers.php` | Llamada a la IA, herramientas, límites, fotos, etiquetas del carrito |
| `chat_busqueda.php` | Búsqueda inteligente de repuestos (sinónimos, singular, relevancia) e historial |
| `bot_config.php` | Modelo de IA, límites del chat y el prompt de sistema |
| `email_helpers.php` + `SmtpMailer.php` | Envío de correos por SMTP propio, sin librerías |
| `auditoria.php` | Registra quién cambió qué en el panel |

### La base de datos (versión 2, normalizada)

Tablas principales:

- **Catálogo:** `repuestos`, `categorias`, `marcas`, `repuesto_imagenes` (hasta 3 fotos).
- **Vehículos:** `modelos` → `vehiculos` (versión y años) → `motores`. Un repuesto sirve para varios vehículos a través de `compatibilidades` (relación muchos a muchos).
- **Ventas:** `clientes`, `pedidos`, `pedido_detalle` (cada línea guarda una copia del nombre y el precio), `intentos_pago`, `codigos_descuento`.
- **Asistente:** `conversaciones_chat`, `mensajes_chat`, `mensaje_repuestos` (qué productos mostró cada respuesta), `base_conocimiento`, `busquedas_sin_resultado`.
- **Panel y seguridad:** `administradores`, `auditoria`, `limites_solicitudes`, `restablecer_clave`, `avisos_stock`, `banners`.
- **Vistas:** `vw_catalogo` y `vw_vehiculos` juntan tablas para consultar más fácil.

Los cambios de esquema van siempre en un script nuevo y numerado en `BD_v2/`; nunca se edita uno ya ejecutado.

---

## 3. Los flujos más importantes

### 3.1 Una página cualquiera se carga

1. La página hace `require_once 'backend/config.php'`.
2. `config.php` carga `entorno.php` (lee el `.env`) y `seguridad.php`.
3. `gmgAplicarSeguridadConexion()` redirige a HTTPS (salvo en local) y envía las cabeceras de seguridad.
4. Se abre `$conexion`. Si la base no responde, el visitante ve un mensaje genérico con código 503 y el detalle va al log.

### 3.2 Compra (carrito, checkout y Mercado Pago)

1. **Carrito (`js/cart.js`):** vive en el navegador, en `localStorage` (clave `gmg_cart`). Permite cambiar cantidades (− y +), seleccionar productos, guardar para después y aplicar un código. El tope de stock aquí es solo para avisar; la validación real es en el servidor.
2. **Datos del cliente:** el modal pide nombre, RUT, correo y celular, y exige aceptar los términos (Ley 19.496). No se pide dirección, porque GMG no hace despachos: la entrega se coordina por WhatsApp.
3. **`checkout.php`** recibe el pedido y:
   - Limita a 10 intentos por IP cada 10 minutos.
   - Valida RUT y teléfono (`gmgRutValido()`, `gmgTelefonoChile()`).
   - **Lee los precios desde la base**; nunca usa el precio que mandó el navegador.
   - Revalida el código de descuento en el servidor y lo reparte entre las líneas, para que Mercado Pago cobre el total exacto.
   - Abre una **transacción** y lee el stock con `SELECT ... FOR UPDATE`, que bloquea esas filas para que dos compras simultáneas no vean un stock viejo. Si no alcanza, cancela (`rollback`) y dice qué falta.
   - Crea el pedido (`pedidos` y `pedido_detalle`) en estado **pendiente**, antes de ir a Mercado Pago, para tener un número de pedido.
   - Crea la "preferencia" de Mercado Pago y devuelve `init_point`, la dirección de pago a la que se envía al cliente.
   - Avisa por correo al administrador **después** de responder, para que el cliente no espere al servidor de correo.
4. **`mercadopago_return.php`:** cuando el cliente vuelve, **consulta el estado real del pago a Mercado Pago** (no confía en la dirección) y lo registra en `intentos_pago`.
5. **Panel, aprobación manual (`backend/pedido_estado.php`):** al aprobar, se descuenta el stock **una sola vez** (columna `stock_descontado_en`), dentro de una transacción con `FOR UPDATE`. Si ya no hay stock, no se aprueba. El stock nunca queda negativo.

Alternativa sin pago en línea: "Finalizar por WhatsApp" arma el mensaje con el pedido.

### 3.3 Asistente virtual con IA

```
chat.js ──POST──> backend/chat.php ──> chat_helpers.php ──> OpenAI (Responses API)
   ^                                          │                     │
   │                                          │   pide la herramienta buscar_productos
   │                                          │<────────────────────┘
   │                                   chat_busqueda.php (SQL preparado contra el catálogo real)
   └──────────── JSON: texto + tarjetas de producto + acciones del carrito
```

Paso a paso en `backend/chat.php`:

0. **Límites:** 15 mensajes por minuto por sesión, más un límite por IP. Cuida el costo de la API y evita abuso.
1. **Lee el mensaje, las fotos y la sesión.** Las fotos se validan en `chatLeerImagenes()`: máximo 3, 4 MB cada una, solo JPG, PNG o WebP según su contenido real (`finfo`), no según el nombre.
2. **Historial desde la base de datos**, no desde el navegador. Si viniera del navegador, alguien podría inventar respuestas falsas del bot.
   - 2.1 Los **botones rápidos** (despacho, pagos) se responden sin llamar a la IA.
3. **IA (`chatConsultarIA()`):** se le envía el prompt de `bot_config.php` más la base de conocimiento y la lista de modelos. La IA **no recibe el catálogo completo**: pide lo que necesita con la herramienta `buscar_productos` (y `consultar_pedido` para el estado de un pedido). Reglas:
   - Presupuesto de **25 segundos**, 1 reintento y como máximo **2 rondas** de herramientas por mensaje.
   - Antes de buscar, el servidor exige modelo y año del vehículo (`chatValidarBusqueda()`), salvo que se busque por SKU u OEM.
   - Si la IA falla, el cliente recibe la salida a WhatsApp.
4. **Etiquetas en la respuesta:** la IA puede escribir `[ADD_TO_CART:ID:CANTIDAD]`, `[START_CHECKOUT]` o `[NOTIFICAR_STOCK:ID]`. El servidor las saca del texto y **solo acepta agregar al carrito productos que el bot ya mostró** en la conversación (`chatProductosPorIds()`).
5. **Responde JSON**; `chat.js` dibuja las tarjetas y llama a `window.addToCartFromChat()`.

**Búsqueda (`chat_busqueda.php`):** normaliza el texto (minúsculas, sin tildes), pasa a singular, entiende sinónimos chilenos ("balatas", "foco", "burro de arranque"), primero exige todas las palabras y, si no hay resultados, basta una. Ordena por relevancia y luego por stock. Las búsquedas sin resultado se guardan para que GMG sepa qué falta en el catálogo.

**Privacidad:** las conversaciones de más de 12 meses se borran con `backend/limpiar_chat.php` (tarea programada en Hostinger).

### 3.4 Panel de administración

- Cada página de `admin/` empieza con `requerirAdmin('../')`. Revisa que haya sesión, que la cuenta siga activa y que no haya pasado más de 30 minutos sin actividad.
- **Roles:** `admin` ve todo; `vendedor` solo productos, pedidos y avisos (`requerirRolAdmin()`).
- **Login (`login.php`):** `password_verify()` contra un hash, `session_regenerate_id(true)` al entrar y bloqueo de 15 minutos tras 5 fallos por usuario o por IP.
- **CSRF:** cada formulario lleva un código secreto (`gmgCsrfCampo()`) y cada POST lo comprueba (`gmgCsrfValido()`). Así otro sitio no puede enviar formularios al panel usando la sesión del administrador.
- **Auditoría:** los cambios importantes quedan registrados en la tabla `auditoria`.

---

## 4. Seguridad: resumen para defender

| Riesgo | Cómo se cubre | Dónde |
| --- | --- | --- |
| Inyección SQL | Sentencias preparadas (`prepare` + `bind_param`); en listas de IDs, `intval` | Todo `backend/`, `checkout.php` |
| XSS (inyectar HTML o JS) | Escapar toda salida: `gmgH()`, `gmgAdminH()`, `escapeHTML()` en JS; además, la cabecera CSP | `pagina_publica.php`, `admin_ui.php`, `js/` |
| Manipular precios o descuentos | El servidor relee precios y revalida códigos | `checkout.php` |
| Vender sin stock | Transacción + `FOR UPDATE` al comprar y al aprobar | `checkout.php`, `pedido_estado.php` |
| Falsificar el pago | Se consulta a Mercado Pago el estado real | `mercadopago_return.php` |
| CSRF en el panel | Código por sesión, comparado con `hash_equals()` | `admin_ui.php` |
| Robo de sesión | Cookie `HttpOnly`, `Secure`, `SameSite=Lax`; modo estricto; regenerar ID al entrar | `seguridad.php`, `login.php` |
| Fuerza bruta | Bloqueo tras 5 intentos; límites por IP en checkout y chat | `login.php`, `seguridad.php` |
| Claves expuestas | `.env` fuera del código y de Git; `.htaccess` bloquea `.env`, `.sql`, `.md`, `.log` | `entorno.php`, `.htaccess` |
| Archivos internos abiertos por URL | `backend/.htaccess` niega el acceso directo a la lógica interna | `backend/.htaccess` |
| Errores que revelan detalles | `display_errors` apagado; todo va a `error_log` | `config.php` |
| Abuso o costo de la IA | Límites por sesión e IP, tope de tiempo y de rondas, fotos validadas | `chat.php`, `chat_helpers.php` |

---

## 5. Preguntas y respuestas

### Generales y arquitectura

**1. ¿Por qué PHP sin framework (sin Laravel, por ejemplo)?**
El sitio corre en un hosting compartido de Hostinger, donde PHP y MySQL vienen listos y no hay que instalar nada. Sin framework no hay Composer ni dependencias que actualizar, el código es más fácil de subir (se copia la carpeta a `public_html`) y el equipo entiende cada línea. A cambio, cosas como el CSRF o el escape se implementaron a mano en funciones propias.

**2. ¿Cómo comparten código las páginas si no hay framework?**
Con `require_once`. Toda página carga `backend/config.php`, que deja lista la conexión y la seguridad; después carga lo que necesite (`datos.php`, `auth.php`, `admin_ui.php`, etc.). Las funciones llevan el prefijo `gmg` (sitio) o `chat` (asistente) para no chocar entre sí.

**3. ¿Qué hace `config.php` y por qué todas las páginas lo incluyen?**
Fija la hora de Chile y UTF-8, lee el `.env`, aplica HTTPS y las cabeceras de seguridad, y abre la conexión a MySQL. Así esa configuración está en un solo lugar.

**4. ¿Dónde están las contraseñas de la base de datos, de Mercado Pago y de OpenAI?**
En el archivo `.env`, que no está en el código ni en Git (`.gitignore`). `entorno.php` lo lee y `gmgEnv('CLAVE')` entrega cada valor. En Hostinger conviene dejarlo una carpeta más arriba de `public_html`, y además `.htaccess` bloquea su descarga. Hay un `.env` distinto para pruebas y para producción.

**5. ¿Por qué la base de datos está "normalizada"?**
Un repuesto puede servir para muchos vehículos. En vez de repetir modelo y año como texto en cada repuesto, existe la tabla `compatibilidades`, que une `repuestos` con `vehiculos`. Así un modelo se corrige en un solo lugar y se puede filtrar bien por modelo y año.

**6. ¿Por qué `pedido_detalle` guarda el nombre y el precio si ya están en `repuestos`?**
Porque el pedido es un documento histórico: si mañana cambia el precio o el nombre del repuesto, el pedido debe seguir mostrando lo que el cliente compró y pagó.

### Compra y pagos

**7. ¿Qué impide que alguien cambie el precio en el navegador y pague menos?**
`checkout.php` ignora los precios que manda el navegador. Solo usa los IDs y las cantidades, y vuelve a leer los precios desde la base. Lo mismo pasa con el código de descuento: se revalida en el servidor.

**8. ¿Qué pasa si dos personas compran la última unidad al mismo tiempo?**
En el checkout, el stock se lee dentro de una transacción con `SELECT ... FOR UPDATE`, que bloquea esas filas hasta terminar; la segunda compra espera y ve el stock actualizado. Como el stock se descuenta al **aprobar** el pedido, la aprobación vuelve a revisarlo con el mismo bloqueo. Si ya no alcanza, no se aprueba y el panel avisa qué falta.

**9. ¿Por qué el stock se descuenta al aprobar y no al comprar?**
Porque GMG revisa cada pedido a mano (coordinación por WhatsApp, pagos pendientes o rechazados). Si se descontara al comprar, los pedidos abandonados dejarían stock "fantasma". La columna `stock_descontado_en` asegura que se descuente una sola vez aunque se apruebe dos veces.

**10. ¿Qué es una transacción y para qué se usa?**
Es un grupo de cambios que se guardan todos juntos o ninguno (`begin_transaction`, luego `commit` o `rollback`). Se usa al crear el pedido (pedido más líneas) y al aprobarlo (estado, stock y auditoría), para no dejar datos a medias si algo falla.

**11. ¿Cómo sabe el sitio que el pago fue real?**
`mercadopago_return.php` no confía en los datos de la dirección de retorno (se pueden escribir a mano). Consulta directamente a la API de Mercado Pago el estado del pago y lo guarda en `intentos_pago`, con monto, número de transacción y fecha.

**12. ¿Por qué el pedido se crea antes de ir a Mercado Pago?**
Para tener un número de pedido que se envía como referencia a Mercado Pago. Así, cuando el cliente vuelve, se sabe a qué pedido corresponde el pago, y el panel ve también los pedidos que no se terminaron de pagar.

**13. ¿Cómo se reparte el descuento en Mercado Pago?**
Mercado Pago no acepta líneas con precio negativo, así que el descuento se prorratea entre los productos. La última línea se ajusta para que la suma cuadre exacta y no haya diferencias de $1 o $2 por redondeo.

### Seguridad

**14. ¿Qué es la inyección SQL y cómo la evitan?**
Es cuando un usuario escribe texto que termina ejecutándose como parte de una consulta SQL (por ejemplo `' OR 1=1 --`). Se evita con sentencias preparadas: la consulta lleva `?` y los datos se envían aparte con `bind_param`, así que nunca se mezclan con el SQL.

**15. ¿Qué es XSS y cómo lo evitan?**
Es inyectar HTML o JavaScript en la página (por ejemplo, un nombre de producto con `<script>`). Toda salida dinámica se escapa con `gmgH()` (tienda), `gmgAdminH()` (panel) o `escapeHTML()` (JavaScript), que convierten `<` en `&lt;`. Además, la cabecera Content-Security-Policy limita desde dónde se pueden cargar scripts.

**16. ¿Qué es CSRF y cómo protegen el panel?**
Es cuando otro sitio hace que el navegador de un administrador con sesión abierta envíe un formulario sin que se dé cuenta (por ejemplo, borrar un producto). Cada formulario del panel lleva un código aleatorio de la sesión (`random_bytes(32)`); el servidor lo compara con `hash_equals()` y rechaza el POST si no coincide. Un sitio externo no puede conocer ese código.

**17. ¿Cómo guardan las contraseñas del panel?**
Como hash con `password_hash()` (bcrypt), nunca en texto plano. Al entrar se compara con `password_verify()`. Si se filtra la base, no se pueden leer las contraseñas.

**18. ¿Qué pasa si alguien prueba muchas contraseñas?**
Tras 5 intentos fallidos (por usuario o por IP) se bloquea el login 15 minutos. Los contadores viven en la tabla `limites_solicitudes` y guardan un hash de la IP, no la IP.

**19. ¿Qué protege la cookie de sesión?**
`HttpOnly` (JavaScript no la puede leer, así que un XSS no la roba), `Secure` (solo viaja por HTTPS), `SameSite=Lax` (no se envía en formularios de otros sitios) y el modo estricto (no acepta IDs de sesión inventados). Al iniciar sesión se cambia el ID (`session_regenerate_id`), y tras 30 minutos sin actividad la sesión se cierra.

**20. ¿Cómo impiden que se abran por URL archivos internos como `config.php`?**
`backend/.htaccess` niega el acceso directo a los archivos de lógica interna; solo se pueden cargar con `require_once` desde otras páginas. El `.htaccess` principal bloquea `.env`, `.sql`, `.md`, `.log` y archivos ocultos, y desactiva el listado de carpetas.

### Asistente virtual con IA

**21. ¿Cómo sabe la IA qué productos hay si no le mandan el catálogo?**
Por "function calling": a la IA se le describe una herramienta `buscar_productos`. Cuando necesita productos, la IA pide esa herramienta con palabras de búsqueda, el servidor ejecuta la consulta SQL real contra el catálogo y le devuelve los resultados. Así los precios y el stock siempre son los actuales y no se gasta en mandar todo el catálogo en cada mensaje.

**22. ¿Qué pasa si la IA inventa un producto o un ID para agregar al carrito?**
El servidor solo acepta `[ADD_TO_CART:ID:CANTIDAD]` si ese ID es de un producto que el bot ya mostró en la conversación (se guarda en `mensaje_repuestos`). Un ID inventado se ignora. Además, el carrito respeta el stock y el checkout lo vuelve a comprobar.

**23. ¿Por qué el historial del chat se lee de la base y no lo manda el navegador?**
Si lo mandara el navegador, alguien podría inventar mensajes falsos del bot (por ejemplo, "te ofrecí este repuesto a $1") e influir en la IA. Leyéndolo de la base, la IA solo ve lo que realmente pasó.

**24. ¿Qué pasa si OpenAI no responde?**
Cada mensaje tiene un presupuesto de 25 segundos, 1 reintento y como máximo 2 rondas de búsqueda. Si aun así falla, el cliente recibe un mensaje con el enlace a WhatsApp de la tienda, así que la venta no se pierde.

**25. ¿Por qué el bot pregunta el modelo y el año antes de recomendar?**
Porque un repuesto depende del vehículo. Esa regla no se deja solo al prompt: el servidor la exige en `chatValidarBusqueda()` antes de ejecutar la búsqueda. La excepción es buscar por SKU o código OEM, que ya identifican la pieza.

**26. ¿Cómo controlan el costo y el abuso del chat?**
Con un máximo de 15 mensajes por minuto por sesión y un límite por IP, mensajes de largo acotado, fotos limitadas (3 de 4 MB, validadas por contenido) y tope de tiempo y de rondas por mensaje.

**27. ¿Cómo entiende la búsqueda palabras como "balatas" o "focos"?**
`chat_busqueda.php` normaliza el texto (minúsculas, sin tildes), pasa las palabras a singular, quita palabras vacías y traduce sinónimos chilenos ("balatas" a pastillas de freno, "foco" a óptica). Primero exige todas las palabras y, si no hay resultados, acepta cualquiera, ordenando por relevancia y stock.

**28. ¿Qué datos personales guarda el chat y por cuánto tiempo?**
Las conversaciones se guardan para mejorar la atención (feedback 👍/👎, búsquedas sin resultado) y se borran a los 12 meses con `limpiar_chat.php`. El estado de un pedido solo se entrega si el número coincide con el correo o el RUT del cliente, y si no coincide se responde siempre lo mismo, para no revelar qué pedidos existen.

### Interfaz

**29. ¿Cómo funciona el carrito si el cliente no inicia sesión?**
Se guarda en `localStorage` del navegador (`gmg_cart`), así que sobrevive al cerrar la pestaña. No necesita cuenta. Al pagar, solo se envían IDs y cantidades y el servidor recalcula todo.

**30. ¿Cómo se adapta a celular?**
Con CSS nativo: `@media (max-width: 768px)` cambia los tamaños, el carrito ocupa toda la pantalla con `100dvh` (el alto visible real del celular) y se desliza completo. Los botones tienen áreas táctiles de 32 a 44 px y los campos usan letra de 16 px para que el iPhone no haga zoom.

**31. ¿Por qué no usaron React ni Tailwind?**
No hacían falta para el tamaño del sitio y obligaban a compilar antes de subir. Con JS y CSS nativos el sitio carga rápido, se sube copiando archivos y no depende de librerías externas.

---

## 6. Para repasar el día antes

1. Recorrer en VS Code: `config.php` → `checkout.php` → `pedido_estado.php` → `chat.php`.
2. Saber explicar con sus palabras: sentencia preparada, transacción con `FOR UPDATE`, CSRF, escape de salida y function calling.
3. Tener claro qué se valida en el navegador (comodidad) y qué en el servidor (seguridad): precios, stock, descuentos y permisos siempre en el servidor.
