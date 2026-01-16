<?php
header('Content-Type: application/json; charset=utf-8');

$conn = new mysqli("localhost", "root", "", "speed_test");
if ($conn->connect_error) {
    echo json_encode(['error' => 'DB error']);
    exit;
}

/* ===== ПОЛУЧЕНИЕ ПОСЛЕДНЕЙ ЗАПИСИ ===== */
if (isset($_GET['last']) && $_GET['last'] === '1') {

    $stmt = $conn->prepare(
        "SELECT php_time, js_time, created_at
         FROM results
         WHERE algorithm = ?
         ORDER BY id DESC
         LIMIT 1"
    );

    $algorithm = 'binar_search';
    $stmt->bind_param("s", $algorithm);
    $stmt->execute();

    $res = $stmt->get_result();
    $row = $res->fetch_assoc();

    $stmt->close();
    $conn->close();

    echo json_encode($row ?: ['error' => 'Нет данных'], JSON_UNESCAPED_UNICODE);
    exit;
}

/* ===== ЧТЕНИЕ JSON ===== */
$input = json_decode(file_get_contents('php://input'), true);

/* ===== UPDATE JS TIME ===== */
if (
    isset($input['update_js'], $input['id'], $input['js_time']) &&
    $input['update_js'] === true
) {
    $stmt = $conn->prepare(
        "UPDATE results SET js_time = ? WHERE id = ?"
    );
    $stmt->bind_param("di", $input['js_time'], $input['id']);
    $stmt->execute();

    $stmt->close();
    $conn->close();

    echo json_encode(['status' => 'js_time_updated']);
    exit;
}

/* ===== PHP: БИНАРНЫЙ ПОИСК ===== */
$numbers = $input['numbers'] ?? [];
$target  = $input['target'] ?? null;

if (!is_array($numbers) || $target === null) {
    $conn->close();
    echo json_encode(['error' => 'Неверные данные']);
    exit;
}

/* защита и сортировка */
$numbers = array_map('intval', $numbers);
sort($numbers);

/* измерение времени */
$repeats = 100;
$start = microtime(true);
$index = -1;

for ($r = 0; $r < $repeats; $r++) {
    $left = 0;
    $right = count($numbers) - 1;
    $index = -1;

    while ($left <= $right) {
        $mid = intdiv($left + $right, 2);

        if ($numbers[$mid] === $target) {
            $index = $mid;
            break;
        }

        if ($numbers[$mid] < $target) {
            $left = $mid + 1;
        } else {
            $right = $mid - 1;
        }
    }
}

$phpTime = (microtime(true) - $start) * 1000;

/* ===== INSERT PHP TIME ===== */
$stmt = $conn->prepare(
    "INSERT INTO results (php_time, algorithm) VALUES (?, ?)"
);
$algorithm = 'binar_search';
$stmt->bind_param("ds", $phpTime, $algorithm);
$stmt->execute();

$id = $stmt->insert_id;

$stmt->close();
$conn->close();

/* ===== ОТВЕТ ===== */
echo json_encode([
    'id' => $id,
    'index' => $index,
    'php_time' => $phpTime,
    'repeats' => $repeats
], JSON_UNESCAPED_UNICODE);
