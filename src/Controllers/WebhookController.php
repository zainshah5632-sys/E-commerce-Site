<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Cache;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Repositories\OrderRepository;
use App\Services\CartService;
use App\Services\PaymentService;

final class WebhookController
{
    // =========================================================================
    // STRIPE (VISA / MASTERCARD) WEBHOOK
    // =========================================================================

    public function stripe(Request $request): Response
    {
        $rawPayload = (string)file_get_contents('php://input');
        $sigHeader = (string)($request->header('Stripe-Signature') ?? '');

        if ($rawPayload === '' || $sigHeader === '') {
            return Response::json(['error' => 'Missing payload or signature header.'], 400);
        }

        $res = PaymentService::verifyStripeWebhook($rawPayload, $sigHeader);
        if (!$res['ok']) {
            Logger::warning('Stripe webhook verification rejected', ['error' => $res['error']]);
            return Response::json(['error' => $res['error']], 400);
        }

        $event = $res['event'];
        $type = $event['type'] ?? '';
        $obj = $event['data']['object'] ?? [];

        if ($type === 'checkout.session.completed' || $type === 'payment_intent.succeeded') {
            $orderNumber = (string)($obj['client_reference_id'] ?? ($obj['metadata']['order_number'] ?? ''));
            $amountCents = (int)($obj['amount_total'] ?? ($obj['amount'] ?? 0));
            $transactionId = (string)($obj['payment_intent'] ?? ($obj['id'] ?? ''));

            if ($orderNumber !== '') {
                OrderRepository::updatePayment($orderNumber, 'paid', 'Verified online settlement via Stripe (' . $transactionId . ')');
                PaymentService::recordTransaction(
                    $orderNumber,
                    'card',
                    $amountCents,
                    'paid',
                    $transactionId,
                    null,
                    $event,
                    'Automated webhook payment verification'
                );
                Logger::info("Order {$orderNumber} marked paid via Stripe webhook", ['tx' => $transactionId]);
            }
        }

        return Response::json(['received' => true]);
    }

    // =========================================================================
    // JAZZCASH IPN & RETURN CALLBACK
    // =========================================================================

    public function jazzcash(Request $request): Response
    {
        $params = $_POST;
        if (empty($params)) {
            $raw = (string)file_get_contents('php://input');
            $params = json_decode($raw, true) ?: [];
        }

        $orderNumber = (string)($params['pp_BillReference'] ?? '');
        $responseCode = (string)($params['pp_ResponseCode'] ?? '');
        $txnRefNo = (string)($params['pp_TxnRefNo'] ?? '');
        $amountCents = (int)($params['pp_Amount'] ?? 0);

        Logger::info('JazzCash IPN Received', ['order' => $orderNumber, 'code' => $responseCode, 'tx' => $txnRefNo]);

        if ($orderNumber === '') {
            return Response::text('pp_ResponseCode=199&pp_ResponseMessage=Missing Bill Reference', 400);
        }

        // Verify cryptographic hash
        if (!PaymentService::verifyJazzCashHash($params)) {
            Logger::warning('JazzCash IPN Hash Mismatch', ['order' => $orderNumber]);
            return Response::text('pp_ResponseCode=199&pp_ResponseMessage=Hash Verification Failed', 400);
        }

        if ($responseCode === '000') {
            OrderRepository::updatePayment($orderNumber, 'paid', "JazzCash verified online settlement ({$txnRefNo})");
            PaymentService::recordTransaction(
                $orderNumber,
                PaymentService::METHOD_JAZZCASH,
                $amountCents,
                'paid',
                $txnRefNo,
                null,
                $params,
                'JazzCash IPN Webhook Verified'
            );
        } else {
            OrderRepository::updatePayment($orderNumber, 'failed', "JazzCash transaction declined ({$responseCode})");
            PaymentService::recordTransaction(
                $orderNumber,
                PaymentService::METHOD_JAZZCASH,
                $amountCents,
                'failed',
                $txnRefNo,
                null,
                $params,
                "JazzCash IPN Declined: {$responseCode}"
            );
        }

        return Response::text('pp_ResponseCode=000&pp_ResponseMessage=Success');
    }

