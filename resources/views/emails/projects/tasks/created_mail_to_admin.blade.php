@component('mail::message')
    # Task Created
    {{ $task['name'] }}

    Thanks,
    {{ config('app.name') }}
@endcomponent
