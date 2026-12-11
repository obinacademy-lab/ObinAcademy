<?php
/**
 * Admin outreach: one-tap follow-ups to leads.
 *
 * WhatsApp has no bulk API on this platform, so a "WhatsApp" action opens the admin's own WhatsApp with the
 * message already written (wa.me link) and records that it was done. Email is sent through Resend. Both are
 * logged (migration/add-outreach-log.sql) so the next admin can see who has already been contacted; the log
 * is written inside try/catch so everything still works before that migration has been run.
 */
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/email.php';
require_once __DIR__ . '/leads.php';

/** Ready-made lead messages. {name} is the lead's first name, {link} a page to send them to. */
function lead_message_templates(): array {
    return [
        'welcome' => [
            'label' => 'Welcome',
            'subject' => 'Welcome to Obin Academy',
            'text' => "Hi {name}, this is Obin Academy. Thanks for signing up with us.\n\nWhich skill would you like to learn? Tell me and I will point you to the right school.\n\nBrowse the schools: {link}",
        ],
        'follow_up' => [
            'label' => 'Follow-up',
            'subject' => 'Can we help you get started?',
            'text' => "Hi {name}, just checking in from Obin Academy.\n\nIs anything stopping you from getting started? If you are stuck on payment or choosing a course, reply here and we will sort it out with you.\n\nSchools: {link}",
        ],
        'campuses' => [
            'label' => 'Recommend schools',
            'subject' => 'Which school is right for you?',
            'text' => "Hi {name}, Obin Academy is where creators run their own schools and sell courses you can learn at your own pace, paid with mobile money.\n\n{link}",
        ],
    ];
}

function lead_first_name(array $lead): string {
    return trim(explode(' ', trim((string) $lead['name']))[0] ?? '') ?: 'there';
}

function lead_message_default_for(array $lead): string {
    return 'welcome';
}

function lead_message_link(array $lead, string $template): string {
    return base_url('courses/index.php');
}

function lead_message_render(string $text, array $lead, string $template): string {
    return strtr($text, ['{name}' => lead_first_name($lead), '{link}' => lead_message_link($lead, $template)]);
}

/** Records that an admin reached out, and moves a still-NEW lead to CONTACTED. Never throws. */
function log_lead_contact(int $leadId, int $adminId, string $channel, string $template): void {
    try {
        db_run('INSERT INTO lead_contacts (lead_id, admin_id, channel, template) VALUES (?, ?, ?, ?)', [$leadId, $adminId, $channel, $template]);
    } catch (Throwable $e) {
        error_log('[outreach] lead_contacts not written: ' . $e->getMessage());
    }
    db_run("UPDATE leads SET status = 'CONTACTED' WHERE id = ? AND status = 'NEW'", [$leadId]);
}

/** Newest first. Empty when the log table doesn't exist yet. */
function get_lead_contacts(int $leadId, int $limit = 20): array {
    try {
        return db_all(
            'SELECT lc.*, u.name AS admin_name FROM lead_contacts lc LEFT JOIN users u ON u.id = lc.admin_id WHERE lc.lead_id = ? ORDER BY lc.created_at DESC, lc.id DESC LIMIT ' . (int) $limit,
            [$leadId]
        );
    } catch (Throwable $e) {
        return [];
    }
}

/**
 * $copyTo is the admin who is sending: they get a copy in their own inbox (so it can be found in Gmail, since the
 * message leaves from the platform address, not from their mailbox) and replies are routed to them.
 */
function send_lead_message_email(array $lead, string $subject, string $bodyText, ?string $copyTo = null): bool {
    $unsubscribeUrl = base_url('unsubscribe.php?token=' . unsubscribe_token((int) $lead['id']));
    $body = nl2br(e($bodyText));
    $unsub = e($unsubscribeUrl);
    return resend_send($lead['email'], $subject, <<<HTML
        <div style="font-family: sans-serif; max-width: 480px; margin: 0 auto; line-height: 1.55; color: #16181a;">
          <p>{$body}</p>
          <p style="color: #5b6670; font-size: 12px; margin-top: 28px;">
            You are getting this because you signed up on Obin Academy.
            <a href="{$unsub}" style="color: #5b6670;">Unsubscribe from marketing emails</a>.
          </p>
        </div>
        HTML, $copyTo ? ['bcc' => $copyTo, 'reply_to' => $copyTo] : []);
}

// ---------------------------------------------------------------- failed / stuck payments

/** Reminders were for failed campus payments; campuses are gone, so there is nobody to remind. */
function payment_reminder_target(array $p): ?array {
    return null;
}

function payment_reminder_whatsapp_text(array $target): string {
    $first = trim(explode(' ', trim((string) $target['name']))[0] ?? '') ?: 'there';
    return "Hi {$first}, this is Obin Academy. Your payment for the {$target['title']} did not go through, and nothing was charged.\n\n"
        . "You can try again here: {$target['url']}\n\nIf it keeps failing, reply here and we will help you finish.";
}

/** The email version of the same reminder. */
function send_payment_reminder_email(array $target, float $amount, array $opts = []): bool {
    $first = e(trim(explode(' ', trim((string) $target['name']))[0] ?? '') ?: 'there');
    $title = e($target['title']);
    $url = e($target['url']);
    $amountLabel = e(format_money($amount));
    return resend_send($target['email'], 'Finish joining the ' . $target['title'], <<<HTML
        <div style="font-family: sans-serif; max-width: 480px; margin: 0 auto; line-height: 1.55; color: #16181a;">
          <h2 style="color: #111111;">Hi {$first}, your payment didn't go through</h2>
          <p>You started joining the <strong>{$title}</strong> ({$amountLabel}), but the mobile money payment wasn't completed. This usually means the prompt timed out, the PIN was wrong, or there wasn't enough balance at that moment. Nothing was charged.</p>
          <p style="margin-top: 20px;"><a href="{$url}" style="display: inline-block; background: #06241b; color: #fff; padding: 12px 22px; border-radius: 8px; text-decoration: none; font-weight: 600;">Try again</a></p>
          <p style="color: #5b6670; font-size: 13px; margin-top: 20px;">If it keeps failing, reply to this email and we will help you finish.</p>
        </div>
        HTML, $opts);
}

function log_payment_reminder(int $paymentId, int $adminId, string $channel): void {
    try {
        db_run('INSERT INTO payment_reminders (payment_id, admin_id, channel) VALUES (?, ?, ?)', [$paymentId, $adminId, $channel]);
    } catch (Throwable $e) {
        error_log('[outreach] payment_reminders not written: ' . $e->getMessage());
    }
}

/** @return array<int, array{n:int,last:string}> keyed by payment id */
function get_payment_reminder_summary(array $paymentIds): array {
    $paymentIds = array_values(array_unique(array_map('intval', $paymentIds)));
    if (!$paymentIds) return [];
    try {
        $in = implode(',', array_fill(0, count($paymentIds), '?'));
        $rows = db_all("SELECT payment_id, COUNT(*) AS n, MAX(created_at) AS last FROM payment_reminders WHERE payment_id IN ($in) GROUP BY payment_id", $paymentIds);
    } catch (Throwable $e) {
        return [];
    }
    $out = [];
    foreach ($rows as $r) $out[(int) $r['payment_id']] = ['n' => (int) $r['n'], 'last' => $r['last']];
    return $out;
}
