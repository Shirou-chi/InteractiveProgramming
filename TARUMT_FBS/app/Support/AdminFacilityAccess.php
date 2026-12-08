<?php

namespace App\Support;

use App\Models\Admin;
use Illuminate\Database\Eloquent\Builder;

class AdminFacilityAccess
{
    public static function ids(): ?array
    {
        $admin = Admin::current();
        abort_unless($admin, 403);

        return $admin->isSuperAdmin() ? null : $admin->facilities()->pluck('facilities.id')->map(fn ($id) => (int) $id)->all();
    }

    public static function authorize(int $facilityId): void
    {
        $ids = self::ids();
        abort_if($ids !== null && ! in_array($facilityId, $ids, true), 403);
    }

    public static function scope(Builder $query, string $column = 'facility_id'): Builder
    {
        $ids = self::ids();

        return $ids === null ? $query : $query->whereIn($column, $ids);
    }

    public static function scopeThroughUnit(Builder $query): Builder
    {
        $ids = self::ids();

        return $ids === null ? $query : $query->whereHas('unit', fn (Builder $units) => $units->whereIn('facility_id', $ids));
    }
}
