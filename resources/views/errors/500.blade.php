@extends('errors.layout')

@section('code', '500')
@section('title', 'Something Went Wrong')
@section('message', 'UniTrack encountered an unexpected server issue while processing your request. Please try again shortly or contact your system administrator.')

@section('actions')
    @auth
        <x-ui.button :href="route('dashboard')" variant="primary">
            Return to My Portal
        </x-ui.button>
    @else
        <x-ui.button :href="route('login')" variant="primary">
            Back to Sign In
        </x-ui.button>
    @endauth

    <x-ui.button href="javascript:window.location.reload()" variant="secondary">
        Try Again
    </x-ui.button>
@endsection
