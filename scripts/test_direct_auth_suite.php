<?php
declare(strict_types=1);

/**
 * End-to-End Direct Registration & Direct Sign-In Suite
 * Verifies that OTP is removed from both registration and login,
 * while password reset/recovery remains fully functional.
 */

$baseUrl = 'http://127.0.0.1:8080';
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
        CURLOPT_HEADER => true,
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

    // Extract cookies
    preg_match_all('/^Set-Cookie:\s*([^;\r\n]+)/mi', $headerStr, $mCookies);
    $setCookies = $mCookies[1] ?? [];
    $cookieStr = implode('; ', $setCookies);

    // Extract CSRF token
    preg_match('/name="_csrf"\s+value="([^"]+)"/', $body, $mCsrf);
    $csrf = $mCsrf[1] ?? '';

    // Extract Location header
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
echo " GLASSCART DIRECT REGISTRATION & SIGN-IN TEST SUITE (NO OTP)\n";
echo "=================================================================\n\n";

$suffix = time() . '_' . random_int(100, 999);
$testName = "Direct Tester";
$testUsername = "directuser_" . $suffix;
$testEmail = "direct_test_" . $suffix . "@example.com";
$testPassword = "Password123!#";

// -------------------------------------------------------------
// 1. Customer Registration (Direct - No OTP)
// -------------------------------------------------------------
echo "--- 1. Testing Customer Registration (No OTP) ---\n";
$regForm = httpReq('GET', "{$baseUrl}/register");
assertCheck("Registration form returns HTTP 200", $regForm['status'] === 200);
assertCheck("Registration form contains CSRF token", !empty($regForm['csrf']));
assertCheck("Registration form does not mention OTP verification", !str_contains($regForm['body'], 'Enter Verification Code'));

$regPost = httpReq('POST', "{$baseUrl}/register", [
    '_csrf'                 => $regForm['csrf'],
    'full_name'             => $testName,
    'username'              => $testUsername,
    'email'                 => $testEmail,
    'country_code'          => '+92',
    'phone'                 => '03001234567',
    'password'              => $testPassword,
    'password_confirmation' => $testPassword,
], $regForm['cookies']);

assertCheck("Registration redirects directly with HTTP 302", $regPost['status'] === 302);
assertCheck("Registration redirects to homepage '/' (not /verify-email)", $regPost['location'] === '/' || $regPost['location'] === 'http://127.0.0.1:8080/');
assertCheck("Registration dispatches session cookie 'gc_s'", str_contains($regPost['cookies'], 'gc_s='));

// Verify authenticated session after registration
$regAuthCookie = !empty($regPost['cookies']) ? $regPost['cookies'] : $regForm['cookies'];
$homeAuth = httpReq('GET', "{$baseUrl}/", null, $regAuthCookie);
assertCheck("Authenticated user can access homepage (HTTP 200)", $homeAuth['status'] === 200);

// -------------------------------------------------------------
// 2. Direct Customer Sign-In (No OTP)
// -------------------------------------------------------------
echo "\n--- 2. Testing Customer Sign-In (No OTP) ---\n";
$loginForm = httpReq('GET', "{$baseUrl}/login");
assertCheck("Login page returns HTTP 200", $loginForm['status'] === 200);
assertCheck("Login form contains CSRF token", !empty($loginForm['csrf']));
assertCheck("Login form default next parameter is '/'", str_contains($loginForm['body'], 'name="next" value="/"'));
assertCheck("Login form does not have OTP/verification prompt", !str_contains($loginForm['body'], 'Enter Verification Code'));

$loginPost = httpReq('POST', "{$baseUrl}/login", [
    '_csrf'      => $loginForm['csrf'],
    'identifier' => $testEmail,
    'password'   => $testPassword,
    'next'       => '/',
], $loginForm['cookies']);

assertCheck("Direct login returns HTTP 302 redirect", $loginPost['status'] === 302);
assertCheck("Direct login redirects to homepage '/' without OTP", $loginPost['location'] === '/' || $loginPost['location'] === 'http://127.0.0.1:8080/');
assertCheck("Direct login dispatches authenticated session cookie", str_contains($loginPost['cookies'], 'gc_s='));

// Test invalid credentials
$badLogin = httpReq('POST', "{$baseUrl}/login", [
    '_csrf'      => $loginForm['csrf'],
    'identifier' => $testEmail,
    'password'   => 'WrongPass123!',
    'next'       => '/',
], $loginForm['cookies']);

assertCheck("Bad password returns HTTP 401 Unauthorized", $badLogin['status'] === 401);
assertCheck("Bad password does not display OTP verification prompt", !str_contains($badLogin['body'], 'Enter Verification Code'));
assertCheck("Error message shows 'Invalid email or password.'", str_contains($badLogin['body'], 'Invalid email or password.'));

// -------------------------------------------------------------
// 3. Verify-Email Legacy URL Redirect
// -------------------------------------------------------------
echo "\n--- 3. Testing Legacy /verify-email Redirection ---\n";
$verifyGet = httpReq('GET', "{$baseUrl}/verify-email");
assertCheck("GET /verify-email redirects with HTTP 302", $verifyGet['status'] === 302);
assertCheck("GET /verify-email redirects to /login", str_contains($verifyGet['location'], '/login'));

// -------------------------------------------------------------
// 4. Forgot Password & Password Reset Functionality
// -------------------------------------------------------------
echo "\n--- 4. Testing Password Recovery & Reset Functionality ---\n";
$forgotGet = httpReq('GET', "{$baseUrl}/forgot-password");
assertCheck("GET /forgot-password returns HTTP 200", $forgotGet['status'] === 200);
assertCheck("Forgot password form has CSRF field", !empty($forgotGet['csrf']));
assertCheck("Forgot password form has email input", str_contains($forgotGet['body'], 'name="email"'));

$forgotPost = httpReq('POST', "{$baseUrl}/forgot-password", [
    '_csrf' => $forgotGet['csrf'],
    'email' => $testEmail,
], $forgotGet['cookies']);
assertCheck("POST /forgot-password returns HTTP 200 confirmation", $forgotPost['status'] === 200);
assertCheck("Confirmation message displayed for password recovery", stripos($forgotPost['body'], 'recovery link dispatched') !== false || stripos($forgotPost['body'], 'recovery instructions') !== false);

$resetGet = httpReq('GET', "{$baseUrl}/reset-password");
assertCheck("GET /reset-password returns HTTP 200", $resetGet['status'] === 200);
assertCheck("Reset password view contains new password input", str_contains($resetGet['body'], 'name="password"'));
assertCheck("Reset password view contains password confirmation input", str_contains($resetGet['body'], 'name="password_confirmation"'));
assertCheck("Reset password view contains toggle password buttons", str_contains($resetGet['body'], 'btn-toggle-password'));

echo "\n=================================================================\n";
echo " RESULTS: {$passes} PASSED, {$fails} FAILED\n";
echo "=================================================================\n";

exit($fails === 0 ? 0 : 1);
