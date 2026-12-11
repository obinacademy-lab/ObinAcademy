<?php
/**
 * Settings, for every account (learners, creators and admins): a dark identity console with the
 * profile card and how complete the profile is; below, the profile form (photo with a live preview,
 * name, headline, phone), the password change and the dashboard colour.
 *
 * Styles: assets/css/admin-campuses.css (console) + assets/css/settings.css. Photo preview and
 * password checks: assets/js/settings.js.
 */
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/storage.php';
$user = require_login();
$isProf = false;
$isCreator = in_array($user['role'], ['CREATOR', 'ADMIN'], true);

$errors = [];
$pwErrors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('formName') === 'theme') {
    csrf_verify();
    $theme = post('dashboardThemeColor');
    if (isset(DASHBOARD_THEMES[$theme])) {
        db_run('UPDATE users SET dashboard_theme_color=? WHERE id=?', [$theme, $user['id']]);
        flash_set('success', 'Dashboard theme updated.');
    }
    redirect('/dashboard/settings.php#look');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('formName') === 'password') {
    csrf_verify();
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    if (!empty($user['password_hash']) && !verify_password($current, $user['password_hash'])) $pwErrors[] = 'Your current password is not right.';
    if (strlen($new) < 8) $pwErrors[] = 'The new password must be at least 8 characters.';
    elseif ($new !== $confirm) $pwErrors[] = 'The two new passwords do not match.';
    elseif (!empty($user['password_hash']) && verify_password($new, $user['password_hash'])) $pwErrors[] = 'Choose a password different from your current one.';
    if (!$pwErrors) {
        db_run('UPDATE users SET password_hash = ? WHERE id = ?', [hash_password($new), $user['id']]);
        session_regenerate_id(true);
        flash_set('success', 'Your password has been changed.');
        redirect('/dashboard/settings.php#security');
    }
}

