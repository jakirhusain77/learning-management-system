@component('mail::message')
    # Task Created
    {{ $project['id'] }} Project's task creation is in progress. Please wait Some Time

    Thanks,
    {{ config('app.name') }}
@endcomponent
