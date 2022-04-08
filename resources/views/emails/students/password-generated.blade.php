@component('mail::message')
    # Congratulation {{ $full_name }}

    Your account was created!
    Your password is: {{ $password }}

    Thanks,
    {{ config('app.name') }}
@endcomponent
