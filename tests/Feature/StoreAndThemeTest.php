<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Jalankan dengan database MySQL (perubahan otomatis di-rollback):
 * APP_URL=http://localhost DB_CONNECTION=mysql DB_DATABASE=agusp_db php artisan test
 */
class StoreAndThemeTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        // Mulai dari galeri lengkap, apa pun tema yang disembunyikan di situs asli (di-rollback setelah tes).
        \App\Models\Setting::query()->update(['hidden_themes' => null, 'manual_transfer_enabled' => true, 'midtrans_enabled' => false]);
    }

    private function makeProduct(array $attrs = []): Product
    {
        $this->actingAs(User::first());
        $this->post('/admin/products', $attrs + [
            'name' => 'Template Uji', 'type' => 'template', 'price' => 150000, 'sale_price' => 99000,
            'status' => 'published', 'features' => "Fitur A\nFitur B",
            'product_file' => UploadedFile::fake()->create('template.zip', 50, 'application/zip'),
            'cover_image' => UploadedFile::fake()->image('cover.png'),
        ])->assertRedirect()->assertSessionHasNoErrors();
        auth()->logout();

        return Product::where('name', $attrs['name'] ?? 'Template Uji')->latest('id')->firstOrFail();
    }

    public function test_paid_purchase_flow(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        Setting::query()->first()->update(['payment_instructions' => 'BCA 123 a.n. Uji']);
        $product = $this->makeProduct();

        $this->assertSame(99000, $product->final_price);
        $this->assertSame(['Fitur A', 'Fitur B'], $product->features);
        Storage::disk('local')->assertExists($product->file_path);

        $this->get('/produk')->assertOk()->assertSee('Template Uji');
        $this->get('/')->assertOk()->assertSee('Produk Digital');
        $this->get('/produk/'.$product->slug)->assertOk()->assertSee('Rp99.000');

        // Tamu harus masuk dulu sebelum membeli.
        $this->get('/produk/'.$product->slug)->assertSee('Masuk untuk membeli');
        $this->post('/produk/'.$product->slug.'/beli', ['payment_method' => 'manual_transfer'])->assertRedirect(route('customer.login'));

        $buyer = \App\Models\Customer::create(['name' => 'Pembeli Uji', 'email' => 'b@example.test', 'password' => 'rahasia123']);
        $this->actingAs($buyer, 'customer');
        $this->get('/produk/'.$product->slug)->assertSee('Dibeli sebagai')->assertSee('Transfer manual');
        $res = $this->post('/produk/'.$product->slug.'/beli', ['payment_method' => 'manual_transfer']);
        $order = Order::where('buyer_email', 'b@example.test')->firstOrFail();
        $res->assertRedirect(route('order.show', ['code' => $order->code, 't' => $order->download_token]));
        $this->assertSame(99000, $order->amount);
        $this->assertSame($buyer->id, $order->customer_id);
        $this->get('/pesanan/'.$order->code)->assertOk(); // pemilik akun boleh tanpa token
        $this->get('/akun')->assertOk()->assertSee($order->code);
        $this->post('/produk/'.$product->slug.'/beli', ['payment_method' => 'midtrans'])->assertSessionHasErrors('payment_method'); // Midtrans nonaktif

        // Orang lain tanpa token tidak bisa membuka; belum lunas tidak bisa unduh
        $other = \App\Models\Customer::create(['name' => 'Lain', 'email' => 'lain@example.test', 'password' => 'rahasia123']);
        $this->actingAs($other, 'customer');
        $this->get('/pesanan/'.$order->code)->assertNotFound();
        $this->actingAs($buyer, 'customer');
        $this->get('/pesanan/'.$order->code.'?t='.$order->download_token)->assertOk()->assertSee('BCA 123');
        $this->get('/unduh/'.$order->download_token)->assertForbidden();

        $this->post('/pesanan/'.$order->code.'/bukti?t='.$order->download_token, ['payment_proof' => UploadedFile::fake()->image('bukti.jpg')])->assertRedirect();
        $this->assertSame('awaiting_review', $order->fresh()->status);

        $this->actingAs(User::first(), 'web');
        $this->get('/admin/orders')->assertOk()->assertSee($order->code);
        $this->get('/admin/orders/'.$order->id)->assertOk();
        $this->get('/admin/orders/'.$order->id.'/proof')->assertOk();
        $this->patch('/admin/orders/'.$order->id, ['status' => 'paid'])->assertRedirect();
        $this->assertTrue($order->fresh()->is_paid);
        $this->assertSame(1, $product->fresh()->sales_count);
        auth()->logout();

        $this->get('/unduh/'.$order->download_token)->assertOk()->assertDownload('template.zip');
        $this->assertSame(1, $order->fresh()->download_count);
    }

    public function test_free_product_is_instant(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $product = $this->makeProduct(['name' => 'Ebook Gratis Uji', 'type' => 'ebook', 'price' => 0, 'sale_price' => null]);
        $this->actingAs(\App\Models\Customer::create(['name' => 'A', 'email' => 'free@example.test', 'password' => 'rahasia123']), 'customer');
        $this->post('/produk/'.$product->slug.'/beli')->assertRedirect();
        $order = Order::where('buyer_email', 'free@example.test')->firstOrFail();
        $this->assertTrue($order->is_paid);
        $this->get('/unduh/'.$order->download_token)->assertOk();
    }

    public function test_draft_product_hidden_and_admin_pages(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $product = $this->makeProduct(['name' => 'Draf Uji', 'status' => 'draft']);
        $this->get('/produk/'.$product->slug)->assertNotFound();

        $this->actingAs(User::first());
        foreach (['/admin', '/admin/customers', '/admin/products', '/admin/products/create', '/admin/products/'.$product->slug.'/edit', '/admin/orders', '/admin/themes', '/admin/settings'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_theme_switch_and_customize(): void
    {
        $this->actingAs(User::first());
        foreach (array_keys(config('themes.themes')) as $key) {
            $this->post('/admin/themes/activate', ['theme' => $key])->assertRedirect();
            $this->get('/')->assertOk()->assertSee('data-theme="'.$key.'"', false);
            $this->get('/artikel')->assertOk();
        }

        $this->put('/admin/themes', [
            'primary' => '#123456', 'accent' => '#abcdef', 'font_body' => 'inter', 'font_heading' => 'lora',
            'radius' => 'sharp', 'layout' => 'minimal', 'mode' => 'dark',
            'sections' => ['latest', 'featured'], 'order' => 'latest,featured,products',
            'announcement' => 'Promo uji coba', 'announcement_url' => '/produk',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->get('/')->assertOk()->assertSee('--brand:#123456', false)->assertSee('Promo uji coba')->assertSee('family=inter', false)
            ->assertDontSee('Jelajah topik');
        $opts = Setting::first()->theme_options;
        $this->assertSame(['latest', 'featured'], $opts['sections']);

        $this->post('/admin/themes/reset')->assertRedirect();
        $this->assertNull(Setting::first()->theme_options);
    }

    public function test_business_layout_theme(): void
    {
        $this->actingAs(User::first());
        $this->post('/admin/themes/reset')->assertRedirect();
        $this->post('/admin/themes/activate', ['theme' => 'mentari'])->assertRedirect();
        $this->get('/')->assertOk()
            ->assertSee('--ink:#2c2a5a', false)->assertSee('background-color:#fff7ef', false)
            ->assertSee('Total dibaca')->assertSee('Topik unggulan')->assertSee('Belajar dan berkembang')
            ->assertSee('family=nunito', false);

        $this->put('/admin/themes', [
            'primary' => '#f97316', 'accent' => '#fbbf24', 'ink' => '#1e1b4b', 'font_body' => 'nunito', 'font_heading' => 'nunito',
            'radius' => 'pill', 'layout' => 'business', 'mode' => 'light',
            'sections' => ['hero', 'about'], 'order' => 'hero,about',
            'hero_title' => 'Judul hero uji', 'about_title' => 'Tentang uji',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->get('/')->assertOk()->assertSee('Judul hero uji')->assertSee('Tentang uji')->assertSee('--ink:#1e1b4b', false)
            ->assertDontSee('Topik unggulan');

        $this->put('/admin/themes', ['primary' => '#f97316', 'accent' => '#fbbf24', 'font_body' => 'nunito', 'font_heading' => 'nunito',
            'radius' => 'pill', 'layout' => 'business', 'mode' => 'light', 'hero_image' => 'javascript:alert(1)'])
            ->assertSessionHasErrors('hero_image');

        // Kembali ke tema klasik: konten tetap, susunan bagian bisnis dibuang.
        $this->post('/admin/themes/activate', ['theme' => 'prism'])->assertRedirect();
        $opts = Setting::first()->theme_options;
        $this->assertSame('Judul hero uji', $opts['hero_title']);
        $this->assertArrayNotHasKey('sections', $opts);
        $this->get('/')->assertOk()->assertDontSee('Total dibaca');
    }

    public function test_delete_and_restore_builtin_theme(): void
    {
        $this->actingAs(User::first());
        $this->post('/admin/themes/activate', ['theme' => 'prism'])->assertRedirect();

        // Tema aktif tidak bisa dihapus.
        $this->delete('/admin/themes/prism')->assertSessionHas('error');

        $this->delete('/admin/themes/candy')->assertRedirect()->assertSessionHas('success');
        $this->assertSame(['candy'], Setting::first()->hidden_themes);
        $this->get('/admin/themes')->assertOk()->assertSee('↺ Candy');
        $this->post('/admin/themes/activate', ['theme' => 'candy'])->assertSessionHasErrors('theme');
        $this->delete('/admin/themes/candy')->assertNotFound();

        $this->delete('/admin/themes/noir')->assertRedirect();
        $this->post('/admin/themes/restore', ['theme' => 'candy'])->assertRedirect();
        $this->assertSame(['noir'], Setting::first()->hidden_themes);
        $this->post('/admin/themes/restore')->assertRedirect();
        $this->assertNull(Setting::first()->hidden_themes);
        $this->post('/admin/themes/activate', ['theme' => 'candy'])->assertSessionHasNoErrors();
    }

    public function test_store_can_be_disabled(): void
    {
        Setting::query()->first()->update(['store_enabled' => false]);
        $this->get('/produk')->assertNotFound();
        $this->get('/')->assertOk()->assertDontSee(route('store.index').'"', false);
    }
}
