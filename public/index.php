<?php
declare(strict_types=1);

// Built-in server static file guard (Architecture.md §4)
if (PHP_SAPI === 'cli-server') {
    $p = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if ($p !== '/' && is_file(__DIR__ . $p)) {
        return false;
    }
}

require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Controllers\AccountController;
use App\Controllers\Admin\AdminAuthController;
use App\Controllers\Admin\CategoryAdminController;
use App\Controllers\Admin\CustomerAdminController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\OrderAdminController;
use App\Controllers\Admin\ProductAdminController;
use App\Controllers\Admin\SettingsAdminController;
use App\Controllers\Admin\StaffAdminController;
use App\Controllers\Admin\UserAdminController;


use App\Controllers\AuthController;
use App\Controllers\CartController;
use App\Controllers\CheckoutController;
use App\Controllers\HealthController;
use App\Controllers\HomeController;
use App\Controllers\PageController;
use App\Controllers\ProductController;
use App\Controllers\SeoController;
use App\Controllers\ShopController;
use App\Controllers\WebhookController;
use App\Core\Request;
use App\Core\Router;

$router = new Router();

// Storefront routes
$router->get('/', [HomeController::class, 'index']);
$router->get('/shop', [ShopController::class, 'index']);
$router->get('/category/{slug}', [ShopController::class, 'category']);
$router->get('/product/{slug}', [ProductController::class, 'show']);

// Cart routes
$router->get('/cart', [CartController::class, 'index']);
$router->get('/cart/mini', [CartController::class, 'mini']);
$router->post('/cart/add', [CartController::class, 'add'], ['csrf']);
$router->post('/cart/update', [CartController::class, 'update'], ['csrf']);
$router->post('/cart/remove', [CartController::class, 'remove'], ['csrf']);

// Checkout routes
$router->get('/checkout', [CheckoutController::class, 'show']);
$router->post('/checkout', [CheckoutController::class, 'place'], ['csrf']);
$router->get('/order/success/{number}', [CheckoutController::class, 'success']);

// Official Payment Gateway Webhooks (IPN)
$router->post('/webhook/stripe', [WebhookController::class, 'stripe']);
// Unused legacy gateways disabled until merchant credentials & signature verification are enabled:
// $router->post('/webhook/jazzcash', [WebhookController::class, 'jazzcash']);
// $router->post('/webhook/easypaisa', [WebhookController::class, 'easypaisa']);
// $router->post('/webhook/payfast', [WebhookController::class, 'payfast']);
$router->post('/webhook/safepay', [WebhookController::class, 'safepayWebhook']);

// Payment Gateway Return Callbacks
// $router->get('/payment/callback/jazzcash', [WebhookController::class, 'jazzcashCallback']);
// $router->post('/payment/callback/jazzcash', [WebhookController::class, 'jazzcashCallback']);
// $router->get('/payment/callback/easypaisa', [WebhookController::class, 'easypaisaCallback']);
// $router->post('/payment/callback/easypaisa', [WebhookController::class, 'easypaisaCallback']);
// $router->get('/payment/callback/payfast', [WebhookController::class, 'payfastCallback']);
// $router->post('/payment/callback/payfast', [WebhookController::class, 'payfastCallback']);
$router->get('/payment/callback/safepay', [WebhookController::class, 'safepayCallback']);
$router->post('/payment/callback/safepay', [WebhookController::class, 'safepayCallback']);
$router->get('/payment/cancel/safepay', [WebhookController::class, 'safepayCancel']);
$router->post('/payment/cancel/safepay', [WebhookController::class, 'safepayCancel']);

// Auth routes
$router->get('/login', [AuthController::class, 'loginForm'], ['guest']);
$router->post('/login', [AuthController::class, 'login'], ['guest', 'csrf']);
$router->get('/register', [AuthController::class, 'registerForm'], ['guest']);
$router->post('/register', [AuthController::class, 'register'], ['guest', 'csrf']);
$router->post('/logout', [AuthController::class, 'logout'], ['csrf']);

// Email Verification routes
$router->get('/verify-email', [AuthController::class, 'verifyEmailForm']);
$router->post('/verify-email', [AuthController::class, 'verifyEmail'], ['csrf']);
$router->post('/verify-email/resend', [AuthController::class, 'resendVerification'], ['csrf']);
$router->get('/verify-email/confirm', [AuthController::class, 'confirmEmailLink']);

// Password Recovery routes
$router->get('/forgot-password', [AuthController::class, 'forgotPasswordForm'], ['guest']);
$router->post('/forgot-password', [AuthController::class, 'sendPasswordReset'], ['guest', 'csrf']);
$router->get('/reset-password', [AuthController::class, 'resetPasswordForm']);
$router->post('/reset-password', [AuthController::class, 'updatePassword'], ['csrf']);

