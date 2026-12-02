<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Cache;
use App\Core\Env;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Repositories\ProfileRepository;
use App\Services\RateLimiter;
use App\Supabase\Auth;

final class AuthController
{
    private Auth $auth;

    public function __construct()
    {
        $this->auth = new Auth();
    }

    public function loginForm(Request $request): Response
    {
        $next = $this->sanitizeNext($request->query('next', '/'));
        $errors = Session::instance()->get('_errors', []);
        if ($request->query('error') === 'blocked' && empty($errors['login'])) {
            $errors['login'] = 'Your account has been suspended by an administrator. Please contact support.';
        }
        $oauthError = trim((string)$request->query('oauth_error', ''));
        if ($oauthError !== '' && empty($errors['login'])) {
            $errors['login'] = mb_substr($oauthError, 0, 200);
        }

        return Response::html(View::render('pages/login', [
            'title'   => 'Sign In | GlassCart',
            'next'    => $next,
            'errors'  => $errors,
            'noindex' => true,
        ]));
    }

    public function login(Request $request): Response
    {
        $session = Session::instance();
        // Support either 'identifier' (email or username) or fallback to 'email'
        $identifier = trim($request->string('identifier') ?: $request->string('email'));
        $password = (string)$request->input('password', '');
        $next = $this->sanitizeNext($request->string('next'));

        $ip = $request->ip();
        $rateKey = 'login_' . md5($ip . '_' . strtolower($identifier));
        $acctRateKey = 'login_acct_' . md5(strtolower($identifier));

        // Brute-force & automated attack rate limiting (IP + account-level defense)
        if (RateLimiter::tooManyAttempts($rateKey, 5, 900) || RateLimiter::tooManyAttempts($acctRateKey, 10, 900)) {
            $seconds = max(RateLimiter::availableIn($rateKey, 900), RateLimiter::availableIn($acctRateKey, 900));
            $minutes = max(1, (int)ceil($seconds / 60));
            return Response::html(View::render('pages/login', [
                'title'   => 'Sign In | GlassCart',
                'next'    => $next,
                'errors'  => ['login' => "Too many failed login attempts. For your security, please wait {$minutes} minute(s) before trying again."],
                'noindex' => true,
            ]), 429);
        }

        $validator = Validator::make([
            'identifier' => $identifier,
            'password'   => $password,
        ], [
            'identifier' => 'required|min:3|max:150',
            'password'   => 'required|min:6',
        ]);

        if ($validator->fails()) {
            return Response::html(View::render('pages/login', [
                'title'   => 'Sign In | GlassCart',
                'next'    => $next,
                'errors'  => $validator->errors(),
                'noindex' => true,
            ]), 422);
        }

        // Determine whether user entered an email address or username
        $targetEmail = $identifier;
        if (!filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            // Username lookup
            $profile = ProfileRepository::findByUsername($identifier);
            if (!$profile || empty($profile['email'])) {
                RateLimiter::hit($rateKey, 5, 900);
                RateLimiter::hit($acctRateKey, 10, 900);
                return Response::html(View::render('pages/login', [
                    'title'   => 'Sign In | GlassCart',
                    'next'    => $next,
                    'errors'  => ['login' => 'Invalid email or password.'],
                    'noindex' => true,
                ]), 401);
            }
            $targetEmail = (string)$profile['email'];
        }

        $res = $this->auth->login($targetEmail, $password);

        if (!$res['ok'] || empty($res['user'])) {
            if (!empty($res['email_not_confirmed'])) {
                $pendingEmail = strtolower(trim((string)($res['email'] ?? $targetEmail)));
                $session->set('pending_verification_email', $pendingEmail);
                $session->flash('warning', 'Your account is not verified yet. Please enter the 6-digit verification code sent to your email.');
                return Response::redirect('/verify-email?email=' . urlencode($pendingEmail));
            }

            RateLimiter::hit($rateKey, 5, 900);
            RateLimiter::hit($acctRateKey, 10, 900);
            $isBlocked = !empty($res['blocked']);

            return Response::html(View::render('pages/login', [
                'title'   => 'Sign In | GlassCart',
                'next'    => $next,
                'errors'  => ['login' => $isBlocked ? ($res['error'] ?? 'Your account has been suspended.') : 'Invalid email or password.'],
                'noindex' => true,
            ]), $isBlocked ? 403 : 401);
        }

        // Login success - clear rate limits
        RateLimiter::clear($rateKey);
        RateLimiter::clear($acctRateKey);

        $user = $res['user'];
        $session->setAuth(
            $user['uid'],
            $user['email'],
            $user['name'],
            $user['role'],
            $user['staff_role'] ?? null,
            $user['permissions'] ?? null
        );
        $session->flash('success', "Welcome back, {$user['name']}!");

        // Redirect directly to the homepage unless a specific deep-link was requested
        $redirectTarget = ($next && $next !== '/account' && $next !== '/login' && !str_starts_with($next, '/login')) ? $next : '/';
        return Response::redirect($redirectTarget);
    }

