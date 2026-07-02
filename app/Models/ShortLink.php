<?php

declare(strict_types=1);

namespace App\Models;

use App\Actions\ShortLinks\CreateShortLink;
use Database\Factories\ShortLinkFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 * @property string $code
 * @property string $original_url
 */
class ShortLink extends Model
{
    /** @use HasFactory<ShortLinkFactory> */
    use HasFactory;

    /**
     * Атрибуты, доступные для массового присвоения. `user_id` намеренно
     * исключён, чтобы владельца можно было задать только через связь `user()`
     * (см. {@see CreateShortLink}), но никогда из пользовательского ввода.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'original_url',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function clicks(): HasMany
    {
        return $this->hasMany(Click::class);
    }

    /**
     * Ограничивает запрос ссылками, принадлежащими указанному пользователю.
     *
     * @param  Builder<ShortLink>  $query
     * @return Builder<ShortLink>
     */
    public function scopeOwnedBy(Builder $query, User $user): Builder
    {
        return $query->where('user_id', $user->getKey());
    }

    /**
     * Абсолютный короткий URL для этой ссылки (например, https://host/abc123).
     */
    public function shortUrl(): string
    {
        return url($this->code);
    }
}
