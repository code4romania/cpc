<?php

namespace App\Models;

use Database\Factories\OrganizationLocationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One place where an organization can be reached, with its own phone numbers and email addresses.
 */
#[Fillable([
    'organization_id',
    'name',
    'address',
    'phones',
    'emails',
    'sort_order',
])]
class OrganizationLocation extends Model
{
    /** @use HasFactory<OrganizationLocationFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'phones' => 'array',
            'emails' => 'array',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
