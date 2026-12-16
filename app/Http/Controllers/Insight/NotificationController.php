<?php
 
namespace App\Http\Controllers\Insight;
 
use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
 
class NotificationController extends Controller
{
    public const CATEGORIES = [
        'stock' => 'Stok', 'expiry' => 'Kedaluwarsa', 'procurement' => 'Pengadaan', 'sales' => 'Penjualan', 'promotion' => 'Promosi', 'system' => 'Sistem',
    ];
 
    public function index(Request $request)
    {
        // Figma 1.5: daftar 7 hari terakhir; yang lebih lama ada di Riwayat Notifikasi (?history=1).
        $notifications = AppNotification::query()
            ->when($request->category, fn ($q, $c) => $q->where('category', $c))
            ->when($request->unread, fn ($q) => $q->where('is_read', false))
            ->when($request->boolean('history'), fn ($q) => $q->where('created_at', '<', now()->subDays(7)), fn ($q) => $q->where('created_at', '>=', now()->subDays(7)))
            ->latest('id')->paginate(10)->withQueryString();
 
        // Kartu Detail Notifikasi: yang dipilih (?show=) atau yang teratas; membukanya berarti sudah dibaca.
        $selected = $notifications->firstWhere('id', (int) $request->show) ?? $notifications->first();
        $selected?->update(['is_read' => true]);
 
        return view('insight.notifications.index', ['notifications' => $notifications, 'categories' => self::CATEGORIES, 'selected' => $selected]);
    }
 
    public function read(AppNotification $notification): RedirectResponse
    {
        $notification->update(['is_read' => true]);
 
        return back();
    }
 
    public function readAll(): RedirectResponse
    {
        AppNotification::where('is_read', false)->update(['is_read' => true]);
 
        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
