<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

use App\Supabase\Client;

$client = new Client();
$res = $client->get('orders', [
    'select' => 'id,order_number,status,payment_status,payment_method,total_cents,created_at,notes',
    'order'  => 'created_at.desc',
    'limit'  => '10',
]);

echo "=== RECENT SUPABASE ORDERS ===\n";
if (!$res->ok) {
    echo "Error fetching orders: " . ($res->error ?? 'Unknown error') . "\n";
    exit(1);
}

foreach ($res->data ?? [] as $order) {
    echo sprintf(
        "Order: %-20s | Method: %-12s | Payment: %-10s | Status: %-10s | Amount: %8.2f | Date: %s\nNotes: %s\n--------------------------------------------------------------------------------\n",
        $order['order_number'] ?? '',
        $order['payment_method'] ?? '',
        $order['payment_status'] ?? '',
        $order['status'] ?? '',
        ($order['total_cents'] ?? 0) / 100,
        $order['created_at'] ?? '',
        trim($order['notes'] ?? 'None')
    );
}

$txnRes = $client->get('payment_transactions', [
    'select' => 'id,order_number,payment_method,amount_cents,status,transaction_id,gateway_notes,created_at',
    'order'  => 'created_at.desc',
    'limit'  => '10',
]);

echo "\n=== RECENT PAYMENT TRANSACTIONS ===\n";
if ($txnRes->ok) {
    foreach ($txnRes->data ?? [] as $txn) {
        echo sprintf(
            "Txn: %-20s | Order: %-16s | Method: %-10s | Status: %-8s | TID: %-25s | Date: %s\nNotes: %s\n--------------------------------------------------------------------------------\n",
            $txn['id'] ?? '',
            $txn['order_number'] ?? '',
            $txn['payment_method'] ?? '',
            $txn['status'] ?? '',
            $txn['transaction_id'] ?? 'none',
            $txn['created_at'] ?? '',
            $txn['gateway_notes'] ?? 'None'
        );
    }
} else {
    echo "Could not fetch payment_transactions: " . ($txnRes->error ?? 'table may not exist') . "\n";
}
