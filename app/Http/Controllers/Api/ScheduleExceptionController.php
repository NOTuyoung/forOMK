<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ScheduleExceptionStoreRequest;
use App\Http\Requests\ScheduleExceptionUpdateRequest;
use App\Models\Clinic;
use App\Models\ClinicDoctor;
use App\Models\ScheduleException;
use App\Services\Outbox\Outbox;

class ScheduleExceptionController extends Controller
{
    public function index(Clinic $clinic)
    {
        $items = ScheduleException::query()
            ->where('clinic_id', $clinic->id)
            ->orderBy('doctor_id')
            ->orderBy('date')
            ->get();

        return response()->json(['data' => $items]);
    }

    public function store(Clinic $clinic, ScheduleExceptionStoreRequest $request, Outbox $outbox)
    {

        $userId = (int) auth()->id();
        $v = $request->validated();

        $exists = ClinicDoctor::query()
            ->where('clinic_id', $clinic->id)
            ->where('doctor_id', (int) $v['doctor_id'])
            ->where('is_active', true)
            ->exists();

        if (!$exists) {
            return response()->json(['message' => 'Доктор не активен в этой клинике.'], 422);
        }

        $exception = ScheduleException::create([
            'clinic_id' => $clinic->id,
            'doctor_id' => (int) $v['doctor_id'],
            'date' => $v['date'],
            'is_day_off' => (bool) ($v['is_day_off'] ?? false),
            'timezone' => $v['timezone'] ?? null,
            'work_start_time' => $v['work_start_time'] ?? null,
            'work_end_time' => $v['work_end_time'] ?? null,
            'slot_duration_minutes' => $v['slot_duration_minutes'] ?? null,
            'comment' => $v['comment'] ?? null,
        ]);

        $outbox->add(
            eventType: 'catalog.schedule_exception.created',
            routingKey: 'catalog.schedule_exception.created',
            payload: [
                'clinic_id' => $exception->clinic_id,
                'schedule_exception' => [
                    'doctor_id' => $exception->first_name,
                    'weekday' => $exception->weekday,
                    'timezone' => $exception->timezone,
                    'work_start_time' => $exception->work_start_time,
                    'work_end_time' => $exception->work_end_time,
                    'slot_duration_minutes' => $exception->slot_duration_minutes,
                    'comment' => $exception->comment,
                ],
            ],
            meta: [
                'user_id' => $userId,
            ],
            version: 1
        );

        return response()->json(['data' => $exception], 201);
    }

    public function update(Clinic $clinic, ScheduleException $exception, ScheduleExceptionUpdateRequest $request, Outbox $outbox)
    {
        $userId = (int) auth()->id();

        if ((int) $exception->clinic_id !== (int) $clinic->id) {
            return response()->json(['message' => 'Исключение не принадлежит клинике.'], 404);
        }

        $exception->fill($request->validated());
        $exception->save();

        $outbox->add(
            eventType: 'catalog.schedule_exception.update',
            routingKey: 'catalog.schedule_exception.update',
            payload: [
                'clinic_id' => $exception->clinic_id,
                'schedule_exception' => [
                    'doctor_id' => $exception->first_name,
                    'weekday' => $exception->weekday,
                    'timezone' => $exception->timezone,
                    'work_start_time' => $exception->work_start_time,
                    'work_end_time' => $exception->work_end_time,
                    'slot_duration_minutes' => $exception->slot_duration_minutes,
                    'comment' => $exception->comment,
                ],
            ],
            meta: [
                'user_id' => $userId,
            ],
            version: 1
        );

        return response()->json(['data' => $exception->fresh()]);
    }

    public function destroy(Clinic $clinic, ScheduleException $exception, Outbox $outbox)
    {
        $userId = (int) auth()->id();

        if ((int) $exception->clinic_id !== (int) $clinic->id) {
            return response()->json(['message' => 'Исключение не принадлежит клинике.'], 404);
        }

        $exception->delete();

        $outbox->add(
            eventType: 'catalog.schedule_exception.deleted',
            routingKey: 'catalog.schedule_exception.deleted',
            payload: [
                'exception_id' => $exception->id,
                'clinic_id' => $exception->clinic_id,
            ],
            meta: [
                'user_id' => $userId,
            ],
            version: 1
        );


        return response()->json(['success' => true]);
    }
}
