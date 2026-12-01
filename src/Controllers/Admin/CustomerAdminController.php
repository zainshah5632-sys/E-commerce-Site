<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Repositories\ProfileRepository;
use App\Supabase\Auth;

final class CustomerAdminController
{
    private Auth $auth;

    public function __construct()
    {
        $this->auth = new Auth();
    }

    public function index(Request $request): Response
    {
        $filters = [
            'q'      => trim($request->query('q', '')),
            'status' => trim($request->query('status', '')),
        ];
        $page = max(1, $request->int('page', 1));
        $perPage = 15;

        $accessMap = $this->auth->listUsersAccessMap();

        // Fetch all matching customers so status filters & independent stats are exact
        $allData = ProfileRepository::list([
            'role' => 'customer',
            'q'    => $filters['q'],
        ], 1, 500);

        $allCustomers = $allData['users'];
        $activeCount = 0;
        $blockedCount = 0;
        $enriched = [];

        foreach ($allCustomers as $cust) {
            $uid = (string)($cust['id'] ?? '');
            $access = $accessMap[$uid] ?? $this->auth->getUserAccessState($uid, 'customer');
            $isBlocked = !empty($access['blocked']);
            if ($isBlocked) {
                $blockedCount++;
            } else {
                $activeCount++;
            }

            if ($filters['status'] === 'active' && $isBlocked) {
                continue;
            }
            if ($filters['status'] === 'blocked' && !$isBlocked) {
                continue;
            }

            $cust['is_blocked'] = $isBlocked;
            $cust['last_sign_in_at'] = $access['last_sign_in_at'] ?? null;
            $enriched[] = $cust;
        }

        $totalFiltered = count($enriched);
        $pages = max(1, (int)ceil($totalFiltered / $perPage));
        $page = min($page, $pages);
        $pagedCustomers = array_slice($enriched, ($page - 1) * $perPage, $perPage);

        return Response::html(View::render('admin/customers-index', [
            'title'     => 'Customer Accounts — GlassCart Admin',
            'customers' => $pagedCustomers,
            'total'     => $totalFiltered,
            'page'      => $page,
            'pages'     => $pages,
            'filters'   => $filters,
            'stats'     => [
                'total'   => count($allCustomers),
                'active'  => $activeCount,
                'blocked' => $blockedCount,
            ],
        ], layout: 'admin'));
    }

    public function create(Request $request): Response
    {
        return Response::html(View::render('admin/customer-form', [
            'title'    => 'Add New Customer — GlassCart Admin',
            'customer' => null,
            'errors'   => Session::instance()->get('_errors', []),
        ], layout: 'admin'));
    }

    public function store(Request $request): Response
    {
        $session = Session::instance();
        $fullName = $request->string('full_name');
        $username = strtolower(trim($request->string('username')));
        $email = strtolower(trim($request->string('email')));
        $phone = preg_replace('/[^0-9]/', '', $request->string('phone'));
        $countryCode = trim($request->string('country_code', '+92'));
        $password = (string)$request->input('password', '');

        $validator = Validator::make([
            'full_name'    => $fullName,
            'username'     => $username,
            'email'        => $email,
            'password'     => $password,
            'country_code' => $countryCode,
            'phone'        => $phone,
        ], [
            'full_name'    => 'required|alpha_spaces|min:2|max:100',
            'username'     => 'required|username',
            'email'        => 'required|email|max:150',
            'password'     => 'required|min:8|complex_password',
            'country_code' => 'max:6',
        ]);

        if ($phone !== '' && strlen($phone) !== 11) {
            $validator->errors()['phone'] = 'Phone number must be exactly 11 digits.';
        }

        if ($validator->fails()) {
            return Response::html(View::render('admin/customer-form', [
                'title'    => 'Add New Customer — GlassCart Admin',
                'customer' => null,
                'errors'   => $validator->errors(),
            ], layout: 'admin'), 422);
        }

        if (ProfileRepository::findByUsername($username) !== null) {
            return Response::html(View::render('admin/customer-form', [
                'title'    => 'Add New Customer — GlassCart Admin',
                'customer' => null,
                'errors'   => ['username' => 'This username is already taken.'],
            ], layout: 'admin'), 422);
        }

        $res = $this->auth->register($email, $password, $fullName, [
            'username'     => $username,
            'phone'        => $phone,
            'country_code' => $countryCode,
            'role'         => 'customer',
        ]);

        if (!$res['ok']) {
            return Response::html(View::render('admin/customer-form', [
                'title'    => 'Add New Customer — GlassCart Admin',
                'customer' => null,
                'errors'   => ['general' => $res['error'] ?? 'Customer creation failed.'],
            ], layout: 'admin'), 400);
        }

        $session->flash('success', "Customer account for {$fullName} created successfully.");
        return Response::redirect('/admin/customers');
    }

