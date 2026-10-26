<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
pcr_logout();
pcr_redirect(pcr_admin_url('login.php'));
