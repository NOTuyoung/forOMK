<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ClinicStoreRequest;
use App\Http\Requests\ClinicUpdateRequest;
use App\Models\Clinic;
use Illuminate\Http\Request;
use App\Services\Outbox\Outbox;

class ClinicController extends Controller
{
    public function index(Request $request)
    {
        $q = Clinic::query();

        if ($request->filled('is_active')) {
            $q->where('is_active', filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $q->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        return response()->json([
            'data' => $q->orderBy('id', 'desc')->paginate(20),
        ]);
    }

    public function store(ClinicStoreRequest $request, Outbox $outbox)
    {
        $userId = (int) auth()->id();   

        $clinic = Clinic::create([
            'name' => $request->string('name'),
            'slug' => $request->string('slug'),
            'timezone' => $request->input('timezone', 'UTC'),
            'phone' => $request->input(key: 'phone'),
            'email' => $request->input('email'),
            'address' => $request->input('address'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        // ВАЖНО: можно сразу назначить создателя clinic_admin в этой клинике
        // (если хочешь — сделаем в следующем шаге endpoint на роли)
        // $clinic->userRoles()->create([
        //     'user_id' => auth()->id(),
        //     'role' => 'clinic_admin',
        //     'is_active' => true,
        // ]);

        $outbox->add(
            eventType: 'catalog.clinic.created',
            routingKey: 'catalog.clinic.created',
            payload: [
                'name' => $clinic->name,
                'slug' => $clinic->slug,
                'phone' => $clinic->phone,
                'email' => $clinic->email,
                'address' => $clinic->address,
                'is_active' => $clinic->is_active,
            ],
            meta: [
                'user_id' => $userId,
            ],
            version: 1
        );


        return response()->json([
            'data' => $clinic,
        ], 201);
    }

    public function show(Clinic $clinic)
    {
        return response()->json([
            'data' => $clinic,
        ]);
    }

    public function update(ClinicUpdateRequest $request, Clinic $clinic, Outbox $outbox)
    {

        $userId = (int) auth()->id();

        $clinic->fill($request->validated());
        $clinic->save();

        $outbox->add(
                eventType: 'catalog.clinic.updated',
                routingKey: 'catalog.clinic.updated',
                payload: [
                    'clinic_id' => $clinic->id,
                    'clinic' => [
                        'name' => $clinic->name,
                        'slug' => $clinic->slug,
                        'timezone' => $clinic->timezone,
                        'phone' => $clinic->phone,
                        'email' => $clinic->email,
                        'address' => $clinic->address,
                        'is_active' => $clinic->is_active,
                    ],
                ],
                meta: [
                    'user_id' => $userId,
                ],
                version: 1
            );

        return response()->json([
            'data' => $clinic->fresh(),
        ]);
    }

    public function destroy(Clinic $clinic, Outbox $outbox)
    {

        $userId = (int) auth()->id();


        // Лучше не удалять физически, а деактивировать
        $clinic->is_active = false;
        $clinic->save();

        $outbox->add(
                eventType: 'catalog.clinic.deactivate',
                routingKey: 'catalog.clinic.deactivate',
                payload: [
                    'clinic_id' => $clinic->id,
                    'clinic' => [
                        'is_active' => $clinic->is_active,
                    ],
                ],
                meta: [
                    'user_id' => $userId,
                ],
                version: 1
            );

        return response()->json([
            'success' => true,
        ]);
    }
}
