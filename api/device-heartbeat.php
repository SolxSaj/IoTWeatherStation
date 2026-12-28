<?php

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
require_once __DIR__ . '/device-common.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respondDeviceJson(405, ['error' => 'Método no permitido. Usa POST.']);
}

try {
    require_once __DIR__ . '/../includes/db.php';
    require_once __DIR__ . '/../includes/device-status.php';
    authorizeDeviceApi();

    $payload = readDevicePayload('POST');
    $deviceId = validateDeviceId($payload);
    $timestamp = recordDeviceHeartbeat(getWeatherCollection(), $deviceId);
    if ($timestamp === null) {
        respondDeviceJson(404, ['error' => 'No existe un dispositivo registrado con ese idDevice.']);
    }

    respondDeviceJson(200, [
        'ok' => true,
        'idDevice' => $deviceId,
        'enLinea' => true,
        'ultimaNotificacion' => $timestamp->toDateTime()->format(DATE_ATOM),
    ]);
} catch (Throwable $error) {
    error_log('Device heartbeat API error: ' . get_class($error) . ' (code ' . $error->getCode() . ').');
    respondDeviceJson(500, ['error' => 'No se pudo registrar la notificación del dispositivo.']);
}
