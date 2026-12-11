<?php
/**
 * Inbox: private one-to-one messages between members (dashboard/inbox.php).
 *
 * Who may message whom (inbox_block_reason): school owners (anyone can write to them), people who follow any school,
 * and, for creators, people who viewed or joined their courses. Anyone can always reply to someone who wrote to them.
 * A member can switch messages off in Settings; people they have never written to then cannot start a conversation.
 * Everything fails quietly while the table is missing (migration/add-inbox.sql not run yet), so the code can deploy first.
 */

const INBOX_MAX_LENGTH = 1500;
const INBOX_PER_HOUR = 30;

function inbox_ready(): bool {
    static $ready = null;
    if ($ready !== null) return $ready;
    try {
        db_one('SELECT 1 FROM direct_messages LIMIT 1');
        db_one('SELECT allow_messages FROM users LIMIT 1');
        return $ready = true;
    } catch (Throwable $e) {
        return $ready = false;
    }
}

function inbox_unread_count(int $userId): int {
    if (!inbox_ready()) return 0;
    try {
        return (int) (db_one('SELECT COUNT(*) AS n FROM direct_messages WHERE recipient_id = ? AND read_at IS NULL', [$userId])['n'] ?? 0);
    } catch (Throwable $e) {
        return 0;
    }
}

/** Null when $from may write to $to, otherwise a plain sentence saying why not. */
function inbox_block_reason(int $from, int $to): ?string {
    if ($from === $to) return "You can't message yourself.";
    $rcpt = db_one('SELECT id, role, allow_messages FROM users WHERE id = ?', [$to]);
    if (!$rcpt) return 'That person could not be found.';

    $theyWroteFirst = (bool) db_one('SELECT 1 AS x FROM direct_messages WHERE sender_id = ? AND recipient_id = ? LIMIT 1', [$to, $from]);
    if ($theyWroteFirst) return null;
    if ((int) $rcpt['allow_messages'] !== 1) return 'This person has turned off messages.';

    if (in_array($rcpt['role'], ['CREATOR', 'ADMIN'], true)) return null;
    if (db_one('SELECT 1 AS x FROM direct_messages WHERE sender_id = ? AND recipient_id = ? LIMIT 1', [$from, $to])) return null;
    if (db_one('SELECT 1 AS x FROM school_follows WHERE learner_id = ? LIMIT 1', [$to])) return null;

    $me = db_one('SELECT role FROM users WHERE id = ?', [$from]);
    if ($me && in_array($me['role'], ['CREATOR', 'ADMIN'], true)) {
        if (db_one('SELECT 1 AS x FROM course_views v JOIN courses c ON c.id = v.course_id WHERE c.creator_id = ? AND v.user_id = ? LIMIT 1', [$from, $to])) return null;
        if (db_one('SELECT 1 AS x FROM enrollments e JOIN courses c ON c.id = e.course_id WHERE c.creator_id = ? AND e.user_id = ? LIMIT 1', [$from, $to])) return null;
    }
    return 'You can message people who follow a school, school owners, and people who viewed or joined your courses.';
}

/** Saves one message. Returns an error sentence, or null when it was sent. */
function inbox_send(int $from, int $to, string $body): ?string {
    if (!inbox_ready()) return 'Messages are not switched on yet.';
    $body = trim(str_replace("\r\n", "\n", $body));
    if ($body === '') return 'Write a message first.';
    if (mb_strlen($body) > INBOX_MAX_LENGTH) return 'Keep it under ' . INBOX_MAX_LENGTH . ' characters.';
    if ($why = inbox_block_reason($from, $to)) return $why;
    if (!rate_limit_take('dm', (string) $from, INBOX_PER_HOUR, 3600)) return "You're sending a lot of messages. Please wait a little and try again.";

    $firstUnread = !db_one('SELECT 1 AS x FROM direct_messages WHERE sender_id = ? AND recipient_id = ? AND read_at IS NULL LIMIT 1', [$from, $to]);
    db_insert('INSERT INTO direct_messages (sender_id, recipient_id, body) VALUES (?, ?, ?)', [$from, $to, $body]);
    if ($firstUnread) inbox_notify_by_email($from, $to, $body);
    return null;
}

/** One short email when a new unread conversation starts, so people hear about messages without a flood of mail. */
function inbox_notify_by_email(int $from, int $to, string $body): void {
    try {
        $r = db_one('SELECT email, name FROM users WHERE id = ?', [$to]);
        $s = db_one('SELECT name, school_name FROM users WHERE id = ?', [$from]);
        if (!$r || !$s || empty($r['email'])) return;
        if (!rate_limit_take('dm-mail', $to . '-' . $from, 1, 6 * 3600)) return;
        $sender = $s['school_name'] ? $s['name'] . ' (' . $s['school_name'] . ')' : $s['name'];
        $snippet = mb_strlen($body) > 160 ? mb_substr($body, 0, 160) . '…' : $body;
        $url = base_url('dashboard/inbox.php?with=' . $from);
        $html = '<div style="font-family:Arial,sans-serif;max-width:520px;margin:0 auto;color:#111">'
            . '<h2 style="margin:0 0 12px">New message from ' . e($sender) . '</h2>'
            . '<p style="background:#faf6f5;border:1px solid #eee6e4;border-radius:12px;padding:14px 16px;line-height:1.55;white-space:pre-line">' . e($snippet) . '</p>'
            . '<p><a href="' . e($url) . '" style="display:inline-block;background:#dc2626;color:#ffffff;font-weight:700;text-decoration:none;padding:12px 22px;border-radius:999px">Open your inbox</a></p>'
            . '<p style="color:#777;font-size:12px">You can turn messages off any time in Settings on Obin Academy.</p></div>';
        resend_send($r['email'], 'New message from ' . $s['name'] . ' on Obin Academy', $html);
    } catch (Throwable $e) {
        // A failed notification email must never stop a message being delivered.
    }
}

/** One row per person you have written to or heard from, newest first, with the last message and your unread count. */
function inbox_conversations(int $userId): array {
    if (!inbox_ready()) return [];
    return db_all(
        "SELECT p.partner_id, u.name, u.avatar_url, u.role, u.school_name,
                m.body AS last_body, m.created_at AS last_at, m.sender_id AS last_sender,
                (SELECT COUNT(*) FROM direct_messages x WHERE x.sender_id = p.partner_id AND x.recipient_id = ? AND x.read_at IS NULL) AS unread
         FROM (SELECT IF(sender_id = ?, recipient_id, sender_id) AS partner_id, MAX(id) AS last_id
               FROM direct_messages WHERE sender_id = ? OR recipient_id = ? GROUP BY partner_id) p
         JOIN direct_messages m ON m.id = p.last_id
         JOIN users u ON u.id = p.partner_id
         ORDER BY p.last_id DESC",
        [$userId, $userId, $userId, $userId]
    );
}

function inbox_thread(int $userId, int $otherId, int $limit = 200): array {
    if (!inbox_ready()) return [];
    $rows = db_all(
        'SELECT id, sender_id, body, created_at FROM direct_messages
         WHERE (sender_id = ? AND recipient_id = ?) OR (sender_id = ? AND recipient_id = ?)
         ORDER BY id DESC LIMIT ' . (int) $limit,
        [$userId, $otherId, $otherId, $userId]
    );
    return array_reverse($rows);
}

function inbox_mark_read(int $userId, int $otherId): void {
    if (!inbox_ready()) return;
    try { db_run('UPDATE direct_messages SET read_at = NOW() WHERE recipient_id = ? AND sender_id = ? AND read_at IS NULL', [$userId, $otherId]); } catch (Throwable $e) {}
}
