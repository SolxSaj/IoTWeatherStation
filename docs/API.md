# API de IoT Weather Station

Documentación de las rutas HTTP disponibles en la aplicación.

## URL base y autenticación

En desarrollo, la URL base es `http://localhost:8000`. En producción, usa la URL del despliegue y HTTPS.

Las rutas de lecturas y dispositivos requieren el token configurado como `TOKEN` o como `apiToken` en `mongodb.config.local.php`. El token debe tener al menos 32 caracteres y se envía en el encabezado:

```http
Authorization: Bearer <token>
```

La ruta para eliminar lecturas usa un mecanismo distinto: sesión del dashboard, token CSRF y `DELETE_TOKEN` (o `deleteToken` en la configuración local).

## Resumen de rutas

| Método | Ruta | Descripción | Autenticación |
| --- | --- | --- | --- |
| `GET` | `/api/readings.php?idDevice={id}` | Comprueba si existe el dispositivo | Bearer |
| `POST` | `/api/readings.php` | Registra una lectura | Bearer |
| `POST` | `/api/create-device.php` | Registra un dispositivo | Bearer |
| `PUT` | `/api/update-device.php` | Actualiza descripción, estado o conectividad | Bearer |
| `POST` | `/api/device-heartbeat.php` | Notifica que el dispositivo sigue en línea | Bearer |
| `POST` | `/api/delete-reading.php` | Elimina una lectura desde el formulario del dashboard | Sesión, CSRF y clave de eliminación |

Las respuestas de las primeras cinco operaciones son JSON. La eliminación es una acción del dashboard que redirige de vuelta a `index.php` con un aviso en la sesión.

## Comprobar un dispositivo

```http
GET /api/readings.php?idDevice=1
Authorization: Bearer <token>
```

`idDevice` es obligatorio y debe ser un entero positivo.

Si existe el dispositivo:

```json
{
  "ok": true,
  "exists": true,
  "idDevice": 1,
  "status": true,
  "enLinea": false
}
```

Devuelve `200 OK`. `enLinea` es `true` mientras haya una notificación en los últimos tres minutos. Si venció ese plazo, la respuesta devuelve `false` y guarda ese estado en el registro del dispositivo. Si no existe el dispositivo, devuelve `404 Not Found`:

```json
{
  "ok": true,
  "exists": false
}
```

Esta ruta comprueba el registro del dispositivo; no devuelve sus lecturas.

## Registrar una lectura

```http
POST /api/readings.php
Authorization: Bearer <token>
Content-Type: application/json
```

Cuerpo:

```json
{
  "idDevice": 1,
  "temp": 23.7,
  "humity": 51,
  "pressure": 25.4,
  "timestamp": "2026-12-28T20:30:00Z"
}
```

Campos:

| Campo | Requerido | Validación |
| --- | --- | --- |
| `idDevice` | Sí | Entero positivo; debe corresponder a un dispositivo registrado |
| `temp` | Sí | Número finito |
| `humity` | Sí | Número finito entre `0` y `100` |
| `pressure` | Sí | Número finito |
| `timestamp` | No | Fecha en texto aceptada por PHP; si se omite o está vacío, se usa la hora UTC actual |

`idLecture` lo asigna el servidor de forma atómica; no debe enviarse en la solicitud. Se acepta JSON y también `application/x-www-form-urlencoded` o `multipart/form-data`. El cuerpo JSON tiene un límite de 16 KB.

Una lectura guardada devuelve `201 Created`:

```json
{
  "ok": true,
  "insertedId": "6750123456789abcdef01234",
  "reading": {
    "idDevice": 1,
    "idLecture": 42,
    "temp": 23.7,
    "humity": 51,
    "pressure": 25.4,
    "timestamp": "2026-12-28T20:30:00+00:00"
  }
}
```

Ejemplo con PowerShell:

```powershell
$headers = @{ Authorization = "Bearer <token>" }
$body = @{
    idDevice = 1
    temp = 23.7
    humity = 51
    pressure = 25.4
} | ConvertTo-Json

Invoke-RestMethod -Uri "http://localhost:8000/api/readings.php" `
    -Method Post -Headers $headers -ContentType "application/json" -Body $body
```

## Registrar un dispositivo

```http
POST /api/create-device.php
Authorization: Bearer <token>
Content-Type: application/json
```

Cuerpo:

```json
{
  "idDevice": 2,
  "descripcion": "Sensor exterior"
}
```

El cliente proporciona `idDevice` (entero positivo). `descripcion` es obligatoria, debe tener entre 1 y 200 caracteres y se recortan los espacios al inicio y al final. `status` es opcional, debe ser booleano y por defecto es `true` (activo); también puede enviarse como `false` para dar de alta un dispositivo inactivo. `enLinea` se inicializa siempre en `false` hasta que el dispositivo notifique que está activo. También se aceptan formularios `application/x-www-form-urlencoded` y `multipart/form-data`.

Si se registra correctamente, devuelve `201 Created`:

```json
{
  "ok": true,
  "device": {
    "idDevice": 2,
    "descripcion": "Sensor exterior",
    "status": true,
    "enLinea": false
  }
}
```

Si ya existe un registro de dispositivo con ese ID, devuelve `409 Conflict`.

Ejemplo con PowerShell:

```powershell
$headers = @{ Authorization = "Bearer <token>" }
$body = @{ idDevice = 2; descripcion = "Sensor exterior" } | ConvertTo-Json

