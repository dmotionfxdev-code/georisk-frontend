<?php

namespace App\DTOs;

use App\Enums\NotificationChannelType;
use Carbon\CarbonImmutable;
use Livewire\Wireable;

/** Mirrors georisk-platform's NotificationSubscriptionResponse (notification/interface/schemas.py). */
final readonly class NotificationSubscriptionDto implements Wireable
{
    /** @param  list<NotificationChannelType>  $channels */
    public function __construct(
        public string $id,
        public string $tenantId,
        public string $userId,
        public ?string $hazardType,
        public array $channels,
        public ?string $emailAddress,
        public ?string $phoneNumber,
        public bool $isActive,
        public CarbonImmutable $createdAt,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            tenantId: $data['tenant_id'],
            userId: $data['user_id'],
            hazardType: $data['hazard_type'],
            channels: array_map(fn (string $c) => NotificationChannelType::from($c), $data['channels']),
            emailAddress: $data['email_address'],
            phoneNumber: $data['phone_number'],
            isActive: $data['is_active'],
            createdAt: CarbonImmutable::parse($data['created_at']),
        );
    }

    public function toLivewire(): array
    {
        return [
            'id' => $this->id,
            'tenant_id' => $this->tenantId,
            'user_id' => $this->userId,
            'hazard_type' => $this->hazardType,
            'channels' => array_map(fn (NotificationChannelType $c) => $c->value, $this->channels),
            'email_address' => $this->emailAddress,
            'phone_number' => $this->phoneNumber,
            'is_active' => $this->isActive,
            'created_at' => $this->createdAt->toISOString(),
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }
}
