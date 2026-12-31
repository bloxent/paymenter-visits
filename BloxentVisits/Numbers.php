<?php

namespace Paymenter\Extensions\Others\BloxentVisits;

use App\Models\Invoice;
use App\Models\Service;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** All numbers of one time, also only for a part of the visitors. */
class Numbers
{
    public const array TIMES = ['today' => 'Today', 'week' => '7 days', 'month' => '30 days', 'quarter' => '90 days', 'year' => '12 months'];

    /** What a list can be made of. */
    public const array LISTS = ['source' => 'Source', 'kind' => 'Way', 'campaign' => 'Campaign', 'page' => 'Page', 'landing' => 'First page', 'leaving' => 'Last page', 'country' => 'Country', 'device' => 'Device', 'browser' => 'Browser', 'system' => 'System', 'language' => 'Language'];

    public Carbon $from;

    public Carbon $to;

    /** @var array<string, string> */
    private array $only;

    /** @param array<string, mixed> $only */
    public function __construct(public string $time = 'month', array $only = [], ?Carbon $from = null, ?Carbon $to = null)
    {
        $this->to = $to ?? now();
        $this->from = $from ?? match ($time) { 'today' => today(), 'week' => today()->subDays(6), 'quarter' => today()->subDays(89), 'year' => today()->startOfMonth()->subMonthsNoOverflow(11), default => today()->subDays(29) };
        $this->only = array_filter(array_intersect_key($only, self::LISTS), fn (mixed $is): bool => is_string($is) && $is !== '');
    }

    /** The same length of time just before. */
    public function before(): self
    {
        $days = (int) $this->from->diffInDays($this->to->copy()->startOfDay()) + 1;

        return new self($this->time, $this->only, $this->from->copy()->subDays($days), $this->to->copy()->subDays($days));
    }

    private function visits(): Builder
    {
        $ask = DB::table('ext_bxvisits_visits as v')->whereBetween('v.day', [$this->from->toDateString(), $this->to->toDateString()])->where('v.started_at', '<=', $this->to);
        foreach ($this->only as $what => $is) {
            $what === 'page' ? $ask->whereExists(fn (Builder $q) => $q->selectRaw('1')->from('ext_bxvisits_pages as p')->whereColumn('p.visit_id', 'v.id')->where('p.path', $is)) : ($is === '-' ? $ask->whereNull("v.$what") : $ask->where("v.$what", $is));
        }

        return $ask;
    }

    /** @return array{visitors: int, visits: int, views: int, seconds: int, single: int, orders: int, paid: int, joined: int} */
    public function sums(): array
    {
        $is = $this->visits()->selectRaw('coalesce(sum(fresh), 0) as visitors, count(*) as visits, coalesce(sum(pages), 0) as views, coalesce(avg(seconds), 0) as seconds, coalesce(sum(pages = 1), 0) as single, coalesce(sum(step >= 4), 0) as orders, coalesce(sum(step >= 5), 0) as paid, coalesce(sum(joined), 0) as joined')->first();

        return array_map(fn (mixed $one): int => (int) round((float) $one), (array) $is);
    }

    /** Visitors for each hour, day, week or month, also the empty ones. @return list<array{at: string, name: string, visitors: int, views: int}> */
    public function course(): array
    {
        $step = match (true) { $this->time === 'today' => 'hour', $this->time === 'year' => 'month', $this->time === 'quarter' => 'week', default => 'day' };
        $rows = $this->visits()->selectRaw(($step === 'hour' ? 'hour(v.started_at)' : 'v.day').' as at, sum(fresh) as visitors, sum(pages) as views')->groupBy('at')->get()->keyBy('at');
        $all = [];
        if ($step === 'hour') {
            for ($hour = 0; $hour < 24; $hour++) {
                $all[] = ['at' => (string) $hour, 'name' => sprintf('%02d:00', $hour), 'visitors' => (int) ($rows[$hour]->visitors ?? 0), 'views' => (int) ($rows[$hour]->views ?? 0)];
            }

            return $all;
        }
        for ($day = $this->from->copy()->startOfDay(); $day <= $this->to; $day->addDay()) {
            $at = (match ($step) { 'week' => $day->copy()->startOfWeek(Carbon::MONDAY), 'month' => $day->copy()->startOfMonth(), default => $day->copy() })->toDateString();
            $all[$at] ??= ['at' => $at, 'name' => match ($step) { 'week' => 'Week from '.$day->format('j M'), 'month' => $day->format('F Y'), default => $day->format('j M') }, 'visitors' => 0, 'views' => 0];
            $all[$at]['visitors'] += (int) ($rows[$day->toDateString()]->visitors ?? 0);
            $all[$at]['views'] += (int) ($rows[$day->toDateString()]->views ?? 0);
        }

        return array_values($all);
    }

