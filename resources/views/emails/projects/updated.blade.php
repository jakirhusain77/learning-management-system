@component('mail::message')
    # Project Updated
    {{ $project->id }}

    Thanks,
    {{ config('app.name') }}
@endcomponent
