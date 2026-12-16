<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProcessingJob extends Model
{
    public const ACTIVE = ['PENDING', 'STARTED', 'RETRY', 'RECEIVED'];

    public const TERMINAL = ['SUCCESS', 'FAILURE', 'REVOKED', 'EXPIRED'];

    public const LABELS = [
        'PENDING' => 'Queued',
        'RECEIVED' => 'Received',
        'STARTED' => 'Running',
        'RETRY' => 'Retrying',
        'SUCCESS' => 'Completed',
        'FAILURE' => 'Failed',
        'REVOKED' => 'Cancelled',
        'EXPIRED' => 'Status expired',
    ];

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['id', 'operation', 'tool_name', 'input_count', 'input_bytes', 'status', 'user_id', 'show_in_customer_history'];

    protected function casts(): array
    {
        return [
            'input_count' => 'integer',
            'input_bytes' => 'integer',
            'finished_at' => 'datetime',
            'show_in_customer_history' => 'boolean',
            'processing_ms' => 'integer',
            'queue_wait_ms' => 'integer',
        ];
    }

    public static function recordStatus(string $id, string $status, array $timing = []): void
    {
        $active = in_array($status, self::ACTIVE, true);
        $terminal = in_array($status, self::TERMINAL, true);
        if (! $active && ! $terminal) {
            return;
        }

        $updates = $status === 'PENDING' ? [] : ['status' => $status];
        if ($terminal) {
            $updates['finished_at'] = now();
        }
        $updates['updated_at'] = now();

        self::query()->whereKey($id)->whereIn('status', self::ACTIVE)->update($updates);

        if (in_array($status, ['SUCCESS', 'FAILURE'], true)
            && is_int($timing['processing_ms'] ?? null) && $timing['processing_ms'] >= 0
            && is_int($timing['queue_wait_ms'] ?? null) && $timing['queue_wait_ms'] >= 0) {
            self::query()->whereKey($id)->whereIn('status', ['SUCCESS', 'FAILURE'])->whereNull('processing_ms')
                ->update(['processing_ms' => $timing['processing_ms'], 'queue_wait_ms' => $timing['queue_wait_ms']]);
        }
    }
}
