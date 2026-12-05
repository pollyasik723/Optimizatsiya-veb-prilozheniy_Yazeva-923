<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');
$input = getJsonInput();

// 1. Серверная валидация email
if (empty($input['email']) || !filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
    jsonResponse(['error' => 'Некорректный email'], 400);
}

// 2. Проверка имени
if (empty($input['name'])) {
    jsonResponse(['error' => 'Введите имя'], 400);
}

try {
    jsonResponse(['message' => 'Подписка оформлена'], 200);
} catch (Exception $e) {
    jsonResponse(['error' => 'Ошибка базы данных'], 500);
}