    /** @return array{rows: list<array{name: string, key: string, visitors: int, visits: int, orders: int, seconds: int}>, more: int} */
    public function list(string $what, int $most = 12): array
    {
        $what = isset(self::LISTS[$what]) ? $what : 'source';
        if ($what === 'page') {
            $ask = $this->visits()->join('ext_bxvisits_pages as x', 'x.visit_id', '=', 'v.id')->selectRaw('x.path as name, count(distinct case when v.fresh = 1 then v.id end) as visitors, count(*) as visits, count(distinct case when v.step >= 4 then v.id end) as orders, avg(x.seconds) as seconds')->groupBy('x.path');
        } else {
            $ask = $this->visits()->selectRaw("v.$what as name, sum(v.fresh) as visitors, count(*) as visits, sum(v.step >= 4) as orders, avg(v.seconds) as seconds")->groupBy("v.$what");
            $what === 'campaign' && $ask->whereNotNull('v.campaign');
        }
        $rows = $ask->orderByRaw($what === 'page' ? 'count(*) desc' : 'sum(v.fresh) desc, count(*) desc')->orderBy('name')->limit($most + 1)->get();
        $more = $rows->count() > $most;

        return ['rows' => $rows->take($most)->map(fn (object $one): array => ['name' => self::name($what, $one->name), 'key' => (string) ($one->name ?? '-'), 'visitors' => (int) $one->visitors, 'visits' => (int) $one->visits, 'orders' => (int) $one->orders, 'seconds' => (int) round((float) $one->seconds)])->values()->all(), 'more' => $more];
    }

    public static function name(string $what, ?string $is): string
    {
        return match (true) {
            $is === null || $is === '' || $is === '-' => 'Not known',
            $what === 'kind' => Source::KINDS[$is] ?? $is,
            $what === 'country' => (string) (((array) config('app.countries'))[$is] ?? $is),
            $what === 'device' => ucfirst($is),
            $what === 'language' => class_exists(\Locale::class) ? (ucfirst((string) \Locale::getDisplayLanguage($is, 'en')) ?: $is) : $is,
            default => $is,
        };
    }

    /** How far visits get. @return list<array{name: string, many: int}> */
    public function way(): array
    {
        $is = $this->visits()->selectRaw('count(*) as n0, sum(step >= 1) as n1, sum(step >= 2) as n2, sum(step >= 3) as n3, sum(step >= 4) as n4, sum(step >= 5) as n5')->first();

        return array_map(fn (string $name, int $at): array => ['name' => $name, 'many' => (int) $is->{"n$at"}], ['Came to the shop', 'Looked at a product', 'Chose options', 'Opened the cart', 'Ordered', 'Paid'], range(0, 5));
    }

