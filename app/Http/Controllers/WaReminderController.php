<?php

namespace App\Http\Controllers;

use App\Models\WaReminder;
use Illuminate\Http\Request;

class WaReminderController extends Controller
{
    public function index()
    {
        return view('wa-reminders.index', [
            'reminders' => WaReminder::orderBy('send_time')->get(),
        ]);
    }

    public function store(Request $request)
    {
        WaReminder::create($this->validated($request) + ['is_active' => true]);
        return back()->with('success', 'Pengingat ditambahkan.');
    }

    public function update(Request $request, WaReminder $reminder)
    {
        $reminder->update($this->validated($request) + ['is_active' => $request->boolean('is_active')]);
        return back()->with('success', 'Pengingat diperbarui.');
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
            'message'     => 'required|string|max:500',
            'day_of_week' => 'nullable|integer|between:1,7',
            'send_time'   => 'required|date_format:H:i',
        ]);
    }
}