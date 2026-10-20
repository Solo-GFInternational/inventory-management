@extends('layouts.app')
@section('title', $asset->asset_tag)

{{-- The item's own page. Its QR code (via /i/{code}) lands here, so it has to read well on a phone. --}}
@section('content')
    @php
        $holder = $asset->currentAssignment;
        $reopen = old('_modal');
    @endphp

    <x-page-header :title="$asset->name">
        <x-slot:before>
            <p class="mb-2 flex flex-wrap items-center gap-2">
                <span class="font-mono text-sm font-semibold tracking-wide text-gray-500">{{ $asset->asset_tag }}</span>
                <x-badge :classes="$asset->status->badgeClasses()">{{ $asset->status->label() }}</x-badge>
            </p>
        </x-slot:before>

        @if ($asset->isAssignable())
            <x-button icon="user-plus" data-modal-open="assign-asset">Assign</x-button>
        @elseif ($holder)
            <x-button icon="arrow-uturn-left" data-modal-open="return-asset">Return</x-button>
        @endif
        <x-button :href="route('assets.label', $asset)" color="gray" icon="printer" target="_blank">Print label</x-button>
        <x-button :href="route('assets.edit', $asset)" color="gray" icon="pencil-square">Edit</x-button>
    </x-page-header>

    @unless ($asset->active_yn)
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-lg bg-gray-100 px-4 py-3 text-sm text-gray-700 ring-1 ring-gray-950/10" role="status">
            <span class="flex items-center gap-2">
                <x-icon name="archive-box" class="size-5 text-gray-500" />
                This item has been removed from the inventory{{ $asset->updatedBy ? ' by '.$asset->updatedBy->name : '' }} on {{ $asset->updated_at->format('d/m/Y') }}.
            </span>
            <form method="POST" action="{{ route('assets.restore', $asset) }}">
                @csrf
                @method('PATCH')
                <x-button type="submit" size="sm" color="gray" icon="arrow-uturn-left">Restore</x-button>
            </form>
        </div>
    @endunless

    @error('assignment')
        <div class="mb-6 flex items-start gap-2 rounded-lg bg-danger-50 px-4 py-3 text-sm text-danger-700 ring-1 ring-danger-600/20" role="alert">
            <x-icon name="exclamation-circle" class="mt-px size-5 text-danger-600" />
            <span>{{ $message }}</span>
        </div>
    @enderror

    <div class="grid gap-8 lg:grid-cols-3">
        <div class="space-y-8 lg:col-span-2">
            {{-- Who has it --}}
            <x-card title="Current holder" icon="user-circle">
                <div class="px-6 py-5">
                    @if ($holder)
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <a href="{{ route('employees.show', $holder->employee) }}" class="text-lg font-semibold hover:text-primary-600">{{ $holder->employee->name }}</a>
                                <p class="text-sm text-gray-500">{{ collect([$holder->employee->job_title, $holder->employee->department])->filter()->join(' · ') }}</p>
                            </div>
                            <dl class="grid grid-cols-2 gap-x-6 gap-y-1 text-sm">
                                <dt class="text-gray-500">Assigned</dt>
                                <dd>{{ $holder->assigned_at->format('d/m/Y') }}</dd>
                                <dt class="text-gray-500">Due back</dt>
                                <dd @class(['text-rose-700 font-medium' => $holder->expected_return_at?->isPast()])>{{ $holder->expected_return_at?->format('d/m/Y') ?? 'Not set' }}</dd>
                                <dt class="text-gray-500">Issued by</dt>
                                <dd>{{ $holder->assignedBy?->name ?? '—' }}</dd>
                            </dl>
                        </div>
                        @if ($holder->assignment_notes)
                            <p class="mt-4 rounded-lg bg-gray-50 px-4 py-3 text-sm text-gray-600 ring-1 ring-gray-950/5">{{ $holder->assignment_notes }}</p>
                        @endif
                    @else
                        <p class="text-sm text-gray-500">
                            Not assigned to anyone —
                            {{ $asset->isAssignable() ? 'in company stock and ready to be issued.' : 'currently '.strtolower($asset->status->label()).'.' }}
                        </p>
                    @endif
                </div>
            </x-card>

            <x-card title="Details" icon="computer-desktop">
                <dl class="grid grid-cols-1 gap-x-6 gap-y-5 px-6 py-5 sm:grid-cols-2">
                    @foreach ([
                        'Category' => $asset->category->name,
                        'Manufacturer' => $asset->manufacturer,
                        'Model' => $asset->model,
                        'Serial number' => $asset->serial_number,
                        'Condition' => $asset->condition->label(),
                        'Location' => $asset->location,
                        'Purchase date' => $asset->purchased_at?->format('d/m/Y'),
                        'Purchase cost' => $asset->purchase_cost !== null ? number_format((float) $asset->purchase_cost, 2) : null,
                        'Warranty expires' => $asset->warranty_expires_at?->format('d/m/Y'),
                    ] as $label => $value)
                        <div>
                            <dt class="gf-label mb-1!">{{ $label }}</dt>
                            <dd class="gf-readonly-field">{{ $value ?? '—' }}</dd>
                        </div>
                    @endforeach
                    @foreach ($asset->specifications ?? [] as $label => $value)
                        <div>
                            <dt class="gf-label mb-1!">{{ \Illuminate\Support\Str::headline($label) }}</dt>
                            <dd class="gf-readonly-field font-mono">{{ $value }}</dd>
                        </div>
                    @endforeach
                    @if ($asset->notes)
                        <div class="sm:col-span-2">
                            <dt class="gf-label mb-1!">Notes</dt>
                            <dd class="gf-readonly-field min-h-16 items-start whitespace-pre-line">{{ $asset->notes }}</dd>
                        </div>
                    @endif
                </dl>
            </x-card>
        </div>

        <x-card title="QR code" icon="qr-code" class="self-start">
            <div class="flex flex-col items-center px-6 py-5 text-center">
                <img src="{{ route('assets.qr-code', $asset) }}" alt="QR code for {{ $asset->asset_tag }}" class="size-48">
                <p class="mt-2 font-mono text-lg font-semibold tracking-wider">{{ $asset->asset_tag }}</p>
                <p class="mt-1 text-xs text-gray-500">Scanning opens this page.</p>
                <div class="mt-4 flex flex-wrap justify-center gap-2">
                    <x-button :href="route('assets.label', $asset)" size="sm" color="gray" icon="printer" target="_blank">Print</x-button>
                    <x-button :href="route('assets.qr-code', ['asset' => $asset, 'download' => 1])" size="sm" color="gray" icon="arrow-down-tray">SVG</x-button>
                </div>
            </div>
        </x-card>
    </div>

    <x-card title="Assignment history" icon="clock" class="mt-8">
        <div class="overflow-x-auto">
            <table class="gf-table">
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Assigned</th>
                        <th>Returned</th>
                        <th>Condition out / back</th>
                        <th>Handled by</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($asset->assignments as $assignment)
                        <tr>
                            <td class="whitespace-nowrap">
                                <a href="{{ route('employees.show', $assignment->employee) }}" class="font-medium hover:text-primary-600">{{ $assignment->employee->name }}</a>
                            </td>
                            <td class="whitespace-nowrap tabular-nums">{{ $assignment->assigned_at->format('d/m/Y') }}</td>
                            <td class="whitespace-nowrap tabular-nums">
                                @if ($assignment->returned_at)
                                    {{ $assignment->returned_at->format('d/m/Y') }}
                                @else
                                    <x-badge classes="bg-sky-100 text-sky-800 ring-sky-200">Still out</x-badge>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-gray-500">{{ $assignment->condition_on_assignment->label() }} / {{ $assignment->condition_on_return?->label() ?? '—' }}</td>
                            <td class="whitespace-nowrap text-gray-500">{{ $assignment->assignedBy?->name ?? '—' }}@if ($assignment->returnedTo) / {{ $assignment->returnedTo->name }}@endif</td>
                            <td class="text-gray-500">{{ collect([$assignment->assignment_notes, $assignment->return_notes])->filter()->join(' — ') ?: '—' }}</td>
                        </tr>
                    @empty
                        <x-empty-row colspan="6" message="Never assigned" />
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    <x-card title="Activity" icon="clipboard-document-list" subtitle="This item's entries in the audit trail." class="mt-8">
        <ul class="divide-y divide-gray-200">
            @forelse ($activity as $entry)
                <li class="flex flex-wrap items-baseline justify-between gap-2 px-6 py-3 text-sm">
                    <span>{{ $entry->description }}</span>
                    <span class="text-xs text-gray-500">{{ $entry->user?->name ?? 'System' }} · {{ $entry->created_at->format('d/m/Y H:i') }}</span>
                </li>
            @empty
                <li class="px-6 py-6 text-center text-sm text-gray-500">No activity recorded.</li>
            @endforelse
        </ul>
    </x-card>

    <div class="mt-8 flex justify-end">
        @if ($asset->active_yn && $asset->status !== \App\Enums\AssetStatus::Assigned)
            <form method="POST" action="{{ route('assets.destroy', $asset) }}"
                  data-confirm="{{ $asset->asset_tag }} will be removed from the inventory. Nothing is deleted: its history is kept and it can be restored."
                  data-confirm-title="Remove item?" data-confirm-button="Yes, remove">
                @csrf
                @method('DELETE')
                <x-button type="submit" color="danger" icon="trash">Remove item</x-button>
            </form>
        @endif
    </div>

    @if ($asset->isAssignable())
        <x-modal id="assign-asset" heading="Assign {{ $asset->asset_tag }}" description="Hand this item out to an employee." icon="user-plus" :open="$reopen === 'assign-asset'">
            @if ($reopen === 'assign-asset')
                <x-form-errors />
            @endif
            <form id="assign-asset-form" method="POST" action="{{ route('assets.assign', $asset) }}" class="space-y-6">
                @csrf
                <input type="hidden" name="_modal" value="assign-asset">
                <div>
                    <label for="employee_id" class="gf-label">Employee <span class="text-danger-600">*</span></label>
                    <select id="employee_id" name="employee_id" required class="gf-input select-arrow">
                        <option value="">Select an employee</option>
                        @foreach ($employees as $employee)
                            <option value="{{ $employee->id }}" @selected(old('employee_id') == $employee->id)>
                                {{ $employee->name }}{{ $employee->department ? ' — '.$employee->department : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    @php $defaultLoanDays = \App\Models\Setting::get('default_loan_days'); @endphp
                    <label for="expected_return_at" class="gf-label">Expected return date</label>
                    <input id="expected_return_at" name="expected_return_at" type="date" min="{{ today()->toDateString() }}"
                           value="{{ old('expected_return_at', $defaultLoanDays ? today()->addDays((int) $defaultLoanDays)->toDateString() : null) }}" class="gf-input">
                    <p class="gf-hint">Leave blank for a permanent issue (e.g. a staff laptop).</p>
                </div>
                <div>
                    <label for="assign-notes" class="gf-label">Notes</label>
                    <textarea id="assign-notes" name="notes" rows="2" class="gf-input">{{ old('notes') }}</textarea>
                </div>
            </form>
            <x-slot:footer>
                <x-button type="submit" form="assign-asset-form">Assign</x-button>
                <x-button color="gray" data-modal-close>Cancel</x-button>
            </x-slot:footer>
        </x-modal>
    @endif

    @if ($holder)
        <x-modal id="return-asset" heading="Return {{ $asset->asset_tag }}" description="{{ $holder->employee->name }} is handing this item back to the company." icon="arrow-uturn-left" :open="$reopen === 'return-asset'">
            @if ($reopen === 'return-asset')
                <x-form-errors />
            @endif
            <form id="return-asset-form" method="POST" action="{{ route('assets.return', $asset) }}" class="space-y-6">
                @csrf
                @method('DELETE')
                <input type="hidden" name="_modal" value="return-asset">
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <div>
                        <label for="return-condition" class="gf-label">Condition on return</label>
                        <select id="return-condition" name="condition" class="gf-input select-arrow">
                            @foreach (\App\Enums\AssetCondition::cases() as $condition)
                                <option value="{{ $condition->value }}" @selected(old('condition', $asset->condition->value) === $condition->value)>{{ $condition->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="return-status" class="gf-label">Put the item</label>
                        <select id="return-status" name="status" class="gf-input select-arrow">
                            @foreach (\App\Enums\AssetStatus::returnable() as $status)
                                <option value="{{ $status->value }}" @selected(old('status', 'available') === $status->value)>
                                    {{ match ($status) { \App\Enums\AssetStatus::Available => 'Back in stock (available)', \App\Enums\AssetStatus::InRepair => 'Into repair', \App\Enums\AssetStatus::Lost => 'Reported lost', \App\Enums\AssetStatus::Retired => 'Retire it', default => $status->label() } }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label for="return-notes" class="gf-label">Notes</label>
                    <textarea id="return-notes" name="notes" rows="2" class="gf-input">{{ old('notes') }}</textarea>
                </div>
            </form>
            <x-slot:footer>
                <x-button type="submit" form="return-asset-form">Record return</x-button>
                <x-button color="gray" data-modal-close>Cancel</x-button>
            </x-slot:footer>
        </x-modal>
    @endif
@endsection
