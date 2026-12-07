<?php

namespace App\Models;

use App\Enums\EventStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Event extends Model
{
    // status, cancel_reason, version — только через сервисы
    protected $fillable = [
        'title', 'direction_id', 'description', 'starts_at', 'ends_at',
        'address', 'capacity', 'reg_starts_at', 'reg_ends_at', 'image_path',
    ];

    private const PLACEHOLDERS = [
        'parks' => 'event-park.jpg', 'water' => 'event-river.jpg',
        'streets' => 'event-street.jpg', 'greening' => 'event-greening.jpg',
    ];

    protected function casts(): array
    {
        return [
            'status' => EventStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'reg_starts_at' => 'datetime',
            'reg_ends_at' => 'datetime',
            'capacity' => 'integer',
            'version' => 'integer',
        ];
    }

    public function direction(): BelongsTo
    {
        return $this->belongsTo(Direction::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(EventStatusHistory::class)->orderBy('id');
    }

    /** Занятые места = люди в подтверждённых регистрациях (атрибут seats_taken, без N+1). */
    public function scopeWithSeats(Builder $q): Builder
    {
        return $q->withSum(['registrations as seats_taken' => fn ($r) => $r->where('status', 'confirmed')], 'team_size');
    }

    public function taken(): int
    {
        return (int) ($this->seats_taken ?? 0);
    }

    public function free(): int
    {
        return max(0, $this->capacity - $this->taken());
    }

    /** Краткое описание без HTML; обрезка по границе слова с «…» (для карточек и meta description). */
    public function shortDescription(int $limit = 200): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags($this->description)));
        if (mb_strlen($text) <= $limit) {
            return $text;
        }
        $cut = mb_substr($text, 0, $limit - 1);
        if (! preg_match('/\s/u', mb_substr($text, $limit - 1, 1))) {
            $cut = preg_replace('/\s+\S*$/u', '', $cut) ?: $cut;
        }

        return rtrim($cut, " ,.;:-–—").'…';
    }

    public function imageUrl(string $size = '400'): string
    {
        if ($this->image_path) {
            return Storage::disk('public')->url("events/{$this->image_path}-{$size}.webp");
        }

        return asset('assets/images/'.(self::PLACEHOLDERS[$this->direction?->slug] ?? 'event-sorting.jpg'));
    }
}
