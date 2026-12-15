<?php
declare(strict_types=1);

/**
 * Google Ads landing pages (SEODNA §4): /lp/engines, /lp/gearboxes, /lp/truck-engines (+ ?make=Toyota).
 * One offer, one action, no full menu, noindex (near-copies of the shop pages).
 * Every claim here must also be in the ads, and every claim in the ads must be here.
 */

require_once __DIR__ . '/includes/layout.php';

const LANDINGS = [
    'engines' => [
        'category' => 'engine', 'noun' => 'engines', 'one' => 'engine',
        'h1' => 'Replacement engines for sale', 'eyebrow' => 'Petrol & diesel engines',
        'lead' => 'Used petrol and diesel engines for cars and bakkies, with photos and prices online. Tell us your vehicle and engine code and we confirm fitment before you pay.',
        'title' => 'Replacement Engines for Sale | Delivered Across SA | Engine Empire',
    ],
    'gearboxes' => [
        'category' => 'gearbox', 'noun' => 'gearboxes', 'one' => 'gearbox',
        'h1' => 'Gearboxes for sale', 'eyebrow' => 'Manual & automatic gearboxes',
        'lead' => 'Used manual and automatic gearboxes with photos and prices online. Send your vehicle details and we confirm the right box before you pay.',
        'title' => 'Gearboxes for Sale | Manual & Auto | Engine Empire',
    ],
    'truck-engines' => [
        'category' => 'heavy', 'noun' => 'truck engines', 'one' => 'truck engine',
        'h1' => 'Truck, bus & industrial engines for sale', 'eyebrow' => 'Heavy-duty diesel engines',
        'lead' => 'Used diesel engines for trucks, buses and machines, with photos and prices online. Send the engine model or chassis details and we confirm fitment before you pay.',
        'title' => 'Truck Engines for Sale | Heavy-Duty Diesel | Engine Empire',
    ],
];

$slug = (string) ($_GET['s'] ?? 'engines');
if (!isset(LANDINGS[$slug])) { header('Location: ' . APP_URL . '/shop.php', true, 302); exit; }
$L = LANDINGS[$slug];
$aOne = (preg_match('/^[aeiou]/i', $L['one']) ? 'an ' : 'a ') . $L['one']; // "an engine", "a gearbox"

// Makes in stock for this line, so an ad for "toyota engine for sale" can land on Toyota stock.
$st = getDB()->prepare("SELECT make, COUNT(*) n, MIN(NULLIF(price,0)) lo FROM products WHERE category = ? AND stock_status IN ('available','reserved') GROUP BY make ORDER BY n DESC");
$st->execute([$L['category']]);
$makes = [];
foreach ($st->fetchAll() as $r) $makes[(string) $r['make']] = ['n' => (int) $r['n'], 'lo' => $r['lo']];
$make = '';
foreach (array_keys($makes) as $m) if (strcasecmp((string) $m, (string) ($_GET['make'] ?? '')) === 0) $make = (string) $m;

$filter = ['category' => $L['category']] + ($make ? ['make' => $make] : []);
$count = countProducts($filter);
$items = array_map('productPublic', findProducts($filter, 8));
$h1 = $make ? "{$make} {$L['noun']} for sale" : $L['h1'];

$phone = get_setting('business_phone', get_setting('whatsapp_number', ''));
$tel = preg_replace('/[^\d+]/', '', $phone);
$wa = whatsappLink("Hi, I saw your advert. I need a quote for {$aOne}" . ($make ? " ({$make})" : '') . '.');
$canon = APP_URL . '/lp/' . $slug;

$faq = [
    ["How do I know the {$L['one']} fits?", 'Send your vehicle make, model, year and engine code (or a photo of the engine plate). We confirm fitment in writing before you pay.'],
    ['Do you deliver to my area?', 'Yes. We courier to every province and quote the delivery cost together with the unit price. You can also collect.'],
    ['How do I pay?', 'EFT to our business account. You get a written quote first, then a tax invoice with our banking details.'],
    ['How fast will I get a price?', 'Most prices are on the website already. For anything else we reply on working days, Mon–Fri 08:00–17:00 and Sat 08:00–13:00.'],
];

