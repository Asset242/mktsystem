<?php
// webhook.php
header('Content-Type: application/json');

// Allow CORS for frontend dev (adjust origin as required)
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

// short-circuit preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/config.php'; // uses $dbh PDO

// Read raw body
$raw = file_get_contents('php://input');
if (!$raw) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Empty request body']);
    exit;
}

// Clean up invalid whitespace (non-breaking space, etc.)
$clean = preg_replace('/[\x{00A0}\x{200B}\x{FEFF}]/u', ' ', $raw);

// Decode JSON after cleaning
$data = json_decode($clean, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid JSON',
        'detail' => json_last_error_msg(),
        'raw' => $clean
    ]);
    exit;
}


// Required fields from your example (we'll tolerate some missing, but require msisdn and trxId)
$required = ['msisdn', 'trxId'];
foreach ($required as $r) {
    if (empty($data[$r])) {
        http_response_code(422);
        echo json_encode(['status' => 'error', 'message' => "Missing required field: $r"]);
        exit;
    }
}

// Normalize fields
$msisdn = (string) ($data['msisdn'] ?? '');
$activation = isset($data['activation']) ? (int)$data['activation'] : null;
$productID = isset($data['productID']) ? (string)$data['productID'] : null;
$description = isset($data['description']) ? (string)$data['description'] : null;
$timestamp_ms = isset($data['timestamp']) ? (int)$data['timestamp'] : null; // epoch millis
$trxId = (string) ($data['trxId'] ?? '');
$name = isset($data['name']) ? (string)$data['name'] : null;

// Prepare insert; compute event_time from timestamp_ms if provided
try {
    // If you created UNIQUE index on trxId, duplicates will throw exception; we catch and return 409
    $sql = "INSERT INTO transaction_logs (msisdn, activation, productID, description, timestamp_ms, event_time, trxId, name)
            VALUES (:msisdn, :activation, :productID, :description, :timestamp_ms,
                    " . ($timestamp_ms ? "FROM_UNIXTIME(:timestamp_ms_div1000)" : "NULL") . ",
                    :trxId, :name)";
    $stmt = $dbh->prepare($sql);

    // Bind values
    $stmt->bindValue(':msisdn', $msisdn);
    $stmt->bindValue(':activation', $activation, PDO::PARAM_INT);
    $stmt->bindValue(':productID', $productID);
    $stmt->bindValue(':description', $description);
    if ($timestamp_ms) {
        // MySQL FROM_UNIXTIME expects seconds; we pass seconds by dividing ms by 1000
        // PDO can't bind an expression directly; pass seconds value:
        $stmt->bindValue(':timestamp_ms_div1000', $timestamp_ms / 1000);
        // Also store original ms
        $stmt->bindValue(':timestamp_ms', $timestamp_ms, PDO::PARAM_INT);
    } else {
        $stmt->bindValue(':timestamp_ms', null, PDO::PARAM_NULL);
    }
    $stmt->bindValue(':trxId', $trxId);
    $stmt->bindValue(':name', $name);

    $stmt->execute();

    $insertId = $dbh->lastInsertId();
    http_response_code(201);
    echo json_encode(['status' => 'success', 'message' => 'Record saved successfully']);
    exit;
} catch (PDOException $e) {
    // duplicate trxId
    if ($e->errorInfo[1] ?? null === 1062) {
        http_response_code(409);
        echo json_encode(['status' => 'error', 'message' => 'Duplicate trxId']);
        exit;
    }
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database error', 'detail' => $e->getMessage()]);
    exit;
}
