<?php
/**
 * WhatsApp OTP via Twilio
 * Functions: normalize_phone, generate_otp, send_whatsapp_otp, verify_whatsapp_otp
 */
require_once __DIR__ . '/db.php';

/**
 * Normalise an Indian-friendly phone input to E.164 (e.g. +919876543210).
 * Returns null if it can't be reasonably normalised.
 */
function normalize_phone($input) {
    $digits = preg_replace('/\D+/', '', (string)$input);
    if ($digits === '') return null;

    $cc = DEFAULT_COUNTRY_CODE;

    // 10-digit local Indian number -> prepend 91
    if (strlen($digits) === 10) return '+' . $cc . $digits;

    // Already has country code (e.g. 919876543210 -> 12 digits for India)
    if (strlen($digits) === strlen($cc) + 10 && substr($digits, 0, strlen($cc)) === $cc) {
        return '+' . $digits;
    }

    // 11 digits starting with 0 -> trim the 0, prepend cc
    if (strlen($digits) === 11 && $digits[0] === '0') {
        return '+' . $cc . substr($digits, 1);
    }

    // Otherwise accept anything 10-15 digits as-is with leading +
    if (strlen($digits) >= 10 && strlen($digits) <= 15) return '+' . $digits;

    return null;
}

/** Generate a numeric OTP of OTP_LENGTH digits. */
function generate_otp() {
    $min = (int) str_pad('1', OTP_LENGTH, '0');
    $max = (int) str_repeat('9', OTP_LENGTH);
    return (string) random_int($min, $max);
}

/**
 * Send an OTP via Twilio WhatsApp.
 * Returns ['ok'=>bool, 'message'=>string, 'wait'=>int (seconds until allowed if rate-limited)].
 */
function send_whatsapp_otp($phone_e164) {
    if (!TWILIO_ENABLED) {
        return ['ok' => false, 'message' => 'WhatsApp OTP is not enabled.'];
    }

    // Rate limit: don't send another within OTP_RESEND_SECONDS
    $recent = db_fetch(
        "SELECT created_at FROM whatsapp_otp
         WHERE whatsapp_number = ? AND used = 0
         ORDER BY id DESC LIMIT 1",
        [$phone_e164]
    );
    if ($recent) {
        $elapsed = time() - strtotime($recent['created_at']);
        if ($elapsed < OTP_RESEND_SECONDS) {
            return ['ok' => false, 'message' => 'Please wait before requesting another code.', 'wait' => OTP_RESEND_SECONDS - $elapsed];
        }
    }

    $otp = generate_otp();
    $hash = password_hash($otp, PASSWORD_BCRYPT);
    $expires = date('Y-m-d H:i:s', time() + OTP_EXPIRY_MINUTES * 60);

    // Invalidate previous OTPs for this number
    db_query("UPDATE whatsapp_otp SET used = 1 WHERE whatsapp_number = ? AND used = 0", [$phone_e164]);

    db_insert(
        "INSERT INTO whatsapp_otp (whatsapp_number, otp_hash, expires_at) VALUES (?,?,?)",
        [$phone_e164, $hash, $expires]
    );

    // Twilio API call
    $url = 'https://api.twilio.com/2010-04-01/Accounts/' . TWILIO_SID . '/Messages.json';
    $payload = [
        'From'              => TWILIO_WA_FROM,
        'To'                => 'whatsapp:' . $phone_e164,
        'ContentSid'        => TWILIO_WA_CONTENT_SID,
        'ContentVariables'  => json_encode(['1' => $otp]),
    ];

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_USERPWD        => TWILIO_SID . ':' . TWILIO_TOKEN,
        CURLOPT_POSTFIELDS     => http_build_query($payload),
        CURLOPT_TIMEOUT        => 20,
    ]);
    $resp = curl_exec($ch);
    $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($http !== 201 && $http !== 200) {
        $data = $resp ? json_decode($resp, true) : null;
        $msg = $data['message'] ?? ($err ?: 'Could not send OTP');
        if (DEBUG_MODE) error_log("Twilio send failed [$http]: $resp");
        return ['ok' => false, 'message' => $msg];
    }

    return ['ok' => true, 'message' => 'OTP sent to your WhatsApp.'];
}

/**
 * Verify an OTP. Returns ['ok'=>bool, 'message'=>string].
 * On success, marks the OTP as used.
 */
function verify_whatsapp_otp($phone_e164, $code) {
    $code = preg_replace('/\D+/', '', (string)$code);
    if ($code === '') return ['ok' => false, 'message' => 'Enter the OTP code.'];

    $row = db_fetch(
        "SELECT * FROM whatsapp_otp
         WHERE whatsapp_number = ? AND used = 0
         ORDER BY id DESC LIMIT 1",
        [$phone_e164]
    );

    if (!$row) return ['ok' => false, 'message' => 'No active OTP. Please request a new one.'];

    if (strtotime($row['expires_at']) < time()) {
        return ['ok' => false, 'message' => 'This OTP has expired. Please request a new one.'];
    }
    if ((int)$row['attempts'] >= OTP_MAX_ATTEMPTS) {
        db_query("UPDATE whatsapp_otp SET used = 1 WHERE id = ?", [$row['id']]);
        return ['ok' => false, 'message' => 'Too many attempts. Please request a new code.'];
    }

    db_query("UPDATE whatsapp_otp SET attempts = attempts + 1 WHERE id = ?", [$row['id']]);

    if (!password_verify($code, $row['otp_hash'])) {
        $left = OTP_MAX_ATTEMPTS - ((int)$row['attempts'] + 1);
        return ['ok' => false, 'message' => 'Incorrect code.' . ($left > 0 ? " $left attempts left." : '')];
    }

    db_query("UPDATE whatsapp_otp SET used = 1 WHERE id = ?", [$row['id']]);
    return ['ok' => true, 'message' => 'Verified.'];
}
