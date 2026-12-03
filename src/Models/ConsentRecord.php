<?php

declare(strict_types=1);

namespace Ruvelo\Consent\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One choice, stored when `consent.log.enabled` is on: proof of what a
 * visitor agreed to, under which policy version, and when.
 *
 * @property int $id
 * @property string $consent_id
 * @property string|null $user_id
 * @property string $version
 * @property list<string> $allowed
 * @property list<string> $denied
 * @property string|null $ip_address
 * @property Carbon $created_at
 */
class ConsentRecord extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    public function getTable(): string
    {
        $table = config('consent.log.table');

        return is_string($table) && $table !== '' ? $table : 'consent_records';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'allowed' => 'array',
            'denied' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
