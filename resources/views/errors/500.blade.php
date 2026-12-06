@extends('errors.layout')

@section('code', '500')
@section('title', 'Something Went Wrong')
@section('message', 'UniTrack encountered an unexpected server issue while processing your request. Please try again shortly or contact your system administrator.')

@section('actions')
    <x-ui.button :href="url('/')" variant="primary">
        Return Home
    </x-ui.button>

    <x-ui.button href="javascript:window.location.reload()" variant="secondary">
        Try Again
    </x-ui.button>
@endsection
