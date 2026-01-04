<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\FreeTimeslotsRequest;
use App\Http\Requests\TimeslotGenerateRequest;
use App\Models\Clinic;
use App\Models\ClinicDoctor;
use App\Models\Timeslot;
use App\Services\TimeslotGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use App\Services\Outbox\Outbox;

class TimeslotController extends Controller
{
    public function generate(Clinic $clinic, TimeslotGenerateRequest $request, TimeslotGenerator $generator, Outbox $outbox)
    {
        $userId = (int) auth()->id();
        $doctorId = (int) $request->input('doctor_id');

        $doctorInClinic = ClinicDoctor::query()
            ->where('clinic_id', $clinic->id)
            ->where('doctor_id', $doctorId)
            ->where('is_active', true)
            ->exists();

        if (!$doctorInClinic) {
            return response()->json(['message' => 'Доктор не активен в этой клинике.'], 422);
        }

        $result = $generator->generate(
            clinic: $clinic,
            doctorId: $doctorId,
            fromDate: (string) $request->input('from'),
            toDate: (string) $request->input('to'),
            force: (bool) $request->boolean('force', false),
        );

        $outbox->add(
            eventType: 'catalog.timeslots.generated',
            routingKey: 'catalog.timeslots.generated',
            payload: [
                'clinic_id' => $result['clinic'],
                'timeslot' => [
                    'doctorId' => $result['doctorId'],
                    'fromDate' => $result['fromDate'],
                    'toDate' => $result['toDate'],
                    'force' => $result['force'],
                ],
            ],
            meta: [
                'user_id' => $userId,
            ],
            version: 1
        );

        return response()->json([
            'success' => true,
            'result' => $result,
        ]);
    }

    public function free(Clinic $clinic, int $doctor, FreeTimeslotsRequest $request)
    {
        // doctor = route param {doctor}
        $doctorId = (int) $doctor;

        $doctorInClinic = ClinicDoctor::query()
            ->where('clinic_id', $clinic->id)
            ->where('doctor_id', $doctorId)
            ->where('is_active', true)
            ->exists();

        if (!$doctorInClinic) {
            return response()->json(['message' => 'Доктор не активен в этой клинике.'], 404);
        }

        $from = CarbonImmutable::parse((string) $request->input('from'))->startOfDay();
        $to   = CarbonImmutable::parse((string) $request->input('to'))->endOfDay();

        $items = Timeslot::query()
            ->where('clinic_id', $clinic->id)
            ->where('doctor_id', $doctorId)
            ->where('status', Timeslot::STATUS_FREE)
            ->whereBetween('start_at', [$from->toDateTimeString(), $to->toDateTimeString()])
            ->orderBy('start_at')
            ->limit(5000)
            ->get(['id', 'start_at', 'end_at']);

        return response()->json([
            'data' => $items,
        ]);
    }
}
