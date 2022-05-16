@extends('studentmycourses::layouts.master')

@section('content')
    <h1>Hello World</h1>

    <p>
        This view is loaded from module: {!! config('studentmycourses.name') !!}
    </p>
@endsection
