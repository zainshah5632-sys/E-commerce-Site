<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Cache;
use App\Core\Env;
use App\Supabase\Client;

final class OrderRepository
{
    public static function createViaRpc(array $args): array
    {
        $client = new Client();
        $res = $client->rpc('place_order', [
            'p_user_id'        => $args['user_id'] ?? null,
            'p_email'          => $args['email'],
            'p_name'           => $args['customer_name'],
            'p_phone'          => $args['phone'],
            'p_address'        => $args['shipping_address'],
            'p_payment_method' => $args['payment_method'],
            'p_notes'          => $args['notes'] ?? '',
            'p_items'          => $args['items'],
            'p_shipping_cents' => $args['shipping_cents'],
        ]);

        // Graceful compatibility fallback if Supabase check constraint hasn't been migrated yet
        if (!$res->ok && str_contains(strtolower($res->error ?? ''), 'orders_payment_method_check')) {
            $safeAddress = $args['shipping_address'];
            $safeAddress['payment_meta'] = [
                'actual_method'  => $args['payment_method'],
                'transaction_id' => $args['transaction_id'] ?? null,
                'receipt_url'    => $args['payment_receipt_url'] ?? null,
            ];

            $res = $client->rpc('place_order', [
                'p_user_id'        => $args['user_id'] ?? null,
                'p_email'          => $args['email'],
                'p_name'           => $args['customer_name'],
                'p_phone'          => $args['phone'],
                'p_address'        => $safeAddress,
                'p_payment_method' => ($args['payment_method'] === 'cod') ? 'cod' : 'bank_transfer',
                'p_notes'          => trim((string)($args['notes'] ?? '')),
                'p_items'          => $args['items'],
                'p_shipping_cents' => $args['shipping_cents'],
            ]);
        }

        if ($res->ok && is_array($res->data)) {
            $order = $res->data;
            $orderNumber = $order['order_number'] ?? '';

            // Update order with payment proof if provided
            if ($orderNumber !== '' && (!empty($args['transaction_id']) || !empty($args['payment_receipt_url']))) {
                $client->update('orders', ['order_number' => 'eq.' . $orderNumber], [
                    'transaction_id'      => $args['transaction_id'] ?? null,
                    'payment_receipt_url' => $args['payment_receipt_url'] ?? null,
                ]);
            }

            return ['ok' => true, 'order' => $order];
        }

        // Local fallback order generation when database service is unreachable
        if (Env::get('APP_ENV') === 'local' && ($res->status === 0 || str_contains($res->error ?? '', 'connect'))) {
            $orderNumber = 'ORD-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
            $subtotalCents = 0;
            $items = [];
            foreach ($args['items'] ?? [] as $item) {
                $pid = $item['product_id'] ?? '';
                $prod = ProductRepository::findById($pid);
                $price = (int)($prod['price_cents'] ?? 0);
                $qty = (int)($item['quantity'] ?? 1);
                $subtotalCents += $price * $qty;
                $items[] = [
                    'id'                => 'item-' . bin2hex(random_bytes(6)),
                    'product_id'        => $pid,
                    'product_name'      => $prod['name'] ?? 'Hardware Item',
                    'unit_price_cents'  => $price,
                    'quantity'          => $qty,
                    'image_url'         => $prod['images'][0] ?? null,
                ];
            }
            $shippingCents = (int)($args['shipping_cents'] ?? 0);
            $totalCents = $subtotalCents + $shippingCents;

            $localOrder = [
                'id'               => 'ord-' . bin2hex(random_bytes(8)),
                'order_number'     => $orderNumber,
                'user_id'          => $args['user_id'] ?? null,
                'email'            => $args['email'] ?? '',
                'customer_name'    => $args['customer_name'] ?? '',
                'phone'            => $args['phone'] ?? '',
                'shipping_address' => $args['shipping_address'] ?? [],
                'payment_method'   => $args['payment_method'] ?? 'cod',
                'payment_status'   => 'pending',
                'status'           => 'pending',
                'subtotal_cents'   => $subtotalCents,
                'shipping_cents'   => $shippingCents,
                'total_cents'      => $totalCents,
                'notes'            => $args['notes'] ?? '',
                'created_at'       => date('c'),
                'updated_at'       => date('c'),
                'items'            => $items,
            ];

            // Store in cache for order success page retrieval
            Cache::remember('local_order_' . $orderNumber, 3600, static fn() => $localOrder);

            return ['ok' => true, 'order' => $localOrder];
        }

        return ['ok' => false, 'error' => $res->error ?? 'Could not place order.'];
    }

