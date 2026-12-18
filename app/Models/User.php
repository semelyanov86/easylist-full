<?php

declare(strict_types=1);

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\JobsViewMode;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\PasskeyAuthenticatable;
use Laravel\Passport\AccessToken;
use Laravel\Passport\Token;
use Laravel\Sanctum\HasApiTokens;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;

#[Fillable([
    'name',
    'email',
    'password',
    'is_premium',
    'jobs_view_mode',
    'ticktick_token',
    'ticktick_list_id',
    'about_me',
])]
#[Hidden([
    'password',
    'two_factor_secret',
    'two_factor_recovery_codes',
    'remember_token',
    'ticktick_token',
])]
/**
 * Sanctum и Passport в одной модели: подключён только Sanctum-трейт HasApiTokens.
 *
 * Трейты HasApiTokens обоих пакетов несовместимы (свойство $accessToken, методы tokens(),
 * createToken(), tokenCan(), withAccessToken()), а REST API и страница «API-токены»
 * работают на Sanctum. Passport 13 не требует OAuthenticatable во время выполнения:
 * его guard вызывает только withAccessToken(), который есть и у Sanctum-трейта.
 * OAuth-токены Passport доступны через oauthAccessTokens() и currentOAuthToken().
 */
class User extends Authenticatable implements PasskeyUser
{
    use HasApiTokens;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use Notifiable;
    use PasskeyAuthenticatable;
    use TwoFactorAuthenticatable;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'jobs_view_mode' => 'table',
    ];

    /**
     * OAuth-токены Passport (доступы MCP-клиентов).
     *
     * @return HasMany<Token, $this>
     */
    public function oauthAccessTokens(): HasMany
    {
        return $this->hasMany(Token::class, 'user_id');
    }

    /**
     * OAuth-токен текущего запроса через guard api (Passport), если он есть.
     *
     * @return AccessToken<mixed>|null
     */
    public function currentOAuthToken(): ?AccessToken
    {
        /** @var object|null $token */
        $token = $this->accessToken;

        return $token instanceof AccessToken ? $token : null;
    }

    /**
     * @return HasMany<JobStatus, $this>
     */
    public function jobStatuses(): HasMany
    {
        return $this->hasMany(JobStatus::class);
    }

    /**
     * @return HasMany<JobCategory, $this>
     */
    public function jobCategories(): HasMany
    {
        return $this->hasMany(JobCategory::class);
    }

    /**
     * @return HasMany<Job, $this>
     */
    public function jobs(): HasMany
    {
        return $this->hasMany(Job::class);
    }

    /**
     * @return HasMany<Skill, $this>
     */
    public function skills(): HasMany
    {
        return $this->hasMany(Skill::class);
    }

    /**
     * @return HasMany<JobTask, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(JobTask::class);
    }

    /**
     * @return HasMany<Folder, $this>
     */
    public function folders(): HasMany
    {
        return $this->hasMany(Folder::class);
    }

    /**
     * @return HasMany<ShoppingList, $this>
     */
    public function shoppingLists(): HasMany
    {
        return $this->hasMany(ShoppingList::class);
    }

    /**
     * @return HasMany<ShoppingItem, $this>
     */
    public function shoppingItems(): HasMany
    {
        return $this->hasMany(ShoppingItem::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    #[\Override]
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_premium' => 'boolean',
            'two_factor_confirmed_at' => 'datetime',
            'jobs_view_mode' => JobsViewMode::class,
        ];
    }
}
