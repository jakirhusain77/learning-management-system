@component('mail::message')
    # Data
    {{$full_name}}, {{ $password }}
    Thanks,
    {{ config('app.name') }}
@endcomponent
