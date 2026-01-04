<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ClinicRoleStoreRequest;
use App\Models\Clinic;
use App\Models\ClinicUserRole;
use App\Services\Outbox\Outbox;
use Illuminate\Http\Request;

class ClinicRoleController extends Controller
{
    public function index(Clinic $clinic, Request $request)
    {
        $q = ClinicUserRole::query()
            ->where('clinic_id', $clinic->id);

        if ($request->filled('is_active')) {
            $q->where('is_active', filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN));
        }

        if ($request->filled('user_id')) {
            $q->where('user_id', (int) $request->query('user_id'));
        }

        if ($request->filled('role')) {
            $q->where('role', (string) $request->query('role'));
        }

        return response()->json([
            'data' => $q->orderBy('id', 'desc')->paginate(50),
        ]);
    }

    public function store(Clinic $clinic, ClinicRoleStoreRequest $request, Outbox $outbox)
    {
        $userId = (int) $request->input('user_id');
        $role   = (string) $request->input('role');
        $active = $request->boolean('is_active', true);

        // upsert: если запись есть — включаем/обновляем
        $record = ClinicUserRole::query()->updateOrCreate(
            [
                'clinic_id' => $clinic->id,
                'user_id' => $userId,
                'role' => $role,
            ],
            [
                'is_active' => $active,
            ]
        );

        $outbox->add(
                eventType: 'catalog.role.assigned',
                routingKey: 'catalog.role.assigned',
                payload: [
                    'clinic_id' => $record->clinic_id,
                    'user_id' => $record->user_id,
                    'role' => $record->role,
                    'is_active' => $record->is_active,
                ],
                meta: [
                    'user_id' => $userId,
                ],
                version: 1
            );

        return response()->json([
            'data' => $record->fresh(),
        ], 201);
    }

    public function destroy(Clinic $clinic, ClinicUserRole $role, Outbox $outbox)
    {

        $userId = (int) auth()->id();

        // защита: роль должна принадлежать клинике из маршрута
        if ((int) $role->clinic_id !== (int) $clinic->id) {
            return response()->json([
                'message' => 'Роль не принадлежит указанной клинике.',
            ], 404);
        }

        // мягкое отключение
        $role->is_active = false;
        $role->save();

        $outbox->add(
                eventType: 'catalog.role.revoked',
                routingKey: 'catalog.role.revoked',
                payload: [
                    'clinic_id' => $role->clinic_id,
                    'user_id' => $role->user_id,
                    'role' => $role->role,
                    'is_active' => $role->is_active,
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
