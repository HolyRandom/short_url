<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ClickFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Одно посещение короткой ссылки. Клики — это неизменяемые записи аудита, поэтому
 * отслеживается только `created_at` (без `updated_at`).
 *
 * @property int $id
 * @property int $short_link_id
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property Carbon|null $created_at
 */
class Click extends Model
{
    /** @use HasFactory<ClickFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * `short_link_id` устанавливается через связь `shortLink()`, а не из
     * пользовательского ввода.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ip_address',
        'user_agent',
    ];

    public function shortLink(): BelongsTo
    {
        return $this->belongsTo(ShortLink::class);
    }
}
