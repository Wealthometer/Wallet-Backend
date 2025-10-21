<?php
require_once '../config/cors.php';
require_once '../config/database.php';

// Get transaction history
// GET /farmerinterface/wallet/transactions.php?farmer_id=1&page=1&limit=20

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

$farmer_id = $_GET['farmer_id'] ?? null;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;

if (!$farmer_id) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'farmer_id is required']);
    exit;
}

$offset = ($page - 1) * $limit;

try {
    // Get total count
    $count_stmt = $pdo->prepare("SELECT COUNT(*) as total FROM sales_transactions WHERE farmer_id = ?");
    $count_stmt->execute([$farmer_id]);
    $total = $count_stmt->fetch()['total'];

    // Get transactions
    $stmt = $pdo->prepare("
        SELECT 
            transaction_id, transaction_type, amount, status, 
            description, items_count, transaction_date
        FROM sales_transactions 
        WHERE farmer_id = ?
        ORDER BY transaction_date DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$farmer_id, $limit, $offset]);
    $transactions = $stmt->fetchAll();

    echo json_encode([
        'status' => 'success',
        'data' => [
            'transactions' => $transactions,
            'pagination' => [
                'current_page' => $page,
                'total_items' => (int)$total,
                'items_per_page' => $limit,
                'total_pages' => ceil($total / $limit)
            ]
        ]
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
