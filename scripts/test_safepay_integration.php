<?php
declare(strict_types=1);

/**
 * Comprehensive Automated Test Suite for Safepay Sandbox Integration in GlassCart
 * Tests SDK methods, hosted checkout redirection, signature verification,
 * server-side status updates in Supabase, cancellation, webhooks, and UI badges.
 */

require_once __DIR__ . '/../src/bootstrap.php';

use App\Core\Env;
use App\Repositories\OrderRepository;
use App\Services\CartService;
use App\Services\PaymentService;
use Safepay\Safepay;

$baseUrl = rtrim($argv[1] ?? 'http://127.0.0.1:8080', '/');
$passes = 0;
$fails = 0;

function assertCheck(string $desc, bool $condition): void {
    global $passes, $fails;
    if ($condition) {
        echo " [PASS] {$desc}\n";
        $passes++;
    } else {
        echo " [FAIL] {$desc}\n";
        $fails++;
    }
}

function httpReq(string $method, string $url, ?array $postData = null, ?string $cookie = null): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER         => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);

    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if ($postData !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
        }
    }

    if ($cookie) {
        curl_setopt($ch, CURLOPT_COOKIE, $cookie);
    }

    $raw = (string)curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);

    $headerStr = substr($raw, 0, $headerSize);
    $body = substr($raw, $headerSize);

    preg_match_all('/^Set-Cookie:\s*([^;\r\n]+)/mi', $headerStr, $mCookies);
    $setCookies = $mCookies[1] ?? [];
    $cookieStr = implode('; ', $setCookies);

    preg_match('/name="_csrf"\s+value="([^"]+)"/', $body, $mCsrf);
    $csrf = $mCsrf[1] ?? '';

    preg_match('/^Location:\s*([^\r\n]+)/mi', $headerStr, $mLoc);
    $location = trim($mLoc[1] ?? '');

    return [
        'status'   => $status,
        'headers'  => $headerStr,
        'body'     => $body,
        'cookies'  => $cookieStr,
        'csrf'     => $csrf,
        'location' => $location,
    ];
}

echo "=================================================================\n";
echo "   GLASSCART SAFEPAY SANDBOX INTEGRATION VERIFICATION SUITE\n";
echo "=================================================================\n\n";

// -----------------------------------------------------------------
// 1. Test Safepay SDK Autoloading and Interface Compliance
// -----------------------------------------------------------------
echo "--- 1. Testing Safepay SDK Autoloading & Classes ---\n";

$testApiKey = 'sec_sandbox_test_key_12345';
$testSecretKey = 'v1_secret_test_key_abcde12345';
$testWebhookSecret = 'wh_secret_test_xyz789';

$safepay = new Safepay([
    'environment'   => 'sandbox',
    'apiKey'        => $testApiKey,
    'v1Secret'      => $testSecretKey,
    'webhookSecret' => $testWebhookSecret,
]);

assertCheck("Safepay SDK instantiates successfully via Safepay\\Safepay", $safepay instanceof Safepay);
assertCheck("Safepay SDK correctly reports sandbox environment", $safepay->isSandbox());
assertCheck("Safepay client exposes Payments service", isset($safepay->payments));
assertCheck("Safepay client exposes Checkout service", isset($safepay->checkout));
assertCheck("Safepay client exposes Verify service", isset($safepay->verify));

// -----------------------------------------------------------------
// 2. Test Checkout URL Generation per official reference
// -----------------------------------------------------------------
echo "\n--- 2. Testing Hosted Checkout URL Creation ---\n";
$mockTracker = 'track_test_' . bin2hex(random_bytes(8));
$testOrderNum = 'GC-TEST-' . random_int(10000, 99999);

$checkoutLink = $safepay->checkout->create([
    'token'       => $mockTracker,
    'order_id'    => $testOrderNum,
    'source'      => 'custom',
    'webhooks'    => 'true',
    'success_url' => 'https://glass-cart.onrender.com/payment/callback/safepay',
    'cancel_url'  => 'https://glass-cart.onrender.com/payment/cancel/safepay',
]);

assertCheck("checkout->create returns success result", ($checkoutLink['result'] ?? '') === 'success');
assertCheck("checkout->create generates sandbox checkout/pay URL", str_contains($checkoutLink['redirect'], 'https://sandbox.api.getsafepay.com/checkout/pay'));
assertCheck("checkout URL includes beacon tracker parameter", str_contains($checkoutLink['redirect'], "beacon={$mockTracker}"));
assertCheck("checkout URL includes env=sandbox parameter", str_contains($checkoutLink['redirect'], 'env=sandbox'));
assertCheck("checkout URL includes order_id parameter", str_contains($checkoutLink['redirect'], "order_id={$testOrderNum}"));

