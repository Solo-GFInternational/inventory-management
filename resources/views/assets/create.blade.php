@extends('layouts.app')
@section('title', 'Add item')

@section('content')
    <x-page-header title="Add item" description="Record a new piece of equipment. A code and QR label are generated once it's saved." />

    <x-card class="max-w-4xl">
        <form method="POST" action="{{ route('assets.store') }}" class="p-6">
            @csrf
            <x-form-errors />
            @include('assets._form', ['asset' => null])
            <div class="mt-8 flex flex-wrap gap-3">
                <x-button type="submit">Save item</x-button>
                <x-button :href="route('assets.index')" color="gray">Cancel</x-button>
            </div>
        </form>
    </x-card>
@endsection
