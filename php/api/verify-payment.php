<?php
/**
 * POST /api/verify-payment.php
 * Body: {
 *   razorpay_order_id, razorpay_payment_id, razorpay_signature,
 *   user: { name, dob, tob, pob, email },
 *   profile: { lp, dn, bd, zodiac:{s,glyph,el,ruler}, pool:{archetype},
 *              color:{name,hex}, luckyNumbers, luckyDay }
 * }
 * Returns: { verified, order_id, payment_id, download_url, download_token }
 */
declare(strict_types=1);

require_once __DIR__ . '/../lib/bootstrap.php';
require_once __DIR__ . '/../lib/Store.php';
require_once __DIR__ . '/../lib/BlueprintPdf.php';
require_once __DIR__ . '/../lib/MetaCapi.php';
require_once __DIR__ . '/../lib/Db.php';

require_post();

$body = read_json_body();

$orderId   = $body['razorpay_order_id']   ?? '';
$paymentId = $body['razorpay_payment_id'] ?? '';
$signature = $body['razorpay_signature']  ?? '';
$refCode   = isset($body['ref_code']) && is_string($body['ref_code']) ? strtoupper($body['ref_code']) : null;
$user      = (array) ($body['user']    ?? []);
$profile   = (array) ($body['profile'] ?? []);

// Meta CAPI deduplication identifier — sent by browser fbq() too
$metaEventId = isset($body['meta_event_id']) && is_string($body['meta_event_id']) ? $body['meta_event_id'] : null;
// Browser-side Pixel context (fbp/fbc cookies) for stronger user-data match
$metaFbp     = isset($body['meta_fbp']) && is_string($body['meta_fbp']) ? $body['meta_fbp'] : null;
$metaFbc     = isset($body['meta_fbc']) && is_string($body['meta_fbc']) ? $body['meta_fbc'] : null;
$sourceUrl   = isset($body['source_url']) && is_string($body['source_url']) ? $body['source_url'] : '';

if (!$orderId || !$paymentId || !$signature) {
    json_response(['verified' => false, 'error' => 'Missing required fields'], 400);
}

// ---------------------------------------------------------------
// HMAC signature verification (core security step)
// ---------------------------------------------------------------
$msg      = $orderId . '|' . $paymentId;
$expected = hash_hmac('sha256', $msg, $RAZORPAY_KEY_SECRET);

if (!hash_equals($expected, $signature)) {
    json_response(['verified' => false, 'error' => 'Signature mismatch'], 400);
}

// ---------------------------------------------------------------
// Defensive: confirm payment is actually captured/authorized
// ---------------------------------------------------------------
try {
    $razorpay = astrocalling_razorpay_client();
    $payment  = $razorpay->payment->fetch($paymentId);
    $status   = $payment['status'] ?? null;
    if (!in_array($status, ['authorized', 'captured'], true)) {
        json_response(['verified' => false, 'error' => 'Payment status: ' . (string) $status], 400);
    }
} catch (\Throwable $e) {
    json_response([
        'verified' => false,
        'error'    => 'Could not verify payment status',
        'detail'   => $e->getMessage(),
    ], 500);
}

// Source of truth for amount = what Razorpay actually charged.
// (Razorpay returns amount in paise as integer.)
$amountPaise = (int) ($payment['amount'] ?? 0);
if ($amountPaise <= 0) {
    // Defensive fallback if amount is missing — should never happen for captured/authorised payments
    $amountPaise = 19900;
}
$amountRupees = $amountPaise / 100.0;

