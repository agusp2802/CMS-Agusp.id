<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Akun pembeli: daftar, masuk, keluar, dan halaman "Akun saya". */
class CustomerController extends Controller
{
    /** ?kembali=/produk/xyz → setelah masuk/daftar, kembali ke halaman itu (hanya path lokal). */
    private function rememberReturn(Request $request): void
    {
        $back = (string) $request->query('kembali');
        if (preg_match('#^/(?![/\\\\])[^\s]*$#', $back)) {
            redirect()->setIntendedUrl(url($back));
        }
    }

    /** Kembali ke halaman tujuan, kecuali halaman admin (url.intended dipakai bersama dengan login admin). */
    private function afterAuth()
    {
        $intended = (string) session()->pull('url.intended');
        $admin = url('admin');

        return redirect()->to($intended && ! str_starts_with($intended, $admin) ? $intended : route('customer.account'));
    }

    public function showLogin(Request $request)
    {
        $this->rememberReturn($request);

        return Auth::guard('customer')->check() ? redirect()->route('customer.account') : view('customer.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::guard('customer')->attempt($credentials + ['is_active' => 1], $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email atau kata sandi salah.'])->onlyInput('email');
        }

        $request->session()->regenerate();
        Auth::guard('customer')->user()->forceFill(['last_login_at' => now()])->save();

        return $this->afterAuth();
    }

    public function showRegister(Request $request)
    {
        $this->rememberReturn($request);

        return Auth::guard('customer')->check() ? redirect()->route('customer.account') : view('customer.register');
    }

    public function register(Request $request)
    {
        if ($request->filled('website')) {
            return back(); // honeypot anti-bot
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:customers,email'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s]{6,30}$/'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], ['email.unique' => 'Email ini sudah terdaftar. Silakan masuk.']);

        $customer = Customer::create($data);
        Auth::guard('customer')->login($customer);
        $request->session()->regenerate();
        $customer->forceFill(['last_login_at' => now()])->save();

        return $this->afterAuth()->with('status', 'Akun berhasil dibuat. Selamat datang, '.$customer->name.'!');
    }

    public function logout(Request $request)
    {
        Auth::guard('customer')->logout();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function account(Request $request)
    {
        $customer = $request->user('customer');

        return view('customer.account', [
            'customer' => $customer,
            'orders' => $customer->orders()->with('product')->paginate(10),
        ]);
    }

    public function updateProfile(Request $request)
    {
        $customer = $request->user('customer');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('customers', 'email')->ignore($customer->id)],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s]{6,30}$/'],
            'current_password' => [Rule::requiredIf(fn () => $request->filled('password') || $request->input('email') !== $customer->email), 'nullable', 'current_password:customer'],
            'password' => ['nullable', 'confirmed', Password::min(8)->letters()->numbers()],
        ], ['current_password.required' => 'Masukkan kata sandi saat ini untuk mengganti email atau kata sandi.']);

        $customer->fill(collect($data)->only(['name', 'email', 'phone'])->all());
        if (! empty($data['password'])) {
            $customer->password = $data['password'];
        }
        $customer->save();

        return back()->with('status', 'Profil disimpan.')->withFragment('profil');
    }
}
