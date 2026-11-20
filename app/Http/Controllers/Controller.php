<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Model;

abstract class Controller
{
    /**
     * Record-level access check that mirrors the scoping every listing page already
     * applies (branch isolation + sales users only see their own records).
     *
     * Without this, anyone logged in could open/edit/delete any order, invoice or
     * customer of any branch just by changing the id in the URL.
     *
     * - HQ, Finance dept and Customer Service dept users work across all branches.
     * - Everyone else may only touch records of their own branch. Legacy rows with no
     *   branch_id are allowed so old data never becomes unreachable.
     * - Sales users may only touch records they created or are assigned to.
     */
    protected function authorizeRecord(?Model $record, bool $salesOwnOnly = true): void
    {
        $user = auth()->user();
        if (!$user || !$record) {
            return;
        }
        if ($user->seesAllBranches() || $user->isCustomerServiceDept()) {
            return;
        }

        $branchId = $record->getAttribute('branch_id');
        if ($branchId !== null && (int) $branchId !== (int) $user->branch_id) {
            abort(403, 'This record belongs to another branch.');
        }

        if ($salesOwnOnly && $user->isSales()) {
            $owners = array_filter([
                $record->getAttribute('created_by'),
                $record->getAttribute('assigned_to'),
            ], fn ($v) => $v !== null);

            if ($owners && !in_array((int) $user->id, array_map('intval', $owners), true)) {
                abort(403, 'You can only access your own records.');
            }
        }
    }
}
