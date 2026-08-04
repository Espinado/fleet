@extends('layouts.app')

@section('title', __('app.drivers.page_title'))

@section('content')


    <div class="bg-white shadow rounded-lg p-4">
        <h2 class="text-lg font-semibold mb-4">{{ __('app.drivers.page_title') }}</h2>
         <a href="{{ route('drivers.create') }}"
       class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
        ➕ {{ __('app.drivers.add_new') }}
    </a>
        @livewire('drivers-table')
    </div>
@endsection
