@component('mail::message')
    # Project Created
    {{ $project->id }}

    Thanks,
    {{ config('app.name') }}
@endcomponent
