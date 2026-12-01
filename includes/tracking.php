<?php
declare(strict_types=1);

/**
 * Google Analytics 4 + Google Ads tracking (SEODNA §3).
 * Keys live in Admin → Settings. Nothing loads until a key is filled in, and nothing loads on localhost.
 * Consent Mode v2: everything starts "denied"; the cookie bar (app.js) grants it when the visitor accepts.
 */

/** Settings the browser needs: which tags exist and which conversion label belongs to which action. */
function trackingConfig(): array
{
    $ads = strtoupper(trim(get_setting('google_ads_id')));
    if ($ads !== '' && !str_starts_with($ads, 'AW-')) $ads = 'AW-' . preg_replace('/\D/', '', $ads);
    return [
        'ga4'    => trim(get_setting('ga4_id')),
        'ads'    => $ads,
        'labels' => [
            'lead'     => trim(get_setting('ads_label_lead')),
            'whatsapp' => trim(get_setting('ads_label_whatsapp')),
            'call'     => trim(get_setting('ads_label_call')),
        ],
        'leadValue' => (float) (get_setting('ads_lead_value', '500') ?: 0),
    ];
}

function trackingOn(): bool
{
    $c = trackingConfig();
    return !IS_LOCAL && ($c['ga4'] !== '' || $c['ads'] !== '');
}

/** <head> snippet: consent defaults, gtag.js, GA4 and Ads config. */
function trackingHead(): void
{
    if (!trackingOn()) return;
    $c = trackingConfig();
    $first = $c['ga4'] ?: $c['ads'];
    ?>
<script>
window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}
gtag('consent','default',{ad_storage:'denied',ad_user_data:'denied',ad_personalization:'denied',analytics_storage:'denied',wait_for_update:500});
gtag('set','url_passthrough',true);gtag('set','ads_data_redaction',true);
try{if(localStorage.getItem('ee-consent')==='yes'){gtag('consent','update',{ad_storage:'granted',ad_user_data:'granted',ad_personalization:'granted',analytics_storage:'granted'})}}catch(e){}
gtag('js',new Date());
<?php if ($c['ga4']): ?>gtag('config',<?= json_encode($c['ga4']) ?>);<?php endif; ?>
<?php if ($c['ads']): ?>gtag('config',<?= json_encode($c['ads']) ?>,{allow_enhanced_conversions:true});<?php endif; ?>
</script>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?= e($first) ?>"></script>
<?php
}

/** Click IDs and campaign tags posted with a lead (see app.js "ee-src"). */
function leadSourceFromPost(): array
{
    $raw = json_decode((string) ($_POST['src'] ?? ''), true);
    $raw = is_array($raw) ? $raw : [];
    $clean = fn(string $k, int $len) => mb_substr(trim(preg_replace('/[^\w\-.~:\/?&=%+@ ]/u', '', (string) ($raw[$k] ?? ''))), 0, $len);
    $s = [
        'gclid' => $clean('gclid', 200), 'gbraid' => $clean('gbraid', 200), 'wbraid' => $clean('wbraid', 200),
        'utm_source' => $clean('utm_source', 80), 'utm_medium' => $clean('utm_medium', 80),
        'utm_campaign' => $clean('utm_campaign', 120), 'utm_term' => $clean('utm_term', 160),
        'landing_page' => $clean('landing', 300), 'referrer' => $clean('ref', 300),
    ];
    return array_map(fn($v) => $v === '' ? null : $v, $s);
}

/** One word for the admin list: google_ads, google, facebook, whatsapp, direct… */
function leadChannel(array $s): string
{
    if ($s['gclid'] || $s['gbraid'] || $s['wbraid'] || (($s['utm_source'] ?? '') === 'google' && ($s['utm_medium'] ?? '') === 'cpc')) return 'google_ads';
    if ($s['utm_source']) return strtolower(mb_substr((string) $s['utm_source'], 0, 30));
    $ref = (string) ($s['referrer'] ?? '');
    if ($ref === '') return 'web';
    foreach (['google' => 'google', 'bing' => 'bing', 'facebook' => 'facebook', 'instagram' => 'instagram', 'whatsapp' => 'whatsapp'] as $needle => $name) {
        if (str_contains($ref, $needle)) return $name;
    }
    return 'referral';
}
