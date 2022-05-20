@component('mail::message')
    # Data
    {{$enrollment->id}}

    Thanks,
    {{ config('app.name') }}
@endcomponent
