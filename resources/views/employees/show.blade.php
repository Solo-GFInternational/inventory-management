@extends('layouts.app')
@section('title', $employee->name)

@section('content')
    @php $reopen = old('_modal'); @endphp

    <x-page-header :title="$employee->name" :description="collect([$employee->job_title, $employee->department, $employee->employee_number])->filter()->join(' · ')">
        <x-button icon="pencil-square" color="gray" data-modal-open="edit-employee">Edit</x-button>
        @if ($employee->active_yn && $currentAssignments->isEmpty())
            <form method="POST" action="{{ route('employees.destroy', $employee) }}"
                  data-confirm="{{ $employee->name }} won't be able to receive equipment. Their history is kept, and you can reactivate them from Edit."
                  data-confirm-title="Deactivate employee?" data-confirm-button="Yes, deactivate">
                @csrf
                @method('DELETE')
                <x-button type="submit" color="danger" icon="trash">Deactivate</x-button>
            </form>
        @endif
    </x-page-header>

    @error('assignment')
        <div class="mb-6 rounded-lg bg-danger-50 px-4 py-3 text-sm text-danger-700 ring-1 ring-danger-600/20" role="alert">{{ $message }}</div>
    @enderror

    <div class="mb-8 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5">
            <p class="text-sm font-medium text-gray-500">Status</p>
            <p class="mt-2">
                @if ($employee->active_yn)
                    <x-badge classes="bg-emerald-100 text-emerald-800 ring-emerald-200">Active</x-badge>
                @else
                    <x-badge>Inactive</x-badge>
                @endif
            </p>
        </div>
        <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5">
            <p class="text-sm font-medium text-gray-500">Email</p>
            <p class="mt-2 truncate text-sm">{{ $employee->email ?? '—' }}</p>
        </div>
        <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5">
            <p class="text-sm font-medium text-gray-500">Phone</p>
            <p class="mt-2 text-sm">{{ $employee->phone ?? '—' }}</p>
        </div>
    </div>

    <x-card title="Currently holding" icon="computer-desktop" :subtitle="trans_choice(':count item|:count items', $currentAssignments->count())">
        <div class="overflow-x-auto">
            <table class="gf-table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Item</th>
                        <th>Category</th>
                        <th>Assigned</th>
                        <th>Due back</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($currentAssignments as $assignment)
                        <tr>
                            <td class="font-mono text-sm whitespace-nowrap">
                                <a href="{{ route('assets.show', $assignment->asset) }}" class="font-medium hover:text-primary-600">{{ $assignment->asset->asset_tag }}</a>
                            </td>
                            <td>{{ $assignment->asset->name }}</td>
                            <td class="text-gray-500">{{ $assignment->asset->category->name }}</td>
                            <td class="whitespace-nowrap tabular-nums">{{ $assignment->assigned_at->format('d/m/Y') }}</td>
                            <td @class(['whitespace-nowrap tabular-nums', 'font-medium text-rose-700' => $assignment->expected_return_at?->isPast()])>
                                {{ $assignment->expected_return_at?->format('d/m/Y') ?? '—' }}
                            </td>
                        </tr>
                    @empty
                        <x-empty-row colspan="5" message="Not holding any equipment" />
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    <x-card title="Previously held" icon="clock" class="mt-8">
        <div class="overflow-x-auto">
            <table class="gf-table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Item</th>
                        <th>Assigned</th>
                        <th>Returned</th>
                        <th>Condition back</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pastAssignments as $assignment)
                        <tr>
                            <td class="font-mono text-sm whitespace-nowrap">
                                <a href="{{ route('assets.show', $assignment->asset) }}" class="hover:text-primary-600">{{ $assignment->asset->asset_tag }}</a>
                            </td>
                            <td>{{ $assignment->asset->name }}</td>
                            <td class="whitespace-nowrap tabular-nums">{{ $assignment->assigned_at->format('d/m/Y') }}</td>
                            <td class="whitespace-nowrap tabular-nums">{{ $assignment->returned_at->format('d/m/Y') }}</td>
                            <td class="text-gray-500">{{ $assignment->condition_on_return?->label() ?? '—' }}</td>
                        </tr>
                    @empty
                        <x-empty-row colspan="5" message="No past assignments" />
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    <x-modal id="edit-employee" heading="Edit employee" :description="$employee->name" icon="pencil-square" :open="$reopen === 'edit-employee'">
        @if ($reopen === 'edit-employee')
            <x-form-errors />
        @endif
        <form id="edit-employee-form" method="POST" action="{{ route('employees.update', $employee) }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="_modal" value="edit-employee">
            @include('employees._form', ['prefix' => 'edit-', 'useOld' => $reopen === 'edit-employee'])
        </form>
        <x-slot:footer>
            <x-button type="submit" form="edit-employee-form">Save changes</x-button>
            <x-button color="gray" data-modal-close>Cancel</x-button>
        </x-slot:footer>
    </x-modal>
@endsection
