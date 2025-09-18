<?php
// logs.php
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");

// allow only GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

require_once __DIR__ . '/config.php'; // uses $dbh PDO

// Read query params
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = isset($_GET['per_page']) ? min(500, max(1, (int)$_GET['per_page'])) : 50;
$offset = ($page - 1) * $per_page;

$name = isset($_GET['name']) ? trim($_GET['name']) : null;
$from = isset($_GET['from']) ? trim($_GET['from']) : null; // expected YYYY-MM-DD
$to = isset($_GET['to']) ? trim($_GET['to']) : null;     // expected YYYY-MM-DD

// Build WHERE clauses
$where = [];
$params = [];

// Filter by name (partial)
if ($name !== null && $name !== '') {
    $where[] = "name LIKE :name";
    $params[':name'] = '%' . $name . '%';
}

// Date range filter: prefer event_time (converted from webhook timestamp); fallback to created_at
// We'll use event_time if not null, otherwise created_at. To make this simple and fast, we
// will filter using COALESCE(event_time, created_at)
if ($from) {
    // validate simple YYYY-MM-DD form
    $from_dt = DateTime::createFromFormat('Y-m-d', $from);
    if ($from_dt) {
        $where[] = "COALESCE(event_time, created_at) >= :from";
        $params[':from'] = $from_dt->format('Y-m-d') . ' 00:00:00';
    }
}
if ($to) {
    $to_dt = DateTime::createFromFormat('Y-m-d', $to);
    if ($to_dt) {
        $where[] = "COALESCE(event_time, created_at) <= :to";
        $params[':to'] = $to_dt->format('Y-m-d') . ' 23:59:59';
    }
}

$where_sql = '';
if (count($where) > 0) {
    $where_sql = 'WHERE ' . implode(' AND ', $where);
}

// total count
try {
    $countSql = "SELECT COUNT(*) as cnt FROM transaction_logs $where_sql";
    $countStmt = $dbh->prepare($countSql);
    foreach ($params as $k => $v) $countStmt->bindValue($k, $v);
    $countStmt->execute();
    $total = (int)$countStmt->fetch(PDO::FETCH_ASSOC)['cnt'];

    // fetch data
    $dataSql = "SELECT id, msisdn, activation, productID, description, timestamp_ms, event_time, trxId, name, created_at
                FROM transaction_logs
                $where_sql
                ORDER BY created_at DESC
                LIMIT :limit OFFSET :offset";
    $dataStmt = $dbh->prepare($dataSql);
    foreach ($params as $k => $v) $dataStmt->bindValue($k, $v);
    $dataStmt->bindValue(':limit', (int)$per_page, PDO::PARAM_INT);
    $dataStmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
    $dataStmt->execute();
    $rows = $dataStmt->fetchAll(PDO::FETCH_ASSOC);

    $total_pages = (int) ceil($total / $per_page);

    echo json_encode([
        'status' => 'success',
        'meta' => [
            'total' => $total,
            'page' => $page,
            'per_page' => $per_page,
            'total_pages' => $total_pages
        ],
        'data' => $rows
    ]);
    exit;
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database error', 'detail' => $e->getMessage()]);
    exit;
}
