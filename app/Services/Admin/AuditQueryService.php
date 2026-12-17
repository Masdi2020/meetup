<?php

namespace App\Services\Admin;

use App\Models\Audit;

class AuditQueryService
{
    /** @return array<string, mixed> */
    public function pageData(string $search, string $role): array
    {
        $audits = Audit::query()
            ->with(['user:id,name,username,role_id'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->whereLike('action', "%{$search}%")
                        ->orWhereLike('comment', "%{$search}%")
                        ->orWhereLike('entity_type', "%{$search}%")
                        ->orWhereHas('user', fn ($query) => $query
                            ->whereLike('name', "%{$search}%")
                            ->orWhereLike('username', "%{$search}%"));
                });
            })
            ->when(
                $role !== '',
                fn ($query) => $query->whereHas('user.assignedRole', fn ($query) => $query->where('code', $role))
            )
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        $today = now()->toDateString();

        return [
            'audits' => $audits,
            'stats' => [
                'total' => Audit::count(),
                'today' => Audit::whereDate('created_at', $today)->count(),
                'admin' => Audit::whereHas('user.assignedRole', fn ($query) => $query->whereIn('code', ['admin', 'super_admin']))->count(),
                'user' => Audit::whereHas('user.assignedRole', fn ($query) => $query->where('code', 'user'))->count(),
            ],
            'filters' => [
                'search' => $search,
                'role' => $role,
            ],
        ];
    }
}
