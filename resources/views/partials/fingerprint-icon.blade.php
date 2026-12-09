{{-- resources/views/partials/fingerprint-icon.blade.php --}}
{{-- Neat fingerprint icon — clean evenly spaced version --}}
{{-- Usage: @include('partials.fingerprint-icon') or @include('partials.fingerprint-icon', ['class' => 'h-8 w-8']) --}}
<svg class="fp-icon {{ $class ?? '' }}" viewBox="0 0 100 100" width="48" height="48" fill="none"
     stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
  <path d="M56.00 55.50A3.5 4.5 0 1 1 54.25 56.10"/>
  <path d="M51.58 69.34A10 11 0 1 1 63.66 53.50"/>
  <path d="M44.25 73.56A17 19 0 1 1 70.74 61.30"/>
  <path d="M41.86 79.56A24 26 0 0 1 29.45 47.11"/>
  <path d="M33.09 39.99A24 26 0 0 1 67.43 36.08"/>
  <path d="M72.78 43.00A24 26 0 0 1 64.00 78.52"/>
  <path d="M54.09 81.90A24 26 0 0 1 29.45 64.89"/>
  <path d="M34.50 82.58A31 33 0 0 1 19.12 56.88"/>
  <path d="M19.68 47.14A31 33 0 0 1 44.62 21.50"/>
  <path d="M54.31 21.32A31 33 0 0 1 79.94 45.46"/>
  <path d="M80.88 56.88A31 33 0 0 1 58.02 85.88"/>
  <path d="M47.30 86.87A31 33 0 0 1 23.15 70.50"/>
  <path d="M23.57 82.64A38 40 0 0 1 10.58 58.95"/>
  <path d="M10.14 48.51A38 40 0 0 1 27.86 18.08"/>
  <path d="M38.16 13.36A38 40 0 0 1 74.87 23.72"/>
  <path d="M81.55 33.22A38 40 0 0 1 80.91 72.00"/>
  <path d="M72.43 82.64A38 40 0 0 1 35.00 89.59"/>
</svg>
