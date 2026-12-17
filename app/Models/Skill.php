<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Database\Factories\SkillFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;

#[Fillable([
    'user_id',
    'title',
])]
#[Hidden(['title_normalized'])]
class Skill extends Model
{
    /** @use HasFactory<SkillFactory> */
    use HasFactory;

    /**
     * Ключ сравнения названий: без пробелов по краям и без учёта регистра.
     */
    public static function normalizeTitle(string $title): string
    {
        return mb_strtolower(trim($title), 'UTF-8');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsToMany<Job, $this>
     */
    public function jobs(): BelongsToMany
    {
        return $this->belongsToMany(Job::class, 'job_skill');
    }

    /**
     * Название сохраняется без пробелов по краям, нормализованный ключ обновляется вместе с ним.
     *
     * @return Attribute<string, string>
     */
    protected function title(): Attribute
    {
        return Attribute::make(
            set: fn (string $value): array => [
                'title' => trim($value),
                'title_normalized' => self::normalizeTitle($value),
            ],
        );
    }

    /**
     * Добавить jobs_count: неудалённые вакансии владельца навыка.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withJobsCount(Builder $query): void
    {
        $query->withCount([
            'jobs' => fn (Builder $jobs): Builder => $jobs->whereColumn('job_listings.user_id', 'skills.user_id'),
        ]);
    }
}