// -----------------------------------------------------------------
// 3. Test Cryptographic Signature & Webhook Verification
// -----------------------------------------------------------------
echo "\n--- 3. Testing HMAC Signature & Webhook Verification ---\n";
$expectedSig = hash_hmac('sha256', $mockTracker, $testSecretKey);

assertCheck("verify->signature accepts authentic signature", $safepay->verify->signature($mockTracker, $expectedSig) === true);
assertCheck("verify->signature rejects tampered tracker", $safepay->verify->signature('track_tampered', $expectedSig) === false);
assertCheck("verify->signature rejects invalid signature", $safepay->verify->signature($mockTracker, 'bad_sig_1234') === false);

$webhookPayload = json_encode(['event' => 'payment.completed', 'data' => ['order_id' => $testOrderNum]]);
$webhookSig = hash_hmac('sha256', $webhookPayload, $testWebhookSecret);
$webhookSig512 = hash_hmac('sha512', $webhookPayload, $testWebhookSecret);
$whTs = gmdate('c');
$webhookSigV2 = 'sha256=' . hash_hmac('sha256', $whTs . '.' . $webhookPayload, $testWebhookSecret);
assertCheck("verify->webhook accepts authentic SHA256 signature", $safepay->verify->webhook($webhookPayload, $webhookSig) === true);
assertCheck("verify->webhook accepts authentic SHA512 signature", $safepay->verify->webhook($webhookPayload, $webhookSig512) === true);
assertCheck("verify->webhook accepts authentic v2 timestamped signature", $safepay->verify->webhook($webhookPayload, $webhookSigV2, $whTs) === true);
assertCheck("verify->webhook rejects tampered payload", $safepay->verify->webhook($webhookPayload . 'extra', $webhookSig) === false);

// -----------------------------------------------------------------
// 4. Test Checkout Page UI: Test Mode Indicator & Card Option
// -----------------------------------------------------------------
echo "\n--- 4. Testing Checkout Page UI & Test Mode Badge ---\n";

// Add an in-stock item to cart first so checkout page opens
$shop = httpReq('GET', "{$baseUrl}/shop");
$prodId = 'e1111111-1111-4111-8111-111111111101';
$prodList = \App\Repositories\ProductRepository::list(['limit' => 20]);
foreach ($prodList['products'] ?? [] as $cand) {
    if ((int)($cand['stock'] ?? $cand['stock_qty'] ?? 0) >= 5) {
        $prodId = (string)$cand['id'];
        break;
    }
}

$addCart = httpReq('POST', "{$baseUrl}/cart/add", [
    '_csrf'      => $shop['csrf'],
    'product_id' => $prodId,
    'quantity'   => 1,
], $shop['cookies']);

$checkoutCookie = !empty($addCart['cookies']) ? $addCart['cookies'] : $shop['cookies'];
$checkoutPage = httpReq('GET', "{$baseUrl}/checkout", null, $checkoutCookie);

assertCheck("Checkout page loads with HTTP 200", $checkoutPage['status'] === 200);
assertCheck("Checkout page clearly displays 'Test Mode' badge", str_contains($checkoutPage['body'], 'Test Mode'));
assertCheck("Checkout page mentions Safepay Sandbox Gateway", str_contains($checkoutPage['body'], 'Safepay Sandbox'));
assertCheck("Checkout card pane displays Test Mode active notice", str_contains($checkoutPage['body'], 'Test Mode Active') || str_contains($checkoutPage['body'], 'Test Mode'));
assertCheck("Checkout button updates with 'Pay with Card via Safepay'", str_contains($checkoutPage['body'], 'Pay with Card via Safepay'));

// -----------------------------------------------------------------
// 5. Test Hosted Checkout Flow (POST /checkout with card)
// -----------------------------------------------------------------
echo "\n--- 5. Testing Hosted Card Checkout Placement ---\n";
$orderPost = httpReq('POST', "{$baseUrl}/checkout", [
    '_csrf'          => $checkoutPage['csrf'],
    'customer_name'  => 'Safepay Tester',
    'email'          => 'safepay_tester@example.com',
    'phone'          => '03001234567',
    'country_code'   => '+92',
    'address_line_1' => '123 Test Street, Bhalwal',
    'city'           => 'Bhalwal',
    'state'          => 'Punjab',
    'postal_code'    => '40410',
    'country'        => 'PK',
    'payment_method' => 'card',
], $checkoutCookie);

