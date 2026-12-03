<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $query = AppNotification::where('recipient_id', Auth::id())->latest();

        if ($request->filled('status')) {
            if ($request->status === 'unread') {
                $query->where('is_read', false);
            } elseif ($request->status === 'read') {
                $query->where('is_read', true);
            }
        }

        if ($request->filled('category') && $request->category !== 'all') {
            $query->where('category', $request->category);
        }

        if ($request->filled('q')) {
            $q = trim((string) $request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('title', 'like', "%{$q}%")
                    ->orWhere('message', 'like', "%{$q}%");
            });
        }

        $notifications = $query->paginate(15)->withQueryString();
        $unreadCount = AppNotification::where('recipient_id', Auth::id())->where('is_read', false)->count();

        return view('notifications.index', [
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
        ]);
    }

    public function poll()
    {
        $userId = Auth::id();
        $categoryMap = [
            'stock' => 'Stok',
            'inbound' => 'Barang Masuk',
            'outbound' => 'Barang Keluar',
            'adjustment' => 'Penyesuaian',
        ];
        $unreadCount = AppNotification::where('recipient_id', $userId)->where('is_read', false)->count();
        $latest = AppNotification::where('recipient_id', $userId)->latest()->take(6)->get()->map(function (AppNotification $n) use ($categoryMap) {
            return [
                'id' => $n->id,
                'title' => $n->title,
                'message' => $n->message,
                'category' => $categoryMap[$n->category] ?? ucfirst($n->category),
                'is_read' => $n->is_read,
                'action_url' => $n->action_url,
                'time' => $n->created_at->diffForHumans(),
            ];
        });

        return response()->json([
            'unread_count' => $unreadCount,
            'notifications' => $latest,
        ]);
    }

    public function markRead(AppNotification $notification)
    {
        if ((int) $notification->recipient_id !== (int) Auth::id()) {
            abort(403, 'Anda tidak memiliki akses ke notifikasi ini.');
        }

        if (!$notification->is_read) {
            $notification->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
        }

        if (request()->expectsJson()) {
            return response()->json(['status' => 'ok']);
        }

        return back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function markAllRead()
    {
        AppNotification::where('recipient_id', Auth::id())
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        if (request()->expectsJson()) {
            return response()->json(['status' => 'ok']);
        }

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}

