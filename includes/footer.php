<?php
declare(strict_types=1);

$isFullBleedPage = $isFullBleedPage ?? false;
$activeUser      = $activeUser ?? current_user();
?>
<?php if ($isFullBleedPage): ?>
</main>
<?php else: ?>
  </div>
</main>
<?php endif; ?>

<!-- ---------- (MODAL) CHECK YOUR TRIP STATUS (Updated for Tranche 4 Account Access) ---------- -->
<div class="modal-overlay trip-modal" id="trip-status-modal" role="dialog" aria-modal="true" aria-labelledby="trip-modal-title">
  <div class="modal-card">
    <div class="modal-card-inner">
      <a href="#!" class="modal-close" aria-label="Close modal">&times;</a>

      <p class="eyebrow">Returning Traveler</p>
      <h2 class="modal-title" id="trip-modal-title">Check Your Trip Status</h2>
      <p class="modal-desc">
        In Tranche 4, every booking is linked to your traveler account. Sign in to view your bookings, invoice references, live payment countdowns, and passenger records on <strong>My Bookings</strong>.
      </p>

      <div class="action-row" style="margin-top: 16px;">
        <?php if ($activeUser && $activeUser['Role'] === 'Customer'): ?>
          <a href="<?= e(url('customer/my_bookings.php')) ?>" class="btn btn-dark trip-submit">Go to My Bookings &rarr;</a>
        <?php elseif ($activeUser && $activeUser['Role'] === 'Director'): ?>
          <a href="<?= e(url('director/dashboard.php')) ?>" class="btn btn-dark trip-submit">Go to Director Dashboard &rarr;</a>
        <?php else: ?>
          <a href="<?= e(url('login.php?next=' . urlencode('customer/my_bookings.php'))) ?>" class="btn btn-dark">Log In to My Bookings &rarr;</a>
          <a href="<?= e(url('register.php')) ?>" class="btn btn-light">Create Customer Account</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<footer class="footer" id="footer">
  <div class="footer-top">
    <a href="<?= e(url('about.php')) ?>" class="logo">
      <img src="<?= e(url('assets/homepage/teyvat_logo_light.png')) ?>" alt="Celestia Travels and Tours logo" class="logo-img footer-logo-img">
    </a>

    <div class="footer-info">
      <span class="follow">FOLLOW US ON</span>
      <div class="social">
        <a href="#" class="social-icon" aria-label="Facebook"><img src="<?= e(url('assets/homepage/Landing Page/Facebook.png')) ?>" alt=""></a>
        <a href="#" class="social-icon" aria-label="Instagram"><img src="<?= e(url('assets/homepage/Landing Page/Instagram.png')) ?>" alt=""></a>
        <a href="#" class="social-icon" aria-label="TikTok"><img src="<?= e(url('assets/homepage/Landing Page/TikTok.png')) ?>" alt=""></a>
        <a href="#" class="social-icon" aria-label="X"><img src="<?= e(url('assets/homepage/Landing Page/X (Twitter).png')) ?>" alt=""></a>
      </div>
      <p>Email: celestiatravelsandtours@gmail.com</p>
      <p>Location: Celestia, Teyvat</p>
    </div>
  </div>
  <p class="copyright">&copy; 2026 Celestia Travels and Tours. All rights reserved.</p>
</footer>

<dialog id="confirm-dialog" class="nation-dialog confirm-dialog" aria-labelledby="confirm-title">
  <div class="confirm-body">
    <h2 id="confirm-title" class="portal-section-title">Please confirm</h2>
    <p data-msg></p>
    <div class="dialog-actions">
      <button type="button" class="btn btn-light" data-cancel>Cancel</button>
      <button type="button" class="btn btn-dark" data-ok>Confirm</button>
    </div>
  </div>
</dialog>
<script src="<?= e(url('js/confirm-dialog.js')) ?>" defer></script>
<script src="<?= e(url('js/form-validate.js')) ?>" defer></script>
<script src="<?= e(url('js/responsive-tables.js')) ?>" defer></script>
<script src="<?= e(url('js/script.js')) ?>" defer></script>
<script src="<?= e(url('js/countdown.js')) ?>" defer></script>
</body>
</html>