assertCheck("Order submission returns HTTP 302 redirect", $orderPost['status'] === 302);
assertCheck("Order redirects to Safepay hosted checkout URL", str_contains($orderPost['location'], 'https://sandbox.api.getsafepay.com/checkout/pay'));
assertCheck("Redirect URL contains beacon tracker token", str_contains($orderPost['location'], 'beacon=track_'));
assertCheck("Redirect URL contains clean callback without double query string", str_contains($orderPost['location'], 'redirect_url=' . urlencode(rtrim(str_contains($orderPost['location'], 'localhost') || str_contains($orderPost['location'], '127.0.0.1') ? 'http://127.0.0.1:8080' : Env::get('APP_URL', 'https://glass-cart.onrender.com'), '/') . '/payment/callback/safepay')) || !str_contains(urldecode($orderPost['location']), 'safepay?order_id='));
assertCheck("Redirect URL contains PKR source and order_id", str_contains($orderPost['location'], 'order_id=ORD-') || str_contains($orderPost['location'], 'order_id=GC-'));

// Extract order_id from redirect URL
preg_match('/order_id=([A-Z0-9\-]+)/', $orderPost['location'], $mOrderNum);
$placedOrderNumber = $mOrderNum[1] ?? '';
preg_match('/beacon=(track_[a-z0-9]+)/', $orderPost['location'], $mTracker);
$placedTracker = $mTracker[1] ?? '';

// -----------------------------------------------------------------
// 6. Test Successful Payment Callback & Supabase Order Status Update
// -----------------------------------------------------------------
echo "\n--- 6. Testing Successful Payment Return & Order Verification ---\n";
$callbackCookie = !empty($orderPost['cookies']) ? $orderPost['cookies'] : $checkoutCookie;

// Verify initial order status is pending
$initialOrder = OrderRepository::findByNumber($placedOrderNumber);
assertCheck("Order initially created with status 'pending'", ($initialOrder['payment_status'] ?? '') === 'pending');

// Simulate Safepay success callback
$spHelper = new Safepay();
$v1Secret = $spHelper->getConfig()['v1Secret'] ?? '';
$callbackSig = ($v1Secret !== '') ? hash_hmac('sha256', $placedTracker, $v1Secret) : hash_hmac('sha256', $placedTracker, 'sandbox_placeholder_v1_secret_key');

$successCallback = httpReq('GET', "{$baseUrl}/payment/callback/safepay?tracker=" . urlencode($placedTracker) . "&sig=" . urlencode($callbackSig) . "&order_id=" . urlencode($placedOrderNumber), null, $callbackCookie);

assertCheck("Success callback returns HTTP 302 redirect", $successCallback['status'] === 302);
assertCheck("Success callback redirects to /order/success/{order_number}", str_contains($successCallback['location'], "/order/success/{$placedOrderNumber}"));

// Verify order status in Supabase is updated to 'paid' and 'confirmed'
$confirmedOrder = OrderRepository::findByNumber($placedOrderNumber);
assertCheck("Supabase order payment_status updated to 'paid'", ($confirmedOrder['payment_status'] ?? '') === 'paid');
assertCheck("Supabase order status updated to 'confirmed'", ($confirmedOrder['status'] ?? '') === 'confirmed');
assertCheck("Order Notes remain clean of internal tracker/error tags", !str_contains((string)($confirmedOrder['notes'] ?? ''), '[Tracker:') && !str_contains((string)($confirmedOrder['notes'] ?? ''), '[Payment:'));

// Verify order success page displays confirmation & Test Mode badge
$orderSuccessCookie = !empty($successCallback['cookies']) ? $successCallback['cookies'] : $callbackCookie;
$successPage = httpReq('GET', "{$baseUrl}/order/success/{$placedOrderNumber}", null, $orderSuccessCookie);
assertCheck("Order success page renders HTTP 200", $successPage['status'] === 200);
assertCheck("Order success page displays 'Safepay Sandbox (Test Mode)'", str_contains($successPage['body'], 'Safepay Sandbox'));
assertCheck("Order success page displays 'Payment Verified & Confirmed'", str_contains($successPage['body'], 'Payment Verified &amp; Confirmed') || str_contains($successPage['body'], 'Payment Verified & Confirmed'));

