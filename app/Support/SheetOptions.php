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
        $key = 'sheet-options:v1:'.hash('sha256', serialize($scope));
        try {
            CacheTables::ensure();
            $cached = Cache::get($key);
            if (is_array($cached)) return $cached;
        } catch (\Throwable $e) {
            return $load();
        }
        $data = $load();
        try {
            Cache::put($key, $data, 30);
        } catch (\Throwable $e) {
            // A cache outage should not prevent a search.
        }
        return $data;
    }
}
