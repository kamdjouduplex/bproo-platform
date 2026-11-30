<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Exceptions\BusinessException;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        return view('settings.edit', [
            'settings' => [
                'company_name' => Setting::get('company_name', ''),
                'currency' => Setting::get('currency', 'XOF'),
                'currency_decimals' => Setting::get('currency_decimals', '0'),
                'timezone' => Setting::get('timezone', config('app.timezone')),
                'phone' => Setting::get('phone', ''),
                'address' => Setting::get('address', ''),
                'receipt_footer' => Setting::get('receipt_footer', ''),
                'sales_can_discount' => Setting::get('sales_can_discount', '0') === '1',
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:150'],
            'currency' => ['required', 'string', 'size:3'],
            'currency_decimals' => ['required', 'integer', 'min:0', 'max:2'],
            'timezone' => ['required', Rule::in(array_keys(config('eau.timezones')))],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:255'],
            'receipt_footer' => ['nullable', 'string', 'max:255'],
        ]);

        $currency = strtoupper($data['currency']);
        if (preg_match('/^[A-Z]{3}$/', $currency) !== 1) {
            throw new BusinessException('La devise doit être un code de 3 lettres, par exemple XOF ou XAF.');
        }

        Setting::put('company_name', trim($data['company_name']));
        Setting::put('currency', $currency);
        Setting::put('currency_decimals', (string) $data['currency_decimals']);
        Setting::put('timezone', $data['timezone']);
        Setting::put('phone', trim((string) ($data['phone'] ?? '')));
        Setting::put('address', trim((string) ($data['address'] ?? '')));
        Setting::put('receipt_footer', trim((string) ($data['receipt_footer'] ?? '')));
        Setting::put('sales_can_discount', $request->boolean('sales_can_discount') ? '1' : '0');

        config(['app.timezone' => $data['timezone']]);
        date_default_timezone_set($data['timezone']);

        return redirect()->route('settings.edit')->with('success', 'Paramètres enregistrés.');
    }
}
