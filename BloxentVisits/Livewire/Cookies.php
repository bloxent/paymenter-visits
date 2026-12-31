<?php

namespace Paymenter\Extensions\Others\BloxentVisits\Livewire;

use App\Livewire\Component;
use Illuminate\Contracts\View\View;
use Paymenter\Extensions\Others\BloxentVisits\Tags;

/** What this shop keeps in a browser, and who else gets to know something. */
class Cookies extends Component
{
    public function render(): View
    {
        $list = [];
        foreach (Tags::on() as $name => $is) {
            if (isset(Tags::ALL[$name])) {
                [$group, $title, $by, $days] = Tags::ALL[$name];
                $list[$is['asks'] ? $group : 'always'][] = ['title' => $title, 'by' => $by ?: (string) parse_url($is['data']['url'] ?? '', PHP_URL_HOST), 'days' => $is['asks'] ? $days : 0];
            }
        }
        foreach ((Tags::on()['own']['data'] ?? []) as $group => $code) {
            $group !== 'always' && $list[$group] ??= [];
        }

        return view('bxvisits::cookies', ['list' => $list, 'asks' => Tags::asked() !== ''])->layoutData(['title' => __('bxvisits::t.cookies')]);
    }
}
