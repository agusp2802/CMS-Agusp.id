@if($categories->count())
    <section class="container-x">
        <h2 class="mb-6 text-xs font-bold uppercase tracking-widest text-slate-500">Jelajah topik</h2>
        <div class="grid grid-cols-2 gap-4 md:grid-cols-3 {{ [4 => 'lg:grid-cols-4', 5 => 'lg:grid-cols-5'][$categories->count()] ?? 'lg:grid-cols-6' }}">
            @foreach($categories as $cat)
                <a href="{{ route('category.show', $cat) }}" class="card card-hover group relative overflow-hidden p-5">
                    <div class="absolute -right-6 -top-6 h-20 w-20 rounded-full opacity-15 transition group-hover:scale-150" style="background: {{ $cat->accent }}"></div>
                    <span class="grid h-10 w-10 place-items-center rounded-xl text-sm font-bold text-white" style="background: {{ $cat->accent }}">{{ mb_substr($cat->name, 0, 1) }}</span>
                    <p class="mt-4 font-bold text-slate-900 dark:text-white">{{ $cat->name }}</p>
                    <p class="text-xs text-slate-500">{{ $cat->articles_count }} artikel</p>
                </a>
            @endforeach
        </div>
    </section>
@endif
