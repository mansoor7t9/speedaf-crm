<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;

/** Enforce the current assignee on lists, aggregates, relations and route binding. */
trait ScopesSalesParcels
{
    protected static function bootScopesSalesParcels(): void
    {
        static::addGlobalScope('salesParcel', static function (Builder $query): void {
            // Resolve per query. Workers and tests may change users after model boot.
            $user = auth()->user();
            if (!$user?->isSalesExecutive() && !$user?->isSalesManager()) {
                return;
            }

            $model = $query->getModel();
            if ($model instanceof Order || $model instanceof Shipment) {
                $query->where($model->qualifyColumn('assigned_to'), $user->getKey());
                return;
            }

            // Direct child lookups (including tracking searches) must use the same
            // parent scope even when the caller hasn't loaded an Order first.
            if ($model instanceof ShipmentHistory) {
                $query->whereIn($model->qualifyColumn('shipment_id'), Shipment::select('id'));
            } else {
                $query->whereIn($model->qualifyColumn('order_id'), Order::select('id'));
            }
        });
    }
}
