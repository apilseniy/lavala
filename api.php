<?php
header('Content-Type: application/json; charset=utf-8');

// ===== ЧТЕНИЕ JSON =====
$input = json_decode(file_get_contents('php://input'), true);

// ===== UPDATE JS TIME =====
if (isset($input['update_js'], $input['id'], $input['js_time'])) {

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

// ===== ПОЛУЧЕНИЕ ПОСЛЕДНЕЙ ЗАПИСИ =====
if (isset($_GET['last']) && $_GET['last'] === '1') {

    $conn = new mysqli("localhost", "root", "", "speed_test");
    if ($conn->connect_error) {
        echo json_encode(['error' => 'DB error']);
        exit;
    }

    $sql = "SELECT php_time, js_time, created_at
            FROM results
            WHERE algorithm = 'linear_search'
            ORDER BY id DESC
            LIMIT 1";

    $res = $conn->query($sql);
    $row = $res ? $res->fetch_assoc() : null;

    $conn->close();

    echo json_encode($row ?: ['error' => 'Нет данных'], JSON_UNESCAPED_UNICODE);
    exit;
}

// ===== PHP ЛИНЕЙНЫЙ ПОИСК + INSERT =====
try {
    $numbers = $input['numbers'] ?? [];
    $target  = $input['target'] ?? null;

    if (!is_array($numbers) || $target === null) {
        throw new Exception("Неверные входные данные");
    }

    $repeats = 100;
    $start = microtime(true);
    $index = -1;

    for ($r = 0; $r < $repeats; $r++) {
        $index = -1;
        foreach ($numbers as $i => $val) {
            if ($val == $target) {
                $index = $i;
                break;
            }
        }
    }

    $phpTime = (microtime(true) - $start) * 1000;

    // ===== INSERT PHP TIME =====
    $conn = new mysqli("localhost", "root", "", "speed_test");
    if ($conn->connect_error) {
        throw new Exception("DB error");
    }

    $algorithm = "linear_search";
    $stmt = $conn->prepare(
        "INSERT INTO results (php_time, algorithm) VALUES (?, ?)"
    );
    $stmt->bind_param("ds", $phpTime, $algorithm);
    $stmt->execute();

    $insertId = $stmt->insert_id;

    $stmt->close();
    $conn->close();

    echo json_encode([
        'id' => $insertId,
        'index' => $index,
        'php_time' => round($phpTime, 10),
        'repeats' => $repeats
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
