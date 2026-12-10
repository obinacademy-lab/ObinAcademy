<?php
/**
 * The platform shell ("Bright"): the header every page shares , the footer, and the dashboard tab bar.
 * Public pages (header.php / footer.php) and the learner and admin dashboards (dashboard_header.php) all build
 * their chrome from here, so a change to the nav or a link happens in one place. Styles: assets/css/platform.css.
 * Behaviour reuses main.js: [data-site-header] shadow on scroll, [data-nav-toggle] / [data-mobile-menu] for the phone menu.
 */

const PL_WHATSAPP_URL = 'https://wa.me/256775361998';

/** The main navigation: [label, href, paths that count as "on"]. */
function pl_nav_items(): array {
    $items = [
        ['Schools', 'courses/index.php', ['/courses/index.php', '/courses/view.php', '/profile.php', '/bundle.php', '/index.php', '/']],
        ['Open your school', 'become-creator.php', ['/become-creator.php']],
        ['Earn', 'become-affiliate.php', ['/become-affiliate.php']],
        ['About', 'about.php', ['/about.php']],
        ['Contact', 'contact.php', ['/contact.php']],
    ];
    return $items;
}

function pl_logo(): void {
    ?>
    <a class="pl-logo" href="<?= e(base_url('index.php')) ?>">
      <span class="pl-logo-mark"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c0 1.1 2.7 2 6 2s6-.9 6-2v-5"/></svg></span>Obin Academy
    </a>
    <?php
}

/**
 * The top of every page: the sticky header  and the phone menu.
 * $o['bell']     HTML for the notification bell (shown before the account menu)
 * $o['search']   HTML for a search box between the nav and the account area (admin)
 * $o['account']  [[href, label, icon-svg-inner, danger?], ...] links in the account dropdown
 */
