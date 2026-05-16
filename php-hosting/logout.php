<?php

require_once __DIR__ . '/includes/bootstrap.php';

logout_admin();
set_flash('success', 'Anda sudah logout.');
redirect(admin_login_path());
