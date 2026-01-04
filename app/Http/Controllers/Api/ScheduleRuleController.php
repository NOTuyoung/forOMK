<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ScheduleRuleStoreRequest;
use App\Http\Requests\ScheduleRuleUpdateRequest;
use App\Models\Clinic;
use App\Models\ClinicDoctor;
use App\Models\ScheduleRule;
use App\Services\Outbox\Outbox;

class ScheduleRuleController extends Controller
{
    public function index(Clinic $clinic)
    {
        $rules = ScheduleRule::query()
            ->where('clinic_id', $clinic->id)
            ->orderBy('doctor_id')
            ->orderBy('weekday')
            ->orderBy('work_start_time')
            ->get();

        return response()->json(['data' => $rules]);
    }

    public function store(Clinic $clinic, ScheduleRuleStoreRequest $request, Outbox $outbox)
    {   
        $userId = (int) auth()->id();
        $v = $request->validated();

        // доктор должен быть в клинике
        $exists = ClinicDoctor::query()
            ->where('clinic_id', $clinic->id)
            ->where('doctor_id', (int) $v['doctor_id'])
            ->where('is_active', true)
            ->exists();

        if (!$exists) {
            return response()->json(['message' => 'Доктор не активен в этой клинике.'], 422);
        }

        $rule = ScheduleRule::create([
            'clinic_id' => $clinic->id,
            'doctor_id' => (int) $v['doctor_id'],
            'weekday' => (int) $v['weekday'],
            'timezone' => $v['timezone'] ?? null,
            'work_start_time' => $v['work_start_time'],
            'work_end_time' => $v['work_end_time'],
            'slot_duration_minutes' => (int) ($v['slot_duration_minutes'] ?? 30),
            'is_active' => (bool) ($v['is_active'] ?? true),
        ]);

        $outbox->add(
                eventType: 'catalog.schedule_rule.created',
                routingKey: 'catalog.schedule_rule.created',
                payload: [
                    'clinic_id' => $rule->clinic_id,
                    'schedule_rule' => [
                        'doctor_id' => $rule->first_name,
                        'weekday' => $rule->weekday,
                        'timezone' => $rule->timezone,
                        'work_start_time' => $rule->work_start_time,
                        'work_end_time' => $rule->work_end_time,
                        'slot_duration_minutes' => $rule->slot_duration_minutes,
                        'is_active' => $rule->is_active,
                    ],
                ],
                meta: [
                    'user_id' => $userId,
                ],
                version: 1
            );

        return response()->json(['data' => $rule], 201);
    }

    public function update(Clinic $clinic, ScheduleRule $rule, ScheduleRuleUpdateRequest $request, Outbox $outbox)
    {
        $userId = (int) auth()->id();

        if ((int) $rule->clinic_id !== (int) $clinic->id) {
            return response()->json(['message' => 'Правило не принадлежит клинике.'], 404);
        }

        $rule->fill($request->validated());
        $rule->save();

        $outbox->add(
                eventType: 'catalog.schedule_rule.updated',
                routingKey: 'catalog.schedule_rule.updated',
                payload: [
                    'clinic_id' => $rule->clinic_id,
                    'schedule_rule' => [
                        'doctor_id' => $rule->first_name,
                        'weekday' => $rule->weekday,
                        'timezone' => $rule->timezone,
                        'work_start_time' => $rule->work_start_time,
                        'work_end_time' => $rule->work_end_time,
                        'slot_duration_minutes' => $rule->slot_duration_minutes,
                        'is_active' => $rule->is_active,
                    ],
                ],
                meta: [
                    'user_id' => $userId,
                ],
                version: 1
            );

        return response()->json(['data' => $rule->fresh()]);
    }

    public function destroy(Clinic $clinic, ScheduleRule $rule, Outbox $outbox)
    {
        $userId = (int) auth()->id();

        if ((int) $rule->clinic_id !== (int) $clinic->id) {
            return response()->json(['message' => 'Правило не принадлежит клинике.'], 404);
        }

        $rule->delete();

        $outbox->add(
                eventType: 'catalog.schedule_rule.deleted',
                routingKey: 'catalog.schedule_rule.deleted',
                payload: [
                    'rule_id' => $rule->id,
                    'clinic_id' => $rule->clinic_id,
                ],
                meta: [
                    'user_id' => $userId,
                ],
                version: 1
            );

        return response()->json(['success' => true]);
    }
}
