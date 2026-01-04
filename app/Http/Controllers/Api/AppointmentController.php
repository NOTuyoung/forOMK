<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AppointmentCancelRequest;
use App\Http\Requests\AppointmentStoreRequest;
use App\Http\Requests\MyAppointmentsRequest;
use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\ClinicPatient;
use App\Models\Patient;
use App\Models\Timeslot;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\Outbox\Outbox;

class AppointmentController extends Controller
{
    /**
     * POST /clinics/{clinic}/appointments
     * Создать запись на слот.
     */
    public function store(Clinic $clinic, AppointmentStoreRequest $request, Outbox $outbox)
    {
        $userId = (int) auth()->id();
        $timeslotId = (int) $request->input('timeslot_id');

        return DB::transaction(function () use ($clinic, $request, $userId, $timeslotId, $outbox) {

            // 1) Лочим слот
            /** @var Timeslot|null $slot */
            $slot = Timeslot::query()
                ->where('clinic_id', $clinic->id)
                ->where('id', $timeslotId)
                ->lockForUpdate()
                ->first();

            if (!$slot) {
                return response()->json(['message' => 'Слот не найден.'], 404);
            }

            if ($slot->status !== Timeslot::STATUS_FREE) {
                return response()->json(['message' => 'Слот уже занят или недоступен.'], status: 409);
            }

            // 2) Определяем patient_id
            $patientId = $request->input('patient_id');

            if ($patientId) {
                $patientId = (int) $patientId;

                // пациент должен быть привязан к клинике
                $inClinic = ClinicPatient::query()
                    ->where('clinic_id', $clinic->id)
                    ->where('patient_id', $patientId)
                    ->where('is_active', true)
                    ->exists();

                if (!$inClinic) {
                    return response()->json(['message' => 'Пациент не активен в данной клинике.'], 422);
                }
            } else {
                // берём пациента по user_id из токена
                $patient = Patient::query()->where('user_id', $userId)->first();

                if (!$patient) {
                    // можно вернуть 422 и заставить создать профиль через /patients/me
                    return response()->json([
                        'message' => 'Профиль пациента не найден. Создай профиль через /patients/me или передай patient_id.',
                    ], 422);
                }

                // гарантируем привязку к клинике
                ClinicPatient::query()->updateOrCreate(
                    ['clinic_id' => $clinic->id, 'patient_id' => $patient->id],
                    ['is_active' => true]
                );

                $patientId = $patient->id;
            }

            // 3) Создаём appointment
            $appointment = Appointment::create([
                'clinic_id' => $clinic->id,
                'patient_id' => $patientId,
                'doctor_id' => $slot->doctor_id,
                'timeslot_id' => $slot->id,

                'status' => Appointment::STATUS_CREATED,
                'reason' => $request->input('reason'),
                'comment' => $request->input('comment'),

                'created_by_user_id' => $userId,
            ]);

            // 4) Помечаем слот как booked
            $slot->status = Timeslot::STATUS_BOOKED;
            $slot->save();

            $appointment->loadMissing([
                'patient:id,first_name,last_name,middle_name,email,phone',
                'doctor:id,first_name,last_name,middle_name',
            ]);

            $patient = $appointment->patient;
            $doctor = $appointment->doctor;

            $patientFullName = trim("{$patient->last_name} {$patient->first_name} {$patient->middle_name}");
            $doctorFullName  = trim("{$doctor->last_name} {$doctor->first_name} {$doctor->middle_name}");


            // $outbox->add(
            //     eventType: 'catalog.appointment.created',
            //     routingKey: 'catalog.appointment.created',
            //     payload: [
            //         'appointment_id' => $appointment->id,
            //         'clinic_id' => $clinic->id,
            //         'doctor_id' => $appointment->doctor_id,
            //         'patient_id' => $appointment->patient_id,
            //         'timeslot_id' => $appointment->timeslot_id,
            //         'start_at' => (string) $slot->start_at,
            //         'end_at' => (string) $slot->end_at,
            //     ],
            //     meta: [
            //         'user_id' => $userId,
            //     ],
            //     version: 1
            // );

            $outbox->add(
                eventType: 'catalog.appointment.created',
                routingKey: 'catalog.appointment.created',
                payload: [
                    'appointment_id' => $appointment->id,
                    'start_at' => (string) $slot->start_at,
                    'end_at' => (string) $slot->end_at,
                    'timezone' => $clinic->timezone ?? 'Europe/Moscow',

                    'patient' => [
                        'id' => $patient->id,
                        'full_name' => $patientFullName,
                        'email' => $patient->email,
                        'phone' => $patient->phone,
                    ],

                    'doctor' => [
                        'id' => $doctor->id,
                        'full_name' => $doctorFullName,
                    ],

                    'clinic' => [
                        'id' => $clinic->id,
                        'name' => $clinic->name,
                        'address' => $clinic->address,
                        'phone' => $clinic->phone,
                    ],
                ],
                meta: [
                    'user_id' => $userId,
                ],
                version: 1
            );


            

            return response()->json([
                'data' => $this->payload($appointment->id),
            ], 201);

            
        });
    }

