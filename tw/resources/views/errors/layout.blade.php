@extends('layouts.guest')

@section('content')
<div class="max-w-xl mx-auto mt-12 p-8 bg-pink-700 rounded-lg shadow-lg text-center space-y-6">
    <p class="text-7xl font-bold text-pink-200">@yield('code')</p>

    <h1 class="text-3xl font-bold text-pink-100">@yield('heading')</h1>

    <p class="text-pink-100">@yield('message')</p>

    <a href="/"
            class="inline-block bg-pink-400 hover:bg-pink-200 hover:text-pink-700 text-white font-bold rounded-lg px-4 py-2">
        Back to the main page
    </a>
</div>
@endsection
