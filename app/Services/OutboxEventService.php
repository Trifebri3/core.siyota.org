<?php

namespace App\Services;

use App\Models\IntegrationEvent;

class OutboxEventService
{
    public function record(
        string $eventName,
        string $aggregateId,
        array $payload,
        string $sourceApplication = 'core',
        string $schemaVersion = '1.0',
    ): IntegrationEvent {
        return IntegrationEvent::create([
            'event_name' => $eventName,
            'source_application' => $sourceApplication,
            'aggregate_id' => $aggregateId,
            'schema_version' => $schemaVersion,
            'payload' => $payload,
            'status' => 'pending',
            'occurred_at' => now(),
        ]);
    }
}
