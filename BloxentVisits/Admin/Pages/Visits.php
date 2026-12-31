<?php

namespace Paymenter\Extensions\Others\BloxentVisits\Admin\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Exceptions\Halt;
use Livewire\Attributes\Url;
use Paymenter\Extensions\Others\BloxentVisits\Numbers;
use Paymenter\Extensions\Others\BloxentVisits\Refused;
use Paymenter\Extensions\Others\BloxentVisits\Tags;

/** Who comes, from where, and what they buy. */
class Visits extends Page
{
    public const array TABS = ['numbers' => 'Numbers', 'money' => 'Orders by source', 'links' => 'Links for campaigns', 'nowhere' => 'Lead nowhere', 'readers' => 'Search engines and AI', 'services' => 'Services and cookies'];

    /** Lists that stand together in one box. */
    public const array BOXES = [['source', 'kind', 'campaign'], ['page', 'landing', 'leaving'], ['country', 'language'], ['device', 'browser', 'system']];

    protected string $view = 'bxvisits::visits';

    protected static string|\BackedEnum|null $navigationIcon = 'ri-footprint-line';

    protected static ?string $title = 'Visits';

    protected static ?string $slug = 'bloxent-visits';

    #[Url]
    public string $tab = 'numbers';

    #[Url]
    public string $time = 'month';

    #[Url]
    public string $by = 'source';

    #[Url]
    public string $currency = '';

    /** @var array<string, string> */
    #[Url]
    public array $only = [];

    /** @var array<int, string> */
    public array $lists = ['source', 'page', 'country', 'device'];

    /** @var array<int, int> */
    public array $long = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasPermission('admin.bxvisits.view');
    }

    public function pick(string $what, string $is): void
    {
        if (isset(Numbers::LISTS[$what]) && mb_strlen($is) <= 190) {
            $this->only[$what] = $is;
        }
    }

    public function drop(string $what): void
    {
        unset($this->only[$what]);
    }

    private function numbers(): Numbers
    {
        abort_unless(self::canAccess(), 403);

        return new Numbers(isset(Numbers::TIMES[$this->time]) ? $this->time : 'month', $this->only);
    }

    /** One list as a table, all of it. */
    public function table(string $what)
    {
        $rows = $this->numbers()->list($what, 5000)['rows'];

        return response()->streamDownload(function () use ($rows, $what) {
            $out = fopen('php://output', 'wb');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [Numbers::LISTS[$what] ?? 'Source', 'visitors', 'visits', 'orders', 'seconds'], ',', '"', '');
            foreach ($rows as $one) {
                fputcsv($out, [preg_match('/^[=+\-@\t\r]/', $one['name']) ? "'$one[name]" : $one['name'], $one['visitors'], $one['visits'], $one['orders'], $one['seconds']], ',', '"', '');
            }
            fclose($out);
        }, 'visits-'.(isset(Numbers::LISTS[$what]) ? $what : 'source').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function tagAction(): Action
    {
        $name = fn (array $arguments): string => (string) ($arguments['name'] ?? '');

        return Action::make('tag')->label('Set up')->size('sm')->color('gray')->authorize(fn (): bool => auth()->user()->hasPermission('admin.bxvisits.update'))
            ->modalHeading(fn (array $arguments): string => match ($name($arguments)) { 'proofs' => 'Show that this site is yours', 'own' => 'Code of your own', default => Tags::ALL[$name($arguments)][1] ?? '' })
            ->modalDescription(fn (array $arguments): string => match ($name($arguments)) {
                'proofs' => 'Search engines give you a line like <meta name="…" content="abc">. Put in only what stands after content.',
                'own' => 'It runs in every page of the shop, also where people sign in and pay. Put in only what you trust.',
                'adsense' => 'The file ads.txt comes with it. Where the ads stand, you choose at Google.',
                'gtm' => 'What stands in your container is not known here. It gets the consent of the visitor the way Google wants it.',
                default => '',
            })
            ->fillForm(fn (array $arguments): array => ['on' => ($is = Tags::one($name($arguments)))['on'], 'asks' => $is['asks']] + $is['data'])
            ->schema(function (array $arguments) use ($name): array {
                $tag = $name($arguments);
                $fields = [Toggle::make('on')->label('Turned on')->default(true)];
                foreach (Tags::ALL[$tag][4] ?? [] as $key => [$label, , $like, $needed]) {
                    $fields[] = TextInput::make($key)->label($label)->placeholder($like)->maxLength(190)->helperText($needed ? null : 'Not needed');
                }
                foreach ($tag === 'proofs' ? Tags::PROOFS : [] as $key => [$label]) {
                    $fields[] = TextInput::make($key)->label($label)->maxLength(120);
                }
                if ($tag === 'own') {
                    foreach (['numbers' => 'When numbers are allowed', 'ads' => 'When ads are allowed', 'always' => 'Always, without asking'] as $key => $label) {
                        $fields[] = Textarea::make($key)->label($label)->rows(5)->maxLength(20000)->extraInputAttributes(['spellcheck' => 'false', 'dir' => 'ltr']);
                    }
                }
                isset(Tags::ALL[$tag]) && $fields[] = Toggle::make('asks')->label('Ask visitors first')->default(true)->helperText(in_array($tag, ['matomo', 'plausible', 'umami'], true) ? 'It works without cookies when you turn this off. Whether you may do that, your lawyer knows.' : 'In the EU, the United Kingdom and Switzerland you have to ask for this one.');

                return $fields;
            })
            ->action(function (array $data, array $arguments) use ($name): void {
                abort_unless(auth()->user()->hasPermission('admin.bxvisits.update'), 403);
                try {
                    Tags::save($name($arguments), (bool) $data['on'], (bool) ($data['asks'] ?? true), $data);
                    Notification::make()->title('Saved')->success()->send();
                } catch (Refused $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();
                    throw new Halt;
                }
            });
    }

    protected function getViewData(): array
    {
        $tab = isset(self::TABS[$this->tab]) ? $this->tab : 'numbers';
        $n = $this->numbers();
        $data = ['n' => $n, 'now' => null, 'on' => $tab, 'may' => (bool) auth()->user()?->hasPermission('admin.bxvisits.update')];

        return $data + match ($tab) {
            'numbers' => ['here' => Numbers::now(), 'sums' => $n->sums(), 'was' => $n->before()->sums(), 'course' => $n->course(), 'way' => $n->way(), 'boxes' => array_map(function (int $at) use ($n): array {
                $what = in_array($this->lists[$at] ?? '', self::BOXES[$at], true) ? $this->lists[$at] : self::BOXES[$at][0];

                return ['what' => $what] + $n->list($what, isset($this->long[$at]) ? 60 : 8);
            }, array_keys(self::BOXES))],
            'money' => ['codes' => $codes = Numbers::currencies(), 'code' => $code = in_array($this->currency, $codes, true) ? $this->currency : $codes[0], 'rows' => $n->money($code, $this->by)],
            'nowhere' => ['rows' => $n->days('nowhere')],
            'readers' => ['rows' => $n->days('reader')],
            'services' => ['said' => $n->said(), 'tags' => array_map(Tags::one(...), array_combine($all = [...array_keys(Tags::ALL), 'proofs', 'own'], $all))],
            default => [],
        };
    }
}
