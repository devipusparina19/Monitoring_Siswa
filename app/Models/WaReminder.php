<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class WaReminder extends Model
{
    protected $fillable = [
        'title',
        'message',
        'day_of_week',
        'send_time',
        'only_unfilled',
        'is_active',
        'last_sent_on',
    ];

    protected function casts(): array
    {
        return [
            'only_unfilled' => 'boolean',
            'is_active'     => 'boolean',
            'last_sent_on'  => 'date',
        ];
    }

    /** Waktu jadwal pada hari ini. */
    public function scheduledAtToday(): Carbon
    {
        return Carbon::parse(now()->toDateString() . ' ' . substr((string) $this->send_time, 0, 5) . ':00');
    }

    /** Apakah hari ini termasuk hari jadwal pengingat ini. */
    public function isScheduledToday(): bool
    {
        return $this->day_of_week === null || (int) $this->day_of_week === now()->dayOfWeekIso;
    }

    public function sentToday(): bool
    {
        return $this->last_sent_on !== null
            && $this->last_sent_on->toDateString() === now()->toDateString();
    }

    /** Boleh dipencet "Kirim sekarang"? (hari ini, jam belum tiba, belum terkirim) */
    public function canSendNow(): bool
    {
        return $this->is_active
            && $this->isScheduledToday()
            && ! $this->sentToday()
            && now()->lt($this->scheduledAtToday());
    }

    /** Label status untuk tampilan: [teks, kelas badge] */
    public function statusLabel(): array
    {
        if (! $this->is_active) {
            return ['Nonaktif', 'text-bg-secondary'];
        }

        if ($this->sentToday()) {
            return ['Terkirim hari ini', 'text-bg-success'];
        }

        if (! $this->isScheduledToday()) {
            return ['Menunggu jadwal', 'text-bg-info'];
        }

        if (now()->lt($this->scheduledAtToday())) {
            return ['Menunggu jam ' . $this->scheduledAtToday()->format('H:i'), 'text-bg-primary'];
        }

        return ['Jam terlewat', 'text-bg-warning'];
    }
}