<?php

namespace Paymenter\Extensions\Others\BloxentVisits;

/** Where somebody comes from: what stands in the link counts first, then the page before. */
class Source
{
    public const array KINDS = ['direct' => 'Direct', 'search' => 'Search', 'answers' => 'AI answers', 'social' => 'Social', 'mail' => 'E-mail', 'ads' => 'Ads', 'campaign' => 'Campaigns', 'link' => 'Other sites'];

    private const array SEARCH = ['google' => 'Google', 'bing' => 'Bing', 'duckduckgo' => 'DuckDuckGo', 'ecosia' => 'Ecosia', 'yahoo' => 'Yahoo', 'yandex' => 'Yandex', 'baidu' => 'Baidu', 'qwant' => 'Qwant', 'startpage' => 'Startpage', 'search.brave' => 'Brave', 'kagi' => 'Kagi', 'naver' => 'Naver', 'seznam' => 'Seznam', 'sogou' => 'Sogou'];

    private const array ANSWERS = ['chatgpt.com' => 'ChatGPT', 'chat.openai.com' => 'ChatGPT', 'perplexity.ai' => 'Perplexity', 'gemini.google.com' => 'Gemini', 'copilot.microsoft.com' => 'Copilot', 'chat.mistral.ai' => 'Mistral', 'chat.deepseek.com' => 'DeepSeek', 'grok.com' => 'Grok', 'you.com' => 'You', 'phind.com' => 'Phind', 'meta.ai' => 'Meta AI'];

    private const array SOCIAL = ['facebook.com' => 'Facebook', 'fb.me' => 'Facebook', 'instagram.com' => 'Instagram', 'threads.net' => 'Threads', 'threads.com' => 'Threads', 't.co' => 'X', 'x.com' => 'X', 'twitter.com' => 'X', 'reddit.com' => 'Reddit', 'youtube.com' => 'YouTube', 'youtu.be' => 'YouTube', 'tiktok.com' => 'TikTok', 'linkedin.com' => 'LinkedIn', 'lnkd.in' => 'LinkedIn', 'pinterest.com' => 'Pinterest', 'twitch.tv' => 'Twitch', 'telegram.org' => 'Telegram', 't.me' => 'Telegram', 'whatsapp.com' => 'WhatsApp', 'wa.me' => 'WhatsApp', 'vk.com' => 'VK', 'bsky.app' => 'Bluesky', 'mastodon.social' => 'Mastodon', 'zrzur.com' => 'Zrzur', 'steamcommunity.com' => 'Steam', 'quora.com' => 'Quora'];

    private const array CLICKS = ['gclid' => 'Google Ads', 'gbraid' => 'Google Ads', 'wbraid' => 'Google Ads', 'msclkid' => 'Microsoft Ads', 'ttclid' => 'TikTok'];

    /** @param array{source?: string, medium?: string, campaign?: string, click?: string} $says @return array{kind: string, source: string, medium: ?string, campaign: ?string} */
    public static function of(string $before, array $says, string $home): array
    {
        $cut = fn (string $key, int $most): ?string => ($is = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', is_string($says[$key] ?? null) ? $says[$key] : '') ?? '')) === '' || str_contains($is, '@') ? null : mb_substr($is, 0, $most);
        [$source, $medium, $campaign] = [$cut('source', 80), $cut('medium', 60), $cut('campaign', 80)];
        $host = self::host($before);
        $host = $host === self::bare($home) ? '' : $host;
        [$kind, $name] = self::site($host);
        if (isset(self::CLICKS[$says['click'] ?? ''])) {
            return ['kind' => 'ads', 'source' => $source === null ? self::CLICKS[$says['click']] : self::nice($source), 'medium' => $medium, 'campaign' => $campaign];
        }
        if ($source !== null || $medium !== null || $campaign !== null) {
            $word = mb_strtolower((string) $medium);
            [$known] = $source === null ? [$kind] : self::site(self::host('https://'.mb_strtolower($source)) ?: mb_strtolower($source));

            return ['kind' => match (true) {
                (bool) preg_match('/^(cpc|ppc|cpm|cpv|cpa|paid.*|ads?|display|banner|retargeting)$/', $word) => 'ads',
                in_array($word, ['email', 'e-mail', 'mail', 'newsletter'], true) => 'mail',
                in_array($known, ['answers', 'social', 'search'], true) => $known,
                in_array($word, ['social', 'answers'], true) => $word,
                default => 'campaign',
            }, 'source' => $source === null ? ($name ?: 'No name') : self::nice($source), 'medium' => $medium, 'campaign' => $campaign];
        }

        return ['kind' => $kind, 'source' => $name, 'medium' => null, 'campaign' => null];
    }

    /** The same site under one name, however the link was written. */
    private static function nice(string $source): string
    {
        [$kind, $name] = self::site(self::host('https://'.mb_strtolower($source)) ?: mb_strtolower($source));

        return in_array($kind, ['search', 'answers', 'social'], true) ? $name : $source;
    }

    private static function bare(string $host): string
    {
        return preg_replace('/^www\./', '', mb_strtolower($host)) ?? '';
    }

    private static function host(string $url): string
    {
        if (preg_match('~^android-app://([\w.]+)~', $url, $is)) {
            return match ($is[1]) { 'com.google.android.gm' => 'mail.google.com', 'com.google.android.googlequicksearchbox' => 'google.com', 'com.reddit.frontpage' => 'reddit.com', 'org.telegram.messenger' => 't.me', 'com.linkedin.android' => 'linkedin.com', default => $is[1] };
        }
        $host = preg_match('~^https?://~i', $url) ? parse_url($url, PHP_URL_HOST) : null;

        return is_string($host) && preg_match('/^[a-z0-9.\-]{1,80}$/i', $host) ? self::bare($host) : '';
    }

    /** @return array{0: string, 1: string} */
    private static function site(string $host): array
    {
        if ($host === '') {
            return ['direct', 'Direct'];
        }
        $in = function (array $all) use ($host): ?string {
            foreach ($all as $one => $name) {
                if ($host === $one || str_ends_with($host, ".$one")) {
                    return $name;
                }
            }

            return null;
        };
        if (($name = $in(self::ANSWERS)) !== null || (str_starts_with($host, 'claude.') && $name = 'Claude')) {
            return ['answers', $name];
        }
        if (preg_match('/^(mail|outlook|webmail|email|deref-mail|navigator-bs|roundcube)[.\-]/', $host)) {
            return ['mail', $host];
        }
        if (($name = $in(self::SOCIAL)) !== null) {
            return ['social', $name];
        }
        foreach (self::SOCIAL as $one => $name) {
            if ($host === strstr($one, '.', true)) {
                return ['social', $name];
            }
        }
        foreach (self::SEARCH as $one => $name) {
            if ($host === $one || preg_match('/(^|\.)'.preg_quote($one, '/').'\.(com?\.)?[a-z]{2,4}$/', $host)) {
                return ['search', $name];
            }
        }

        return ['link', $host];
    }
}
