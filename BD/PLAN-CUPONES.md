# Plan: Sistema de Gestión de Cupones

> **Copia del plan en el proyecto:** en esta fase de planificación solo puedo escribir dentro de `~/.commandcode/plans/`. Al aprobarse e iniciar la implementación, el primer paso será guardar copia de este plan en `/srv/http/appTours/BD/PLAN-CUPONES.md` (o la ruta que prefieras dentro del proyecto) para poder revisarlo desde el repo.

## Decisiones acordadas
- Tipos a implementar:
  1. **Cumpleaños**: válido 15 días antes y 15 días después de la fecha de nacimiento del cliente; **una vez por año** (se renueva cada cumpleaños).
  2. **Evento**: el admin define fecha de inicio y fin (ej. `AÑONUEVO27`).
  3. **Asignado**: el admin lo anexa a un cliente por **correo o DNI** (ej. `CLIENTE_FIEL` con 15%); uso único total. Al asignarlo se envía un correo con CSS, logo y la clave de desbloqueo (código del cupón).
  4. **Bienvenida**: solo para clientes **sin compras pagadas previas**; uso único total. Al usarse se registra con DNI/correo para que no pueda volver a usarse.
- Los cupones aplican a **cualquier tour/paquete** (sin campo de alcance).
- No se puede combinar un cupón con una promoción ni con otro descuento.
- Identificación del cliente: `user_id` en localStorage + correo y/o DNI de los inputs del carrito/cuenta.
- **Uso del cupón**: el cupón **solo queda ocupado cuando el pago se confirma** (`gracias.php`). Un pedido pendiente (`idEstado = 1`) **no** bloquea el cupón. En `guardarPedido.php` se valida y se guarda en el pedido qué cupón se aplicó (`cupon_id`, `cupon_codigo`, `cupon_anio`), pero el registro en `cupones_usos` se crea recién al confirmarse el pago.
- La API de validación para carrito devuelve un **array asociativo invertido → JSON → base64**; el carrito hace base64 → UTF-8 → JSON → invierte claves.

## Envío de correo al asignar un cupón
- Cuando el admin asigna un cupón a un cliente (acción `asignar` de `api/Cupones.php`), enviar un correo HTML con CSS a:
  - El correo ingresado por el admin, o si solo se asignó por DNI, el correo de `cuentas` resuelto por ese DNI.
- Contenido del correo:
  - Logo: `<img src="https://grupoeuroandino.com/wp-content/uploads/2020/09/Grupo-Euro-Andino-2048x1795.png" style="width:160px;max-width:80%;height:auto" alt="Grupo Euro Andino">`
  - Saludo al cliente, nombre del cupón, descuento (`15%` o `S/ X`), vigencia (fechas o ventana de cumpleaños).
  - **Clave de desbloqueo**: el código del cupón (ej. `CLIENTE_FIEL`) destacado en una caja con CSS.
  - Instrucción para usarlo en el carrito y condiciones (no acumulable con otros descuentos, un uso por cliente).
- Implementación:
  - Nuevo `api/correo_cupon.php` con función `enviarCorreoCuponAsignado($db, $correoDestino, $nombreCliente, $cupon)`.
  - Reutilizar PHPMailer como en `api/correo.php` (credenciales SMTP leídas de `.env` si existen; si no, misma configuración de `correo.php`). Nota: `api/PHPMailer` no está en este repo git, así que verificar en el servidor o usar `mail()` como respaldo si no está disponible.
  - Escapar con `htmlspecialchars` los datos dinámicos.
  - Si no hay correo destino (asignado solo por DNI sin cuenta asociada), la asignación se guarda igual y el admin ve un aviso "Asignado, sin correo para notificar".

