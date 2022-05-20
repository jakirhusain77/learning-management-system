@component('mail::message')
    # Data
    {{$studentAssignment->id}}

    Thanks,
    {{ config('app.name') }}
@endcomponent
