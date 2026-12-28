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
    authorizeDeviceApi();

    $device = validateDevicePayload(readDevicePayload('POST'));
    $collection = getWeatherCollection();
    $existingDevice = $collection->findOne(
        ['idDevice' => $device['idDevice'], 'descripcion' => ['$type' => 'string']],
        ['projection' => ['_id' => 1]]
    );
    if ($existingDevice !== null) {
        respondDeviceJson(409, ['error' => 'Ya existe un dispositivo registrado con ese idDevice.']);
    }

    $device['enLinea'] = false;
    $collection->insertOne($device);
    respondDeviceJson(201, ['ok' => true, 'device' => $device]);
} catch (Throwable $error) {
    error_log('Device creation API error: ' . get_class($error) . ' (code ' . $error->getCode() . ').');
    respondDeviceJson(500, ['error' => 'No se pudo registrar el dispositivo.']);
}
