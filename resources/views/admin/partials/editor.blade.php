{{-- Editor teks kaya (Quill) dengan mode HTML; isi disimpan ke textarea name="body" --}}
@once
@push('head')
    <link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet">
    <style>
        .ql-toolbar.ql-snow { border: 0; border-bottom: 1px solid rgb(226 232 240); padding: 10px 12px; position: sticky; top: 64px; z-index: 10; background: inherit; border-radius: 1rem 1rem 0 0; }
        .ql-container.ql-snow { border: 0; font-family: inherit; font-size: 1.05rem; }
        .ql-editor { min-height: 460px; padding: 24px 28px; line-height: 1.8; }
        .ql-editor h2 { font-family: 'Fraunces', serif; font-size: 1.6rem; margin-top: 1.4em; }
        .ql-editor h3 { font-size: 1.25rem; font-weight: 700; margin-top: 1.2em; }
        .ql-editor p { margin-bottom: .9em; }
        .ql-editor blockquote { border-left: 4px solid #6366f1; padding-left: 16px; font-style: italic; }
        .ql-editor pre.ql-syntax, .ql-editor .ql-code-block-container { background: #0f172a; color: #e2e8f0; border-radius: 12px; padding: 14px; }
        .dark .ql-toolbar.ql-snow { border-color: rgb(30 41 59); }
        .dark .ql-snow .ql-stroke { stroke: #cbd5e1; } .dark .ql-snow .ql-fill { fill: #cbd5e1; } .dark .ql-snow .ql-picker { color: #cbd5e1; }
        .dark .ql-snow .ql-picker-options { background: #0f172a; }
    </style>
@endpush
@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
    <script>
        document.querySelectorAll('[data-editor]').forEach((wrap) => {
            const field = wrap.querySelector('textarea');
            const holder = wrap.querySelector('[data-quill]');
            holder.innerHTML = field.value;
            const quill = new Quill(holder, {
                theme: 'snow',
                placeholder: 'Mulai menulis cerita kamu…',
                modules: { toolbar: [[{ header: [2, 3, false] }], ['bold', 'italic', 'underline', 'strike'], [{ list: 'ordered' }, { list: 'bullet' }], ['blockquote', 'code-block', 'link'], ['clean']] },
            });
            let htmlMode = false, dirty = false;
            const counter = wrap.querySelector('[data-words]');
            // HTML bersih (ul/ol asli); spasi tak-terputus dari Quill dikembalikan jadi spasi biasa.
            const html = () => quill.getText().trim() === '' ? '' : quill.getSemanticHTML().replace(/&nbsp;/g, ' ').replace(/\u00a0/g, ' ');
            const sync = () => {
                if (!htmlMode && dirty) field.value = html();
                const words = (htmlMode ? field.value.replace(/<[^>]+>/g, ' ') : quill.getText()).trim().split(/\s+/).filter(Boolean).length;
                if (counter) counter.textContent = words + ' kata · ±' + Math.max(1, Math.ceil(words / 200)) + ' menit baca';
            };
            quill.on('text-change', (d, o, source) => { if (source === 'user') dirty = true; sync(); }); field.addEventListener('input', sync); sync();
            wrap.querySelector('[data-toggle-html]').addEventListener('click', (e) => {
                htmlMode = !htmlMode;
                if (htmlMode) { sync(); } else { quill.clipboard.dangerouslyPasteHTML(field.value, 'silent'); dirty = true; }
                wrap.querySelector('[data-visual]').classList.toggle('hidden', htmlMode);
                field.classList.toggle('hidden', !htmlMode);
                e.target.textContent = htmlMode ? 'Mode visual' : 'Mode HTML';
            });
            wrap.closest('form').addEventListener('submit', () => { if (!htmlMode) sync(); });
        });
    </script>
@endpush
@endonce
<div data-editor class="card">
    <div class="flex items-center justify-between border-b border-slate-200 px-4 py-2 text-xs text-slate-500 dark:border-slate-800">
        <span data-words></span>
        <button type="button" data-toggle-html class="rounded-lg px-2 py-1 font-semibold text-brand-600 hover:bg-brand-50 dark:hover:bg-brand-500/10">Mode HTML</button>
    </div>
    <div data-visual><div data-quill></div></div>
    <textarea name="{{ $name ?? 'body' }}" class="hidden min-h-[460px] w-full bg-transparent p-5 font-mono text-sm outline-none">{{ $value }}</textarea>
</div>
