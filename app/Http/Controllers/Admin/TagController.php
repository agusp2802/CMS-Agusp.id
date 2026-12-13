<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tag;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TagController extends Controller
{
    public function index()
    {
        return view('admin.tags', ['tags' => Tag::withCount('articles')->orderBy('name')->get()]);
    }

    public function update(Request $request, Tag $tag)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:60']]);
        $tag->update(['name' => $data['name'], 'slug' => Str::slug($data['name'])]);
        Audit::log('tags', 'update', 'Mengganti nama tag: '.$tag->name, $tag);

        return back()->with('success', 'Tag diperbarui.');
    }

    public function destroy(Tag $tag)
    {
        $tag->articles()->detach();
        $tag->delete();
        Audit::log('tags', 'delete', 'Menghapus tag: '.$tag->name);

        return back()->with('success', 'Tag dihapus.');
    }
}
