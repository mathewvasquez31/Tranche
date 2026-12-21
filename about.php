<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/catalog_service.php';

$pdo        = get_pdo();
$activeUser = current_user();
$nations    = get_all_nations($pdo);
$reviews    = get_displayed_reviews($pdo);
$faqs       = get_published_faqs($pdo);

$inquiryErrors  = [];
$inquirySuccess = '';
if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['_inquiry_success'])) {
    $inquirySuccess = (string) $_SESSION['_inquiry_success'];
    unset($_SESSION['_inquiry_success']);
}

$formValues = [
    'name'         => $activeUser ? (string) $activeUser['FullName'] : '',
    'phone'        => $activeUser ? (string) $activeUser['MobileNumber'] : '',
    'email'        => $activeUser ? (string) $activeUser['Email'] : '',
    'inquiry_type' => '',
    'message'      => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'submit_inquiry') {
    verify_csrf();
    $formValues = [
        'name'         => trim((string) ($_POST['name'] ?? '')),
        'phone'        => trim((string) ($_POST['phone'] ?? '')),
        'email'        => trim((string) ($_POST['email'] ?? '')),
        'inquiry_type' => trim((string) ($_POST['inquiry_type'] ?? '')),
        'message'      => trim((string) ($_POST['message'] ?? '')),
    ];

    $res = submit_inquiry($pdo, $activeUser ? (int) $activeUser['UserID'] : null, $formValues);
    if ($res['ok']) {
        $_SESSION['_inquiry_success'] = sprintf(
            'Thank you! Your inquiry (%s) was received. Confirmation has been logged to your email.',
            $res['reference']
        );
        redirect('about.php#contact');
    }
    $inquiryErrors = $res['errors'];
}

function review_avatar_path(string $fullName): string
{
    $lower = strtolower($fullName);
    if (str_contains($lower, 'kazuha')) {
        return 'assets/homepage/Landing Page/review Kazuha.png';
    }
    if (str_contains($lower, 'klee')) {
        return 'assets/homepage/Landing Page/review Klee.png';
    }
    if (str_contains($lower, 'layla')) {
        return 'assets/homepage/Landing Page/review Layla.png';
    }
    return 'assets/homepage/Landing Page/paimon-badge.png';
}

