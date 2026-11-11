<?php

function redirectWithDeleteNotice(string $message): never
{
    $_SESSION['delete_notice'] = $message;
    $filters = [];

    foreach (['device', 'from', 'to'] as $filterName) {
        $filterValue = $_POST[$filterName] ?? null;
        if (is_string($filterValue) && $filterValue !== '') {
            $filters[$filterName] = $filterValue;
        }
    }

    $query = $filters ? '?' . http_build_query($filters) : '';
    header('Location: ../index.php' . $query, true, 303);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Método no permitido.');
}

$forwardedHttps = ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
$directHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_set_cookie_params([
    'httponly' => true,
    'secure' => $forwardedHttps || $directHttps,
    'samesite' => 'Lax',
]);
session_start();

try {
    require __DIR__ . '/../includes/db.php';
    $settings = getMongoSettings();
    $deleteToken = $settings['deleteToken'] ?? '';

    if (!is_string($deleteToken) || strlen($deleteToken) < 32) {
        redirectWithDeleteNotice('La eliminación no está habilitada: configura DELETE_TOKEN.');
    }

    $csrfToken = $_SESSION['csrf_token'] ?? '';
    $submittedCsrfToken = $_POST['csrf_token'] ?? '';
    if (!is_string($csrfToken) || $csrfToken === '' || !is_string($submittedCsrfToken)
        || !hash_equals($csrfToken, $submittedCsrfToken)) {
        redirectWithDeleteNotice('La sesión expiró. Recarga la página e intenta de nuevo.');
    }

    $submittedDeleteToken = $_POST['delete_token'] ?? '';
    if (!is_string($submittedDeleteToken) || !hash_equals($deleteToken, $submittedDeleteToken)) {
        redirectWithDeleteNotice('Clave de eliminación incorrecta.');
    }

    $recordId = $_POST['record_id'] ?? '';
    if (!is_string($recordId) || !preg_match('/^[a-f0-9]{24}$/i', $recordId)) {
        redirectWithDeleteNotice('El identificador de la lectura no es válido.');
    }

    $result = getWeatherCollection()->deleteOne([
        '_id' => new MongoDB\BSON\ObjectId($recordId),
        'temp' => ['$type' => 'number'],
        'timestamp' => ['$type' => 'date'],
    ]);

    if ($result->getDeletedCount() !== 1) {
        redirectWithDeleteNotice('No se encontró la lectura o ya fue eliminada.');
    }

    redirectWithDeleteNotice('La lectura se eliminó correctamente.');
} catch (Throwable $error) {
    error_log('Reading deletion error: ' . get_class($error) . ' (code ' . $error->getCode() . ').');
    redirectWithDeleteNotice('No se pudo eliminar la lectura.');
}