function pl_render_head(?array $user, array $o = []): void {
    $path = current_path();
    $nav = pl_nav_items();
    $account = $o['account'] ?? [
        ['dashboard.php', 'Dashboard', '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>', false],
        ['dashboard/settings.php', 'Settings', '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.2 4.2l2.1 2.1M17.7 17.7l2.1 2.1M2 12h3M19 12h3M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1"/>', false],
        ['logout.php', 'Sign Out', '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>', true],
    ];
    ?>
  <?php $home = !empty($o['home']); ?>
  <header class="pl-hd<?= $home ? ' pl-hd-home' : '' ?>" data-site-header>
    <div class="pl-w pl-hd-in">
      <?php pl_logo(); ?>
      <?php if ($home): ?>
      <form class="pl-hsearch" action="<?= e(base_url('index.php')) ?>" method="get" role="search" data-hsearch>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
        <input type="search" name="q" placeholder="Search for anything" aria-label="Search schools and courses" autocomplete="off">
      </form>
      <?php endif; ?>
      <nav class="pl-nav" aria-label="Main"<?= $home ? ' style="display:none"' : '' ?>>
        <?php foreach ($nav as $i => [$label, $href, $on]):
            $isOn = in_array($path, $on, true);
            $hasMega = false; ?>
          <a href="<?= e(base_url($href)) ?>" class="<?= $isOn ? 'on' : '' ?><?= $hasMega ? ' pl-hasm' : '' ?>"<?= $isOn ? ' aria-current="page"' : '' ?>><?= e($label) ?><?php if ($hasMega): ?><svg class="pl-dd" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg><?php endif; ?></a>
        <?php endforeach; ?>
      </nav>
      <?= $o['search'] ?? '' ?>
      <div class="pl-act">
        <?= $o['bell'] ?? '' ?>
        <?php if ($user): ?>
          <div class="account-menu pl-account">
            <button class="account-trigger" aria-haspopup="true">
              <span class="account-avatar"><?= e(mb_strtoupper(mb_substr($user['name'], 0, 1))) ?></span>
              <span class="account-name"><?= e(explode(' ', trim($user['name']))[0]) ?></span>
              <svg class="chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"></path></svg>
            </button>
            <div class="account-dropdown">
              <div class="account-dropdown-head">
                <div class="name"><?= e($user['name']) ?></div>
                <div class="email"><?= e($user['email']) ?></div>
              </div>
              <?php foreach ($account as [$href, $label, $icon, $danger]): ?>
                <a href="<?= e(base_url($href)) ?>"<?= $danger ? ' class="danger"' : '' ?>><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $icon ?></svg><?= e($label) ?></a>
              <?php endforeach; ?>
            </div>
          </div>
        <?php else: ?>
          <?php if ($home): ?>
            <a href="<?= e(base_url('login.php')) ?>" class="pl-hlogin">Log in</a>
          <?php else: ?>
          <a href="<?= e(base_url('login.php')) ?>" class="pl-login">Log in</a>
          <a href="<?= e(base_url('become-creator.php')) ?>" class="pl-btn p sm">Open your school</a>
          <?php endif; ?>
        <?php endif; ?>
        <button class="pl-burger" data-nav-toggle aria-label="Toggle menu" aria-expanded="false">
          <svg class="icon-menu" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16"/><path d="M4 12h16"/><path d="M4 17h16"/></svg>
          <svg class="icon-close" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
        </button>
      </div>
    </div>
  </header>

  <div class="mobile-menu pl-mm" data-mobile-menu>
    <div class="container">
      <?php if ($user): ?>
        <div class="mobile-menu-account">
          <span class="account-avatar"><?= e(mb_strtoupper(mb_substr($user['name'], 0, 1))) ?></span>
          <div><div class="name"><?= e($user['name']) ?></div><div class="email"><?= e($user['email']) ?></div></div>
        </div>
      <?php endif; ?>
      <?php foreach ($nav as [$label, $href, $on]): ?>
        <a href="<?= e(base_url($href)) ?>" class="<?= in_array($path, $on, true) ? 'active' : '' ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
      <?php if ($user): ?>
        <a href="<?= e(base_url('dashboard.php')) ?>" class="<?= str_starts_with($path, '/dashboard') && $path !== '/dashboard/settings.php' ? 'active' : '' ?>">Dashboard</a>
        <a href="<?= e(base_url('dashboard/settings.php')) ?>" class="<?= $path === '/dashboard/settings.php' ? 'active' : '' ?>">Settings</a>
        <hr class="mm-rule">
        <a href="<?= e(base_url('logout.php')) ?>" class="mm-danger">Sign Out</a>
      <?php else: ?>
        <a href="<?= e(base_url('login.php')) ?>" class="mm-cta mm-cta-ink">Log In</a>
        <a href="<?= e(base_url('become-creator.php')) ?>" class="mm-cta mm-cta-gold">Open your school →</a>
      <?php endif; ?>
      <a href="<?= e(PL_WHATSAPP_URL) ?>" target="_blank" rel="noopener noreferrer">WhatsApp us</a>
      <a href="#" data-install-app hidden>Install the app</a>
    </div>
  </div>
  <div class="mobile-menu-scrim" data-mobile-scrim></div>
    <?php
}

