<?php

namespace App\Models;

use Database\Factories\ExecutionHistoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ExecutionHistory extends Model
{
    /** @use HasFactory<ExecutionHistoryFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'share_token',
        'code',
        'stdout',
        'stderr',
        'exit_code',
        'duration_ms',
        'timed_out',
        'php_version',
    ];

    protected static function booted(): void
    {
        static::creating(function (ExecutionHistory $history): void {
            if (empty($history->share_token)) {
                $history->share_token = (string) Str::uuid();
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'exit_code' => 'integer',
            'duration_ms' => 'integer',
            'timed_out' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