    /**
     * POST /clinics/{clinic}/appointments/{appointment}/cancel
     */
    public function cancel(Clinic $clinic, Appointment $appointment, AppointmentCancelRequest $request, Outbox $outbox)
    {
        $userId = (int) auth()->id();

        if ((int) $appointment->clinic_id !== (int) $clinic->id) {
            return response()->json(['message' => 'Запись не принадлежит клинике.'], 404);
        }

        return DB::transaction(function () use ($clinic, $appointment, $request, $userId, $outbox) {

            // Лочим appointment + слот
            $appointment = Appointment::query()
                ->where('id', $appointment->id)
                ->lockForUpdate()
                ->firstOrFail();

            $slot = Timeslot::query()
                ->where('id', $appointment->timeslot_id)
                ->lockForUpdate()
                ->first();

            // Проверка прав:
            // 1) персонал клиники может отменять всё
            // 2) пациент может отменить только своё
            $isStaff = DB::table('clinic_user_roles')
                ->where('clinic_id', $clinic->id)
                ->where('user_id', $userId)
                ->where('is_active', true)
                ->whereIn('role', ['clinic_admin', 'registrar'])
                ->exists();

            if (!$isStaff) {
                $patient = Patient::query()->find($appointment->patient_id);

                if (!$patient || (int) $patient->user_id !== $userId) {
                    return response()->json(['message' => 'Нет прав на отмену этой записи.'], 403);
                }
            }

            if ($appointment->status === Appointment::STATUS_CANCELLED) {
                return response()->json(['message' => 'Запись уже отменена.'], 409);
            }

            $appointment->status = Appointment::STATUS_CANCELLED;
            $appointment->cancelled_by_user_id = $userId;
            $appointment->cancelled_reason = $request->input('reason');
            $appointment->cancelled_at = now();
            $appointment->save();

            // слот возвращаем в free только если он не blocked
            if ($slot && $slot->status === Timeslot::STATUS_BOOKED) {
                $slot->status = Timeslot::STATUS_FREE;
                $slot->save();
            }

            // $outbox->add(
            //     eventType: 'catalog.appointment.cancelled',
            //     routingKey: 'catalog.appointment.cancelled',
            //     payload: [
            //         'appointment_id' => $appointment->id,
            //         'clinic_id' => $clinic->id,
            //         'timeslot_id' => $appointment->timeslot_id,
            //     ],
            //     meta: [
            //         'user_id' => $userId,
            //     ],
            //     version: 1
            // );

            $appointment->loadMissing([
                'patient:id,first_name,last_name,middle_name,email,phone',
            ]);

            $patient = $appointment->patient;
            $patientFullName = trim("{$patient->last_name} {$patient->first_name} {$patient->middle_name}");

            $outbox->add(
                eventType: 'catalog.appointment.cancelled',
                routingKey: 'catalog.appointment.cancelled',
                payload: [
                    'appointment_id' => $appointment->id,
                    'start_at' => $slot ? (string) $slot->start_at : null,
                    'timezone' => $clinic->timezone ?? 'Europe/Moscow',

                    'patient' => [
                        'id' => $patient->id,
                        'full_name' => $patientFullName,
                        'email' => $patient->email,
                        'phone' => $patient->phone,
                    ],

                    'clinic' => [
                        'id' => $clinic->id,
                        'name' => $clinic->name,
                    ],

                    'cancelled_reason' => $appointment->cancelled_reason,
                ],
                meta: [
                    'user_id' => $userId,
                ],
                version: 2
            );



            return response()->json([
                'data' => $this->payload($appointment->id),
            ]);
        });
    }