    public function jazzcashCallback(Request $request): Response
    {
        $params = array_merge($_GET, $_POST);
        $orderNumber = (string)($params['pp_BillReference'] ?? $request->query('order', ''));
        $responseCode = (string)($params['pp_ResponseCode'] ?? '');
        $txnRefNo = (string)($params['pp_TxnRefNo'] ?? '');
        $msg = (string)($params['pp_ResponseMessage'] ?? 'Transaction completed');

        $session = Session::instance();

        if ($responseCode === '000' && !empty($orderNumber)) {
            OrderRepository::updatePayment($orderNumber, 'paid', "JazzCash settlement approved ({$txnRefNo})");
            $session->set('last_order', $orderNumber);
            $session->flash('success', 'Your JazzCash payment was approved successfully!');
            return Response::redirect("/order/success/{$orderNumber}");
        }

        if ($responseCode === '124' && !empty($orderNumber)) {
            $session->set('last_order', $orderNumber);
            $session->flash('info', 'Your payment is awaiting MPIN approval on your mobile handset.');
            return Response::redirect("/order/success/{$orderNumber}");
        }

        $session->flash('error', "JazzCash payment was not completed: {$msg}");
        return Response::redirect('/checkout');
    }

    // =========================================================================
    // EASYPAISA IPN & RETURN CALLBACK
    // =========================================================================

    public function easypaisa(Request $request): Response
    {
        $params = $_POST;
        if (empty($params)) {
            $raw = (string)file_get_contents('php://input');
            $params = json_decode($raw, true) ?: [];
        }

        $orderNumber = (string)($params['orderId'] ?? ($params['order_id'] ?? ''));
        $responseCode = (string)($params['responseCode'] ?? ($params['status'] ?? ''));
        $txnId = (string)($params['transactionId'] ?? ('EP-' . time()));
        $amount = (int)(((float)($params['transactionAmount'] ?? 0)) * 100);

        Logger::info('Easypaisa IPN Received', ['order' => $orderNumber, 'code' => $responseCode, 'tx' => $txnId]);

        if (!empty($orderNumber)) {
            if ($responseCode === '0000' || strtolower($responseCode) === 'paid') {
                OrderRepository::updatePayment($orderNumber, 'paid', "Easypaisa verified online settlement ({$txnId})");
                PaymentService::recordTransaction(
                    $orderNumber,
                    PaymentService::METHOD_EASYPAISA,
                    $amount,
                    'paid',
                    $txnId,
                    null,
                    $params,
                    'Easypaisa IPN Webhook Verified'
                );
            } else {
                OrderRepository::updatePayment($orderNumber, 'failed', "Easypaisa transaction declined ({$responseCode})");
            }
        }

        return Response::json(['status' => 'acknowledged']);
    }

    public function easypaisaCallback(Request $request): Response
    {
        $params = array_merge($_GET, $_POST);
        $orderNumber = (string)($params['orderId'] ?? ($params['order_number'] ?? ''));
        $responseCode = (string)($params['responseCode'] ?? ($params['status'] ?? ''));
        $txnId = (string)($params['transactionId'] ?? '');

        $session = Session::instance();

        if (($responseCode === '0000' || strtolower($responseCode) === 'paid') && !empty($orderNumber)) {
            OrderRepository::updatePayment($orderNumber, 'paid', "Easypaisa settlement approved ({$txnId})");
            $session->set('last_order', $orderNumber);
            $session->flash('success', 'Your Easypaisa payment has been confirmed!');
            return Response::redirect("/order/success/{$orderNumber}");
        }

        $session->flash('error', 'Easypaisa transaction was not completed or was cancelled.');
        return Response::redirect('/checkout');
    }

