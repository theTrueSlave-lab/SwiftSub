<x-mail::message>
# SwiftSub Admin Alert

{{ $alertMessage }}

---

**Details:**
@foreach($context as $key => $value)
- **{{ $key }}:** {{ is_array($value) ? json_encode($value) : $value }}
@endforeach

Time: {{ now()->toDateTimeString() }} Africa/Lagos
App: {{ config('app.name') }} - {{ config('app.url') }}

This is an automated system notification from SwiftSub.

Thanks,
{{ config('app.name') }} System
</x-mail::message>
