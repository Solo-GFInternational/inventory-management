@extends('layouts.app')
@section('title', 'Audit trail')

@section('content')
    <x-settings-tabs active="audit" />

    <x-card title="Audit trail" icon="clipboard-document-list"
            subtitle="Append-only. Who did what, and from which IP address — sign-ins, items added or changed, assignments, returns and settings changes.">
        <form method="GET" class="flex flex-wrap items-center justify-end gap-3 px-6 py-4">
            <select name="event" aria-label="Event" class="gf-input select-arrow w-full sm:w-52">
                <option value="">All events</option>
                @foreach ($events as $event)
                    <option value="{{ $event }}" @selected(($filters['event'] ?? null) === $event)>{{ \Illuminate\Support\Str::of($event)->replace(['.', '_'], ' ')->ucfirst() }}</option>
                @endforeach
            </select>
            <select name="user_id" aria-label="User" class="gf-input select-arrow w-full sm:w-48">
                <option value="">Everyone</option>
                <option value="system" @selected(($filters['user_id'] ?? null) === 'system')>System</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}" @selected(($filters['user_id'] ?? null) == $user->id)>{{ $user->name }}</option>
                @endforeach
            </select>
            <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" aria-label="From" class="gf-input w-full sm:w-40">
            <input type="date" name="until" value="{{ $filters['until'] ?? '' }}" aria-label="Until" class="gf-input w-full sm:w-40">
            <x-button type="submit" color="gray" icon="funnel">Filter</x-button>
        </form>

        <div class="overflow-x-auto border-t border-gray-200">
            <table class="gf-table">
                <thead>
                    <tr>
                        <th>When</th>
                        <th>Who</th>
                        <th>What happened</th>
                        <th>Changes</th>
                        <th>IP address</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($entries as $entry)
                        <tr class="align-top">
                            <td class="whitespace-nowrap text-gray-500 tabular-nums">{{ $entry->created_at->format('d/m/Y H:i:s') }}</td>
                            <td class="whitespace-nowrap text-gray-500">{{ $entry->user?->name ?? 'System' }}</td>
                            <td>
                                <p>{{ $entry->description }}</p>
                                <p class="font-mono text-xs text-gray-400">{{ $entry->event }}</p>
                            </td>
                            <td class="text-xs">
                                @if ($entry->old_values || $entry->new_values)
                                    <details>
                                        <summary class="cursor-pointer text-primary-600 hover:text-primary-500">
                                            {{ trans_choice(':count field|:count fields', count($entry->new_values ?? $entry->old_values)) }}
                                        </summary>
                                        <dl class="mt-2 space-y-1">
                                            @foreach (array_keys(($entry->new_values ?? []) + ($entry->old_values ?? [])) as $field)
                                                <div>
                                                    <dt class="font-medium text-gray-700">{{ $field }}</dt>
                                                    <dd class="font-mono break-all text-gray-500">
                                                        @if (array_key_exists($field, $entry->old_values ?? []))
                                                            <span class="text-rose-700 line-through">{{ json_encode($entry->old_values[$field], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</span> →
                                                        @endif
                                                        <span class="text-emerald-700">{{ json_encode($entry->new_values[$field] ?? null, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</span>
                                                    </dd>
                                                </div>
                                            @endforeach
                                        </dl>
                                    </details>
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="font-mono text-xs whitespace-nowrap text-gray-500">{{ $entry->ip_address ?? '—' }}</td>
                        </tr>
                    @empty
                        <x-empty-row colspan="5" message="No audit entries" />
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($entries->hasPages())
            <div class="border-t border-gray-200 px-6 py-3">{{ $entries->links() }}</div>
        @endif
    </x-card>
@endsection