// Social OAuth routes
$router->get('/auth/oauth/callback', [AuthController::class, 'oauthCallback']);
$router->post('/auth/oauth/session', [AuthController::class, 'oauthSession'], ['csrf']);
$router->get('/auth/oauth/{provider}', [AuthController::class, 'oauth']);

// Customer account routes
$router->get('/account', [AccountController::class, 'index'], ['auth']);
$router->post('/account', [AccountController::class, 'update'], ['auth', 'csrf']);
$router->get('/account/orders', [AccountController::class, 'orders'], ['auth']);
$router->get('/account/orders/{number}', [AccountController::class, 'order'], ['auth']);

// Static & SEO routes
$router->get('/page/{slug}', [PageController::class, 'show']);
$router->get('/sitemap.xml', [SeoController::class, 'sitemap']);
$router->get('/robots.txt', [SeoController::class, 'robots']);
$router->get('/health', [HealthController::class, 'index']);

// Admin routes
$router->get('/admin/login', [AdminAuthController::class, 'loginForm']);
$router->post('/admin/login', [AdminAuthController::class, 'login'], ['csrf']);
$router->post('/admin/logout', [AdminAuthController::class, 'logout'], ['csrf']);

$router->get('/admin', [DashboardController::class, 'index'], ['admin']);


$router->get('/admin/products', [ProductAdminController::class, 'index'], ['admin']);
$router->get('/admin/products/new', [ProductAdminController::class, 'create'], ['admin']);
$router->post('/admin/products', [ProductAdminController::class, 'store'], ['admin', 'csrf']);
$router->get('/admin/products/{id}/edit', [ProductAdminController::class, 'edit'], ['admin']);
$router->post('/admin/products/{id}', [ProductAdminController::class, 'update'], ['admin', 'csrf']);
$router->post('/admin/products/{id}/delete', [ProductAdminController::class, 'destroy'], ['admin', 'csrf']);
$router->post('/admin/products/{id}/toggle', [ProductAdminController::class, 'toggle'], ['admin', 'csrf']);

$router->get('/admin/categories', [CategoryAdminController::class, 'index'], ['admin']);
$router->post('/admin/categories', [CategoryAdminController::class, 'store'], ['admin', 'csrf']);
$router->post('/admin/categories/{id}', [CategoryAdminController::class, 'update'], ['admin', 'csrf']);
$router->post('/admin/categories/{id}/delete', [CategoryAdminController::class, 'destroy'], ['admin', 'csrf']);

$router->get('/admin/orders', [OrderAdminController::class, 'index'], ['admin']);
$router->get('/admin/orders/{number}', [OrderAdminController::class, 'show'], ['admin']);
$router->post('/admin/orders/{number}/status', [OrderAdminController::class, 'status'], ['admin', 'csrf']);
$router->post('/admin/orders/{number}/payment', [OrderAdminController::class, 'payment'], ['admin', 'csrf']);
$router->post('/admin/orders/{number}/cancel', [OrderAdminController::class, 'cancel'], ['admin', 'csrf']);

$router->get('/admin/customers', [CustomerAdminController::class, 'index'], ['admin']);
$router->get('/admin/customers/new', [CustomerAdminController::class, 'create'], ['admin']);
$router->post('/admin/customers', [CustomerAdminController::class, 'store'], ['admin', 'csrf']);
$router->get('/admin/customers/{id}/edit', [CustomerAdminController::class, 'edit'], ['admin']);
$router->post('/admin/customers/{id}', [CustomerAdminController::class, 'update'], ['admin', 'csrf']);
$router->post('/admin/customers/{id}/block', [CustomerAdminController::class, 'toggleBlock'], ['admin', 'csrf']);
$router->post('/admin/customers/{id}/delete', [CustomerAdminController::class, 'destroy'], ['admin', 'csrf']);

$router->get('/admin/staff', [StaffAdminController::class, 'index'], ['admin']);
$router->get('/admin/staff/new', [StaffAdminController::class, 'create'], ['admin']);
$router->post('/admin/staff', [StaffAdminController::class, 'store'], ['admin', 'csrf']);
$router->get('/admin/staff/{id}/edit', [StaffAdminController::class, 'edit'], ['admin']);
$router->post('/admin/staff/{id}', [StaffAdminController::class, 'update'], ['admin', 'csrf']);
$router->post('/admin/staff/{id}/block', [StaffAdminController::class, 'toggleBlock'], ['admin', 'csrf']);
$router->post('/admin/staff/{id}/role', [StaffAdminController::class, 'updateRole'], ['admin', 'csrf']);
$router->post('/admin/staff/{id}/delete', [StaffAdminController::class, 'destroy'], ['admin', 'csrf']);

$router->get('/admin/users', [UserAdminController::class, 'index'], ['admin']);

$router->get('/admin/settings', [SettingsAdminController::class, 'index'], ['admin']);
$router->post('/admin/settings', [SettingsAdminController::class, 'update'], ['admin', 'csrf']);


// Dispatch request
$request = Request::capture();
$response = $router->dispatch($request);
$response->send();
