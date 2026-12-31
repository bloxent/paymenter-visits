@php
    $num = fn ($is): string => number_format((float) $is);
    $long = fn (int $s): string => $s >= 60 ? intdiv($s, 60).' min'.($s % 60 ? ' '.($s % 60).' s' : '') : "$s s";
    $change = function (float $now, float $was): string { if ($was <= 0) { return $now > 0 ? 'None in the time before' : ''; } $p = (int) round(($now - $was) / $was * 100); return $p === 0 ? 'As in the time before' : abs($p).' % '.($p > 0 ? 'more' : 'less').' than in the time before'; };
    use Paymenter\Extensions\Others\BloxentVisits\Admin\Pages\Visits; use Paymenter\Extensions\Others\BloxentVisits\Numbers; use Paymenter\Extensions\Others\BloxentVisits\Tags;
@endphp
<x-filament-panels::page>
@include('bxvisits::look')
<div class="bxw">
    <div class="bxw-set" role="tablist">@foreach (Visits::TABS as $key => $name)<button type="button" role="tab" class="bxw-key" aria-selected="{{ $on === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')">{{ $name }}</button>@endforeach</div>
    @if ($on !== 'links')
    <div class="bxw-row">
        <div class="bxw-set">@foreach (Numbers::TIMES as $key => $name)<button type="button" class="bxw-key" aria-pressed="{{ $n->time === $key ? 'true' : 'false' }}" aria-selected="{{ $n->time === $key ? 'true' : 'false' }}" wire:click="$set('time', '{{ $key }}')">{{ $name }}</button>@endforeach</div>
        @if ($on === 'numbers')<span wire:poll.30s.visible class="bxw-state {{ $here['many'] ? 'is-on' : 'is-off' }}">{{ $here['many'] ? $num($here['many']).($here['many'] === 1 ? ' person is' : ' people are').' here now' : 'Nobody is here now' }}</span>@endif
    </div>
    @endif
    @if ($only && in_array($on, ['numbers', 'money'], true))
    <div class="bxw-only">@foreach ($only as $what => $is)@isset(Numbers::LISTS[$what])<button type="button" wire:click="drop('{{ $what }}')" title="Show all again">{{ Numbers::LISTS[$what] }}: {{ Numbers::name($what, $is) }} <span aria-hidden="true">×</span></button>@endisset @endforeach</div>
    @endif

    @if ($on === 'numbers')
    <div class="bxw-four">
        <section class="bxw-box" style="gap: 0"><h2>Visitors</h2><p class="bxw-num">{{ $num($sums['visitors']) }}</p><p class="bxw-soft">{{ $change($sums['visitors'], $was['visitors']) }}</p></section>
        <section class="bxw-box" style="gap: 0"><h2>Pages they opened</h2><p class="bxw-num">{{ $num($sums['views']) }}</p><p class="bxw-soft">{{ $sums['visits'] ? number_format($sums['views'] / $sums['visits'], 1).' for each visit' : '' }}</p></section>
        <section class="bxw-box" style="gap: 0"><h2>Time in the shop</h2><p class="bxw-num">{{ $long($sums['seconds']) }}</p><p class="bxw-soft">{{ $sums['visits'] ? round($sums['single'] / $sums['visits'] * 100).' % saw one page only' : '' }}</p></section>
        <section class="bxw-box" style="gap: 0"><h2>Visits with an order</h2><p class="bxw-num">{{ $num($sums['orders']) }}</p><p class="bxw-soft">{{ $sums['visits'] ? number_format($sums['orders'] / $sums['visits'] * 100, 1).' % of all visits' : '' }}</p></section>
    </div>
    @if ($sums['visits'] || $was['visits'] || $only)
    @php($most = max(1, ...array_column($course, 'visitors')))
    <section class="bxw-box"><h2>Visitors</h2>
        <div class="bxw-chart" x-data="{ now: null }" x-on:mouseleave="now = null">
            <span class="bxw-zero" style="bottom: 0"></span>
            @foreach ($course as $i => $one)
            <button type="button" wire:key="c-{{ $time }}-{{ $one['at'] }}" x-on:mouseenter="now = {{ $i }}" x-on:focus="now = {{ $i }}" x-on:blur="now = null" aria-label="{{ $one['name'] }}: {{ $one['visitors'] }} visitors">
                <i style="bottom: 0; height: {{ round($one['visitors'] / $most * 100, 2) }}%"></i>
                <span class="bxw-tip" x-show="now === {{ $i }}" x-cloak><strong>{{ $one['name'] }}: {{ $num($one['visitors']) }}</strong>{{ $num($one['views']) }} pages opened</span>
            </button>
            @endforeach
        </div>
        <div class="bxw-days" aria-hidden="true">@php($every = max(1, (int) ceil(count($course) / 8)))@foreach ($course as $i => $one)@if ($i % $every === 0)<span style="flex: {{ min($every, count($course) - $i) }}; text-align: start">{{ str_replace('Week from ', '', $one['name']) }}</span>@endif @endforeach</div>
    </section>
    <div class="bxw-two">
        @foreach ($boxes as $at => $box)
        <section class="bxw-box" wire:key="box-{{ $at }}">
            <div class="bxw-row"><div class="bxw-set" role="tablist">@foreach (Visits::BOXES[$at] as $what)<button type="button" role="tab" class="bxw-key" aria-selected="{{ $box['what'] === $what ? 'true' : 'false' }}" wire:click="$set('lists.{{ $at }}', '{{ $what }}')">{{ Numbers::LISTS[$what] }}</button>@endforeach</div>@if ($box['rows'])<x-filament::link tag="button" color="gray" wire:click="table('{{ $box['what'] }}')">As a table</x-filament::link>@endif</div>
            @if ($box['rows'])
            @php($key = $box['what'] === 'page' ? 'visits' : 'visitors')
            @php($top = max(1, ...array_column($box['rows'], $key)))
            <div class="bxw-rows"><header><span>{{ Numbers::LISTS[$box['what']] }}</span><span>{{ $box['what'] === 'page' ? 'Opened' : 'Visitors' }}</span><span>{{ $box['what'] === 'page' ? 'Time' : 'Orders' }}</span></header>
                @foreach ($box['rows'] as $one)<button type="button" wire:key="r-{{ $box['what'] }}-{{ md5($one['key']) }}" wire:click="pick('{{ $box['what'] }}', @js($one['key']))" title="Only {{ $one['name'] }}"><i style="width: {{ round($one[$key] / $top * 100, 1) }}%"></i><span dir="auto">{{ $one['name'] }}</span><span>{{ $num($one[$key]) }}</span><span>{{ $box['what'] === 'page' ? ($one['seconds'] ? $long($one['seconds']) : '') : ($one['orders'] ? $num($one['orders']) : '') }}</span></button>@endforeach
            </div>
            @if ($box['more'] || isset($this->long[$at]))<div><x-filament::link tag="button" color="gray" wire:click="$set('long{{ isset($this->long[$at]) ? '' : '.'.$at }}', {{ isset($this->long[$at]) ? '[]' : '1' }})">{{ isset($this->long[$at]) ? 'Show less' : 'Show more' }}</x-filament::link></div>@endif
            @else<p class="bxw-soft">{{ $box['what'] === 'campaign' ? 'Nobody came by a campaign in this time. Make a link for one under "Links for campaigns".' : 'Nothing in this time.' }}</p>@endif
        </section>
        @endforeach
    </div>
    <section class="bxw-box"><h2>The way to an order</h2>
        <div class="bxw-rows">@foreach ($way as $i => $one)<div class="is-plain"><i style="width: {{ round($one['many'] / max(1, $way[0]['many']) * 100, 1) }}%"></i><span>{{ $one['name'] }}</span><span>{{ $num($one['many']) }}</span><span>{{ $i && $way[0]['many'] ? number_format($one['many'] / $way[0]['many'] * 100, 1).' %' : '' }}</span></div>@endforeach</div>
        <p class="bxw-soft">Counted for one visit. Who comes back another day to order is a new visit then: without cookies nobody can know that it was the same person.</p>
    </section>
    @else
    <section class="bxw-box"><h2>Nobody was here yet</h2><p class="bxw-soft">Visits is counting from now on. Open your shop in another browser, where you are not signed in, and you see yourself here. Your team is never counted.</p></section>
    @endif

    @elseif ($on === 'money')
    <section class="bxw-box">
        <div class="bxw-row"><div class="bxw-set">@foreach (['source' => 'Source', 'campaign' => 'Campaign', 'landing' => 'First page', 'country' => 'Country', 'kind' => 'Way'] as $key => $name)<button type="button" class="bxw-key" aria-selected="{{ $by === $key ? 'true' : 'false' }}" wire:click="$set('by', '{{ $key }}')">{{ $name }}</button>@endforeach</div>
        @if (count($codes) > 1)<div class="bxw-set">@foreach ($codes as $one)<button type="button" class="bxw-key" aria-selected="{{ $code === $one ? 'true' : 'false' }}" wire:click="$set('currency', '{{ $one }}')">{{ $one }}</button>@endforeach</div>@endif</div>
        @if ($rows)
        <div class="bxw-wide"><table><thead><tr><th>{{ ['campaign' => 'Campaign', 'landing' => 'First page', 'country' => 'Country', 'kind' => 'Way'][$by] ?? 'Source' }}</th><th class="is-sum">Orders</th><th class="is-sum">Paid</th><th class="is-sum">First bills</th><th class="is-sum">Everything until today</th></tr></thead><tbody>
            @foreach ($rows as $one)<tr><td>{{ $one['name'] }}</td><td class="is-sum">{{ $num($one['orders']) }}</td><td class="is-sum">{{ $num($one['paid']) }}</td><td class="is-sum">{{ number_format($one['first'], 2) }} {{ $code }}</td><td class="is-sum"><b>{{ number_format($one['since'], 2) }} {{ $code }}</b></td></tr>@endforeach
        </tbody></table></div>
        @else<p class="bxw-soft">No orders in this time.</p>@endif
        <p class="bxw-soft">Orders of the chosen time, and all they have paid since. A server somebody keeps for a year counts for the place they came from, every month again. With tax.</p>
    </section>

    @elseif ($on === 'links')
    <section class="bxw-box" x-data="{ page: @js(url('/')), source: '', medium: '', campaign: '', done: false, get link() { try { const u = new URL(this.page); for (const k of ['source', 'medium', 'campaign']) if (this[k].trim()) u.searchParams.set('utm_' + k, this[k].trim()); return u.href; } catch { return ''; } } }" x-effect="link; done = false">
        <h2>A link that says where it stands</h2><p class="bxw-soft">Use a different one for each video, each ad and each letter. Then Visits shows what each of them brought.</p>
        <div class="bxw-fields is-wide">
            <label>Page of your shop<input type="url" x-model="page" dir="ltr"></label>
            <label>Where the link stands<input type="text" x-model="source" placeholder="youtube" maxlength="80"></label>
            <label>What it is<input type="text" x-model="medium" list="bxw-medium" placeholder="video" maxlength="60"><datalist id="bxw-medium"><option value="cpc">a paid ad</option><option value="email">a letter</option><option value="social">a post</option><option value="video"></option><option value="banner"></option></datalist></label>
            <label>Name of the campaign<input type="text" x-model="campaign" placeholder="summer" maxlength="80"></label>
        </div>
        <p class="bxw-link" dir="ltr" x-text="link || 'The page needs a whole address, like https://example.com/products'"></p>
        <div class="bxw-row"><x-filament::button x-on:click="link && navigator.clipboard?.writeText(link).then(() => done = true)"><span x-text="done ? 'Copied' : 'Copy the link'">Copy the link</span></x-filament::button><span class="bxw-soft">"cpc" counts as an ad, "email" as a letter.</span></div>
    </section>

    @elseif ($on === 'nowhere')
    <section class="bxw-box"><h2>Addresses that lead nowhere</h2>
        @if ($rows)<div class="bxw-wide"><table><thead><tr><th>Address</th><th>The link stands on</th><th class="is-sum">How often</th><th class="is-sum">Last</th></tr></thead><tbody>@foreach ($rows as $one)<tr><td dir="ltr" style="text-align: start">{{ $one['name'] }}</td><td>{{ $one['extra'] ?? 'Not known' }}</td><td class="is-sum">{{ $num($one['many']) }}</td><td class="is-sum">{{ \Illuminate\Support\Carbon::parse($one['last'])->format('j M') }}</td></tr>@endforeach</tbody></table></div>
        @else<p class="bxw-soft">Nobody met a page that is not there. That is how it should be.</p>@endif
        <p class="bxw-soft">Correct the link where it stands, or lead the old address to a new one. With Bloxent Pages that is one line under "Moved addresses".</p>
    </section>

    @elseif ($on === 'readers')
    <section class="bxw-box"><h2>Programs that read your shop</h2>
        @if ($rows)<div class="bxw-wide"><table><thead><tr><th>Who</th><th>What for</th><th class="is-sum">Pages read</th><th class="is-sum">Last</th></tr></thead><tbody>@foreach ($rows as $one)<tr><td>{{ $one['name'] }}</td><td>{{ ['search' => 'To be found in the search', 'answers' => 'To answer somebody who asked', 'learning' => 'To learn from it', 'preview' => 'Somebody shared a link', 'tools' => 'A tool for site owners'][$one['extra']] ?? '' }}</td><td class="is-sum">{{ $num($one['many']) }}</td><td class="is-sum">{{ \Illuminate\Support\Carbon::parse($one['last'])->format('j M') }}</td></tr>@endforeach</tbody></table></div>
        @else<p class="bxw-soft">None came in this time. Register your shop at the search engines, and show them that it is yours under "Services and cookies".</p>@endif
        <p class="bxw-soft">They say themselves who they are. A shop that is read is one that can be found, and one an AI can name when somebody asks for hosting.</p>
    </section>

    @else
    <div class="bxw-two">
        @foreach (['numbers' => 'Numbers', 'ads' => 'Ads'] as $group => $title)
        <section class="bxw-box"><h2>{{ $title }}</h2><ul class="bxw-list">
            @foreach (Tags::ALL as $name => $one)@continue($one[0] !== $group)<li><div style="align-items: center"><span><b>{{ $one[1] }}</b><br><span class="bxw-state {{ $tags[$name]['on'] ? 'is-on' : 'is-off' }}">{{ $tags[$name]['on'] ? ($tags[$name]['asks'] ? 'On, after a yes' : 'On, for everybody') : 'Off' }}</span></span>@if ($may){{ ($this->tagAction)(['name' => $name]) }}@endif</div></li>@endforeach
        </ul></section>
        @endforeach
        <section class="bxw-box"><h2>More</h2><ul class="bxw-list">
            @foreach (['proofs' => ['Show that this site is yours', 'Google Search Console, Bing, Yandex, Baidu, Naver, Pinterest, Meta'], 'own' => ['Code of your own', 'For everything that is not in this list']] as $name => [$title, $say])<li><div style="align-items: center"><span><b>{{ $title }}</b><br><span class="bxw-soft">{{ $say }}</span><br><span class="bxw-state {{ $tags[$name]['on'] ? 'is-on' : 'is-off' }}">{{ $tags[$name]['on'] ? 'On' : 'Off' }}</span></span>@if ($may){{ ($this->tagAction)(['name' => $name]) }}@endif</div></li>@endforeach
        </ul></section>
        <section class="bxw-box"><h2>What visitors answered</h2>
            @if (Tags::asked() === '')<p class="bxw-soft">Nothing is on that has to be asked for, so nobody sees a question. Visits itself needs none: it keeps nothing in the browser and does not know who somebody was.</p>
            @elseif ($said['asked'])<div class="bxw-rows">@foreach (['all' => 'Allowed all', 'some' => 'Allowed a part', 'none' => 'Only what is needed'] as $key => $name)<div class="is-plain"><i style="width: {{ round($said[$key] / $said['asked'] * 100, 1) }}%"></i><span>{{ $name }}</span><span>{{ $num($said[$key]) }}</span><span>{{ round($said[$key] / $said['asked'] * 100) }} %</span></div>@endforeach</div>
            @else<p class="bxw-soft">Nobody has answered in this time.</p>@endif
            <p class="bxw-soft">Visitors read what this means on <a href="{{ route('bxvisits.cookies') }}" target="_blank" style="text-decoration: underline">a page of its own</a>, in seven languages, and change their answer there or at the foot of every page.</p>
        </section>
    </div>
    @endif
    <p class="bxw-by" dir="ltr">Bloxent Visits by <a href="https://zrzur.com" target="_blank" rel="noopener">zrzur.com</a></p>
</div>
</x-filament-panels::page>
