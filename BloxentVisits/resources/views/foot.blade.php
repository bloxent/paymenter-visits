@if ($is['ask'] !== '')
@include('bxvisits::kit')
@once('bxv')
<style>.bxv-ask { position: fixed; z-index: 60; inset-inline: 1rem; bottom: 1rem; max-width: 34rem; max-height: calc(100dvh - 2rem); overflow-y: auto; margin-inline-start: auto; box-shadow: 0 1rem 3rem rgb(0 0 0 / .35); animation: bxv-in .28s cubic-bezier(.2, .8, .3, 1); } .bxv-ask [hidden] { display: none; } .bxv-keys { display: grid; gap: .6rem; } @media (min-width: 34rem) { .bxv-keys { grid-template-columns: repeat(3, minmax(0, 1fr)); } } .bxv-ask label { display: grid; grid-template-columns: auto minmax(0, 1fr); gap: .7rem; align-items: start; padding-block: .25rem; } .bxv-ask label input { margin-top: .2rem !important; } .bxv-keys button { width: 100%; justify-content: center; } .bxv-foot { width: 100%; text-align: center; padding: 0 1rem 1rem; font-size: .875rem; color: var(--color-muted); } @keyframes bxv-in { from { opacity: 0; transform: translateY(1rem); } } @media (prefers-reduced-motion: reduce) { .bxv-ask { animation: none; } }</style>
@endonce
<template id="bxv-ask"><section class="bx bx-box bxv-ask" role="dialog" aria-labelledby="bxv-title">
    <div class="bx-stack is-close"><h2 id="bxv-title" class="bx-head">{{ __('bxvisits::t.ask') }}</h2><p class="bx-quiet">{{ __('bxvisits::t.ask_why') }} <a class="bx-link" href="{{ route('bxvisits.cookies') }}">{{ __('bxvisits::t.more') }}</a></p></div>
    <div class="bx-stack is-close" data-bxv-more hidden>
        <label><input type="checkbox" checked disabled><span><b>{{ __('bxvisits::t.need') }}</b> <span class="bx-quiet">{{ __('bxvisits::t.need_what') }}</span></span></label>
        @foreach (\Paymenter\Extensions\Others\BloxentVisits\Tags::groups() as $one)<label><input type="checkbox" value="{{ $one }}"><span><b>{{ __("bxvisits::t.$one") }}</b> <span class="bx-quiet">{{ __("bxvisits::t.{$one}_what") }}</span></span></label>@endforeach
    </div>
    <div class="bxv-keys"><x-button.secondary type="button" data-bxv="none">{{ __('bxvisits::t.none') }}</x-button.secondary><x-button.secondary type="button" data-bxv="choose">{{ __('bxvisits::t.choose') }}</x-button.secondary><x-button.secondary type="button" data-bxv="save" hidden>{{ __('bxvisits::t.save') }}</x-button.secondary><x-button.secondary type="button" data-bxv="all">{{ __('bxvisits::t.all') }}</x-button.secondary></div>
</section></template>
<template id="bxv-link"><p class="bxv-foot" data-bxv-foot><button type="button" class="bx-link" data-bxv-open>{{ __('bxvisits::t.change') }}</button></p></template>
@endif
<script type="application/json" id="bxv-is">@json($is, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE)</script>
<script src="{{ route('bxvisits.js', absolute: false) }}?v={{ $v }}" defer data-navigate-once></script>
