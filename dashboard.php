<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_login();

// Each kind of account has its own dashboard: admins, school creators (they sell courses) and learners.
if ($user['role'] === 'ADMIN') redirect('/dashboard/admin/index.php');
if ($user['role'] === 'CREATOR') redirect('/dashboard/creator/index.php');
redirect('/dashboard/learner/index.php');