## Ideas para otros tipos de cupones (sugerencias en el panel admin)
Mostrar en la pestaña "Cupones" de `lateral.php` un bloque colapsable o cards de **sugerencias de futuros cupones** con esta lista (sin implementarlas todavía):
- Fidelidad: tras N compras pagadas.
- Referidos: cupón para quien invita y/o para el amigo.
- Grupo/familia: por N viajeros o compra mínima.
- Recuperación de carrito abandonado.
- Reseña/encuesta post-viaje.
- Aniversario de primera compra (recompra).
- VIP / cliente frecuente por monto acumulado.

El campo `tipo` quedará como `ENUM` extensible para agregarlas sin cambiar las tablas de uso/asignación.

---

## 1. SQL en `BD/parche.sql` (agregar al inicio como `--2.312`)
Crear tablas y columnas:

```sql
--2.312
-- Sistema de cupones: catálogo, asignaciones y usos confirmados por cliente.
CREATE TABLE `cupones` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `codigo` VARCHAR(50) NOT NULL,
  `nombre` VARCHAR(100) NOT NULL,
  `tipo` ENUM('cumpleanos','evento','asignado','bienvenida') NOT NULL DEFAULT 'evento',
  `tipo_descuento` ENUM('porcentaje','monto') NOT NULL DEFAULT 'porcentaje',
  `valor_descuento` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `inicio` DATE DEFAULT NULL,
  `fin` DATE DEFAULT NULL,
  `dias_antes` TINYINT UNSIGNED NOT NULL DEFAULT 15,
  `dias_despues` TINYINT UNSIGNED NOT NULL DEFAULT 15,
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cupones_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cupones_asignados` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `cupon_id` INT NOT NULL,
  `cuenta_id` INT UNSIGNED DEFAULT NULL,
  `correo` VARCHAR(150) DEFAULT NULL,
  `dni` VARCHAR(20) DEFAULT NULL,
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cupones_asignados_cupon` (`cupon_id`),
  KEY `idx_cupones_asignados_correo` (`correo`),
  KEY `idx_cupones_asignados_dni` (`dni`),
  CONSTRAINT `fk_cupones_asignados_cupon` FOREIGN KEY (`cupon_id`) REFERENCES `cupones`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cupones_usos` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `cupon_id` INT NOT NULL,
  `identidad` VARCHAR(190) NOT NULL COMMENT 'cuenta:ID | correo:x | dni:x',
  `cuenta_id` INT UNSIGNED DEFAULT NULL,
  `correo` VARCHAR(150) DEFAULT NULL,
  `dni` VARCHAR(20) DEFAULT NULL,
  `anio` SMALLINT NOT NULL DEFAULT 0 COMMENT 'periodo: cumpleanos anio cumple; evento YEAR(inicio); asignado/bienvenida 0=unico',
  `idPedido` INT DEFAULT NULL,
  `fecha_uso` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cupones_usos_cupon_identidad_anio` (`cupon_id`,`identidad`,`anio`),
  KEY `idx_cupones_usos_pedido` (`idPedido`),
  KEY `idx_cupones_usos_correo` (`correo`),
  KEY `idx_cupones_usos_dni` (`dni`),
  CONSTRAINT `fk_cupones_usos_cupon` FOREIGN KEY (`cupon_id`) REFERENCES `cupones`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `pedidos`
  ADD COLUMN `cupon_id` INT DEFAULT NULL AFTER `tipo_descuento`,
  ADD COLUMN `cupon_codigo` VARCHAR(50) DEFAULT NULL AFTER `cupon_id`,
  ADD COLUMN `cupon_anio` SMALLINT DEFAULT NULL AFTER `cupon_codigo`,
  ADD COLUMN `cupon_identidad` VARCHAR(190) DEFAULT NULL AFTER `cupon_anio`,
  ADD COLUMN `cupon_cuenta_id` INT UNSIGNED DEFAULT NULL AFTER `cupon_identidad`;
```

