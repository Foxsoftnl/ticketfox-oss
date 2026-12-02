<x-mail::message>
@if ($reset)
# {{ __('Hello :name,', ['name' => $operatorName]) }}

{{ __('A new password has been requested for you for the TicketFox environment of :tenant.', ['tenant' => '**'.$tenantName.'**']) }}
{{ __('Choose a new password:') }}
@else
# {{ __('Welcome to TicketFox, :name!', ['name' => $operatorName]) }}

{{ __('A TicketFox environment has been set up for you for :tenant.', ['tenant' => '**'.$tenantName.'**']) }}
{{ __('Choose a password to log in:') }}
@endif

<x-mail::button :url="$inviteUrl">
{{ __('Set password') }}
</x-mail::button>

{{ __('Your environment is at: :url', ['url' => $tenantUrl]) }}

{{ __('This link is valid for 60 minutes.') }}

{{ __('Greetings,') }}<br>
TicketFox
</x-mail::message>