    /** What each source brought: the orders of this time, and everything they have paid until today. @return list<array{name: string, kind: string, orders: int, paid: int, first: float, since: float}> */
    public function money(string $currency, string $by = 'source'): array
    {
        $by = in_array($by, ['source', 'campaign', 'landing', 'country', 'kind'], true) ? $by : 'source';
        $items = DB::table('invoice_items as ii')->join('invoices as i', 'i.id', '=', 'ii.invoice_id')->join('services as s', fn ($join) => $join->on('s.id', '=', 'ii.reference_id')->where('ii.reference_type', Service::class))->where('i.status', Invoice::STATUS_PAID)->where('i.currency_code', $currency)
            ->groupBy('s.order_id')->selectRaw('s.order_id, sum(ii.price * ii.quantity) as since, min(i.id) as one');
        $first = DB::table('invoice_items')->groupBy('invoice_id')->selectRaw('invoice_id, sum(price * quantity) as sum');
        $ask = DB::table('ext_bxvisits_orders as o')->join('orders as r', 'r.id', '=', 'o.order_id')->where('r.currency_code', $currency)->whereBetween('o.at', [$this->from, $this->to])->leftJoinSub($items, 'm', 'm.order_id', '=', 'o.order_id')->leftJoinSub($first, 'f', 'f.invoice_id', '=', 'm.one');
        foreach (array_intersect_key($this->only, array_flip(['source', 'kind', 'campaign', 'landing', 'country', 'device'])) as $what => $is) {
            $is === '-' ? $ask->whereNull("o.$what") : $ask->where("o.$what", $is);
        }

        return $ask->selectRaw("o.$by as name, min(o.kind) as kind, count(*) as orders, count(m.order_id) as paid, coalesce(sum(least(coalesce(f.sum, 0), coalesce(m.since, 0))), 0) as first, coalesce(sum(m.since), 0) as since")->groupBy("o.$by")->orderByDesc('since')->orderByDesc('orders')->limit(50)->get()
            ->map(fn (object $one): array => ['name' => self::name($by, $one->name), 'kind' => Source::KINDS[$one->kind] ?? '', 'orders' => (int) $one->orders, 'paid' => (int) $one->paid, 'first' => round((float) $one->first, 2), 'since' => round((float) $one->since, 2)])->all();
    }

    /** @return list<string> */
    public static function currencies(): array
    {
        return DB::table('ext_bxvisits_orders as o')->join('orders as r', 'r.id', '=', 'o.order_id')->groupBy('r.currency_code')->orderByRaw('count(*) desc')->pluck('r.currency_code')->all() ?: [(string) config('settings.default_currency')];
    }

    /** Who is here now. @return array{many: int, pages: list<array{path: string, many: int}>} */
    public static function now(): array
    {
        $rows = DB::table('ext_bxvisits_visits')->where('last_at', '>', now()->subMinutes(5))->selectRaw('leaving as path, count(*) as many')->groupBy('leaving')->orderByDesc('many')->limit(50)->get();

        return ['many' => (int) $rows->sum('many'), 'pages' => $rows->take(5)->map(fn (object $one): array => ['path' => $one->path, 'many' => (int) $one->many])->all()];
    }

    /** Addresses that lead nowhere, or programs that read. @return list<array{name: string, extra: ?string, many: int, last: string}> */
    public function days(string $what, int $most = 100): array
    {
        return DB::table('ext_bxvisits_days')->where('what', $what)->whereBetween('day', [$this->from->toDateString(), $this->to->toDateString()])->groupBy('name')->selectRaw('name, max(extra) as extra, sum(many) as many, max(day) as last')->orderByDesc('many')->limit($most)->get()->map(fn (object $one): array => ['name' => $one->name, 'extra' => $one->extra, 'many' => (int) $one->many, 'last' => $one->last])->all();
    }

    /** What people answered to the question. @return array{asked: int, all: int, some: int, none: int} */
    public function said(): array
    {
        $rows = DB::table('ext_bxvisits_says')->whereBetween('at', [$this->from, $this->to])->selectRaw('`groups` as g, count(*) as n')->groupBy('g')->pluck('n', 'g');
        $whole = implode(',', Tags::groups());

        return ['asked' => (int) $rows->sum(), 'all' => (int) ($whole === '' ? 0 : ($rows[$whole] ?? 0)), 'none' => (int) ($rows[''] ?? 0), 'some' => (int) $rows->except(['', $whole])->sum()];
    }
}
