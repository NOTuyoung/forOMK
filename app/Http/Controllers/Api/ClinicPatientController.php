<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PatientStoreRequest;
use App\Http\Requests\PatientUpdateRequest;
use App\Models\Clinic;
use App\Models\ClinicPatient;
use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\Outbox\Outbox;

class ClinicPatientController extends Controller
{
    public function index(Clinic $clinic, Request $request)
    {
        $q = Patient::query()
            ->select('patients.*')
            ->join('clinic_patients', 'clinic_patients.patient_id', '=', 'patients.id')
            ->where('clinic_patients.clinic_id', $clinic->id);

        if ($request->filled('is_active')) {
            $q->where('patients.is_active', filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN));
        }

        if ($request->filled('clinic_is_active')) {
            $q->where('clinic_patients.is_active', filter_var($request->query('clinic_is_active'), FILTER_VALIDATE_BOOLEAN));
        }

        if ($request->filled('search')) {
            $s = trim((string) $request->query('search'));
            $q->where(function ($sub) use ($s) {
                $sub->where('patients.last_name', 'like', "%{$s}%")
                    ->orWhere('patients.first_name', 'like', "%{$s}%")
                    ->orWhere('patients.middle_name', 'like', "%{$s}%")
                    ->orWhere('patients.phone', 'like', "%{$s}%")
                    ->orWhere('patients.email', 'like', "%{$s}%");
            });
        }

        if ($request->filled('user_id')) {
            $q->where('patients.user_id', (int) $request->query('user_id'));
        }

        $q->orderBy('patients.id', 'desc');

        $paginated = $q->paginate(20);
        $patientIds = collect($paginated->items())->pluck('id')->all();

        $pivots = ClinicPatient::query()
            ->where('clinic_id', $clinic->id)
            ->whereIn('patient_id', $patientIds)
            ->get()
            ->keyBy('patient_id');

        $data = collect($paginated->items())->map(function ($patient) use ($pivots, $clinic) {
            $pivot = $pivots->get($patient->id);

            $patient->clinic = [
                'clinic_id' => $clinic->id,
                'card_number' => $pivot?->card_number,
                'comment' => $pivot?->comment,
                'is_active' => (bool) ($pivot?->is_active ?? false),
            ];

            return $patient;
        });

        $paginated->setCollection($data);

