<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class WaWebhookController extends Controller
{
    public function handle(Request $request)
    {
        $sender = WhatsAppService::normalize($request->input('sender'));
        $text   = Str::lower(trim((string) $request->input('message')));

        if (! $sender || $text === '') return response()->json(['status' => true]);

        // Hanya orang tua yang nomornya terdaftar yang dilayani
        $parent = User::whereNotNull('phone')->get()
            ->first(fn ($u) => WhatsAppService::normalize($u->phone) === $sender);

        if (! $parent) return response()->json(['status' => true]);

        if ($text === 'perkembangan') {
            // TODO: ambil perkembangan 7 hari terakhir anak-anak $parent dari tabel milikmu
            $balasan = "Halo {$parent->name}, berikut ringkasan perkembangan 7 hari terakhir: ...";
        } else {
            $balasan = "Halo, ketik *PERKEMBANGAN* untuk melihat ringkasan perkembangan anak 7 hari terakhir.";
        }

        return response()->json(['reply' => $balasan]);
    }
}