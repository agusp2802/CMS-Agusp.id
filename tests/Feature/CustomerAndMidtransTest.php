<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CustomerAndMidtransTest extends TestCase
{
    use DatabaseTransactions;

    private const SERVER_KEY = 'SB-Mid-server-UJICOBA123';

    protected function setUp(): void
    {
        parent::setUp();
        Setting::query()->first()->forceFill([
            'store_enabled' => true, 'manual_transfer_enabled' => true, 'midtrans_enabled' => true, 'midtrans_production' => false,
            'midtrans_client_key' => 'SB-Mid-client-UJICOBA', 'midtrans_server_key' => self::SERVER_KEY,
        ])->save();
    }

    private function product(): Product
    {
        return Product::create(['name' => 'Produk Midtrans Uji', 'slug' => 'produk-midtrans-uji', 'type' => 'template',
            'price' => 50000, 'status' => 'published', 'delivery_url' => 'https://example.test/akses']);
    }

    public function test_register_login_logout_and_admin_isolation(): void
    {
        $this->post('/daftar', ['name' => 'Budi Uji', 'email' => 'budi@example.test', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])
            ->assertRedirect(route('customer.account'));
        $this->assertAuthenticated('customer');
        $this->assertGuest('web');
        $this->get('/admin')->assertRedirect(route('admin.login')); // akun pembeli bukan admin
        $this->get('/akun')->assertOk()->assertSee('Budi Uji');
        $this->post('/keluar')->assertRedirect(route('home'));
        $this->assertGuest('customer');

        $this->post('/masuk', ['email' => 'budi@example.test', 'password' => 'salah'])->assertSessionHasErrors('email');
        $this->post('/masuk', ['email' => 'budi@example.test', 'password' => 'rahasia123'])->assertRedirect(route('customer.account'));

        // Akun yang diblokir admin tidak bisa masuk.
        $this->post('/keluar');
        $customer = Customer::where('email', 'budi@example.test')->first();
        $this->actingAs(User::first(), 'web')->patch('/admin/customers/'.$customer->id.'/toggle')->assertRedirect();
        $this->get('/admin/customers')->assertOk()->assertSee('budi@example.test');
        $this->post('/masuk', ['email' => 'budi@example.test', 'password' => 'rahasia123'])->assertSessionHasErrors('email');
    }

    public function test_login_returns_to_product_page(): void
    {
        Customer::create(['name' => 'C', 'email' => 'c@example.test', 'password' => 'rahasia123']);
        $this->get('/masuk?kembali=/produk/xyz')->assertOk();
        $this->post('/masuk', ['email' => 'c@example.test', 'password' => 'rahasia123'])->assertRedirect(url('/produk/xyz'));
        $this->post('/keluar');
        $this->get('/masuk?kembali=//evil.test')->assertOk();
        $this->post('/masuk', ['email' => 'c@example.test', 'password' => 'rahasia123'])->assertRedirect(route('customer.account'));
    }

    public function test_midtrans_checkout_and_signed_notification_marks_paid(): void
    {
        Http::fake([
            'app.sandbox.midtrans.com/snap/v1/transactions' => Http::response(['token' => 'snap-token-uji', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token-uji'], 201),
            'api.sandbox.midtrans.com/*' => Http::response(['status_code' => '404'], 404),
        ]);
        $product = $this->product();
        $buyer = Customer::create(['name' => 'Sari Uji', 'email' => 'sari@example.test', 'password' => 'rahasia123']);
        $this->actingAs($buyer, 'customer');

        $this->get('/produk/'.$product->slug)->assertSee('Bayar online otomatis');
        $this->post('/produk/'.$product->slug.'/beli', ['payment_method' => 'midtrans'])
            ->assertRedirect('https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token-uji');
        $order = Order::where('customer_id', $buyer->id)->firstOrFail();
        $this->assertSame('midtrans', $order->payment_method);
        $this->assertStringStartsWith($order->code.'-', $order->gateway_ref);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'snap/v1/transactions')
            && $r['transaction_details']['gross_amount'] === 50000 && $r->hasHeader('Authorization', 'Basic '.base64_encode(self::SERVER_KEY.':')));

        $notif = ['order_id' => $order->gateway_ref, 'status_code' => '200', 'gross_amount' => '50000.00', 'transaction_status' => 'settlement', 'payment_type' => 'qris'];

        // Signature palsu ditolak.
        $this->postJson('/midtrans/notifikasi', $notif + ['signature_key' => str_repeat('a', 128)])->assertForbidden();
        $this->assertFalse($order->fresh()->is_paid);

        // Nominal tidak cocok → tidak dianggap lunas.
        $bad = ['gross_amount' => '1000.00'] + $notif;
        $bad['signature_key'] = hash('sha512', $bad['order_id'].$bad['status_code'].$bad['gross_amount'].self::SERVER_KEY);
        $this->postJson('/midtrans/notifikasi', $bad)->assertOk();
        $this->assertFalse($order->fresh()->is_paid);

        $notif['signature_key'] = hash('sha512', $notif['order_id'].$notif['status_code'].$notif['gross_amount'].self::SERVER_KEY);
        $this->postJson('/midtrans/notifikasi', $notif)->assertOk(); // tanpa CSRF
        $order->refresh();
        $this->assertTrue($order->is_paid);
        $this->assertSame('qris', $order->gateway_payload['payment_type']);
        $this->assertSame(1, $product->fresh()->sales_count);

        // Notifikasi berulang tidak menghitung penjualan dua kali.
        $this->postJson('/midtrans/notifikasi', $notif)->assertOk();
        $this->assertSame(1, $product->fresh()->sales_count);

        $this->get('/akun')->assertSee('Unduh');
        $this->get('/unduh/'.$order->download_token)->assertRedirect('https://example.test/akses');

        // Sudah punya → tidak bisa beli dua kali.
        $this->post('/produk/'.$product->slug.'/beli', ['payment_method' => 'midtrans'])
            ->assertRedirect(route('order.show', ['code' => $order->code, 't' => $order->download_token]));
    }

    public function test_order_page_syncs_status_from_midtrans_api(): void
    {
        $product = $this->product();
        $buyer = Customer::create(['name' => 'D', 'email' => 'd@example.test', 'password' => 'rahasia123']);
        $order = Order::create(['product_id' => $product->id, 'customer_id' => $buyer->id, 'buyer_name' => 'D', 'buyer_email' => 'd@example.test',
            'amount' => 50000, 'payment_method' => 'midtrans', 'gateway_ref' => 'INV-UJI-1', 'gateway_status' => 'pending']);
        Http::fake(['api.sandbox.midtrans.com/v2/INV-UJI-1/status' => Http::response([
            'order_id' => 'INV-UJI-1', 'transaction_status' => 'expire', 'gross_amount' => '50000.00', 'status_code' => '407',
        ])]);

        $this->actingAs($buyer, 'customer')->get('/pesanan/'.$order->code)->assertOk()->assertSee('Pesanan dibatalkan');
        $this->assertSame('cancelled', $order->fresh()->status);
    }

    public function test_admin_payment_settings_keep_server_key_secret(): void
    {
        $this->actingAs(User::first());
        $page = $this->get('/admin/settings')->assertOk()->assertSee('tersimpan')->assertDontSee(self::SERVER_KEY);
        $this->assertStringNotContainsString(self::SERVER_KEY, $page->getContent());

        $base = ['site_name' => 'agusp.id', 'manual_transfer_enabled' => 1, 'midtrans_enabled' => 1, 'midtrans_production' => 0, 'midtrans_client_key' => 'SB-Mid-client-BARU', 'midtrans_server_key' => ''];
        $this->put('/admin/settings', $base)->assertSessionHasNoErrors();
        $s = Setting::query()->first();
        $this->assertSame(self::SERVER_KEY, $s->midtrans_server_key); // kosong = tetap
        $this->assertNotSame(self::SERVER_KEY, $s->getRawOriginal('midtrans_server_key')); // terenkripsi di DB

        $this->put('/admin/settings', ['midtrans_clear_server_key' => 1] + $base)->assertSessionHasErrors('midtrans_server_key');
        $this->put('/admin/settings', ['manual_transfer_enabled' => 0, 'midtrans_enabled' => 0] + $base)->assertSessionHasErrors('manual_transfer_enabled');
    }
}
