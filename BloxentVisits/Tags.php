<?php

namespace Paymenter\Extensions\Others\BloxentVisits;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Services of others. Nothing of them is loaded before a visitor has said yes, as long as they ask. */
class Tags
{
    /** group, title, who runs it, days its cookies stay, what has to be filled in: label, pattern, example, needed. */
    public const array ALL = [
        'ga4' => ['numbers', 'Google Analytics 4', 'Google Ireland Limited', 730, ['id' => ['Measurement ID', '/^G-[A-Z0-9]{4,16}$/', 'G-ABC123DEF4', true]]],
        'gtm' => ['numbers', 'Google Tag Manager', 'Google Ireland Limited', 730, ['id' => ['Container ID', '/^GTM-[A-Z0-9]{4,12}$/', 'GTM-ABC1234', true]]],
        'matomo' => ['numbers', 'Matomo', '', 395, ['url' => ['Address of your Matomo', '~^https://[A-Za-z0-9.\-]+(:\d+)?(/[A-Za-z0-9._\-/]*)?$~', 'https://stats.example.com', true], 'site' => ['Site ID', '/^\d{1,8}$/', '1', true]]],
        'plausible' => ['numbers', 'Plausible', 'Plausible Insights OÜ', 0, ['domain' => ['Domain, as written there', '/^[a-z0-9.\-]{3,190}$/', 'example.com', true], 'url' => ['Address of the script', '~^https://[A-Za-z0-9.\-]+(:\d+)?/[A-Za-z0-9._\-/]+\.js$~', 'https://plausible.io/js/script.js', true]]],
        'umami' => ['numbers', 'Umami', '', 0, ['id' => ['Website ID', '/^[0-9a-f]{8}(-[0-9a-f]{4}){3}-[0-9a-f]{12}$/', '00000000-0000-0000-0000-000000000000', true], 'url' => ['Address of the script', '~^https://[A-Za-z0-9.\-]+(:\d+)?/[A-Za-z0-9._\-/]+$~', 'https://cloud.umami.is/script.js', true]]],
        'clarity' => ['numbers', 'Microsoft Clarity', 'Microsoft Ireland Operations Limited', 365, ['id' => ['Project ID', '/^[a-z0-9]{6,16}$/', 'abcdefghij', true]]],
        'gads' => ['ads', 'Google Ads', 'Google Ireland Limited', 90, ['id' => ['Conversion ID', '/^AW-\d{6,14}$/', 'AW-123456789', true], 'label' => ['Label for an order', '/^[A-Za-z0-9_\-]{4,40}$/', 'AbC-D_efG-h12', false]]],
        'adsense' => ['ads', 'Google AdSense', 'Google Ireland Limited', 390, ['id' => ['Publisher ID', '/^ca-pub-\d{10,20}$/', 'ca-pub-1234567890123456', true]]],
        'bing' => ['ads', 'Microsoft Ads', 'Microsoft Ireland Operations Limited', 390, ['id' => ['UET tag ID', '/^\d{5,14}$/', '12345678', true]]],
        'pixel' => ['ads', 'Meta Pixel', 'Meta Platforms Ireland Limited', 90, ['id' => ['Pixel ID', '/^\d{8,20}$/', '123456789012345', true]]],
        'tiktok' => ['ads', 'TikTok Pixel', 'TikTok Technology Limited', 390, ['id' => ['Pixel ID', '/^[A-Z0-9]{12,30}$/', 'C4ABCDEFGHIJKLMNOPQR', true]]],
    ];

    /** Lines in the head of the page that only prove whose site this is. */
    public const array PROOFS = ['google' => ['Google Search Console', 'google-site-verification'], 'bing' => ['Bing Webmaster Tools', 'msvalidate.01'], 'yandex' => ['Yandex Webmaster', 'yandex-verification'], 'baidu' => ['Baidu', 'baidu-site-verification'], 'naver' => ['Naver', 'naver-site-verification'], 'pinterest' => ['Pinterest', 'p:domain_verify'], 'meta' => ['Meta', 'facebook-domain-verification']];

    private const string KEY = 'bxvisits-tags';

