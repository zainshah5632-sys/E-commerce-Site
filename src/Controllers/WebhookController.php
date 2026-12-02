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
        $textHeaders = ['Content-Type' => 'text/plain; charset=UTF-8'];
        if (!PaymentService::isJazzCashConfigured()) {
            return new Response('pp_ResponseCode=199&pp_ResponseMessage=Gateway Disabled', 410, $textHeaders);
        }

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
            return new Response('pp_ResponseCode=199&pp_ResponseMessage=Missing Bill Reference', 400, $textHeaders);
        }

        // Verify cryptographic hash
        if (!PaymentService::verifyJazzCashHash($params)) {
            Logger::warning('JazzCash IPN Hash Mismatch', ['order' => $orderNumber]);
            return new Response('pp_ResponseCode=199&pp_ResponseMessage=Hash Verification Failed', 403, $textHeaders);
        }

        $order = OrderRepository::findByNumber($orderNumber);
        if (!$order || ($order['payment_method'] ?? '') !== PaymentService::METHOD_JAZZCASH) {
            return new Response('pp_ResponseCode=199&pp_ResponseMessage=Order Not Found', 404, $textHeaders);
        }

        if (($order['payment_status'] ?? '') === 'paid') {
            return new Response('pp_ResponseCode=000&pp_ResponseMessage=Success', 200, $textHeaders);
        }

        if ($responseCode === '000' && abs((int)($order['total_cents'] ?? 0) - $amountCents) <= 100) {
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

        return new Response('pp_ResponseCode=000&pp_ResponseMessage=Success', 200, $textHeaders);
    }

    public function jazzcashCallback(Request $request): Response
    {
        $session = Session::instance();
        if (!PaymentService::isJazzCashConfigured()) {
            $session->flash('error', 'JazzCash payment gateway is currently disabled.');
            return Response::redirect('/checkout');
        }

        $params = array_merge($_GET, $_POST);
        $orderNumber = (string)($params['pp_BillReference'] ?? $request->query('order', ''));
        $responseCode = (string)($params['pp_ResponseCode'] ?? '');
        $txnRefNo = (string)($params['pp_TxnRefNo'] ?? '');
        $amountCents = (int)($params['pp_Amount'] ?? 0);

        // Enforce cryptographic HMAC hash verification on JazzCash return callback
        if ($orderNumber === '' || !PaymentService::verifyJazzCashHash($params)) {
            Logger::warning('JazzCash Callback Hash Verification Failed', ['order' => $orderNumber]);
            $session->flash('error', 'JazzCash payment signature verification failed.');
            return Response::redirect('/checkout');
        }

        $order = OrderRepository::findByNumber($orderNumber);
        if (!$order || ($order['payment_method'] ?? '') !== PaymentService::METHOD_JAZZCASH) {
            $session->flash('error', 'Order not found for JazzCash confirmation.');
            return Response::redirect('/checkout');
        }

        if ($responseCode === '000' && abs((int)($order['total_cents'] ?? 0) - $amountCents) <= 100) {
            if (($order['payment_status'] ?? '') !== 'paid') {
                OrderRepository::updatePayment($orderNumber, 'paid', "JazzCash verified online settlement ({$txnRefNo})");
            }
            $session->set('last_order', $orderNumber);
            $session->flash('success', 'Your JazzCash payment was approved successfully!');
            return Response::redirect("/order/success/{$orderNumber}");
        }

        if ($responseCode === '124') {
            $session->set('last_order', $orderNumber);
            $session->flash('info', 'Your payment is awaiting MPIN approval on your mobile handset.');
            return Response::redirect("/order/success/{$orderNumber}");
        }

        $session->flash('error', 'JazzCash payment was not completed.');
        return Response::redirect('/checkout');
    }

    // =========================================================================
    // EASYPAISA IPN & RETURN CALLBACK
    // =========================================================================

    public function easypaisa(Request $request): Response
    {
        if (!PaymentService::isEasypaisaConfigured()) {
            return Response::json(['error' => 'Easypaisa gateway is disabled.'], 410);
        }

        $raw = (string)file_get_contents('php://input');
        $params = $_POST;
        if (empty($params) && $raw !== '') {
            $params = json_decode($raw, true) ?: [];
        }

        $sigHeader = (string)($request->header('X-Easypaisa-Signature') ?? ($request->header('X-Signature') ?? ''));
        if (!PaymentService::verifyEasypaisaSignature($params, $raw, $sigHeader)) {
            Logger::warning('Easypaisa IPN signature verification rejected');
            return Response::json(['error' => 'Invalid webhook signature.'], 403);
        }

        $orderNumber = (string)($params['orderId'] ?? ($params['order_id'] ?? ''));
        $responseCode = (string)($params['responseCode'] ?? ($params['status'] ?? ''));
        $txnId = (string)($params['transactionId'] ?? ('EP-' . time()));
        $amount = (int)round(((float)($params['transactionAmount'] ?? 0)) * 100);

        Logger::info('Easypaisa IPN Received', ['order' => $orderNumber, 'code' => $responseCode, 'tx' => $txnId]);

        $order = $orderNumber !== '' ? OrderRepository::findByNumber($orderNumber) : null;
        if (!$order || ($order['payment_method'] ?? '') !== PaymentService::METHOD_EASYPAISA) {
            return Response::json(['error' => 'Order not found.'], 404);
        }

        if (($order['payment_status'] ?? '') !== 'paid') {
            if (($responseCode === '0000' || strtolower($responseCode) === 'paid') && abs((int)($order['total_cents'] ?? 0) - $amount) <= 100) {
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
        $session = Session::instance();
        if (!PaymentService::isEasypaisaConfigured()) {
            $session->flash('error', 'Easypaisa payment gateway is currently disabled.');
            return Response::redirect('/checkout');
        }

        $params = array_merge($_GET, $_POST);
        $orderNumber = (string)($params['orderId'] ?? ($params['order_number'] ?? ''));
        $responseCode = (string)($params['responseCode'] ?? ($params['status'] ?? ''));
        $txnId = (string)($params['transactionId'] ?? '');

        if ($orderNumber === '' || !PaymentService::verifyEasypaisaSignature($params)) {
            Logger::warning('Easypaisa Callback signature rejected', ['order' => $orderNumber]);
            $session->flash('error', 'Easypaisa payment signature verification failed.');
            return Response::redirect('/checkout');
        }

        $order = OrderRepository::findByNumber($orderNumber);
        if (!$order || ($order['payment_method'] ?? '') !== PaymentService::METHOD_EASYPAISA) {
            $session->flash('error', 'Order not found for Easypaisa confirmation.');
            return Response::redirect('/checkout');
        }

        if ($responseCode === '0000' || strtolower($responseCode) === 'paid') {
            if (($order['payment_status'] ?? '') !== 'paid') {
                OrderRepository::updatePayment($orderNumber, 'paid', "Easypaisa verified settlement ({$txnId})");
            }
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
        if (!PaymentService::isPayFastConfigured()) {
            return Response::json(['error' => 'PayFast gateway is disabled.'], 410);
        }

        $params = $_POST;
        if (empty($params)) {
            $raw = (string)file_get_contents('php://input');
            $params = json_decode($raw, true) ?: [];
        }

        if (!PaymentService::verifyPayFastSignature($params)) {
            Logger::warning('PayFast IPN signature verification rejected');
            return Response::json(['error' => 'Invalid PayFast signature.'], 403);
        }

        $orderNumber = (string)($params['basket_id'] ?? '');
        $errCode = (string)($params['err_code'] ?? '');
        $txnId = (string)($params['transaction_id'] ?? '');
        $amount = (int)round(((float)($params['txnamt'] ?? 0)) * 100);

        Logger::info('PayFast IPN Received', ['order' => $orderNumber, 'err_code' => $errCode, 'tx' => $txnId]);

        $order = $orderNumber !== '' ? OrderRepository::findByNumber($orderNumber) : null;
        if (!$order || ($order['payment_method'] ?? '') !== PaymentService::METHOD_BANK) {
            return Response::json(['error' => 'Order not found.'], 404);
        }

        if (($order['payment_status'] ?? '') !== 'paid') {
            if ($errCode === '000' && abs((int)($order['total_cents'] ?? 0) - $amount) <= 100) {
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
        $session = Session::instance();
        if (!PaymentService::isPayFastConfigured()) {
            $session->flash('error', 'PayFast payment gateway is currently disabled.');
            return Response::redirect('/checkout');
        }

        $params = array_merge($_GET, $_POST);
        $orderNumber = (string)($params['basket_id'] ?? '');
        $errCode = (string)($params['err_code'] ?? '');
        $txnId = (string)($params['transaction_id'] ?? '');

        if ($orderNumber === '' || !PaymentService::verifyPayFastSignature($params)) {
            Logger::warning('PayFast Callback signature rejected', ['order' => $orderNumber]);
            $session->flash('error', 'Bank / Raast payment signature verification failed.');
            return Response::redirect('/checkout');
        }

        $order = OrderRepository::findByNumber($orderNumber);
        if (!$order || ($order['payment_method'] ?? '') !== PaymentService::METHOD_BANK) {
            $session->flash('error', 'Order not found for Bank / Raast confirmation.');
            return Response::redirect('/checkout');
        }

        if ($errCode === '000') {
            if (($order['payment_status'] ?? '') !== 'paid') {
                OrderRepository::updatePayment($orderNumber, 'paid', "Verified Bank/Raast settlement ({$txnId})");
            }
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
     * Performs strict server-side cryptographic and/or Safepay API verification, then updates order in Supabase.
     * Official API reference: https://apidocs.getsafepay.com/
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

        // Guard against legacy double-query concatenation (e.g. ORD-123?order_id=ORD-123)
        if ($orderNumber !== '' && str_contains($orderNumber, '?')) {
            $orderNumber = trim(explode('?', $orderNumber, 2)[0]);
        }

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
            'has_sig' => ($signature !== ''),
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
        $expectedPkr = round($amountCents / 100, 2);
        $configuredKey = trim((string)($safepay->getConfig()['apiKey'] ?? ''));

        // Verify incoming tracker matches the order's assigned tracker if one was saved
        $orderTracker = trim((string)($order['shipping_address']['payment_meta']['tracker'] ?? ($order['transaction_id'] ?? '')));
        $trackerMatchesOrder = ($tracker !== '' && ($orderTracker === '' || hash_equals($orderTracker, $tracker)));

        // 4. Strict Server-Side Verification:
        // A) If a cryptographic signature ('sig') is supplied, validate HMAC-SHA256 strictly.
        //    If a non-empty signature is provided and fails HMAC check, reject immediately (never allow forged sigs).
        $sigValid = false;
        $sigRejected = false;
        if ($signature !== '') {
            if ($tracker !== '' && $trackerMatchesOrder && $safepay->verify->signature($tracker, $signature)) {
                $sigValid = true;
            } else {
                $sigRejected = true;
            }
        }

        // B) Official Safepay API server-side verification (`GET /order/v1/{tracker}` / reporter)
        //    Safepay's Checkout SPA with webhooks=true redirects via GET with ?order_id=...&tracker=... (without sig).
        //    So we verify state, merchant client, currency, and PKR amount directly from Safepay's API.
        $apiValid = false;
        $apiState = '';
        if (!$sigRejected && $tracker !== '' && $trackerMatchesOrder) {
            $paymentInfo = $safepay->payments->getPayment($tracker);
            if ($paymentInfo['ok']) {
                $apiState = strtoupper((string)($paymentInfo['state'] ?? ''));
                if ($apiState === 'TRACKER_AUTHORIZED') {
                    // Brief wait for immediate capture completion on Safepay's backend
                    usleep(700000);
                    $retryInfo = $safepay->payments->getPayment($tracker);
                    if ($retryInfo['ok']) {
                        $paymentInfo = $retryInfo;
                        $apiState = strtoupper((string)($paymentInfo['state'] ?? ''));
                    }
                }

                $paidStates = ['TRACKER_ENDED', 'COMPLETED', 'PAID', 'SETTLED'];
                $stateOk = in_array($apiState, $paidStates, true);
                $clientOk = empty($paymentInfo['client']) || $configuredKey === '' || hash_equals($configuredKey, (string)$paymentInfo['client']);
                $currencyOk = empty($paymentInfo['currency']) || strtoupper((string)$paymentInfo['currency']) === 'PKR';
                $amountOk = ($paymentInfo['amount'] === null) || ($expectedPkr <= 0) || (abs((float)$paymentInfo['amount'] - $expectedPkr) < 1.0);

                if ($stateOk && $clientOk && $currencyOk && $amountOk) {
                    $apiValid = true;
                }
            }
        }

        // DO NOT MARK UNVERIFIED PAYMENTS AS PAID:
        $isVerified = !$sigRejected && ($sigValid || $apiValid);

        if ($isVerified) {
            OrderRepository::updatePayment($orderNumber, 'paid', "Safepay Sandbox payment verified (Tracker: {$tracker})");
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

            // Clear customer cart and order submission locks
            CartService::clear();
            $session->set('last_order', $orderNumber);
            $session->remove('safepay_pending_order');
            $session->remove('safepay_pending_tracker');
            $session->remove('recent_checkout_lock');
            self::clearOrderCheckoutCacheLock($order);

            $amountPkr = number_format($amountCents / 100, 2);
            $session->flash('success', "Your debit/credit card payment of Rs. {$amountPkr} was verified successfully via Safepay Sandbox (Test Mode)!");
            return Response::redirect("/order/success/{$orderNumber}");
        }

        // Verification failed: log internally ONLY, keep customer Order Notes clean, do NOT mark as paid
        Logger::warning('Safepay Payment Verification Rejected', [
            'order'        => $orderNumber,
            'tracker'      => $tracker,
            'sig_provided' => ($signature !== ''),
            'sig_valid'    => $sigValid,
            'sig_rejected' => $sigRejected,
            'api_valid'    => $apiValid,
            'api_state'    => $apiState,
        ]);

        OrderRepository::updatePayment($orderNumber, 'failed', 'Safepay server-side payment verification failed or payment was not completed.');
        PaymentService::recordTransaction(
            $orderNumber,
            PaymentService::METHOD_CARD,
            $amountCents,
            'failed',
            $tracker,
            null,
            $params,
            'Safepay Verification Rejected'
        );

        self::restoreOrderItemsToCart($order);
        $session->remove('recent_checkout_lock');
        self::clearOrderCheckoutCacheLock($order);

        $session->flash('error', 'Your card payment could not be verified or was not completed on Safepay. No confirmed payment was recorded—please try again or select another payment method.');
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
        if ($orderNumber !== '' && str_contains($orderNumber, '?')) {
            $orderNumber = trim(explode('?', $orderNumber, 2)[0]);
        }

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
                self::restoreOrderItemsToCart($order);
                self::clearOrderCheckoutCacheLock($order);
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
        $sigHeader = (string)($request->header('X-SFPY-SIGNATURE') ?? ($request->header('x-sfpy-signature') ?? ($_SERVER['HTTP_X_SFPY_SIGNATURE'] ?? '')));
        $tsHeader = (string)($request->header('X-SFPY-TIMESTAMP') ?? ($request->header('x-sfpy-timestamp') ?? ($_SERVER['HTTP_X_SFPY_TIMESTAMP'] ?? '')));

        if ($rawPayload === '') {
            return Response::json(['error' => 'Empty webhook payload'], 400);
        }

        $safepay = new \App\Services\Safepay\Safepay();
        if (!$safepay->verify->webhook($rawPayload, $sigHeader, $tsHeader)) {
            Logger::warning('Safepay Webhook signature rejected');
            return Response::json(['error' => 'Invalid webhook signature'], 400);
        }

        $payload = json_decode($rawPayload, true);
        if (is_array($payload)) {
            $data = $payload['data'] ?? $payload;
            $eventType = strtolower((string)($payload['type'] ?? ($payload['event'] ?? '')));
            $tracker = (string)($data['tracker'] ?? ($data['token'] ?? ''));
            $orderNumber = (string)($data['order_id'] ?? ($data['metadata']['order_id'] ?? ''));
            $state = strtoupper((string)($data['state'] ?? ''));

            if ($orderNumber === '' && $tracker !== '') {
                $found = OrderRepository::findByTracker($tracker);
                if ($found && !empty($found['order_number'])) {
                    $orderNumber = (string)$found['order_number'];
                }
            }

            if ($orderNumber !== '') {
                $existing = OrderRepository::findByNumber($orderNumber);
                $paidStates = ['TRACKER_ENDED', 'COMPLETED', 'PAID', 'SETTLED'];
                $paidEvents = ['payment.succeeded', 'payment.completed', 'payment.paid'];

                if (in_array($state, $paidStates, true) || in_array($eventType, $paidEvents, true)) {
                    if ($existing && ($existing['payment_status'] ?? '') !== 'paid') {
                        OrderRepository::updatePayment($orderNumber, 'paid', "Safepay Webhook confirmed ({$tracker})");
                        OrderRepository::updateStatus($orderNumber, 'confirmed');
                        Logger::info("Safepay Webhook: Order {$orderNumber} marked paid", ['tracker' => $tracker]);
                    }
                } elseif (in_array($state, ['FAILED', 'CANCELLED', 'TRACKER_CANCELLED', 'TRACKER_FAILED_AUTH'], true) || in_array($eventType, ['payment.failed', 'payment.cancelled'], true)) {
                    if ($existing && ($existing['payment_status'] ?? '') !== 'paid') {
                        OrderRepository::updatePayment($orderNumber, 'failed', "Safepay Webhook state: {$state}");
                    }
                }
            }
        }

        return Response::json(['received' => true]);
    }

    private static function restoreOrderItemsToCart(array $order): void
    {
        $session = Session::instance();
        if (!empty($session->cart())) {
            return;
        }
        $cart = [];
        foreach ($order['items'] ?? [] as $item) {
            $pid = (string)($item['product_id'] ?? '');
            $qty = max(1, (int)($item['quantity'] ?? 1));
            if ($pid !== '') {
                $cart[] = ['p' => $pid, 'q' => $qty];
            }
        }
        if (!empty($cart)) {
            $session->setCart($cart);
        }
    }

    private static function clearOrderCheckoutCacheLock(array $order): void
    {
        $email = strtolower(trim((string)($order['email'] ?? '')));
        if ($email !== '') {
            Cache::forget('checkout_lock_' . md5($email . '|card'));
            Cache::forget('checkout_lock_' . md5($email . '|bank_transfer'));
        }
    }
}
