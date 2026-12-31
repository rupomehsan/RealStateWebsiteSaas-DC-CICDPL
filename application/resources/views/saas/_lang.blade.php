{{-- EN / বাং switch of the platform's own pages. Plain links: the "locale:url" middleware reads ?lang= and remembers it. --}}
@once
<style>
    .lang{display:inline-flex;flex:none;background:#eef2f7;border-radius:99px;padding:3px;font-size:13.5px;font-weight:600;line-height:1.4}
    .lang a{padding:4px 11px;border-radius:99px;color:#5b6b82;text-decoration:none;margin:0}
    .lang a.on,header .lang a.on{background:#0f766e;color:#fff}
</style>
@endonce
<span class="lang" role="group" aria-label="{{ __('ভাষা') }}">
    @foreach(['en' => ['EN', 'English'], 'bn' => ['বাং', 'বাংলা']] as $code => [$short, $name])
        <a href="{{ request()->fullUrlWithQuery(['lang' => $code]) }}" lang="{{ $code }}" title="{{ $name }}" rel="nofollow" @if(app()->getLocale() === $code) class="on" aria-current="true" @endif>{{ $short }}</a>
    @endforeach
</span>
