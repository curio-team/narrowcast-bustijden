<?php

const LOCALHOST = 'http://localhost:';
const GITHUB_PAGES = 'https://curio-team.github.io';

$http_origin = $_SERVER['HTTP_ORIGIN'] ?? '';

if ($http_origin === GITHUB_PAGES || substr($http_origin, 0, strlen(LOCALHOST)) === LOCALHOST) {
    header("Access-Control-Allow-Origin: $http_origin");
    header('Access-Control-Allow-Methods: GET');
    header('Vary: Origin');
} else {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Forbidden']);
    exit;
}

$url = 'http://v0.ovapi.nl/';

if (isset($_GET['timingPointCodes'])) {
    // Comma separated stop codes, e.g. 72000640,72000810. Takes precedence over stopAreaCode,
    // because OVapi doesn't link every stop to a stop area.
    $timingPointCodes = $_GET['timingPointCodes'];

    if (!is_string($timingPointCodes) || !preg_match('/^\d{1,10}(,\d{1,10}){0,9}$/D', $timingPointCodes)) {
        http_response_code(400);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Ongeldige haltecode']);
        exit;
    }

    $url .= 'tpc/' . $timingPointCodes;
} elseif (isset($_GET['stopAreaCode'])) {
    $url .= 'stopareacode/' . urlencode($_GET['stopAreaCode']);
} else {
    $url .= 'stopareacode/BdOud';
}

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HEADER, false);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true); // Follow redirects
curl_setopt($ch, CURLOPT_HTTPGET, true); // Make a GET request

$response = curl_exec($ch);

if (curl_errno($ch)) {
    http_response_code(502);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Bad Gateway']);
} else {
    header('Content-Type: application/json');
    echo $response;
}

curl_close($ch);
?>
