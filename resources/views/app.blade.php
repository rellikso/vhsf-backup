@extends('layouts.base')

@section('inertia')
<meta name="csrf-token" content="{{ csrf_token() }}"/>

<title inertia>{{ config('app.name', 'Laravel') }}</title>

<!-- Fonts -->
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700&display=swap">

<!-- Styles -->
<link rel="stylesheet" href="{{ staticAsset(str_replace('/assets', '', mix('/assets/css/profile.css'))) }}">

<!-- Scripts -->
@routes
<script src="{{ staticAsset(str_replace('/assets', '', mix('/assets/js/profile.js'))) }}" defer></script>
@inertiaHead
@endsection

@section('content')
@inertia
@endsection

