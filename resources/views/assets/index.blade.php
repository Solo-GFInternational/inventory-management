@extends('layouts.app')
@section('title', 'Inventory')

@section('content')
    <x-page-header title="Inventory" description="Every piece of ICT equipment the company owns, and who has it.">
        <x-button :href="route('assets.create')" icon="plus">Add item</x-button>
    </x-page-header>

    <x-card>
        <form method="GET" class="flex flex-wrap items-center justify-end gap-3 px-6 py-4">
            <div class="relative w-full sm:w-72">
                <x-icon name="magnifying-glass" class="pointer-events-none absolute top-1/2 left-3 size-5 -translate-y-1/2 text-gray-400" />
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Code, name, serial…" aria-label="Search" class="gf-input ps-10">
            </div>
            <select name="category_id" aria-label="Category" class="gf-input select-arrow w-full sm:w-48">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(($filters['category_id'] ?? null) == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            <select name="status" aria-label="Status" class="gf-input select-arrow w-full sm:w-44">
                <option value="">All statuses</option>
                @foreach (\App\Enums\AssetStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(($filters['status'] ?? null) === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
            <label class="flex items-center gap-2 text-sm text-gray-600">
                <input type="checkbox" name="include_removed" value="1" @checked($filters['include_removed'] ?? false) class="size-4 rounded accent-primary-600">
                Include removed
            </label>
            <x-button type="submit" color="gray" icon="funnel">Filter</x-button>
        </form>

        <div class="overflow-x-auto border-t border-gray-200">
            <table class="gf-table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Item</th>
                        <th>Category</th>
                        <th>Status</th>
                        <th>Assigned to</th>
                        <th>Location</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($assets as $asset)
                        <tr>
                            <td class="font-mono text-sm whitespace-nowrap">
                                <a href="{{ route('assets.show', $asset) }}" class="font-medium hover:text-primary-600">{{ $asset->asset_tag }}</a>
                            </td>
                            <td>
                                <p class="font-medium">{{ $asset->name }}</p>
                                @if ($asset->serial_number)
                                    <p class="text-xs text-gray-500">S/N {{ $asset->serial_number }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-gray-500">{{ $asset->category->name }}</td>
                            <td class="whitespace-nowrap">
                                @if ($asset->active_yn)
                                    <x-badge :classes="$asset->status->badgeClasses()">{{ $asset->status->label() }}</x-badge>
                                @else
                                    <x-badge>Removed</x-badge>
                                @endif
                            </td>
                            <td class="whitespace-nowrap">
                                @if ($asset->currentAssignment)
                                    <a href="{{ route('employees.show', $asset->currentAssignment->employee) }}" class="hover:text-primary-600">{{ $asset->currentAssignment->employee->name }}</a>
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-gray-500">{{ $asset->location ?? '—' }}</td>
                            <td>
                                <div class="flex items-center justify-end gap-2">
                                    <x-icon-button icon="eye" label="View {{ $asset->asset_tag }}" :href="route('assets.show', $asset)" />
                                    <x-icon-button icon="qr-code" label="Print label for {{ $asset->asset_tag }}" color="gray" :href="route('assets.label', $asset)" target="_blank" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <x-empty-row colspan="7" message="No items found" />
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($assets->hasPages())
            <div class="border-t border-gray-200 px-6 py-3">{{ $assets->links() }}</div>
        @endif
    </x-card>
@endsection