$pageTitle       = 'Home';
$pageDescription = 'About Celestia Travels and Tours.';
$bodyClass       = 'home-page';
$isFullBleedPage = true;
require __DIR__ . '/includes/header.php';
?>

    <!-- ---------- HERO ---------- -->
    <section class="home-hero" id="home">
      <h1 class="home-hero-title">Celestia Travels and Tours</h1>
      <p class="home-tagline">Your guide to a grand Teyvacation</p>
      <div style="display: flex; flex-wrap: wrap; gap: 14px;">
        <a href="<?= e(url('catalog.php')) ?>" class="outline-btn">
          Browse Tour Catalog
          <span class="arrow-dot">&rarr;</span>
        </a>
        <a href="#destinations" class="outline-btn">
          Explore Destination
          <span class="arrow-dot">&darr;</span>
        </a>
      </div>

      <div class="hero-social">
        <span>FOLLOW US ON</span>
        <div class="social">
          <a href="#" class="social-icon" aria-label="Facebook"><img src="<?= e(url('assets/homepage/Landing Page/Facebook.png')) ?>" alt=""></a>
          <a href="#" class="social-icon" aria-label="Instagram"><img src="<?= e(url('assets/homepage/Landing Page/Instagram.png')) ?>" alt=""></a>
          <a href="#" class="social-icon" aria-label="TikTok"><img src="<?= e(url('assets/homepage/Landing Page/TikTok.png')) ?>" alt=""></a>
          <a href="#" class="social-icon" aria-label="X"><img src="<?= e(url('assets/homepage/Landing Page/X (Twitter).png')) ?>" alt=""></a>
        </div>
      </div>
    </section>

    <!-- ---------- ABOUT ---------- -->
    <section class="home-about" id="about">
      <h2 class="home-about-title">
        <img src="<?= e(url('assets/homepage/Landing Page/AboutUs.png')) ?>" alt="About Us. Celestia Travels and Tours offer curated packages across all seven distinct nations, designed to help you easily enjoy memorable experiences.">
      </h2>
    </section>

    <!-- ---------- DESTINATION PACKAGES ---------- -->
    <section class="destinations" id="destinations">
      <img src="<?= e(url('assets/homepage/Landing Page/balloon.png')) ?>" alt="" class="deco deco-balloon">
      <img src="<?= e(url('assets/homepage/Landing Page/ship.png')) ?>" alt="" class="deco deco-ship">

      <h2 class="home-title gold">Celestia Destination Packages</h2>
      <p class="section-sub">Explore different travel packages designed around the destinations and attractions of each nation.</p>

      <?php if (empty($nations)): ?>
        <div class="empty-state" style="max-width: 560px; margin: 0 auto;">
          <p>No destination highlights are available right now.</p>
          <a href="<?= e(url('catalog.php')) ?>" class="btn btn-dark btn-xs">Open Package Catalog</a>
        </div>
      <?php else: ?>
        <div class="nation-grid">
          <?php foreach ($nations as $n): ?>
            <?php if (empty($n['Slug'])): ?>
              <a href="<?= e(nation_url($n)) ?>" class="nation">
                <img src="<?= e(url((string) $n['ImagePath'])) ?>" alt="<?= e($n['NationName']) ?>">
              </a>
            <?php else: /* Director-created nation: same frame, emblem and name drawn from the uploaded photo */ ?>
              <a href="<?= e(nation_url($n)) ?>" class="nation nation-custom"<?= preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $n['ThemeColor']) ? ' style="--np: ' . e((string) $n['ThemeColor']) . ';"' : '' ?>>
                <span class="nc-frame"><span class="nc-ring"><span class="nc-inner">
                  <img class="nc-photo" src="<?= e(url((string) $n['ImagePath'])) ?>" alt="">
                  <img class="nc-emblem" src="<?= e(url((string) ($n['ElementIconPath'] ?: 'assets/homepage/teyvat_logo_light_icon.png'))) ?>" alt="">
                  <span class="nc-name"><?= e($n['NationName']) ?></span>
                </span></span></span>
              </a>
            <?php endif; ?>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <div style="text-align: center; margin-top: 28px;">
        <a href="<?= e(url('catalog.php')) ?>" class="btn btn-dark">Filter All Packages &amp; Live Departures &rarr;</a>
      </div>
    </section>

    <!-- ---------- DIRECTOR ---------- -->
    <section class="director" id="director">
      <div class="director-card">
        <div class="director-photo">
          <img src="<?= e(url('assets/homepage/Landing Page/paimon-badge.png')) ?>" alt="Paimon, founder and director">
        </div>

        <div class="director-body">
          <p class="eyebrow">Meet your director</p>
          <h2 class="director-name">Paimon</h2>
          <p class="role">Founder and Director, Celestia Travels and Tours</p>
          <p class="bio">Hi, I'm Paimon, your absolute best travel companion and the super-genius founder of Celestia's number one adventure agency! Stick with me, and I guarantee we'll explore the most breathtaking sights, discover the shiniest hidden treasures, and&mdash;most importantly&mdash;eat the most delicious local food across all seven nations!</p>
          <p class="pill">&ldquo;Follow Paimon &mdash; she knows every shortcut!&rdquo;</p>
        </div>
      </div>
    </section>

    <!-- ---------- TESTIMONIALS ---------- -->
    <section class="testimonials" id="reviews">
      <p class="eyebrow light">Testimonials</p>
      <h2 class="home-title">What Travelers Say</h2>

      <div class="sparkle-line" aria-hidden="true">
        <span></span>&#10023;<span></span>
      </div>

      <?php if (empty($reviews)): ?>
        <div class="empty-state" style="max-width: 560px; margin: 24px auto 0;">
          <p>Traveler testimonials will appear here soon.</p>
        </div>
      <?php else: ?>
        <div class="review-grid">
          <?php foreach ($reviews as $rev): ?>
            <?php
              $rating = max(1, min(5, (int) $rev['Rating']));
              $stars  = str_repeat('★', $rating) . str_repeat('☆', 5 - $rating);
            ?>
            <article class="review">
              <header>
                <img src="<?= e(url(review_avatar_path((string) $rev['FullName']))) ?>" alt="" class="avatar">
                <div>
                  <strong><?= e($rev['FullName']) ?></strong>
                  <span class="stars" aria-label="<?= e((string) $rating) ?> out of 5 stars"><?= e($stars) ?></span>
                </div>
              </header>
              <p><?= e($rev['ReviewMessage']) ?></p>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <!-- ---------- CONTACT ---------- -->
    <section class="contact" id="contact">
      <div class="contact-layout">
        <div class="contact-info">
          <div>
            <h2 class="home-title">Contact us</h2>
            <p class="contact-intro">Let's turn your dream Teyvacation into reality and more!<br>Tell us your thoughts and we will make things happen.</p>
          </div>

          <div>
            <h3 class="contact-label">Find us</h3>
            <p class="contact-pill">
              <img src="<?= e(url('assets/homepage/Landing Page/location.png')) ?>" alt="" class="contact-icon">
              Celestia, Teyvat
            </p>
          </div>

          <div>
            <h3 class="contact-label">Email us</h3>
            <a href="mailto:celestiatravelsandtours@gmail.com" class="contact-pill">
              <img src="<?= e(url('assets/homepage/Landing Page/mail.png')) ?>" alt="" class="contact-icon">
              celestiatravelsandtours@gmail.com
            </a>
          </div>

          <div>
            <h3 class="contact-label">Our socials</h3>
            <div class="social">
              <a href="#" class="social-icon" aria-label="Facebook"><img src="<?= e(url('assets/homepage/Landing Page/Facebook.png')) ?>" alt=""></a>
              <a href="#" class="social-icon" aria-label="Instagram"><img src="<?= e(url('assets/homepage/Landing Page/Instagram.png')) ?>" alt=""></a>
              <a href="#" class="social-icon" aria-label="TikTok"><img src="<?= e(url('assets/homepage/Landing Page/TikTok.png')) ?>" alt=""></a>
              <a href="#" class="social-icon" aria-label="X"><img src="<?= e(url('assets/homepage/Landing Page/X (Twitter).png')) ?>" alt=""></a>
            </div>
          </div>
        </div>

        <!-- Inquiry form -->
        <form class="contact-form" id="contact-form" method="post" action="<?= e(url('about.php#contact')) ?>" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="form_action" value="submit_inquiry">

          <?php if (!empty($inquiryErrors['general'])): ?>
            <div class="alert alert-error" role="alert"><?= e($inquiryErrors['general']) ?></div>
          <?php endif; ?>

          <div class="contact-field">
            <label for="contact-name">Full name</label>
            <input type="text" id="contact-name" name="name" maxlength="100" value="<?= e($formValues['name']) ?>" placeholder="Your full name" autocomplete="name" required aria-describedby="contact-name-error" <?= !empty($inquiryErrors['name']) ? 'aria-invalid="true"' : '' ?>>
            <p class="field-error" id="contact-name-error" aria-live="polite"><?= e($inquiryErrors['name'] ?? '') ?></p>
          </div>

          <div class="contact-row">
            <div class="contact-field">
              <label for="contact-phone">Mobile number</label>
              <input type="tel" id="contact-phone" name="phone" maxlength="20" value="<?= e($formValues['phone']) ?>" placeholder="09XXXXXXXXX or +639XXXXXXXXX" autocomplete="tel" required aria-describedby="contact-phone-error" <?= !empty($inquiryErrors['phone']) ? 'aria-invalid="true"' : '' ?>>
              <p class="field-error" id="contact-phone-error" aria-live="polite"><?= e($inquiryErrors['phone'] ?? '') ?></p>
            </div>

            <div class="contact-field">
              <label for="contact-email">Email address</label>
              <input type="email" id="contact-email" name="email" maxlength="100" value="<?= e($formValues['email']) ?>" placeholder="Your email address" autocomplete="email" required aria-describedby="contact-email-error" <?= !empty($inquiryErrors['email']) ? 'aria-invalid="true"' : '' ?>>
              <p class="field-error" id="contact-email-error" aria-live="polite"><?= e($inquiryErrors['email'] ?? '') ?></p>
            </div>
          </div>

          <div class="contact-field">
            <label for="contact-type">Inquiry type</label>
            <div class="select-wrap">
              <select id="contact-type" name="inquiry_type" required aria-describedby="contact-type-error" <?= !empty($inquiryErrors['inquiry_type']) ? 'aria-invalid="true"' : '' ?>>
                <option value="" disabled <?= $formValues['inquiry_type'] === '' ? 'selected' : '' ?>>Choose inquiry type here</option>
                <?php foreach (ALLOWED_INQUIRY_TYPES as $t): ?>
                  <option value="<?= e($t) ?>" <?= $formValues['inquiry_type'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <p class="field-error" id="contact-type-error" aria-live="polite"><?= e($inquiryErrors['inquiry_type'] ?? '') ?></p>
          </div>

          <div class="contact-field">
            <label for="contact-message">Message</label>
            <textarea id="contact-message" name="message" maxlength="1000" placeholder="Your message here" required aria-describedby="contact-message-error" <?= !empty($inquiryErrors['message']) ? 'aria-invalid="true"' : '' ?>><?= e($formValues['message']) ?></textarea>
            <p class="field-error" id="contact-message-error" aria-live="polite"><?= e($inquiryErrors['message'] ?? '') ?></p>
          </div>

          <button type="submit" class="contact-submit">Send Inquiry <span aria-hidden="true">&rarr;</span></button>
          <p class="contact-status" id="contact-status" role="status" <?= $inquirySuccess === '' ? 'hidden' : '' ?>><?= e($inquirySuccess) ?></p>
        </form>
      </div>
    </section>

    <!-- ---------- FAQ ---------- -->
    <section class="faq" id="faqs">
      <h2 class="home-title">Frequently Asked Questions</h2>

      <?php if (empty($faqs)): ?>
        <div class="empty-state" style="max-width: 680px; margin: 24px auto 0;">
          <p>No published FAQs at the moment. Use the contact form above to reach our team.</p>
        </div>
      <?php else: ?>
        <div class="faq-list">
          <?php foreach ($faqs as $faq): ?>
            <details>
              <summary><?= e($faq['Question']) ?></summary>
              <p><?= e($faq['Answer']) ?></p>
            </details>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

<?php require __DIR__ . '/includes/footer.php'; ?>
