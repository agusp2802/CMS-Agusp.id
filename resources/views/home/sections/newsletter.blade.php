<section class="container-x">
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-brand-600 to-accent px-6 py-12 text-white shadow-2xl shadow-brand-600/20 sm:px-12">
        <div class="absolute -right-16 -top-16 h-64 w-64 rounded-full bg-white/10"></div>
        <div class="absolute -bottom-20 left-1/3 h-48 w-48 rounded-full bg-white/10"></div>
        <div class="relative grid items-center gap-8 md:grid-cols-[1fr_auto]">
            <div>
                <h2 class="font-serif text-3xl font-semibold sm:text-4xl">Butuh solusi digital khusus?</h2>
                <p class="mt-3 max-w-xl text-white/85">Punya pertanyaan soal produk, ide kolaborasi, atau ingin dibuatkan sesuatu? Kirim pesan, saya balas secepatnya.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                @if($site->whatsapp_number)
                    <a href="https://wa.me/{{ preg_replace('/\D/', '', $site->whatsapp_number) }}" target="_blank" rel="noopener" class="btn bg-white text-brand-700 hover:bg-brand-50">Chat WhatsApp</a>
                @endif
                <a href="{{ url('/kontak') }}" class="btn border border-white/40 text-white hover:bg-white/10">Hubungi saya</a>
            </div>
        </div>
    </div>
</section>
