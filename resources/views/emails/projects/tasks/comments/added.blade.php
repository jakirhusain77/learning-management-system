@component('mail::message')
    # New comment added to the task
    {{ $task['title'] }}

    # Comment
    
    {{ $task['title'] }}

    Thanks,
    {{ config('app.name') }}
@endcomponent
