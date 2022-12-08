@extends('performancecoach::layouts.master')

@section('content')
    <h1>Hello World</h1>

    <p>
        This view is loaded from module: {!! config('performancecoach.name') !!}
    </p>
@endsection