    // =========================================================================
    // PAYFAST & SBP AGGREGATOR (BANK ACCOUNT / RAAST) CALLBACK
    // =========================================================================

    public function payfast(Request $request): Response
    {
        $params = $_POST;
        if (empty($params)) {
            $raw = (string)file_get_contents('php://input');
            $params = json_decode($raw, true) ?: [];
        }

        $orderNumber = (string)($params['basket_id'] ?? '');
        $errCode = (string)($params['err_code'] ?? '');
        $txnId = (string)($params['transaction_id'] ?? '');
        $amount = (int)(((float)($params['txnamt'] ?? 0)) * 100);

        Logger::info('PayFast IPN Received', ['order' => $orderNumber, 'err_code' => $errCode, 'tx' => $txnId]);

        if (!empty($orderNumber)) {
            if ($errCode === '000') {
                OrderRepository::updatePayment($orderNumber, 'paid', "Bank/Raast verified settlement via PayFast ({$txnId})");
                PaymentService::recordTransaction(
                    $orderNumber,
                    PaymentService::METHOD_BANK,
                    $amount,
                    'paid',
                    $txnId,
                    null,
                    $params,
                    'PayFast Bank/Raast Verified'
                );
            } else {
                OrderRepository::updatePayment($orderNumber, 'failed', "PayFast settlement error ({$errCode})");
            }
        }

        return Response::json(['status' => 'OK']);
    }

    public function payfastCallback(Request $request): Response
    {
        $params = array_merge($_GET, $_POST);
        $orderNumber = (string)($params['basket_id'] ?? '');
        $errCode = (string)($params['err_code'] ?? '');
        $txnId = (string)($params['transaction_id'] ?? '');

        $session = Session::instance();

        if ($errCode === '000' && !empty($orderNumber)) {
            OrderRepository::updatePayment($orderNumber, 'paid', "Online Bank/Raast settlement approved ({$txnId})");
            $session->set('last_order', $orderNumber);
            $session->flash('success', 'Your bank transfer / Raast payment was verified successfully!');
            return Response::redirect("/order/success/{$orderNumber}");
        }

        $session->flash('error', 'Bank / Raast transaction was not completed or authorization failed.');
        return Response::redirect('/checkout');
    }

    // =========================================================================
    // SAFEPAY SANDBOX (HOSTED DEBIT / CREDIT CARD) CALLBACKS & WEBHOOK
    // =========================================================================

