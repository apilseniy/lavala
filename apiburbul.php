<?php
header('Content-Type: application/json; charset=utf-8');

// ===== ЧТЕНИЕ JSON =====
$input = json_decode(file_get_contents('php://input'), true);

// ===== UPDATE JS TIME =====
if (isset($input['update_js']) && isset($input['id']) && isset($input['js_time'])) {

    $conn = new mysqli("localhost", "root", "", "speed_test");
    if ($conn->connect_error) {
        echo json_encode(['error' => 'DB error']);
        exit;
    }

    $stmt = $conn->prepare(
        "UPDATE results SET js_time = ? WHERE id = ?"
    );
    $stmt->bind_param("di", $input['js_time'], $input['id']);
    $stmt->execute();

    $stmt->close();
    $conn->close();

    echo json_encode(['status' => 'js_time updated']);
    exit;
}

// ===== ЗАПРОС ПОСЛЕДНЕЙ ЗАПИСИ =====
if (isset($_GET['last']) && $_GET['last'] === '1') {

    $conn = new mysqli("localhost", "root", "", "speed_test");
    if ($conn->connect_error) {
        echo json_encode(['error' => 'DB error']);
        exit;
    }

    $sql = "SELECT php_time, js_time, created_at
            FROM results
            ORDER BY id DESC
            LIMIT 1";

    $res = $conn->query($sql);
    $row = $res ? $res->fetch_assoc() : null;

    $conn->close();

    echo json_encode($row ?: ['error' => 'Нет данных'], JSON_UNESCAPED_UNICODE);
    exit;
}

// ===== PHP АЛГОРИТМ + INSERT =====
try {
    $numbers = $input['numbers'] ?? [];

    if (!is_array($numbers)) {
        throw new Exception("Неверные входные данные");
    }

    $start = microtime(true);

    // 🔹 Пузырьковая сортировка (PHP)
    $arr = $numbers;
    $n = count($arr);

    for ($i = 0; $i < $n - 1; $i++) {
        for ($j = 0; $j < $n - $i - 1; $j++) {
            if ($arr[$j] > $arr[$j + 1]) {
                [$arr[$j], $arr[$j + 1]] = [$arr[$j + 1], $arr[$j]];
            }
        }
    }

    $durationMs = (microtime(true) - $start) * 1000;

    // ===== INSERT PHP TIME =====
    $conn = new mysqli("localhost", "root", "", "speed_test");
    if ($conn->connect_error) {
        throw new Exception("DB error");
    }

    $algorithm = "bubblesort";
    $stmt = $conn->prepare(
        "INSERT INTO results (php_time, algorithm) VALUES (?, ?)"
    );
    $stmt->bind_param("ds", $durationMs, $algorithm);
    $stmt->execute();

    $insertId = $stmt->insert_id;

    $stmt->close();
    $conn->close();

    echo json_encode([
        'id' => $insertId,
        'sorted' => $arr,
        'php_time' => round($durationMs, 10)
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
