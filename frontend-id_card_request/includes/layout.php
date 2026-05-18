<?php

declare(strict_types=1);

function html_escape(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function portal_status_label(string $status): string
{
    return ucwords(str_replace('_', ' ', $status));
}

function portal_status_class(string $status): string
{
    return 'status-pill status-pill--' . str_replace('_', '-', $status);
}

function portal_page_title(string $role, string $page): string
{
    $titles = [
        'student-overview' => 'Student Account',
        'student-apply' => 'Apply For Replacement ID Card',
        'student-detail' => 'Application Details',
        'student-payment' => 'Make Payment',
        'student-receipt' => 'Payment History',
        'student-pickup' => 'Pickup & Acknowledgement',
        'review-dashboard' => 'Application Review Dashboard',
        'production-queue' => 'Card Production Queue',
        'out-of-scope' => 'Out Of Scope',
    ];

    return $titles[$page] ?? ($role === 'student' ? 'Student Account' : 'Administration');
}

function portal_breadcrumbs(string $role, string $page): array
{
    $base = [['label' => 'Home', 'url' => frontend_url('studentdashboard.php')]];

    return match ($role) {
        'student_affairs' => array_merge($base, [['label' => 'Student Affairs', 'url' => frontend_url('administration.php', ['page' => 'review-dashboard'])], ['label' => portal_page_title($role, $page), 'url' => null]]),
        'csis' => array_merge($base, [['label' => 'CSIS', 'url' => frontend_url('administration.php', ['page' => 'production-queue'])], ['label' => portal_page_title($role, $page), 'url' => null]]),
        default => array_merge($base, [['label' => 'Student Account', 'url' => frontend_url('administration.php', ['page' => 'student-overview'])], ['label' => portal_page_title($role, $page), 'url' => null]]),
    };
}

function role_menu(string $role, string $activePage): array
{
    return match ($role) {
        'student_affairs' => [
            ['label' => 'My Profile', 'url' => frontend_url('administration.php', ['page' => 'out-of-scope', 'feature' => 'profile']), 'active' => false],
            ['label' => 'Review Dashboard', 'url' => frontend_url('administration.php', ['page' => 'review-dashboard']), 'active' => $activePage === 'review-dashboard'],
            ['label' => 'Reports', 'url' => frontend_url('administration.php', ['page' => 'out-of-scope', 'feature' => 'reports']), 'active' => false],
        ],
        'csis' => [
            ['label' => 'My Profile', 'url' => frontend_url('administration.php', ['page' => 'out-of-scope', 'feature' => 'profile']), 'active' => false],
            ['label' => 'Production Queue', 'url' => frontend_url('administration.php', ['page' => 'production-queue']), 'active' => $activePage === 'production-queue'],
            ['label' => 'Printers', 'url' => frontend_url('administration.php', ['page' => 'out-of-scope', 'feature' => 'printers']), 'active' => false],
            ['label' => 'Reports', 'url' => frontend_url('administration.php', ['page' => 'out-of-scope', 'feature' => 'reports']), 'active' => false],
        ],
        default => [
            ['label' => 'My Profile', 'url' => frontend_url('administration.php', ['page' => 'out-of-scope', 'feature' => 'profile']), 'active' => false],
            ['label' => 'ID Card Request', 'url' => frontend_url('administration.php', ['page' => 'student-overview']), 'active' => in_array($activePage, ['student-overview', 'student-apply', 'student-detail', 'student-pickup'], true)],
            [
                'label' => 'Payment',
                'url' => frontend_url('administration.php', ['page' => 'student-payment']),
                'active' => in_array($activePage, ['student-payment', 'student-receipt'], true),
                'children' => [
                    ['label' => 'Make Payments', 'url' => frontend_url('administration.php', ['page' => 'student-payment']), 'active' => $activePage === 'student-payment'],
                    ['label' => 'Receipt', 'url' => frontend_url('administration.php', ['page' => 'student-receipt']), 'active' => $activePage === 'student-receipt'],
                ],
            ],
            ['label' => 'Report', 'url' => frontend_url('administration.php', ['page' => 'out-of-scope', 'feature' => 'report']), 'active' => false],
        ],
    };
}

function dashboard_tiles(string $role): array
{
    if ($role === 'student_affairs') {
        return [
            ['label' => 'review dashboard', 'icon' => 'review', 'url' => frontend_url('administration.php', ['page' => 'review-dashboard'])],
            ['label' => 'student account', 'icon' => 'account', 'url' => frontend_url('administration.php', ['page' => 'out-of-scope', 'feature' => 'student-account'])],
            ['label' => 'reporting', 'icon' => 'reports', 'url' => frontend_url('administration.php', ['page' => 'out-of-scope', 'feature' => 'reporting'])],
        ];
    }

    if ($role === 'csis') {
        return [
            ['label' => 'production queue', 'icon' => 'print', 'url' => frontend_url('administration.php', ['page' => 'production-queue'])],
            ['label' => 'printer management', 'icon' => 'printer', 'url' => frontend_url('administration.php', ['page' => 'out-of-scope', 'feature' => 'printer-management'])],
            ['label' => 'pickup log', 'icon' => 'pickup', 'url' => frontend_url('administration.php', ['page' => 'production-queue'])],
        ];
    }

    return [
        ['label' => 'student account', 'icon' => 'account', 'url' => frontend_url('administration.php', ['page' => 'student-overview'])],
        ['label' => 'academic planning', 'icon' => 'setup', 'url' => frontend_url('administration.php', ['page' => 'out-of-scope', 'feature' => 'academic-planning'])],
        ['label' => 'resumption', 'icon' => 'resumption', 'url' => frontend_url('administration.php', ['page' => 'out-of-scope', 'feature' => 'resumption'])],
        ['label' => 'student affairs', 'icon' => 'affairs', 'url' => frontend_url('administration.php', ['page' => 'student-overview'])],
        ['label' => 'attendance', 'icon' => 'attendance', 'url' => frontend_url('administration.php', ['page' => 'out-of-scope', 'feature' => 'attendance'])],
        ['label' => 'exam conduct', 'icon' => 'exam', 'url' => frontend_url('administration.php', ['page' => 'out-of-scope', 'feature' => 'exam-conduct'])],
        ['label' => 'result processing', 'icon' => 'result', 'url' => frontend_url('administration.php', ['page' => 'out-of-scope', 'feature' => 'result-processing'])],
        ['label' => 'course control', 'icon' => 'course', 'url' => frontend_url('administration.php', ['page' => 'out-of-scope', 'feature' => 'course-control'])],
    ];
}

function render_document_start(string $title, string $bodyClass = 'portal-body'): void
{
    $flash = pull_flash();
    $auth = current_auth();
    $profile = $auth['profile'] ?? [];
    $role = (string) ($auth['role'] ?? '');

    echo '<!doctype html><html lang="en"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . html_escape($title) . ' | ' . html_escape(PORTAL_NAME) . '</title>';
    echo '<link rel="stylesheet" href="' . html_escape(frontend_url('assets/css/portal.css')) . '">';
    echo '<style>
        .photo-modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.9); align-items: center; justify-content: center; }
        .photo-modal img { max-width: 90%; max-height: 90%; border: 5px solid #fff; border-radius: 8px; }
        .photo-modal .close-modal { position: absolute; top: 20px; right: 30px; color: #fff; font-size: 40px; cursor: pointer; font-weight: bold; }
    </style>';
    echo '<meta name="api-base" content="' . html_escape(backend_api_base()) . '">';
    echo '<meta name="portal-token" content="' . html_escape((string) ($auth['token'] ?? '')) . '">';
    echo '<meta name="portal-role" content="' . html_escape($role) . '">';
    echo '<meta name="portal-profile" content="' . html_escape((string) json_encode($profile)) . '">';
    echo '</head><body class="' . html_escape($bodyClass) . '">';

    if ($flash) {
        echo '<div class="flash flash--' . html_escape($flash['type']) . '">';
        echo '<span>' . html_escape($flash['message']) . '</span>';
        echo '</div>';
    }
}

function render_document_end(): void
{
    echo '<script src="' . html_escape(frontend_url('assets/js/app.js')) . '"></script>';
    echo '</body></html>';
}

function render_logo_block(): void
{
    echo '<div class="portal-logo">';
    echo '<div class="portal-logo__seal">CU</div>';
    echo '<div class="portal-logo__text">';
    echo '<div class="portal-logo__name">COVENANT</div>';
    echo '<div class="portal-logo__sub">UNIVERSITY</div>';
    echo '</div>';
    echo '</div>';
}

function render_sidebar(array $profile, string $role, string $activePage): void
{
    echo '<aside class="portal-sidebar">';
    render_logo_block();
    echo '<div class="portal-user-card">';
    echo '<div class="portal-user-photo">User Image</div>';
    echo '<div class="portal-user-name">' . html_escape($profile['menu_name'] ?? $profile['display_name'] ?? 'Portal User') . '</div>';

    if ($role === 'student') {
        echo '<div class="portal-user-meta">' . html_escape($profile['matric_number'] ?? 'Pending ID') . '</div>';
        echo '<div class="portal-user-meta">Entry Year: ' . html_escape($profile['entry_year'] ?? 'N/A') . '</div>';
        echo '<div class="portal-user-meta">Program - ' . html_escape($profile['programme_name'] ?? 'Pending programme') . '</div>';
    } else {
        echo '<div class="portal-user-meta">Hello, ' . html_escape($profile['short_name'] ?? 'USER') . '</div>';
        echo '<div class="portal-user-meta">' . html_escape($profile['department_name'] ?? ($profile['role_name'] ?? 'Staff')) . '</div>';
    }

    echo '</div>';
    echo '<nav class="portal-menu">';

    foreach (role_menu($role, $activePage) as $item) {
        $class = 'portal-menu__item';

        if (!empty($item['active'])) {
            $class .= ' is-active';
        }

        echo '<div class="' . html_escape($class) . '">';
        echo '<a href="' . html_escape($item['url']) . '">' . html_escape($item['label']) . '</a>';

        if (!empty($item['children'])) {
            echo '<div class="portal-menu__children">';

            foreach ($item['children'] as $child) {
                $childClass = 'portal-menu__child' . (!empty($child['active']) ? ' is-active' : '');
                echo '<a class="' . html_escape($childClass) . '" href="' . html_escape($child['url']) . '">' . html_escape($child['label']) . '</a>';
            }

            echo '</div>';
        }

        echo '</div>';
    }

    echo '</nav>';
    echo '</aside>';
}

function render_topbar(array $profile, string $role, string $page): void
{
    echo '<div class="portal-header-strip"></div>';
    echo '<div class="portal-toolbar">';
    echo '<div class="portal-toolbar__menu">&#9776;</div>';
    echo '<div class="portal-toolbar__crumbs">';
    echo '<span class="portal-toolbar__user">' . html_escape($profile['short_name'] ?? 'USER') . '</span>';

    $crumbs = portal_breadcrumbs($role, $page);

    foreach ($crumbs as $index => $crumb) {
        echo '<span class="portal-toolbar__sep">' . ($index === 0 ? '' : '/') . '</span>';

        if (!empty($crumb['url'])) {
            echo '<a href="' . html_escape($crumb['url']) . '">' . html_escape($crumb['label']) . '</a>';
        } else {
            echo '<span>' . html_escape($crumb['label']) . '</span>';
        }
    }

    echo '</div>';
    echo '</div>';
}

function render_portal_shell_start(string $role, string $page, string $title, array $profile): void
{
    render_document_start($title);
    echo '<div class="portal-app">';
    render_sidebar($profile, $role, $page);
    echo '<main class="portal-main">';
    render_topbar($profile, $role, $page);
    echo '<div class="portal-content">';
}

function render_portal_shell_end(): void
{
    echo '</div>';
    echo '</main>';
    echo '</div>';
    render_document_end();
}

function render_notification_panel(array $notifications): void
{
    echo '<section class="module-card" data-notifications-panel>';
    echo '<div class="module-card__header">Notifications <button id="clear-notifications" class="ghost-button" style="padding: 2px 8px; font-size: 11px; float: right;">Clear All</button></div>';

    if ($notifications === []) {
        echo '<div class="empty-state" data-notifications-empty>No portal notifications at the moment.</div>';
    } else {
        echo '<div class="notification-list" data-notifications-list>';

        foreach (array_slice($notifications, 0, 4) as $notification) {
            echo '<div class="notification-item">';
            echo '<div class="notification-item__title">' . html_escape($notification['subject'] ?? 'Portal update') . '</div>';
            echo '<div class="notification-item__body">' . html_escape($notification['body'] ?? '') . '</div>';
            echo '<div class="notification-item__time">' . html_escape(format_portal_datetime($notification['created_at'] ?? '')) . '</div>';
            echo '</div>';
        }

        echo '</div>';
    }

    echo '</section>';
}

function render_status_pill(string $status): void
{
    echo '<span class="' . html_escape(portal_status_class($status)) . '">' . html_escape(portal_status_label($status)) . '</span>';
}

function format_portal_datetime(?string $dateTime): string
{
    if (!$dateTime) {
        return 'Pending';
    }

    $timestamp = strtotime($dateTime);

    return $timestamp ? date('d-M-Y g:i a', $timestamp) : 'Pending';
}

function format_portal_date(?string $dateValue): string
{
    if (!$dateValue) {
        return 'Pending';
    }

    $timestamp = strtotime($dateValue);

    return $timestamp ? date('d-M-Y', $timestamp) : 'Pending';
}

function format_portal_currency($amount): string
{
    return number_format((float) $amount, 2);
}

