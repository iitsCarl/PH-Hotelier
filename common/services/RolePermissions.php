<?php

namespace DevCarl\Common\Services;

use PDO;

/**
 * Customizable role-based permissions covering every PH Hotelier feature
 * (zero database migrations — stored in pm_option scope "admin",
 * key "role_permissions.<role>").
 *
 * Priority order:
 *  1. Administrators always keep full access (cannot lock themselves out).
 *  2. Per-user override (UserPermissions) when explicitly set.
 *  3. Saved role override (RolePermissions) when configured by an admin.
 *  4. Built-in hospitality least-privilege defaults (roleDefaults()).
 */
final class RolePermissions
{
    public const SCOPE = 'admin';

    /** @var array<string,array<string,bool>|null> */
    private static $cache = [];

    private static function key(string $role): string
    {
        return 'role_permissions.' . preg_replace('/[^a-z0-9_]/', '', strtolower($role));
    }

    /**
     * Metadata for each configurable staff role (excluding administrator).
     *
     * @return array<string,array{label:string,description:string,dot:string}>
     */
    public static function roleMeta(array $activeAdminRoles): array
    {
        $defs = [
            'manager' => [
                'label' => 'Manager',
                'description' => 'Full hotel operations, bookings, rates, room blocking, revenue reports, and content management.',
                'dot' => '#10b981',
            ],
            'receptionist' => [
                'label' => 'Receptionist',
                'description' => 'Front desk check-ins, walk-ins, QR passes, planning, transfers, folios, and read-only room lookup.',
                'dot' => '#3b82f6',
            ],
            'housekeeping' => [
                'label' => 'Housekeeping',
                'description' => 'Room turnaround board and to-do checklists only. Guest personal details stay hidden.',
                'dot' => '#f59e0b',
            ],
            'editor' => [
                'label' => 'Editor',
                'description' => 'Website pages, articles, media library, rooms, and activity content — no guest bookings or PII.',
                'dot' => '#8b5cf6',
            ],
            'hotel' => [
                'label' => 'Property Owner',
                'description' => 'Manages their own assigned property, rooms, rates, bookings, reviews, and reports.',
                'dot' => '#06b6d4',
            ],
        ];
        $out = [];
        foreach ($defs as $role => $meta) {
            if (in_array($role, $activeAdminRoles, true)) {
                $out[$role] = $meta;
            }
        }
        return $out;
    }