    /**
     * GET /clinics/{clinic}/appointments/my
     * Список записей текущего пациента (по user_id из токена).
     */
    public function my(Clinic $clinic, MyAppointmentsRequest $request)
    {
        $userId = (int) auth()->id();

        $patient = Patient::query()->where('user_id', $userId)->first();
        if (!$patient) {
            return response()->json(['data' => []]);
        }

        // должен быть в клинике (или мы просто фильтруем по clinic_id)
        $q = Appointment::query()
            ->where('clinic_id', $clinic->id)
            ->where('patient_id', $patient->id);

        if ($request->filled('status')) {
            $q->where('status', (string) $request->query('status'));
        }

        if ($request->filled('from')) {
            $q->where('created_at', '>=', $request->query('from') . ' 00:00:00');
        }
        if ($request->filled('to')) {
            $q->where('created_at', '<=', $request->query('to') . ' 23:59:59');
        }

        $items = $q->orderBy('id', 'desc')->paginate(20);

        // enrich: слот (время), доктор
        $ids = collect($items->items())->pluck('id')->all();
        $data = Appointment::query()
            ->with(['timeslot:id,start_at,end_at', 'doctor:id,first_name,last_name,middle_name'])
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        $items->setCollection(
            collect($items->items())->map(fn ($a) => $data->get($a->id) ?? $a)
        );

        return response()->json(['data' => $items]);
    }

    private function payload(int $appointmentId): array
    {
        $a = Appointment::query()
            ->with([
                'timeslot:id,start_at,end_at,status,doctor_id',
                'doctor:id,first_name,last_name,middle_name',
                'patient:id,first_name,last_name,middle_name,user_id',
            ])
            ->findOrFail($appointmentId);

        return [
            'id' => $a->id,
            'clinic_id' => $a->clinic_id,
            'status' => $a->status,

            'reason' => $a->reason,
            'comment' => $a->comment,

            'created_by_user_id' => $a->created_by_user_id,
            'cancelled_by_user_id' => $a->cancelled_by_user_id,
            'cancelled_reason' => $a->cancelled_reason,
            'cancelled_at' => $a->cancelled_at,

            'timeslot' => $a->timeslot ? [
                'id' => $a->timeslot->id,
                'start_at' => $a->timeslot->start_at,
                'end_at' => $a->timeslot->end_at,
            ] : null,

            'doctor' => $a->doctor ? [
                'id' => $a->doctor->id,
                'first_name' => $a->doctor->first_name,
                'last_name' => $a->doctor->last_name,
                'middle_name' => $a->doctor->middle_name,
            ] : null,

            'patient' => $a->patient ? [
                'id' => $a->patient->id,
                'user_id' => $a->patient->user_id,
                'first_name' => $a->patient->first_name,
                'last_name' => $a->patient->last_name,
                'middle_name' => $a->patient->middle_name,
            ] : null,

            'created_at' => $a->created_at,
            'updated_at' => $a->updated_at,
        ];
    }
}
