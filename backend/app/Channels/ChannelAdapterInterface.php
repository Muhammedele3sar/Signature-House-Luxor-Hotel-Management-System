<?php

namespace App\Channels;

interface ChannelAdapterInterface
{
    public function getChannelName(): string;
    public function fetchExternalReservations(): array;
    public function pushAvailabilityUpdate(string $roomId, array $dateIntervals): bool;
    public function handleIncomingWebhook(array $payload): array;
}
