<?php

return [
    'uri' => getenv('MONGODB_URI') ?:'mongodb+srv://solracsajor22_db_user:6mxFn9lWIm20evdQ@iotweatherstation.65uimgh.mongodb.net/',
    'database' => 'IoTWheatherStation',
    'collection' => 'IoTWheatherStation',
    'apiToken' => getenv('TOKEN') ?: 'Aa1234567890BbCcDdEeFfGgHhIiJjK2',
    'deleteToken' => getenv('DELETE_TOKEN') ?: '',
];
