<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (current_auth()) {
    redirect_by_role(current_role());
}

header('Location: ' . frontend_url('login.php'));
exit;

