<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

logout_current_user();
flash_message('success', 'You have been signed out.');

header('Location: ' . frontend_url('login.php'));
exit;

