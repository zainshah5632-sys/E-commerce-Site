<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\RolePermissions;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Repositories\ProfileRepository;
use App\Supabase\Auth;

final class StaffAdminController
{
    private Auth $auth;

    public function __construct()
    {
        $this->auth = new Auth();
    }

    public function index(Request $request): Response
    {
        $filters = [
            'q'          => trim($request->query('q', '')),
            'staff_role' => trim($request->query('staff_role', '')),
            'status'     => trim($request->query('status', '')),
        ];
        $page = max(1, $request->int('page', 1));
        $perPage = 15;

        $accessMap = $this->auth->listUsersAccessMap();

        $allData = ProfileRepository::list([
            'role' => 'admin',
            'q'    => $filters['q'],
        ], 1, 500);

        $allStaff = $allData['users'];
        $adminTierCount = 0;
        $limitedTierCount = 0;
        $blockedCount = 0;
        $enriched = [];

        foreach ($allStaff as $member) {
            $uid = (string)($member['id'] ?? '');
            $access = $accessMap[$uid] ?? $this->auth->getUserAccessState($uid, 'admin');
            $staffRole = (string)($access['staff_role'] ?? 'super_admin');
            if (!RolePermissions::isValidStaffRole($staffRole)) {
                $staffRole = 'super_admin';
            }
            $permissions = is_array($access['permissions'] ?? null)
                ? RolePermissions::normalizePermissions($staffRole, $access['permissions'])
                : RolePermissions::normalizePermissions($staffRole, null);
            $isBlocked = !empty($access['blocked']);

            if (in_array($staffRole, ['super_admin', 'admin'], true)) {
                $adminTierCount++;
            } else {
                $limitedTierCount++;
            }
            if ($isBlocked) {
                $blockedCount++;
            }

            if ($filters['staff_role'] !== '' && $staffRole !== $filters['staff_role']) {
                continue;
            }
            if ($filters['status'] === 'active' && $isBlocked) {
                continue;
            }
            if ($filters['status'] === 'blocked' && !$isBlocked) {
                continue;
            }

            $member['staff_role'] = $staffRole;
            $member['staff_role_label'] = RolePermissions::roleLabel($staffRole);
            $member['permissions'] = $permissions;
            $member['is_blocked'] = $isBlocked;
            $enriched[] = $member;
        }

        $totalFiltered = count($enriched);
        $pages = max(1, (int)ceil($totalFiltered / $perPage));
        $page = min($page, $pages);
        $pagedStaff = array_slice($enriched, ($page - 1) * $perPage, $perPage);

        return Response::html(View::render('admin/staff-index', [
            'title'         => 'Staff & Access Control — GlassCart Admin',
            'staff'         => $pagedStaff,
            'total'         => $totalFiltered,
            'page'          => $page,
            'pages'         => $pages,
            'filters'       => $filters,
            'currentUserId' => Session::instance()->userId(),
            'stats'         => [
                'total'         => count($allStaff),
                'admins'        => $adminTierCount,
                'limited_staff' => $limitedTierCount,
                'blocked'       => $blockedCount,
            ],
        ], layout: 'admin'));
    }