    /** @return array<string, array{asks: bool, data: array<string, string>}> */
    public static function on(): array
    {
        return Cache::remember(self::KEY, 600, fn (): array => DB::table('ext_bxvisits_tags')->where('is_on', true)->orderBy('name')->get()->mapWithKeys(fn (object $one): array => [$one->name => ['asks' => (bool) $one->asks, 'data' => (array) json_decode($one->data, true)]])->all());
    }

    /** @return array{on: bool, asks: bool, data: array<string, string>} */
    public static function one(string $name): array
    {
        $is = DB::table('ext_bxvisits_tags')->where('name', $name)->first();

        return ['on' => (bool) $is?->is_on, 'asks' => $is === null || $is->asks, 'data' => (array) json_decode($is->data ?? '[]', true)];
    }

    /** @param array<string, mixed> $data */
    public static function save(string $name, bool $on, bool $asks, array $data): void
    {
        $clean = [];
        foreach (match (true) { $name === 'proofs' => array_map(fn (array $one): array => [$one[0], '/^[A-Za-z0-9_\-=.+\/]{4,120}$/', '', false], self::PROOFS), $name === 'own' => ['always' => 1, 'numbers' => 1, 'ads' => 1], default => self::ALL[$name][4] ?? throw new Refused('This service is not known.') } as $key => $rule) {
            $is = trim((string) ($data[$key] ?? ''));
            if (is_array($rule)) {
                $is === '' && $rule[3] && $on && throw new Refused("$rule[0] is missing.");
                $is !== '' && ! preg_match($rule[1], $is) && throw new Refused("$rule[0] does not look right.".($rule[2] ? " It looks like $rule[2]" : ''));
            }
            $is === '' || $clean[$key] = mb_substr($is, 0, 20000);
        }
        DB::table('ext_bxvisits_tags')->updateOrInsert(['name' => $name], ['is_on' => $on, 'asks' => $asks, 'data' => json_encode((object) $clean), 'updated_at' => now(), 'created_at' => now()]);
        Cache::forget(self::KEY);
    }

    /** For the browser. An empty group needs no yes. @return list<array{n: string, g: string, d: array<string, string>}> */
    public static function list(): array
    {
        $all = [];
        foreach (self::on() as $name => $is) {
            if ($name === 'own') {
                foreach ($is['data'] as $group => $code) {
                    $all[] = ['n' => 'own', 'g' => $group === 'always' ? '' : $group, 'd' => ['code' => $code]];
                }
            } elseif (isset(self::ALL[$name])) {
                $all[] = ['n' => $name, 'g' => $is['asks'] ? self::ALL[$name][0] : '', 'd' => $is['data']];
            }
        }

        return $all;
    }

    /** What has to be asked for. @return list<string> */
    public static function groups(): array
    {
        return array_values(array_intersect(['numbers', 'ads'], array_column(self::list(), 'g')));
    }

    /** Changes when a service is added, so people are asked again. */
    public static function asked(): string
    {
        $names = array_map(fn (array $one): string => "$one[g]-$one[n]", array_filter(self::list(), fn (array $one): bool => $one['g'] !== ''));
        sort($names);

        return $names === [] ? '' : hash('crc32b', implode(',', $names));
    }

    /** What the page has to know. @return array<string, mixed> */
    public static function page(?User $user): array
    {
        $request = request();
        $page = Track::page($request->getPathInfo());
        $name = (string) $request->route()?->getName();
        $list = self::list();
        $says = ['count' => $page !== null && ! $user?->role_id && ! Track::quiet($request), 'page' => $page[0] ?? '/',
            // A page whose address opens something by itself is told to nobody.
            'hush' => $page === null || (! $page[2] && ! in_array('auth', (array) $request->route()?->gatherMiddleware(), true)) || $request->has('signature'), 'ask' => self::asked(), 'keep' => Track::$set['again'] ?? 365, 'tags' => $list, 'news' => false, 'at' => null];
        if ($list !== []) {
            $says['news'] = $user !== null && (session()->has('bxvisits-joined') || News::waiting($user));
            $says['at'] = match ($name) { 'products.show', 'products.checkout' => News::item($request->route('product')), 'cart' => ['is' => 'cart'], default => null };
        }

        return $says;
    }
}
