@extends('errors.layout')

@section('code', '403')
@section('title', 'Access Denied')
@section('message', 'You do not have permission to view this UniTrack portal or resource. Access is restricted by your assigned institutional role.')

@section('actions')
    @auth
        <x-ui.button :href="route('dashboard')" variant="primary">
            Return to My Portal
        </x-ui.button>
    @else
        <x-ui.button :href="route('login')" variant="primary">
            Sign In to UniTrack
        </x-ui.button>
    @endauth

    <x-ui.button href="javascript:history.back()" variant="secondary">
        Go Back
    </x-ui.button>
@endsection
