@extends('errors.layout')

@section('code', '419')
@section('title', 'Session Expired')
@section('message', 'Your security token expired after a period of inactivity. Please refresh the page or sign in again to continue safely.')

@section('actions')
    <x-ui.button href="javascript:window.location.reload()" variant="primary">
        Refresh Page
    </x-ui.button>

    <x-ui.button :href="route('login')" variant="secondary">
        Sign In Again
    </x-ui.button>
@endsection
