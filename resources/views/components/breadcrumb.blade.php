@props([
	'title',
	'bg' => null,
	'page' => null,
	'items' => [],
	'current' => null,
	'h1' => null,
])

@php
    // Banner files are listed and replaced from /admin/website-media (theme breadcrumb slots).
    $bg = $bg ?: frontend_breadcrumb_image($page);
    $current = $current ?? $title;
    // Prefer SEO H1 when set; otherwise fall back to current (then title).
    $seoH1 = $h1 ?? (is_array($seo ?? null) ? ($seo['h1'] ?? null) : null);
    $heading = filled($seoH1) ? $seoH1 : $current;
@endphp

<div {{ $attributes->merge(['class' => 'breadcumb-wrapper background-image']) }} @if($bg) style="background-image: url('{{ $bg }}');" @endif>
    <div class="container">
        <div class="breadcumb-content">
            <h1 class="breadcumb-title">{{ $heading }}</h1>
            {{ $slot }}
            <ul class="breadcumb-menu">
                <li><a href="{{ frontend_route('frontend.home') }}">{{ __('main.home') }}</a></li>
                @foreach($items as $item)
                    <li>
                        @if(! empty($item['url']))
                            <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                        @else
                            {{ $item['label'] }}
                        @endif
                    </li>
                @endforeach
                <li>{{ $current }}</li>
            </ul>
        </div>
    </div>
</div>