    public function registerForm(Request $request): Response
    {
        return Response::html(View::render('pages/register', [
            'title'   => 'Sign Up | GlassCart',
            'errors'  => Session::instance()->get('_errors', []),
            'noindex' => true,
        ]));
    }

    public function register(Request $request): Response
    {
        $session = Session::instance();
        $fullName = $request->string('full_name');
        $username = strtolower(trim($request->string('username')));
        $email = strtolower(trim($request->string('email')));
        $countryCode = trim($request->string('country_code', '+1'));
        $phone = preg_replace('/[^0-9]/', '', $request->string('phone'));
        $password = (string)$request->input('password', '');
        $passwordConfirm = (string)$request->input('password_confirmation', '');

        // Validation with all teacher rules:
        // - full_name: alphabets only (no numbers)
        // - username: alphanumeric/underscore 3-30
        // - phone: exactly 11 digits
        // - password: letter, number, and sign (min 6 chars per Supabase Auth)
        $validator = Validator::make([
            'full_name'             => $fullName,
            'username'              => $username,
            'email'                 => $email,
            'country_code'          => $countryCode,
            'phone'                 => $phone,
            'password'              => $password,
            'password_confirmation' => $passwordConfirm,
        ], [
            'full_name'    => 'required|alpha_spaces|min:2|max:100',
            'username'     => 'required|username',
            'email'        => 'required|email|max:150',
            'country_code' => 'required|max:6',
            'phone'        => 'required|phone_11',
            'password'     => 'required|min:6|max:100|complex_password|confirmed',
        ]);

        $oldSafeInput = [
            'full_name'    => $fullName,
            'username'     => $username,
            'email'        => $email,
            'country_code' => $countryCode,
            'phone'        => $request->string('phone'),
        ];

        if ($validator->fails()) {
            $session->set('_old_input', $oldSafeInput);
            return Response::html(View::render('pages/register', [
                'title'   => 'Sign Up | GlassCart',
                'errors'  => $validator->errors(),
                'noindex' => true,
            ]), 422);
        }

        // Check if email is already taken
        $existingEmail = ProfileRepository::findByEmail($email);
        if ($existingEmail !== null) {
            $existingAuthUser = $this->auth->getUserByEmail($email);
            if ($existingAuthUser !== null && empty($existingAuthUser['email_confirmed_at'])) {
                if ($this->getOtpResendRemainingCooldown($email) === 0) {
                    $resend = $this->auth->resendSignupOtp($email, $this->buildVerifyConfirmUrl());
                    if ($resend['ok']) {
                        $this->setOtpResendCooldown($email, 60);
                    }
                }
                $session->set('pending_verification_email', $email);
                $session->flash('info', 'This email is awaiting verification. Enter your 6-digit code or resend a fresh one.');
                return Response::redirect('/verify-email?email=' . urlencode($email));
            }

            $session->set('_old_input', $oldSafeInput);
            return Response::html(View::render('pages/register', [
                'title'   => 'Sign Up | GlassCart',
                'errors'  => ['email' => 'An account with this email address already exists. Please sign in instead.'],
                'noindex' => true,
            ]), 422);
        }

        // Check if username is already taken
        $existingProfile = ProfileRepository::findByUsername($username);
        if ($existingProfile !== null) {
            $session->set('_old_input', $oldSafeInput);
            return Response::html(View::render('pages/register', [
                'title'   => 'Sign Up | GlassCart',
                'errors'  => ['username' => 'This username is already taken. Please choose another.'],
                'noindex' => true,
            ]), 422);
        }

        $extraMetadata = [
            'username'     => $username,
            'phone'        => $phone,
            'country_code' => $countryCode,
        ];

        $regRes = $this->auth->registerWithOtp($email, $password, $fullName, $extraMetadata, $this->buildVerifyConfirmUrl());
        if (!$regRes['ok']) {
            $session->set('_old_input', $oldSafeInput);
            return Response::html(View::render('pages/register', [
                'title'   => 'Sign Up | GlassCart',
                'errors'  => ['registration' => $regRes['error'] ?? 'Registration failed.'],
                'noindex' => true,
            ]), 422);
        }

        // Clear old input on success
        $session->remove('_old_input');

        $user = $regRes['user'] ?? [];
        $uid = (string)($user['id'] ?? '');

        if (empty($regRes['needs_verification']) && $uid !== '') {
            ProfileRepository::upsert($uid, array_merge($extraMetadata, [
                'email'     => $email,
                'full_name' => $fullName,
                'role'      => 'customer',
            ]));
            $session->setAuth($uid, $email, $fullName, 'customer');
            $session->flash('success', "Welcome to GlassCart, {$fullName}! Your account has been created successfully.");
            return Response::redirect('/');
        }

        // Keep account unauthenticated until 6-digit Gmail OTP is verified
        $this->setOtpResendCooldown($email, 60);
        $session->set('pending_verification_email', $email);
        $session->flash('info', "We've sent a 6-digit verification code to {$email}. Enter it below to activate your account.");

        return Response::redirect('/verify-email?email=' . urlencode($email));
    }

