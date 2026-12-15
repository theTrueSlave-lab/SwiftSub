<x-mail::layout>
{{-- Login alert — uses Laravel's built-in markdown mail components --}}

<x-slot:header>
    <h2 style="margin:0; color:{{ config('design.primary') }}; font-weight:800;">Swift<span style="color:{{ config('design.brand') }};">Sub</span></h2>
</x-slot:header>

## New sign-in to your account

Hi {{ $user->name }},

A successful sign-in to your **SwiftSub** account just happened:

| | |
|---|---|
| **Date &amp; time** | {{ now()->format('l, j M Y \a\t H:i') }} |
| **IP address** | {{ $ip ?: 'unknown' }} |
| **Device** | {{ $device }} |

If this was you, no action is needed — this email is sent every time you log in.

**If this wasn't you:** change your password immediately, then contact SwiftSub support with this email.

<x-slot:footer>
    SwiftSub · swiftsubvtu.com.ng · Your one-stop shop for data, airtime &amp; bills
</x-slot:footer>
</x-mail::layout>
