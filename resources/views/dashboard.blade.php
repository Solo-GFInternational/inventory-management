@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
    <x-page-header title="Welcome back, {{ auth()->user()->name }}" description="An overview of ICT equipment across the office.">
        <x-button :href="route('assets.create')" icon="plus">Add item</x-button>
    </x-page-header>

    {{-- Stat tiles: every tile links to the inventory list filtered to that status. --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
        <a href="{{ route('assets.index') }}" class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5 transition hover:ring-primary-600/40">
            <p class="text-sm font-medium text-gray-500">Total items</p>
            <p class="mt-2 text-3xl font-semibold tracking-tight tabular-nums">{{ number_format($totalAssets) }}</p>
        </a>
        @foreach ([\App\Enums\AssetStatus::Available, \App\Enums\AssetStatus::Assigned, \App\Enums\AssetStatus::InRepair, \App\Enums\AssetStatus::Lost] as $status)
            <a href="{{ route('assets.index', ['status' => $status->value]) }}" class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5 transition hover:ring-primary-600/40">
                <x-badge :classes="$status->badgeClasses()">{{ $status->label() }}</x-badge>
                <p class="mt-2 text-3xl font-semibold tracking-tight tabular-nums">{{ number_format($statusCounts[$status->value]) }}</p>
            </a>
        @endforeach
    </div>

    <div class="mt-8 grid gap-8 lg:grid-cols-5">
        <x-card title="By category" icon="tag" class="lg:col-span-3">
            <div class="overflow-x-auto">
                <table class="gf-table">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th class="text-end">Total</th>
                            <th class="text-end">Available</th>
                            <th class="text-end">Assigned</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($categories as $category)
                            <tr>
                                <td>
                                    <a href="{{ route('assets.index', ['category_id' => $category->id]) }}" class="font-medium hover:text-primary-600">{{ $category->name }}</a>
                                    <span class="ms-1 font-mono text-xs text-gray-400">{{ $category->code }}</span>
                                </td>
                                <td class="text-end tabular-nums">{{ $category->assets_count }}</td>
                                <td class="text-end tabular-nums text-emerald-700">{{ $category->available_count }}</td>
                                <td class="text-end tabular-nums text-sky-700">{{ $category->assigned_count }}</td>
                            </tr>
                        @empty
                            <x-empty-row colspan="4" message="No categories yet" />
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        <div class="space-y-8 lg:col-span-2">
            <x-card title="Overdue returns" icon="exclamation-triangle" subtitle="Assigned items past their expected return date.">
                <ul class="divide-y divide-gray-200">
                    @forelse ($overdueAssignments as $assignment)
                        <li class="flex items-center justify-between gap-3 px-6 py-3 text-sm">
                            <div class="min-w-0">
                                <a href="{{ route('assets.show', $assignment->asset) }}" class="font-mono font-medium hover:text-primary-600">{{ $assignment->asset->asset_tag }}</a>
                                <p class="truncate text-gray-500">{{ $assignment->employee->name }}</p>
                            </div>
                            <span class="shrink-0 text-rose-700">{{ $assignment->expected_return_at->format('d/m/Y') }}</span>
                        </li>
                    @empty
                        <li class="px-6 py-6 text-center text-sm text-gray-500">Nothing overdue.</li>
                    @endforelse
                </ul>
            </x-card>

            <x-card title="Recent activity" icon="clock">
                <ul class="divide-y divide-gray-200">
                    @forelse ($recentActivity as $entry)
                        <li class="px-6 py-3 text-sm">
                            <p>{{ $entry->description }}</p>
                            <p class="mt-0.5 text-xs text-gray-500">{{ $entry->user?->name ?? 'System' }} · {{ $entry->created_at->diffForHumans() }}</p>
                        </li>
                    @empty
                        <li class="px-6 py-6 text-center text-sm text-gray-500">No activity yet.</li>
                    @endforelse
                </ul>
            </x-card>
        </div>
    </div>
@endsection