    public function verifyEmailForm(Request $request): Response
    {
        $session = Session::instance();
        $email = strtolower(trim((string)($request->query('email', '') ?: $session->get('pending_verification_email', ''))));

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $session->flash('info', 'Please register an account to verify your email address.');
            return Response::redirect('/register');
        }

        $session->set('pending_verification_email', $email);
        $successMessage = $request->query('resent') === '1'
            ? "A new 6-digit verification code has been sent to {$email}. Please check your Gmail inbox."
            : null;

        return Response::html(View::render('pages/verify-email', [
            'title'             => 'Verify Your Email | GlassCart',
            'email'             => $email,
            'errors'            => $session->get('_errors', []),
            'successMessage'    => $successMessage,
            'remainingCooldown' => $this->getOtpResendRemainingCooldown($email),
            'unconfiguredSmtp'  => false,
            'noindex'           => true,
        ]));
    }

    public function verifyEmail(Request $request): Response
    {
        $session = Session::instance();
        $email = strtolower(trim((string)($request->string('email') ?: $session->get('pending_verification_email', ''))));
        $otp = preg_replace('/\D/', '', $request->string('otp')) ?? '';

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $session->flash('error', 'Verification session expired. Please enter your email via registration or sign in.');
            return Response::redirect('/register');
        }

        $session->set('pending_verification_email', $email);
        $cooldown = $this->getOtpResendRemainingCooldown($email);
        $rateKey = 'verify_otp_' . md5($request->ip() . '_' . $email);

        if (RateLimiter::tooManyAttempts($rateKey, 5, 900)) {
            $minutes = max(1, (int)ceil(RateLimiter::availableIn($rateKey, 900) / 60));
            return Response::html(View::render('pages/verify-email', [
                'title'             => 'Verify Your Email | GlassCart',
                'email'             => $email,
                'errors'            => ['otp' => "Too many failed verification attempts. Please wait {$minutes} minute(s) before trying again."],
                'remainingCooldown' => $cooldown,
                'unconfiguredSmtp'  => false,
                'noindex'           => true,
            ]), 429);
        }

        if (strlen($otp) < 6 || strlen($otp) > 8) {
            return Response::html(View::render('pages/verify-email', [
                'title'             => 'Verify Your Email | GlassCart',
                'email'             => $email,
                'errors'            => ['otp' => 'Please enter the complete 6-digit verification code from your email.'],
                'remainingCooldown' => $cooldown,
                'unconfiguredSmtp'  => false,
                'noindex'           => true,
            ]), 422);
        }

        $res = $this->auth->verifySignupOtp($email, $otp);
        if (!$res['ok'] || empty($res['user'])) {
            RateLimiter::hit($rateKey, 5, 900);
            return Response::html(View::render('pages/verify-email', [
                'title'             => 'Verify Your Email | GlassCart',
                'email'             => $email,
                'errors'            => ['otp' => $res['error'] ?? 'Invalid or expired verification code.'],
                'remainingCooldown' => $cooldown,
                'unconfiguredSmtp'  => false,
                'noindex'           => true,
            ]), 422);
        }

        RateLimiter::clear($rateKey);
        $session->remove('pending_verification_email');

        $user = $res['user'];
        $session->setAuth(
            $user['uid'],
            $user['email'],
            $user['name'],
            $user['role'],
            $user['staff_role'] ?? null,
            $user['permissions'] ?? null
        );
        $session->flash('success', "Email verified! Welcome to GlassCart, {$user['name']}.");

        return Response::redirect('/');
    }

    public function resendVerification(Request $request): Response
    {
        $session = Session::instance();
        $email = strtolower(trim((string)($request->string('email') ?: $session->get('pending_verification_email', ''))));

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $session->flash('error', 'Unable to determine which email address to resend to. Please register again.');
            return Response::redirect('/register');
        }

        $session->set('pending_verification_email', $email);
        $remaining = $this->getOtpResendRemainingCooldown($email);
        if ($remaining > 0) {
            return Response::html(View::render('pages/verify-email', [
                'title'             => 'Verify Your Email | GlassCart',
                'email'             => $email,
                'errors'            => ['general' => "Please wait {$remaining} second(s) before requesting another verification code."],
                'remainingCooldown' => $remaining,
                'unconfiguredSmtp'  => false,
                'noindex'           => true,
            ]), 429);
        }

        $rateKey = 'resend_otp_' . md5($request->ip() . '_' . $email);
        if (RateLimiter::tooManyAttempts($rateKey, 5, 900)) {
            $minutes = max(1, (int)ceil(RateLimiter::availableIn($rateKey, 900) / 60));
            return Response::html(View::render('pages/verify-email', [
                'title'             => 'Verify Your Email | GlassCart',
                'email'             => $email,
                'errors'            => ['general' => "Too many resend requests. Please wait {$minutes} minute(s) before trying again."],
                'remainingCooldown' => 60,
                'unconfiguredSmtp'  => false,
                'noindex'           => true,
            ]), 429);
        }

        $res = $this->auth->resendSignupOtp($email, $this->buildVerifyConfirmUrl());
        if (!$res['ok']) {
            if (!empty($res['rate_limited'])) {
                $this->setOtpResendCooldown($email, 60);
            }
            return Response::html(View::render('pages/verify-email', [
                'title'             => 'Verify Your Email | GlassCart',
                'email'             => $email,
                'errors'            => ['general' => $res['error'] ?? 'Could not resend verification code.'],
                'remainingCooldown' => $this->getOtpResendRemainingCooldown($email),
                'unconfiguredSmtp'  => false,
                'noindex'           => true,
            ]), !empty($res['rate_limited']) ? 429 : 400);
        }

        RateLimiter::hit($rateKey, 5, 900);
        $this->setOtpResendCooldown($email, 60);

        return Response::redirect('/verify-email?email=' . urlencode($email) . '&resent=1');
    }

    public function confirmEmailLink(Request $request): Response
    {
        $session = Session::instance();
        $tokenHash = trim((string)$request->query('token_hash', ''));
        $error = trim((string)$request->query('error', ''));
        $errorDesc = trim((string)$request->query('error_description', ''));

        if ($error !== '' || $errorDesc !== '') {
            $pendingEmail = (string)$session->get('pending_verification_email', '');
            $session->flash('error', 'This verification link has expired or is invalid. Please request a new 6-digit code.');
            return Response::redirect($pendingEmail !== '' ? '/verify-email?email=' . urlencode($pendingEmail) : '/login');
        }

        if ($tokenHash === '') {
            $pendingEmail = (string)$session->get('pending_verification_email', '');
            $session->flash('info', 'Please enter the 6-digit verification code sent to your email.');
            return Response::redirect($pendingEmail !== '' ? '/verify-email?email=' . urlencode($pendingEmail) : '/login');
        }

        $res = $this->auth->verifySignupTokenHash($tokenHash);
        if (!$res['ok'] || empty($res['user'])) {
            $pendingEmail = (string)$session->get('pending_verification_email', '');
            $session->flash('error', $res['error'] ?? 'This verification link is invalid or has expired.');
            return Response::redirect($pendingEmail !== '' ? '/verify-email?email=' . urlencode($pendingEmail) : '/login');
        }

        $session->remove('pending_verification_email');
        $user = $res['user'];
        $session->setAuth(
            $user['uid'],
            $user['email'],
            $user['name'],
            $user['role'],
            $user['staff_role'] ?? null,
            $user['permissions'] ?? null
        );
        $session->flash('success', "Email verified! Welcome to GlassCart, {$user['name']}.");
        return Response::redirect('/');
    }

    private function buildVerifyConfirmUrl(): string
    {
        if (Env::get('APP_ENV') === 'local' && !empty($_SERVER['HTTP_HOST']) && str_contains($_SERVER['HTTP_HOST'], 'localhost')) {
            return 'http://' . $_SERVER['HTTP_HOST'] . '/verify-email/confirm';
        }
        return 'https://glass-cart.onrender.com/verify-email/confirm';
    }

    private function getOtpResendRemainingCooldown(string $email): int
    {
        $until = Cache::get('reg_otp_cooldown_' . md5(strtolower(trim($email))));
        if (!is_int($until) && !is_numeric($until)) {
            return 0;
        }
        return max(0, (int)$until - time());
    }

    private function setOtpResendCooldown(string $email, int $seconds = 60): void
    {
        Cache::set('reg_otp_cooldown_' . md5(strtolower(trim($email))), time() + $seconds, $seconds + 60);
    }

    public function logout(Request $request): Response
    {
        Session::instance()->clearAuth();
        Session::instance()->flash('info', 'You have been signed out.');
        return Response::redirect('/');
    }

    public function forgotPasswordForm(Request $request): Response
    {
        return Response::html(View::render('pages/forgot-password', [
            'title'   => 'Reset Password | GlassCart',
            'errors'  => Session::instance()->get('_errors', []),
            'success' => false,
            'noindex' => true,
        ]));
    }

    public function sendPasswordReset(Request $request): Response
    {
        $email = strtolower(trim($request->string('email')));
        $validator = Validator::make(['email' => $email], [
            'email' => 'required|email|max:150',
        ]);

        if ($validator->fails()) {
            return Response::html(View::render('pages/forgot-password', [
                'title'   => 'Reset Password | GlassCart',
                'errors'  => $validator->errors(),
                'success' => false,
                'noindex' => true,
            ]), 422);
        }

        $resetRateKey = 'pwreset_' . md5($request->ip() . '_' . $email);
        $resetAcctKey = 'pwreset_acct_' . md5($email);
        if (RateLimiter::tooManyAttempts($resetRateKey, 5, 900) || RateLimiter::tooManyAttempts($resetAcctKey, 5, 900)) {
            return Response::html(View::render('pages/forgot-password', [
                'title'   => 'Reset Password | GlassCart',
                'errors'  => ['email' => 'Too many password reset requests. Please wait a few minutes before trying again.'],
                'success' => false,
                'noindex' => true,
            ]), 429);
        }
        RateLimiter::hit($resetRateKey, 5, 900);
        RateLimiter::hit($resetAcctKey, 5, 900);

        // Anti-brute force delay
        usleep(300000);

        // Always use the live production reset URL unless strictly running on localhost in local environment
        $callbackUrl = 'https://glass-cart.onrender.com/reset-password';
        if (\App\Core\Env::get('APP_ENV') === 'local' && !empty($_SERVER['HTTP_HOST']) && str_contains($_SERVER['HTTP_HOST'], 'localhost')) {
            $callbackUrl = 'http://' . $_SERVER['HTTP_HOST'] . '/reset-password';
        }

        // Dispatch recovery through Supabase GoTrue Auth
        $this->auth->recoverPassword($email, $callbackUrl);

        // Anti-enumeration: Always show success confirmation regardless of email existence
        return Response::html(View::render('pages/forgot-password', [
            'title'   => 'Reset Password | GlassCart',
            'errors'  => [],
            'success' => true,
            'email'   => $email,
            'noindex' => true,
        ]));
    }

    public function resetPasswordForm(Request $request): Response
    {
        $token = (string)$request->query('token', '');
        $accessToken = (string)$request->query('access_token', '');
        $tokenHash = (string)$request->query('token_hash', '');
        $code = (string)$request->query('code', '');
        $email = strtolower(trim((string)$request->query('email', '')));
        $error = (string)$request->query('error', '');
        $errorDescription = (string)$request->query('error_description', '');

        $errors = Session::instance()->get('_errors', []);
        if ($error !== '') {
            $errors['reset'] = !empty($errorDescription)
                ? $errorDescription
                : 'The password recovery link is invalid or has expired. Please request a new one.';
        }

        $resolvedToken = $accessToken ?: ($tokenHash ?: $token);

        return Response::html(View::render('pages/reset-password', [
            'title'             => 'Set New Password | GlassCart',
            'token'             => $resolvedToken,
            'access_token'      => $accessToken,
            'token_hash'        => $tokenHash ?: $token,
            'code'              => $code,
            'email'             => $email,
            'errors'            => $errors,
            'error_description' => $errorDescription,
            'noindex'           => true,
        ]));
    }

    public function updatePassword(Request $request): Response
    {
        $password = (string)$request->input('password', '');
        $passwordConfirm = (string)$request->input('password_confirmation', '');
        $token = trim((string)$request->input('token', ''));
        $accessToken = trim((string)$request->input('access_token', ''));
        $tokenHash = trim((string)$request->input('token_hash', ''));
        $code = trim((string)$request->input('code', ''));
        $email = strtolower(trim((string)$request->input('email', '')));
        $otp = trim((string)$request->input('otp', ''));

        $validator = Validator::make([
            'password'              => $password,
            'password_confirmation' => $passwordConfirm,
        ], [
            'password' => 'required|min:8|max:100|complex_password|confirmed',
        ]);

        if ($validator->fails()) {
            return Response::html(View::render('pages/reset-password', [
                'title'        => 'Set New Password | GlassCart',
                'token'        => $token,
                'access_token' => $accessToken,
                'token_hash'   => $tokenHash,
                'code'         => $code,
                'email'        => $email,
                'errors'       => $validator->errors(),
                'noindex'      => true,
            ]), 422);
        }

        $updateRateKey = 'pwupdate_' . md5($request->ip() . '_' . ($email !== '' ? $email : 'recovery'));
        if (RateLimiter::tooManyAttempts($updateRateKey, 8, 900)) {
            $minutes = max(1, (int)ceil(RateLimiter::availableIn($updateRateKey, 900) / 60));
            return Response::html(View::render('pages/reset-password', [
                'title'        => 'Set New Password | GlassCart',
                'token'        => '',
                'access_token' => '',
                'token_hash'   => '',
                'code'         => '',
                'email'        => $email,
                'errors'       => ['reset' => "Too many password reset attempts. Please wait {$minutes} minute(s) before trying again."],
                'noindex'      => true,
            ]), 429);
        }
        RateLimiter::hit($updateRateKey, 8, 900);

        // Anti-brute force / throttle
        usleep(250000);

        // Resolve access token from available credentials
        $finalAccessToken = $accessToken;

        // 1. Direct OTP verification (when user provides email + recovery code)
        if (empty($finalAccessToken) && (!empty($otp) || (!empty($token) && ctype_digit($token) && strlen($token) >= 6))) {
            $codeToVerify = !empty($otp) ? $otp : $token;
            if (!empty($email)) {
                $otpRes = $this->auth->verifyRecoveryOtp($email, $codeToVerify);
                if ($otpRes['ok'] && !empty($otpRes['access_token'])) {
                    $finalAccessToken = (string)$otpRes['access_token'];
                } else {
                    return Response::html(View::render('pages/reset-password', [
                        'title'        => 'Set New Password | GlassCart',
                        'token'        => '',
                        'access_token' => '',
                        'token_hash'   => '',
                        'code'         => '',
                        'email'        => $email,
                        'errors'       => ['reset' => $otpRes['error'] ?? 'Invalid or expired recovery code. Please request a new recovery email.'],
                        'noindex'      => true,
                    ]), 400);
                }
            }
        }

        // 2. Authorization / PKCE code flow
        if (empty($finalAccessToken) && !empty($code)) {
            $exchangeRes = $this->auth->exchangeOAuthCode($code);
            if ($exchangeRes['ok'] && !empty($exchangeRes['data']['access_token'])) {
                $finalAccessToken = (string)$exchangeRes['data']['access_token'];
            } else {
                return Response::html(View::render('pages/reset-password', [
                    'title'        => 'Set New Password | GlassCart',
                    'token'        => '',
                    'access_token' => '',
                    'token_hash'   => '',
                    'code'         => '',
                    'email'        => $email,
                    'errors'       => ['reset' => 'The recovery authorization code has expired or is invalid. Please request a new recovery link.'],
                    'noindex'      => true,
                ]), 400);
            }
        }

        // 3. Token hash verification flow
        if (empty($finalAccessToken) && (!empty($tokenHash) || !empty($token))) {
            $verifyTarget = !empty($tokenHash) ? $tokenHash : $token;
            if (str_starts_with($verifyTarget, 'eyJ') && substr_count($verifyTarget, '.') === 2) {
                $finalAccessToken = $verifyTarget;
            } else {
                // If it's a numeric code and email is provided, attempt OTP verify
                if (!empty($email) && ctype_digit($verifyTarget) && strlen($verifyTarget) >= 6) {
                    $otpRes = $this->auth->verifyRecoveryOtp($email, $verifyTarget);
                    if ($otpRes['ok'] && !empty($otpRes['access_token'])) {
                        $finalAccessToken = (string)$otpRes['access_token'];
                    }
                }

                if (empty($finalAccessToken)) {
                    $verifyRes = $this->auth->verifyRecoveryToken($verifyTarget);
                    if ($verifyRes['ok'] && !empty($verifyRes['access_token'])) {
                        $finalAccessToken = (string)$verifyRes['access_token'];
                    } else {
                        return Response::html(View::render('pages/reset-password', [
                            'title'        => 'Set New Password | GlassCart',
                            'token'        => '',
                            'access_token' => '',
                            'token_hash'   => '',
                            'code'         => '',
                            'email'        => $email,
                            'errors'       => ['reset' => $verifyRes['error'] ?? 'Your recovery link has expired or is invalid. Please request a new recovery link.'],
                            'noindex'      => true,
                        ]), 400);
                    }
                }
            }
        }

        // 4. Fallback: No credentials found
        if (empty($finalAccessToken)) {
            return Response::html(View::render('pages/reset-password', [
                'title'        => 'Set New Password | GlassCart',
                'token'        => '',
                'access_token' => '',
                'token_hash'   => '',
                'code'         => '',
                'email'        => $email,
                'errors'       => ['reset' => 'No active recovery session was found. The password reset link may have expired or was opened in another window. Please request a new recovery link.'],
                'noindex'      => true,
            ]), 400);
        }

        // 5. Genuine password update via Supabase Auth PUT /auth/v1/user
        $updateRes = $this->auth->updateUserPasswordWithToken($finalAccessToken, $password);

        if (!$updateRes['ok']) {
            return Response::html(View::render('pages/reset-password', [
                'title'        => 'Set New Password | GlassCart',
                'token'        => $token,
                'access_token' => $accessToken,
                'token_hash'   => $tokenHash,
                'code'         => $code,
                'email'        => $email,
                'errors'       => ['reset' => $updateRes['error'] ?? 'Unable to update password. Please request a new recovery link.'],
                'noindex'      => true,
            ]), 400);
        }

        // Invalidate active session and revoke all prior sessions for this user
        RateLimiter::clear($updateRateKey);
        $updatedUid = (string)($updateRes['user']['id'] ?? '');
        if ($updatedUid !== '') {
            Session::revokeAllForUser($updatedUid);
        }
        Session::instance()->clearAuth();
        Session::instance()->flash('success', 'Your password has been reset successfully. Please sign in with your new password.');
        return Response::redirect('/login');
    }

    public function oauth(Request $request): Response
    {
        $provider = strtolower(trim((string)$request->param('provider', '')));
        $allowed = ['google', 'facebook'];
        if (!in_array($provider, $allowed, true)) {
            return Response::redirect('/login');
        }

        $callbackUrl = app_url('/auth/oauth/callback');

        // Preflight check against Supabase to handle unconfigured providers gracefully
        $status = $this->auth->checkOAuthProvider($provider, $callbackUrl);
        if (!$status['enabled']) {
            $name = ucfirst($provider);
            Session::instance()->flash(
                'warning',
                "{$name} Sign-In is not currently enabled in your Supabase project settings. Please sign in with email/password, or enable {$name} in your Supabase Dashboard under Authentication → Providers."
            );
            return Response::redirect('/login');
        }

        // Bind OAuth initiation to current encrypted browser session to prevent login CSRF
        Session::instance()->set('oauth_pending', [
            'provider' => $provider,
            'exp'      => time() + 600,
        ]);

        return Response::redirect($status['url']);
    }

    public function oauthCallback(Request $request): Response
    {
        $session = Session::instance();

        // 1. Check for provider/cancellation error in query string
        $error = $request->query('error');
        if ($error !== null && $error !== '') {
            $session->remove('oauth_pending');
            $session->flash('warning', 'Social sign-in was cancelled or could not be completed.');
            return Response::redirect('/login');
        }

        // 2. PKCE Authorization Code flow (require valid session-bound initiation)
        $code = (string)$request->query('code', '');
        if ($code !== '') {
            $pending = $session->get('oauth_pending');
            $session->remove('oauth_pending');
            if (!is_array($pending) || (int)($pending['exp'] ?? 0) < time()) {
                $session->flash('error', 'Your social sign-in session expired or originated from another browser. Please click the sign-in button again.');
                return Response::redirect('/login');
            }

            $tokenRes = $this->auth->exchangeOAuthCode($code);
            if ($tokenRes['ok'] && !empty($tokenRes['data']['access_token'])) {
                $userData = $tokenRes['data']['user'] ?? null;
                if (!$userData) {
                    $userRes = $this->auth->getUserFromToken($tokenRes['data']['access_token']);
                    $userData = $userRes['user'] ?? null;
                }

                if ($userData && !empty($userData['id'])) {
                    $sessionRes = $this->establishOAuthSession($userData);
                    if (!$sessionRes['ok']) {
                        $session->flash('error', $sessionRes['error'] ?? 'Your account has been suspended.');
                        return Response::redirect('/login');
                    }
                    $session->flash('success', 'Signed in with Google successfully.');
                    return Response::redirect('/');
                }
            }

            $session->flash('error', 'Unable to complete social sign-in. Please try again.');
            return Response::redirect('/login');
        }

        // 3. Client-side hash fragment receiver (for implicit OAuth flow: #access_token=...)
        $csrfJson = json_encode($session->csrfToken(), JSON_UNESCAPED_SLASHES) ?: '""';
        $html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Completing Sign-In | GlassCart</title>
  <style>
    body {
      margin: 0;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background: #0b0f19;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      color: #f1f5f9;
    }
    .card {
      text-align: center;
      padding: 2.5rem;
      background: rgba(30, 41, 59, 0.7);
      border: 1px solid rgba(255, 255, 255, 0.1);
      border-radius: 1rem;
      backdrop-filter: blur(12px);
      max-width: 400px;
      width: 90%;
      box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
    }
    .spinner {
      width: 44px;
      height: 44px;
      border: 3px solid rgba(255, 255, 255, 0.1);
      border-top-color: #38bdf8;
      border-radius: 50%;
      animation: spin 0.8s linear infinite;
      margin: 0 auto 1.5rem;
    }
    @keyframes spin { to { transform: rotate(360deg); } }
    h2 { margin: 0 0 0.5rem; font-size: 1.25rem; font-weight: 600; }
    p { margin: 0; color: #94a3b8; font-size: 0.875rem; }
  </style>
</head>
<body>
  <div class="card">
    <div class="spinner"></div>
    <h2>Completing Sign-In</h2>
    <p>Connecting your account securely...</p>
  </div>
  <script>
    (function() {
      var hash = window.location.hash.substring(1);
      var params = new URLSearchParams(hash);
      var token = params.get('access_token');
      var err = params.get('error_description') || params.get('error');
      var csrfToken = {$csrfJson};

      if (token) {
        fetch('/auth/oauth/session', {
          method: 'POST',
          credentials: 'same-origin',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-Token': csrfToken
          },
          body: JSON.stringify({ access_token: token, _csrf: csrfToken })
        })
        .then(function(res) { return res.json(); })
        .then(function(data) {
          if (data && data.ok) {
            window.location.replace(data.redirect || '/');
          } else {
            var msg = (data && data.error) ? data.error : 'Unable to verify Google sign-in.';
            window.location.replace('/login?oauth_error=' + encodeURIComponent(msg));
          }
        })
        .catch(function() {
          window.location.replace('/login?oauth_error=' + encodeURIComponent('Unable to complete Google sign-in. Please try again.'));
        });
      } else if (err) {
        window.location.replace('/login?oauth_error=' + encodeURIComponent(err));
      } else {
        window.location.replace('/login?oauth_error=' + encodeURIComponent('Google sign-in was cancelled or incomplete.'));
      }
    })();
  </script>
</body>
</html>
HTML;

        return Response::html($html);
    }

    public function oauthSession(Request $request): Response
    {
        $accessToken = trim((string)$request->input('access_token', ''));
        if ($accessToken === '') {
            return Response::json(['ok' => false, 'error' => 'Missing access token.'], 400);
        }

        $res = $this->auth->getUserFromToken($accessToken);
        if (!$res['ok'] || empty($res['user']['id'])) {
            return Response::json(['ok' => false, 'error' => 'Invalid or expired session token.'], 401);
        }

        $sessionRes = $this->establishOAuthSession($res['user']);
        if (!$sessionRes['ok']) {
            return Response::json(['ok' => false, 'error' => $sessionRes['error'] ?? 'Account is suspended.'], 403);
        }

        $userName = trim((string)($sessionRes['name'] ?? ''));
        Session::instance()->flash('success', $userName !== '' ? "Welcome, {$userName}!" : 'Signed in with Google successfully.');

        return Response::json(['ok' => true, 'redirect' => '/']);
    }

    /**
     * @return array{ok: bool, name?: string, error?: string}
     */
    private function establishOAuthSession(array $user): array
    {
        $uid = (string)$user['id'];
        $email = strtolower(trim((string)($user['email'] ?? '')));
        $meta = is_array($user['user_metadata'] ?? null) ? $user['user_metadata'] : [];
        $fullName = trim((string)($meta['full_name'] ?? ($meta['name'] ?? '')));

        // Check or upsert profile
        $profile = ProfileRepository::find($uid);
        if ($profile === null) {
            $finalName = $fullName !== '' ? $fullName : 'Customer';
            ProfileRepository::upsert($uid, [
                'email'     => $email,
                'full_name' => $finalName,
                'role'      => 'customer',
            ]);
            $role = 'customer';
        } else {
            $role = (string)($profile['role'] ?? 'customer');
            if ($role === 'admin') {
                return [
                    'ok'    => false,
                    'error' => 'Administrator accounts must sign in through the Admin Portal with email and password.',
                ];
            }
            $finalName = (string)($profile['full_name'] ?? ($fullName !== '' ? $fullName : 'Customer'));
        }

        $access = $this->auth->getUserAccessState($uid, $role);
        if (!empty($access['blocked'])) {
            return [
                'ok'    => false,
                'error' => 'Your account has been suspended by an administrator. Please contact support.',
            ];
        }

        Session::instance()->setAuth(
            $uid,
            $email,
            $finalName,
            $role,
            $access['staff_role'] ?? null,
            $access['permissions'] ?? null
        );

        return ['ok' => true, 'name' => $finalName];
    }

    public function sanitizeNext(?string $next): string
    {
        if ($next === null || $next === '' || !str_starts_with($next, '/') || str_starts_with($next, '//')) {
            return '/';
        }
        // Strict separation: Customer login must never redirect to the admin console
        if (str_starts_with($next, '/admin')) {
            return '/account';
        }
        return $next;
    }
}
