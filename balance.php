<?php
require_once '../config/cors.php';
require_once '../config/database.php';

// Get wallet balance and statistics
// GET /farmerinterface/wallet/balance.php?farmer_id=1

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

$farmer_id = $_GET['farmer_id'] ?? null;

if (!$farmer_id) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'farmer_id is required']);
    exit;
}

try {
    // Get wallet data
    $stmt = $pdo->prepare("
        SELECT balance, total_income, total_expense, income_percentage, expense_percentage 
        FROM farmer_wallet 
        WHERE farmer_id = ?
    ");
    $stmt->execute([$farmer_id]);
    $wallet = $stmt->fetch();

    if (!$wallet) {
        // Create wallet if doesn't exist
        $stmt = $pdo->prepare("
            INSERT INTO farmer_wallet (farmer_id, balance) VALUES (?, 0.00)
        ");
        $stmt->execute([$farmer_id]);
        
        $wallet = [
            'balance' => 0.00,
            'total_income' => 0.00,
            'total_expense' => 0.00,
            'income_percentage' => 0.00,
            'expense_percentage' => 0.00
        ];
    }

    // Get visitor and customer stats from sales_statistics
    $stmt = $pdo->prepare("
        SELECT 
            SUM(total_visitors) as total_visitors,
            SUM(new_customers) as new_customers
        FROM sales_statistics 
        WHERE farmer_id = ? AND period_type = 'monthly'
        ORDER BY period_date DESC 
        LIMIT 1
    ");
    $stmt->execute([$farmer_id]);
    $stats = $stmt->fetch();

    echo json_encode([
        'status' => 'success',
        'data' => [
            'balance' => (float)$wallet['balance'],
            'income' => (float)$wallet['total_income'],
            'expense' => (float)$wallet['total_expense'],
            'income_percentage' => (float)$wallet['income_percentage'],
            'expense_percentage' => (float)$wallet['expense_percentage'],
            'total_visitors' => (int)($stats['total_visitors'] ?? 0),
            'new_customers' => (int)($stats['new_customers'] ?? 0)
        ]
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