Notas de diseño:
- `identidad`: si se resuelve una cuenta en `cuentas`, se guarda `cuenta:{id}`; si no, `correo:{correo en minúsculas}` o `dni:{dni}`.
- `anio`: cumpleaños usa el año del cumpleaños que cae en la ventana (aunque cruce diciembre/enero); evento usa `YEAR(inicio)` o el año actual si no hay inicio; asignado y bienvenida usan `0` para bloquear reutilización total.
- `cupones_usos` contiene solo usos **confirmados por pago**; no hay estado `reservado`.
- `pedidos.cupon_identidad` y `pedidos.cupon_cuenta_id` guardan la identidad resuelta al crear el pedido (considerando `user_id` y los datos del viajero), para que el uso registrado en `gracias.php` coincida aunque el correo/DNI del viajero difiera de la cuenta.
- **Explicación del punto "cupones de ejemplo":** no es obligatorio insertar cupones desde el SQL. El parche solo crea las tablas; luego el admin crea `CUMPLEANOS`, `AÑONUEVO27`, `CLIENTE_FIEL`, `BIENVENIDA` desde la pestaña Cupones de `lateral.php`. Si se prefieren datos de prueba, se pueden dejar `INSERT` comentados en `BD/parche.sql` (no se ejecutan hasta que se descomenten).

---

## 2. Nuevo `api/funcionesCupones.php` (lógica centralizada)
Seguir el patrón de `api/funcionesDescuento.php` (recibe `$db` PDO, sin dependencias externas).

Funciones:
- `respuestaCuponSegura(array $payload): string`
  - Devuelve `base64_encode(json_encode(array_reverse($payload, true), JSON_UNESCAPED_UNICODE))`.
- `buscarCuponPorCodigo($db, $codigo)`: normaliza `trim` + `strtoupper`, busca por `codigo` y `activo = 1`.
- `resolverIdentidadCupon($db, $userId, $correo, $dni, $cuenta = null)`
  - Carga la cuenta por `user_id` y/o busca en `cuentas` por correo (case-insensitive) o DNI.
  - Devuelve `cuenta_id`, `correo`, `dni`, `fecha_nacimiento`, `identidad` y arreglo de identidades candidatas para cruzar asignaciones/usos.
- `validarCuponCliente($db, $codigo, $userId, $correo, $dni, $idProducto = null)`
  - Orden de validaciones:
    1. Código vacío / no existe / inactivo → error `"Cupón no válido."`.
    2. Identidad: debe existir al menos `user_id`, correo o DNI; si no → `"Ingresa tu correo o DNI para validar el cupón."`.
    3. Vigencia según `tipo`:
       - `evento`: `CURDATE()` entre `inicio` y `fin` (si faltan fechas → error de configuración).
       - `asignado`: fechas opcionales; además debe estar asignado al cliente en `cupones_asignados` (`activo = 1` y coincidencia por `cuenta_id`, `LOWER(correo)` o `dni`).
       - `cumpleanos`: requiere `fecha_nacimiento` de la cuenta. Si falta → `requiere_datos = true`, error `"Actualiza tus datos para acceder a este cupón."`. Calcular ventana `cumpleaños - dias_antes` a `cumpleaños + dias_despues` probando años alrededor del actual (manejar cruce de año y 29 de febrero). Si hoy no está en ventana → error indicando próxima ventana. Devuelve `anio` = año del cumpleaños.
       - `bienvenida`: verificar que no existan `pedidos` con `idEstado = 2`, `activo = 1` coincidiendo por correo/DNI/cuenta de la identidad; si existen → error `"Este cupón es solo para tu primera compra."`.
    4. No combinable con promoción: si se recibe `idProducto`, cargar el tour y usar `obtenerDescuentoTour($db, $tour)` de `funcionesDescuento.php`; si hay descuento → error `"No puedes aplicar un cupón sobre otro descuento."`.
    5. Uso confirmado: consultar `cupones_usos` por `cupon_id` y `anio` (y candidatos de identidad/correo/DNI):
       - Si existe registro → `ocupado = true`, error `"Este cupón ya fue utilizado."`.
       - **No se consideran pedidos pendientes ni reservas:** el cupón está libre hasta que se confirme un pago.
  - Devuelve payload:
    ```php
    [
      'habilitado' => bool,
      'ocupado' => bool,
      'error' => string|null,
      'requiere_datos' => bool,
      'cupon' => [
        'id', 'codigo', 'nombre', 'tipo', 'tipo_descuento',
        'valor_descuento', 'anio', 'mensaje' // mensaje/condiciones opcional
      ]
    ]
    ```
