<?php

declare(strict_types=1);

return [
    'title' => 'Activity Log',

    'filters' => [
        'title' => 'Filters',
        'search' => 'Search',
        'search_placeholder' => 'Search by user, description...',
        'user' => 'User',
        'all_users' => 'All Users',
        'search_user' => 'Search User',
        'module' => 'Module',
        'all_modules' => 'All Modules',
        'action' => 'Action',
        'all_actions' => 'All Actions',
        'date_from' => 'Date From',
        'date_to' => 'Date To',
        'select_date' => 'Select date...',
        'clear' => 'Clear Filters',
    ],

    'actions' => [
        'export_csv' => 'Export to CSV',
        'exporting' => 'Exporting...',
    ],

    'table' => [
        'user' => 'User',
        'activity' => 'Activity',
        'action' => 'Action',
        'module' => 'Module',
        'feature' => 'Feature',
        'description' => 'Description',
        'details' => 'Details',
        'ip_address' => 'IP Address',
        'user_agent' => 'User Agent',
        'date' => 'Date & Time',
    ],

    'system' => 'System',
    'no_results' => 'No activity logs found matching your filters.',
    'no_activities' => 'No activity logs found.',
    'showing_results' => 'Showing :count result(s)',
    'per_page' => 'Per Page',

    'messages' => [
        'no_permission' => 'You do not have permission to view activity logs.',
        'exported' => 'Activity log exported successfully.',
    ],

    'labels' => [
        'actions' => [
            'profile.updated' => 'Profile Updated',
            'avatar.updated' => 'Avatar Updated',
            'avatar.deleted' => 'Avatar Removed',
            'email.change_requested' => 'Email Change Requested',
            'email.changed' => 'Email Changed',
            'email.change_cancelled' => 'Email Change Cancelled',
            'password.changed' => 'Password Changed',
            '2fa.enabled' => '2FA Enabled',
            '2fa.disabled' => '2FA Disabled',
            'login' => 'Logged In',
            'logout' => 'Logged Out',
            'login.failed' => 'Failed Login Attempt',
            'user.created' => 'User Created',
            'user.updated' => 'User Updated',
            'user.activated' => 'User Activated',
            'user.deactivated' => 'User Deactivated',
            'user.banned' => 'User Banned',
            'user.unbanned' => 'User Unbanned',
            'user.deleted' => 'User Deleted',
            'user.restored' => 'User Restored',
            'user.permanently_deleted' => 'User Permanently Deleted',
            'role.created' => 'Role Created',
            'role.updated' => 'Role Updated',
            'role.deleted' => 'Role Deleted',
            'role.permissions_updated' => 'Role Permissions Updated',
            'api_user.created' => 'API User Created',
            'api_user.updated' => 'API User Updated',
            'api_user.deleted' => 'API User Deleted',
        ],
        'modules' => [
            'auth' => 'Authentication',
        ],
        'features' => [
            'auth.users' => 'Users',
            'auth.roles' => 'Roles',
            'auth.api_users' => 'API Users',
            'auth.profile' => 'Profile',
            'otp_protection' => 'OTP Protection',
        ],
    ],

    'metadata' => [
        'heading' => 'Change Details',
        'before' => 'Before',
        'after' => 'After',
        'view' => 'View',
        'close' => 'Close',
        'empty' => 'No change details recorded for this activity.',
    ],
];
