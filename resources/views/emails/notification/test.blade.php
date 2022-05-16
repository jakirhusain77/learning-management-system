@component('mail::message')
# Introduction
{{$comment}}

Thanks,
{{ config('app.name') }}
@endcomponent 