    /**
     * Full categorized catalog of every customizable permission in PH Hotelier.
     *
     * @return array<int,array{id:string,title:string,icon:string,groups:array<int,array{id:string,title:string,items:array<int,array{key:string,label:string,module?:string,action?:string}>}>}>
     */
    public static function catalog(): array
    {
        return [
            [
                'id' => 'operations',
                'title' => 'Bookings & Front Desk',
                'icon' => 'calendar-check',
                'groups' => [
                    [
                        'id' => 'bk_manage',
                        'title' => 'Reservation Management',
                        'items' => [
                            ['key' => 'booking.list', 'label' => 'View bookings list', 'module' => 'booking', 'action' => 'view'],
                            ['key' => 'booking.detail', 'label' => 'View booking details & guest info', 'module' => 'booking', 'action' => 'view'],
                            ['key' => 'booking.create', 'label' => 'Create walk-in booking', 'module' => 'booking', 'action' => 'edit'],
                            ['key' => 'booking.edit', 'label' => 'Edit bookings & cancel/archive', 'module' => 'booking', 'action' => 'edit'],
                        ],
                    ],
                    [
                        'id' => 'bk_desk',
                        'title' => 'Front Desk & QR Pass',
                        'items' => [
                            ['key' => 'booking.frontdesk', 'label' => 'Front Desk board', 'module' => 'booking', 'action' => 'view'],
                            ['key' => 'booking.checkin', 'label' => 'Check-in / Check-out / No-Show', 'module' => 'booking', 'action' => 'edit'],
                            ['key' => 'booking.qr_scan', 'label' => 'Scan QR check-in pass', 'module' => 'booking', 'action' => 'view'],
                        ],
                    ],
                    [
                        'id' => 'bk_stay_ops',
                        'title' => 'Transfers, Extensions & Folio',
                        'items' => [
                            ['key' => 'booking.transfer', 'label' => 'Mid-stay room transfer', 'module' => 'booking', 'action' => 'edit'],
                            ['key' => 'booking.extend', 'label' => 'Extend stay nights', 'module' => 'booking', 'action' => 'edit'],
                            ['key' => 'booking.folio', 'label' => 'Guest folio, charges & OR receipt', 'module' => 'booking', 'action' => 'view'],
                        ],
                    ],
                    [
                        'id' => 'bk_planning',
                        'title' => 'Planning & Room Blocks',
                        'items' => [
                            ['key' => 'booking.planning', 'label' => 'View 60-day planning grid', 'module' => 'booking', 'action' => 'view'],
                            ['key' => 'booking.move_unit', 'label' => 'Drag-and-drop move room unit', 'module' => 'booking', 'action' => 'edit'],
                            ['key' => 'booking.room_block', 'label' => 'Block / unblock dates (cleaning, maintenance)'],
                        ],
                    ],
                ],
            ],
            [
                'id' => 'housekeeping',
                'title' => 'Housekeeping & Guest Privacy',
                'icon' => 'broom',
                'groups' => [
                    [
                        'id' => 'hk_board',
                        'title' => 'Room Turnaround Board',
                        'items' => [
                            ['key' => 'hk.board', 'label' => 'View Housekeeping Board'],
                            ['key' => 'hk.update', 'label' => 'Update status, assignee & notes'],
                            ['key' => 'hk.todos', 'label' => 'Complete cleaning to-do checklists'],
                        ],
                    ],
                    [
                        'id' => 'hk_privacy',
                        'title' => 'Privacy Controls',
                        'items' => [
                            ['key' => 'hk.guest_names', 'label' => 'Show guest names & booking refs on Housekeeping Board'],
                        ],
                    ],
                ],
            ],
            [
                'id' => 'finance',
                'title' => 'Finance, Reports & Promotions',
                'icon' => 'chart-line',
                'groups' => [
                    [
                        'id' => 'fin_reports',
                        'title' => 'Revenue & Analytics',
                        'items' => [
                            ['key' => 'finance.reports', 'label' => 'View Revenue Reports (ADR / RevPAR / Occupancy)'],
                            ['key' => 'finance.export_csv', 'label' => 'Export reports to CSV'],
                        ],
                    ],
                    [
                        'id' => 'fin_pricing',
                        'title' => 'Coupons, Taxes & Currencies',
                        'items' => [
                            ['key' => 'coupon.manage', 'label' => 'Manage promo coupons', 'module' => 'coupon', 'action' => 'all'],
                            ['key' => 'tax.manage', 'label' => 'Manage taxes & fees', 'module' => 'tax', 'action' => 'all'],
                            ['key' => 'exchange_rate.manage', 'label' => 'Manage exchange rates', 'module' => 'exchange_rate', 'action' => 'all'],
                        ],
                    ],
                ],
            ],
            [
                'id' => 'catalogue',
                'title' => 'Rooms, Rates & Catalogue',
                'icon' => 'hotel',
                'groups' => [
                    [
                        'id' => 'cat_property',
                        'title' => 'Properties & Rooms',
                        'items' => [
                            ['key' => 'hotel.view', 'label' => 'View properties / hotel info', 'module' => 'hotel', 'action' => 'view'],
                            ['key' => 'hotel.edit', 'label' => 'Edit properties & policies', 'module' => 'hotel', 'action' => 'edit'],
                            ['key' => 'room.view', 'label' => 'View room types', 'module' => 'room', 'action' => 'view'],
                            ['key' => 'room.edit', 'label' => 'Add / edit rooms & photos', 'module' => 'room', 'action' => 'edit'],
                        ],
                    ],
                    [
                        'id' => 'cat_rates',
                        'title' => 'Rates & Seasonal Pricing',
                        'items' => [
                            ['key' => 'rate.view', 'label' => 'View rate calendar', 'module' => 'rate', 'action' => 'view'],
                            ['key' => 'rate.edit', 'label' => 'Edit nightly & seasonal holiday rates', 'module' => 'rate', 'action' => 'edit'],
                            ['key' => 'rate_plan.manage', 'label' => 'Manage rate plans', 'module' => 'rate_plan', 'action' => 'all'],
                        ],
                    ],
                    [
                        'id' => 'cat_extras',
                        'title' => 'Services & Facilities',
                        'items' => [
                            ['key' => 'service.view', 'label' => 'View extra services', 'module' => 'service', 'action' => 'view'],
                            ['key' => 'service.edit', 'label' => 'Manage extra services', 'module' => 'service', 'action' => 'all'],
                            ['key' => 'facility.manage', 'label' => 'Manage room & hotel facilities', 'module' => 'facility', 'action' => 'edit'],
                        ],
                    ],
                    [
                        'id' => 'cat_activities',
                        'title' => 'Activities & Sessions',
                        'items' => [
                            ['key' => 'hotel_activity.view', 'label' => 'View activities & sessions', 'module' => 'hotel_activity', 'action' => 'view'],
                            ['key' => 'hotel_activity.edit', 'label' => 'Create / edit activities & sessions', 'module' => 'hotel_activity', 'action' => 'edit'],
                            ['key' => 'hotel_activity.publish', 'label' => 'Publish / unpublish activities & sessions', 'module' => 'hotel_activity_session', 'action' => 'publish'],
                        ],
                    ],
                ],
            ],
            [
                'id' => 'inbox',
                'title' => 'Guests, Requests & Reviews',
                'icon' => 'envelope',
                'groups' => [
                    [
                        'id' => 'inbox_req',
                        'title' => 'Availability & Reviews',
                        'items' => [
                            ['key' => 'availability_request.manage', 'label' => 'Handle requests when full', 'module' => 'availability_request', 'action' => 'edit'],
                            ['key' => 'hotel_review.manage', 'label' => 'Moderate & reply to guest reviews', 'module' => 'hotel_review', 'action' => 'edit'],
                        ],
                    ],
                    [
                        'id' => 'inbox_msg',
                        'title' => 'Messages & Comments',
                        'items' => [
                            ['key' => 'message.manage', 'label' => 'Contact form messages', 'module' => 'message', 'action' => 'edit'],
                            ['key' => 'comment.manage', 'label' => 'Article comments', 'module' => 'comment', 'action' => 'edit'],
                        ],
                    ],
                ],
            ],
            [
                'id' => 'content',
                'title' => 'Website & Content',
                'icon' => 'layer-group',
                'groups' => [
                    [
                        'id' => 'cnt_pages',
                        'title' => 'Pages, Articles & Slides',
                        'items' => [
                            ['key' => 'page.manage', 'label' => 'Pages & menus', 'module' => 'page', 'action' => 'edit'],
                            ['key' => 'article.manage', 'label' => 'Blog articles & tags', 'module' => 'article', 'action' => 'edit'],
                            ['key' => 'slide.manage', 'label' => 'Homepage slides', 'module' => 'slide', 'action' => 'all'],
                            ['key' => 'media.manage', 'label' => 'Media library & uploads', 'module' => 'media', 'action' => 'upload'],
                        ],
                    ],
                    [
                        'id' => 'cnt_cms',
                        'title' => 'Templates & Widgets',
                        'items' => [
                            ['key' => 'widget.manage', 'label' => 'Widgets & popups', 'module' => 'widget', 'action' => 'edit'],
                            ['key' => 'form.manage', 'label' => 'Custom forms', 'module' => 'form', 'action' => 'all'],
                            ['key' => 'text.manage', 'label' => 'Texts & email templates', 'module' => 'text', 'action' => 'edit'],
                        ],
                    ],
                ],
            ],
            [
                'id' => 'system',
                'title' => 'System & Access Control',
                'icon' => 'cog',
                'groups' => [
                    [
                        'id' => 'sys_core',
                        'title' => 'Localization & Global Config',
                        'items' => [
                            ['key' => 'lang.manage', 'label' => 'Languages', 'module' => 'lang', 'action' => 'all'],
                            ['key' => 'currency.manage', 'label' => 'Currencies', 'module' => 'currency', 'action' => 'all'],
                            ['key' => 'location.manage', 'label' => 'Locations & socials', 'module' => 'location', 'action' => 'all'],
                        ],
                    ],
                    [
                        'id' => 'sys_admin',
                        'title' => 'Users, Security & Admin',
                        'items' => [
                            ['key' => 'user.manage', 'label' => 'Manage users & role permissions', 'module' => 'user', 'action' => 'all'],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * Flat list of all valid permission keys.
     *
     * @return string[]
     */
    public static function allKeys(): array
    {
        $keys = [];
        foreach (self::catalog() as $cat) {
            foreach ($cat['groups'] as $grp) {
                foreach ($grp['items'] as $item) {
                    $keys[] = $item['key'];
                }
            }
        }
        return $keys;
    }

    /**
     * Hospitality least-privilege defaults for each role.
     *
     * @return array<string,bool>
     */
    public static function roleDefaults(string $role): array
    {
        $all = self::allKeys();
        $map = array_fill_keys($all, false);
        $grant = static function (array &$m, array $list): void {
            foreach ($list as $k) {
                if (array_key_exists($k, $m)) {
                    $m[$k] = true;
                }
            }
        };

        switch (strtolower($role)) {
            case 'administrator':
                return array_fill_keys($all, true);

            case 'manager':
                $grant($map, array_filter($all, static function (string $k): bool {
                    return !in_array($k, ['user.manage', 'lang.manage', 'currency.manage', 'location.manage', 'exchange_rate.manage'], true);
                }));
                break;

            case 'receptionist':
                $grant($map, [
                    'booking.list', 'booking.detail', 'booking.create', 'booking.edit',
                    'booking.frontdesk', 'booking.checkin', 'booking.qr_scan',
                    'booking.transfer', 'booking.extend', 'booking.folio',
                    'booking.planning', 'booking.move_unit',
                    'hk.board', 'hk.update', 'hk.todos', 'hk.guest_names',
                    'hotel.view', 'room.view', 'rate.view', 'service.view', 'hotel_activity.view',
                    'availability_request.manage',
                ]);
                break;

            case 'housekeeping':
                $grant($map, [
                    'hk.board', 'hk.update', 'hk.todos',
                ]);
                break;

            case 'editor':
                $grant($map, [
                    'hotel.view', 'hotel.edit', 'room.view', 'room.edit',
                    'facility.manage', 'hotel_activity.view', 'hotel_activity.edit',
                    'page.manage', 'article.manage', 'media.manage',
                ]);
                break;

            case 'hotel':
                $grant($map, [
                    'booking.list', 'booking.detail', 'booking.create', 'booking.edit',
                    'booking.frontdesk', 'booking.checkin', 'booking.qr_scan',
                    'booking.transfer', 'booking.extend', 'booking.folio',
                    'booking.planning', 'booking.move_unit',
                    'hk.board', 'hk.update', 'hk.todos', 'hk.guest_names',
                    'finance.reports', 'finance.export_csv',
                    'coupon.manage', 'tax.manage',
                    'hotel.view', 'hotel.edit', 'room.view', 'room.edit',
                    'rate.view', 'rate.edit', 'rate_plan.manage',
                    'service.view', 'service.edit',
                    'hotel_activity.view', 'hotel_activity.edit', 'hotel_activity.publish',
                    'availability_request.manage', 'hotel_review.manage',
                ]);
                break;
        }

        return $map;
    }

    /**
     * Load effective permission map for a role (saved override merged over defaults).
     *
     * @param PDO|false $db
     * @return array<string,bool>
     */
    public static function get($db, string $role): array
    {
        $role = strtolower(trim($role));
        if ($role === 'administrator') {
            return array_fill_keys(self::allKeys(), true);
        }
        $defaults = self::roleDefaults($role);
        if (!$db instanceof PDO || $role === '') {
            return $defaults;
        }
        if (array_key_exists($role, self::$cache) && self::$cache[$role] !== null) {
            return self::$cache[$role];
        }
        try {
            $raw = (new OptionStore($db))->get(self::SCOPE, self::key($role), null);
        } catch (\Throwable $e) {
            $raw = null;
        }
        if (!is_array($raw)) {
            self::$cache[$role] = $defaults;
            return $defaults;
        }
        $merged = $defaults;
        foreach (self::allKeys() as $k) {
            if (array_key_exists($k, $raw)) {
                $merged[$k] = !empty($raw[$k]);
            }
        }
        self::$cache[$role] = $merged;
        return $merged;
    }

    /**
     * Check whether a saved custom override exists for the role.
     *
     * @param PDO|false $db
     */
    public static function hasOverride($db, string $role): bool
    {
        if (!$db instanceof PDO) {
            return false;
        }
        $raw = (new OptionStore($db))->get(self::SCOPE, self::key($role), null);
        return is_array($raw);
    }

    /**
     * Save customized role permission toggles.
     *
     * @param PDO|false $db
     * @param string[] $enabledKeys
     */
    public static function save($db, string $role, array $enabledKeys): bool
    {
        $role = strtolower(trim($role));
        if (!$db instanceof PDO || $role === '' || $role === 'administrator') {
            return false;
        }
        $enabledSet = array_flip(array_map('strval', $enabledKeys));
        $clean = [];
        foreach (self::allKeys() as $k) {
            $clean[$k] = isset($enabledSet[$k]);
        }
        unset(self::$cache[$role]);
        return (new OptionStore($db))->set(self::SCOPE, self::key($role), $clean);
    }

    /**
     * Reset a role back to its built-in defaults.
     *
     * @param PDO|false $db
     */
    public static function reset($db, string $role): bool
    {
        $role = strtolower(trim($role));
        if (!$db instanceof PDO || $role === '' || $role === 'administrator') {
            return false;
        }
        unset(self::$cache[$role]);
        return (new OptionStore($db))->delete(self::SCOPE, self::key($role));
    }

    /**
     * Check if the current user (or given user array) is allowed a feature key.
     *
     * @param PDO|false $db
     */
    public static function allows($db, string $featureKey, ?array $user = null): bool
    {
        $u = $user ?? ($_SESSION['user'] ?? null);
        if (!is_array($u)) {
            return false;
        }
        $role = strtolower((string) ($u['type'] ?? ''));
        if ($role === 'administrator') {
            return true;
        }
        // Check per-user override for special keys like room_block first.
        $userId = (int) ($u['id'] ?? 0);
        if ($db instanceof PDO && $userId > 0 && $featureKey === 'booking.room_block') {
            $userOver = UserPermissions::get($db, $userId);
            if (is_array($userOver) && isset($userOver['room_block'])) {
                return in_array('edit', $userOver['room_block'], true) || in_array('add', $userOver['room_block'], true);
            }
        }
        $map = self::get($db, $role);
        return !empty($map[$featureKey]);
    }

    /**
     * Translate saved role toggles into AdminContext module rights when a role
     * override is saved (so toggling modules in Role Permissions enforces everywhere).
     *
     * @param PDO|false $db
     * @param string[]|null $defaultRights
     * @return string[]|null
     */
    public static function moduleRights($db, string $role, string $moduleName, ?array $defaultRights): ?array
    {
        $role = strtolower(trim($role));
        if ($role === 'administrator' || !$db instanceof PDO || !self::hasOverride($db, $role)) {
            return $defaultRights;
        }
        $map = self::get($db, $role);
        $has = static fn(string $k): bool => !empty($map[$k]);

        switch ($moduleName) {
            case 'booking':
                $anyView = $has('booking.list') || $has('booking.detail') || $has('booking.frontdesk') || $has('booking.planning') || $has('hk.board') || $has('finance.reports');
                if (!$anyView) return ['no_access'];
                $anyEdit = $has('booking.create') || $has('booking.edit') || $has('booking.checkin') || $has('booking.transfer') || $has('booking.extend') || $has('booking.move_unit');
                return $anyEdit ? ['view', 'edit'] : ['view'];
            case 'hotel':
                if (!$has('hotel.view') && !$has('hotel.edit')) return ['no_access'];
                return $has('hotel.edit') ? ['all'] : ['view'];
            case 'room':
                if (!$has('room.view') && !$has('room.edit')) return ['no_access'];
                return $has('room.edit') ? ['add', 'edit', 'upload'] : ['view'];
            case 'rate':
                if (!$has('rate.view') && !$has('rate.edit')) return ['no_access'];
                return $has('rate.edit') ? ['all'] : ['view'];
            case 'rate_plan':
                return $has('rate_plan.manage') ? ['all'] : ['no_access'];
            case 'service':
                if (!$has('service.view') && !$has('service.edit')) return ['no_access'];
                return $has('service.edit') ? ['all'] : ['view'];
            case 'facility':
                return $has('facility.manage') ? ['add', 'edit'] : ['no_access'];
            case 'hotel_activity':
                if (!$has('hotel_activity.view') && !$has('hotel_activity.edit')) return ['no_access'];
                if ($has('hotel_activity.edit')) {
                    return $has('hotel_activity.publish') ? ['all'] : ['add', 'edit', 'upload'];
                }
                return ['view'];
            case 'hotel_activity_session':
                if (!$has('hotel_activity.view') && !$has('hotel_activity.edit')) return ['no_access'];
                if ($has('hotel_activity.edit')) {
                    return $has('hotel_activity.publish') ? ['all'] : ['add', 'edit'];
                }
                return ['view'];
            case 'availability_request':
                return $has('availability_request.manage') ? ['view', 'edit'] : ['no_access'];
            case 'hotel_review':
                return $has('hotel_review.manage') ? ['all'] : ['no_access'];
            case 'coupon':
                return $has('coupon.manage') ? ['all'] : ['no_access'];
            case 'tax':
                return $has('tax.manage') ? ['all'] : ['no_access'];
            case 'exchange_rate':
                return $has('exchange_rate.manage') ? ['all'] : ['no_access'];
            case 'message':
                return $has('message.manage') ? ['edit', 'delete', 'publish'] : ['no_access'];
            case 'comment':
                return $has('comment.manage') ? ['edit', 'delete', 'publish'] : ['no_access'];
            case 'page':
            case 'menu':
                return $has('page.manage') ? ['all'] : ['no_access'];
            case 'article':
            case 'tag':
                return $has('article.manage') ? ['add', 'edit', 'upload'] : ['no_access'];
            case 'slide':
                return $has('slide.manage') ? ['all'] : ['no_access'];
            case 'media':
                return $has('media.manage') ? ['all'] : ['no_access'];
            case 'widget':
            case 'popup':
                return $has('widget.manage') ? ['edit'] : ['no_access'];
            case 'form':
                return $has('form.manage') ? ['all'] : ['no_access'];
            case 'text':
            case 'email_content':
                return $has('text.manage') ? ['edit'] : ['no_access'];
            case 'lang':
                return $has('lang.manage') ? ['all'] : ['no_access'];
            case 'currency':
                return $has('currency.manage') ? ['all'] : ['no_access'];
            case 'location':
            case 'social':
                return $has('location.manage') ? ['all'] : ['no_access'];
            case 'user':
                return $has('user.manage') ? ['all'] : ['no_access'];
            default:
                return $defaultRights;
        }
    }
}