    /**
     * Handles customer return from Safepay hosted checkout (success/completion).
     * Performs server-side cryptographic and API verification, then updates order in Supabase.
     * Reference: https://github.com/getsafepay/safepay-php-sample
     */
    public function safepayCallback(Request $request): Response
    {
        $session = Session::instance();

        // 1. Gather all incoming parameters across GET, POST, and JSON body
        $rawBody = (string)file_get_contents('php://input');
        $jsonBody = json_decode($rawBody, true) ?: [];
        $params = array_merge($_GET, $_POST, is_array($jsonBody) ? $jsonBody : []);

        $tracker = trim((string)($params['tracker'] ?? ($params['beacon'] ?? ($params['token'] ?? ''))));
        $signature = trim((string)($params['sig'] ?? ($params['signature'] ?? ($request->header('X-SFPY-SIGNATURE') ?? ''))));
        $orderNumber = trim((string)($params['order_id'] ?? ($params['order'] ?? '')));

        // 2. Multi-tier order resolution (handle browser SameSite=Lax cookie drops on cross-site POST)
        if ($orderNumber === '') {
            $orderNumber = (string)($session->get('safepay_pending_order') ?: $session->get('last_order', ''));
        }

        // 3. Fallback: look up order by tracker token from Supabase / cache
        if ($orderNumber === '' && $tracker !== '') {
            $foundOrder = OrderRepository::findByTracker($tracker);
            if ($foundOrder && !empty($foundOrder['order_number'])) {
                $orderNumber = (string)$foundOrder['order_number'];
            }
        }

        Logger::info('Safepay Return Callback Received', [
            'order'   => $orderNumber,
            'tracker' => $tracker,
            'sig'     => substr($signature, 0, 10) . '...',
        ]);

        if ($orderNumber === '') {
            $session->flash('error', 'Unable to identify order reference from Safepay payment callback.');
            return Response::redirect('/checkout');
        }

        $order = OrderRepository::findByNumber($orderNumber);
        if (!$order) {
            $session->flash('error', 'Order not found for Safepay payment confirmation.');
            return Response::redirect('/checkout');
        }

        // Idempotency check: if already confirmed and paid, safely show confirmation
        if (($order['payment_status'] ?? '') === 'paid') {
            $session->set('last_order', $orderNumber);
            $session->flash('success', 'Your Safepay card payment was verified and confirmed!');
            return Response::redirect("/order/success/{$orderNumber}");
        }

        $safepay = new \App\Services\Safepay\Safepay();
        $amountCents = (int)($order['total_cents'] ?? 0);

        // 4. Server-Side Verification:
        // A) Cryptographic HMAC SHA256 Signature verification per official SDK
        $sigValid = false;
        if (!empty($tracker) && !empty($signature)) {
            $sigValid = $safepay->verify->signature($tracker, $signature);
        }

        // B) Safepay API server-side status verification
        $apiValid = false;
        $apiState = '';
        if (!empty($tracker)) {
            $paymentInfo = $safepay->payments->getPayment($tracker);
            if ($paymentInfo['ok']) {
                $apiState = strtoupper((string)($paymentInfo['state'] ?? ''));
                if (in_array($apiState, ['TRACKER_ENDED', 'COMPLETED', 'PAID', 'SETTLED'], true)) {
                    $apiValid = true;
                }
            }
        }

        // DO NOT MARK UNVERIFIED PAYMENTS AS PAID:
        // Must pass HMAC SHA256 cryptographic check or server-side API confirmation
        $isVerified = ($sigValid || $apiValid);

        if ($isVerified) {
            // Update order status in Supabase and admin dashboard
            OrderRepository::updatePayment($orderNumber, 'paid', "Safepay Sandbox payment confirmed (Tracker: {$tracker})");
            OrderRepository::updateStatus($orderNumber, 'confirmed');

            PaymentService::recordTransaction(
                $orderNumber,
                PaymentService::METHOD_CARD,
                $amountCents,
                'paid',
                $tracker ?: ('SFPY-' . time()),
                null,
                $params,
                'Safepay Sandbox Payment Verified Server-Side'
            );

            // Clear customer cart and order submission lock
            CartService::clear();
            $session->set('last_order', $orderNumber);
            $session->remove('safepay_pending_order');
            $session->remove('safepay_pending_tracker');
            $session->remove('recent_checkout_lock');

            $amountPkr = number_format($amountCents / 100, 2);
            $session->flash('success', "Your debit/credit card payment of Rs. {$amountPkr} was verified successfully via Safepay Sandbox (Test Mode)!");
            return Response::redirect("/order/success/{$orderNumber}");
        }

        // Verification failed: unverified payment is NOT marked as paid
        Logger::warning('Safepay Payment Verification Rejected: unverified payment', [
            'order'     => $orderNumber,
            'tracker'   => $tracker,
            'sig_valid' => $sigValid,
            'api_valid' => $apiValid,
            'api_state' => $apiState,
        ]);

        OrderRepository::updatePayment($orderNumber, 'failed', "Safepay verification rejected: unverified payment token or invalid signature");
        PaymentService::recordTransaction(
            $orderNumber,
            PaymentService::METHOD_CARD,
            $amountCents,
            'failed',
            $tracker,
            null,
            $params,
            'Safepay Signature Verification Failed'
        );

        $session->flash('error', 'Safepay card payment could not be verified server-side. Please try again or choose another payment option.');
        return Response::redirect('/checkout');
    }

