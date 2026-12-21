<?php

namespace App\Support;

class SpamInputGuard
{
    /**
     * Common public suffixes used to catch bare domains such as "spam-site.com".
     *
     * @var string[]
     */
    private const DOMAIN_TLDS = [
        'com', 'net', 'org', 'info', 'biz', 'io', 'co', 'me', 'app', 'dev', 'xyz',
        'ru', 'cn', 'uk', 'eg', 'sa', 'ae', 'us', 'de', 'fr', 'in', 'online',
        'site', 'shop', 'store', 'link', 'click', 'top', 'club', 'pro', 'live',
        'fun', 'icu', 'buzz', 'wang', 'cc', 'tv', 'ly', 'to',
    ];

    /**
     * Detect URLs, bare domains, HTML/script markup, and other code-like payloads.
     */
    public static function containsLinkOrCode(string $value, bool $allowEmailDomain = false): bool
    {
        $value = str_replace("\0", '', $value);
        $decoded = html_entity_decode($value, ENT_QUOTES, 'UTF-8');
        $candidates = array_unique([$value, $decoded, rawurldecode($decoded)]);

        foreach ($candidates as $candidate) {
            if (self::looksLikeCode($candidate) || self::looksLikeLink($candidate, $allowEmailDomain)) {
                return true;
            }
        }

        return false;
    }

    private static function looksLikeCode(string $value): bool
    {
        $patterns = [
            '/<\s*\/?\s*[a-z!?]/i',
            '/<\?|%>|\{\{|}}|<%/',
            '/javascript\s*:/i',
            '/vbscript\s*:/i',
            '/data\s*:\s*text\/html/i',
            '/\bon[a-z]+\s*=/i',
            '/\bhref\s*=/i',
            '/`[^`]+`/',
            '/\[[^\]]+\]\([^)]+\)/',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $value)) {
                return true;
            }
        }

        return false;
    }

    private static function looksLikeLink(string $value, bool $allowEmailDomain): bool
    {
        if (preg_match('#(?:https?|ftp)\s*:\s*/\s*/#i', $value)) {
            return true;
        }

        if (preg_match('/\bwww\s*\./i', $value)) {
            return true;
        }

        if (preg_match('/\b(?:bit\.ly|t\.me|wa\.me|tinyurl\.com|goo\.gl|cutt\.ly)\b/i', $value)) {
            return true;
        }

        if ($allowEmailDomain) {
            return false;
        }

        $tldGroup = implode('|', self::DOMAIN_TLDS);

        if (preg_match('/\b[a-z0-9](?:[a-z0-9-]*[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]*[a-z0-9])?)*\.(?:' . $tldGroup . ')\b/i', $value)) {
            return true;
        }

        if (preg_match('/\b[a-z0-9-]+\s*(?:\[\.\]|\(\.\)|\(\s*dot\s*\)|\s+dot\s+)\s*(?:' . $tldGroup . ')\b/i', $value)) {
            return true;
        }

        return false;
    }
}
