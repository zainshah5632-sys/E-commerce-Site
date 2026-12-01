<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Cache;
use App\Core\Session;
use App\Repositories\OrderRepository;

final class CheckoutService
{
    public static function process(array $data): array
    {
        $session = Session::instance();

        // 1. Prevent duplicate order creation on rapid double-clicks / concurrent submissions
        $incomingEmail = strtolower(trim((string)($data['email'] ?? '')));
        $incomingMethod = (string)($data['payment_method'] ?? 'cod');
        $cacheLockKey = 'checkout_lock_' . md5($incomingEmail . '|' . $incomingMethod);
        $cachedLock = ($incomingEmail !== '') ? Cache::get($cacheLockKey) : null;
        $sessionLock = $session->get('recent_checkout_lock');
        $recentLock = is_array($cachedLock) ? $cachedLock : (is_array($sessionLock) ? $sessionLock : null);

        if (
            is_array($recentLock) &&
            (time() - (int)($recentLock['time'] ?? 0) < 25) &&
            !empty($recentLock['order_number'])
        ) {
            $lockedEmail = strtolower((string)($recentLock['email'] ?? ''));
            if ($incomingEmail === '' || $lockedEmail === '' || $incomingEmail === $lockedEmail) {
                $lockedOrderNum = (string)$recentLock['order_number'];
                $existingOrder = OrderRepository::findByNumber($lockedOrderNum);
                if ($existingOrder && in_array($existingOrder['payment_status'] ?? '', ['pending', 'paid'], true)) {
                    return [
                        'ok'                => true,
                        'order_number'      => $lockedOrderNum,
                        'order_id'          => $existingOrder['id'] ?? null,
                        'total_cents'       => (int)($existingOrder['total_cents'] ?? 0),
                        'status'            => $existingOrder['status'] ?? 'pending',
                        'redirect_url'      => $recentLock['redirect_url'] ?? null,
                        'awaiting_approval' => $recentLock['awaiting_approval'] ?? false,
                        'message'           => $recentLock['message'] ?? null,
                        'transaction_id'    => $recentLock['transaction_id'] ?? null,
                    ];
                }
            }
        }

        $cartSummary = CartService::summary();
        $items = $cartSummary['items'];

        if (empty($items)) {
            return ['ok' => false, 'error' => 'Your cart is empty.'];
        }

        // Sort items by product_id to prevent database deadlocks (AR §7)
        usort($items, static fn($a, $b) => strcmp($a['product_id'], $b['product_id']));

        // Prepare order items payload for RPC
        $orderItems = [];
        foreach ($items as $item) {
            $orderItems[] = [
                'product_id' => $item['product_id'],
                'quantity'   => (int)$item['quantity'],
            ];
        }

        $userId = $session->userId();

        $shippingAddress = [
            'address_line_1' => trim((string)($data['address_line_1'] ?? '')),
            'address_line_2' => trim((string)($data['address_line_2'] ?? '')),
            'city'           => trim((string)($data['city'] ?? '')),
            'state'          => trim((string)($data['state'] ?? '')),
            'postal_code'    => trim((string)($data['postal_code'] ?? '')),
            'country'        => trim((string)($data['country'] ?? 'US')),
        ];

        $rpcArgs = [
            'user_id'             => $userId,
            'email'               => trim((string)($data['email'] ?? '')),
            'customer_name'       => trim((string)($data['customer_name'] ?? '')),
            'phone'               => trim((string)($data['phone'] ?? '')),
            'shipping_address'    => $shippingAddress,
            'payment_method'      => $data['payment_method'] ?? 'cod',
            'notes'               => trim((string)($data['notes'] ?? '')),
            'items'               => $orderItems,
            'shipping_cents'      => (int)$cartSummary['shipping_cents'],
            'transaction_id'      => null,
            'payment_receipt_url' => null,
        ];

        $res = OrderRepository::createViaRpc($rpcArgs);

        if (!$res['ok']) {
            $err = $res['error'] ?? 'Could not place order.';
            // Map RPC error codes to friendly customer messages
            if (str_contains($err, 'EMPTY_CART')) {
                $friendly = 'Your cart is empty.';
            } elseif (preg_match('/OUT_OF_STOCK:(.+)/', $err, $m)) {
                $friendly = "One or more items are out of stock: " . trim($m[1]);
            } elseif (preg_match('/PRODUCT_UNAVAILABLE:(.+)/', $err, $m)) {
                $friendly = 'A selected product is no longer available.';
            } else {
                $friendly = 'We were unable to process your order. Please check your cart and try again.';
            }

            return ['ok' => false, 'error' => $friendly];
        }

        // On success: store last_order number in session
        $orderData = $res['order'];
        $orderNumber = (string)($orderData['order_number'] ?? '');
        $totalCents = (int)($orderData['total_cents'] ?? 0);
        $orderData['email'] = $rpcArgs['email'];

        $paymentMethod = (string)($data['payment_method'] ?? 'cod');

        // Initiate real-time payment through official payment gateway
        if ($paymentMethod !== 'cod') {
            $gwRes = PaymentService::initiateAutomatedPayment($orderData, $paymentMethod, $data);
            if (!$gwRes['ok']) {
                // Cancel & restock the unpaid draft order and preserve customer cart so they can retry immediately
                if (!empty($orderData['id'])) {
                    OrderRepository::cancel((string)$orderData['id']);
                }
                return ['ok' => false, 'error' => $gwRes['error'] ?? 'Could not initialize payment with official gateway.'];
            }

            CartService::clear();
            $session->set('last_order', $orderNumber);

            $lockPayload = [
                'email'             => $incomingEmail,
                'time'              => time(),
                'order_number'      => $orderNumber,
                'redirect_url'      => $gwRes['redirect_url'] ?? null,
                'awaiting_approval' => $gwRes['awaiting_approval'] ?? false,
                'message'           => $gwRes['message'] ?? null,
                'transaction_id'    => $gwRes['transaction_id'] ?? null,
            ];
            $session->set('recent_checkout_lock', $lockPayload);
            if ($incomingEmail !== '') {
                Cache::set($cacheLockKey, $lockPayload, 30);
            }

            return [
                'ok'                => true,
                'order_number'      => $orderNumber,
                'order_id'          => $orderData['order_id'] ?? null,
                'total_cents'       => $totalCents,
                'status'            => $gwRes['status'] ?? 'pending',
                'redirect_url'      => $gwRes['redirect_url'] ?? null,
                'awaiting_approval' => $gwRes['awaiting_approval'] ?? false,
                'message'           => $gwRes['message'] ?? null,
                'transaction_id'    => $gwRes['transaction_id'] ?? null,
            ];
        }

        // For Cash on Delivery (COD)
        CartService::clear();
        $session->set('last_order', $orderNumber);
        $codLock = [
            'email'        => $incomingEmail,
            'time'         => time(),
            'order_number' => $orderNumber,
            'redirect_url' => null,
        ];
        $session->set('recent_checkout_lock', $codLock);
        if ($incomingEmail !== '') {
            Cache::set($cacheLockKey, $codLock, 30);
        }
        PaymentService::recordTransaction(
            $orderNumber,
            'cod',
            $totalCents,
            'pending',
            null,
            null,
            [],
            'Order placed with Cash on Delivery'
        );

        return [
            'ok'           => true,
            'order_number' => $orderNumber,
            'order_id'     => $orderData['order_id'] ?? null,
            'total_cents'  => $totalCents,
            'status'       => 'pending',
        ];
    }
}
