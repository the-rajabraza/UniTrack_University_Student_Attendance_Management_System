@extends('errors.layout')

@section('code', '429')
@section('title', 'Too Many Requests')
@section('message', 'You have exceeded the temporary request limit for this action. Please wait a moment and try again.')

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
@endsection
