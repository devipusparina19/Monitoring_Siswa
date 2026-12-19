<?php

namespace App\Http\Controllers;

use App\Models\WaReminder;
use App\Services\TeacherReminderService;
use Illuminate\Http\Request;

class WaReminderController extends Controller
{
    public function index()
    {
        return view('wa-reminders.index', [
            'reminders' => WaReminder::orderByRaw('day_of_week IS NULL')
                ->orderBy('day_of_week')
                ->orderBy('send_time')
                ->get(),
        ]);
    }

    public function store(Request $request)
    {
        WaReminder::create($this->validated($request) + [
            'only_unfilled' => $request->boolean('only_unfilled'),
            'is_active'     => true,
        ]);

        return back()->with('success', 'Pengingat ditambahkan.');
    }

    public function update(Request $request, WaReminder $reminder)
    {
        $reminder->update($this->validated($request) + [
            'only_unfilled' => $request->boolean('only_unfilled'),
            'is_active'     => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Pengingat diperbarui.');
    }

    public function toggle(WaReminder $reminder)
    {
        $reminder->update(['is_active' => ! $reminder->is_active]);

        return back()->with('success', $reminder->is_active ? 'Pengingat diaktifkan.' : 'Pengingat dinonaktifkan.');
    }

    /** Kirim lebih awal. Hanya boleh sebelum jam jadwal dan belum terkirim hari ini. */
    public function send(WaReminder $reminder, TeacherReminderService $service)
    {
        if (! $reminder->canSendNow()) {
            return back()->with(
                'error',
                'Pengingat ini tidak bisa dikirim manual: sudah terkirim, jam jadwalnya sudah lewat, atau bukan hari jadwalnya.'
            );
        }

        $hasil = $service->send($reminder);

        return back()->with(
            'success',
            "Terkirim {$hasil['sent']}, dilewati {$hasil['skipped']}, gagal {$hasil['failed']}."
        );
    }

    public function destroy(WaReminder $reminder)
    {
        $reminder->delete();

        return back()->with('success', 'Pengingat dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title'       => 'required|string|max:100',
            'message'     => 'required|string|max:1000',
            'day_of_week' => 'nullable|integer|between:1,7',
            'send_time'   => 'required|date_format:H:i',
        ]);
    }
}