- `calcularDescuentoCupon($cupon, $subtotal)`: devuelve `['monto' => ..., 'total_final' => ...]` según porcentaje o monto, sin superar el subtotal.
- `registrarUsoCupon($db, $pedido)`: lo llama `gracias.php` al confirmarse el pago. Si el pedido tiene `cupon_id`, resuelve identidad desde `cupon_identidad`, `cupon_cuenta_id` y `correo`/`dni` del pedido (y `cuentas`), usa `cupon_anio` guardado en el pedido e inserta en `cupones_usos` (`cupon_id`, `identidad`, `cuenta_id`, `correo`, `dni`, `anio`, `idPedido`, `fecha_uso=NOW()`). Se apoya en la clave única para no duplicar usos.
- `cuponesParaDashboard($db, $cuenta)`: devuelve los cupones visibles para el cliente:
  - `cumpleanos`: siempre visible; si no hay `fecha_nacimiento` devuelve estado `requiere_datos` con mensaje de actualizar datos; si está usado este año → `usado`; si está en ventana → `disponible`; si no → `proximamente` con fechas.
  - `evento`: activos y vigentes/próximos (ocultar vencidos), con fechas.
  - `bienvenida`: solo si el cliente no tiene pedidos pagados y no está usado.
  - `asignado`: solo si coincide en `cupones_asignados` por `cuenta_id`, correo o DNI, y no usado.
  - Cada elemento incluye datos del cupón + `estado`, `disponible`, `mensaje`, `fecha_inicio`, `fecha_fin`.

---

## 3. Nuevo `api/Cupones.php`
Mismo patrón que `api/Descuentos.php` (`include conectkarl.php`, `json_decode(file_get_contents('php://input'), true)`), con `switch($_POST['pedir'])`:

- Acciones admin:
  - `listar`: devuelve cupones activos/inactivos con datos y asignaciones (o `listarAsignados` por cupón).
  - `crear` / `actualizar`: valida código único en mayúsculas, `tipo` permitido, `valor_descuento > 0`, fechas obligatorias para evento (y opcionales para asignado), `fin >= inicio`, `dias_antes`/`dias_despues` (default 15). Usar consultas preparadas.
  - `borrar`: `UPDATE cupones SET activo = 0 WHERE id = ?` (preparada, **solo el cupón indicado**; nunca actualizar toda la tabla).
  - `cambiarActivo`: `UPDATE cupones SET activo = ? WHERE id = ?`.
  - `asignar`: recibe `cupon_id` + `correo` y/o `dni`; normaliza correo a minúsculas, intenta resolver `cuenta_id` en `cuentas` por correo/DNI, inserta en `cupones_asignados` (evitar duplicados activos). Luego llama a `enviarCorreoCuponAsignado(...)` y responde JSON con el estado y si el correo se envió.
  - `quitarAsignacion`: `UPDATE cupones_asignados SET activo = 0 WHERE id = ?`.
  - `listarAsignados`: asignaciones activas de un cupón para mostrarlas/quitarlas en el panel.
- Acción cliente:
  - `validar`: recibe `codigo`, `user_id`, `correo`, `dni`, `id_producto`; llama `validarCuponCliente(...)` y responde **solo** con `echo respuestaCuponSegura($resultado)`.

---

