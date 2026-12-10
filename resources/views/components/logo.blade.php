{{--
    Brand logo <img> with graceful text fallback when the asset is missing.
    Usage: <x-logo brand="MTN" class="h-5 w-5" />
--}}
@props([
    'brand',
    'class' => 'h-6 w-6',
    'title' => null,
])

@php($file = \App\Support\BrandLogos::fileFor($brand))

@if ($file)
    <img src="{{ asset('images/brands/'.$file) }}" alt="{{ strtoupper($brand) }} logo"
         title="{{ $title ?? strtoupper($brand) }}" loading="lazy" width="24" height="24"
         {{ $attributes->merge(['class' => $class.' object-contain']) }}>
@else
    <span {{ $attributes->merge(['class' => $class.' flex items-center justify-center rounded-md bg-slate-100 text-[8px] font-extrabold text-slate-400 dark:bg-slate-800']) }}
          title="{{ $title ?? strtoupper($brand) }}">
        {{ strtoupper(substr(trim($brand), 0, 2)) }}
    </span>
@endif
