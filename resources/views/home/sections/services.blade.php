@php($cards = $categories->sortByDesc('articles_count')->take(4)->values())
@if($cards->count())
    <section class="container-x">
        <div class="mx-auto max-w-2xl text-center">
            <span class="text-sm font-extrabold uppercase tracking-widest text-brand-500">Topik unggulan</span>
            <h2 class="mt-3 font-serif text-3xl font-black tracking-tight text-[var(--ink)] sm:text-4xl dark:text-white">Apa yang bisa kamu pelajari di sini</h2>
        </div>
        <div class="mt-12 grid gap-6 sm:grid-cols-2 {{ [3 => 'lg:grid-cols-3', 4 => 'lg:grid-cols-4'][$cards->count()] ?? 'lg:grid-cols-2' }}">
            @foreach($cards as $i => $cat)
                @php($latestTitle = $cat->articles()->published()->latest('published_at')->value('title'))
                <a href="{{ route('category.show', $cat) }}" class="group rounded-[1.75rem] p-7 transition duration-300 hover:-translate-y-1.5 {{ $i === 0 ? 'bg-gradient-to-br from-brand-500 to-accent text-white shadow-2xl shadow-brand-500/30' : 'bg-white shadow-xl shadow-slate-900/5 hover:shadow-2xl dark:bg-slate-900' }}">
                    <span class="grid h-14 w-14 place-items-center rounded-2xl text-xl font-black {{ $i === 0 ? 'bg-white/20 text-white' : 'bg-brand-500/10 text-brand-500' }}">{{ mb_substr($cat->name, 0, 1) }}</span>
                    <h3 class="mt-6 text-xl font-extrabold {{ $i === 0 ? 'text-white' : 'text-[var(--ink)] dark:text-white' }}">{{ $cat->name }}</h3>
                    <p class="mt-3 line-clamp-3 text-sm leading-relaxed {{ $i === 0 ? 'text-white/85' : 'text-slate-500' }}">{{ $cat->description ?: ($latestTitle ? 'Terbaru: '.$latestTitle : 'Kumpulan tulisan seputar '.$cat->name.'.') }}</p>
                    <span class="mt-6 inline-flex items-center gap-2 text-sm font-extrabold {{ $i === 0 ? 'text-white' : 'text-brand-500' }}">{{ $cat->articles_count }} artikel <svg class="h-4 w-4 transition group-hover:translate-x-1" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></span>
                </a>
            @endforeach
        </div>
    </section>
@endif
