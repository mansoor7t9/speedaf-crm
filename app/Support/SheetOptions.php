<?php
namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Cache;

final class SheetOptions
{
    // Never cache rows, financial totals or assignment-restricted options.
    public static function remember(User $user, string $sheet, \Closure $load): array
    {
        if (!$user->getKey() || !$user->canViewAllData() || $user->isSales() ||
            $user->isSalesManager() || $user->isSalesExecutive()) {
            return $load();
        }
        $scope = [$sheet, $user->getKey(), $user->role, $user->branch_id,
            $user->sales_visibility, $user->seesAllBranches()];
        $key = 'sheet-options:v2:'.hash('sha256', serialize($scope));
        try {
            CacheTables::ensure();
            $cached = Cache::get($key);
            if (is_array($cached)) {
                if ($sheet === 'air') {
                    [$companies, $cities, $staff] = $cached;
                    return [
                        ['companies' => collect($companies), 'cities' => collect($cities)],
                        collect($staff)->map(static fn (array $row) => (object) $row),
                    ];
                }
                if ($sheet === 'sea') {
                    return [collect($cached[0]), collect($cached[1])];
                }
            }
        } catch (\Throwable $e) {
            return $load();
        }
        $data = $load();
        try {
            // The cache disallows PHP classes. Store only plain dropdown values.
            if ($sheet === 'air') {
                [$options, $staff] = $data;
                Cache::put($key, [
                    $options['companies']->all(),
                    $options['cities']->all(),
                    $staff->map(static fn ($user) => [
                        'id' => $user->id, 'name' => $user->name,
                    ])->all(),
                ], 30);
            } elseif ($sheet === 'sea') {
                Cache::put($key, [$data[0]->all(), $data[1]->all()], 30);
            }
        } catch (\Throwable $e) {
            // A cache outage should not prevent a search.
        }
        return $data;
    }
}
