@extends('layouts.app')
@section('title', 'Users')

@section('content')
    @php $reopen = old('_modal'); @endphp

    <x-settings-tabs active="users">
        <x-button icon="plus" data-modal-open="create-user">New user</x-button>
    </x-settings-tabs>

    <x-card>
        <form method="GET" class="flex flex-wrap items-center justify-end gap-3 px-6 py-4">
            <div class="relative w-full sm:w-72">
                <x-icon name="magnifying-glass" class="pointer-events-none absolute top-1/2 left-3 size-5 -translate-y-1/2 text-gray-400" />
                <input type="search" name="search" value="{{ $search }}" placeholder="Search name or email" aria-label="Search" class="gf-input ps-10">
            </div>
            <select name="role" aria-label="Role" class="gf-input select-arrow w-full sm:w-48">
                <option value="">All roles</option>
                @foreach ($roles as $role)
                    <option value="{{ $role->value }}" @selected($roleFilter === $role->value)>{{ $role->label() }}</option>
                @endforeach
            </select>
            <x-button type="submit" color="gray" icon="funnel">Filter</x-button>
        </form>

        <div class="overflow-x-auto border-t border-gray-200">
            <table class="gf-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Last sign-in</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        @php $isSelf = $user->is(auth()->user()); @endphp
                        <tr>
                            <td class="font-medium whitespace-nowrap">{{ $user->name }}@if ($isSelf) <span class="text-xs text-gray-400">(you)</span>@endif</td>
                            <td class="text-gray-500">{{ $user->email }}</td>
                            <td class="whitespace-nowrap">{{ $user->role->label() }}</td>
                            <td>
                                @if ($user->active_yn)
                                    <x-badge classes="bg-emerald-100 text-emerald-800 ring-emerald-200">Active</x-badge>
                                @else
                                    <x-badge>Deactivated</x-badge>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-gray-500 tabular-nums">{{ $user->last_login_at?->format('d/m/Y H:i') ?? 'Never' }}</td>
                            <td>
                                <div class="flex items-center justify-end gap-2">
                                    <x-icon-button icon="pencil-square" label="Edit {{ $user->name }}" data-modal-open="edit-user-{{ $user->id }}" />
                                    @if ($isSelf)
                                        <x-icon-button icon="trash" label="Deactivate {{ $user->name }}" color="danger" disabled-reason="You can't deactivate your own account" />
                                    @elseif ($user->active_yn)
                                        <form method="POST" action="{{ route('settings.users.destroy', $user) }}"
                                              data-confirm="{{ $user->name }} will no longer be able to sign in. Their history stays in the audit trail, and you can reactivate them from Edit."
                                              data-confirm-title="Deactivate user?" data-confirm-button="Yes, deactivate">
                                            @csrf
                                            @method('DELETE')
                                            <x-icon-button type="submit" icon="trash" label="Deactivate {{ $user->name }}" color="danger" />
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <x-empty-row colspan="6" message="No users found" />
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="border-t border-gray-200 px-6 py-3">{{ $users->links() }}</div>
        @endif
    </x-card>

    <x-modal id="create-user" heading="New user" description="Give an IT team member access to the system." icon="user-plus" :open="$reopen === 'create-user'">
        @if ($reopen === 'create-user')
            <x-form-errors />
        @endif
        <form id="create-user-form" method="POST" action="{{ route('settings.users.store') }}">
            @csrf
            <input type="hidden" name="_modal" value="create-user">
            @include('settings.users._form', ['targetUser' => null, 'prefix' => 'create-user-', 'useOld' => $reopen === 'create-user'])
        </form>
        <x-slot:footer>
            <x-button type="submit" form="create-user-form">Create</x-button>
            <x-button color="gray" data-modal-close>Cancel</x-button>
        </x-slot:footer>
    </x-modal>

    @foreach ($users as $user)
        @php $modalId = 'edit-user-'.$user->id; @endphp
        <x-modal :id="$modalId" heading="Edit user" :description="$user->name.' ('.$user->email.')'" icon="pencil-square" :open="$reopen === $modalId">
            @if ($reopen === $modalId)
                <x-form-errors />
            @endif
            <form id="{{ $modalId }}-form" method="POST" action="{{ route('settings.users.update', $user) }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="_modal" value="{{ $modalId }}">
                @include('settings.users._form', ['targetUser' => $user, 'prefix' => $modalId.'-', 'useOld' => $reopen === $modalId])
            </form>
            <x-slot:footer>
                <x-button type="submit" form="{{ $modalId }}-form">Save changes</x-button>
                <x-button color="gray" data-modal-close>Cancel</x-button>
            </x-slot:footer>
        </x-modal>
    @endforeach
@endsection
