<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateSettingsRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(): View
    {
        return view('settings.general', [
            'settings' => Setting::allWithDefaults(),
            'scanUrlExample' => str_replace('{tag}', 'ICT-LAP-000001', config('inventory.scan_url')),
        ]);
    }

    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        $values = $request->validated();
        $values['asset_code_padding'] = (int) $values['asset_code_padding'];
        $values['default_loan_days'] = isset($values['default_loan_days']) ? (int) $values['default_loan_days'] : null;

        Setting::updateMany($values);

        return redirect()->route('settings.edit')->with('status', 'Settings saved.');
    }
}
