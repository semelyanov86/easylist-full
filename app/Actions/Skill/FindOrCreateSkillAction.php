<?php

declare(strict_types=1);

namespace App\Actions\Skill;

use App\Models\Skill;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final readonly class FindOrCreateSkillAction
{
    /**
     * Найти навык пользователя по названию без учёта регистра или создать его.
     *
     * Создание выполняется в savepoint (или в короткой транзакции вне внешней). Если конкурентный запрос
     * успел создать такой же навык, уникальный индекс (user_id, title_normalized) отклонит вставку,
     * и навык перечитывается блокирующим чтением: обычное чтение внутри REPEATABLE READ транзакции MySQL
     * не увидело бы строку, зафиксированную после начала транзакции.
     * Был ли навык создан, показывает $skill->wasRecentlyCreated.
     */
    public function execute(User $user, string $title): Skill
    {
        $title = trim($title);

        if ($title === '') {
            throw new InvalidArgumentException('Название навыка не может быть пустым.');
        }

        $normalized = Skill::normalizeTitle($title);

        $existing = $user->skills()
            ->where('title_normalized', $normalized)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        try {
            return DB::transaction(fn (): Skill => $user->skills()->create(['title' => $title]));
        } catch (UniqueConstraintViolationException $exception) {
            return $user->skills()
                ->where('title_normalized', $normalized)
                ->sharedLock()
                ->first() ?? throw $exception;
        }
    }
}
