<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Setting;
use App\Support\Audit;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function edit()
    {
        return view('admin.settings', [
            'setting' => Setting::current(),
            'menus' => Menu::with(['items'])->orderBy('id')->get(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'site_name' => ['required', 'string', 'max:255'],
            'site_tagline' => ['nullable', 'string', 'max:150'],
            'site_description' => ['nullable', 'string', 'max:255'],
            'search_placeholder' => ['nullable', 'string', 'max:255'],
            'seo_home_title' => ['nullable', 'string', 'max:255'],
            'seo_home_description' => ['nullable', 'string', 'max:255'],
            'seo_google_site_verification' => ['nullable', 'string', 'max:255'],
            'footer_about' => ['nullable', 'string', 'max:1000'],
            'footer_copyright' => ['nullable', 'string', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'contact_address' => ['nullable', 'string', 'max:255'],
            'social_instagram' => ['nullable', 'url', 'max:255'],
            'social_x' => ['nullable', 'url', 'max:255'],
            'social_github' => ['nullable', 'url', 'max:255'],
            'social_linkedin' => ['nullable', 'url', 'max:255'],
            'payment_instructions' => ['nullable', 'string', 'max:3000'],
            'whatsapp_number' => ['nullable', 'string', 'max:30'],
            'midtrans_merchant_id' => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9-]+$/'],
            'midtrans_client_key' => ['nullable', 'string', 'max:120', 'regex:/^[A-Za-z0-9-]+$/'],
            'midtrans_server_key' => ['nullable', 'string', 'max:120', 'regex:/^[A-Za-z0-9-]+$/'],
            // Tanpa SVG: SVG bisa berisi skrip. Gambar diproses ulang jadi PNG baru.
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'logo_dark' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'favicon' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
        ], ['logo.mimes' => 'Logo harus PNG, JPG, atau WebP.', 'logo_dark.mimes' => 'Logo harus PNG, JPG, atau WebP.', 'favicon.mimes' => 'Ikon harus PNG, JPG, atau WebP.']);
        unset($data['logo'], $data['logo_dark'], $data['favicon']);
        $data['seo_google_site_verification'] = \App\Support\Seo::verificationCode($data['seo_google_site_verification'] ?? null);
        $data['seo_indexing_enabled'] = $request->boolean('seo_indexing_enabled');
        $data['store_enabled'] = $request->boolean('store_enabled');
        $data['manual_transfer_enabled'] = $request->boolean('manual_transfer_enabled');
        $data['midtrans_enabled'] = $request->boolean('midtrans_enabled');
        $data['midtrans_production'] = $request->boolean('midtrans_production');

        $setting = Setting::query()->first() ?? new Setting;
        // Server key tidak pernah dikirim balik ke form: kosong = pertahankan yang lama.
        if (blank($data['midtrans_server_key'] ?? null)) {
            unset($data['midtrans_server_key']);
        }
        if ($request->boolean('midtrans_clear_server_key')) {
            $data['midtrans_server_key'] = null;
        }
        $hasServerKey = array_key_exists('midtrans_server_key', $data) ? filled($data['midtrans_server_key']) : filled($setting->getRawOriginal('midtrans_server_key'));
        if ($data['midtrans_enabled'] && (! $hasServerKey || blank($data['midtrans_client_key']))) {
            return back()->withInput()->withErrors(['midtrans_server_key' => 'Isi Server Key dan Client Key Midtrans sebelum mengaktifkannya.'])->withFragment('toko');
        }
        if (! $data['manual_transfer_enabled'] && ! $data['midtrans_enabled']) {
            return back()->withInput()->withErrors(['manual_transfer_enabled' => 'Aktifkan minimal satu metode pembayaran.'])->withFragment('toko');
        }

        $branding = $this->branding($request, $setting);
        $setting->fill($data + $branding['data'])->save();
        array_map([\App\Support\Branding::class, 'deleteLogo'], $branding['oldLogos']);
        \App\Support\Branding::deleteIcon($branding['oldIcon']);
        Audit::log('settings', 'update', 'Memperbarui pengaturan situs'.(array_key_exists('midtrans_server_key', $data) ? ' (termasuk Server Key Midtrans)' : ''));

        return back()->with('success', 'Pengaturan disimpan.');
    }

    /** Logo terang, logo gelap, dan ikon: unggah baru atau hapus. Berkas lama dihapus setelah tersimpan. */
    private function branding(Request $request, Setting $setting): array
    {
        $data = [];
        $oldLogos = [];
        $oldIcon = null;
        foreach (['logo' => 'logo_path', 'logo_dark' => 'logo_dark_path'] as $field => $column) {
            if ($request->hasFile($field)) {
                $data[$column] = \App\Support\Branding::storeLogo($request->file($field), $field);
            } elseif ($request->boolean("remove_{$field}")) {
                $data[$column] = null;
            }
            if (array_key_exists($column, $data)) {
                $oldLogos[] = $setting->$column;
            }
        }
        if ($request->hasFile('favicon')) {
            $data['favicon_path'] = \App\Support\Branding::storeIcon($request->file('favicon'));
        } elseif ($request->boolean('remove_favicon')) {
            $data['favicon_path'] = null;
        }
        if (array_key_exists('favicon_path', $data)) {
            $oldIcon = $setting->favicon_path;
        }

        return ['data' => $data, 'oldLogos' => $oldLogos, 'oldIcon' => $oldIcon];
    }

    /** Buat atau cabut token API otomatisasi (n8n). Token hanya ditampilkan sekali; yang disimpan hash-nya. */
    public function automationToken(Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403);
        $setting = Setting::query()->first() ?? new Setting;
        $revoke = $request->boolean('cabut');
        $token = $revoke ? null : 'agp_'.bin2hex(random_bytes(32));
        $setting->forceFill([
            'automation_token_hash' => $token ? hash('sha256', $token) : null,
            'automation_token_created_at' => $token ? now() : null,
        ])->save();
        Audit::log('settings', 'update', $revoke ? 'Mencabut token otomatisasi' : 'Membuat token otomatisasi baru');

        return redirect()->to(route('admin.settings').'#otomatisasi')
            ->with('success', $revoke ? 'Token otomatisasi dicabut.' : 'Token baru dibuat. Salin sekarang, token tidak akan ditampilkan lagi.')
            ->with('automation_token', $token);
    }

    public function storeMenuItem(Request $request, Menu $menu)
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:100'],
            'url' => ['required', 'string', 'max:255'],
        ]);
        $menu->items()->create($data + ['target' => '_self', 'order' => (int) $menu->items()->max('order') + 1]);

        return back()->with('success', 'Item menu ditambahkan.')->withFragment('menu');
    }

    public function updateMenuItem(Request $request, MenuItem $item)
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:100'],
            'url' => ['required', 'string', 'max:255'],
            'order' => ['required', 'integer', 'min:0', 'max:999'],
        ]);
        $item->update($data);

        return back()->with('success', 'Item menu diperbarui.')->withFragment('menu');
    }

    public function destroyMenuItem(MenuItem $item)
    {
        $item->delete();

        return back()->with('success', 'Item menu dihapus.')->withFragment('menu');
    }
}