    public static function findByNumber(string $orderNumber): ?array
    {
        $local = Cache::remember('local_order_' . $orderNumber, 3600, static fn() => null);
        if ($local !== null) {
            return $local;
        }

        $client = new Client();
        $res = $client->get('orders', [
            'order_number' => 'eq.' . $orderNumber,
            'select'       => 'id,order_number,user_id,email,customer_name,phone,shipping_address,payment_method,payment_status,status,subtotal_cents,shipping_cents,total_cents,notes,created_at,updated_at',
            'limit'        => '1',
        ], ['single' => true]);

        if (!$res->ok || !is_array($res->data)) {
            return null;
        }

        $order = $res->data;

        // Hydrate from shipping_address payment_meta fallback if present
        $addr = is_array($order['shipping_address'] ?? null) ? $order['shipping_address'] : [];
        if (!empty($addr['payment_meta']) && is_array($addr['payment_meta'])) {
            $meta = $addr['payment_meta'];
            if (!empty($meta['actual_method'])) {
                $order['payment_method'] = $meta['actual_method'];
            }
            if (empty($order['transaction_id']) && !empty($meta['transaction_id'])) {
                $order['transaction_id'] = $meta['transaction_id'];
            }
            if (empty($order['payment_receipt_url']) && !empty($meta['receipt_url'])) {
                $order['payment_receipt_url'] = $meta['receipt_url'];
            }
            if (!empty($meta['tracker'])) {
                $order['transaction_id'] = $meta['tracker'];
            }
            if (!empty($meta['audit_trail']) && is_array($meta['audit_trail'])) {
                $order['payment_details'] = ['audit_trail' => $meta['audit_trail']];
            }
        }

        if (!empty($order['notes']) && str_contains($order['notes'], '[Payment: Card]')) {
            $order['payment_method'] = 'card';
        }
        $order['notes'] = self::sanitizeCustomerNotes((string)($order['notes'] ?? ''));

        // Fetch order items
        $itemsRes = $client->get('order_items', [
            'order_id' => 'eq.' . $order['id'],
            'select'   => 'id,product_id,product_name,unit_price_cents,quantity,image_url',
        ]);

        $order['items'] = ($itemsRes->ok && is_array($itemsRes->data)) ? $itemsRes->data : [];
        return $order;
    }

