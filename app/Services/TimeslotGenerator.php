<?php

namespace App\Services;

use App\Models\Clinic;
use App\Models\ScheduleException;
use App\Models\ScheduleRule;
use App\Models\Timeslot;
use Carbon\CarbonImmutable;
use Carbon\CarbonTimeZone;
use Illuminate\Support\Facades\DB;

class TimeslotGenerator
{
    /**
     * Генерирует timeslots на диапазон дат (включительно).
     * - учитывает exceptions (day_off или кастомные окна)
     * - по умолчанию не трогает booked/blocked
     * - если force=true: удалит ТОЛЬКО free слоты в диапазоне и создаст заново
     */
    public function generate(
        Clinic $clinic,
        int $doctorId,
        string $fromDate,
        string $toDate,
        bool $force = false
    ): array {
        // timezone для построения локального времени
        $tz = new CarbonTimeZone($clinic->timezone ?: 'UTC');

        $from = CarbonImmutable::parse($fromDate, $tz)->startOfDay();
        $to = CarbonImmutable::parse($toDate, $tz)->startOfDay();

        if ($to->lt($from)) {
            throw new \InvalidArgumentException('to < from');
        }

        return DB::transaction(function () use ($clinic, $doctorId, $from, $to, $force, $tz) {

            $fromUtc = $from->setTimezone('UTC');
            $toUtcEnd = $to->addDay()->setTimezone('UTC'); // эксклюзивная граница

            if ($force) {
                // удаляем только free слоты на диапазоне
                Timeslot::query()
                    ->where('clinic_id', $clinic->id)
                    ->where('doctor_id', $doctorId)
                    ->where('status', Timeslot::STATUS_FREE)
                    ->where('start_at', '>=', $fromUtc->toDateTimeString())
                    ->where('start_at', '<', $toUtcEnd->toDateTimeString())
                    ->delete();
            }

            // подгружаем правила
            $rules = ScheduleRule::query()
                ->where('clinic_id', $clinic->id)
                ->where('doctor_id', $doctorId)
                ->where('is_active', true)
                ->get()
                ->groupBy('weekday');

            // exceptions на даты диапазона
            $exceptions = ScheduleException::query()
                ->where('clinic_id', $clinic->id)
                ->where('doctor_id', $doctorId)
                ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
                ->get()
                ->keyBy(fn ($e) => (string) $e->date);

            $created = 0;
            $skipped = 0;

            $day = $from;
            while ($day->lte($to)) {
                $dateKey = $day->toDateString();

                $exception = $exceptions->get($dateKey);
                if ($exception) {
                    if ($exception->is_day_off) {
                        $day = $day->addDay();
                        continue;
                    }

                    $window = $this->resolveWindowFromException($clinic->timezone, $exception, $day);
                    if (!$window) {
                        $day = $day->addDay();
                        continue;
                    }

                    [$startLocal, $endLocal, $dur] = $window;
                    [$created, $skipped] = $this->createSlotsForWindow(
                        $clinic->id, $doctorId, $startLocal, $endLocal, $dur, $created, $skipped
                    );

                    $day = $day->addDay();
                    continue;
                }

                $weekday = (int) $day->dayOfWeek; // Carbon: 0=Sunday..6=Saturday
                $windows = $rules->get($weekday, collect());

                foreach ($windows as $rule) {
                    $startLocal = $day->setTimeFromTimeString($rule->work_start_time)->setTimezone($tz);
                    $endLocal   = $day->setTimeFromTimeString($rule->work_end_time)->setTimezone($tz);
                    $dur        = (int) $rule->slot_duration_minutes;

                    [$created, $skipped] = $this->createSlotsForWindow(
                        $clinic->id, $doctorId, $startLocal, $endLocal, $dur, $created, $skipped
                    );
                }

                $day = $day->addDay();
            }

            return [
                'created' => $created,
                'skipped' => $skipped,
            ];
        });
    }

    private function resolveWindowFromException(string $clinicTz, ScheduleException $ex, CarbonImmutable $day): ?array
    {
        $tz = new CarbonTimeZone($ex->timezone ?: $clinicTz ?: 'UTC');

        $start = $ex->work_start_time ? $day->setTimezone($tz)->setTimeFromTimeString($ex->work_start_time) : null;
        $end   = $ex->work_end_time ? $day->setTimezone($tz)->setTimeFromTimeString($ex->work_end_time) : null;

        if (!$start || !$end) {
            return null;
        }

        $dur = (int) ($ex->slot_duration_minutes ?: 30);

        return [$start, $end, $dur];
    }

    private function createSlotsForWindow(
        int $clinicId,
        int $doctorId,
        CarbonImmutable $startLocal,
        CarbonImmutable $endLocal,
        int $durationMinutes,
        int $created,
        int $skipped
    ): array {
        if ($durationMinutes <= 0) {
            return [$created, $skipped];
        }

        if ($endLocal->lte($startLocal)) {
            return [$created, $skipped];
        }

        $cursor = $startLocal;
        while ($cursor->addMinutes($durationMinutes)->lte($endLocal)) {
            $slotStartUtc = $cursor->setTimezone('UTC');
            $slotEndUtc   = $cursor->addMinutes($durationMinutes)->setTimezone('UTC');

            // upsert по unique(clinic_id, doctor_id, start_at)
            $ok = Timeslot::query()->updateOrCreate(
                [
                    'clinic_id' => $clinicId,
                    'doctor_id' => $doctorId,
                    'start_at' => $slotStartUtc->toDateTimeString(),
                ],
                [
                    'end_at' => $slotEndUtc->toDateTimeString(),
                    'status' => Timeslot::STATUS_FREE,
                ]
            );

            // updateOrCreate всегда "успешен", но мы хотим считать "created/skipped"
            // проверка по wasRecentlyCreated
            if ($ok->wasRecentlyCreated) {
                $created++;
            } else {
                $skipped++;
            }

            $cursor = $cursor->addMinutes($durationMinutes);
        }

        return [$created, $skipped];
    }
}
