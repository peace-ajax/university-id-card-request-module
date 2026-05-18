<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

require_authentication();

$role = current_role();
$profile = current_profile();
$notifications = fetch_portal_notifications();
$tiles = dashboard_tiles($role);

render_portal_shell_start($role, 'dashboard', 'Dashboard', $profile);
?>
<div class="module-grid">
  <section>
    <div class="dashboard-grid">
      <?php foreach ($tiles as $tile): ?>
        <a class="dashboard-tile" href="<?= html_escape($tile['url']) ?>">
          <div class="tile-icon tile-icon--<?= html_escape($tile['icon']) ?>" data-icon="<?= html_escape(strtoupper(substr($tile['label'], 0, 2))) ?>"></div>
          <span><?= html_escape($tile['label']) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </section>
  <section>
    <?php render_notification_panel($notifications); ?>
    <section class="module-card" style="margin-top: 18px;">
      <div class="module-card__header">Portal Access</div>
      <div class="module-card__body">
        <div class="inline-note">
          Notification on new integration of ID card request can be displayed here.
        </div>
        <div class="button-row" style="margin-top: 16px;">
          <?php if ($role === 'student'): ?>
            <a class="legacy-button" href="<?= html_escape(frontend_url('administration.php', ['page' => 'student-overview'])) ?>">Open Student Account</a>
          <?php else: ?>
            <a class="legacy-button" href="<?= html_escape(frontend_url('administration.php', ['page' => role_default_page($role)])) ?>">Open Work Area</a>
          <?php endif; ?>
          <a class="ghost-button" href="<?= html_escape(frontend_url('logout.php')) ?>">Sign Out</a>
        </div>
      </div>
    </section>
  </section>
</div>
<?php
render_portal_shell_end();

