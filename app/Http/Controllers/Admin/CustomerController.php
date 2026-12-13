<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Support\Audit;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));

        return view('admin.customers.index', [
            'customers' => Customer::query()
                ->when($q !== '', fn ($w) => $w->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")))
                ->withCount(['orders', 'orders as paid_orders_count' => fn ($o) => $o->where('status', 'paid')])
                ->withSum(['orders as revenue' => fn ($o) => $o->where('status', 'paid')], 'amount')
                ->latest()->paginate(20)->withQueryString(),
            'q' => $q,
            'total' => Customer::count(),
        ]);
    }

    public function show(Customer $customer)
    {
        return view('admin.customers.show', ['customer' => $customer, 'orders' => $customer->orders()->with('product')->get()]);
    }

    public function toggle(Customer $customer)
    {
        $customer->forceFill(['is_active' => ! $customer->is_active])->save();
        Audit::log('customers', $customer->is_active ? 'activate' : 'block', ($customer->is_active ? 'Mengaktifkan' : 'Memblokir').' pelanggan '.$customer->email);

        return back()->with('success', $customer->is_active ? 'Akun pelanggan diaktifkan.' : 'Akun pelanggan diblokir. Ia tidak bisa masuk lagi.');
    }
}
