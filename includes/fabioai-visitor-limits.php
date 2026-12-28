<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Protection against bots: real visitor IP address (including behind Cloudflare),
 * question limits and maximum question length.
 *
 * Active on installation and after an update, without any setting. Developers can change
 * the values with the fabioai_chatbot_rate_limits, fabioai_chatbot_max_message_length and
 * fabioai_chatbot_client_ip filters.
 */

/**
 * Cloudflare address ranges.
 * Sources: https://www.cloudflare.com/ips-v4 and https://www.cloudflare.com/ips-v6
 * (read on 2026-12-27).
 */
function fabioai_chatbot_cloudflare_ranges(): array {
    return [
        '173.245.48.0/20',
        '103.21.244.0/22',
        '103.22.200.0/22',
        '103.31.4.0/22',
        '141.101.64.0/18',
        '108.162.192.0/18',
        '190.93.240.0/20',
        '188.114.96.0/20',
        '197.234.240.0/22',
        '198.41.128.0/17',
        '162.158.0.0/15',
        '104.16.0.0/13',
        '104.24.0.0/14',
        '172.64.0.0/13',
        '131.0.72.0/22',
        '2400:cb00::/32',
        '2606:4700::/32',
        '2803:f800::/32',
        '2405:b500::/32',
        '2405:8100::/32',
        '2a06:98c0::/29',
        '2c0f:f248::/32',
    ];
}

/**
 * Canonical form of an IP address, or an empty string if it is invalid.
 * An IPv4 address written as IPv6 (::ffff:1.2.3.4) becomes an IPv4 address again.
 */
function fabioai_chatbot_normalize_ip(string $ip): string {
    $ip = trim($ip);

    if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
        return '';
    }

    $packed = inet_pton($ip);

    if (strlen($packed) === 16 && substr($packed, 0, 12) === str_repeat("\0", 10) . "\xff\xff") {
        $packed = substr($packed, 12);
    }

    return (string) inet_ntop($packed);
}

/**
 * Does the (already normalized) address belong to the range, e.g. 104.16.0.0/13?
 */
function fabioai_chatbot_ip_in_range(string $ip, string $range): bool {
    list($subnet, $bits) = explode('/', $range);

    $ip_packed     = inet_pton($ip);
    $subnet_packed = inet_pton($subnet);
    $bits          = (int) $bits;

    // An IPv4 address is never in an IPv6 range, and vice versa.
    if (strlen($ip_packed) !== strlen($subnet_packed)) {
        return false;
    }

    $bytes = intdiv($bits, 8);
    $rest  = $bits % 8;

    if (substr($ip_packed, 0, $bytes) !== substr($subnet_packed, 0, $bytes)) {
        return false;
    }

    if ($rest === 0) {
        return true;
    }

    $mask = (0xff << (8 - $rest)) & 0xff;

    return (ord($ip_packed[$bytes]) & $mask) === (ord($subnet_packed[$bytes]) & $mask);
}

/**
 * Visitor IP address. The CF-Connecting-IP header is only read when the connection really
 * comes from Cloudflare: otherwise a bot could make it up to change identity with every
 * question. Other headers (X-Forwarded-For...) are not read.
 */
function fabioai_chatbot_get_client_ip(): string {
    $ip = isset($_SERVER['REMOTE_ADDR'])
        ? fabioai_chatbot_normalize_ip(sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])))
        : '';

    if ($ip !== '' && !empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
        $visitor_ip = fabioai_chatbot_normalize_ip(sanitize_text_field(wp_unslash($_SERVER['HTTP_CF_CONNECTING_IP'])));

        if ($visitor_ip !== '') {
            foreach (fabioai_chatbot_cloudflare_ranges() as $range) {
                if (fabioai_chatbot_ip_in_range($ip, $range)) {
                    $ip = $visitor_ip;
                    break;
                }
            }
        }
    }

    return (string) apply_filters('fabioai_chatbot_client_ip', $ip);
}

/**
 * Hashed identifier used by the counters: the IP address is never stored in clear text.
 * With IPv6, one connection owns a whole /64 block: we count per block, otherwise a bot
 * could change address at will.
 */
function fabioai_chatbot_get_ip_key(): string {
    $ip         = fabioai_chatbot_get_client_ip();
    $normalized = fabioai_chatbot_normalize_ip($ip);

    if (strpos($normalized, ':') !== false) {
        $ip = bin2hex(substr(inet_pton($normalized), 0, 8));
    }

    return md5(($ip !== '' ? $ip : 'unknown') . wp_salt('nonce'));
}

/**
 * Maximum length of a question, in characters.
 */
function fabioai_chatbot_get_max_message_length(): int {
    return max(50, (int) apply_filters('fabioai_chatbot_max_message_length', 500));
}

/**
 * Messages shown to the visitor when a question is refused.
 */
function fabioai_chatbot_get_limit_messages(): array {
    return [
        'short' => __('Too many questions in a short time. Please wait a moment and try again.', 'fabio-ai-chatbot-lite'),
        'long'  => __('You have reached the maximum number of questions for now. Please try again later.', 'fabio-ai-chatbot-lite'),
        'size'  => sprintf(
            /* translators: %d: maximum number of characters */
            __('Your question is too long. Please keep it under %d characters.', 'fabio-ai-chatbot-lite'),
            fabioai_chatbot_get_max_message_length()
        ),
    ];
}

/**
 * Counts the question and returns 0 if it is allowed, otherwise the number of seconds to
 * wait. Counted per account for logged-in users, otherwise per IP address.
 */
function fabioai_chatbot_check_rate_limit(): int {
    // Window length in seconds => number of questions (0 = no limit).
    $limits = (array) apply_filters('fabioai_chatbot_rate_limits', [
        MINUTE_IN_SECONDS => 10,
        HOUR_IN_SECONDS   => 60,
        DAY_IN_SECONDS    => 200,
    ]);

    $user_id     = (int) get_current_user_id();
    $subject     = $user_id > 0 ? 'u' . $user_id : fabioai_chatbot_get_ip_key();
    $now         = time();
    $retry_after = 0;

    foreach ($limits as $length => $limit) {
        $length = (int) $length;
        $limit  = (int) $limit;

        if ($length <= 0 || $limit <= 0) {
            continue;
        }

        $bucket = intdiv($now, $length);
        $key    = 'fabioai_rl_' . $length . '_' . $subject . '_' . $bucket;
        $count  = (int) get_transient($key) + 1;

        // A refused question counts too: insisting does not help.
        set_transient($key, $count, $length + 5);

        if ($count > $limit) {
            $retry_after = max($retry_after, ($bucket + 1) * $length - $now);
        }
    }

    return $retry_after;
}
