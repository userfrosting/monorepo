<?php

declare(strict_types=1);

/*
 * UserFrosting Account Sprinkle (http://www.userfrosting.com)
 *
 * @link      https://github.com/userfrosting/sprinkle-account
 * @copyright Copyright (c) 2013-2024 Alexander Weissman & Louis Charette
 * @license   https://github.com/userfrosting/sprinkle-account/blob/master/LICENSE.md (MIT License)
 */

namespace UserFrosting\Sprinkle\Account\Database\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use UserFrosting\Config\Config;
use UserFrosting\Sprinkle\Account\Database\Models\Interfaces\UserInterface;
use UserFrosting\Sprinkle\Account\Database\Models\Interfaces\UserVerificationInterface;
use UserFrosting\Sprinkle\Core\Database\Models\Concerns\Prunable;
use UserFrosting\Sprinkle\Core\Database\Models\Interfaces\PrunableModelInterface;
use UserFrosting\Sprinkle\Core\Database\Models\Model;

/**
 * User Email Verification Model.
 * A self contained model for email based user verification.
 *
 * Represents a pending email verification for a new user account.
 *
 * @mixin \Illuminate\Database\Eloquent\Builder<UserVerification>
 */
class UserVerification extends Model implements PrunableModelInterface, UserVerificationInterface
{
    use Prunable;

    /**
     * @var string|null The name of the table for the current model.
     */
    protected $table = 'user_verifications';

    /**
     * @var string The algorithm used to hash the verification code.
     */
    protected string $algorithm = 'sha512';

    /**
     * @var array<int, string> The attributes that are mass assignable.
     */
    protected $fillable = [
        'code',
        'failed_attempts',
        'user_id',
        'expires_at',
        'completed_at',
    ];

    /**
     * @var string[] The attributes that should be cast.
     */
    // @phpstan-ignore-next-line
    protected $casts = [
        'user_id'         => 'integer',
        'failed_attempts' => 'integer',
    ];

    /**
     * {@inheritDoc}
     */
    public function prunable(): Builder
    {
        $query = $this->newQuery();
        $query->where('expires_at', '<', Carbon::now());

        return $query;
    }

    /**
     * {@inheritDoc}
     *
     * @return BelongsTo<UserInterface&\Illuminate\Database\Eloquent\Model, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(static::resolveModelClass(UserInterface::class), 'user_id');
    }

    /**
     * User Scope.
     *
     * @param Builder<*>    $query
     * @param UserInterface $user
     */
    protected function scopeForUser(Builder $query, UserInterface $user): void
    {
        $query->where('user_id', $user->id);
    }

    /**
     * Expired or locked verifications Scope.
     *
     * @param Builder<*> $query
     */
    protected function scopeExpired(Builder $query): void
    {
        $maxFailedAttempts = $this->getMaxFailedAttempts();

        $query->where('completed_at', null)
            ->where(function (Builder $query) use ($maxFailedAttempts): void {
                $query->where('expires_at', '<', Carbon::now())
                    ->orWhere('failed_attempts', '>=', $maxFailedAttempts);
            });
    }

    /**
     * Not expired or locked verifications Scope.
     *
     * @param Builder<*> $query
     */
    protected function scopeNotExpired(Builder $query): void
    {
        $maxFailedAttempts = $this->getMaxFailedAttempts();

        $query->where('completed_at', null)
            ->where('expires_at', '>=', Carbon::now())
            ->where('failed_attempts', '<', $maxFailedAttempts);
    }

    /**
     * {@inheritDoc}
     */
    public function storeCode(UserInterface $user, string $code, int $timeout): self
    {
        $record = new $this([
            'code'            => $code,
            'failed_attempts' => 0,
            'user_id'         => $user->id,
            'expires_at'      => Carbon::now()->addSeconds($timeout),
            'completed_at'    => null,
        ]);
        $record->save();

        return $record;
    }

    /**
     * {@inheritDoc}
     */
    public function validateCode(UserInterface $user, string|int $code): bool
    {
        // Match the user with the verification code in the database
        /** @var self|null */
        // @phpstan-ignore-next-line
        $verification = $this->forUser($user)->notExpired()->first();

        // If not match are found, return false
        if ($verification === null) {
            return false;
        }

        // Check if the code matches
        if ($verification->code === $this->hashCode($code)) {
            // Only allow one successful use, and don't accept a code after
            // the maximum number of failed attempts has been reached.
            // Use atomic update to ensure only one successful completion is recorded
            return $this->newQuery()
            ->whereKey($verification->getKey())
                // @phpstan-ignore-next-line method.notFound
                ->forUser($user)
                ->notExpired()
                ->update(['completed_at' => Carbon::now()]) === 1;
        }

        // Increment atomically so concurrent failures cannot exceed the
        // attempt limit and leave the verification usable.
        // Use Atomic increment to ensure concurrent failures are handled correctly.
        $this->newQuery()
        ->whereKey($verification->getKey())
            // @phpstan-ignore-next-line method.notFound
            ->forUser($user)
            ->notExpired()
            ->increment('failed_attempts');

        return false;
    }

    /**
     * Get the configured maximum failed attempts for a verification code.
     */
    protected function getMaxFailedAttempts(): int
    {
        $config = static::$ci?->get(Config::class);
        $maxFailedAttempts = $config instanceof Config
            ? $config->getInt('otp.max_failed_attempts', 5)
            : 5;

        return max(1, $maxFailedAttempts);
    }

    /**
     * Code column mutator.
     * Hash the code before saving it to the database.
     *
     * @return Attribute
     */
    protected function code(): Attribute
    {
        return Attribute::make(
            set: fn (string $value) => $this->hashCode($value),
        );
    }

    /**
     * Helper method to remove any expired, unused verifications.
     */
    public function clearExpired(): void
    {
        $this->expired()->delete();
    }

    /**
     * Hash the verification code using the specified algorithm.
     *
     * @param string|int $code
     *
     * @return string
     */
    protected function hashCode(string|int $code): string
    {
        return hash($this->algorithm, (string) $code);
    }
}
