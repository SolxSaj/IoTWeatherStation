<?php

function getDeviceNotificationTimestamp(): MongoDB\BSON\UTCDateTime
{
    return new MongoDB\BSON\UTCDateTime((int) round(microtime(true) * 1000));
}

function recordDeviceHeartbeat(MongoDB\Collection $collection, int $deviceId): ?MongoDB\BSON\UTCDateTime
{
    $timestamp = getDeviceNotificationTimestamp();
    $result = $collection->updateOne(
        ['idDevice' => $deviceId, 'descripcion' => ['$type' => 'string']],
        ['$set' => ['enLinea' => true, 'ultimaNotificacion' => $timestamp]]
    );

    return $result->getMatchedCount() === 1 ? $timestamp : null;
}

function isDeviceOnline(MongoDB\Collection $collection, array $device): bool
{
    if (($device['enLinea'] ?? false) !== true) {
        return false;
    }

    $lastNotification = $device['ultimaNotificacion'] ?? null;
    $cutoff = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $cutoff = $cutoff->modify('-180 seconds');
    if ($lastNotification instanceof MongoDB\BSON\UTCDateTime
        && $lastNotification->toDateTime() >= $cutoff) {
        return true;
    }

    if (!isset($device['_id'])) {
        return false;
    }

    $filter = ['_id' => $device['_id'], 'enLinea' => true];
    if (array_key_exists('ultimaNotificacion', $device)) {
        $filter['ultimaNotificacion'] = $lastNotification;
    } else {
        $filter['ultimaNotificacion'] = ['$exists' => false];
    }

    if (!($lastNotification instanceof MongoDB\BSON\UTCDateTime)) {
        $result = $collection->updateOne(
            $filter,
            ['$set' => ['ultimaNotificacion' => getDeviceNotificationTimestamp()]]
        );
        if ($result->getMatchedCount() === 1) {
            return true;
        }

        $currentDevice = $collection->findOne(
            ['_id' => $device['_id']],
            [
                'projection' => ['enLinea' => 1, 'ultimaNotificacion' => 1],
                'typeMap' => ['root' => 'array', 'document' => 'array', 'array' => 'array'],
            ]
        );
        $currentNotification = is_array($currentDevice) ? ($currentDevice['ultimaNotificacion'] ?? null) : null;
        return is_array($currentDevice)
            && ($currentDevice['enLinea'] ?? false) === true
            && $currentNotification instanceof MongoDB\BSON\UTCDateTime
            && $currentNotification->toDateTime() >= $cutoff;
    }

    $result = $collection->updateOne($filter, ['$set' => ['enLinea' => false]]);
    if ($result->getMatchedCount() === 0) {
        $currentDevice = $collection->findOne(
            ['_id' => $device['_id']],
            [
                'projection' => ['enLinea' => 1, 'ultimaNotificacion' => 1],
                'typeMap' => ['root' => 'array', 'document' => 'array', 'array' => 'array'],
            ]
        );
        $currentNotification = is_array($currentDevice) ? ($currentDevice['ultimaNotificacion'] ?? null) : null;
        if (is_array($currentDevice)
            && ($currentDevice['enLinea'] ?? false) === true
            && $currentNotification instanceof MongoDB\BSON\UTCDateTime
            && $currentNotification->toDateTime() >= $cutoff) {
            return true;
        }
    }

    return false;
}
