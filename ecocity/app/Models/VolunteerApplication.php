<?php

namespace App\Models;

use App\Enums\ParticipationFormat;
use App\Enums\RequestStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VolunteerApplication extends Model
{
    // status, reviewed_*, user_id — только в сервисе рассмотрения
    protected $fillable = [
        'name', 'email', 'phone', 'format', 'team_name',
        'direction_id', 'time_slots', 'comment', 'consent', 'ip',
    ];

    public const TIME_SLOTS = [
        'weekday_morning' => 'Будние дни утром',
        'weekday_evening' => 'Будние дни вечером',
        'weekend' => 'Выходные дни',
    ];

    protected function casts(): array
    {
        return [
            'format' => ParticipationFormat::class,
            'status' => RequestStatus::class,
            'time_slots' => 'array',
            'consent' => 'boolean',
            'reviewed_at' => 'datetime',
        ];
    }

    public function direction(): BelongsTo
    {
        return $this->belongsTo(Direction::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
