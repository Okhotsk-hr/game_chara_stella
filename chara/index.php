<?php
header('Content-Type: application/json; charset=UTF-8');

$jsonPath = __DIR__ . '/charadata.json';

if (!is_file($jsonPath)) {
    http_response_code(404);
    echo json_encode(['error' => 'charadata.json not found'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$jsonText = file_get_contents($jsonPath);
if ($jsonText === false) {
    http_response_code(500);
    echo json_encode(['error' => 'failed to read charadata.json'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$characters = json_decode($jsonText, true);
if (!is_array($characters)) {
    http_response_code(500);
    echo json_encode(['error' => 'invalid JSON format'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$requestedFields = null;
if (isset($_GET['fields']) && $_GET['fields'] !== '') {
    $parts = explode(',', (string)$_GET['fields']);
    $requestedFields = [];

    foreach ($parts as $part) {
        $field = trim($part);
        if ($field !== '') {
            $requestedFields[$field] = true;
        }
    }

    if ($requestedFields === []) {
        http_response_code(400);
        echo json_encode(['error' => 'invalid fields parameter'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}

$filterFields = static function (array $character, ?array $fields): array {
    if ($fields === null) {
        return $character;
    }

    $filtered = [];
    foreach ($fields as $field => $_) {
        if (array_key_exists($field, $character)) {
            $filtered[$field] = $character[$field];
        }
    }

    return $filtered;
};

if (isset($_GET['id']) && $_GET['id'] !== '') {
    $id = (int)$_GET['id'];

    foreach ($characters as $character) {
        if (isset($character['id']) && (int)$character['id'] === $id) {
            echo json_encode($filterFields($character, $requestedFields), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }
    }

    http_response_code(404);
    echo json_encode(['error' => 'character not found'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$result = [];
foreach ($characters as $character) {
    if (is_array($character)) {
        $result[] = $filterFields($character, $requestedFields);
    }
}

echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
