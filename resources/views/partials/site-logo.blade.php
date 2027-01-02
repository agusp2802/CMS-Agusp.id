{{-- Logo situs: gambar unggahan dari Admin → Pengaturan, atau huruf awal + nama situs bila belum ada. --}}
@php($siteName ??= $site->site_name)
@php($logoLight = \App\Support\Branding::logo($site))
@php($logoDark = \App\Support\Branding::logoDark($site))
@if($logoLight || $logoDark)
    @if($logoLight)<img src="{{ $logoLight }}" alt="{{ $siteName }}" class="{{ $logoClass }} w-auto {{ $logoDark ? 'dark:hidden' : '' }}">@endif
    @if($logoDark)<img src="{{ $logoDark }}" alt="{{ $siteName }}" class="{{ $logoClass }} w-auto {{ $logoLight ? 'hidden dark:block' : '' }}">@endif
@else
    <span class="grid h-9 w-9 place-items-center rounded-xl bg-gradient-to-br from-brand-500 to-accent text-sm font-extrabold text-white {{ ! empty($glow) ? 'shadow-lg shadow-brand-500/30 transition group-hover:rotate-6' : '' }}">{{ mb_strtolower(mb_substr($siteName, 0, 2)) }}</span>
    <span class="text-lg font-extrabold tracking-tight text-slate-900 dark:text-white">{{ $siteName }}</span>
@endif
