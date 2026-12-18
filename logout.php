<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

logout_user();
start_app_session();
set_flash('success', 'You have been logged out.');
redirect('login.php');
