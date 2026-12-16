<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RevenueReport
{
    public static function rows(): Collection
    {
        $partners = DB::table('revenue_entries')->select('channel', 'currency', 'state')
            ->selectRaw('SUM(amount_minor) AS amount')
            ->groupBy('channel', 'currency', 'state')->get();
        $invoices = DB::table('api_invoices')->whereIn('state', ['draft', 'issued'])
            ->selectRaw("'api' AS channel, currency, CASE WHEN state = 'draft' THEN 'estimated' ELSE 'confirmed' END AS state, SUM(amount_minor) AS amount")
            ->groupBy('currency', 'state')->get();
        $payments = DB::table('api_payments')->join('api_invoices', 'api_invoices.id', '=', 'api_payments.api_invoice_id')
            ->selectRaw("'api' AS channel, api_invoices.currency, 'received' AS state, SUM(api_payments.amount_minor) AS amount")
            ->groupBy('api_invoices.currency')->get();

        return $partners->concat($invoices)->concat($payments)
            ->groupBy(fn ($row) => $row->channel.'-'.$row->currency)
            ->map(function (Collection $rows): array {
                $first = $rows->first();

                return [
                    'channel' => $first->channel,
                    'currency' => $first->currency,
                    'estimated' => $rows->where('state', 'estimated')->sum('amount'),
                    'confirmed' => $rows->where('state', 'confirmed')->sum('amount'),
                    'received' => $rows->where('state', 'received')->sum('amount'),
                ];
            })->values();
    }
}
