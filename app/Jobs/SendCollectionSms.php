<?php

namespace App\Jobs;

use App\Models\MilkCollection;
use App\Services\HostPinnacleSms;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use App\Models\SmsLog;

class SendCollectionSms implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 60;

    public function __construct(public int $collectionId) {}

   public function handle(HostPinnacleSms $sms): void
{
    $collection = MilkCollection::with(['farmer.route', 'collector', 'route'])
        ->find($this->collectionId);

    if (! $collection || ! $collection->farmer) {
        return;
    }

    $farmer  = $collection->farmer;
    $date    = $collection->collection_date;
    $routeId = $collection->route_id ?? $farmer->route_id;

    $context = [
        'collection_id' => $collection->id,
        'farmer_id'     => $farmer->farmer_id,
        'farmer_name'   => $farmer->name,
        'route_name'    => ($collection->route ?? $farmer->route)?->name,
    ];

    // Nothing retrying can fix: record it so the daily report shows it.
    if (! $farmer->phone || ! $routeId) {
        SmsLog::create($context + [
            'phone'    => (string) $farmer->phone,
            'message'  => '',
            'status'   => 'skipped',
            'response' => ! $farmer->phone ? 'No phone number' : 'No route',
        ]);
        return;
    }

    $rate        = $farmer->priceOn($routeId, $date);
    $earnedToday = $farmer->earningsBetween($date->copy(), $date->copy());
    $earnedMonth = $farmer->earningsBetween($date->copy()->startOfMonth(), $date->copy());

    $message = sprintf(
        "Dear %s, received %s L on %s @ KES %s/L. Today: KES %s. Month: KES %s.",
        $farmer->name,
        number_format((float) $collection->qty, 2),
        $date->format('d/m'),
        number_format($rate, 2),
        number_format($earnedToday, 2),
        number_format($earnedMonth, 2)
    );

    if (! $sms->send($farmer->phone, $message, $context)) {
        throw new \RuntimeException('SMS send failed');
    }
}}