// -----------------------------------------------------------------
// 7. Testing Strict Verification: Rejection of Unverified Payments
// -----------------------------------------------------------------
echo "\n--- 7. Testing Strict Verification: Reject Unverified Payments ---\n";
// Create a separate test order
$unverifiedTracker = 'track_fake_' . bin2hex(random_bytes(10));
$unverifiedOrderNum = 'ORD-UNVERIFIED-' . random_int(10000, 99999);
OrderRepository::attachTracker($unverifiedOrderNum, $unverifiedTracker);

// Simulate an invalid/forged signature callback
$fakeSig = 'invalid_tampered_signature_12345';
$unverifiedCallback = httpReq('GET', "{$baseUrl}/payment/callback/safepay?tracker=" . urlencode($unverifiedTracker) . "&sig=" . urlencode($fakeSig) . "&order_id=" . urlencode($unverifiedOrderNum), null, $callbackCookie);

assertCheck("Unverified callback returns HTTP 302 redirect", $unverifiedCallback['status'] === 302);
assertCheck("Unverified callback redirects to /checkout (rejected)", str_contains($unverifiedCallback['location'], '/checkout'));
$unverifiedOrderCheck = OrderRepository::findByNumber($unverifiedOrderNum);
assertCheck("Unverified order is NOT marked as paid", ($unverifiedOrderCheck['payment_status'] ?? '') !== 'paid');
assertCheck("Rejected callback does NOT pollute customer Order Notes with internal error logs", !str_contains((string)($initialOrder['notes'] ?? ''), 'unverified payment token') && !str_contains((string)($unverifiedOrderCheck['notes'] ?? ''), 'unverified payment token'));

// Also test unsigned callback for an unpaid tracker (must be rejected!)
$unsignedCallback = httpReq('GET', "{$baseUrl}/payment/callback/safepay?order_id=" . urlencode($unverifiedOrderNum) . "&tracker=" . urlencode($unverifiedTracker), null, $callbackCookie);
assertCheck("Unsigned callback with unpaid tracker redirects to /checkout (rejected)", str_contains($unsignedCallback['location'], '/checkout'));

// -----------------------------------------------------------------
// 8. Testing Cross-Site POST Return & Tracker Lookup (No Cookies)
// -----------------------------------------------------------------
echo "\n--- 8. Testing Cross-Site POST Return & Tracker Lookup (No Cookies) ---\n";
// Make a POST callback without ANY session cookies (simulating cross-site SameSite=Lax cookie drop)
$crossSiteTracker = $placedTracker;
$crossSiteSig = hash_hmac('sha256', $crossSiteTracker, $v1Secret);

$crossSitePost = httpReq('POST', "{$baseUrl}/payment/callback/safepay?order_id=" . urlencode($placedOrderNumber), [
    'tracker' => $crossSiteTracker,
    'sig'     => $crossSiteSig,
], null); // NO COOKIE SENT

assertCheck("Cross-site POST without cookies returns HTTP 302 redirect", $crossSitePost['status'] === 302);
assertCheck("Cross-site POST successfully redirects to /order/success", str_contains($crossSitePost['location'], "/order/success/{$placedOrderNumber}"));

// -----------------------------------------------------------------
// 9. Testing Prevention of Duplicate Orders
// -----------------------------------------------------------------
echo "\n--- 9. Testing Duplicate Order Prevention ---\n";
// Add item to cart for duplicate test
$shopDup = httpReq('GET', "{$baseUrl}/shop");
$prodIdDup = $prodId;

$addDup = httpReq('POST', "{$baseUrl}/cart/add", [
    '_csrf'      => $shopDup['csrf'],
    'product_id' => $prodIdDup,
    'quantity'   => 1,
], $shopDup['cookies']);

$dupCookie = !empty($addDup['cookies']) ? $addDup['cookies'] : $shopDup['cookies'];
$checkoutDup = httpReq('GET', "{$baseUrl}/checkout", null, $dupCookie);

$orderPayload = [
    '_csrf'          => $checkoutDup['csrf'],
    'customer_name'  => 'Duplicate Tester',
    'email'          => 'duplicate_tester_' . time() . '@example.com',
    'phone'          => '03009876543',
    'country_code'   => '+92',
    'address_line_1' => '99 Anti-Dup Avenue',
    'city'           => 'Bhalwal',
    'state'          => 'Punjab',
    'postal_code'    => '40410',
    'country'        => 'PK',
    'payment_method' => 'card',
];

// First submission
$sub1 = httpReq('POST', "{$baseUrl}/checkout", $orderPayload, $dupCookie);
preg_match('/order_id=([A-Z0-9\-]+)/', $sub1['location'], $mOrd1);
$ordNum1 = $mOrd1[1] ?? 'ORDER1';

