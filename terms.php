<?php
require __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Terms of Service — Obin Academy';
require __DIR__ . '/includes/header.php';
?>
<section class="course-hero">
  <div class="container" style="max-width:680px;">
    <span class="pill">Legal</span>
    <h1 style="margin-top:14px;">Terms of Service</h1>
    <p class="summary" style="margin-top:14px;">Last updated: <?= date('F Y') ?>. Please read these terms carefully before using Obin Academy.</p>
  </div>
</section>

<div class="section">
  <div class="container" style="max-width:760px;">
    <div class="stack gap-4">
      <div>
        <h2 class="h3">1. Acceptance of Terms</h2>
        <p class="muted" style="margin-top:12px; line-height:1.75;">By creating an account or using Obin Academy, you agree to these Terms of Service. If you don't agree, please don't use the platform.</p>
      </div>
      <div>
        <h2 class="h3">2. Accounts</h2>
        <p class="muted" style="margin-top:12px; line-height:1.75;">You're responsible for keeping your login credentials secure and for all activity under your account. You must provide accurate information when signing up.</p>
      </div>
      <div>
        <h2 class="h3">3. Campus Memberships &amp; Payments</h2>
        <p class="muted" style="margin-top:12px; line-height:1.75;">Campus memberships are paid via MTN or Airtel Mobile Money, monthly (30 days of access) or yearly (twelve months of access). Once payment is confirmed, your access opens immediately. Memberships never renew automatically: you are reminded before your access ends and choose whether to pay again. Prices are shown in Ugandan Shillings (UGX) before you pay.</p>
      </div>
      <div>
        <h2 class="h3">4. Campus Content</h2>
        <p class="muted" style="margin-top:12px; line-height:1.75;">Campus lessons, guides and live classes are provided by Obin Academy and its professors for your personal learning. You may not copy, resell or redistribute them.</p>
      </div>
      <div>
        <h2 class="h3">5. Courses &amp; Schools</h2>
        <p class="muted" style="margin-top:12px; line-height:1.75;">Creators run their own schools on Obin Academy and sell their own courses. Courses are paid for instantly with MTN or Airtel Mobile Money. Once payment is confirmed you are enrolled and gain access for the access period stated on the course (or for life, where offered). Prices are set by each creator and shown in Ugandan Shillings (UGX) before you pay. Some creators offer a monthly school subscription or let you pay in instalments; the terms are shown on the course page before you pay.</p>
      </div>
      <div>
        <h2 class="h3">6. Creator Content &amp; Earnings</h2>
        <p class="muted" style="margin-top:12px; line-height:1.75;">Creators keep ownership of the courses they upload and are responsible for their accuracy and quality. Obin Academy takes a <?= (int) round(PLATFORM_FEE_RATE * 100) ?>% platform fee on each sale; the creator keeps the rest, which they can withdraw to mobile money once the minimum of <?= e(format_money((float) MIN_WITHDRAWAL_UGX)) ?> is reached. We review courses before they are published and may remove content that breaks these terms.</p>
      </div>
      <div>
        <h2 class="h3">7. Prohibited Conduct</h2>
        <p class="muted" style="margin-top:12px; line-height:1.75;">You may not upload unlawful, infringing, or harmful content, attempt to circumvent payment or access controls, or share your campus access with people who haven't paid for it.</p>
      </div>
      <div>
        <h2 class="h3">8. Refunds</h2>
        <p class="muted" style="margin-top:12px; line-height:1.75;">Refund requests are reviewed on a case-by-case basis. Contact us within 48 hours of paying if you were charged in error.</p>
      </div>
      <div>
        <h2 class="h3">9. Changes to These Terms</h2>
        <p class="muted" style="margin-top:12px; line-height:1.75;">We may update these terms from time to time. Continued use of Obin Academy after changes means you accept the updated terms.</p>
      </div>
      <div>
        <h2 class="h3">10. Contact</h2>
        <p class="muted" style="margin-top:12px; line-height:1.75;">Questions about these terms? Reach us via the <a href="<?= e(base_url('contact.php')) ?>" style="color:var(--accent); font-weight:600;">Contact page</a> or WhatsApp.</p>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
