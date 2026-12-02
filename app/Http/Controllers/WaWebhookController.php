<?php

namespace App\Http\Controllers;

use App\Models\OrangTua;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class WaWebhookController extends Controller
{
    public function handle(Request $request)
    {
        $sender = WhatsAppService::normalize(
            $request->input('sender')
        );

        $text = Str::lower(
            trim((string) $request->input('message'))
        );

        if (!$sender || $text === '') {
            return response()->json(['status' => true]);
        }

        // Cari orang tua berdasarkan nomor kontak pada profil.
        $parent = OrangTua::whereNotNull('nomor_kontak')
            ->with([
                'children.developments' => function ($query) {
                    $query->whereDate(
                        'monitoring_date',
                        '>=',
                        now()->subDays(7)->toDateString()
                    )
                    ->whereDate(
                        'monitoring_date',
                        '<=',
                        now()->toDateString()
                    )
                    ->orderByDesc('monitoring_date');
                }
            ])
            ->get()
            ->first(function ($orangTua) use ($sender) {
                return WhatsAppService::normalize(
                    $orangTua->nomor_kontak
                ) === $sender;
            });

        if (!$parent) {
            return response()->json(['status' => true]);
        }

        if ($text === 'perkembangan') {
            $balasan = "Halo {$parent->nama}, berikut ringkasan perkembangan belajar anak selama 7 hari terakhir:\n\n";

            $hasDevelopment = false;

            foreach ($parent->children as $child) {
                $developments = $child->developments;

                $balasan .= "Nama Siswa: {$child->name}\n";

                if ($developments->isEmpty()) {
                    $balasan .= "Belum ada catatan perkembangan dalam 7 hari terakhir.\n\n";
                    continue;
                }

                $hasDevelopment = true;

                foreach ($developments as $development) {
                    $tanggal = Carbon::parse(
                        $development->monitoring_date
                    )->format('d-m-Y');

                    $balasan .=
                        "Tanggal: {$tanggal}\n" .
                        "Mata Pelajaran: {$development->subject}\n" .
                        "Materi: {$development->ability}\n" .
                        "Perkembangan: {$development->development}\n";

                    if ($development->note) {
                        $balasan .= "Catatan: {$development->note}\n";
                    }

                    if ($development->suggestion) {
                        $balasan .= "Saran: {$development->suggestion}\n";
                    }

                    $balasan .= "\n";
                }
            }

            if (!$hasDevelopment) {
                $balasan .= "Belum ada catatan perkembangan belajar anak dalam 7 hari terakhir.";
            }
        } else {
            $balasan =
                "Halo {$parent->nama}, ketik *PERKEMBANGAN* " .
                "untuk melihat ringkasan perkembangan belajar anak selama 7 hari terakhir.";
        }

        return response()->json([
            'reply' => $balasan
        ]);
    }
}