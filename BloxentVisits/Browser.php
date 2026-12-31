<?php

namespace Paymenter\Extensions\Others\BloxentVisits;

/** What a browser says about itself, in few and coarse words. */
class Browser
{
    /** Programs that read a shop for somebody: the sign in their name, how we call them, what for. */
    private const array READERS = [
        'Googlebot' => ['Google', 'search'], 'Storebot-Google' => ['Google Shopping', 'search'], 'bingbot' => ['Bing', 'search'], 'DuckDuckBot' => ['DuckDuckGo', 'search'], 'YandexBot' => ['Yandex', 'search'], 'Baiduspider' => ['Baidu', 'search'], 'Applebot' => ['Apple', 'search'], 'Qwantbot' => ['Qwant', 'search'], 'Ecosia' => ['Ecosia', 'search'], 'SeznamBot' => ['Seznam', 'search'], 'PetalBot' => ['Petal', 'search'],
        'OAI-SearchBot' => ['ChatGPT search', 'answers'], 'ChatGPT-User' => ['ChatGPT, for a person', 'answers'], 'PerplexityBot' => ['Perplexity', 'answers'], 'Perplexity-User' => ['Perplexity, for a person', 'answers'], 'Claude-SearchBot' => ['Claude search', 'answers'], 'Claude-User' => ['Claude, for a person', 'answers'], 'DuckAssistBot' => ['DuckDuckGo answers', 'answers'], 'MistralAI-User' => ['Mistral, for a person', 'answers'],
        'GPTBot' => ['OpenAI', 'learning'], 'ClaudeBot' => ['Anthropic', 'learning'], 'anthropic-ai' => ['Anthropic', 'learning'], 'CCBot' => ['Common Crawl', 'learning'], 'Bytespider' => ['ByteDance', 'learning'], 'Amazonbot' => ['Amazon', 'learning'], 'meta-externalagent' => ['Meta', 'learning'],
        'facebookexternalhit' => ['Facebook, for a preview', 'preview'], 'WhatsApp' => ['WhatsApp, for a preview', 'preview'], 'TelegramBot' => ['Telegram, for a preview', 'preview'], 'Twitterbot' => ['X, for a preview', 'preview'], 'LinkedInBot' => ['LinkedIn, for a preview', 'preview'],
        'AhrefsBot' => ['Ahrefs', 'tools'], 'SemrushBot' => ['Semrush', 'tools'], 'MJ12bot' => ['Majestic', 'tools'], 'DotBot' => ['Moz', 'tools'], 'UptimeRobot' => ['UptimeRobot', 'tools'],
    ];

    /** @return array{0: string, 1: string}|null */
    public static function reader(string $agent): ?array
    {
        foreach (self::READERS as $sign => $is) {
            if (stripos($agent, $sign) !== false) {
                return $is;
            }
        }

        return null;
    }

    public static function robot(string $agent): bool
    {
        return strlen($agent) < 20 || self::reader($agent) !== null || preg_match('~bot|crawl|spider|slurp|preview|headless|lighthouse|monitor|curl|wget|python|perl/|ruby|java/|okhttp|http-?client|go-http|axios|node|phantom|scan|scrap|fetch~i', $agent) === 1;
    }

    /** @return array{browser: string, system: string, device: string} */
    public static function is(string $agent): array
    {
        $first = function (array $signs) use ($agent): string {
            foreach ($signs as $sign => $name) {
                if (preg_match("~$sign~", $agent)) {
                    return $name;
                }
            }

            return 'Other';
        };

        return [
            'browser' => $first(['Edg(e|A|iOS)?/' => 'Edge', 'OPR/|OPT/|Opera' => 'Opera', 'SamsungBrowser' => 'Samsung Internet', 'YaBrowser' => 'Yandex Browser', 'Vivaldi' => 'Vivaldi', 'FBAN|FBAV' => 'Facebook app', 'Instagram' => 'Instagram app', 'Firefox/|FxiOS/' => 'Firefox', 'Chrome/|CriOS/|Chromium/' => 'Chrome', 'Safari/' => 'Safari']),
            'system' => $first(['Windows' => 'Windows', 'Android' => 'Android', 'iPhone|iPad|iPod' => 'iOS', 'CrOS' => 'ChromeOS', 'Mac OS X|Macintosh' => 'macOS', 'Linux|X11' => 'Linux']),
            'device' => preg_match('~iPad|Tablet|PlayBook|Silk|Android(?!.*Mobile)~', $agent) ? 'tablet' : (preg_match('~Mobi|iPhone|iPod|Android~', $agent) ? 'phone' : 'computer'),
        ];
    }
}
