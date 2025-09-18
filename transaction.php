<?php
// admin_transaction_logs.php
require_once __DIR__ . '/config.php';

// Read filters from GET
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = isset($_GET['per_page']) ? min(500, max(1, (int)$_GET['per_page'])) : 50;
$offset = ($page - 1) * $per_page;

$name = isset($_GET['name']) ? trim($_GET['name']) : '';
$from = isset($_GET['from']) ? trim($_GET['from']) : '';
$to = isset($_GET['to']) ? trim($_GET['to']) : '';

// Build WHERE clauses
$where = [];
$params = [];

// Filter by name (partial)
if ($name !== '') {
    $where[] = "name LIKE :name";
    $params[':name'] = '%' . $name . '%';
}

// Date range filter using COALESCE(event_time, created_at)
if ($from) {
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

// Get total count
try {
    $countSql = "SELECT COUNT(*) as cnt FROM transaction_logs $where_sql";
    $countStmt = $dbh->prepare($countSql);
    foreach ($params as $k => $v) {
        $countStmt->bindValue($k, $v);
    }
    $countStmt->execute();
    $total = (int)$countStmt->fetch(PDO::FETCH_ASSOC)['cnt'];

    // Fetch data
    $dataSql = "SELECT id, msisdn, activation, productID, description, timestamp_ms, event_time, trxId, name, created_at
                FROM transaction_logs
                $where_sql
                ORDER BY created_at DESC
                LIMIT :limit OFFSET :offset";
    $dataStmt = $dbh->prepare($dataSql);
    foreach ($params as $k => $v) {
        $dataStmt->bindValue($k, $v);
    }
    $dataStmt->bindValue(':limit', (int)$per_page, PDO::PARAM_INT);
    $dataStmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
    $dataStmt->execute();
    $rows = $dataStmt->fetchAll(PDO::FETCH_ASSOC);

    $total_pages = (int) ceil($total / $per_page);
    
} catch (PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
    $total = 0;
    $rows = [];
    $total_pages = 0;
}

// Calculate serial number start for current page
$serial_start = $offset + 1;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Transaction Logs</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #0a1525; /* Even deeper blue background */
            color: #ffffff; /* White text */
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar Styles */
        .sidebar {
            width: 250px;
            background-color: #081220; /* Very dark blue sidebar */
            padding: 20px 0;
            border-right: 1px solid #142a4a;
            flex-shrink: 0;
        }
        
        .logo {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid #142a4a;
            margin-bottom: 20px;
        }
        
        .logo h2 {
            color: #fff;
            font-size: 20px;
        }
        
        .menu {
            list-style: none;
        }
        
        .menu-item {
            padding: 15px 25px;
            border-left: 4px solid transparent;
            transition: all 0.3s;
        }
        
        .menu-item a {
            color: #e0e0e0;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .menu-item.active {
            background-color: #0d2b4d;
            border-left-color: #3a7bd5;
        }
        
        .menu-item:hover {
            background-color: #0a1e35;
            border-left-color: #3a7bd5;
        }
        
        .menu-item i {
            width: 20px;
            text-align: center;
        }
        
        /* Main Content Styles */
        .main-content {
            flex-grow: 1;
            padding: 20px;
            overflow-y: auto;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .header {
            background-color: #0d2b4d; /* Dark blue header */
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            text-align: center;
            border: 1px solid #1e4a7e;
        }
        
        .header h1 {
            font-size: 28px;
            margin-bottom: 5px;
        }
        
        .header p {
            opacity: 0.9;
        }
        
        .stats-section {
            background-color: #0d2b4d; /* Dark blue stats section */
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            border: 1px solid #1e4a7e;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }
        
        .stat-card {
            text-align: center;
            padding: 15px;
            background-color: #0f2341; /* Deeper blue card */
            color: white;
            border-radius: 8px;
            border: 1px solid #1e4a7e;
        }
        
        .stat-number {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 14px;
            opacity: 0.9;
        }
        
        .filter-section {
            background-color: #0d2b4d; /* Dark blue filter section */
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 30px;
            border: 1px solid #1e4a7e;
        }
        
        .filter-title {
            font-size: 18px;
            margin-bottom: 20px;
            color: #ffffff;
        }
        
        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            align-items: end;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group label {
            font-weight: 500;
            margin-bottom: 5px;
            color: #ffffff;
        }
        
        .form-group input, .form-group select {
            padding: 10px;
            background-color: #0f2341;
            color: #ffffff;
            border: 2px solid #1e4a7e;
            border-radius: 5px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: #3a7bd5;
        }
        
        .filter-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background-color: #2563eb; /* Normal blue button */
            color: white;
        }
        
        .btn-secondary {
            background-color: #6c757d;
            color: white;
        }
        
        .btn:hover {
            opacity: 0.9;
        }
        
        .table-section {
            background-color: #0d2b4d; /* Dark blue table section */
            border-radius: 10px;
            overflow: hidden;
            border: 1px solid #1e4a7e;
        }
        
        .table-responsive {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th {
            background-color: #0f2341; /* Dark blue table header */
            color: white;
            padding: 15px 10px;
            text-align: left;
            font-weight: 600;
            font-size: 14px;
            border-bottom: 2px solid #1e4a7e;
        }
        
        td {
            padding: 12px 10px;
            border-bottom: 1px solid #1e4a7e;
            font-size: 13px;
        }
        
        tr:nth-child(even) {
            background-color: #0a1e35;
        }
        
        tr:hover {
            background-color: #102a4d;
        }
        
        .no-data {
            text-align: center;
            padding: 40px;
            color: #a0aec0;
            font-style: italic;
        }
        
        .pagination {
            padding: 20px;
            text-align: center;
            background-color: #0d2b4d;
        }
        
        .pagination a, .pagination span {
            display: inline-block;
            padding: 8px 12px;
            margin: 2px;
            background-color: #0f2341;
            border: 1px solid #1e4a7e;
            border-radius: 4px;
            text-decoration: none;
            color: #ffffff;
            transition: all 0.3s;
        }
        
        .pagination a:hover {
            background-color: #1e4a7e;
        }
        
        .pagination .active {
            background-color: #2563eb;
            color: white;
            border-color: #2563eb;
        }
        
        .error-message {
            background-color: #4a1c29;
            color: #e6b3b3;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border: 1px solid #8b4252;
        }
        
        @media (max-width: 992px) {
            body {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
                border-right: none;
                border-bottom: 1px solid #142a4a;
            }
            
            .menu {
                display: flex;
                justify-content: center;
            }
            
            .menu-item {
                border-left: none;
                border-bottom: 4px solid transparent;
            }
            
            .menu-item.active {
                border-left-color: transparent;
                border-bottom-color: #3a7bd5;
            }
            
            .menu-item:hover {
                border-left-color: transparent;
                border-bottom-color: #3a7bd5;
            }
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }
            
            .filter-form {
                grid-template-columns: 1fr;
            }
            
            .menu {
                flex-direction: column;
            }
            
            th, td {
                padding: 8px 5px;
                font-size: 12px;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="logo">
            <h2>Admin Panel</h2>
        </div>
        <ul class="menu">
            <li class="menu-item active">
                <a href="#">
                    <i>🏠</i>
                    <span>Home</span>
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="container">
            <!-- Header -->
            <div class="header">
                <h1>Transaction Logs Administration</h1>
                <p>Manage and monitor all transaction activities</p>
            </div>

            <!-- Error Message -->
            <?php if (isset($error_message)): ?>
                <div class="error-message">
                    <?= htmlspecialchars($error_message) ?>
                </div>
            <?php endif; ?>

            <!-- Statistics Section -->
            <div class="stats-section">
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number"><?= number_format($total) ?></div>
                        <div class="stat-label">
                            <?php if ($name || $from || $to): ?>
                                Filtered Records
                            <?php else: ?>
                                Total Records
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?= $total_pages ?></div>
                        <div class="stat-label">Total Pages</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?= $per_page ?></div>
                        <div class="stat-label">Records Per Page</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?= $page ?></div>
                        <div class="stat-label">Current Page</div>
                    </div>
                </div>
            </div>

            <!-- Filter Section -->
            <div class="filter-section">
                <h3 class="filter-title">Filter Records</h3>
                <form method="get" class="filter-form">
                    <div class="form-group">
                        <label for="name">Name</label>
                        <input type="text" id="name" name="name" value="<?= htmlspecialchars($name) ?>" 
                               placeholder="Search by name...">
                    </div>
                    
                    <div class="form-group">
                        <label for="from">From Date</label>
                        <input type="date" id="from" name="from" value="<?= htmlspecialchars($from) ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="to">To Date</label>
                        <input type="date" id="to" name="to" value="<?= htmlspecialchars($to) ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="per_page">Records Per Page</label>
                        <select id="per_page" name="per_page">
                            <option value="25" <?= $per_page == 25 ? 'selected' : '' ?>>25</option>
                            <option value="50" <?= $per_page == 50 ? 'selected' : '' ?>>50</option>
                            <option value="100" <?= $per_page == 100 ? 'selected' : '' ?>>100</option>
                            <option value="200" <?= $per_page == 200 ? 'selected' : '' ?>>200</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <div class="filter-actions">
                            <button type="submit" class="btn btn-primary">Apply Filter</button>
                            <a href="admin_transaction_logs.php" class="btn btn-secondary">Reset</a>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Table Section -->
            <div class="table-section">
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>S/N</th>
                                <th>MSISDN</th>
                                <th>Activation</th>
                                <th>Product ID</th>
                                <th>Description</th>
                                <th>Transaction ID</th>
                                <th>Name</th>
                                <th>Event Time</th>
                                <th>Created At</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($rows)): ?>
                                <tr>
                                    <td colspan="9" class="no-data">No transaction logs found</td>
                                </tr>
                            <?php else: ?>
                                <?php $serial = $serial_start; ?>
                                <?php foreach ($rows as $row): ?>
                                    <tr>
                                        <td><?= $serial ?></td>
                                        <td><?= htmlspecialchars($row['msisdn'] ?? '') ?></td>
                                        <td><?= htmlspecialchars($row['activation'] ?? '') ?></td>
                                        <td><?= htmlspecialchars($row['productID'] ?? '') ?></td>
                                        <td><?= htmlspecialchars($row['description'] ?? '') ?></td>
                                        <td><?= htmlspecialchars($row['trxId'] ?? '') ?></td>
                                        <td><?= htmlspecialchars($row['name'] ?? '') ?></td>
                                        <td><?= htmlspecialchars($row['event_time'] ?? '') ?></td>
                                        <td><?= htmlspecialchars($row['created_at'] ?? '') ?></td>
                                    </tr>
                                    <?php $serial++; ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php
                        // Build query string for pagination links
                        $query_params = $_GET;
                        unset($query_params['page']);
                        $base_query = http_build_query($query_params);
                        $base_url = $base_query ? '?' . $base_query . '&' : '?';
                        ?>
                        
                        <?php if ($page > 1): ?>
                            <a href="<?= $base_url ?>page=<?= $page - 1 ?>">&laquo; Previous</a>
                        <?php endif; ?>
                        
                        <?php
                        $start_page = max(1, $page - 5);
                        $end_page = min($total_pages, $page + 5);
                        ?>
                        
                        <?php if ($start_page > 1): ?>
                            <a href="<?= $base_url ?>page=1">1</a>
                            <?php if ($start_page > 2): ?>
                                <span>...</span>
                            <?php endif; ?>
                        <?php endif; ?>
                        
                        <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                            <?php if ($i == $page): ?>
                                <span class="active"><?= $i ?></span>
                            <?php else: ?>
                                <a href="<?= $base_url ?>page=<?= $i ?>"><?= $i ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($end_page < $total_pages): ?>
                            <?php if ($end_page < $total_pages - 1): ?>
                                <span>...</span>
                            <?php endif; ?>
                            <a href="<?= $base_url ?>page=<?= $total_pages ?>"><?= $total_pages ?></a>
                        <?php endif; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <a href="<?= $base_url ?>page=<?= $page + 1 ?>">Next &raquo;</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>