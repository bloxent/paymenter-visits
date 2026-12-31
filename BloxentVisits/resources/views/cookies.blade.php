<div class="bx bx-page">
    @include('bxvisits::kit')
    <div class="bx-stack bx-text">
        <h1 class="bx-title">{{ __('bxvisits::t.cookies') }}</h1>
        <p>{{ __('bxvisits::t.intro') }}</p>
        @if ($asks)<div><x-button.primary type="button" data-bxv-open>{{ __('bxvisits::t.change') }}</x-button.primary></div>@endif
        <section class="bx-box bx-stack is-close"><h2 class="bx-head">{{ __('bxvisits::t.need') }}</h2><p class="bx-quiet">{{ __('bxvisits::t.need_long') }}</p></section>
        <section class="bx-box bx-stack is-close"><h2 class="bx-head">{{ __('bxvisits::t.own') }}</h2><p class="bx-quiet">{{ __('bxvisits::t.own_long', ['months' => \Paymenter\Extensions\Others\BloxentVisits\Track::$set['keep']]) }}</p></section>
        @foreach (['always', 'numbers', 'ads'] as $group)@continue(! isset($list[$group]))
        <section class="bx-box bx-stack"><div class="bx-stack is-close"><h2 class="bx-head">{{ __("bxvisits::t.$group") }}</h2><p class="bx-quiet">{{ __("bxvisits::t.{$group}_what") }}</p></div>
            @if ($list[$group])<ul class="bx-list">@foreach ($list[$group] as $one)<li><b>{{ $one['title'] }}</b><p class="bx-quiet">{{ $one['by'] }}{{ $one['by'] && $one['days'] ? ', ' : '' }}{{ $one['days'] ? __('bxvisits::t.days', ['days' => $one['days']]) : '' }}</p></li>@endforeach</ul>@endif
        </section>
        @endforeach
    </div>
</div>
