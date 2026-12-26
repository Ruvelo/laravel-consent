<?php

declare(strict_types=1);

namespace Ruvelo\Consent\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One choice, stored when `consent.log.enabled` is on: proof of what a
 * visitor agreed to, under which policy version, and when. Kept for good
 * unless `consent.log.prune_after_days` is set and `model:prune` runs.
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
    use MassPrunable;

    public const UPDATED_AT = null;

    protected $guarded = [];

    public function getTable(): string
    {
        $table = config('consent.log.table');

        return is_string($table) && $table !== '' ? $table : 'consent_records';
    }

    /**
     * Records older than `consent.log.prune_after_days`. Nothing while
     * that's null (the default).
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        $days = config('consent.log.prune_after_days');

        if (! is_numeric($days) || (int) $days < 1) {
            return self::query()->whereRaw('1 = 0');
        }

        return self::query()->where('created_at', '<', Carbon::now()->subDays((int) $days));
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
