@extends('layouts.app')
@section('title', 'Categories')

@section('content')
    @php $reopen = old('_modal'); @endphp

    <x-settings-tabs active="categories">
        <x-button icon="plus" data-modal-open="create-category">New category</x-button>
    </x-settings-tabs>

    @error('category')
        <div class="mb-6 rounded-lg bg-danger-50 px-4 py-3 text-sm text-danger-700 ring-1 ring-danger-600/20" role="alert">{{ $message }}</div>
    @enderror

    <x-card title="Equipment categories" icon="tag" subtitle="The category code becomes part of every item code, e.g. ICT-LAP-000042. Item counts include active items only.">
        <div class="overflow-x-auto">
            <table class="gf-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Code</th>
                        <th>Description</th>
                        <th class="text-end">Items</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr @class(['opacity-60' => ! $category->active_yn])>
                            <td class="font-medium whitespace-nowrap">
                                {{ $category->name }}
                                @unless ($category->active_yn)
                                    <x-badge class="ms-2">Inactive</x-badge>
                                @endunless
                            </td>
                            <td class="font-mono text-sm">{{ $category->code }}</td>
                            <td class="text-gray-500">{{ $category->description ?? '—' }}</td>
                            <td class="text-end tabular-nums">{{ $category->assets_count }}</td>
                            <td>
                                <div class="flex items-center justify-end gap-2">
                                    <x-icon-button icon="pencil-square" label="Edit {{ $category->name }}" data-modal-open="edit-category-{{ $category->id }}" />
                                    @if ($category->active_yn)
                                        <form method="POST" action="{{ route('settings.categories.destroy', $category) }}"
                                              data-confirm="{{ $category->name }} won't be offered for new items. Existing items keep it, and you can reactivate it from Edit."
                                              data-confirm-title="Deactivate category?" data-confirm-button="Yes, deactivate">
                                            @csrf
                                            @method('DELETE')
                                            <x-icon-button type="submit" icon="trash" label="Deactivate {{ $category->name }}" color="danger" />
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <x-empty-row colspan="5" message="No categories yet" />
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    @foreach ([null, ...$categories] as $category)
        @php $modalId = $category ? 'edit-category-'.$category->id : 'create-category'; @endphp
        <x-modal :id="$modalId" :heading="$category ? 'Edit category' : 'New category'" icon="tag" :open="$reopen === $modalId">
            @if ($reopen === $modalId)
                <x-form-errors />
            @endif
            <form id="{{ $modalId }}-form" method="POST" action="{{ $category ? route('settings.categories.update', $category) : route('settings.categories.store') }}" class="space-y-6">
                @csrf
                @if ($category)
                    @method('PUT')
                @endif
                <input type="hidden" name="_modal" value="{{ $modalId }}">
                @php $value = fn (string $field, $default = null) => $reopen === $modalId ? old($field, $default) : $default; @endphp
                <div>
                    <label for="{{ $modalId }}-name" class="gf-label">Name <span class="text-danger-600">*</span></label>
                    <input id="{{ $modalId }}-name" name="name" value="{{ $value('name', $category?->name) }}" required maxlength="255" class="gf-input">
                </div>
                <div>
                    <label for="{{ $modalId }}-code" class="gf-label">Code <span class="text-danger-600">*</span></label>
                    <input id="{{ $modalId }}-code" name="code" value="{{ $value('code', $category?->code) }}" required maxlength="10" pattern="[A-Za-z0-9]+"
                           oninput="this.value = this.value.toUpperCase()" class="gf-input font-mono uppercase">
                    <p class="gf-hint">Short, e.g. LAP or SIM. Changing it doesn't alter existing item codes.</p>
                </div>
                <div>
                    <label for="{{ $modalId }}-description" class="gf-label">Description</label>
                    <textarea id="{{ $modalId }}-description" name="description" rows="2" maxlength="500" class="gf-input">{{ $value('description', $category?->description) }}</textarea>
                </div>
                @if ($category)
                    <input type="hidden" name="active_yn" value="0">
                    <label class="flex items-center gap-2 text-sm font-medium text-gray-950">
                        <input type="checkbox" name="active_yn" value="1" @checked($value('active_yn', $category->active_yn)) class="size-4 rounded accent-primary-600">
                        Active (offered for new items)
                    </label>
                @endif
            </form>
            <x-slot:footer>
                <x-button type="submit" form="{{ $modalId }}-form">{{ $category ? 'Save changes' : 'Create' }}</x-button>
                <x-button color="gray" data-modal-close>Cancel</x-button>
            </x-slot:footer>
        </x-modal>
    @endforeach
@endsection