// ---------------------------------------------------------------
// Generate personalized 20-chapter PDF
// ---------------------------------------------------------------
try {
    $userData = build_user_dict($user, $profile);
    $token    = \AstroCalling\Store::newToken();
    $pdfPath  = ASTROCALLING_REPORTS_DIR . '/' . $token . '.pdf';

    $pdf = new \AstroCalling\BlueprintPdf($userData);
    $pdf->writeTo($pdfPath);

    $store = new \AstroCalling\Store(ASTROCALLING_REPORTS_DIR);
    $store->save($token, [
        'pdf_path'     => $pdfPath,
        'payment_id'   => $paymentId,
        'order_id'     => $orderId,
        'name'         => (string) ($user['name'] ?? 'Your'),
        'created_at'   => gmdate('Y-m-d\TH:i:s\Z'),
        'used'         => false,
        'downloaded_at'=> null,
    ]);

    // Opportunistic cleanup of expired tokens (>72h)
    try { $store->purgeExpired(72); } catch (\Throwable $ignore) {}

    // ---------------------------------------------------------------
    // Meta Conversions API — fire Purchase event server-side.
    // Browser already fires fbq('track', 'Purchase') with the same
    // event_id; Meta dedupes the two so the conversion only counts once.
    // Failure here MUST NOT block the response — wrap in try/catch.
    // ---------------------------------------------------------------
    try {
        $capi = \AstroCalling\MetaCapi::fromEnv();
        if ($capi) {
            $clientIp = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
            if (strpos($clientIp, ',') !== false) {
                $clientIp = trim(explode(',', $clientIp)[0]);
            }
            $clientUa = $_SERVER['HTTP_USER_AGENT'] ?? '';

            $capi->trackPurchase([
                'event_id'   => $metaEventId,
                'value'      => $amountRupees,
                'currency'   => 'INR',
                'order_id'   => $orderId,
                'payment_id' => $paymentId,
                'source_url' => $sourceUrl,
                'user_data'  => [
                    'email' => (string) ($user['email'] ?? ''),
                    'phone' => (string) ($user['phone'] ?? ''),
                    'name'  => (string) ($user['name']  ?? ''),
                    'ip'    => $clientIp,
                    'ua'    => $clientUa,
                    'fbp'   => $metaFbp,
                    'fbc'   => $metaFbc,
                ],
            ]);
        }
    } catch (\Throwable $capiErr) {
        error_log('[AstroCalling/CAPI] non-fatal: ' . $capiErr->getMessage());
    }

    // ---------------------------------------------------------------
    // Record purchase in SQLite + process affiliate commission
    // ---------------------------------------------------------------
    try {
        $db = \AstroCalling\Db::fromBootstrap();
        $db->insertPurchase([
            'payment_id'  => $paymentId,
            'order_id'    => $orderId,
            'name'        => (string) ($user['name'] ?? 'Guest'),
            'email'       => (string) ($user['email'] ?? ''),
            'phone'       => (string) ($user['phone'] ?? ''),
            'dob'         => (string) ($user['dob'] ?? ''),
            'tob'         => (string) ($user['tob'] ?? ''),
            'pob'         => (string) ($user['pob'] ?? ''),
            'amount_paise' => $amountPaise,
            'ref_code'    => $refCode,
            'status'      => 'paid',
            'pdf_token'   => $token,
            'source_url'  => $sourceUrl,   // captures /b/ vs main for A/B tracking
            'created_at'  => gmdate('Y-m-d H:i:s'),
        ]);

        // Only ACTIVE affiliates earn commissions. Pending and disabled affiliates
        // don't accumulate — their links shouldn't be in circulation anyway.
        if ($refCode) {
            $aff = $db->getAffiliate($refCode);
            if ($aff && ($aff['status'] ?? 'active') === 'active') {
                $db->recordAffiliatePurchase($refCode, AFFILIATE_COMMISSION_PAISE);
            }
        }

        // Convert any matching unpaid leads (same email) to converted
        $emailForLead = (string) ($user['email'] ?? '');
        if ($emailForLead !== '') {
            try { $db->markLeadsConverted($emailForLead, $paymentId); }
            catch (\Throwable $ignore) {}
        }
    } catch (\Throwable $dbErr) {
        error_log('[AstroCalling/DB] non-fatal: ' . $dbErr->getMessage());
    }

    json_response([
        'verified'       => true,
        'order_id'       => $orderId,
        'payment_id'     => $paymentId,
        'download_url'   => '/api/download-report.php?token=' . $token,
        'download_token' => $token,
        'amount'         => $amountRupees, // actual amount charged (Razorpay source of truth)
        'amount_paise'   => $amountPaise,
    ]);
} catch (\Throwable $e) {
    // Payment was valid — PDF pipeline broken. Respond with 200 so frontend doesn't treat
    // it as a payment failure; user must email support.
    error_log('[AstroCalling] PDF generation failed for payment ' . $paymentId . ': ' . $e->getMessage());
    json_response([
        'verified'   => true,
        'pdf_error'  => true,
        'message'    => 'Payment received but report generation failed. '
                      . 'Email support@tryastrocalling.com with payment ID ' . $paymentId
                      . ' and we will send your PDF within 1 business day.',
        'order_id'   => $orderId,
        'payment_id' => $paymentId,
    ], 200);
}

// ---------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------
function build_user_dict(array $user, array $profile): array
{
    // Convert DOB (YYYY-MM-DD) to display form
    $dobStr = (string) ($user['dob'] ?? '');
    $dobTxt = $dobStr;
    if ($dobStr !== '') {
        $ts = strtotime($dobStr);
        if ($ts !== false) {
            $dobTxt = ltrim(date('d F Y', $ts), '0');
        }
    }

    $tob = trim((string) ($user['tob'] ?? ''));
    if ($tob === '') $tob = '—';

    $z     = (array) ($profile['zodiac'] ?? []);
    $pool  = (array) ($profile['pool']   ?? []);
    $color = (array) ($profile['color']  ?? []);

    return [
        'name'         => (string) ($user['name'] ?? 'Friend'),
        'dob_txt'      => $dobTxt,
        'time'         => $tob !== '—' ? $tob : '(unknown)',
        'place'        => (string) ($user['pob'] ?? 'Unknown'),
        'lp'           => (int)    ($profile['lp'] ?? 7),
        'dn'           => (int)    ($profile['dn'] ?? 5),
        'bd'           => (int)    ($profile['bd'] ?? 2),
        'archetype'    => (string) ($pool['archetype']  ?? 'The Seeker'),
        'zodiac'       => (string) ($z['s']     ?? 'Taurus'),
        'glyph'        => (string) ($z['glyph'] ?? "\u{2649}"),
        'element'      => (string) ($z['el']    ?? 'Earth'),
        'ruler'        => (string) ($z['ruler'] ?? 'Venus'),
        'luck_nums'    => (string) ($profile['luckyNumbers'] ?? '2 · 5 · 7 · 9'),
        'luck_col'     => (string) ($color['name'] ?? 'Indigo'),
        'luck_col_hex' => (string) ($color['hex']  ?? '#3d3a78'),
        'luck_day'     => (string) ($profile['luckyDay'] ?? 'Monday'),
        // Optional: enables personalised "your numbers" analysis in the PDF.
        // The form may or may not collect these — empty strings are fine.
        'phone_check'    => trim((string) ($user['phone_check']    ?? $user['phone'] ?? '')),
        'phone_alt'      => trim((string) ($user['phone_alt']      ?? '')),
        'house_check'    => trim((string) ($user['house_check']    ?? '')),
        'vehicle_check'  => trim((string) ($user['vehicle_check']  ?? '')),
        'business_check' => trim((string) ($user['business_check'] ?? '')),
    ];
}
