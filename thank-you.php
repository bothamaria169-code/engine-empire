<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

startAppSession();
$lead = $_SESSION['last_lead'] ?? null;
$ref = preg_replace('/[^A-Z0-9\-]/', '', strtoupper((string) ($_GET['ref'] ?? '')));
$mine = $lead && $lead['ref'] === $ref;
$fire = $mine && empty($lead['fired']); // a refresh never counts the same lead twice
if ($fire) $_SESSION['last_lead']['fired'] = true;

// Enhanced conversions: Google hashes these in the browser. Only sent if the visitor accepted cookies (ad_user_data).
$userData = [];
if ($fire) {
    if (!empty($lead['email'])) $userData['email'] = strtolower(trim($lead['email']));
    $d = preg_replace('/\D/', '', (string) $lead['phone']);
    if (str_starts_with($d, '0')) $d = '27' . substr($d, 1);
    if (strlen($d) >= 11) $userData['phone_number'] = '+' . $d;
}
$wa = $mine ? $lead['wa'] : whatsappLink('Hi, I just sent a quote request on your website.');
$phone = get_setting('business_phone', get_setting('whatsapp_number', ''));

pageHead('Thank you — ' . APP_NAME, 'Your quote request is in.', ['noindex' => true, 'canonical' => APP_URL . '/thank-you.php']);
siteHeader();
?>
<main id="main" class="page">
  <div class="glass feat" style="max-width:640px;margin:24px auto;text-align:center;padding:40px 28px">
    <i class="fa-solid fa-circle-check" style="font-size:48px;color:var(--mint)"></i>
    <h1 style="margin-top:16px">Thank you, your request is in</h1>
    <?php if ($ref): ?><p style="margin-top:12px;font-size:18px">Your reference: <b><?= e($ref) ?></b></p><?php endif; ?>
    <p style="margin-top:12px;color:var(--text-2)">We check stock and fitment, then send your quote on WhatsApp or email. Working hours: Mon–Fri 08:00–17:00, Sat 08:00–13:00.</p>
    <p class="hero-cta" style="justify-content:center">
      <?php if ($wa): ?><a class="btn btn-wa btn-lg" href="<?= e($wa) ?>" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp"></i> Speed it up on WhatsApp</a><?php endif; ?>
      <a class="btn btn-ghost btn-lg" href="<?= e(APP_URL) ?>/shop.php"><i class="fa-solid fa-gears"></i> Keep browsing</a>
    </p>
    <?php if ($phone): ?><p style="margin-top:16px;color:var(--text-2)">Urgent? Call <a href="tel:<?= e(preg_replace('/[^\d+]/', '', $phone)) ?>"><?= e($phone) ?></a></p><?php endif; ?>
  </div>
</main>
<?php if ($fire): ?>
<script>
window.EE = window.EE || {};
window.EE.pendingLead = <?= json_encode(['ref' => $ref, 'user' => $userData], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;
</script>
<?php endif; ?>
<?php
siteFooter();
pageFoot();
