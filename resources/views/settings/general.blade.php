@extends('layouts.app')
@section('title', 'Settings')

@section('content')
    <x-settings-tabs active="general" />

    <form method="POST" action="{{ route('settings.update') }}" class="space-y-8">
        @csrf
        @method('PUT')
        <x-form-errors />

        <x-card title="Organisation" icon="adjustments-horizontal" subtitle="Shown on the sign-in page and printed on asset labels.">
            <div class="grid grid-cols-1 gap-6 p-6 sm:grid-cols-2">
                <div>
                    <label for="organization_name" class="gf-label">Organisation name <span class="text-danger-600">*</span></label>
                    <input id="organization_name" name="organization_name" value="{{ old('organization_name', $settings['organization_name']) }}" required maxlength="255" class="gf-input">
                </div>
                <div>
                    <label for="it_support_email" class="gf-label">IT support email</label>
                    <input id="it_support_email" name="it_support_email" type="email" value="{{ old('it_support_email', $settings['it_support_email']) }}" maxlength="255" class="gf-input">
                    <p class="gf-hint">Printed on labels as "If found, contact…".</p>
                </div>
            </div>
        </x-card>

        <x-card title="Item codes" icon="qr-code" subtitle="How new items are numbered. Existing codes are never changed.">
            <div class="grid grid-cols-1 gap-6 p-6 sm:grid-cols-2">
                <div>
                    <label for="asset_code_prefix" class="gf-label">Prefix</label>
                    <input id="asset_code_prefix" name="asset_code_prefix" value="{{ old('asset_code_prefix', $settings['asset_code_prefix']) }}" maxlength="10" class="gf-input font-mono uppercase">
                    <p class="gf-hint">Letters and numbers only. Leave blank for no prefix.</p>
                </div>
                <div>
                    <label for="asset_code_padding" class="gf-label">Number of digits <span class="text-danger-600">*</span></label>
                    <input id="asset_code_padding" name="asset_code_padding" type="number" min="3" max="10" value="{{ old('asset_code_padding', $settings['asset_code_padding']) }}" required class="gf-input">
                </div>
                <div class="sm:col-span-2">
                    <p class="gf-label">Example</p>
                    <p class="gf-readonly-field font-mono">
                        {{ collect([$settings['asset_code_prefix'], 'LAP', str_pad('42', (int) $settings['asset_code_padding'], '0', STR_PAD_LEFT)])->filter()->join('-') }}
                    </p>
                    <p class="gf-hint">
                        Format: prefix – category code – number. QR codes open <span class="font-mono">{{ $scanUrlExample }}</span>.
                        The address comes from APP_URL and must be reachable from staff phones.
                    </p>
                </div>
            </div>
        </x-card>

        <x-card title="Assignments" icon="user-plus">
            <div class="grid grid-cols-1 gap-6 p-6 sm:grid-cols-2">
                <div>
                    <label for="default_loan_days" class="gf-label">Default loan period (days)</label>
                    <input id="default_loan_days" name="default_loan_days" type="number" min="1" max="3650" value="{{ old('default_loan_days', $settings['default_loan_days']) }}" class="gf-input">
                    <p class="gf-hint">Pre-fills the expected return date when assigning. Leave blank for no default.</p>
                </div>
            </div>
        </x-card>

        <div class="flex justify-end">
            <x-button type="submit">Save settings</x-button>
        </div>
    </form>
@endsection
