<?php
/**
 * Minimal SMTP mailer (no Composer dependencies).
 *
 * Public function: smtp_send($to, $subject, $html_body, $from = null, $from_name = null)
 *   Returns ['ok'=>bool, 'message'=>string]
 *
 * Routing logic:
 *   - If SMTP_HOST (or settings-table override) is set, use SMTP.
 *   - Otherwise fall back to PHP mail().
 */
require_once __DIR__ . '/db.php';

function _smtp_cfg() {
    return [
        'host'       => get_setting('smtp_host', SMTP_HOST),
        'port'       => (int) get_setting('smtp_port', SMTP_PORT),
        'user'       => get_setting('smtp_user', SMTP_USER),
        'pass'       => get_setting('smtp_pass', SMTP_PASS),
        'encryption' => strtolower((string) get_setting('smtp_encryption', SMTP_ENCRYPTION)),
        'from_email' => get_setting('smtp_from_email', FROM_EMAIL),
        'from_name'  => get_setting('smtp_from_name', FROM_NAME),
    ];
}

function smtp_send($to, $subject, $html_body, $from = null, $from_name = null) {
    $cfg = _smtp_cfg();
    $from      = $from ?: $cfg['from_email'];
    $from_name = $from_name ?: $cfg['from_name'];

    if (empty($cfg['host'])) {
        return _mail_fallback($to, $subject, $html_body, $from, $from_name);
    }

    return _smtp_send_raw($to, $subject, $html_body, $from, $from_name, $cfg);
}

/* ─── PHP mail() fallback ──────────────────────── */
function _mail_fallback($to, $subject, $body, $from, $from_name) {
    $headers = [
        'From: ' . $from_name . ' <' . $from . '>',
        'Reply-To: ' . $from,
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'X-Mailer: Payodhara/PHP-' . phpversion(),
    ];
    $ok = @mail($to, $subject, $body, implode("\r\n", $headers));
    return ['ok' => $ok, 'message' => $ok ? 'Mail queued via PHP mail()' : 'mail() returned false'];
}

/* ─── Raw SMTP ─────────────────────────────────── */
function _smtp_send_raw($to, $subject, $html_body, $from, $from_name, $cfg) {
    $host = $cfg['host'];
    $port = $cfg['port'];
    $enc  = $cfg['encryption'];

    $connect_host = ($enc === 'ssl') ? 'ssl://' . $host : $host;
    $errno = 0; $errstr = '';
    $fp = @stream_socket_client($connect_host . ':' . $port, $errno, $errstr, SMTP_TIMEOUT);
    if (!$fp) return ['ok' => false, 'message' => "SMTP connect failed: $errstr ($errno)"];

    stream_set_timeout($fp, SMTP_TIMEOUT);

    $log = [];
    $expect = function ($expected_code) use ($fp, &$log) {
        $line = '';
        while (($r = fgets($fp, 515)) !== false) {
            $log[] = '< ' . trim($r);
            $line .= $r;
            if (isset($r[3]) && $r[3] === ' ') break;
        }
        return strpos($line, (string)$expected_code) === 0;
    };
    $cmd = function ($cmd, $expected) use ($fp, &$log, $expect) {
        $log[] = '> ' . trim($cmd);
        fwrite($fp, $cmd . "\r\n");
        return $expect($expected);
    };

    $fail = function ($msg) use (&$log, $fp) {
        @fclose($fp);
        if (SMTP_DEBUG) error_log("SMTP failed: $msg\n" . implode("\n", $log));
        return ['ok' => false, 'message' => "SMTP: $msg"];
    };

    if (!$expect(220))                                    return $fail('No 220 banner');
    if (!$cmd('EHLO ' . _smtp_helo_host(), 250))         return $fail('EHLO refused');

    if ($enc === 'tls') {
        if (!$cmd('STARTTLS', 220))                       return $fail('STARTTLS refused');
        if (!@stream_socket_enable_crypto($fp, true,
              STREAM_CRYPTO_METHOD_TLS_CLIENT
            | STREAM_CRYPTO_METHOD_TLSv1_1_CLIENT
            | STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT))       return $fail('TLS negotiation failed');
        if (!$cmd('EHLO ' . _smtp_helo_host(), 250))     return $fail('Post-TLS EHLO refused');
    }

    if (!empty($cfg['user'])) {
        if (!$cmd('AUTH LOGIN', 334))                     return $fail('AUTH LOGIN refused');
        if (!$cmd(base64_encode($cfg['user']), 334))     return $fail('Username rejected');
        if (!$cmd(base64_encode($cfg['pass']), 235))     return $fail('Auth failed (check user/pass)');
    }

    if (!$cmd('MAIL FROM:<' . $from . '>', 250))         return $fail('MAIL FROM refused');

    $recipients = is_array($to) ? $to : [$to];
    foreach ($recipients as $rcpt) {
        if (!$cmd('RCPT TO:<' . $rcpt . '>', 250))       return $fail("RCPT TO $rcpt refused");
    }

    if (!$cmd('DATA', 354))                              return $fail('DATA refused');

    $headers = [];
    $headers[] = 'Date: ' . date('r');
    $headers[] = 'From: ' . _smtp_encode_header($from_name) . ' <' . $from . '>';
    $headers[] = 'To: ' . implode(', ', $recipients);
    $headers[] = 'Subject: ' . _smtp_encode_header($subject);
    $headers[] = 'Message-ID: <' . bin2hex(random_bytes(8)) . '@' . _smtp_helo_host() . '>';
    $headers[] = 'MIME-Version: 1.0';
    $headers[] = 'Content-Type: text/html; charset=UTF-8';
    $headers[] = 'Content-Transfer-Encoding: 8bit';

    // dot-stuffing per RFC 5321: any line starting with "." gets doubled
    $body = preg_replace('/^\./m', '..', $html_body);
    $payload = implode("\r\n", $headers) . "\r\n\r\n" . $body . "\r\n.";
    if (!$cmd($payload, 250))                            return $fail('Message rejected');

    $cmd('QUIT', 221);
    fclose($fp);

    if (SMTP_DEBUG) error_log("SMTP ok\n" . implode("\n", $log));
    return ['ok' => true, 'message' => 'Sent via SMTP'];
}

function _smtp_helo_host() {
    return parse_url(SITE_URL, PHP_URL_HOST) ?: 'localhost';
}

function _smtp_encode_header($s) {
    if (preg_match('/[^\x20-\x7e]/', $s)) {
        return '=?UTF-8?B?' . base64_encode($s) . '?=';
    }
    return $s;
}
