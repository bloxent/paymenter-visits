<?php

namespace Paymenter\Extensions\Others\BloxentVisits;

use App\Attributes\ExtensionMeta;
use App\Classes\Extension\Extension;
use App\Events\CartItem\Created as Chosen;
use App\Events\Invoice\Paid;
use App\Events\Order\Created as Ordered;
use App\Events\User\Created as Joined;
use App\Helpers\ExtensionHelper;
use App\Models\Service;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\View;
use Livewire\Livewire;
use Paymenter\Extensions\Others\BloxentVisits\Livewire\Cookies;
use Throwable;

#[ExtensionMeta(
    name: 'Visits',
    description: 'Who comes to your shop, from where, and what they buy. Counts without cookies, and asks visitors before Google, Meta and others are loaded.',
    version: '1.0.0',
    author: 'Bloxent by Zrzur',
    url: 'https://github.com/bloxent/paymenter-visits',
    icon: 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAxMjggMTI4IiBmaWxsPSJub25lIj48cGF0aCBkPSJNMzQgMTZjMTMgMCAyMCAxMyAyMCAyOCAwIDktMyAxNS00IDIxSDIyYy0yLTctNi0xMy02LTIzIDAtMTUgNi0yNiAxOC0yNloiIGZpbGw9IiM4RTg3RTAiLz48cGF0aCBkPSJNMjIgNzJoMjdjMCAxMi00IDIwLTEzIDIwcy0xNC04LTE0LTIwWiIgZmlsbD0iIzU3NTE5OSIvPjxwYXRoIGQ9Ik05NCAzNmMxMiAwIDE4IDExIDE4IDI2IDAgMTAtNCAxNi02IDIzSDc4Yy0xLTYtNC0xMi00LTIxIDAtMTUgNy0yOCAyMC0yOFoiIGZpbGw9IiNGMkFCNjIiLz48cGF0aCBkPSJNNzkgOTJoMjdjMCAxMi01IDIwLTE0IDIwcy0xMy04LTEzLTIwWiIgZmlsbD0iI0M5N0YzQiIvPjwvc3ZnPg=='
)]
class BloxentVisits extends Extension
{
    private const string PATH = 'extensions/Others/BloxentVisits/database/migrations';

    public function getConfig($values = []): array
    {
        return [
            ['name' => 'keep', 'type' => 'number', 'label' => 'Months to keep visits', 'default' => 13, 'min_value' => 1, 'max_value' => 60, 'required' => true, 'description' => '13 months let you compare with the year before.'],
            ['name' => 'respect', 'type' => 'checkbox', 'label' => 'Do not count people whose browser asks not to be followed', 'default' => true, 'required' => false, 'description' => 'No service of others is loaded for them either way before they say yes.'],
            ['name' => 'again', 'type' => 'number', 'label' => 'Days until somebody is asked again', 'default' => 365, 'min_value' => 30, 'max_value' => 395, 'required' => true, 'description' => 'They are also asked when you turn on another service.'],
        ];
    }

    public function boot(): void
    {
        Track::$set = ['keep' => max(1, (int) ($this->config('keep') ?: 13)), 'respect' => (bool) ($this->config('respect') ?? true), 'again' => max(30, (int) ($this->config('again') ?: 365))];
        View::addNamespace('bxvisits', __DIR__.'/resources/views');
        Lang::addNamespace('bxvisits', __DIR__.'/lang');
        Livewire::component('bxvisits.cookies', Cookies::class);
        Event::listen('permissions', fn (): array => ['admin.bxvisits.view' => 'See visits, and where orders come from', 'admin.bxvisits.update' => 'Turn on services of others in the shop, and put own code into its pages']);

        // Without a session: counting never waits for one and never makes one.
        Route::middleware('throttle:240,1')->group(function (): void {
            Route::post('/bxv/hello', fn (): Response => Track::hear(request()))->name('bxvisits.hello');
            Route::post('/bxv/say', fn (): Response => News::say(request()))->name('bxvisits.say');
            Route::get('/bxv.js', fn (): Response => new Response((string) file_get_contents(__DIR__.'/resources/visits.js'), 200, ['Content-Type' => 'text/javascript; charset=utf-8', 'Cache-Control' => 'public, max-age=31536000, immutable']))->name('bxvisits.js');
            Route::get('/ads.txt', fn (): Response => ($id = Tags::on()['adsense']['data']['id'] ?? null) ? new Response('google.com, '.substr($id, 3).", DIRECT, f08c47fec0942fa0\n", 200, ['Content-Type' => 'text/plain; charset=utf-8']) : abort(404))->name('bxvisits.ads');
        });
        Route::middleware(['web', 'auth', 'throttle:60,1'])->post('/bxv/news', [News::class, 'tell'])->name('bxvisits.news');
        Route::middleware('web')->get('/cookies', Cookies::class)->name('bxvisits.cookies');

        Event::listen('head', fn (): ?array => ($proofs = Tags::on()['proofs']['data'] ?? []) ? ['view' => view('bxvisits::proofs', ['proofs' => $proofs])] : null);
        Event::listen('footer', fn (): array => ['view' => view('bxvisits::foot', ['is' => Tags::page(Auth::user()), 'v' => substr(md5_file(__DIR__.'/resources/visits.js'), 0, 8)])]);

        // Counting must never stand in the way of an order.
        $calmly = function (callable $do): void {
            try {
                $do();
            } catch (Throwable $e) {
                report($e);
            }
        };
        $team = fn (): bool => Filament::getCurrentPanel()?->getId() === 'admin' || (bool) Auth::user()?->role_id || request()->is('api/*');
        Event::listen(Chosen::class, fn () => $calmly(fn () => $team() || Track::step(Track::CART)));
        Event::listen(Ordered::class, fn (Ordered $event) => $calmly(fn () => Track::ordered($event->order, $team())));
        Event::listen(Joined::class, fn () => $calmly(function () use ($team): void {
            if (! $team() && ! app()->runningInConsole()) {
                Track::joined();
                request()->hasSession() && session()->put('bxvisits-joined', true);
            }
        }));
        Event::listen(Paid::class, fn (Paid $event) => $calmly(fn () => Track::paid(DB::table('invoice_items as ii')->join('services as s', 's.id', '=', 'ii.reference_id')->where(['ii.reference_type' => Service::class, 'ii.invoice_id' => $event->invoice->id])->whereNotNull('s.order_id')->distinct()->pluck('s.order_id')->all())));
        Event::listen(RequestHandled::class, fn (RequestHandled $event) => $calmly(fn () => Track::answered($event->request, $event->response->getStatusCode(), (string) $event->response->headers->get('Content-Type'))));
        if (app()->runningInConsole()) {
            Schedule::call(fn () => Track::tidy())->name('bxvisits-tidy')->dailyAt('00:10')->onOneServer();
        }

        Event::listen('bxguard.data', fn (User $user): array => ['visits' => DB::table('ext_bxvisits_orders')->where('user_id', $user->id)->get(['order_id', 'source', 'medium', 'campaign', 'landing', 'country', 'device', 'at'])->toArray()]);
        Event::listen('bxguard.forget', fn (User $user) => DB::table('ext_bxvisits_orders')->where('user_id', $user->id)->delete());
    }

    public function installed(): void
    {
        ExtensionHelper::runMigrations(self::PATH);
    }

    public function upgraded($old = null): void
    {
        ExtensionHelper::runMigrations(self::PATH);
    }

    public function uninstalled(): void
    {
        ExtensionHelper::rollbackMigrations(self::PATH);
    }
}
