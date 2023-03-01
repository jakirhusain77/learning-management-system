@extends('revenueapi::layouts.master')

@section('content')
    <h1>Hello World</h1>

    <p>
        This view is loaded from module: {!! config('revenueapi.name') !!}
    </p>
@endsection