        return response()->json(['data' => $paginated]);
    }

    public function store(Clinic $clinic, PatientStoreRequest $request, Outbox $outbox)
    {
        $v = $request->validated();

        return DB::transaction(function () use ($clinic, $v, $outbox) {

            $userId = (int) auth()->id();

            $patient = Patient::create([
                'user_id' => $v['user_id'] ?? null,
                'first_name' => $v['first_name'],
                'last_name' => $v['last_name'],
                'middle_name' => $v['middle_name'] ?? null,
                'birth_date' => $v['birth_date'] ?? null,
                'gender' => $v['gender'] ?? null,
                'phone' => $v['phone'] ?? null,
                'email' => $v['email'] ?? null,
                'snils' => $v['snils'] ?? null,
                'document_type' => $v['document_type'] ?? null,
                'document_number' => $v['document_number'] ?? null,
                'comment' => $v['comment'] ?? null,
                'is_active' => $v['is_active'] ?? true,
            ]);

            ClinicPatient::create([
                'clinic_id' => $clinic->id,
                'patient_id' => $patient->id,
                'card_number' => $v['card_number'] ?? null,
                'comment' => $v['clinic_comment'] ?? null,
                'is_active' => $v['clinic_is_active'] ?? true,
            ]);

            $outbox->add(
                eventType: 'catalog.patient.created',
                routingKey: 'catalog.patient.created',
                payload: [
                    'clinic_id' => $clinic->id,
                    'patient' => [
                        'first_name' => $patient->first_name,
                        'last_name' => $patient->last_name,
                        'middle_name' => $patient->middle_name,
                        'birth_date' => $patient->birth_date,
                        'gender' => $patient->gender,
                        'phone' => $patient->phone,
                        'email' => $patient->email,
                        'is_active' => $patient->is_active,
                    ],
                ],
                meta: [
                    'user_id' => $userId,
                ],
                version: 1
            );

            return response()->json([
                'data' => $this->patientPayload($clinic->id, $patient->id),
            ], 201);
        });
    }

    public function show(Clinic $clinic, Patient $patient)
    {
        $pivot = ClinicPatient::query()
            ->where('clinic_id', $clinic->id)
            ->where('patient_id', $patient->id)
            ->first();

        if (!$pivot) {
            return response()->json(['message' => 'Пациент не найден в данной клинике.'], 404);
        }

        return response()->json([
            'data' => $this->patientPayload($clinic->id, $patient->id),
        ]);
    }

    public function update(Clinic $clinic, Patient $patient, PatientUpdateRequest $request, Outbox $outbox)
    {
        $pivot = ClinicPatient::query()
            ->where('clinic_id', $clinic->id)
            ->where('patient_id', $patient->id)
            ->first();

        if (!$pivot) {
            return response()->json(['message' => 'Пациент не найден в данной клинике.'], 404);
        }

        $v = $request->validated();

        return DB::transaction(function () use ($clinic, $patient, $pivot, $v, $outbox) {


            $userId = (int) auth()->id();

            $patient->fill(collect($v)->only([
                'user_id','first_name','last_name','middle_name','birth_date','gender',
                'phone','email','snils','document_type','document_number','comment','is_active'
            ])->toArray());
            $patient->save();

            if (array_key_exists('card_number', $v)) {
                $pivot->card_number = $v['card_number'];
            }
            if (array_key_exists('clinic_comment', $v)) {
                $pivot->comment = $v['clinic_comment'];
            }
            if (array_key_exists('clinic_is_active', $v)) {
                $pivot->is_active = (bool) $v['clinic_is_active'];
            }
            $pivot->save();

            $outbox->add(
                eventType: 'catalog.patient.update',
                routingKey: 'catalog.patient.update',
                payload: [
                    'clinic_id' => $clinic->id,
                    'patient' => [
                        'first_name' => $patient->first_name,
                        'last_name' => $patient->last_name,
                        'middle_name' => $patient->middle_name,
                        'birth_date' => $patient->birth_date,
                        'gender' => $patient->gender,
                        'phone' => $patient->phone,
                        'email' => $patient->email,
                        'is_active' => $patient->is_active,
                    ],
                ],
                meta: [
                    'user_id' => $userId,
                ],
                version: 1
            );

            return response()->json([
                'data' => $this->patientPayload($clinic->id, $patient->id),
            ]);
        });
    }

    public function destroy(Clinic $clinic, Patient $patient, Outbox $outbox)
    {
        $userId = (int) auth()->id();

        $pivot = ClinicPatient::query()
            ->where('clinic_id', $clinic->id)
            ->where('patient_id', $patient->id)
            ->first();

        if (!$pivot) {
            return response()->json(['message' => 'Пациент не найден в данной клинике.'], 404);
        }

        // деактивируем пациента В ЭТОЙ КЛИНИКЕ
        $pivot->is_active = false;
        $pivot->save();

        $outbox->add(
                eventType: 'catalog.patient.deactivated',
                routingKey: 'catalog.patient.deactivated',
                payload: [
                    'clinic_id' => $pivot->clinic_id,
                    'patient' => [
                        'is_active' => $pivot->is_active,
                    ],
                ],
                meta: [
                    'user_id' => $userId,
                ],
                version: 1
            );


        return response()->json(['success' => true]);
    }

    /**
     * GET /clinics/{clinic}/patients/me
     * Возвращает профиль пациента по auth()->id(); если нет — создаёт минимальный.
     */
    public function me(Clinic $clinic)
    {
        $userId = (int) auth()->id();
        if ($userId <= 0) {
            return response()->json(['message' => 'Нет авторизации.'], 401);
        }

        return DB::transaction(function () use ($clinic, $userId) {

            $patient = Patient::query()
                ->where('user_id', $userId)
                ->first();

            if (!$patient) {
                // минимальный профиль (можно позже обновить через PATCH)
                $patient = Patient::create([
                    'user_id' => $userId,
                    'first_name' => 'Без имени',
                    'last_name' => 'Без фамилии',
                    'is_active' => true,
                ]);
            }

            ClinicPatient::query()->updateOrCreate(
                ['clinic_id' => $clinic->id, 'patient_id' => $patient->id],
                ['is_active' => true]
            );

            return response()->json([
                'data' => $this->patientPayload($clinic->id, $patient->id),
            ]);
        });
    }

    private function patientPayload(int $clinicId, int $patientId): array
    {
        $patient = Patient::query()->findOrFail($patientId);

        $pivot = ClinicPatient::query()
            ->where('clinic_id', $clinicId)
            ->where('patient_id', $patientId)
            ->first();

        return [
            'id' => $patient->id,
            'user_id' => $patient->user_id,

            'first_name' => $patient->first_name,
            'last_name' => $patient->last_name,
            'middle_name' => $patient->middle_name,

            'birth_date' => $patient->birth_date,
            'gender' => $patient->gender,
            'phone' => $patient->phone,
            'email' => $patient->email,

            'snils' => $patient->snils,
            'document_type' => $patient->document_type,
            'document_number' => $patient->document_number,

            'comment' => $patient->comment,
            'is_active' => (bool) $patient->is_active,

            'created_at' => $patient->created_at,
            'updated_at' => $patient->updated_at,

            'clinic' => [
                'clinic_id' => $clinicId,
                'card_number' => $pivot?->card_number,
                'comment' => $pivot?->comment,
                'is_active' => (bool) ($pivot?->is_active ?? false),
            ],
        ];
    }
}