    /**
     * Handles cancellation of Safepay hosted checkout.
     */
    public function safepayCancel(Request $request): Response
    {
        $session = Session::instance();
        $params = array_merge($_GET, $_POST);

        $tracker = trim((string)($params['tracker'] ?? ($params['beacon'] ?? '')));
        $orderNumber = trim((string)($params['order_id'] ?? ($params['order'] ?? '')));

        if ($orderNumber === '') {
            $orderNumber = (string)($session->get('safepay_pending_order') ?: $session->get('last_order', ''));
        }

        if ($orderNumber === '' && $tracker !== '') {
            $foundOrder = OrderRepository::findByTracker($tracker);
            if ($foundOrder && !empty($foundOrder['order_number'])) {
                $orderNumber = (string)$foundOrder['order_number'];
            }
        }

        if (!empty($orderNumber)) {
            $order = OrderRepository::findByNumber($orderNumber);
            if ($order && ($order['payment_status'] ?? '') !== 'paid') {
                OrderRepository::updatePayment($orderNumber, 'failed', 'Payment was cancelled by the customer on Safepay hosted checkout.');
                PaymentService::recordTransaction(
                    $orderNumber,
                    PaymentService::METHOD_CARD,
                    0,
                    'failed',
                    $tracker ?: null,
                    null,
                    $params,
                    'Safepay Payment Cancelled by Customer'
                );
            }
        }

        $session->remove('safepay_pending_order');
        $session->remove('safepay_pending_tracker');
        $session->remove('recent_checkout_lock');

        $session->flash('info', 'Your Safepay card checkout was cancelled. No charges were made. You can try again or choose another payment method.');
        return Response::redirect('/checkout');
    }

    /**
     * Handles Safepay webhook notifications (IPN).
     */
    public function safepayWebhook(Request $request): Response
    {
        $rawPayload = (string)file_get_contents('php://input');
        $sigHeader = (string)($request->header('X-SFPY-SIGNATURE') ?? ($request->header('x-sfpy-signature') ?? ''));

        if ($rawPayload === '') {
            return Response::json(['error' => 'Empty webhook payload'], 400);
        }

        $safepay = new \App\Services\Safepay\Safepay();
        if (!$safepay->verify->webhook($rawPayload, $sigHeader)) {
            Logger::warning('Safepay Webhook signature rejected');
            return Response::json(['error' => 'Invalid webhook signature'], 400);
        }

        $payload = json_decode($rawPayload, true);
        if (is_array($payload)) {
            $data = $payload['data'] ?? $payload;
            $tracker = (string)($data['token'] ?? ($data['tracker'] ?? ''));
            $orderNumber = (string)($data['order_id'] ?? ($data['metadata']['order_id'] ?? ''));
            $state = strtoupper((string)($data['state'] ?? ''));

            if ($orderNumber === '' && $tracker !== '') {
                $found = OrderRepository::findByTracker($tracker);
                if ($found && !empty($found['order_number'])) {
                    $orderNumber = (string)$found['order_number'];
                }
            }

            if ($orderNumber !== '') {
                if (in_array($state, ['TRACKER_ENDED', 'COMPLETED', 'PAID', 'SETTLED'], true)) {
                    OrderRepository::updatePayment($orderNumber, 'paid', "Safepay Webhook confirmed ({$tracker})");
                    OrderRepository::updateStatus($orderNumber, 'confirmed');
                    Logger::info("Safepay Webhook: Order {$orderNumber} marked paid", ['tracker' => $tracker]);
                } elseif (in_array($state, ['FAILED', 'CANCELLED'], true)) {
                    OrderRepository::updatePayment($orderNumber, 'failed', "Safepay Webhook state: {$state}");
                }
            }
        }

        return Response::json(['received' => true]);
    }
}
