<?php
/**
 * Admin: make someone a creator (they get their own school and the Studio) without them applying first.
 * Used to bring back the creators from before the campuses, and to invite new ones. The person needs an account;
 * if they have none yet, share the sign-up link and come back.
 */
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/data.php';
$user = require_role(['ADMIN']);

$result = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = post('action');
    $email = strtolower(trim(post('email')));
    $target = $email !== '' ? db_one('SELECT id, name, email, role FROM users WHERE email = ?', [$email]) : null;
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $result = ['error', 'Enter a valid email address.'];
    } elseif (!$target) {
        $result = ['error', 'There is no account with ' . $email . ' yet. Ask them to sign up at ' . base_url('signup.php') . ' first, then invite them again.'];
    } elseif ($action === 'remove') {
        if ($target['role'] !== 'CREATOR') {
            $result = ['error', $target['name'] . ' is not a creator.'];
        } else {
            db_run("UPDATE users SET role = 'LEARNER' WHERE id = ?", [$target['id']]);
            log_admin_action((int) $user['id'], $user['name'], 'creator.removed', 'User', $target['name']);
            $result = ['success', $target['name'] . ' is a learner again. Their school and courses stay in the database; make them a creator again to reopen it.'];
        }
    } elseif ($target['role'] === 'ADMIN') {
        $result = ['error', $target['name'] . ' is an admin. Admins can already open the Studio.'];
    } elseif ($target['role'] === 'CREATOR') {
        $result = ['error', $target['name'] . ' is already a creator.'];
    } else {
        db_run("UPDATE users SET role = 'CREATOR' WHERE id = ?", [$target['id']]);
        db_run("UPDATE creator_applications SET status = 'APPROVED', reviewed_at = NOW() WHERE user_id = ? AND status = 'PENDING'", [$target['id']]);
        log_admin_action((int) $user['id'], $user['name'], 'creator.invited', 'User', $target['name']);
        try { send_creator_application_approved_email($target['email'], $target['name']); } catch (Throwable $e) { error_log('[invite-creator] email failed: ' . $e->getMessage()); }
        $result = ['success', $target['name'] . ' is now a creator. They can open the Studio from their dashboard, name their school and add courses.'];
    }
}

$creators = db_all("SELECT id, name, email, school_name, created_at FROM users WHERE role = 'CREATOR' ORDER BY name LIMIT 200");

$pageTitle = 'Invite creator — Obin Academy';
require __DIR__ . '/../../includes/dashboard_header.php';
?>
<div class="dash-page-head">
  <div>
    <h1 class="h2">Invite a creator</h1>
    <p class="muted" style="margin-top:6px;">A creator runs their own school: their own page, their own courses, paid straight to Obin Academy and shared out (the platform keeps <?= (int) round(PLATFORM_FEE_RATE * 100) ?>%).</p>
  </div>
  <a class="btn btn-outline" href="<?= e(base_url('dashboard/admin/creators.php')) ?>">All creators</a>
</div>

<?php if ($result): ?><div class="alert alert-<?= $result[0] === 'success' ? 'success' : 'error' ?>" style="margin-top:16px;"><?= e($result[1]) ?></div><?php endif; ?>

<div class="card card-pad" style="margin-top:20px; max-width:640px;">
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="invite">
    <div class="field">
      <label for="ic-email">Their account email</label>
      <input id="ic-email" name="email" type="email" required placeholder="name@example.com" autocomplete="off">
    </div>
    <button type="submit" class="btn btn-primary">Make creator</button>
  </form>
  <p class="muted small" style="margin-top:14px;">They need an account already. If they have none, send them to <b><?= e(base_url('signup.php')) ?></b> first. They get an email telling them their school is open.</p>
</div>

<h3 class="dash-section-label" style="margin-top:36px;">Current creators (<?= count($creators) ?>)</h3>
<?php if (!$creators): ?>
  <div class="card card-pad" style="margin-top:14px; text-align:center; border-style:dashed;"><p class="muted">No creators yet. Invite the first one above.</p></div>
<?php else: ?>
  <div class="card" style="margin-top:14px; overflow:hidden;">
    <?php foreach ($creators as $c): ?>
      <form method="post" style="display:flex; align-items:center; justify-content:space-between; gap:12px; padding:14px 18px; border-bottom:1px solid var(--border, #e4e8f6); flex-wrap:wrap;" onsubmit="return confirm('Remove creator access from <?= e(addslashes($c['name'])) ?>? Their school and courses are kept.');">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="remove">
        <input type="hidden" name="email" value="<?= e($c['email']) ?>">
        <div style="min-width:0;">
          <b><?= e($c['school_name'] ?: $c['name'] . "'s School") ?></b>
          <div class="muted small"><?= e($c['name']) ?> · <?= e($c['email']) ?></div>
        </div>
        <div class="row gap-2">
          <a class="btn btn-outline btn-sm" href="<?= e(base_url('dashboard/admin/creator.php?id=' . (int) $c['id'])) ?>">View</a>
          <button type="submit" class="btn btn-outline btn-sm">Remove</button>
        </div>
      </form>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/dashboard_footer.php'; ?>
