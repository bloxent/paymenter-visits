<?php

namespace Paymenter\Extensions\Others\BloxentVisits;

use App\Models\Order;
use DateTimeZone;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Throwable;

/** Counts visits without a cookie and without keeping who it was: address and browser become a short sign that only holds for one day. */
class Track
{
    public const int PRODUCT = 1, OPTIONS = 2, CART = 3, ORDERED = 4, PAID = 5;

    /** @var array<string, mixed> */
    public static array $set = ['keep' => 13, 'respect' => true];

    /** Routes whose address says nothing about a person. All others with something changing inside are cut. */
    private const array OPEN = ['home', 'category.show', 'products.show', 'products.checkout', 'cart', 'bxpages.', 'bxanswers.', 'bxstatus.'];

    private static function word(): string
    {
        $day = now()->toDateString();

        return Cache::remember("bxvisits-word-$day", 3600, function () use ($day): string {
            DB::table('ext_bxvisits_salts')->insertOrIgnore(['day' => $day, 'salt' => bin2hex(random_bytes(32))]);
            DB::table('ext_bxvisits_salts')->where('day', '<', $day)->delete();

            return (string) DB::table('ext_bxvisits_salts')->where('day', $day)->value('salt');
        });
    }

    /** The sign of a visitor for today. */
    public static function who(Request $request): string
    {
        return substr(hash_hmac('sha256', $request->ip().'|'.$request->userAgent().'|'.$request->getHost(), self::word()), 0, 24);
    }

    public static function quiet(Request $request): bool
    {
        return Browser::robot((string) $request->userAgent()) || (self::$set['respect'] && ($request->header('DNT') === '1' || $request->header('Sec-GPC') === '1'));
    }

    /** What may be written down of an address, and which step it is. Null: there is no such page. @return array{0: string, 1: int, 2: bool}|null */
    public static function page(string $path): ?array
    {
        $path = '/'.trim(strtok($path, '?#') ?: '', '/');
        if (strlen($path) > 600 || ! mb_check_encoding($path, 'UTF-8')) {
            return null;
        }
        try {
            $route = Route::getRoutes()->match(Request::create($path));
        } catch (Throwable) {
            return null;
        }
        $name = (string) $route->getName();
        if (str_starts_with($route->uri(), 'admin') || str_starts_with($name, 'filament.') || str_starts_with($route->uri(), 'api/') || preg_match('/\.\w{2,5}$/', $path)) {
            return null;
        }
        $open = $route->parameterNames() === [];
        foreach (self::OPEN as $one) {
            $open = $open || $name === $one || (str_ends_with($one, '.') && str_starts_with($name, $one));
        }
        $step = match ($name) { 'products.show' => self::PRODUCT, 'products.checkout' => self::OPTIONS, 'cart' => self::CART, default => 0 };

        return [mb_substr($open ? rawurldecode($path) : '/'.preg_replace('/\{[^}]+\}/', '…', trim($route->uri(), '/')), 0, 190), $step, $open];
    }

    public static function country(Request $request, mixed $zone): ?string
    {
        $says = strtoupper((string) $request->header('CF-IPCountry'));
        if (config('settings.trusted_proxies') && preg_match('/^[A-Z]{2}$/', $says) && ! in_array($says, ['XX', 'T1'], true)) {
            return $says;
        }
        if (! is_string($zone) || ! preg_match('~^[A-Za-z_]+(/[A-Za-z0-9_+\-]+){1,2}$~', $zone)) {
            return null;
        }
        // Old names of places stand for the same as new ones, but carry no country.
        $zone = ['Asia/Calcutta' => 'Asia/Kolkata', 'Asia/Saigon' => 'Asia/Ho_Chi_Minh', 'Asia/Katmandu' => 'Asia/Kathmandu', 'Asia/Rangoon' => 'Asia/Yangon', 'Europe/Kiev' => 'Europe/Kyiv', 'America/Buenos_Aires' => 'America/Argentina/Buenos_Aires', 'America/Indianapolis' => 'America/Indiana/Indianapolis', 'America/Louisville' => 'America/Kentucky/Louisville', 'Atlantic/Faeroe' => 'Atlantic/Faroe', 'Africa/Asmera' => 'Africa/Asmara'][$zone] ?? $zone;
        try {
            $code = (new DateTimeZone($zone))->getLocation()['country_code'] ?? '';
        } catch (Throwable) {
            return null;
        }

        return preg_match('/^[A-Z]{2}$/', $code) ? $code : null;
    }

