@php($s = $stats ?: ['views' => 0, 'categories' => 0])
@if($categories->count())
    <section class="container-x">
        <div class="flex flex-col items-center gap-6 rounded-[2rem] bg-white px-6 py-8 shadow-xl shadow-slate-900/5 lg:flex-row lg:px-10 dark:bg-slate-900">
            <p class="shrink-0 text-center font-serif text-xl font-extrabold leading-snug text-[var(--ink)] lg:text-left dark:text-white">
                Dibaca <span class="text-brand-500">{{ \App\Support\Theme::compact($s['views']) }}+ kali</span><br class="hidden lg:block"> di {{ $s['categories'] }} topik
            </p>
            <div class="hidden h-12 w-px bg-slate-200 lg:block dark:bg-slate-700"></div>
            <div class="flex flex-1 flex-wrap items-center justify-center gap-x-8 gap-y-4 lg:justify-around">
                @foreach($categories as $cat)
                    <a href="{{ route('category.show', $cat) }}" class="flex items-center gap-2 text-lg font-extrabold text-slate-400 grayscale transition hover:text-[var(--ink)] hover:grayscale-0 dark:hover:text-white">
                        <span class="grid h-8 w-8 place-items-center rounded-lg text-sm text-white" style="background: {{ $cat->accent }}">{{ mb_substr($cat->name, 0, 1) }}</span>{{ $cat->name }}
                    </a>
                @endforeach
            </div>
        </div>
    </section>
@endif
