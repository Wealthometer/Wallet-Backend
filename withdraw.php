<?php
require_once '../config/cors.php';
require_once '../config/database.php';

// Request a withdrawal
// POST /farmerinterface/wallet/withdraw.php

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

$farmer_id = $data['farmer_id'] ?? null;
$amount = $data['amount'] ?? null;
$bank_name = $data['bank_name'] ?? '';
$account_number = $data['account_number'] ?? '';
$account_name = $data['account_name'] ?? '';

if (!$farmer_id || !$amount) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'farmer_id and amount are required']);
    exit;
}

if ($amount <= 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Amount must be greater than 0']);
    exit;
}

try {
    // Check wallet balance
    $stmt = $pdo->prepare("SELECT balance FROM farmer_wallet WHERE farmer_id = ?");
    $stmt->execute([$farmer_id]);
    $wallet = $stmt->fetch();

    if (!$wallet || $wallet['balance'] < $amount) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Insufficient balance']);
        exit;
    }

    // Generate unique request ID
    $request_id = 'WD' . time() . rand(1000, 9999);

    // Create withdrawal request
    $stmt = $pdo->prepare("
        INSERT INTO withdrawal_requests 
        (farmer_id, request_id, amount, bank_name, account_number, account_name, status)
        VALUES (?, ?, ?, ?, ?, ?, 'pending')
    ");
    $stmt->execute([$farmer_id, $request_id, $amount, $bank_name, $account_number, $account_name]);

    // Deduct from wallet balance
    $stmt = $pdo->prepare("
        UPDATE farmer_wallet 
        SET balance = balance - ?, total_expense = total_expense + ?
        WHERE farmer_id = ?
    ");
    $stmt->execute([$amount, $amount, $farmer_id]);

    // Create transaction record
    $transaction_id = 'TXN' . time() . rand(1000, 9999);
    $stmt = $pdo->prepare("
        INSERT INTO sales_transactions 
        (farmer_id, transaction_id, transaction_type, amount, status, description)
        VALUES (?, ?, 'withdrawal', ?, 'pending', 'Withdrawal request')
    ");
    $stmt->execute([$farmer_id, $transaction_id, $amount]);

    echo json_encode([
        'status' => 'success',
        'message' => 'Withdrawal request submitted successfully',
        'data' => [
            'request_id' => $request_id,
            'amount' => $amount,
            'status' => 'pending'
        ]
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
