@component('mail::message')
    # Data
    Enrollment status is changed to {{ $status }}

    Thanks,
    {{ config('app.name') }}
@endcomponent