## 4. Modificar `api/guardarPedido.php`
- Incluir `funcionesCupones.php` y `funcionesDescuento.php`.
- Leer `cupon_codigo` y `user_id` (opcionales).
- Si viene cupón:
  - Revalidar con `validarCuponCliente($db, $cupon_codigo, $user_id, $_POST['correo'], $_POST['documento'], $_POST['id'])` (incluye chequeo de promoción del producto y de usos confirmados).
  - Si no está habilitado → `echo $validacion['error']` y salir (respuesta no numérica para que carrito muestre toast de error).
  - Recalcular el subtotal en servidor desde `adultoNormal * adultos + menorNormal * kids` y aplicar `calcularDescuentoCupon`.
  - Sobrescribir `descuento`, `tipo_descuento` (`'porcentaje'` o `'monto'`), `total` (total_final) y guardar `cupon_id`, `cupon_codigo`, `cupon_anio` en el `INSERT`.
  - **No insertar en `cupones_usos` aquí**: el cupón se registra como usado solo en `gracias.php` al confirmarse el pago.
- Si no viene cupón: conservar el comportamiento actual e insertar `cupon_id`/`cupon_codigo`/`cupon_anio` como `NULL`.
- Actualizar la lista de columnas del `INSERT INTO pedidos` para incluir `cupon_id, cupon_codigo, cupon_anio`.

---

## 5. Modificar `gracias.php`
- Después del `UPDATE pedidos SET idEstado = 2 ...` exitoso, si el pedido tiene `cupon_id` (ya está en `$rowDatos` porque el SELECT usa `pe.*`), llamar `registrarUsoCupon($auxiliar, $rowDatos)` (o con los datos del pedido) para insertar el uso confirmado en `cupones_usos` con:
  - `cupon_id`, `cupon_codigo`, `anio = cupon_anio`, `correo`, `dni`, identidad/cuenta resuelta, `idPedido`, `fecha_uso = NOW()`.
- Usar la clave única para que un mismo cupón/cliente/periodo no genere registros duplicados; si ya existe un uso, no insertar otro.
- Si el pedido no tiene cupón, no hacer nada.

---

## 6. Modificar `lateral.php`: pestaña "Cupones"
- Agregar botón de pestaña en `#myTab` (después de Promociones) y panel `<div class="tab-pane fade" id="cupones">`.
- Reutilizar el estilo de la pestaña Promociones (card izquierda con formulario, card derecha con tabla).
- Formulario:
  - `codigo` (input texto, se normaliza a mayúsculas; ej. `AÑONUEVO27`, `CLIENTE_FIEL`)
  - `nombre` (ej. "Año Nuevo 2027")
  - `tipo`: Cumpleaños / Evento / Asignado a cliente / Bienvenida
  - `tipo_descuento`: Porcentaje (%) / Monto fijo (S/) y `valor_descuento` con símbolo dinámico.
  - Campos condicionales según tipo:
    - Evento: `inicio`, `fin` (obligatorios).
    - Cumpleaños: `dias_antes`, `dias_despues` (default 15); ocultar fechas de evento.
    - Asignado: fechas opcionales + inputs `correo` / `dni` para anexar cliente al crear/editar.
    - Bienvenida: sin campos de fechas obligatorios.
  - Botones Guardar / Cancelar edición similares a `agregarDescuento`/`cancelarEdicion`.
- Tabla derecha: N°, Código, Nombre, Tipo, Descuento, Vigencia, Activo (switch), Clientes asignados y Acciones (editar, asignar, eliminar).
- Modal o formulario para "Asignar cliente" (correo y/o DNI) con listado de asignaciones y botón quitar. Tras asignar, mostrar si el correo fue enviado o el aviso de que no hay correo.
- Bloque de **sugerencias de cupones futuros** (lista del apartado "Ideas para otros tipos de cupones") visible en la pestaña, como cards o acordeón.
- JS en el `<script>` existente:
  - Variables nuevas `cuponesData = []`, `editandoCuponId = null` (NO reutilizar `editandoId` de promociones).
  - Funciones: `listarCupones()`, `guardarCupon(event)`, `editarCupon(id)`, `cancelarEdicionCupon()`, `borrarCupon(id)`, `cambiarActivoCupon(id, el)`, `abrirAsignarCupon(id)`, `asignarCupon(event)`, `quitarAsignacionCupon(id)`.
  - Todas usan `axios.post(window.lugarApi + 'Cupones.php', { pedir: ... })`.
  - En `DOMContentLoaded`: enlazar cambios de `tipoCupon`/`tipoDescuentoCupon` para mostrar/ocultar grupos y llamar `listarCupones()`.