if (false) {
    csrf_verify();
    $schoolName = trim(post('schoolName'));
    if (mb_strlen($schoolName) > 120) $schoolName = mb_substr($schoolName, 0, 120);
    $coverUrl = null;
    if (!empty($_FILES['schoolCover']['name'])) {
        try {
            $coverUrl = save_upload($_FILES['schoolCover'], 'thumbnails');
        } catch (Throwable $e) {
            $errors[] = $e->getMessage();
        }
    }
    if (!$errors) {
        $params = [$schoolName ?: null];
        if ($coverUrl) $params[] = $coverUrl;
        $params[] = $user['id'];
        db_run('UPDATE users SET school_name=?' . ($coverUrl ? ', school_cover_url=?' : '') . ' WHERE id=?', $params);
        flash_set('success', 'Your school has been updated.');
        redirect('/dashboard/settings.php#school');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('formName') === 'privacy') {
    csrf_verify();
    try {
        db_run('UPDATE users SET allow_messages=?, contact_visible_to_creators=? WHERE id=?', [post('allowMessages') === '1' ? 1 : 0, post('contactVisible') === '1' ? 1 : 0, $user['id']]);
        flash_set('success', 'Your privacy settings have been saved.');
    } catch (Throwable $e) {
        flash_set('error', 'Privacy settings are not available yet. Please try again shortly.');
    }
    redirect('/dashboard/settings.php#privacy');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !in_array(post('formName'), ['theme', 'password', 'sound', 'school', 'privacy'], true)) {
    csrf_verify();
    $name = trim(post('name'));
    $phone = trim(post('phone'));
    $headline = trim(post('headline'));

    if (strlen($name) < 1) $errors[] = 'Name is required.';
    if ($phone !== '' && !preg_match('/^[0-9+\s-]{9,}$/', $phone)) $errors[] = 'Enter a valid phone number.';

    $schoolName = $isCreator ? mb_substr(trim(post('schoolName')), 0, 120) : '';
    $coverUrl = null;
    if (!$errors && $isCreator && !empty($_FILES['schoolCover']['name'])) {
        try {
            $coverUrl = save_upload($_FILES['schoolCover'], 'thumbnails');
        } catch (Throwable $e) {
            $errors[] = $e->getMessage();
        }
    }

    $avatarUrl = null;
    if (!$errors && !empty($_FILES['avatar']['name'])) {
        try {
            $avatarUrl = save_upload($_FILES['avatar'], 'thumbnails');
        } catch (Throwable $e) {
            $errors[] = $e->getMessage();
        }
    }

    if (!$errors) {
        $params = [$name, $phone ?: null, $headline ?: null];
        if ($avatarUrl) $params[] = $avatarUrl;
        $params[] = $user['id'];
        db_run('UPDATE users SET name=?, phone=?, headline=?' . ($avatarUrl ? ', avatar_url=?' : '') . ' WHERE id=?', $params);
        if ($isCreator) {
            $sp = [$schoolName ?: null];
            if ($coverUrl) $sp[] = $coverUrl;
            $sp[] = $user['id'];
            db_run('UPDATE users SET school_name=?' . ($coverUrl ? ', school_cover_url=?' : '') . ' WHERE id=?', $sp);
        }
        flash_set('success', 'Your settings have been saved.');
        redirect('/dashboard/settings.php');
    }
}

// What the form shows: what was just typed when saving failed, otherwise what is stored.
$val = fn(string $k) => $_SERVER['REQUEST_METHOD'] === 'POST' && $errors ? post($k) : (string) ($user[$k] ?? '');
$initials = mb_strtoupper(implode('', array_map(fn($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', trim($user['name'])) ?: [''], 0, 2)))) ?: '?';
$roleLabel = $isProf ? 'Professor' : (['ADMIN' => 'Admin', 'LEARNER' => 'Member', 'CREATOR' => 'Member'][$user['role']] ?? ucfirst(strtolower($user['role'])));
$checks = [
    ['Your name', trim($user['name']) !== ''],
    ['Profile photo', !empty($user['avatar_url'])],
    ['Phone number', !empty($user['phone'])],
    ['Headline', !empty($user['headline'])],
    ['Password set', !empty($user['password_hash'])],
];
$done = count(array_filter(array_column($checks, 1)));
$pct = (int) round($done / count($checks) * 100);
$currentTheme = dashboard_theme_for_user($user);

$pageTitle = 'Settings — Obin Academy';
$dashClass = 'dash-ov';
$pageCss = ['assets/css/admin-overview.css', 'assets/css/admin-campuses.css', 'assets/css/settings.css'];
require __DIR__ . '/../includes/dashboard_header.php';
?>
<div class="ov acx se" data-se>
  <div class="acx-head acx-slam" style="--i:0">
    <div><h1>Settings</h1><p>Your profile, your password and how your dashboard looks.</p></div>
  </div>

  <section class="lc-console se-console acx-slam" style="--i:1">
    <span class="lc-glow" aria-hidden="true"></span>
    <div class="se-id">
      <span class="lc-eyebrow"><i></i><?= e($roleLabel) ?> account</span>
      <div class="se-card">
        <span class="se-photo" data-photo-mirror><?php if (!empty($user['avatar_url'])): ?><img src="<?= e(asset_src($user['avatar_url'])) ?>" alt=""><?php else: ?><b><?= e($initials) ?></b><?php endif; ?></span>
        <div>
          <h2><?= e($user['name']) ?></h2>
          <p><?= e($user['headline'] ?: 'Add a headline so people know what you do') ?></p>
        </div>
      </div>
      <div class="lc-stats">
        <div><span>Email</span><b class="se-small" title="<?= e($user['email']) ?>"><?= e($user['email']) ?></b></div>
        <div><span>Phone</span><b class="se-small"><?= e($user['phone'] ?: 'Not added') ?></b></div>
        <div><span>Member since</span><b class="se-small"><?= e(date('j M Y', strtotime($user['created_at']))) ?></b></div>
        <div><span>Dashboard colour</span><b class="se-small"><i class="se-dot" style="--sw:<?= e(DASHBOARD_THEMES[$currentTheme]['swatch']) ?>"></i><?= e(DASHBOARD_THEMES[$currentTheme]['label']) ?></b></div>
      </div>
    </div>
    <div>
      <div class="lc-rx-h"><b>Profile strength</b><span><?= $done ?> of <?= count($checks) ?> done</span></div>
      <div class="se-meter">
        <div class="se-ring" style="--p:<?= $pct ?>"><b><span data-scramble="<?= $pct ?>"><?= $pct ?></span><em>%</em></b><small>complete</small></div>
        <ul class="se-checks">
          <?php foreach ($checks as $k => [$label, $ok]): ?>
            <li class="<?= $ok ? 'ok' : '' ?>" style="--k:<?= $k ?>"><i aria-hidden="true"><?= $ok ? '<svg viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg>' : '' ?></i><?= e($label) ?><span><?= $ok ? 'Done' : 'Missing' ?></span></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <p class="se-why"><?= $pct === 100 ? 'Your profile is complete. Learners and creators see your photo and headline.' : 'A photo and headline help learners and creators know who you are in campus communities. Your phone number is used for renewal reminders and as your Mobile Money number.' ?></p>
    </div>
  </section>

  <div class="se-cols">
    <section class="acx-sec acx-slam" style="--i:2" id="profile">
      <div class="se-h"><div><h2>Profile</h2><p>How you appear across Obin Academy.</p></div></div>
      <?php if ($errors): ?><div class="se-alert"><?= e(implode(' ', $errors)) ?></div><?php endif; ?>
      <form method="post" enctype="multipart/form-data" class="se-form" data-profile>
        <?= csrf_field() ?><input type="hidden" name="formName" value="profile">
        <div class="se-upload">
          <span class="se-photo lg" data-photo><?php if (!empty($user['avatar_url'])): ?><img src="<?= e(asset_src($user['avatar_url'])) ?>" alt=""><?php else: ?><b><?= e($initials) ?></b><?php endif; ?></span>
          <div>
            <b>Profile photo</b>
            <small>A clear photo of your face works best. PNG, JPG or WebP, up to <?= e(format_max_size(UPLOAD_MAX_BYTES['thumbnails'])) ?>.</small>
            <label class="se-btn ghost sm" for="avatar"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 16V4M7 9l5-5 5 5M4 16v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/></svg><span data-photo-label><?= !empty($user['avatar_url']) ? 'Change photo' : 'Upload a photo' ?></span></label>
            <input id="avatar" name="avatar" type="file" accept="image/png,image/jpeg,image/webp,image/gif" class="se-file" data-photo-input>
          </div>
        </div>
        <?php if ($isCreator): ?>
        <div class="se-upload" id="school" style="grid-template-columns:1fr">
          <div style="width:100%">
            <b>School banner</b>
            <small>The wide picture visitors see for your school, on your school page and in the schools list. About 1600 × 500 works best. PNG, JPG or WebP, up to <?= e(format_max_size(UPLOAD_MAX_BYTES['thumbnails'])) ?>.</small>
            <span data-banner-box style="display:block;width:100%;aspect-ratio:16/5;border-radius:14px;overflow:hidden;background:linear-gradient(120deg,#dc2626,#2a1fff 55%,#070b24);margin:8px 0">
              <?php if (!empty($user['school_cover_url'])): ?><img src="<?= e(asset_src($user['school_cover_url'])) ?>" alt="" style="width:100%;height:100%;object-fit:cover;display:block"><?php endif; ?>
            </span>
            <label class="se-btn ghost sm" for="schoolCover"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 16V4M7 9l5-5 5 5M4 16v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/></svg><span data-banner-label><?= !empty($user['school_cover_url']) ? 'Change banner' : 'Upload banner' ?></span></label>
            <input id="schoolCover" name="schoolCover" type="file" accept="image/png,image/jpeg,image/webp,image/gif" class="se-file" data-banner-input>
          </div>
        </div>
        <label for="schoolName" style="display:block">School name<input id="schoolName" name="schoolName" type="text" maxlength="120" placeholder="e.g. <?= e($user['name']) ?>'s School" value="<?= e($user['school_name'] ?? '') ?>"><small class="hint">Leave blank to use your own name.</small></label>
        <script>
          (() => {
            const input = document.querySelector('[data-banner-input]'), box = document.querySelector('[data-banner-box]'), label = document.querySelector('[data-banner-label]');
            if (!input || !box) return;
            input.addEventListener('change', () => {
              const f = input.files && input.files[0];
              if (!f) return;
              let img = box.querySelector('img');
              if (!img) { img = document.createElement('img'); img.style.cssText = 'width:100%;height:100%;object-fit:cover;display:block'; box.appendChild(img); }
              img.src = URL.createObjectURL(f);
              if (label) label.textContent = 'Change banner';
            });
          })();
        </script>
        <?php endif; ?>
        <div class="se-grid">
          <label for="name">Full name<input id="name" name="name" type="text" required maxlength="120" value="<?= e($val('name')) ?>"></label>
          <label for="headline"><span>Headline <small>optional</small></span><input id="headline" name="headline" type="text" maxlength="160" placeholder="e.g. Aspiring trader | Small business owner" value="<?= e($val('headline')) ?>"></label>
          <label for="phone">Phone number<input id="phone" name="phone" type="tel" placeholder="e.g. 0772 123 456" value="<?= e($val('phone')) ?>"><small class="hint">For renewal reminders and as your default Mobile Money number.</small></label>
          <label>Email<span class="se-locked"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg><?= e($user['email']) ?></span><small class="hint">Your sign-in email. Contact us to change it.</small></label>
        </div>
        <div class="se-actions"><button type="submit" class="se-btn lime">Save changes <span>→</span></button></div>
      </form>
    </section>

    <div class="se-side">
      <?php
        $pv = ['allow_messages' => 1, 'contact_visible_to_creators' => 1];
        try { $pv = db_one('SELECT allow_messages, contact_visible_to_creators FROM users WHERE id = ?', [$user['id']]) ?: $pv; } catch (Throwable $e) { $pv = null; }
      ?>
      <?php if ($pv !== null): ?>
      <section class="acx-sec acx-slam" style="--i:2" id="privacy">
        <div class="se-h"><div><h2>Privacy</h2><p>Choose who can reach you on Obin Academy.</p></div></div>
        <form method="post" class="se-form">
          <?= csrf_field() ?><input type="hidden" name="formName" value="privacy">
          <label style="display:flex;gap:12px;align-items:flex-start;cursor:pointer"><input type="checkbox" name="allowMessages" value="1" <?= (int) $pv['allow_messages'] === 1 ? 'checked' : '' ?> style="margin-top:4px"><span><b>Allow messages</b><small class="hint" style="display:block">School owners and other members can send you messages in your Inbox.</small></span></label>
          <label style="display:flex;gap:12px;align-items:flex-start;cursor:pointer"><input type="checkbox" name="contactVisible" value="1" <?= (int) $pv['contact_visible_to_creators'] === 1 ? 'checked' : '' ?> style="margin-top:4px"><span><b>Show my contact details to creators</b><small class="hint" style="display:block">When you view or join a course, its creator can see your name, WhatsApp number and email.</small></span></label>
          <div class="se-actions"><button type="submit" class="se-btn">Save privacy</button></div>
        </form>
      </section>
      <?php endif; ?>
      <section class="acx-sec acx-slam" style="--i:3" id="security">
        <div class="se-h"><div><h2>Password</h2><p><?= !empty($user['password_hash']) ? 'Change the password you sign in with.' : 'Set a password to sign in with your email.' ?></p></div></div>
        <?php if ($pwErrors): ?><div class="se-alert"><?= e(implode(' ', $pwErrors)) ?></div><?php endif; ?>
        <form method="post" class="se-form" data-password>
          <?= csrf_field() ?><input type="hidden" name="formName" value="password">
          <input type="text" name="username" value="<?= e($user['email']) ?>" autocomplete="username" hidden>
          <?php if (!empty($user['password_hash'])): ?>
            <label for="current_password">Current password<span class="se-pw"><input id="current_password" name="current_password" type="password" required autocomplete="current-password"><button type="button" data-reveal aria-label="Show password">Show</button></span></label>
          <?php endif; ?>
          <label for="new_password">New password<span class="se-pw"><input id="new_password" name="new_password" type="password" required minlength="8" autocomplete="new-password" data-new><button type="button" data-reveal aria-label="Show password">Show</button></span></label>
          <div class="se-strength" data-strength><i></i><i></i><i></i><i></i><span>At least 8 characters</span></div>
          <label for="confirm_password">Repeat new password<span class="se-pw"><input id="confirm_password" name="confirm_password" type="password" required minlength="8" autocomplete="new-password" data-confirm-pw><button type="button" data-reveal aria-label="Show password">Show</button></span></label>
          <div class="se-actions"><button type="submit" class="se-btn">Change password</button><a class="se-link" href="<?= e(base_url('forgot-password.php')) ?>">Forgot it?</a></div>
        </form>
      </section>

      <?php if (!$isProf): ?>
      <section class="acx-sec acx-slam" style="--i:5" id="look">
        <div class="se-h"><div><h2>Dashboard colour</h2><p>The colour of your sidebar. It changes as soon as you pick one.</p></div></div>
        <form method="post" id="theme-form" class="se-themes">
          <?= csrf_field() ?>
          <input type="hidden" name="formName" value="theme">
          <input type="hidden" name="dashboardThemeColor" id="theme-input" value="<?= e($currentTheme) ?>">
          <?php foreach (DASHBOARD_THEMES as $key => $theme): ?>
            <button type="button" class="se-theme <?= $currentTheme === $key ? 'on' : '' ?>" data-theme-key="<?= e($key) ?>" style="--sw: <?= e($theme['swatch']) ?>;" aria-pressed="<?= $currentTheme === $key ? 'true' : 'false' ?>">
              <span class="se-mini" aria-hidden="true"><i></i><em></em><em></em><em></em></span>
              <span class="se-theme-name"><?= e($theme['label']) ?></span>
            </button>
          <?php endforeach; ?>
        </form>
      </section>
      <?php endif; ?>
    </div>
  </div>
</div>
<script src="<?= e(versioned_asset('assets/js/settings.js')) ?>" defer></script>
<?php require __DIR__ . '/../includes/dashboard_footer.php'; ?>
