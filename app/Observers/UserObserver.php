<?php

namespace App\Observers;

use App\Models\Permission;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
class UserObserver
{
    public function updating(User $user): void
    {
        // Si el formulario de Admin envía el checkbox, lo forzamos en el modelo
        if (request()->has('trusted_seller')) {
            $incoming = request()->boolean('trusted_seller'); // true/false según el checkbox
            $user->setAttribute('trusted_seller', $incoming);
        }

        // Si cambió el valor (ya sea por request o manual), auditamos
        if ($user->isDirty('trusted_seller')) {
            if ((bool)$user->trusted_seller) {
                $user->trusted_at = now();
                $user->trusted_by = Auth::id();
            } else {
                $user->trusted_at = null;
                $user->trusted_by = null;
            }
        }
        if ($user->isDirty('is_admin')) {
            $staffPermissions = Permission::query()
                ->whereIn('name', Permission::getStaffPermissions())
                ->get();

            if ((bool) $user->is_admin) {
                foreach ($staffPermissions as $permission) {
                    if (! $user->hasPermissionTo($permission)) {
                        $user->givePermissionTo($permission);
                    }
                }

                $requestedPermissionValues = $this->requestedPermissionIdentifiers();

                if ($requestedPermissionValues->isNotEmpty()) {
                    $requestedPermissionIds = $requestedPermissionValues
                        ->filter(static fn ($value) => is_numeric($value))
                        ->map(static fn ($value) => (int) $value)
                        ->unique()
                        ->values();

                    $requestedPermissionNames = $requestedPermissionValues
                        ->filter(static fn ($value) => ! is_numeric($value))
                        ->map(static fn ($value) => (string) $value)
                        ->unique()
                        ->values();

                    if ($requestedPermissionIds->isNotEmpty() || $requestedPermissionNames->isNotEmpty()) {
                        $requestedPermissions = Permission::query()
                            ->when($requestedPermissionIds->isNotEmpty(), static function (Builder $query) use ($requestedPermissionIds) {
                                $query->whereIn('id', $requestedPermissionIds);
                            })
                            ->when($requestedPermissionNames->isNotEmpty(), static function (Builder $query) use ($requestedPermissionNames) {
                                $query->orWhereIn('name', $requestedPermissionNames);
                            })
                            ->get();

                        foreach ($requestedPermissions as $permission) {
                            if (! $user->hasPermissionTo($permission)) {
                                $user->givePermissionTo($permission);
                            }
                        }
                    }
                }
            } else {
                foreach ($staffPermissions as $permission) {
                    $hasPermissionThroughRole = $user->roles()
                        ->whereHas('permissions', static function (Builder $query) use ($permission) {
                            $query->whereKey($permission->getKey());
                        })
                        ->exists();

                    if ($user->hasDirectPermission($permission) && ! $hasPermissionThroughRole) {
                        $user->revokePermissionTo($permission);
                    }
                }
            }
        }
    }

    private function requestedPermissionIdentifiers(): Collection
    {
        return collect(request()->input('permissions', []))
            ->flatten()
            ->filter(static function ($value) {
                if (is_array($value)) {
                    return false;
                }

                if ($value === null) {
                    return false;
                }

                $stringValue = is_string($value) ? trim($value) : $value;

                return $stringValue !== '';
            })
            ->values();
    }
}