/** The dark footer: about + payment logos, three link columns, legal line. */
function pl_render_footer(?array $user, bool $home = false, bool $thin = false): void {
    if ($home) return; // the home page draws its own thin footer row under the pagination
    if ($thin): ?>
  <footer class="pl-tf">
    <div class="pl-tf-in">
      <nav aria-label="Site">
        <a href="<?= e(base_url('about.php')) ?>">About</a>
        <a href="<?= e(base_url('contact.php')) ?>">Contact</a>
        <a href="<?= e(base_url('privacy.php')) ?>">Privacy Policy</a>
        <a href="<?= e(base_url('terms.php')) ?>">Terms of Service</a>
      </nav>
    </div>
  </footer>
    <?php return; endif;
    ?>
  <footer class="pl-ft">
    <div class="pl-w">
      <div class="pl-ft-card">
        <div class="pl-ft-top">
          <div>
            <h3>Have something to teach?</h3>
            <p>Open your school and keep <?= (int) round((1 - PLATFORM_FEE_RATE) * 100) ?>% of every sale.</p>
          </div>
          <div class="pl-ft-cta">
            <a class="pl-btn a" href="<?= e(base_url('become-creator.php')) ?>">Open your school</a>
            <a class="pl-ft-ghost" href="<?= e(base_url('courses/index.php')) ?>">Browse schools</a>
          </div>
        </div>

        <div class="pl-ft-cols">
          <div class="pl-ft-about">
            <?php pl_logo(); ?>
            <p>The marketplace where creators open a school and sell their courses.</p>
            <div class="pl-pay"><img src="<?= e(versioned_asset('assets/img/trust-mtn-logo.jpg')) ?>" alt="MTN Mobile Money" width="28" height="28" loading="lazy"><img src="<?= e(versioned_asset('assets/img/trust-airtel-logo.png')) ?>" alt="Airtel Money" width="28" height="28" loading="lazy"></div>
          </div>
          <nav aria-label="Learn">
            <h4>Learn</h4>
            <ul>
              <li><a href="<?= e(base_url('courses/index.php')) ?>">Browse schools</a></li>
              <li><a href="<?= e(base_url('index.php#categories')) ?>">Topics</a></li>
              <li><a href="<?= e(base_url('index.php#how')) ?>">How it works</a></li>
              <li><a href="<?= e(base_url('index.php#faq')) ?>">Questions</a></li>
            </ul>
          </nav>
          <nav aria-label="Teach and earn">
            <h4>Teach &amp; earn</h4>
            <ul>
              <li><a href="<?= e(base_url('become-creator.php')) ?>">Open your school</a></li>
              <li><a href="<?= e(base_url('become-affiliate.php')) ?>">Become an affiliate</a></li>
              <li><a href="<?= e(WHATSAPP_COMMUNITY_URL) ?>" target="_blank" rel="noopener noreferrer">Community</a></li>
            </ul>
          </nav>
          <nav aria-label="Company">
            <h4>Company</h4>
            <ul>
              <li><a href="<?= e(base_url('about.php')) ?>">About us</a></li>
              <li><a href="<?= e(base_url('contact.php')) ?>">Contact us</a></li>
              <li><?php if ($user): ?><a href="<?= e(base_url('dashboard.php')) ?>">Dashboard</a><?php else: ?><a href="<?= e(base_url('login.php')) ?>">Sign in</a><?php endif; ?></li>
              <li><a href="#" data-install-app hidden>Install the app</a></li>
            </ul>
          </nav>
        </div>

        <div class="pl-ft-legal">
          <span>&copy; <?= date('Y') ?> Obin Academy · Kampala, Uganda</span>
          <span class="pl-ft-links"><a href="<?= e(base_url('terms.php')) ?>">Terms</a><a href="<?= e(base_url('privacy.php')) ?>">Privacy</a><a href="<?= e(PL_WHATSAPP_URL) ?>" target="_blank" rel="noopener noreferrer">WhatsApp us</a></span>
        </div>
      </div>
    </div>
  </footer>
    <?php
}

/**
 * The dashboard tab bar under the header. $groups is [group label => [[href, label, icon, badge], ...]]:
 * a single group renders as plain tabs (learners); several render as dropdown groups on desktop (admin).
 * On a phone every item shows as one scrolling row of tabs.
 */
function pl_render_tabs(array $groups, array $badges = []): void {
    $path = current_path();
    $flat = [];
    foreach ($groups as $label => $items) foreach ($items as $it) $flat[] = $it;
    $multi = count($groups) > 1;
    ?>
  <div class="pl-tabs" data-pl-tabs>
    <div class="pl-w pl-tabs-in">
      <?php if ($multi): ?>
        <nav class="pl-tabs-groups" aria-label="Dashboard">
          <?php foreach ($groups as $label => $items):
              $on = false;
              foreach ($items as $it) if ($path === $it[0]) $on = true; ?>
            <div class="pl-grp<?= $on ? ' on' : '' ?>">
              <button type="button" class="pl-gt" aria-haspopup="true"><?= e($label) ?><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></button>
              <div class="pl-gm">
                <?php foreach ($items as [$href, $name]): $b = $badges[$href] ?? 0; ?>
                  <a href="<?= e(base_url(ltrim($href, '/'))) ?>" class="<?= $path === $href ? 'on' : '' ?>"><span><?= e($name) ?></span><?php if ($b > 0): ?><em><?= (int) $b ?></em><?php endif; ?></a>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </nav>
      <?php endif; ?>
      <nav class="pl-tabs-flat<?= $multi ? ' multi' : '' ?>" aria-label="Dashboard">
        <?php foreach ($flat as [$href, $name]): $b = $badges[$href] ?? 0; ?>
          <a href="<?= e(base_url(ltrim($href, '/'))) ?>" class="<?= $path === $href ? 'on' : '' ?>"<?= $path === $href ? ' aria-current="page"' : '' ?>><?= e($name) ?><?php if ($b > 0): ?><em><?= (int) $b ?></em><?php endif; ?></a>
        <?php endforeach; ?>
      </nav>
    </div>
  </div>
    <?php
}