---

## 7. Modificar `carrito.php`
- En la tarjeta "Resumen de Reserva", agregar bloque de cupón (antes del total):
  - Input `v-model="cuponCodigo"` + botón "Aplicar" (deshabilitado si `descuento` existe o `cupon` ya aplicado).
  - Si `descuento` (promoción activa) existe: mostrar aviso "No puedes aplicar un cupón sobre otro descuento."
  - Si hay cupón aplicado: fila con nombre/código, descuento y botón "Quitar".
  - Mensaje de error/ocupado en texto rojo pequeño.
- Datos Vue: `cupon: null`, `cuponCodigo: ''`, `cuponError: ''`.
- Decodificador JS:
  ```js
  function decodificarRespuestaCupon(b64) {
    const bin = atob(b64);
    const bytes = Uint8Array.from(bin, c => c.charCodeAt(0));
    const obj = JSON.parse(new TextDecoder('utf-8').decode(bytes));
    return Object.fromEntries(Object.entries(obj).reverse());
  }
  ```
- `aplicarCupon()`:
  - Validar código no vacío y que `this.descuento` sea null.
  - `fetch(this.servidor + 'Cupones.php', {method:'POST', body: new FormData()})` con `pedir=validar`, `codigo`, `user_id` (`localStorage.getItem('user_id') || 0`), `correo` (`this.correo`), `dni` (`this.documento`), `id_producto` (`this.idProducto`).
  - Leer `resp.text()` → `decodificarRespuestaCupon` → si `habilitado`: `this.cupon = resp.cupon`, limpiar error; si no: mostrar `resp.error` (y `ocupado` si aplica).
- `quitarCupon()`: limpiar `cupon`, `cuponCodigo`, `cuponError`.
- Totales: extender `aplicarDescuento(total)` y `precioFinalDolares` para usar `this.cupon` cuando exista (porcentaje/monto). Mostrar fila de descuento del cupón y ocultar filas de promoción cuando `cupon` esté aplicado (`v-if` con `!cupon`).
- `finalizarCompra()`:
  - Si `this.cupon` existe, enviar `cupon_codigo`, `user_id`; y calcular `descuentoPedido`/`tipoDescuentoPedido` según el cupón (porcentaje → valor porcentual; monto → monto).
  - Mantener `total` como `precioFinalSoles` (ya incluye cupón).
  - Manejar respuesta no numérica de `guardarPedido.php`: mostrar `toastMal` con el mensaje de error en lugar de ignorar.
- En `verificarItemCarrito()`, si llega `descuento` de promoción, el bloque de cupón queda bloqueado.

---

## 8. Modificar `usuario-panel/dashboard.php`
- Incluir `funcionesCupones.php` con búsqueda de ruta compatible (similar a `php/conexion.php`: `__DIR__ . '/../api/funcionesCupones.php'`, fallback `__DIR__ . '/api/funcionesCupones.php'`).
- Antes del HTML, construir datos del cliente (`id`, `correo`, `dni`, `fecha_nacimiento`, `nombres`, `apellidos`) y llamar `$cuponesCliente = cuponesParaDashboard($db, $cuentaCliente);`.
- En `#collapseCupones`, reemplazar el texto placeholder por el listado:
  - Si no hay cupones: mensaje "No tienes cupones disponibles por el momento."
  - Por cada cupón: card/fila con código, nombre, descuento (`15%` o `S/ X`), estado (badge Disponible / Usado / Próximamente / Requiere datos), fechas o ventana y mensaje.
  - **Botón "Copiar código"** en cada cupón anexado (y en general en los disponibles) que copie el código al portapapeles con `navigator.clipboard.writeText(codigo)` y muestre feedback "Código copiado".
  - Cumpleaños sin `fecha_nacimiento`: mostrar `"Actualiza tus datos para acceder a este cupón"` con botón/enlace que abra la sección "Datos personales" (puede usar JS para mostrar `#collapseDatos` o un anchor).
  - Asignados (`CLIENTE_FIEL`) aparecen solo si coinciden por correo/DNI de la cuenta, con su porcentaje (ej. 15%).
  - Bienvenida aparece si el cliente no tiene compras pagadas.