Invoke-RestMethod -Uri "http://localhost:8000/api/create-device.php" `
    -Method Post -Headers $headers -ContentType "application/json" -Body $body
```

## Actualizar un dispositivo

```http
PUT /api/update-device.php
Authorization: Bearer <token>
Content-Type: application/json
```

Cuerpo:

```json
{
  "idDevice": 2,
  "status": false
}
```

Se requiere `idDevice` y al menos uno de los campos a actualizar:

| Campo | Requerido | Validación |
| --- | --- | --- |
| `descripcion` | No | Texto de 1 a 200 caracteres |
| `status` | No | Booleano JSON: `true` para activo y `false` para inactivo |
| `enLinea` | No | Booleano JSON; `true` registra una notificación de inicio y `false` marca el dispositivo fuera de línea |

Se puede enviar uno o varios campos a la vez. La ruta no cambia el ID ni crea el dispositivo si no existe. Solo acepta JSON.
Al actualizar `enLinea` a `true`, también se registra la hora de la notificación; el estado pasa a `false` al consultar el dispositivo después de tres minutos sin otra notificación.

Si se actualiza correctamente, devuelve `200 OK`:

```json
{
  "ok": true,
  "device": {
    "idDevice": 2,
    "status": false
  }
}
```

Si no existe el registro, devuelve `404 Not Found`.
La respuesta incluye `idDevice` y los campos que se enviaron para actualizar.

Ejemplo con PowerShell:

```powershell
$headers = @{ Authorization = "Bearer <token>" }
$body = @{ idDevice = 2; status = $false } | ConvertTo-Json

Invoke-RestMethod -Uri "http://localhost:8000/api/update-device.php" `
    -Method Put -Headers $headers -ContentType "application/json" -Body $body
```

## Notificar que un dispositivo sigue en línea

El dispositivo debe llamar a esta ruta periódicamente mientras esté funcionando. Al iniciar también puede notificar el arranque con `PUT /api/update-device.php` enviando `enLinea: true`.

```http
POST /api/device-heartbeat.php
Authorization: Bearer <token>
Content-Type: application/json
```

Cuerpo:

```json
{
  "idDevice": 2
}
```

Cada notificación marca el dispositivo en línea y actualiza `ultimaNotificacion`. Un proceso de fondo revisa el estado cada cinco segundos y guarda `enLinea: false` cuando pasan más de tres minutos sin notificaciones; la consulta `GET /api/readings.php?idDevice=2` también reconcilia el estado. Para que el dispositivo se mantenga en línea, se recomienda enviar una notificación cada minuto. Si el dispositivo no está registrado, la ruta devuelve `404 Not Found`.

Una notificación aceptada devuelve `200 OK`:

```json
{
  "ok": true,
  "idDevice": 2,
  "enLinea": true,
  "ultimaNotificacion": "2026-12-28T20:30:00+00:00"
}
```

Ejemplo con PowerShell:

```powershell
$headers = @{ Authorization = "Bearer <token>" }
$body = @{ idDevice = 2 } | ConvertTo-Json

Invoke-RestMethod -Uri "http://localhost:8000/api/device-heartbeat.php" `
    -Method Post -Headers $headers -ContentType "application/json" -Body $body
```

## Eliminar una lectura

Esta ruta es para el formulario del dashboard y no para ingestión de API con Bearer token:

```http
POST /api/delete-reading.php
Content-Type: application/x-www-form-urlencoded
```

El formulario incluido en `index.php` envía estos campos:

| Campo | Descripción |
| --- | --- |
| `record_id` | `_id` de MongoDB de la lectura; 24 caracteres hexadecimales |
| `csrf_token` | Token CSRF generado para la sesión actual del dashboard |
| `delete_token` | Clave configurada como `DELETE_TOKEN` o `deleteToken` |
| `device` | Filtro de dispositivo que se conserva al volver al dashboard; opcional |
| `from` | Filtro de fecha inicial que se conserva al volver; opcional |
| `to` | Filtro de fecha final que se conserva al volver; opcional |

La clave de eliminación debe tener al menos 32 caracteres. Para obtener el token CSRF y la cookie de sesión, abre el dashboard y envía el formulario de confirmación de eliminación. Si la eliminación se procesa (incluidos errores de validación), la ruta redirige a `index.php` con un aviso de resultado. Solo se eliminan documentos con forma de lectura, incluyendo `temp` numérico y `timestamp` de tipo fecha.

## Respuestas de error comunes

Las operaciones JSON pueden devolver:

| Estado | Significado |
| --- | --- |
| `400 Bad Request` | JSON no válido o cuerpo JSON que no es un objeto |
| `401 Unauthorized` | Falta el Bearer token o no coincide |
| `405 Method Not Allowed` | Método HTTP no admitido para la ruta |
| `413 Content Too Large` | Cuerpo JSON vacío o superior a 16 KB |
| `415 Unsupported Media Type` | Tipo de contenido no admitido |
| `422 Unprocessable Content` | Campo requerido o valor inválido |
| `500 Internal Server Error` | Error al consultar o modificar MongoDB |
| `503 Service Unavailable` | Token de API no configurado correctamente |

El error `400` por un cuerpo que no sea un objeto aplica a las rutas de dispositivos; `readings.php` valida sus campos requeridos después de decodificar el cuerpo. Los estados específicos de `404` y `409` se describen en las secciones de cada ruta.