    /** The shop tells that a page was opened, or how long somebody looked at it. */
    public static function hear(Request $request): Response
    {
        $done = new Response('', 204);
        $says = json_decode(substr($request->getContent(), 0, 4000), true);
        if (! is_array($says) || ! is_string($says['p'] ?? null) || self::quiet($request) || ($request->header('Origin') !== null && parse_url((string) $request->header('Origin'), PHP_URL_HOST) !== $request->getHost()) || ($page = self::page($says['p'])) === null) {
            return $done;
        }
        if (is_numeric($says['s'] ?? null)) {
            self::time($request, $page[0], (int) $says['s']);
        } else {
            self::view($request, $page, $says);
        }

        return $done;
    }

    /** @param array{0: string, 1: int, 2: bool} $page @param array<string, mixed> $says */
    private static function view(Request $request, array $page, array $says): void
    {
        [$path, $step] = $page;
        $who = self::who($request);
        $day = now()->toDateString();
        Cache::lock("bxvisits-$who", 5)->get(function () use ($request, $path, $step, $says, $who, $day) {
            $last = DB::table('ext_bxvisits_visits')->where(['day' => $day, 'who' => $who])->orderByDesc('id')->first(['id', 'last_at', 'step', 'source', 'campaign', 'pages']);
            $from = Source::of(is_string($says['r'] ?? null) ? $says['r'] : '', is_array($says['u'] ?? null) ? $says['u'] : [], $request->getHost());
            // Half an hour of silence, or coming in again by another link, begins a new visit.
            $goes = $last && $last->last_at > now()->subMinutes(30)->toDateTimeString() && ($from['kind'] === 'direct' || ($from['source'] === $last->source && $from['campaign'] === $last->campaign));
            if ($goes) {
                $id = $last->id;
                DB::table('ext_bxvisits_visits')->where('id', $id)->update(['leaving' => $path, 'pages' => min(65000, $last->pages + 1), 'step' => max($last->step, $step), 'last_at' => now()]);
            } else {
                $id = DB::table('ext_bxvisits_visits')->insertGetId($from + Browser::is((string) $request->userAgent()) + ['day' => $day, 'who' => $who, 'fresh' => $last === null, 'landing' => $path, 'leaving' => $path, 'country' => self::country($request, $says['z'] ?? null), 'language' => preg_match('/^[a-z]{2,3}/', strtolower(is_string($says['l'] ?? null) ? $says['l'] : ''), $is) ? $is[0] : null, 'pages' => 1, 'step' => $step, 'started_at' => now(), 'last_at' => now()]);
            }
            DB::table('ext_bxvisits_pages')->insert(['visit_id' => $id, 'day' => $day, 'path' => $path]);
        });
    }

    private static function time(Request $request, string $path, int $seconds): void
    {
        $visit = self::now($request);
        $page = $visit ? DB::table('ext_bxvisits_pages')->where(['visit_id' => $visit->id, 'path' => $path])->orderByDesc('id')->first(['id', 'seconds']) : null;
        // A tab somebody forgot is not half a day of reading.
        if ($page && ($more = min(max(0, $seconds), 1800) - $page->seconds) > 0) {
            DB::table('ext_bxvisits_pages')->where('id', $page->id)->update(['seconds' => $page->seconds + $more]);
            DB::table('ext_bxvisits_visits')->where('id', $visit->id)->update(['seconds' => DB::raw("seconds + $more"), 'last_at' => now()]);
        }
    }

    private static function now(Request $request): ?object
    {
        return self::quiet($request) ? null : DB::table('ext_bxvisits_visits')->where(['day' => now()->toDateString(), 'who' => self::who($request)])->orderByDesc('id')->first();
    }

    /** Something happened in the shop itself. */
    public static function step(int $step): void
    {
        if (! app()->runningInConsole() && $visit = self::now(request())) {
            $visit->step < $step && DB::table('ext_bxvisits_visits')->where('id', $visit->id)->update(['step' => $step]);
        }
    }

    public static function joined(): void
    {
        if (! app()->runningInConsole() && $visit = self::now(request())) {
            DB::table('ext_bxvisits_visits')->where('id', $visit->id)->update(['joined' => true]);
        }
    }

