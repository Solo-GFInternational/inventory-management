{{--
    User account fields, shared by the create and edit modals.
      $targetUser  the account being edited, or null when creating
      $prefix      prefix for field ids, unique per form on the page
      $useOld      whether to repopulate from old() input (only for the form that was submitted)
--}}
@php
    $value = fn (string $field, $default = null) => $useOld ? old($field, $default) : $default;
    $editingSelf = $targetUser !== null && $targetUser->is(auth()->user());
@endphp

<div class="space-y-6">
    <div>
        <label for="{{ $prefix }}name" class="gf-label">Name <span class="text-danger-600">*</span></label>
        <input id="{{ $prefix }}name" name="name" value="{{ $value('name', $targetUser?->name) }}" required maxlength="255" class="gf-input">
    </div>

    <div>
        <label for="{{ $prefix }}email" class="gf-label">Email <span class="text-danger-600">*</span></label>
        <input id="{{ $prefix }}email" name="email" type="email" value="{{ $value('email', $targetUser?->email) }}" required maxlength="255" class="gf-input">
    </div>

    <div>
        <label for="{{ $prefix }}role" class="gf-label">Role <span class="text-danger-600">*</span></label>
        @if ($editingSelf)
            <input type="hidden" name="role" value="{{ $targetUser->role->value }}">
            <p class="gf-readonly-field">{{ $targetUser->role->label() }}</p>
            <p class="gf-hint">You can't change your own role.</p>
        @else
            <select id="{{ $prefix }}role" name="role" required class="gf-input select-arrow">
                @foreach ($roles as $role)
                    <option value="{{ $role->value }}" @selected($value('role', $targetUser?->role->value ?? \App\Enums\UserRole::Staff->value) === $role->value)>{{ $role->label() }}</option>
                @endforeach
            </select>
            <p class="gf-hint">Administrators can also manage settings, users and the audit trail.</p>
        @endif
    </div>

    @if ($targetUser)
        <input type="hidden" name="active_yn" value="{{ $editingSelf ? 1 : 0 }}">
        @unless ($editingSelf)
            <label class="flex items-center gap-2 text-sm font-medium text-gray-950">
                <input type="checkbox" name="active_yn" value="1" @checked($value('active_yn', $targetUser->active_yn)) class="size-4 rounded accent-primary-600">
                Account active (can sign in)
            </label>
        @endunless
    @endif

    <div>
        <label for="{{ $prefix }}password" class="gf-label">{{ $targetUser ? 'New password' : 'Password' }} @unless ($targetUser)<span class="text-danger-600">*</span>@endunless</label>
        <div class="relative" data-password-field>
            <input id="{{ $prefix }}password" name="password" type="password" @required(! $targetUser) autocomplete="new-password" class="gf-input pr-10">
            <button type="button" data-password-toggle aria-label="Show password" class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-400 hover:text-gray-500">
                <span data-icon-show><x-icon name="eye" /></span>
                <span data-icon-hide hidden><x-icon name="eye-slash" /></span>
            </button>
        </div>
        @if ($targetUser)
            <p class="gf-hint">Leave blank to keep the current password.</p>
        @endif
    </div>

    <div>
        <label for="{{ $prefix }}password_confirmation" class="gf-label">Confirm password</label>
        <input id="{{ $prefix }}password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="gf-input">
    </div>
</div>