- Mostrar el alert inferior "Actualiza tus datos para acceder a cupones con descuentos." condicionalmente si algún cupón tiene `requiere_datos`.

---

## 9. Verificación
- Lint PHP: `php -l` sobre `api/funcionesCupones.php`, `api/Cupones.php`, `api/correo_cupon.php`, `api/guardarPedido.php`, `gracias.php`, `lateral.php`, `carrito.php`, `usuario-panel/dashboard.php`.
- Probar roundtrip de codificación/decodificación: respuesta PHP `array_reverse` + base64 → decodificación JS (incluyendo acentos como "Cumpleaños").
- Ejecutar el bloque SQL `--2.312` en la base `grupoeuroapp` (lo hace el usuario desde `BD/parche.sql`).
- Pruebas funcionales:
  1. Admin crea en `lateral.php`: `CUMPLEANOS` (cumpleaños 15%/15 días), `AÑONUEVO27` (evento con fechas), `CLIENTE_FIEL` (asignado por correo/DNI al 15%), `BIENVENIDA`; ver que el bloque de sugerencias se muestre; verificar que "borrar" solo desactiva el cupón seleccionado.
  2. Asignar `CLIENTE_FIEL` por correo y por DNI: verificar registro en `cupones_asignados` y recepción del correo HTML con CSS, logo y código de desbloqueo; caso sin correo disponible muestra aviso.
  3. Dashboard: ver cupones generales; cumpleaños sin fecha de nacimiento muestra mensaje de actualizar datos; con fecha muestra ventana/disponibilidad; `CLIENTE_FIEL` aparece al cliente asignado; bienvenida aparece sin compras pagadas; botón copiar código funciona.
  4. Carrito: aplicar cupón válido → total actualizado; cupón inexistente/vencido → error; cliente con promo en el producto → rechazo "No puedes aplicar un cupón sobre otro descuento"; segundo uso del mismo cupón ya pagado → `ocupado`; aplicar cupón de cumpleaños fuera de ventana → error con fechas; cumpleaños usado en un año se bloquea solo ese año; bienvenida queda registrada con DNI/correo y no se reutiliza.
  5. Checkout: `guardarPedido.php` guarda pedido con `cupon_id/cupon_codigo/cupon_anio`; **un pedido pendiente no bloquea** el cupón; al confirmar pago (`gracias.php`) se inserta el uso en `cupones_usos` con `fecha_uso`; intentar reutilizarlo después → `ocupado`; pedidos sin cupón siguen funcionando igual.
- Consultas de comprobación:
  - `SELECT * FROM cupones;`
  - `SELECT * FROM cupones_asignados;`
  - `SELECT * FROM cupones_usos WHERE cupon_id = ...;`
  - `SELECT id, cupon_id, cupon_codigo, cupon_anio, descuento, tipo_descuento, total FROM pedidos ORDER BY id DESC LIMIT 10;`

## Supuestos
- El carrito actual maneja una reserva por página/producto; el cupón se aplica sobre el total de esa reserva.
- Los cupones de admin se gestionan sin auth adicional en `api/Cupones.php`, siguiendo el patrón actual de `api/Descuentos.php` (la página `lateral.php` ya exige `ckUsuario`).
- No se instalan librerías externas nuevas; se usa PHP nativo, PDO, Vue/axios ya presentes y PHPMailer/`mail()` según disponibilidad del servidor.
