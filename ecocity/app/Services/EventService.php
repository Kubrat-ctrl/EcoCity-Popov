<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\OptimisticLockException;
use App\Models\Event;
use App\Models\EventStatusHistory;
use App\Models\User;
use App\Support\Tz;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Создание, редактирование и удаление мероприятий (раздел 7.6). */
class EventService
{
    private const DATES = ['starts_at', 'ends_at', 'reg_starts_at', 'reg_ends_at'];

    public function __construct(
        private EventImageService $images,
        private RegistrationRules $rules,
        private WaitlistService $waitlist,
        private EventNotifier $notifier,
    ) {
    }

    public function create(array $data, User $admin, ?UploadedFile $image): Event
    {
        $newBase = $image ? $this->images->store($image) : null;
        try {
            return DB::transaction(function () use ($data, $admin, $newBase) {
                $event = new Event($this->convert($data));
                $event->status = EventStatus::Draft;
                $event->version = 1;
                $event->image_path = $newBase;
                $event->save();

                $history = new EventStatusHistory(['event_id' => $event->id, 'user_id' => $admin->id, 'comment' => 'Мероприятие создано']);
                $history->from_status = null;
                $history->to_status = EventStatus::Draft;
                $history->created_at = now();
                $history->save();

                AuditLogger::log('event_created', $event, null, ['title' => $event->title, 'status' => 'draft'], $admin->id);

                return $event;
            });
        } catch (\Throwable $e) {
            $this->images->delete($newBase);
            throw $e;
        }
    }

    public function update(Event $event, array $data, int $version, ?UploadedFile $image, bool $removeImage, User $admin): Event
    {
        $newBase = null;
        $oldBase = null;
        try {
            $locked = DB::transaction(function () use ($event, $data, $version, $image, $removeImage, $admin, &$newBase, &$oldBase) {
                $e = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
                if ($e->version !== $version) {
                    throw new OptimisticLockException($e->version);
                }
                $data = $this->convert($data);
                foreach (self::DATES as $key) {
                    // форма хранит минуты: неизменённое значение не считается правкой
                    if ($this->sameMinute($data[$key], $e->{$key})) {
                        unset($data[$key]);
                    }
                }
                $this->checkRestrictions($e, $data + $e->only(self::DATES));

                $oldCapacity = $e->capacity;
                $e->fill($data);
                if ($image) {
                    $newBase = $this->images->store($image);
                    $oldBase = $e->image_path;
                    $e->image_path = $newBase;
                } elseif ($removeImage && $e->image_path) {
                    $oldBase = $e->image_path;
                    $e->image_path = null;
                }

                $dirty = $e->getDirty();
                $old = array_intersect_key($e->getOriginal(), $dirty);
                if (isset($dirty['description'])) {
                    $dirty['description'] = $old['description'] = '(изменено)';
                }
                $e->version++;
                $e->save();
                AuditLogger::log('event_updated', $e, $old, $dirty, $admin->id);

                if (array_intersect(['starts_at', 'ends_at', 'address'], array_keys($dirty)) && in_array($e->status, [EventStatus::Open, EventStatus::Closed], true)) {
                    $this->notifier->changed($e);
                }
                if ($e->capacity > $oldCapacity && $e->status === EventStatus::Open) {
                    $this->waitlist->process($e); // увеличение лимита освобождает места
                }

                return $e;
            });
        } catch (\Throwable $ex) {
            $this->images->delete($newBase);
            throw $ex;
        }
        $this->images->delete($oldBase);

        return $locked;
    }

    public function delete(Event $event, User $admin): void
    {
        $base = null;
        DB::transaction(function () use ($event, $admin, &$base) {
            $e = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
            if ($e->status !== EventStatus::Draft) {
                throw new BusinessRuleException(trans('events.delete_only_draft'));
            }
            $base = $e->image_path;
            AuditLogger::log('event_deleted', $e, ['title' => $e->title], null, $admin->id);
            $e->delete();
        });
        $this->images->delete($base);
    }

    /** Даты из форм (Asia/Almaty) → UTC. */
    private function convert(array $data): array
    {
        foreach (self::DATES as $key) {
            if (isset($data[$key])) {
                $data[$key] = Tz::fromInput($data[$key]);
            }
        }

        foreach (['capacity', 'direction_id'] as $key) {
            if (isset($data[$key])) {
                $data[$key] = (int) $data[$key];
            }
        }

        return array_intersect_key($data, array_flip((new Event)->getFillable()));
    }

    private function sameMinute($a, $b): bool
    {
        return $a->copy()->startOfMinute()->equalTo($b->copy()->startOfMinute());
    }

    /** Ограничения, зависящие от статуса (проверяются под блокировкой записи). */
    private function checkRestrictions(Event $e, array $data): void
    {
        $errors = [];
        if (in_array($e->status, [EventStatus::Open, EventStatus::Closed], true)) {
            $taken = $this->rules->taken($e);
            if ($data['capacity'] < $taken) {
                $errors['capacity'] = trans('events.capacity_below_taken', ['taken' => $taken]);
            }
        }
        if (in_array($e->status, [EventStatus::Closed, EventStatus::Finished, EventStatus::Cancelled], true)) {
            foreach (['starts_at', 'ends_at'] as $key) {
                if (! $this->sameMinute($data[$key], $e->{$key})) {
                    $errors[$key] = trans('events.locked_field');
                }
            }
            if ($data['capacity'] !== $e->capacity) {
                $errors['capacity'] = trans('events.locked_field');
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }
}
