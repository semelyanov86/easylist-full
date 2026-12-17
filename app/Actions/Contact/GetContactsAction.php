<?php

declare(strict_types=1);

namespace App\Actions\Contact;

use App\Data\ContactData;
use App\Models\Job;

final readonly class GetContactsAction
{
    /**
     * @return list<ContactData>
     */
    public function execute(Job $job): array
    {
        $contacts = $job->contacts()
            ->latest()
            ->get();

        return array_values($contacts->map(ContactData::fromModel(...))->all());
    }
}
