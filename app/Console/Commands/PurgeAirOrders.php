<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoicePayment;
use App\Models\Order;
use App\Models\OrderHistory;
use App\Models\OrderItem;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * One-off clean-up: delete ALL air orders except the ones named in --keep.
 * Dry run unless --force is given. Invoices made by the sheet sync ([sheet-sync] in notes) go with
 * their orders; orders whose invoice was made by hand are skipped unless --with-invoiced is given.
 */
class PurgeAirOrders extends Command
{
    protected $signature = 'orders:purge-air {--keep=* : Tracking number(s) (e.g. PK20262591) or order id(s) to keep} {--force : Really delete} {--with-invoiced : Also delete orders that belong to an invoice}';
    protected $description = 'Delete all air orders except the ones passed with --keep (dry run unless --force)';

    public function handle(): int
    {
        $keep = array_filter(array_map('trim', (array) $this->option('keep')));
        if (!$keep) {
            $this->error('--keep zaroori hai (e.g. --keep=PK20262591), warna sab ud jata.');
            return self::FAILURE;
        }

        $q = Order::where('shipment_type', 'air')
            ->where(function ($w) use ($keep) {
                $w->whereNotIn('speedaf_tracking_number', $keep)->orWhereNull('speedaf_tracking_number');
            })
            ->whereNotIn('id', array_filter($keep, 'is_numeric') ?: [0]);

        $kept = Order::where('shipment_type', 'air')->whereNotIn('id', (clone $q)->select('id'))->pluck('id')->all();
        $handInv = Invoice::whereIn('id', (clone $q)->whereNotNull('invoice_id')->select('invoice_id'))
            ->where(fn ($w) => $w->whereNull('notes')->orWhere('notes', 'not like', '%[sheet-sync]%'))->pluck('id')->all();
        $invoiced = count($handInv);
        if (!$this->option('with-invoiced') && $handInv) {
            $q->where(fn ($w) => $w->whereNull('invoice_id')->orWhereNotIn('invoice_id', $handInv));
        }
        $ids = $q->pluck('id')->all();
        $invIds = Order::whereIn('id', $ids)->whereNotNull('invoice_id')->pluck('invoice_id')->unique()->all();

        $this->info(count($ids) . ' air orders delete honge, ' . count($invIds) . ' invoices ke saath. Rakhe jaane wale air orders (id): ' . implode(', ', $kept));
        if ($invoiced) {
            $this->warn($invoiced . ' orders invoice se jude hain' . ($this->option('with-invoiced') ? ' (ye bhi udenge).' : ' — chhor diye (--with-invoiced se udenge).'));
        }
        if (!$this->option('force')) {
            $this->comment('DRY RUN — kuch delete nahi hua. Asli delete ke liye --force lagayein.');
            return self::SUCCESS;
        }

        DB::transaction(function () use ($ids, $invIds) {
            foreach (array_chunk($ids, 500) as $chunk) {
                OrderItem::whereIn('order_id', $chunk)->delete();
                OrderHistory::whereIn('order_id', $chunk)->delete();
                DB::table('orders')->whereIn('id', $chunk)->delete();
            }
            foreach (array_chunk($invIds, 500) as $chunk) {
                InvoiceItem::whereIn('invoice_id', $chunk)->delete();
                InvoicePayment::whereIn('invoice_id', $chunk)->delete();
                DB::table('invoices')->whereIn('id', $chunk)->delete();
            }
        });
        $this->info(count($ids) . ' air orders delete ho gaye.');
        return self::SUCCESS;
    }
}
