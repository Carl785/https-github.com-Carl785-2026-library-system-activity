<?php

function uses_local_password_reset_outbox(): bool {
    return getenv('NEXUSCLASS_BASE_URL') === false
        && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
}

function send_password_reset_link(string $recipient, string $token): bool {
    $local = uses_local_password_reset_outbox();
    if ($local) {
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $defaultPort = $https ? 443 : 80;
        $port = (int)($_SERVER['SERVER_PORT'] ?? $defaultPort);
        $origin = $https ? 'https://localhost' : 'http://localhost';
        if ($port !== $defaultPort) {
            $origin .= ':' . $port;
        }
        $baseUrl = $origin . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
    } else {
        $baseUrl = getenv('NEXUSCLASS_BASE_URL') ?: '';
        $from = getenv('NEXUSCLASS_RESET_FROM') ?: '';
        $parts = parse_url($baseUrl);
        if (($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])
            || array_intersect(['user', 'pass', 'query', 'fragment'], array_keys($parts))
            || !filter_var($baseUrl, FILTER_VALIDATE_URL) || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
    }

    $link = rtrim($baseUrl, '/') . '/reset_password.php?token=' . $token;
    $subject = 'Reset your Nexus Class password';
    $message = "Open this link to reset your Nexus Class password:\r\n\r\n{$link}\r\n\r\n"
        . "This link expires in 30 minutes and can be used once.\r\n"
        . "If you did not request a password reset, you can ignore this email.\r\n";

    if (!$local) {
        return @mail($recipient, $subject, $message, ['From' => $from]);
    }

    $outbox = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'nexusclass-reset-mail';
    if (!is_dir($outbox) && !@mkdir($outbox, 0700) && !is_dir($outbox)) {
        return false;
    }

    $file = @tempnam($outbox, 'ncr');
    if ($file === false) {
        return false;
    }

    $email = "To: {$recipient}\r\nSubject: {$subject}\r\n\r\n{$message}";
    if (realpath(dirname($file)) !== realpath($outbox) || @file_put_contents($file, $email, LOCK_EX) !== strlen($email)) {
        @unlink($file);
        return false;
    }

    return true;
}
