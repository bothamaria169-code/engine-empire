<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$mail = get_setting('contact_email', CONTACT_EMAIL);
$phone = get_setting('business_phone', get_setting('whatsapp_number', ''));
$addr = get_setting('business_address', '');
$wa = whatsappLink('Hi, I need a quote.');
$fb = facebookUrl();

pageHead('Contact & free quote — ' . APP_NAME, 'Request a quote for an engine, gearbox or car part. We reply within the hour on working days.',
    ['canonical' => APP_URL . '/contact.php', 'schema' => [shopSchema()]]);
siteHeader('contact.php');
?>
<main id="main" class="page">
  <div class="page-head"><h1>Contact us &amp; get a quote</h1><p>Fill in the form, or reach us directly. We confirm fitment before you pay.</p></div>
  <div class="cta-in cta-contact">
    <div class="glass feat cta-contact-card">
      <h3>Reach us directly</h3>
      <ul style="list-style:none;padding:0;margin:16px 0 0;display:grid;gap:14px">
        <?php if ($phone): ?><li><i class="fa-solid fa-phone"></i> <a href="<?= e(telHref($phone)) ?>"><?= e(prettyPhone($phone)) ?></a><br><small>Landline — Mon to Sat, shop hours</small></li><?php endif; ?>
        <?php if ($wa): ?><li><i class="fa-brands fa-whatsapp"></i> <a href="<?= e($wa) ?>" target="_blank" rel="noopener"><?= e(whatsappNumber() ?: 'Chat on WhatsApp') ?></a><br><small>WhatsApp — send a photo of your engine number</small></li><?php endif; ?>
        <li><i class="fa-solid fa-envelope"></i> <a href="mailto:<?= e($mail) ?>"><?= e($mail) ?></a></li>
        <?php if ($addr): ?><li><i class="fa-solid fa-location-dot"></i> <?= e($addr) ?></li><?php endif; ?>
        <?php if ($fb): ?><li><i class="fa-brands fa-facebook"></i> <a href="<?= e($fb) ?>" target="_blank" rel="noopener">Engine Empire on Facebook</a></li><?php endif; ?>
        <li><i class="fa-solid fa-clock"></i> Mon–Fri 08:00–17:00 · Sat 08:00–13:00</li>
      </ul>
    </div>
    <div class="glass" style="border-radius:var(--r-xl)"><?php enquiryForm(); ?></div>
  </div>
</main>
<?php
siteFooter();
pageFoot();