pageHead($make ? "{$make} " . ucwords($L['noun']) . ' for Sale | ' . APP_NAME : $L['title'],
    $L['lead'], ['noindex' => true, 'canonical' => $canon, 'bodyClass' => 'lp']);
?>
<a class="sr" href="#main">Skip to content</a>
<header class="top lp-top">
  <div class="top-in">
    <a class="brand" href="<?= e(APP_URL) ?>/"><?= brandMark() ?><span><?= e(APP_NAME) ?></span></a>
    <div class="top-actions">
      <?php if ($phone): ?><a class="btn btn-ghost btn-sm" href="tel:<?= e($tel) ?>"><i class="fa-solid fa-phone"></i> <span><?= e($phone) ?></span></a><?php endif; ?>
      <?php if ($wa): ?><a class="btn btn-wa btn-sm" href="<?= e($wa) ?>" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp"></i> <span>WhatsApp</span></a><?php endif; ?>
    </div>
  </div>
</header>
<main id="main">
<section class="hero lp-hero">
  <div class="wrap hero-in">
    <div>
      <span class="eyebrow"><?= e($L['eyebrow']) ?></span>
      <h1><?= e($h1) ?></h1>
      <p class="hero-lead"><?= e($L['lead']) ?></p>
      <ul class="lp-proof">
        <li><i class="fa-solid fa-boxes-stacked"></i><b><?= $count ?></b> <?= e($make ? "{$make} {$L['noun']}" : $L['noun']) ?> listed with prices</li>
        <li><i class="fa-solid fa-circle-check"></i>Fitment confirmed before you pay</li>
        <li><i class="fa-solid fa-file-invoice"></i>Written quote &amp; tax invoice</li>
        <li><i class="fa-solid fa-truck-fast"></i>Delivery to all 9 provinces</li>
      </ul>
      <div class="hero-cta">
        <?php if ($wa): ?><a class="btn btn-wa btn-lg" href="<?= e($wa) ?>" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp"></i> WhatsApp us</a><?php endif; ?>
        <?php if ($phone): ?><a class="btn btn-ghost btn-lg" href="tel:<?= e($tel) ?>"><i class="fa-solid fa-phone"></i> Call <?= e($phone) ?></a><?php endif; ?>
      </div>
    </div>
    <form class="form glass lp-form" id="quote" data-enquiry novalidate>
      <h2>Get a free quote</h2>
      <p class="sub">Four quick fields. We reply on WhatsApp or by phone.</p>
      <input type="hidden" name="product_id" value="0">
      <div class="field"><label for="q-name">Your name</label><input id="q-name" name="name" required autocomplete="name"></div>
      <div class="field"><label for="q-phone">Cell number</label><input id="q-phone" name="phone" type="tel" inputmode="tel" required autocomplete="tel" placeholder="082 123 4567"></div>
      <div class="field"><label for="q-vehicle">Vehicle (make, model, year)</label><input id="q-vehicle" name="vehicle" placeholder="<?= e($slug === 'truck-engines' ? 'e.g. Volvo FH12 D12, 2004' : 'e.g. Toyota Hilux 2.7 2012') ?>" value="<?= e($make) ?>"></div>
      <div class="field"><label for="q-message">Engine code or what you need</label><input id="q-message" name="message" placeholder="e.g. <?= e($slug === 'gearboxes' ? 'manual 5-speed' : 'engine code 2KD') ?>" value="<?= e('Quote for ' . $aOne) ?>"></div>
      <label class="check"><input type="checkbox" name="consent" value="1" required> <span>You may contact me about this quote (<a href="<?= e(APP_URL) ?>/privacy.php" target="_blank">privacy</a>).</span></label>
      <p class="err" data-error role="alert" hidden></p>
      <button class="btn btn-primary btn-lg btn-block" type="submit"><i class="fa-solid fa-paper-plane"></i> Send my request</button>
      <div class="ok-box" data-done hidden></div>
    </form>
  </div>