    public function edit(Request $request): Response
    {
        $id = (string)$request->param('id');
        $customer = ProfileRepository::find($id);

        if (!$customer || ($customer['role'] ?? 'customer') !== 'customer') {
            return Response::html(View::render('pages/404', ['title' => 'Customer Not Found']), 404);
        }

        $access = $this->auth->getUserAccessState($id, 'customer');
        $customer['is_blocked'] = !empty($access['blocked']);

        return Response::html(View::render('admin/customer-form', [
            'title'    => 'Edit Customer — ' . e($customer['full_name'] ?? 'Customer'),
            'customer' => $customer,
            'errors'   => Session::instance()->get('_errors', []),
        ], layout: 'admin'));
    }

    public function update(Request $request): Response
    {
        $session = Session::instance();
        $id = (string)$request->param('id');
        $customer = ProfileRepository::find($id);

        if (!$customer || ($customer['role'] ?? 'customer') !== 'customer') {
            return Response::html(View::render('pages/404', ['title' => 'Customer Not Found']), 404);
        }

        $fullName = $request->string('full_name');
        $username = strtolower(trim($request->string('username')));
        $phone = preg_replace('/[^0-9]/', '', $request->string('phone'));
        $countryCode = trim($request->string('country_code', '+92'));
        $status = $request->string('account_status', 'active');
        $password = (string)$request->input('password', '');

        $rules = [
            'full_name'      => 'required|alpha_spaces|min:2|max:100',
            'username'       => 'required|username',
            'country_code'   => 'max:6',
            'account_status' => 'required|in:active,blocked',
        ];

        if ($password !== '') {
            $rules['password'] = 'min:8|complex_password';
        }

        $validator = Validator::make([
            'full_name'      => $fullName,
            'username'       => $username,
            'country_code'   => $countryCode,
            'phone'          => $phone,
            'account_status' => $status,
            'password'       => $password,
        ], $rules);

        if ($phone !== '' && strlen($phone) !== 11) {
            $validator->errors()['phone'] = 'Phone number must be exactly 11 digits.';
        }

        if ($validator->fails()) {
            return Response::html(View::render('admin/customer-form', [
                'title'    => 'Edit Customer — ' . e($fullName),
                'customer' => array_merge($customer, [
                    'full_name'    => $fullName,
                    'username'     => $username,
                    'phone'        => $phone,
                    'country_code' => $countryCode,
                    'is_blocked'   => $status === 'blocked',
                ]),
                'errors' => $validator->errors(),
            ], layout: 'admin'), 422);
        }

        $existing = ProfileRepository::findByUsername($username);
        if ($existing && ($existing['id'] ?? '') !== $id) {
            return Response::html(View::render('admin/customer-form', [
                'title'    => 'Edit Customer — ' . e($fullName),
                'customer' => $customer,
                'errors'   => ['username' => 'This username is already taken by another user.'],
            ], layout: 'admin'), 422);
        }

        if ($password !== '') {
            $this->auth->updateUser($id, ['password' => $password]);
        }

        ProfileRepository::update($id, [
            'full_name'    => $fullName,
            'username'     => $username,
            'phone'        => $phone,
            'country_code' => $countryCode,
            'role'         => 'customer',
        ]);

        $this->auth->setUserBlocked($id, $status === 'blocked');

        $session->flash('success', "Customer account {$fullName} updated successfully.");
        return Response::redirect('/admin/customers');
    }

    public function toggleBlock(Request $request): Response
    {
        $session = Session::instance();
        $id = (string)$request->param('id');
        $customer = ProfileRepository::find($id);

        if (!$customer || ($customer['role'] ?? 'customer') !== 'customer') {
            $session->flash('error', 'Customer account not found.');
            return Response::redirect('/admin/customers');
        }

        $access = $this->auth->getUserAccessState($id, 'customer');
        $newBlocked = empty($access['blocked']);
        $this->auth->setUserBlocked($id, $newBlocked);

        $label = $customer['full_name'] ?: ($customer['email'] ?? 'Customer');
        $session->flash(
            'success',
            $newBlocked
                ? "Customer account for {$label} has been blocked."
                : "Customer account for {$label} has been unblocked."
        );
        return Response::redirect('/admin/customers');
    }

    public function destroy(Request $request): Response
    {
        $session = Session::instance();
        $id = (string)$request->param('id');
        $customer = ProfileRepository::find($id);

        if (!$customer || ($customer['role'] ?? 'customer') !== 'customer') {
            $session->flash('error', 'Customer account not found.');
            return Response::redirect('/admin/customers');
        }

        if ($id === $session->userId()) {
            $session->flash('error', 'You cannot delete your own account.');
            return Response::redirect('/admin/customers');
        }

        $this->auth->deleteUser($id);
        ProfileRepository::delete($id);

        $session->flash('success', 'Customer account was deleted permanently.');
        return Response::redirect('/admin/customers');
    }
}