    /**
     * Strips internal gateway tags and error logs so Order Notes only displays customer instructions.
     */
    public static function sanitizeCustomerNotes(string $notes): string
    {
        if ($notes === '') {
            return '';
        }

        $lines = preg_split('/\r?\n/', $notes) ?: [];
        $clean = [];
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '') {
                continue;
            }
            if (preg_match('/^\[(?:Payment|Tracker):/i', $trimmed)) {
                continue;
            }
            if (preg_match('/^\[\d{4}-\d{2}-\d{2}\s+\d{2}:\d{2}:\d{2}\]\s+(?:Paid|Failed|Rejected|Pending|Refunded):/i', $trimmed)) {
                continue;
            }
            $clean[] = $trimmed;
        }

        return implode("\n", $clean);
    }

    /**
     * Attaches a payment tracker token to an order in Supabase payment_meta and cache.
     * Never pollutes customer Order Notes.
     */
    public static function attachTracker(string $orderNumber, string $tracker): bool
    {
        $cleanTracker = trim($tracker);
        if ($cleanTracker === '') {
            return false;
        }

        $client = new Client();
        $resRaw = $client->get('orders', [
            'order_number' => 'eq.' . $orderNumber,
            'select'       => 'id,order_number,shipping_address',
            'limit'        => '1',
        ], ['single' => true]);

        $addr = ($resRaw->ok && is_array($resRaw->data['shipping_address'] ?? null))
            ? $resRaw->data['shipping_address']
            : [];

        if (empty($addr)) {
            $order = self::findByNumber($orderNumber);
            if (!$order) {
                return false;
            }
            $addr = is_array($order['shipping_address'] ?? null) ? $order['shipping_address'] : [];
        }

        if (!isset($addr['payment_meta']) || !is_array($addr['payment_meta'])) {
            $addr['payment_meta'] = [];
        }
        $addr['payment_meta']['tracker'] = $cleanTracker;
        $addr['payment_meta']['actual_method'] = 'card';

        $payload = [
            'shipping_address' => $addr,
            'updated_at'       => date('c'),
        ];

        $res = $client->update('orders', ['order_number' => 'eq.' . $orderNumber], $payload);

        Cache::set('safepay_tracker_' . $cleanTracker, $orderNumber, 86400);
        $local = Cache::remember('local_order_' . $orderNumber, 3600, static fn() => null);
        if (is_array($local)) {
            $local['shipping_address'] = $addr;
            $local['transaction_id'] = $cleanTracker;
            $local['payment_method'] = 'card';
            Cache::set('local_order_' . $orderNumber, $local, 3600);
        }

        return $res->ok;
    }

    /**
     * Finds an order by its Safepay payment tracker token.
     */
    public static function findByTracker(string $tracker): ?array
    {
        $cleanTracker = trim($tracker);
        if ($cleanTracker === '') {
            return null;
        }

        // 1. Check local cache
        $cachedNum = Cache::remember('safepay_tracker_' . $cleanTracker, 86400, static fn() => null);
        if (is_string($cachedNum) && $cachedNum !== '') {
            $order = self::findByNumber($cachedNum);
            if ($order) {
                return $order;
            }
        }

        $client = new Client();

        // 2. Query Supabase orders table by JSONB shipping_address->payment_meta->>tracker
        $res = $client->get('orders', [
            'shipping_address->payment_meta->>tracker' => 'eq.' . $cleanTracker,
            'select' => 'order_number',
            'limit'  => '1',
        ]);

        if ($res->ok && is_array($res->data) && !empty($res->data[0]['order_number'])) {
            $orderNum = (string)$res->data[0]['order_number'];
            Cache::set('safepay_tracker_' . $cleanTracker, $orderNum, 86400);
            return self::findByNumber($orderNum);
        }

        // 3. Legacy fallback: query orders where notes stored [Tracker: ...]
        $resLegacy = $client->get('orders', [
            'notes'  => 'ilike.*' . $cleanTracker . '*',
            'select' => 'order_number',
            'limit'  => '1',
        ]);

        if ($resLegacy->ok && is_array($resLegacy->data) && !empty($resLegacy->data[0]['order_number'])) {
            $orderNum = (string)$resLegacy->data[0]['order_number'];
            Cache::set('safepay_tracker_' . $cleanTracker, $orderNum, 86400);
            return self::findByNumber($orderNum);
        }

        return null;
    }

    public static function listByUser(string $userId, int $page = 1, int $perPage = 10): array
    {
        $client = new Client();
        $res = $client->get('orders', [
            'user_id' => 'eq.' . $userId,
            'select'  => 'id,order_number,status,payment_status,payment_method,total_cents,created_at',
            'order'   => 'created_at.desc',
            'limit'   => (string)$perPage,
            'offset'  => (string)(($page - 1) * $perPage),
        ], ['count' => true]);

        $orders = ($res->ok && is_array($res->data)) ? $res->data : [];
        $total = $res->count ?? count($orders);

        return [
            'orders' => $orders,
            'total'  => $total,
            'page'   => $page,
            'pages'  => max(1, (int)ceil($total / $perPage)),
        ];
    }

    public static function adminList(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $client = new Client();
        $query = [
            'select' => 'id,order_number,customer_name,email,phone,status,payment_status,payment_method,shipping_address,total_cents,notes,created_at',
            'order'  => 'created_at.desc',
            'limit'  => (string)$perPage,
            'offset' => (string)(($page - 1) * $perPage),
        ];

        if (!empty($filters['status'])) {
            $query['status'] = 'eq.' . $filters['status'];
        }

        if (!empty($filters['payment_status'])) {
            $query['payment_status'] = 'eq.' . $filters['payment_status'];
        }

        if (!empty($filters['payment_method'])) {
            if ($filters['payment_method'] === 'card') {
                $query['or'] = "(payment_method.eq.card,shipping_address->payment_meta->>actual_method.eq.card,notes.ilike.*[Payment: Card]*)";
            } else {
                $query['payment_method'] = 'eq.' . $filters['payment_method'];
            }
        }

        if (!empty($filters['q'])) {
            $clean = preg_replace('/[,()*%\\\\:]/', '', (string)$filters['q']);
            $clean = mb_substr(trim($clean ?? ''), 0, 60);
            if ($clean !== '') {
                $query['or'] = "(order_number.ilike.*{$clean}*,email.ilike.*{$clean}*,customer_name.ilike.*{$clean}*)";
            }
        }

        $res = $client->get('orders', $query, ['count' => true]);
        $orders = ($res->ok && is_array($res->data)) ? $res->data : [];
        foreach ($orders as &$ord) {
            $metaMethod = $ord['shipping_address']['payment_meta']['actual_method'] ?? null;
            if (is_string($metaMethod) && $metaMethod !== '') {
                $ord['payment_method'] = $metaMethod;
            } elseif (isset($ord['notes']) && str_contains($ord['notes'], '[Payment: Card]')) {
                $ord['payment_method'] = 'card';
            }
            $ord['notes'] = self::sanitizeCustomerNotes((string)($ord['notes'] ?? ''));
        }
        unset($ord);
        $total = $res->count ?? count($orders);

        return [
            'orders' => $orders,
            'total'  => $total,
            'page'   => $page,
            'pages'  => max(1, (int)ceil($total / $perPage)),
        ];
    }

    public static function updateStatus(string $orderNumber, string $newStatus): bool
    {
        $allowed = ['pending', 'confirmed', 'shipped', 'delivered', 'cancelled'];
        if (!in_array($newStatus, $allowed, true)) {
            return false;
        }

        $client = new Client();
        $res = $client->update('orders', ['order_number' => 'eq.' . $orderNumber], [
            'status' => $newStatus,
        ]);

        $local = Cache::remember('local_order_' . $orderNumber, 3600, static fn() => null);
        if (is_array($local)) {
            $local['status'] = $newStatus;
            $local['updated_at'] = date('c');
            Cache::set('local_order_' . $orderNumber, $local, 3600);
        }

        return $res->ok;
    }

    public static function updatePayment(string $orderNumber, string $newPaymentStatus, ?string $adminNotes = null): bool
    {
        $allowed = ['pending', 'paid', 'failed', 'rejected', 'refunded'];
        if (!in_array($newPaymentStatus, $allowed, true)) {
            return false;
        }

        $client = new Client();
        $payload = [
            'payment_status' => $newPaymentStatus,
            'updated_at'     => date('c'),
        ];

        $updatedAddr = null;
        if ($adminNotes !== null && $adminNotes !== '') {
            $existing = self::findByNumber($orderNumber);
            $addr = is_array($existing['shipping_address'] ?? null) ? $existing['shipping_address'] : [];
            if (!isset($addr['payment_meta']) || !is_array($addr['payment_meta'])) {
                $addr['payment_meta'] = [];
            }
            if (!isset($addr['payment_meta']['audit_trail']) || !is_array($addr['payment_meta']['audit_trail'])) {
                $addr['payment_meta']['audit_trail'] = [];
            }
            $addr['payment_meta']['audit_trail'][] = [
                'status'    => $newPaymentStatus,
                'notes'     => $adminNotes,
                'timestamp' => date('c'),
            ];
            if (count($addr['payment_meta']['audit_trail']) > 20) {
                $addr['payment_meta']['audit_trail'] = array_slice($addr['payment_meta']['audit_trail'], -20);
            }
            $payload['shipping_address'] = $addr;
            $updatedAddr = $addr;
        }

        $res = $client->update('orders', ['order_number' => 'eq.' . $orderNumber], $payload);

        $local = Cache::remember('local_order_' . $orderNumber, 3600, static fn() => null);
        if (is_array($local)) {
            $local['payment_status'] = $newPaymentStatus;
            $local['updated_at'] = date('c');
            if ($updatedAddr !== null) {
                $local['shipping_address'] = $updatedAddr;
                $local['payment_details'] = ['audit_trail' => $updatedAddr['payment_meta']['audit_trail'] ?? []];
            }
            Cache::set('local_order_' . $orderNumber, $local, 3600);
        }

        return $res->ok;
    }

    /**
     * Appends a payment gateway audit entry to shipping_address->payment_meta without polluting Order Notes.
     */
    public static function addPaymentAudit(
        string $orderNumber,
        string $status,
        ?string $notes = null,
        ?string $transactionId = null,
        ?string $method = null
    ): bool {
        $existing = self::findByNumber($orderNumber);
        if (!$existing) {
            return false;
        }

        $addr = is_array($existing['shipping_address'] ?? null) ? $existing['shipping_address'] : [];
        if (!isset($addr['payment_meta']) || !is_array($addr['payment_meta'])) {
            $addr['payment_meta'] = [];
        }
        if ($method !== null && $method !== '') {
            $addr['payment_meta']['actual_method'] = $method;
        }
        if ($transactionId !== null && $transactionId !== '') {
            $addr['payment_meta']['transaction_id'] = $transactionId;
        }
        if (!isset($addr['payment_meta']['audit_trail']) || !is_array($addr['payment_meta']['audit_trail'])) {
            $addr['payment_meta']['audit_trail'] = [];
        }
        if ($notes !== null && $notes !== '') {
            $addr['payment_meta']['audit_trail'][] = [
                'status'    => $status,
                'notes'     => $notes,
                'timestamp' => date('c'),
            ];
            if (count($addr['payment_meta']['audit_trail']) > 20) {
                $addr['payment_meta']['audit_trail'] = array_slice($addr['payment_meta']['audit_trail'], -20);
            }
        }

        $client = new Client();
        $res = $client->update('orders', ['order_number' => 'eq.' . $orderNumber], [
            'shipping_address' => $addr,
            'updated_at'       => date('c'),
        ]);

        $local = Cache::remember('local_order_' . $orderNumber, 3600, static fn() => null);
        if (is_array($local)) {
            $local['shipping_address'] = $addr;
            if ($transactionId !== null && $transactionId !== '') {
                $local['transaction_id'] = $transactionId;
            }
            $local['payment_details'] = ['audit_trail' => $addr['payment_meta']['audit_trail'] ?? []];
            Cache::set('local_order_' . $orderNumber, $local, 3600);
        }

        return $res->ok;
    }

    public static function cancel(string $orderId): array
    {
        $client = new Client();
        $res = $client->rpc('cancel_order', ['p_order_id' => $orderId]);
        if ($res->ok) {
            return ['ok' => true];
        }

        $err = $res->error ?? 'Cannot cancel order.';
        if (str_contains($err, 'ORDER_NOT_CANCELLABLE')) {
            $err = 'This order has already progressed beyond the cancellable stage.';
        } elseif (str_contains($err, 'ORDER_NOT_FOUND')) {
            $err = 'Order not found.';
        }

        return ['ok' => false, 'error' => $err];
    }

    public static function stats(): array
    {
        $client = new Client();
        $res = $client->rpc('admin_stats');
        if ($res->ok && is_array($res->data)) {
            return $res->data;
        }
        return [
            'orders_today'      => 0,
            'pending_orders'    => 0,
            'revenue_30d_cents' => 0,
            'low_stock'         => 0,
            'products_total'    => 0,
        ];
    }
}
