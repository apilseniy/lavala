<?php
header('Content-Type: application/json; charset=utf-8');

/* ===== CONNECT ===== */
function db() {
    $conn = new mysqli("localhost", "root", "", "speed_test");
    if ($conn->connect_error) {
        echo json_encode(['error' => 'DB error']);
        exit;
    }
    return $conn;
}

/* ===== READ INPUT ===== */
$input = json_decode(file_get_contents('php://input'), true);

/* ===== UPDATE JS TIME ===== */
if (isset($input['update_js'], $input['id'], $input['js_time'])) {
    $conn = db();

    $stmt = $conn->prepare(
        "UPDATE results SET js_time = ? WHERE id = ?"
    );
    $stmt->bind_param("di", $input['js_time'], $input['id']);
    $stmt->execute();

    echo json_encode(['ok' => true]);
    exit;
}

/* ===== GET LAST ===== */
if (isset($_GET['last']) && $_GET['last'] === '1') {
    $conn = db();

    $res = $conn->query(
        "SELECT php_time, js_time, created_at
         FROM results
         ORDER BY id DESC
         LIMIT 1"
    );

    echo json_encode($res->fetch_assoc() ?: ['error' => 'Нет данных']);
    exit;
}

/* ===== PHP: SHAKER SORT ===== */
if (!isset($input['numbers']) || !is_array($input['numbers'])) {
    echo json_encode(['error' => 'Неверные данные']);
    exit;
}

$numbers = $input['numbers'];
$n = count($numbers);

$start = microtime(true);

/* SHAKER SORT */
$left = 0;
$right = $n - 1;

while ($left < $right) {
    for ($i = $left; $i < $right; $i++) {
        if ($numbers[$i] > $numbers[$i + 1]) {
            [$numbers[$i], $numbers[$i + 1]] =
            [$numbers[$i + 1], $numbers[$i]];
        }
    }
    $right--;

    for ($i = $right; $i > $left; $i--) {
        if ($numbers[$i] < $numbers[$i - 1]) {
            [$numbers[$i], $numbers[$i - 1]] =
            [$numbers[$i - 1], $numbers[$i]];
        }
    }
    $left++;
}

$phpTime = (microtime(true) - $start) * 1000;

/* ===== INSERT ===== */
$conn = db();
$algorithm = 'shaker_sort';

$stmt = $conn->prepare(
    "INSERT INTO results (php_time, algorithm) VALUES (?, ?)"
);
$stmt->bind_param("ds", $phpTime, $algorithm);
$stmt->execute();

$id = $stmt->insert_id;

echo json_encode([
    'id' => $id,
    'sorted' => $numbers,
    'php_time' => round($phpTime, 5)
], JSON_UNESCAPED_UNICODE);
