@php($map = ['published' => ['Terbit', 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400'], 'draft' => ['Draf', 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400'], 'archived' => ['Arsip', 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400']])
@php([$label, $cls] = $map[$status] ?? [$status, 'bg-slate-100 text-slate-600'])
<span class="pill {{ $cls }}">{{ $label }}</span>
