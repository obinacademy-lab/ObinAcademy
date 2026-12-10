<?php
declare(strict_types=1);

// Obin Academy's actual audience/business is Uganda — every timestamp the
// platform stores or displays (logins, enrollments, payments...) needs to
// read in East Africa Time, not whatever timezone the host's PHP defaults
// to (which varies by server and has nothing to do with where users are).
// See also the matching `SET time_zone` on the DB connection in db.php —
// both need to agree, since DATETIME columns store no timezone of their
// own; the same digits mean whatever zone is active when they're written
// and read.
date_default_timezone_set('Africa/Kampala');

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/analytics.php';
require_once __DIR__ . '/affiliates.php';

// The schools-and-courses pages need their tables (migration/restore-schools.sql). Until that has been run, send anyone
// who opens one of those pages to the campuses instead of showing an error.
if (PHP_SAPI !== 'cli' && !schools_ready()
    && preg_match('#^/(courses/|learn\.php|stream\.php|access\.php|profile\.php|bundle\.php|gift\.php|claim-gift\.php|certificate\.php|skills\.php|school-followers\.php|become-creator\.php|dashboard/creator/|dashboard/gifts\.php|dashboard/learner/(courses|following|payment-plans|subscriptions)\.php|dashboard/admin/(creators?|creator-applications|invite-creator|courses|course-review|withdrawals|categories|comments|content-health|payment-plans|shares|affiliate-applications)\.php)#', current_path())) {
    redirect('/campuses.php');
}