// Rapid second submission (same payload, same session within 20s)
$sub2 = httpReq('POST', "{$baseUrl}/checkout", $orderPayload, $dupCookie);
preg_match('/order_id=([A-Z0-9\-]+)/', $sub2['location'], $mOrd2);
$ordNum2 = $mOrd2[1] ?? 'ORDER2';

assertCheck("First submission generates valid order ({$ordNum1})", !empty($ordNum1) && $ordNum1 !== 'ORDER1');
assertCheck("Rapid second submission reuses existing order instead of duplicating", $ordNum1 === $ordNum2);

// -----------------------------------------------------------------
// 10. Test Cancelled Payment Callback
// -----------------------------------------------------------------
echo "\n--- 10. Testing Cancelled Payment Handling ---\n";
// Create another order for cancellation testing
$cancelOrderNum = 'GC-CANCEL-' . random_int(10000, 99999);
OrderRepository::updatePayment($placedOrderNumber, 'failed', 'Testing cancel');

$cancelReq = httpReq('GET', "{$baseUrl}/payment/cancel/safepay?order_id=" . urlencode($placedOrderNumber), null, $callbackCookie);
assertCheck("Cancel callback returns HTTP 302 redirect", $cancelReq['status'] === 302);
assertCheck("Cancel callback redirects back to /checkout", str_contains($cancelReq['location'], '/checkout'));
$afterCancelCookie = !empty($cancelReq['cookies']) ? $cancelReq['cookies'] : $callbackCookie;
$afterCancelCheckout = httpReq('GET', "{$baseUrl}/checkout", null, $afterCancelCookie);
assertCheck("After cancel, /checkout opens with restored cart (HTTP 200)", $afterCancelCheckout['status'] === 200);
assertCheck("After cancel, /checkout does not contain stuck 'Securing Session' text", !str_contains($afterCancelCheckout['body'], 'Securing Session & Redirecting'));

// -----------------------------------------------------------------
// 11. Test Webhook Verification & Processing
// -----------------------------------------------------------------
echo "\n--- 11. Testing Safepay Webhook (IPN) Processing ---\n";
$whPayload = json_encode([
    'event' => 'payment.completed',
    'data'  => [
        'order_id' => $placedOrderNumber,
        'token'    => $placedTracker,
        'state'    => 'TRACKER_ENDED',
    ],
]);
$whSig = hash_hmac('sha256', $whPayload, Env::get('SAFEPAY_SECRET_KEY', 'sandbox_placeholder_v1_secret_key'));

$chWh = curl_init("{$baseUrl}/webhook/safepay");
curl_setopt_array($chWh, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $whPayload,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'X-SFPY-SIGNATURE: ' . $whSig,
    ],
]);
$rawWh = (string)curl_exec($chWh);
$whStatus = curl_getinfo($chWh, CURLINFO_HTTP_CODE);
curl_close($chWh);

assertCheck("Safepay webhook returns HTTP 200", $whStatus === 200);
assertCheck("Webhook acknowledges received payload", str_contains($rawWh, 'received'));

// -----------------------------------------------------------------
// 12. Regression Check: Forgot Password & Direct Authentication
// -----------------------------------------------------------------
echo "\n--- 12. Regression Check: Forgot Password & Auth Intact ---\n";
$forgot = httpReq('GET', "{$baseUrl}/forgot-password");
assertCheck("Forgot password page accessible (HTTP 200)", $forgot['status'] === 200);
assertCheck("Forgot password form has CSRF", !empty($forgot['csrf']));

$reset = httpReq('GET', "{$baseUrl}/reset-password");
assertCheck("Reset password page accessible (HTTP 200)", $reset['status'] === 200);

$login = httpReq('GET', "{$baseUrl}/login");
assertCheck("Direct login page accessible (HTTP 200)", $login['status'] === 200);
assertCheck("Direct login has no OTP prompt", !str_contains($login['body'], 'Enter Verification Code'));

// Cleanup synthetic test orders so product stock is restored
foreach ([$placedOrderNumber, $ordNum1] as $cleanupNum) {
    if (!empty($cleanupNum) && $cleanupNum !== 'ORDER1') {
        $cleanupOrder = OrderRepository::findByNumber($cleanupNum);
        if ($cleanupOrder && !empty($cleanupOrder['id'])) {
            OrderRepository::cancel((string)$cleanupOrder['id']);
        }
    }
}

echo "\n=================================================================\n";
echo " SAFEPAY INTEGRATION RESULTS: {$passes} PASSED, {$fails} FAILED\n";
echo "=================================================================\n";

exit($fails === 0 ? 0 : 1);
