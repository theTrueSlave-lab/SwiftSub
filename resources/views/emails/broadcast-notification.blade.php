<x-mail::message>
# {{ $notification->title }}

Hello {{ $user->name }},

{{ $notification->body }}

<x-mail::panel>
**Type:** {{ strtoupper($notification->type) }}  
**Date:** {{ $notification->created_at->format('d M Y, H:i:s') }}  
**Reference:** Notification #{{ $notification->id }}
</x-mail::panel>

You can view all notifications in your SwiftSub dashboard.

<x-mail::button :url="config('app.url').'/notifications'">
View Notifications
</x-mail::button>

Thanks for using SwiftSub!<br>
{{ config('app.name') }}

<x-mail::subcopy>
You received this because you are registered on SwiftSub ({{ $user->email }}).
If you no longer wish to receive these emails, you can manage preferences in your account.
</x-mail::subcopy>
</x-mail::message>
