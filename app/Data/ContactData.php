<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Contact;
use Spatie\LaravelData\Data;

final class ContactData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly int $user_id,
        public readonly string $first_name,
        public readonly string $last_name,
        public readonly ?string $position,
        public readonly ?string $city,
        public readonly ?string $email,
        public readonly ?string $phone,
        public readonly ?string $description,
        public readonly ?string $linkedin_url,
        public readonly ?string $facebook_url,
        public readonly ?string $whatsapp_url,
        public readonly string $created_at,
    ) {}

    public static function fromModel(Contact $contact): self
    {
        return new self(
            id: $contact->id,
            user_id: $contact->user_id,
            first_name: $contact->first_name,
            last_name: $contact->last_name,
            position: $contact->position,
            city: $contact->city,
            email: $contact->email,
            phone: $contact->phone,
            description: $contact->description,
            linkedin_url: $contact->linkedin_url,
            facebook_url: $contact->facebook_url,
            whatsapp_url: $contact->whatsapp_url,
            created_at: $contact->created_at?->toISOString() ?? '',
        );
    }
}
