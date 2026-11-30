<?php
require 'E:/WEB PROJECT/src/Core/Env.php';
\App\Core\Env::load('E:/WEB PROJECT/.env');

$baseUrl = 'http://127.0.0.1:8080';

echo "========================================================\n";
echo "   TESTING DIRECT SIGN-IN (NO OTP CONFIRMATION STEP)   \n";
echo "========================================================\n";

// 1. Get Login Page
echo "--- 1. Testing GET /login ---\n";
$ch = curl_init("{$baseUrl}/login");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HEADER, true);
$raw = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
$headerStr = substr($raw, 0, $headerSize);
$body = substr($raw, $headerSize);
curl_close($ch);

assert($code === 200, "Login page should return HTTP 200");
assert(str_contains($body, 'name="_csrf"'), "Login page should have CSRF field");
assert(str_contains($body, 'Forgot password?'), "Login page must have 'Forgot password?' link");
assert(!str_contains($body, 'Enter Verification Code'), "Login page must NOT have 'Enter Verification Code' button");
echo " [PASS] /login loaded cleanly with CSRF and 'Forgot password?' link\n";

// Extract CSRF token and session cookie
preg_match('/name="_csrf" value="([^"]+)"/', $body, $matches);
$csrf = $matches[1] ?? '';
assert(!empty($csrf), "CSRF token must not be empty");

preg_match_all('/^Set-Cookie:\s*([^;]+)/mi', $headerStr, $cookieMatches);
$cookie = !empty($cookieMatches[1]) ? implode('; ', $cookieMatches[1]) : '';
assert(!empty($cookie), "Session cookie must not be empty");

// 2. Post valid credentials
echo "\n--- 2. Testing POST /login with valid email and password ---\n";
$ch2 = curl_init("{$baseUrl}/login");
curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch2, CURLOPT_HEADER, true);
curl_setopt($ch2, CURLOPT_COOKIE, $cookie);
curl_setopt($ch2, CURLOPT_POST, true);
curl_setopt($ch2, CURLOPT_POSTFIELDS, http_build_query([
    '_csrf'       => $csrf,
    'identifier'  => 'inamrice14@gmail.com',
    'password'    => 'GlassCart#2026Secure!',
    'next'        => '/',
]));
curl_setopt($ch2, CURLOPT_FOLLOWLOCATION, false);
$res2 = curl_exec($ch2);
$code2 = curl_getinfo($ch2, CURLINFO_HTTP_CODE);
$headerSize2 = curl_getinfo($ch2, CURLINFO_HEADER_SIZE);
$headers2 = substr($res2, 0, $headerSize2);
$body2 = substr($res2, $headerSize2);
curl_close($ch2);

echo "Status code: $code2\n";
assert($code2 === 302, "Valid login must return HTTP 302 redirect");
echo "Headers:\n" . $headers2 . "\n";
assert(str_contains($headers2, 'Location: /') || str_contains($headers2, 'Location: http://127.0.0.1:8080/'), "Must redirect to homepage (/)");
assert(!str_contains($headers2, '/verify-email'), "Must NEVER redirect to /verify-email during normal sign-in");
assert(!str_contains($body2, 'Enter the 6-digit code'), "Must NOT show OTP verification prompt");
assert(str_contains($headers2, 'Set-Cookie: gc_s='), "Must dispatch encrypted session cookie");
echo " [PASS] Direct sign-in succeeded without OTP confirmation and redirected to homepage (/)\n";

// Extract authenticated session cookie
preg_match_all('/^Set-Cookie:\s*([^;]+)/mi', $headers2, $authCookieMatches);
$authCookie = !empty($authCookieMatches[1]) ? implode('; ', $authCookieMatches[1]) : $cookie;

// 3. Follow redirect to homepage and verify authenticated session
echo "\n--- 3. Verifying Authenticated Session on Homepage ---\n";
$ch3 = curl_init("{$baseUrl}/");
curl_setopt($ch3, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch3, CURLOPT_COOKIE, $authCookie);
$res3 = curl_exec($ch3);
$code3 = curl_getinfo($ch3, CURLINFO_HTTP_CODE);
curl_close($ch3);

assert($code3 === 200, "Homepage must return HTTP 200");
assert(str_contains($res3, 'Welcome back') || str_contains($res3, 'Sign Out') || str_contains($res3, 'Account'), "Homepage must show authenticated user session");
echo " [PASS] Authenticated user session confirmed on homepage\n";

// 4. Test invalid password
echo "\n--- 4. Testing POST /login with invalid password ---\n";
$ch4 = curl_init("{$baseUrl}/login");
curl_setopt($ch4, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch4, CURLOPT_COOKIE, $cookie);
curl_setopt($ch4, CURLOPT_POST, true);
curl_setopt($ch4, CURLOPT_POSTFIELDS, http_build_query([
    '_csrf'       => $csrf,
    'identifier'  => 'inamrice14@gmail.com',
    'password'    => 'WrongPassword999!',
]));
$res4 = curl_exec($ch4);
$code4 = curl_getinfo($ch4, CURLINFO_HTTP_CODE);
curl_close($ch4);

assert($code4 === 401, "Invalid password must return HTTP 401");
assert(!str_contains($res4, 'Enter Verification Code'), "Must NOT show OTP prompt for invalid password");
assert(str_contains($res4, 'Invalid email or password') || str_contains($res4, 'Invalid credentials'), "Must show clean error message");
echo " [PASS] Invalid credentials handled securely with HTTP 401 without any OTP prompt\n";

echo "\n========================================================\n";
echo "   ALL TARGETED DIRECT LOGIN TESTS PASSED (100%)       \n";
echo "========================================================\n";
