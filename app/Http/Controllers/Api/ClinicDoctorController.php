<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DoctorSpecializationsSyncRequest;
use App\Http\Requests\DoctorStoreRequest;
use App\Http\Requests\DoctorUpdateRequest;
use App\Models\Clinic;
use App\Models\ClinicDoctor;
use App\Models\Doctor;
use App\Models\Specialization;
use App\Services\Outbox\Outbox;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;


class ClinicDoctorController extends Controller
{
    public function index(Clinic $clinic, Request $request)
    {
        $q = Doctor::query()
            ->select('doctors.*')
            ->join('clinic_doctors', 'clinic_doctors.doctor_id', '=', 'doctors.id')
            ->where('clinic_doctors.clinic_id', $clinic->id);

        // фильтры
        if ($request->filled('is_active')) {
            $q->where('doctors.is_active', filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN));
        }

        if ($request->filled('clinic_is_active')) {
            $q->where('clinic_doctors.is_active', filter_var($request->query('clinic_is_active'), FILTER_VALIDATE_BOOLEAN));
        }

        if ($request->filled('search')) {
            $s = trim((string) $request->query('search'));
            $q->where(function ($sub) use ($s) {
                $sub->where('doctors.last_name', 'like', "%{$s}%")
                    ->orWhere('doctors.first_name', 'like', "%{$s}%")
                    ->orWhere('doctors.middle_name', 'like', "%{$s}%");
            });
        }

        if ($request->filled('specialization_id')) {
            $specId = (int) $request->query('specialization_id');
            $q->whereExists(function ($sub) use ($specId) {
                $sub->select(DB::raw(1))
                    ->from('doctor_specializations')
                    ->whereColumn('doctor_specializations.doctor_id', 'doctors.id')
                    ->where('doctor_specializations.specialization_id', $specId);
            });
        }

        $q->orderBy('doctors.id', 'desc');

        // подгрузим pivot и специализации
        $paginated = $q->paginate(20);
        $doctorIds = collect($paginated->items())->pluck('id')->all();

        $pivots = ClinicDoctor::query()
            ->where('clinic_id', $clinic->id)
            ->whereIn('doctor_id', $doctorIds)
            ->get()
            ->keyBy('doctor_id');

        $specializations = DB::table('doctor_specializations')
            ->whereIn('doctor_id', $doctorIds)
            ->get()
            ->groupBy('doctor_id');

        // собрать ответ
        $data = collect($paginated->items())->map(function ($doctor) use ($pivots, $specializations) {
            $pivot = $pivots->get($doctor->id);

            $specIds = $specializations->get($doctor->id, collect())
                ->pluck('specialization_id')
                ->values()
                ->all();

            $doctor->clinic = [
                'room' => $pivot?->room,
                'is_active' => (bool) ($pivot?->is_active ?? false),
            ];
            $doctor->specialization_ids = $specIds;

            return $doctor;
        });

        $paginated->setCollection($data);

