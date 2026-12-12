@extends('layout')
@section('content')
BFramework v{{ $version }}
@foreach($features as $feature)
<h2>{{ $feature['title'] }}</h2>
<p>{{ $feature['desc'] }}</p>
@endforeach
@endsection
