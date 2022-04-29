@component('mail::message')
    # Results zip file
    {{$url}}
    Thanks,<br>
    {{ config('app.name') }}
@endcomponent