</section>

<?php if ($items): ?>
<section class="sec sec-alt"><div class="wrap">
  <div class="sec-head"><span class="eyebrow">In stock now</span><h2><?= e($make ? "{$make} {$L['noun']}" : ucfirst($L['noun'])) ?> with photos and prices</h2>
    <p>Stock changes daily. Not sure it fits? Send the form and we check for you.</p></div>
  <div class="grid"><?php foreach ($items as $i => $p) echo productCard($p, $i > 3); ?></div>
  <p style="margin-top:28px;text-align:center"><a class="btn btn-ghost" href="<?= e(APP_URL) ?>/shop.php?category=<?= e($L['category']) ?><?= $make ? '&amp;make=' . e(rawurlencode($make)) : '' ?>">See all <?= $count ?> <?= e($L['noun']) ?> <i class="fa-solid fa-arrow-right"></i></a></p>
</div></section>
<?php endif; ?>

<?php if (count($makes) > 1): ?>
<section class="sec"><div class="wrap">
  <div class="sec-head"><span class="eyebrow">By make</span><h2>Pick your make</h2></div>
  <div class="brands"><?php foreach (array_slice($makes, 0, 24, true) as $m => $info): $m = (string) $m; ?><a href="<?= e($canon) ?>?make=<?= e(rawurlencode($m)) ?>"<?= $m === $make ? ' class="on"' : '' ?>><?= e($m) ?> <span style="color:var(--text-3)">(<?= $info['n'] ?>)</span></a><?php endforeach; ?></div>
</div></section>
<?php endif; ?>

<section class="sec sec-alt"><div class="wrap">
  <div class="sec-head center"><span class="eyebrow">How it works</span><h2>From enquiry to delivery</h2></div>
  <div class="steps">
    <div class="step glass"><h3>Tell us your vehicle</h3><p>Form, WhatsApp or phone. An engine code or a photo of the plate helps.</p></div>
    <div class="step glass"><h3>Get a written quote</h3><p>We confirm fitment and send the price with delivery cost.</p></div>
    <div class="step glass"><h3>Pay by EFT</h3><p>Accept the quote online and receive your tax invoice.</p></div>
    <div class="step glass"><h3>Delivered or collect</h3><p>Couriered to any province, or collect from us.</p></div>
  </div>
</div></section>

<section class="sec"><div class="wrap">
  <div class="sec-head center"><span class="eyebrow">FAQ</span><h2>Before you buy</h2></div>
  <div class="faq"><?php foreach ($faq as [$q, $a]): ?><details class="glass"><summary><?= e($q) ?></summary><p><?= e($a) ?></p></details><?php endforeach; ?></div>
  <p style="margin-top:32px;text-align:center"><a class="btn btn-primary btn-lg" href="#quote"><i class="fa-solid fa-file-invoice"></i> Get my free quote</a></p>
</div></section>
</main>

<footer class="foot-main lp-foot"><div class="wrap foot-bar" style="margin-top:0;border:0;padding-top:0">
  <span>© <?= date('Y') ?> <?= e(APP_NAME) ?> · Mon–Fri 08:00–17:00 · Sat 08:00–13:00</span>
  <span><a href="<?= e(APP_URL) ?>/">Main website</a> · <a href="<?= e(APP_URL) ?>/privacy.php">Privacy</a> · <a href="<?= e(APP_URL) ?>/terms.php">Terms</a></span>
</div></footer>

<?php waFloat("Hi, I saw your advert. I need a quote."); ?>

<nav class="lp-bar" aria-label="Contact">
  <?php if ($phone): ?><a href="tel:<?= e($tel) ?>"><i class="fa-solid fa-phone"></i> Call</a><?php endif; ?>
  <?php if ($wa): ?><a class="wa" href="<?= e($wa) ?>" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp"></i> WhatsApp</a><?php endif; ?>
  <a class="q" href="#quote"><i class="fa-solid fa-file-invoice"></i> Quote</a>
</nav>
<?php
pageFoot();