    /** An order keeps where it came from, so later bills count for the same source. */
    public static function ordered(Order $order, bool $team): void
    {
        $visit = $team || app()->runningInConsole() ? null : self::now(request());
        $visit && self::step(self::ORDERED);
        DB::table('ext_bxvisits_orders')->insertOrIgnore(['order_id' => $order->id, 'user_id' => $order->user_id, 'visit_id' => $visit?->id, 'kind' => $visit->kind ?? ($team ? 'team' : 'unknown'), 'source' => $visit->source ?? ($team ? 'Your team' : 'Not known'), 'medium' => $visit->medium ?? null, 'campaign' => $visit->campaign ?? null, 'landing' => $visit->landing ?? null, 'country' => $visit->country ?? null, 'device' => $visit->device ?? null, 'told' => $visit === null, 'at' => now()]);
    }

    /** @param list<int> $orders */
    public static function paid(array $orders): void
    {
        $visits = DB::table('ext_bxvisits_orders')->whereIn('order_id', $orders)->whereNotNull('visit_id')->pluck('visit_id');
        DB::table('ext_bxvisits_visits')->whereIn('id', $visits)->update(['step' => self::PAID]);
    }

    /** After an answer went out: addresses that lead nowhere, and programs that read the shop. */
    public static function answered(Request $request, int $status, string $type): void
    {
        if (! $request->isMethod('GET') || $request->is('admin', 'admin/*', 'api/*', 'livewire*')) {
            return;
        }
        $agent = (string) $request->userAgent();
        if ($status === 200 && str_contains($type, 'text/html') && $reader = Browser::reader($agent)) {
            self::count('reader', $reader[0], $reader[1]);
        } elseif ($status === 404 && ! Browser::robot($agent) && ! self::quiet($request)) {
            $path = '/'.mb_substr(trim(rawurldecode($request->path()), '/'), 0, 149);
            // Programs that try every door are no visitors.
            if (! mb_check_encoding($path, 'UTF-8') || preg_match('~\.(php\d?|env|git|aspx?|jsp|sql|bak|zip|ya?ml|ini|cgi|js|css|map|png|jpe?g|webp|svg|ico|woff2?|txt|xml|json)\b|/\.|wp-|phpmyadmin|cgi-bin|[<>"\']|\w{40,}|@~i', $path)) {
                return;
            }
            $before = $request->headers->get('referer', '');
            $before = is_string($before) && preg_match('~^https?://~', $before) ? preg_replace('~[?#].*$~', '', $before) : '';
            $today = Cache::remember('bxvisits-nowhere-'.now()->toDateString(), 60, fn (): int => DB::table('ext_bxvisits_days')->where(['what' => 'nowhere', 'day' => now()->toDateString()])->count());
            $today < 300 && self::count('nowhere', $path, parse_url($before, PHP_URL_HOST) === $request->getHost() ? (self::page((string) parse_url($before, PHP_URL_PATH))[0] ?? null) : (parse_url($before, PHP_URL_HOST) ? mb_substr($before, 0, 190) : null));
        }
    }

    public static function count(string $what, string $name, ?string $extra): void
    {
        DB::table('ext_bxvisits_days')->upsert([['day' => now()->toDateString(), 'what' => $what, 'name' => $name, 'extra' => $extra, 'many' => 1]], ['what', 'day', 'name'], ['many' => DB::raw('many + 1')] + ($extra === null ? [] : ['extra']));
    }

    /** Every night: the sign of yesterday goes, and what is too old. */
    public static function tidy(): void
    {
        DB::table('ext_bxvisits_visits')->where('day', '<', now()->toDateString())->whereNotNull('who')->update(['who' => null]);
        DB::table('ext_bxvisits_salts')->where('day', '<', now()->toDateString())->delete();
        $end = now()->subMonthsNoOverflow(max(1, (int) self::$set['keep']))->toDateString();
        foreach (['pages', 'visits', 'days'] as $one) {
            while (DB::table("ext_bxvisits_$one")->where('day', '<', $end)->limit(5000)->delete() === 5000) {
                continue;
            }
        }
        DB::table('ext_bxvisits_says')->where('at', '<', now()->subYears(3))->delete();
    }
}
