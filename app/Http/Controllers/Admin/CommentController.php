<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Support\Audit;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->query('filter', 'pending');

        return view('admin.comments', [
            'filter' => $filter,
            'comments' => Comment::with('article')
                ->when($filter === 'pending', fn ($q) => $q->where('is_approved', false))
                ->when($filter === 'approved', fn ($q) => $q->where('is_approved', true))
                ->latest()->paginate(20)->withQueryString(),
            'pendingCount' => Comment::where('is_approved', false)->count(),
        ]);
    }

    public function approve(Comment $comment)
    {
        $comment->update(['is_approved' => ! $comment->is_approved]);
        Audit::log('comments', $comment->is_approved ? 'approve' : 'unapprove', 'Moderasi komentar dari '.$comment->name, $comment);

        return back()->with('success', $comment->is_approved ? 'Komentar disetujui.' : 'Komentar disembunyikan.');
    }

    public function reply(Request $request, Comment $comment)
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);
        $user = $request->user();
        Comment::create([
            'article_id' => $comment->article_id,
            'parent_id' => $comment->parent_id ?? $comment->id,
            'name' => $user->name,
            'email' => $user->email,
            'body' => $data['body'],
            'is_approved' => true,
        ]);
        $comment->update(['is_approved' => true]);

        return back()->with('success', 'Balasan terkirim.');
    }

    public function destroy(Comment $comment)
    {
        Comment::where('parent_id', $comment->id)->delete();
        $comment->delete();
        Audit::log('comments', 'delete', 'Menghapus komentar dari '.$comment->name);

        return back()->with('success', 'Komentar dihapus.');
    }
}
