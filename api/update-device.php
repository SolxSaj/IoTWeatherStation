<?php

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
require_once __DIR__ . '/device-common.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'PUT') {
    header('Allow: PUT');
    respondDeviceJson(405, ['error' => 'Método no permitido. Usa PUT.']);
}

try {
    require_once __DIR__ . '/../includes/db.php';
    require_once __DIR__ . '/../includes/device-status.php';
    authorizeDeviceApi();

    $device = validateDeviceUpdatePayload(readDevicePayload('PUT'));
    $updates = $device;
    unset($updates['idDevice']);
    if (($updates['enLinea'] ?? false) === true) {
        $updates['ultimaNotificacion'] = getDeviceNotificationTimestamp();
    }

    $result = getWeatherCollection()->updateOne(
        ['idDevice' => $device['idDevice'], 'descripcion' => ['$type' => 'string']],
        ['$set' => $updates]
    );

    if ($result->getMatchedCount() === 0) {
        respondDeviceJson(404, ['error' => 'No existe un dispositivo registrado con ese idDevice.']);
    }

    respondDeviceJson(200, ['ok' => true, 'device' => $device]);
} catch (Throwable $error) {
    error_log('Device update API error: ' . get_class($error) . ' (code ' . $error->getCode() . ').');
    respondDeviceJson(500, ['error' => 'No se pudo actualizar el dispositivo.']);
}
