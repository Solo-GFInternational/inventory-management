{{--
    Item form fields, shared by the create and edit pages.
      $asset       the item being edited, or null when creating
      $categories  every category
      $statuses    statuses that can be set by hand
      $conditions  every condition
--}}
@php
    $isAssigned = $asset?->status === \App\Enums\AssetStatus::Assigned;
    $specifications = old('specifications', $asset?->specifications ?? []);
@endphp

<div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label for="name" class="gf-label">Item name <span class="text-danger-600">*</span></label>
        <input id="name" name="name" value="{{ old('name', $asset?->name) }}" required maxlength="255" placeholder="e.g. Dell Latitude 5440" class="gf-input">
    </div>

    <div>
        <label for="category_id" class="gf-label">Category <span class="text-danger-600">*</span></label>
        <select id="category_id" name="category_id" required class="gf-input select-arrow">
            <option value="">Select a category</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(old('category_id', $asset?->category_id) == $category->id)>{{ $category->name }} ({{ $category->code }})</option>
            @endforeach
        </select>
    </div>

    <div>
        <label for="asset_tag" class="gf-label">Item code</label>
        <input id="asset_tag" name="asset_tag" value="{{ old('asset_tag', $asset?->asset_tag) }}" maxlength="50" @required($asset !== null)
               placeholder="Generated automatically" class="gf-input font-mono uppercase">
        <p class="gf-hint">
            @if ($asset)
                Changing the code means the printed QR label must be reprinted.
            @else
                Leave blank to generate one, or enter the code already on an existing sticker.
            @endif
        </p>
    </div>

    <div>
        <label for="manufacturer" class="gf-label">Manufacturer</label>
        <input id="manufacturer" name="manufacturer" value="{{ old('manufacturer', $asset?->manufacturer) }}" maxlength="255" class="gf-input">
    </div>

    <div>
        <label for="model" class="gf-label">Model</label>
        <input id="model" name="model" value="{{ old('model', $asset?->model) }}" maxlength="255" class="gf-input">
    </div>

    <div>
        <label for="serial_number" class="gf-label">Serial number</label>
        <input id="serial_number" name="serial_number" value="{{ old('serial_number', $asset?->serial_number) }}" maxlength="255" class="gf-input font-mono">
    </div>

    <div>
        <label for="location" class="gf-label">Location</label>
        <input id="location" name="location" value="{{ old('location', $asset?->location) }}" maxlength="150" list="location-options" placeholder="e.g. Head Office - Level 2" class="gf-input">
        {{-- Suggestions from ref.types (group "location"); any other text is still accepted. --}}
        <datalist id="location-options">
            @foreach (\App\Models\LookupType::options('location') as $option)
                <option value="{{ $option->type_name }}"></option>
            @endforeach
        </datalist>
    </div>

    <div>
        <label for="status" class="gf-label">Status</label>
        @if ($isAssigned)
            <p class="gf-readonly-field">Assigned</p>
            <p class="gf-hint">Return the item from its page to change the status.</p>
        @else
            <select id="status" name="status" class="gf-input select-arrow">
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected(old('status', $asset?->status->value ?? 'available') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        @endif
    </div>

    <div>
        <label for="condition" class="gf-label">Condition</label>
        <select id="condition" name="condition" class="gf-input select-arrow">
            @foreach ($conditions as $condition)
                <option value="{{ $condition->value }}" @selected(old('condition', $asset?->condition->value ?? 'good') === $condition->value)>{{ $condition->label() }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <label for="purchased_at" class="gf-label">Purchase date</label>
        <input id="purchased_at" name="purchased_at" type="date" value="{{ old('purchased_at', $asset?->purchased_at?->toDateString()) }}" class="gf-input">
    </div>

    <div>
        <label for="purchase_cost" class="gf-label">Purchase cost</label>
        <input id="purchase_cost" name="purchase_cost" type="number" min="0" step="0.01" value="{{ old('purchase_cost', $asset?->purchase_cost) }}" class="gf-input">
    </div>

    <div>
        <label for="warranty_expires_at" class="gf-label">Warranty expires</label>
        <input id="warranty_expires_at" name="warranty_expires_at" type="date" value="{{ old('warranty_expires_at', $asset?->warranty_expires_at?->toDateString()) }}" class="gf-input">
    </div>

    <fieldset class="sm:col-span-2">
        <legend class="gf-label">Specifications</legend>
        <p class="-mt-1 mb-3 text-sm text-gray-500">Any details worth recording — e.g. RAM, phone number, ICCID, IMEI, carrier.</p>
        <div class="space-y-2" data-spec-rows>
            @foreach ([...$specifications, '' => ''] as $key => $value)
                <div class="grid grid-cols-[minmax(0,2fr)_minmax(0,3fr)] gap-2">
                    <input name="spec_keys[]" value="{{ $key }}" placeholder="Detail" aria-label="Detail name" class="gf-input">
                    <input name="spec_values[]" value="{{ $value }}" placeholder="Value" aria-label="Detail value" class="gf-input">
                </div>
            @endforeach
        </div>
        <button type="button" data-spec-add class="mt-2 text-sm font-medium text-primary-600 hover:text-primary-500">+ Add another detail</button>
    </fieldset>

    <div class="sm:col-span-2">
        <label for="notes" class="gf-label">Notes</label>
        <textarea id="notes" name="notes" rows="3" class="gf-input">{{ old('notes', $asset?->notes) }}</textarea>
    </div>
</div>
