<?php

function respondDeviceJson(int $status, array $body): never
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function authorizeDeviceApi(): void
{
    $settings = getMongoSettings();
    $expectedToken = $settings['apiToken'] ?? '';
    if (!is_string($expectedToken) || strlen($expectedToken) < 32) {
        respondDeviceJson(503, ['error' => 'El token de la API no está configurado correctamente.']);
    }

    $authorization = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if ($authorization === '' && function_exists('getallheaders')) {
        foreach (getallheaders() as $headerName => $headerValue) {
            if (strcasecmp($headerName, 'Authorization') === 0 && is_string($headerValue)) {
                $authorization = $headerValue;
                break;
            }
        }
    }

    if (!is_string($authorization)
        || !preg_match('/^Bearer\s+(.+)$/i', trim($authorization), $tokenMatch)
        || !hash_equals($expectedToken, trim($tokenMatch[1]))) {
        respondDeviceJson(401, ['error' => 'Token de autorización inválido o ausente.']);
    }
}

function readDevicePayload(string $method): array
{
    $contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
    if ($contentType === 'application/json') {
        $rawBody = file_get_contents('php://input');
        if ($rawBody === false || strlen($rawBody) > 16384) {
            respondDeviceJson(413, ['error' => 'El cuerpo de la solicitud está vacío o es demasiado grande.']);
        }

        try {
            $payload = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            respondDeviceJson(400, ['error' => 'El JSON no es válido.']);
        }
    } elseif ($method === 'POST'
        && ($contentType === 'application/x-www-form-urlencoded' || $contentType === 'multipart/form-data')) {
        $payload = $_POST;
    } else {
        respondDeviceJson(415, ['error' => 'Usa application/json para enviar los datos del dispositivo.']);
    }

    if (!is_array($payload)) {
        respondDeviceJson(400, ['error' => 'El cuerpo debe contener un objeto JSON o un formulario.']);
    }

    return $payload;
}

function validateDevicePayload(array $payload): array
{
    $device = [
        'idDevice' => validateDeviceId($payload),
        'descripcion' => validateDeviceDescription($payload['descripcion'] ?? null),
    ];
    $device['status'] = array_key_exists('status', $payload)
        ? validateDeviceStatus($payload['status'])
        : true;

    return $device;
}

function validateDeviceUpdatePayload(array $payload): array
{
    $device = ['idDevice' => validateDeviceId($payload)];
    if (array_key_exists('descripcion', $payload)) {
        $device['descripcion'] = validateDeviceDescription($payload['descripcion']);
    }

    if (array_key_exists('status', $payload)) {
        $device['status'] = validateDeviceStatus($payload['status']);
    }

    if (array_key_exists('enLinea', $payload)) {
        if (!is_bool($payload['enLinea'])) {
            respondDeviceJson(422, ['error' => 'enLinea debe ser un valor booleano.']);
        }
        $device['enLinea'] = $payload['enLinea'];
    }

    if (count($device) === 1) {
        respondDeviceJson(422, ['error' => 'Incluye descripcion, status o enLinea para actualizar.']);
    }

    return $device;
}

function validateDeviceId(array $payload): int
{
    $deviceId = filter_var($payload['idDevice'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($deviceId === false) {
        respondDeviceJson(422, ['error' => 'idDevice debe ser un entero positivo.']);
    }

    return (int) $deviceId;
}

function validateDeviceStatus($status): bool
{
    if (!is_bool($status)) {
        respondDeviceJson(422, ['error' => 'status debe ser un valor booleano.']);
    }

    return $status;
}

function validateDeviceDescription($description): string
{
    if (!is_string($description)) {
        respondDeviceJson(422, ['error' => 'descripcion debe ser texto de 1 a 200 caracteres.']);
    }

    $description = trim($description);
    $descriptionLength = preg_match_all('/./us', $description, $matches);
    if ($description === '' || $descriptionLength === false || $descriptionLength > 200) {
        respondDeviceJson(422, ['error' => 'descripcion debe ser texto de 1 a 200 caracteres.']);
    }

    return $description;
}
