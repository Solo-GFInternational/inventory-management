@extends('layouts.app')
@section('title', 'Edit '.$asset->asset_tag)

@section('content')
    <x-page-header title="Edit {{ $asset->asset_tag }}" :description="$asset->name" />

    <x-card class="max-w-4xl">
        <form method="POST" action="{{ route('assets.update', $asset) }}" class="p-6">
            @csrf
            @method('PUT')
            <x-form-errors />
            @include('assets._form')
            <div class="mt-8 flex flex-wrap gap-3">
                <x-button type="submit">Save changes</x-button>
                <x-button :href="route('assets.show', $asset)" color="gray">Cancel</x-button>
            </div>
        </form>
    </x-card>
@endsection