        return response()->json(['data' => $paginated]);
    }

    public function store(Clinic $clinic, DoctorStoreRequest $request, Outbox $outbox)
    {
        $validated = $request->validated();

        return DB::transaction(function () use ($clinic, $validated, $outbox) {

            $userId = (int) auth()->id();

            $doctor = Doctor::create([
                'user_id' => $validated['user_id'] ?? null,
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'middle_name' => $validated['middle_name'] ?? null,
                'description' => $validated['description'] ?? null,
                'experience_years' => $validated['experience_years'] ?? null,
                'is_active' => $validated['is_active'] ?? true,
            ]);

            $clinicDoctor = ClinicDoctor::create([
                'clinic_id' => $clinic->id,
                'doctor_id' => $doctor->id,
                'room' => $validated['room'] ?? null,
                'is_active' => $validated['clinic_is_active'] ?? true,
            ]);

            if (!empty($validated['specialization_ids']) && is_array($validated['specialization_ids'])) {
                // опционально: проверить что все специализации существуют
                $ids = array_values(array_unique(array_map('intval', $validated['specialization_ids'])));

                $existsCount = Specialization::query()->whereIn('id', $ids)->count();
                if ($existsCount !== count($ids)) {
                    return response()->json(['message' => 'Одна или несколько специализаций не найдены.'], 422);
                }

                $doctor->specializations()->sync($ids);
            }

            $ids = array_values(array_unique(array_map('intval', $validated['specialization_ids'] ?? [])));

            $specializations = [];
            if ($ids) {
                $specializations = Specialization::query()
                    ->whereIn('id', $ids)
                    ->get(['id', 'name'])
                    ->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])
                    ->values()
                    ->all();
            }

            $outbox->add(
                eventType: 'catalog.doctor.created',
                routingKey: 'catalog.doctor.created',
                payload: [
                    'clinic_id' => $clinic->id,
                    'doctor' => [
                        'first_name' => $doctor->first_name,
                        'last_name' => $doctor->last_name,
                        'middle_name' => $doctor->middle_name,
                        'experience_years' => $doctor->experience_years,
                        'specializations' => $specializations,
                        'is_active' => $doctor->is_active,
                    ],
                    'clinic_doctor' => [
                        'room' => $clinicDoctor->room,
                        'is_active' => $clinicDoctor->is_active,
                    ],
                ],
                meta: [
                    'user_id' => $userId,
                ],
                version: 1
            );



            return response()->json([
                'data' => $this->doctorPayload($clinic->id, $doctor->id),
            ], 201);
        });
    }

    public function show(Clinic $clinic, Doctor $doctor)
    {
        // проверка: доктор должен быть привязан к клинике
        $pivot = ClinicDoctor::query()
            ->where('clinic_id', $clinic->id)
            ->where('doctor_id', $doctor->id)
            ->first();

        if (!$pivot) {
            return response()->json(['message' => 'Доктор не найден в данной клинике.'], 404);
        }

        return response()->json([
            'data' => $this->doctorPayload($clinic->id, $doctor->id),
        ]);
    }

    public function update(Clinic $clinic, Doctor $doctor, DoctorUpdateRequest $request, Outbox $outbox)
    {

        $pivot = ClinicDoctor::query()
            ->where('clinic_id', $clinic->id)
            ->where('doctor_id', $doctor->id)
            ->first();

        if (!$pivot) {
            return response()->json(['message' => 'Доктор не найден в данной клинике.'], 404);
        }

        $validated = $request->validated();

        return DB::transaction(function () use ($clinic, $doctor, $pivot, $validated, $outbox) {

            $userId = (int) auth()->id();

            $doctor->fill(collect($validated)->only([
                'user_id','first_name','last_name','middle_name','description','experience_years','is_active'
            ])->toArray());
            $doctor->save();

            if (array_key_exists('room', $validated)) {
                $pivot->room = $validated['room'];
            }
            if (array_key_exists('clinic_is_active', $validated)) {
                $pivot->is_active = (bool) $validated['clinic_is_active'];
            }
            $pivot->save();

            $ids = array_values(array_unique(array_map('intval', $validated['specialization_ids'] ?? [])));

            $specializations = [];
            if ($ids) {
                $specializations = Specialization::query()
                    ->whereIn('id', $ids)
                    ->get(['id', 'name'])
                    ->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])
                    ->values()
                    ->all();
            }

            $outbox->add(
                eventType: 'catalog.doctor.updated',
                routingKey: 'catalog.doctor.updated',
                payload: [
                    'clinic_id' => $clinic->id,
                    'doctor' => [
                        'first_name' => $doctor->first_name,
                        'last_name' => $doctor->last_name,
                        'middle_name' => $doctor->middle_name,
                        'experience_years' => $doctor->experience_years,
                        'specializations' => $specializations,
                        'is_active' => $doctor->is_active,
                    ],
                    'clinic_doctor' => [
                        'room' => $pivot->room,
                        'is_active' => $pivot->is_active,
                    ],
                ],
                meta: [
                    'user_id' => $userId,
                ],
                version: 1
            );

            return response()->json([
                'data' => $this->doctorPayload($clinic->id, $doctor->id),
            ]);
        });
    }

    public function destroy(Clinic $clinic, Doctor $doctor, Outbox $outbox)
    {
        $userId = (int) auth()->id();

        $pivot = ClinicDoctor::query()
            ->where('clinic_id', $clinic->id)
            ->where('doctor_id', $doctor->id)
            ->first();

        if (!$pivot) {
            return response()->json(['message' => 'Доктор не найден в данной клинике.'], 404);
        }

        // деактивируем доктора В ЭТОЙ КЛИНИКЕ
        $pivot->is_active = false;
        $pivot->save();

        $outbox->add(
                eventType: 'catalog.doctor.deactivate',
                routingKey: 'catalog.doctor.deactivate',
                payload: [
                    'doctor' => [
                        'user_id' => $doctor->id,
                    ],
                    'clinic' => [
                        'name' => $clinic->name,
                        'slug' => $clinic->slug,
                    ],
                ],
                meta: [
                    'user_id' => $userId,
                ],
                version: 1
            );

        return response()->json(['success' => true]);
    }

    public function syncSpecializations(
        Clinic $clinic,
        Doctor $doctor,
        DoctorSpecializationsSyncRequest $request
    ) {
        $pivot = ClinicDoctor::query()
            ->where('clinic_id', $clinic->id)
            ->where('doctor_id', $doctor->id)
            ->exists();

        if (!$pivot) {
            return response()->json(['message' => 'Доктор не найден в данной клинике.'], 404);
        }

        $ids = array_values(array_unique(array_map('intval', $request->input('specialization_ids', []))));

        $existsCount = Specialization::query()->whereIn('id', $ids)->count();
        if ($existsCount !== count($ids)) {
            return response()->json(['message' => 'Одна или несколько специализаций не найдены.'], 422);
        }

        $doctor->specializations()->sync($ids);

        return response()->json([
            'data' => $this->doctorPayload($clinic->id, $doctor->id),
        ]);
    }

    private function doctorPayload(int $clinicId, int $doctorId): array
    {
        $doctor = Doctor::query()->with(['specializations'])->findOrFail($doctorId);

        $pivot = ClinicDoctor::query()
            ->where('clinic_id', $clinicId)
            ->where('doctor_id', $doctorId)
            ->first();

        return [
            'id' => $doctor->id,
            'user_id' => $doctor->user_id,
            'first_name' => $doctor->first_name,
            'last_name' => $doctor->last_name,
            'middle_name' => $doctor->middle_name,
            'description' => $doctor->description,
            'experience_years' => $doctor->experience_years,
            'is_active' => (bool) $doctor->is_active,
            'created_at' => $doctor->created_at,
            'updated_at' => $doctor->updated_at,

            'clinic' => [
                'clinic_id' => $clinicId,
                'room' => $pivot?->room,
                'is_active' => (bool) ($pivot?->is_active ?? false),
            ],

            'specializations' => $doctor->specializations->map(fn ($s) => [
                'id' => $s->id,
                'name' => $s->name,
            ])->values(),
        ];
    }
}
