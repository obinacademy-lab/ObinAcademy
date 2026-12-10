<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/professor.php';
$user = require_login();

// Each kind of account has its own dashboard: admins, school creators (they sell courses), campus professors, and learners.
if ($user['role'] === 'ADMIN') redirect('/dashboard/admin/index.php');
if ($user['role'] === 'CREATOR') redirect('/dashboard/creator/index.php');
redirect(is_professor($user) ? '/dashboard/professor/index.php' : '/dashboard/learner/index.php');
