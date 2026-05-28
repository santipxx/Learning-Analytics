<?php

namespace App\Services;

use App\Models\AcademicEvent;
use App\Models\OutboxEvent;
use Illuminate\Support\Facades\Http;
use Throwable;

class TelemetryPublisher
{
    public function publish(AcademicEvent $event): array
    {
        $destination = rtrim((string) env('TELEMETRY_SERVICE_URL', ''), '/');

        if ($destination === '') {
            $this->storeOutbox($event, $destination, 'TELEMETRY_SERVICE_URL no configurada.');

            return ['status' => 'pending', 'reason' => 'telemetry_url_missing'];
        }

        try {
            $response = Http::timeout(3)->post($destination.'/api/telemetry/events', $event->toTelemetryPayload());

            if ($response->successful()) {
                OutboxEvent::create([
                    'academic_event_id' => $event->id,
                    'destination' => $destination,
                    'status' => 'delivered',
                    'attempts' => 1,
                    'delivered_at' => now(),
                ]);

                return ['status' => 'delivered', 'http_status' => $response->status()];
            }

            $this->storeOutbox($event, $destination, 'HTTP '.$response->status().': '.$response->body());

            return ['status' => 'pending', 'http_status' => $response->status()];
        } catch (Throwable $exception) {
            $this->storeOutbox($event, $destination, $exception->getMessage());

            return ['status' => 'pending', 'reason' => 'publish_exception'];
        }
    }

    public function replayPending(): array
    {
        $results = [];

        OutboxEvent::where('status', 'pending')
            ->with('academicEvent')
            ->latest()
            ->limit(50)
            ->get()
            ->each(function (OutboxEvent $outbox) use (&$results): void {
                $delivery = $this->publish($outbox->academicEvent);
                $outbox->update([
                    'attempts' => $outbox->attempts + 1,
                    'status' => $delivery['status'] === 'delivered' ? 'replayed' : 'pending',
                    'delivered_at' => $delivery['status'] === 'delivered' ? now() : null,
                ]);

                $results[] = [
                    'outbox_id' => $outbox->id,
                    'event_uuid' => $outbox->academicEvent->event_uuid,
                    'delivery' => $delivery,
                ];
            });

        return $results;
    }

    private function storeOutbox(AcademicEvent $event, string $destination, string $error): void
    {
        OutboxEvent::create([
            'academic_event_id' => $event->id,
            'destination' => $destination,
            'status' => 'pending',
            'attempts' => 1,
            'last_error' => $error,
        ]);
    }
}