    public function create(Request $request): Response
    {
        return Response::html(View::render('admin/staff-form', [
            'title'         => 'Add Staff Member — GlassCart Admin',
            'member'        => null,
            'currentUserId' => Session::instance()->userId(),
            'errors'        => Session::instance()->get('_errors', []),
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
        $staffRole = $request->string('staff_role', 'manager');
        $rawPerms = $request->input('permissions', []);
        $permissions = RolePermissions::normalizePermissions(
            $staffRole,
            is_array($rawPerms) ? $rawPerms : null
        );
        $password = (string)$request->input('password', '');

        $validator = Validator::make([
            'full_name'    => $fullName,
            'username'     => $username,
            'email'        => $email,
            'staff_role'   => $staffRole,
            'password'     => $password,
            'country_code' => $countryCode,
            'phone'        => $phone,
        ], [
            'full_name'    => 'required|alpha_spaces|min:2|max:100',
            'username'     => 'required|username',
            'email'        => 'required|email|max:150',
            'staff_role'   => 'required|in:super_admin,admin,manager,support',
            'password'     => 'required|min:8|complex_password',
            'country_code' => 'max:6',
        ]);

        if ($phone !== '' && strlen($phone) !== 11) {
            $validator->errors()['phone'] = 'Phone number must be exactly 11 digits.';
        }

        if ($validator->fails()) {
            return Response::html(View::render('admin/staff-form', [
                'title'         => 'Add Staff Member — GlassCart Admin',
                'member'        => null,
                'currentUserId' => $session->userId(),
                'errors'        => $validator->errors(),
            ], layout: 'admin'), 422);
        }

        if (!$this->canManageStaffTarget($staffRole, $staffRole)) {
            $session->flash('error', 'Security violation: Only a Super Admin can create Super Admin accounts.');
            return Response::redirect('/admin/staff');
        }

        if (ProfileRepository::findByUsername($username) !== null) {
            return Response::html(View::render('admin/staff-form', [
                'title'         => 'Add Staff Member — GlassCart Admin',
                'member'        => null,
                'currentUserId' => $session->userId(),
                'errors'        => ['username' => 'This username is already taken.'],
            ], layout: 'admin'), 422);
        }

        $res = $this->auth->register($email, $password, $fullName, [
            'username'     => $username,
            'phone'        => $phone,
            'country_code' => $countryCode,
            'role'         => 'admin',
        ]);

        if (!$res['ok']) {
            return Response::html(View::render('admin/staff-form', [
                'title'         => 'Add Staff Member — GlassCart Admin',
                'member'        => null,
                'currentUserId' => $session->userId(),
                'errors'        => ['general' => $res['error'] ?? 'Staff creation failed.'],
            ], layout: 'admin'), 400);
        }

        $uid = (string)($res['user']['id'] ?? '');
        if ($uid !== '') {
            ProfileRepository::update($uid, ['role' => 'admin']);
            $this->auth->updateStaffAccess($uid, $staffRole, $permissions);
        }

        $roleLabel = RolePermissions::roleLabel($staffRole);
        $session->flash('success', "Staff account for {$fullName} ({$roleLabel}) created successfully.");
        return Response::redirect('/admin/staff');
    }

    public function edit(Request $request): Response
    {
        $id = (string)$request->param('id');
        $member = ProfileRepository::find($id);

        if (!$member || ($member['role'] ?? 'customer') !== 'admin') {
            return Response::html(View::render('pages/404', ['title' => 'Staff Member Not Found']), 404);
        }

        $access = $this->auth->getUserAccessState($id, 'admin');
        $currentTargetRole = (string)($access['staff_role'] ?? 'admin');
        if (!$this->canManageStaffTarget($currentTargetRole)) {
            $session->flash('error', 'Security violation: Only a Super Admin can modify Super Admin accounts.');
            return Response::redirect('/admin/staff');
        }

        $member['staff_role'] = $access['staff_role'];
        $member['permissions'] = $access['permissions'];
        $member['is_blocked'] = !empty($access['blocked']);

        return Response::html(View::render('admin/staff-form', [
            'title'         => 'Edit Staff — ' . e($member['full_name'] ?? 'Staff Member'),
            'member'        => $member,
            'currentUserId' => Session::instance()->userId(),
            'errors'        => Session::instance()->get('_errors', []),
        ], layout: 'admin'));
    }

    public function update(Request $request): Response
    {
        $session = Session::instance();
        $id = (string)$request->param('id');
        $member = ProfileRepository::find($id);

        if (!$member || ($member['role'] ?? 'customer') !== 'admin') {
            return Response::html(View::render('pages/404', ['title' => 'Staff Member Not Found']), 404);
        }

        $fullName = $request->string('full_name');
        $username = strtolower(trim($request->string('username')));
        $phone = preg_replace('/[^0-9]/', '', $request->string('phone'));
        $countryCode = trim($request->string('country_code', '+92'));
        $staffRole = $request->string('staff_role', 'admin');
        $status = $request->string('account_status', 'active');
        $rawPerms = $request->input('permissions', []);
        $permissions = RolePermissions::normalizePermissions(
            $staffRole,
            is_array($rawPerms) ? $rawPerms : null
        );
        $password = (string)$request->input('password', '');

        $rules = [
            'full_name'      => 'required|alpha_spaces|min:2|max:100',
            'username'       => 'required|username',
            'staff_role'     => 'required|in:super_admin,admin,manager,support',
            'account_status' => 'required|in:active,blocked',
            'country_code'   => 'max:6',
        ];

        if ($password !== '') {
            $rules['password'] = 'min:8|complex_password';
        }

        $validator = Validator::make([
            'full_name'      => $fullName,
            'username'       => $username,
            'staff_role'     => $staffRole,
            'account_status' => $status,
            'country_code'   => $countryCode,
            'phone'          => $phone,
            'password'       => $password,
        ], $rules);

        if ($phone !== '' && strlen($phone) !== 11) {
            $validator->errors()['phone'] = 'Phone number must be exactly 11 digits.';
        }

        if ($validator->fails()) {
            return Response::html(View::render('admin/staff-form', [
                'title'  => 'Edit Staff — ' . e($fullName),
                'member' => array_merge($member, [
                    'full_name'    => $fullName,
                    'username'     => $username,
                    'phone'        => $phone,
                    'country_code' => $countryCode,
                    'staff_role'   => $staffRole,
                    'permissions'  => $permissions,
                    'is_blocked'   => $status === 'blocked',
                ]),
                'currentUserId' => $session->userId(),
                'errors'        => $validator->errors(),
            ], layout: 'admin'), 422);
        }

        $existing = ProfileRepository::findByUsername($username);
        if ($existing && ($existing['id'] ?? '') !== $id) {
            return Response::html(View::render('admin/staff-form', [
                'title'         => 'Edit Staff — ' . e($fullName),
                'member'        => $member,
                'currentUserId' => $session->userId(),
                'errors'        => ['username' => 'This username is already taken by another user.'],
            ], layout: 'admin'), 422);
        }

        // Prevent non-Super Admins from editing Super Admins or escalating any account to Super Admin
        $currentAccess = $this->auth->getUserAccessState($id, 'admin');
        $currentTargetRole = (string)($currentAccess['staff_role'] ?? 'admin');
        if (!$this->canManageStaffTarget($currentTargetRole, $staffRole)) {
            $session->flash('error', 'Security violation: Only a Super Admin can assign or modify Super Admin privileges.');
            return Response::redirect('/admin/staff');
        }

        // Prevent active admin from stripping their own staff management access or blocking themselves
        if ($id === $session->userId()) {
            if ($status === 'blocked') {
                $session->flash('error', 'Security violation: You cannot block your own active staff account.');
                return Response::redirect('/admin/staff/' . $id . '/edit');
            }
            if (!in_array('staff', $permissions, true)) {
                $session->flash('error', 'You cannot remove your own Staff & Permissions management clearance.');
                return Response::redirect('/admin/staff/' . $id . '/edit');
            }
        }

        if ($password !== '') {
            $this->auth->updateUser($id, ['password' => $password]);
        }

        ProfileRepository::update($id, [
            'full_name'    => $fullName,
            'username'     => $username,
            'phone'        => $phone,
            'country_code' => $countryCode,
            'role'         => 'admin',
        ]);

        $this->auth->updateStaffAccess($id, $staffRole, $permissions);
        $this->auth->setUserBlocked($id, $status === 'blocked');

        if ($id === $session->userId()) {
            $session->setAccessContext($staffRole, $permissions);
        }

        $session->flash('success', "Staff member {$fullName} updated successfully.");
        return Response::redirect('/admin/staff');
    }

    public function toggleBlock(Request $request): Response
    {
        $session = Session::instance();
        $id = (string)$request->param('id');

        if ($id === $session->userId()) {
            $session->flash('error', 'Security violation: You cannot block your own active staff account.');
            return Response::redirect('/admin/staff');
        }

        $member = ProfileRepository::find($id);
        if (!$member || ($member['role'] ?? 'customer') !== 'admin') {
            $session->flash('error', 'Staff account not found.');
            return Response::redirect('/admin/staff');
        }

        $access = $this->auth->getUserAccessState($id, 'admin');
        if (!$this->canManageStaffTarget((string)($access['staff_role'] ?? 'admin'))) {
            $session->flash('error', 'Security violation: Only a Super Admin can block or unblock Super Admin accounts.');
            return Response::redirect('/admin/staff');
        }

        $newBlocked = empty($access['blocked']);
        $this->auth->setUserBlocked($id, $newBlocked);

        $label = $member['full_name'] ?: ($member['email'] ?? 'Staff member');
        $session->flash(
            'success',
            $newBlocked
                ? "Staff account for {$label} has been blocked."
                : "Staff account for {$label} has been restored."
        );
        return Response::redirect('/admin/staff');
    }

    public function updateRole(Request $request): Response
    {
        $session = Session::instance();
        $id = (string)$request->param('id');
        $newRole = $request->string('staff_role', '');

        if (!RolePermissions::isValidStaffRole($newRole)) {
            $session->flash('error', 'Invalid staff role selected.');
            return Response::redirect('/admin/staff');
        }

        if ($id === $session->userId() && !in_array($newRole, ['super_admin', 'admin'], true)) {
            $session->flash('error', 'You cannot downgrade your own administrative role.');
            return Response::redirect('/admin/staff');
        }

        $member = ProfileRepository::find($id);
        if (!$member || ($member['role'] ?? 'customer') !== 'admin') {
            $session->flash('error', 'Staff account not found.');
            return Response::redirect('/admin/staff');
        }

        $access = $this->auth->getUserAccessState($id, 'admin');
        if (!$this->canManageStaffTarget((string)($access['staff_role'] ?? 'admin'), $newRole)) {
            $session->flash('error', 'Security violation: Only a Super Admin can assign or modify Super Admin roles.');
            return Response::redirect('/admin/staff');
        }

        $defaultPerms = RolePermissions::normalizePermissions($newRole, null);
        $this->auth->updateStaffAccess($id, $newRole, $defaultPerms);

        $roleLabel = RolePermissions::roleLabel($newRole);
        $session->flash('success', "Role for {$member['full_name']} updated to {$roleLabel}.");
        return Response::redirect('/admin/staff');
    }

    public function destroy(Request $request): Response
    {
        $session = Session::instance();
        $id = (string)$request->param('id');

        if ($id === $session->userId()) {
            $session->flash('error', 'Security violation: You cannot delete your own active staff account.');
            return Response::redirect('/admin/staff');
        }

        $member = ProfileRepository::find($id);
        if (!$member || ($member['role'] ?? 'customer') !== 'admin') {
            $session->flash('error', 'Staff account not found.');
            return Response::redirect('/admin/staff');
        }

        $access = $this->auth->getUserAccessState($id, 'admin');
        if (!$this->canManageStaffTarget((string)($access['staff_role'] ?? 'admin'))) {
            $session->flash('error', 'Security violation: Only a Super Admin can delete Super Admin accounts.');
            return Response::redirect('/admin/staff');
        }

        $this->auth->deleteUser($id);
        ProfileRepository::delete($id);

        $session->flash('success', 'Staff account was deleted permanently.');
        return Response::redirect('/admin/staff');
    }

    private function canManageStaffTarget(string $targetRole, ?string $newRole = null): bool
    {
        if (Session::instance()->staffRole() === 'super_admin') {
            return true;
        }
        return $targetRole !== 'super_admin' && $newRole !== 'super_admin';
    }
}
