<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Comment;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke()
    {
        return view('admin.dashboard', [
            'stats' => [
                'published' => Article::where('status', 'published')->count(),
                'drafts' => Article::where('status', 'draft')->count(),
                'views' => (int) Article::sum('views'),
                'pending' => Comment::where('is_approved', false)->count(),
                'revenueMonth' => (int) Order::where('status', 'paid')->where('paid_at', '>=', now()->startOfMonth())->sum('amount'),
                'ordersToReview' => Order::whereIn('status', ['pending', 'awaiting_review'])->count(),
            ],
            'recentOrders' => Order::with('product')->latest()->take(5)->get(),
            'recent' => Article::with('category')->latest('updated_at')->take(6)->get(),
            'popular' => Article::where('status', 'published')->orderByDesc('views')->take(5)->get(),
            'pendingComments' => Comment::with('article')->where('is_approved', false)->latest()->take(5)->get(),
            'activity' => DB::table('audit_logs')->leftJoin('users', 'users.id', '=', 'audit_logs.user_id')
                ->select('audit_logs.*', 'users.name as user_name')->latest('audit_logs.created_at')->take(8)->get(),
        ]);
    }
}
