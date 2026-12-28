<?php

require __DIR__ . '/../includes/db.php';

$collection = getWeatherCollection();

while (true) {
    try {
        $cutoff = new MongoDB\BSON\UTCDateTime((int) floor(microtime(true) * 1000) - 180000);
        $result = $collection->updateMany(
            [
                'descripcion' => ['$type' => 'string'],
                'enLinea' => true,
                '$or' => [
                    ['ultimaNotificacion' => ['$lt' => $cutoff]],
                    ['ultimaNotificacion' => ['$exists' => false]],
                    ['ultimaNotificacion' => ['$not' => ['$type' => 'date']]],
                ],
            ],
            ['$set' => ['enLinea' => false]]
        );

        if ($result->getModifiedCount() > 0) {
            error_log('Device presence worker marked ' . $result->getModifiedCount() . ' device(s) offline.');
        }
    } catch (Throwable $error) {
        error_log('Device presence worker error: ' . get_class($error) . ' (code ' . $error->getCode() . ').');
    }

    usleep(5_000_000);
}
