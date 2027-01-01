<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\Adsense;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Halaman Iklan: ID penerbit, unit iklan artikel, dan saklarnya. Khusus peran admin. */
class AdController extends Controller
{
    public function edit(Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403);

        return view('admin.ads', ['setting' => Setting::current()]);
    }

    public function update(Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403);
        $data = $request->validate([
            'adsense_client' => ['nullable', 'string', 'max:1000'],
            'adsense_slot_article' => ['nullable', 'string', 'max:5000'],
            'adsense_slot_end' => ['nullable', 'string', 'max:5000'],
            'adsense_article_position' => ['required', 'integer', 'between:1,'.Adsense::MAX_POSITION],
        ], [], ['adsense_article_position' => 'posisi iklan']);

        $client = Adsense::clientId($data['adsense_client'] ?? null);
        if (filled($data['adsense_client'] ?? null) && ! $client) {
            throw ValidationException::withMessages(['adsense_client' => 'ID penerbit tidak dikenali. Bentuknya pub- diikuti 16 angka.']);
        }

        // Dari kode yang ditempel hanya nomor slot yang disimpan, tidak pernah HTML atau skripnya.
        $values = ['adsense_client' => $client, 'adsense_article_position' => (int) $data['adsense_article_position']];
        $errors = [];
        foreach (['adsense_slot_article', 'adsense_slot_end'] as $key) {
            $raw = $data[$key] ?? null;
            $values[$key] = Adsense::slotId($raw);
            if (filled($raw) && ! $values[$key]) {
                $errors[$key] = 'Nomor slot tidak ditemukan. Tempel seluruh kode unit iklan dari AdSense, atau isi nomor slotnya saja (angka).';
            } elseif ($other = Adsense::foreignClient($raw, $client)) {
                $errors[$key] = $client
                    ? "Kode ini milik ID penerbit {$other}, berbeda dari ID penerbit situs ({$client})."
                    : "Isi dulu ID penerbit. Kode ini milik {$other}.";
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
        foreach (['adsense_units_enabled', 'adsense_article_enabled', 'adsense_end_enabled'] as $key) {
            $values[$key] = $request->boolean($key);
        }

        $setting = Setting::query()->first() ?? new Setting;
        $setting->fill($values)->save();
        Audit::log('ads', 'update', 'Memperbarui pengaturan iklan');

        return redirect()->route('admin.ads')->with('success', 'Pengaturan iklan disimpan.');
    }
}
