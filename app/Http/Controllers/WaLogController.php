<?php

namespace App\Http\Controllers;

use App\Models\WhatsappLog;
use Illuminate\Http\Request;

class WaLogController extends Controller
{
    /**
     * Menampilkan riwayat pengiriman WhatsApp.
     */
    public function index(Request $request)
    {
        $query = WhatsappLog::query();

        // Pencarian nomor tujuan dan isi pesan
        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('target', 'like', "%{$search}%")
                    ->orWhere('message', 'like', "%{$search}%");
            });
        }

        // Filter jenis pesan
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        // Filter status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter tanggal
        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        }

        $logs = $query
            ->latest()
            ->paginate(15)
            ->withQueryString();

        // Statistik keseluruhan, tidak terpengaruh filter
        $total = WhatsappLog::count();

        $sent = WhatsappLog::where('status', 'sent')->count();

        $failed = WhatsappLog::where('status', 'failed')->count();

        $pending = WhatsappLog::where('status', 'pending')->count();

        return view('wa-logs.index', compact(
            'logs',
            'total',
            'sent',
            'failed',
            'pending'
        ));
    }

    /**
     * Menghapus satu riwayat pesan.
     */
    public function destroy(Request $request, int $id)
    {
        abort_unless($request->user()?->role === 'admin', 403);

        WhatsappLog::findOrFail($id)->delete();

        return back()->with('success', 'Riwayat pesan berhasil dihapus.');
    }

    /**
     * Menghapus seluruh riwayat pesan.
     */
    public function destroyAll(Request $request)
    {
        abort_unless($request->user()?->role === 'admin', 403);

        WhatsappLog::query()->delete();

        return redirect()
            ->route('wa-logs.index')
            ->with('success', 'Semua riwayat pesan berhasil dihapus.');
    }
}