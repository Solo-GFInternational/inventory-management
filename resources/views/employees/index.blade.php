@extends('layouts.app')
@section('title', 'Employees')

@section('content')
    @php $reopen = old('_modal'); @endphp

    <x-page-header title="Employees" description="Staff who can be issued equipment. Inactive employees can't receive new items.">
        <x-button icon="plus" data-modal-open="create-employee">New employee</x-button>
    </x-page-header>

    {{-- Department suggestions for the employee form, from ref.types (group "department"). --}}
    <datalist id="departments">
        @foreach (\App\Models\LookupType::options('department') as $option)
            <option value="{{ $option->type_name }}"></option>
        @endforeach
    </datalist>

    <x-card>
        <form method="GET" class="flex flex-wrap items-center justify-end gap-3 px-6 py-4">
            <div class="relative w-full sm:w-72">
                <x-icon name="magnifying-glass" class="pointer-events-none absolute top-1/2 left-3 size-5 -translate-y-1/2 text-gray-400" />
                <input type="search" name="search" value="{{ $search }}" placeholder="Name, email, number…" aria-label="Search" class="gf-input ps-10">
            </div>
            <select name="department" aria-label="Department" class="gf-input select-arrow w-full sm:w-52">
                <option value="">All departments</option>
                @foreach ($departments as $option)
                    <option value="{{ $option }}" @selected($department === $option)>{{ $option }}</option>
                @endforeach
            </select>
            <x-button type="submit" color="gray" icon="funnel">Filter</x-button>
        </form>

        <div class="overflow-x-auto border-t border-gray-200">
            <table class="gf-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Number</th>
                        <th>Department</th>
                        <th>Email</th>
                        <th class="text-end">Items held</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($employees as $employee)
                        <tr @class(['opacity-60' => ! $employee->active_yn])>
                            <td class="whitespace-nowrap">
                                <a href="{{ route('employees.show', $employee) }}" class="font-medium hover:text-primary-600">{{ $employee->name }}</a>
                                @unless ($employee->active_yn)
                                    <x-badge class="ms-2">Inactive</x-badge>
                                @endunless
                            </td>
                            <td class="font-mono text-sm whitespace-nowrap text-gray-500">{{ $employee->employee_number ?? '—' }}</td>
                            <td class="whitespace-nowrap text-gray-500">{{ $employee->department ?? '—' }}</td>
                            <td class="text-gray-500">{{ $employee->email ?? '—' }}</td>
                            <td class="text-end tabular-nums">{{ $employee->open_assignments_count }}</td>
                            <td>
                                <div class="flex items-center justify-end gap-2">
                                    <x-icon-button icon="eye" label="View {{ $employee->name }}" :href="route('employees.show', $employee)" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <x-empty-row colspan="6" message="No employees found" />
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($employees->hasPages())
            <div class="border-t border-gray-200 px-6 py-3">{{ $employees->links() }}</div>
        @endif
    </x-card>

    <x-modal id="create-employee" heading="New employee" icon="user-plus" :open="$reopen === 'create-employee'">
        @if ($reopen === 'create-employee')
            <x-form-errors />
        @endif
        <form id="create-employee-form" method="POST" action="{{ route('employees.store') }}">
            @csrf
            <input type="hidden" name="_modal" value="create-employee">
            @include('employees._form', ['employee' => null, 'prefix' => 'create-', 'useOld' => $reopen === 'create-employee'])
        </form>
        <x-slot:footer>
            <x-button type="submit" form="create-employee-form">Create</x-button>
            <x-button color="gray" data-modal-close>Cancel</x-button>
        </x-slot:footer>
    </x-modal>
@endsection
