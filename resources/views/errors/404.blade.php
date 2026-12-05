@extends('errors.layout')

@section('code', '404')
@section('title', 'Page Not Found')
@section('message', 'The UniTrack page or academic record you requested could not be found. It may have been moved or the URL may be incorrect.')

@section('actions')
    @auth
        <x-ui.button :href="route('dashboard')" variant="primary">
            Return to My Portal
        </x-ui.button>
    @else
        <x-ui.button :href="route('login')" variant="primary">
            Go to Sign In
        </x-ui.button>
    @endauth

    <x-ui.button href="javascript:history.back()" variant="secondary">
        Go Back
    </x-ui.button>
@endsection
