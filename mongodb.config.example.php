<?php

return [
    'uri' => getenv('MONGODB_URI') ?:'',
    'database' => 'IoTWheatherStation',
    'collection' => 'IoTWheatherStation',
    'apiToken' => getenv('TOKEN') ?: '',
    'deleteToken' => getenv('DELETE_TOKEN') ?: '',
];
