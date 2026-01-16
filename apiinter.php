<?php
header('Content-Type: application/json; charset=utf-8');

$conn = new mysqli("localhost", "root", "", "speed_test");
if ($conn->connect_error) {
    echo json_encode(['error' => 'DB error']);
    exit;
}

/* =====================================================
   ПОЛУЧЕНИЕ ПОСЛЕДНЕЙ ЗАПИСИ (ТОЛЬКО ДЛЯ ПРОСМОТРА)
===================================================== */
if (isset($_GET['last']) && $_GET['last'] === '1') {
    $res = $conn->query("
        SELECT php_time, js_time, created_at
        FROM results
        WHERE algorithm = 'interpolation'
        ORDER BY id DESC
        LIMIT 1
    ");
    echo json_encode($res->fetch_assoc(), JSON_UNESCAPED_UNICODE);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

/* =====================================================
   ОБНОВЛЕНИЕ JS TIME (ТОЛЬКО ДЛЯ СУЩЕСТВУЮЩЕЙ ЗАПИСИ)
===================================================== */
if (isset($input['update_js'])) {
    if (!isset($input['id'], $input['js_time'])) {
        echo json_encode(['error' => 'Missing data']);
        exit;
    }

    $stmt = $conn->prepare(
        "UPDATE results SET js_time = ? WHERE id = ?"
    );
    $stmt->bind_param("di", $input['js_time'], $input['id']);
    $stmt->execute();

    echo json_encode(['ok' => true]);
    exit;
}

/* =====================================================
   PHP: ИНТЕРПОЛЯЦИОННЫЙ ПОИСК (ОСНОВНОЙ ЗАПУСК)
===================================================== */
$numbers = $input['numbers'] ?? [];
$target  = $input['target'] ?? null;

if (!is_array($numbers) || $target === null) {
    echo json_encode(['error' => 'Неверные данные']);
    exit;
}

/* гарантируем сортировку */
sort($numbers);

$repeats = 100;
$start = microtime(true);
$index = -1;

for ($r = 0; $r < $repeats; $r++) {
    $low = 0;
    $high = count($numbers) - 1;

    while (
        $low <= $high &&
        $numbers[$low] != $numbers[$high] &&
        $target >= $numbers[$low] &&
        $target <= $numbers[$high]
    ) {
        $pos = $low + (int)(
            (($target - $numbers[$low]) * ($high - $low)) /
            ($numbers[$high] - $numbers[$low])
        );

        if (!isset($numbers[$pos])) {
            break;
        }

        if ($numbers[$pos] == $target) {
            $index = $pos;
            break;
        }

        if ($numbers[$pos] < $target) {
            $low = $pos + 1;
        } else {
            $high = $pos - 1;
        }
    }
}

$phpTime = (microtime(true) - $start) * 1000;

/* =====================================================
   СОХРАНЕНИЕ РЕЗУЛЬТАТА PHP
===================================================== */
$stmt = $conn->prepare(
    "INSERT INTO results (php_time, algorithm) VALUES (?, ?)"
);
$algorithm = 'interpolation';
$stmt->bind_param("ds", $phpTime, $algorithm);
$stmt->execute();

$id = $stmt->insert_id;

echo json_encode([
    'id' => $id,
    'index' => $index,
    'php_time' => $phpTime
], JSON_UNESCAPED_UNICODE);
