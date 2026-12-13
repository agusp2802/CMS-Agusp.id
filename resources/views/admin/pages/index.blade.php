@extends('admin.layout', ['title' => 'Halaman'])

@section('content')
    <div class="flex items-center justify-between">
        <p class="text-sm text-slate-500">Halaman statis seperti Tentang, Kebijakan Privasi, dan lainnya.</p>
        <a href="{{ route('admin.pages.create') }}" class="btn-primary">+ Halaman baru</a>
    </div>
    <div class="card mt-6 divide-y divide-slate-100 dark:divide-slate-800">
        @forelse($pages as $p)
            <div class="flex items-center gap-4 px-5 py-4">
                <div class="min-w-0 flex-1">
                    <a href="{{ route('admin.pages.edit', $p) }}" class="font-semibold hover:text-brand-600">{{ $p->title }}</a>
                    <p class="text-xs text-slate-500">/{{ $p->slug }}</p>
                </div>
                @include('admin.partials.status', ['status' => $p->status])
                @if($p->status === 'published')<a href="{{ url($p->slug) }}" target="_blank" class="text-sm text-slate-500 hover:text-slate-900">Lihat</a>@endif
                <a href="{{ route('admin.pages.edit', $p) }}" class="text-sm font-semibold text-brand-600">Sunting</a>
            </div>
        @empty
            <p class="px-5 py-12 text-center text-sm text-slate-500">Belum ada halaman.</p>
        @endforelse
    </div>
    <p class="mt-4 text-xs text-slate-500">Catatan: menu “Tentang” otomatis membuka halaman ber-slug <code>tentang</code>, <code>tentangkami</code>, atau <code>tentang-kami</code>. Halaman Kontak & Privasi punya tampilan bawaan bila belum dibuat di sini.</p>
@endsection
