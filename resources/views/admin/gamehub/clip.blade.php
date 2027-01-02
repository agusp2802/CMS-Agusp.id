<li class="flex flex-wrap items-center gap-4 rounded-xl border border-slate-200 p-3 dark:border-slate-700">
    <video class="aspect-[4/5] w-20 shrink-0 rounded-lg bg-slate-200 object-cover dark:bg-slate-800" muted loop playsinline preload="none" @if($clip) src="{{ \App\Support\Gamehub::url($clip['video']) }}" @if($clip['poster']) poster="{{ \App\Support\Gamehub::url($clip['poster']) }}" @endif @endif></video>
    <div class="min-w-0 flex-1 basis-56 space-y-2">
        <label class="block text-xs font-medium text-slate-500">Judul<input type="text" name="clips[{{ $id }}][title]" value="{{ old("clips.{$id}.title", $clip['title'] ?? '') }}" maxlength="40" required class="input mt-1 text-slate-900 dark:text-slate-100"></label>
        <label class="block text-xs font-medium text-slate-500">{{ $clip ? 'Ganti video (boleh kosong)' : 'Video' }}<input type="file" name="clips[{{ $id }}][video]" accept="video/mp4,video/webm" @required(! $clip) class="input mt-1 text-slate-900 dark:text-slate-100"></label>
        <input type="hidden" name="clips[{{ $id }}][poster]" data-poster>
    </div>
    <div class="flex items-center gap-1 text-sm">
        <button type="button" data-act="up" class="grid h-10 w-10 place-items-center rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800" aria-label="Naikkan">↑</button>
        <button type="button" data-act="down" class="grid h-10 w-10 place-items-center rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800" aria-label="Turunkan">↓</button>
        <button type="button" data-act="remove" class="h-10 rounded-lg px-3 text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950">Hapus</button>
    </div>
</li>
