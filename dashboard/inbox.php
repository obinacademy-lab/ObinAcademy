<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/inbox.php';
$user = require_login();
$uid = (int) $user['id'];
$ready = inbox_ready();

$with = (int) query_param('with');
$to = (int) query_param('to');
$other = $with ?: $to;
$error = null;

if ($ready && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $toId = (int) post('to');
    $error = inbox_send($uid, $toId, (string) post('body'));
    if (!$error) redirect('/dashboard/inbox.php?with=' . $toId . '#end');
    $other = $toId;
}

$partner = $other ? db_one('SELECT id, name, avatar_url, role, school_name, headline FROM users WHERE id = ?', [$other]) : null;
if ($other && !$partner) { flash_set('error', 'That person could not be found.'); redirect('/dashboard/inbox.php'); }
if ($partner && (int) $partner['id'] === $uid) redirect('/dashboard/inbox.php');

$thread = $partner ? inbox_thread($uid, (int) $partner['id']) : [];
$blockReason = $partner ? inbox_block_reason($uid, (int) $partner['id']) : null;
if ($partner) inbox_mark_read($uid, (int) $partner['id']);
$convos = inbox_conversations($uid);
if ($partner && !$thread && $blockReason && !$error) $error = $blockReason;

$initial = fn(string $n) => e(mb_strtoupper(mb_substr($n, 0, 1)));
$partnerLabel = $partner ? ($partner['school_name'] ?: $partner['name']) : '';

$pageTitle = 'Inbox — Obin Academy';
$pageCss = ['assets/css/inbox.css'];
require __DIR__ . '/../includes/dashboard_header.php';
?>
<div class="ib reveal">
  <?php if (!$ready): ?>
    <div class="ib-empty"><b>Messages are almost ready</b><p>Inbox is being switched on. Please check back shortly.</p></div>
  <?php else: ?>
  <div class="ib-wrap<?= $partner ? ' has-thread' : '' ?>">
    <aside class="ib-list">
      <div class="ib-list-h"><h1>Inbox</h1><span><?= count($convos) ?> conversation<?= count($convos) === 1 ? '' : 's' ?></span></div>
      <?php if (!$convos): ?>
        <div class="ib-none"><b>No messages yet</b><p>Open a school's followers page, or a course viewer in your Studio, and press Message to start a conversation.</p></div>
      <?php endif; ?>
      <?php foreach ($convos as $c): $active = $partner && (int) $partner['id'] === (int) $c['partner_id']; ?>
        <a class="ib-row<?= $active ? ' is-active' : '' ?><?= (int) $c['unread'] > 0 ? ' is-unread' : '' ?>" href="<?= e(base_url('dashboard/inbox.php?with=' . (int) $c['partner_id'])) ?>">
          <span class="ib-av"><?php if ($c['avatar_url']): ?><img src="<?= e(asset_src($c['avatar_url'])) ?>" alt=""><?php else: ?><?= $initial($c['name']) ?><?php endif; ?></span>
          <span class="ib-meta">
            <span class="ib-top"><b><?= e($c['school_name'] ?: $c['name']) ?></b><time><?= e(time_ago($c['last_at'])) ?></time></span>
            <span class="ib-snip"><?= (int) $c['last_sender'] === $uid ? 'You: ' : '' ?><?= e(mb_strimwidth(str_replace("\n", ' ', $c['last_body']), 0, 70, '…')) ?></span>
          </span>
          <?php if ((int) $c['unread'] > 0): ?><i class="ib-dot"><?= (int) $c['unread'] ?></i><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </aside>

    <section class="ib-chat">
      <?php if (!$partner): ?>
        <div class="ib-empty"><b>Select a conversation</b><p>Pick someone from the list, or start a new message from a school's followers page.</p></div>
      <?php else: ?>
        <header class="ib-chat-h">
          <a class="ib-back" href="<?= e(base_url('dashboard/inbox.php')) ?>" aria-label="Back to all conversations">&larr;</a>
          <span class="ib-av"><?php if ($partner['avatar_url']): ?><img src="<?= e(asset_src($partner['avatar_url'])) ?>" alt=""><?php else: ?><?= $initial($partnerLabel) ?><?php endif; ?></span>
          <span class="ib-who"><b><?= e($partner['name']) ?></b><small><?= in_array($partner['role'], ['CREATOR', 'ADMIN'], true) ? e($partnerLabel) . ' · School owner' : 'Member' ?></small></span>
          <?php if (in_array($partner['role'], ['CREATOR', 'ADMIN'], true)): ?><a class="ib-visit" href="<?= e(base_url('profile.php?id=' . (int) $partner['id'])) ?>">View school</a><?php endif; ?>
        </header>

        <div class="ib-msgs" id="ibMsgs">
          <?php if (!$thread): ?><p class="ib-hint">Say hello. Your message goes straight to <?= e($partner['name']) ?>'s inbox.</p><?php endif; ?>
          <?php foreach ($thread as $m): $mine = (int) $m['sender_id'] === $uid; ?>
            <div class="ib-msg <?= $mine ? 'me' : 'them' ?>"><p><?= nl2br(e($m['body'])) ?></p><time><?= e(time_ago($m['created_at'])) ?></time></div>
          <?php endforeach; ?>
          <span id="end"></span>
        </div>

        <?php if ($error): ?><div class="ib-err"><?= e($error) ?></div><?php endif; ?>
        <?php if (!$blockReason): ?>
          <form class="ib-form" method="post" action="<?= e(base_url('dashboard/inbox.php?with=' . (int) $partner['id'])) ?>">
            <?= csrf_field() ?><input type="hidden" name="to" value="<?= (int) $partner['id'] ?>">
            <textarea name="body" rows="1" maxlength="<?= INBOX_MAX_LENGTH ?>" placeholder="Write a message…" required autofocus></textarea>
            <button type="submit">Send</button>
          </form>
        <?php endif; ?>
      <?php endif; ?>
    </section>
  </div>
  <?php endif; ?>
</div>
<script>
(function () {
  var box = document.getElementById('ibMsgs'); if (box) box.scrollTop = box.scrollHeight;
  var ta = document.querySelector('.ib-form textarea');
  if (ta) {
    var fit = function () { ta.style.height = 'auto'; ta.style.height = Math.min(ta.scrollHeight, 140) + 'px'; };
    ta.addEventListener('input', fit); fit();
    ta.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey && window.innerWidth > 800) { e.preventDefault(); ta.form.requestSubmit(); } });
  }
})();
</script>
<?php require __DIR__ . '/../includes/dashboard_footer.php'; ?>
