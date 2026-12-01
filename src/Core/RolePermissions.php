<?php
declare(strict_types=1);

namespace App\Core;

final class RolePermissions
{
    public const STAFF_ROLES = [
        'super_admin' => 'Super Admin',
        'admin'       => 'Administrator',
        'manager'     => 'Store Manager',
        'support'     => 'Support Specialist',
    ];

    public const MODULES = [
        'dashboard'  => 'Overview & Analytics',
        'products'   => 'Products Catalog',
        'categories' => 'Categories & Navigation',
        'orders'     => 'Orders & Fulfillment',
        'customers'  => 'Customer Accounts',
        'staff'      => 'Staff & Permissions',
        'settings'   => 'Store Settings',
    ];

    public const ROLE_DEFAULTS = [
        'super_admin' => ['dashboard', 'products', 'categories', 'orders', 'customers', 'staff', 'settings'],
        'admin'       => ['dashboard', 'products', 'categories', 'orders', 'customers', 'staff', 'settings'],
        'manager'     => ['dashboard', 'products', 'categories', 'orders', 'customers'],
        'support'     => ['dashboard', 'orders', 'customers'],
    ];

    public static function isValidStaffRole(string $role): bool
    {
        return array_key_exists($role, self::STAFF_ROLES);
    }

    public static function roleLabel(string $staffRole): string
    {
        return self::STAFF_ROLES[$staffRole] ?? 'Administrator';
    }

    /**
     * @param array<int, string>|null $rawPermissions
     * @return array<int, string>
     */
    public static function normalizePermissions(string $staffRole, ?array $rawPermissions = null): array
    {
        if (!self::isValidStaffRole($staffRole)) {
            $staffRole = 'super_admin';
        }

        if ($staffRole === 'super_admin') {
            return array_keys(self::MODULES);
        }

        if ($rawPermissions === null) {
            return self::ROLE_DEFAULTS[$staffRole] ?? ['dashboard'];
        }

        $allowed = array_keys(self::MODULES);
        $clean = [];
        foreach ($rawPermissions as $perm) {
            $p = strtolower(trim((string)$perm));
            if (in_array($p, $allowed, true) && !in_array($p, $clean, true)) {
                $clean[] = $p;
            }
        }

        if (!in_array('dashboard', $clean, true)) {
            array_unshift($clean, 'dashboard');
        }

        return $clean;
    }

    public static function requiredPermissionForPath(string $path): ?string
    {
        if (str_starts_with($path, '/admin/products')) {
            return 'products';
        }
        if (str_starts_with($path, '/admin/categories')) {
            return 'categories';
        }
        if (str_starts_with($path, '/admin/orders')) {
            return 'orders';
        }
        if (str_starts_with($path, '/admin/customers')) {
            return 'customers';
        }
        if (str_starts_with($path, '/admin/staff')) {
            return 'staff';
        }
        if (str_starts_with($path, '/admin/settings')) {
            return 'settings';
        }
        if (str_starts_with($path, '/admin/users')) {
            return 'customers';
        }
        if ($path === '/admin' || $path === '/admin/') {
            return 'dashboard';
        }
        return null;
    }
}
