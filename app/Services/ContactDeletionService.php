<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\DeletionBlockedException;
use App\Models\Customer;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Model;

class ContactDeletionService
{
    /**
     * @param  Supplier|Customer  $contact
     *
     * @throws DeletionBlockedException
     */
    public function delete(Model $contact): void
    {
        if ($contact->hasHistory()) {
            throw new DeletionBlockedException(
                $contact instanceof Supplier
                    ? "This supplier has deliveries on record, so it can't be deleted."
                    : "This customer has sales or utang payments on record, so they can't be deleted."
            );
        }

        $contact->delete();
    }
}
