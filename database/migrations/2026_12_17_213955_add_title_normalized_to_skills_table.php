<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Нормализованное название навыка для уникальности без учёта регистра.
 *
 * Колонка добавляется сразу как NOT NULL с пустым значением по умолчанию: изменение колонки через change()
 * на SQLite пересоздаёт таблицу, а внутри транзакции миграции это каскадно удалило бы связи job_skill.
 * Дубли, отличающиеся только регистром или пробелами по краям, объединяются в навык с минимальным id.
 * Откат удаляет колонку и индекс, но объединённые навыки не восстанавливает.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('skills', function (Blueprint $table): void {
            $table->string('title_normalized')->default('')->after('title');
        });

        $this->fillNormalizedTitles();
        $this->mergeDuplicates();

        Schema::table('skills', function (Blueprint $table): void {
            $table->unique(['user_id', 'title_normalized']);
        });
    }

    public function down(): void
    {
        Schema::table('skills', function (Blueprint $table): void {
            $table->dropUnique(['user_id', 'title_normalized']);
            $table->dropColumn('title_normalized');
        });
    }

    /**
     * Заполнить нормализованные названия (формула зафиксирована здесь, а не берётся из модели).
     */
    private function fillNormalizedTitles(): void
    {
        DB::table('skills')
            ->select(['id', 'title'])
            ->orderBy('id')
            ->chunkById(500, function ($skills): void {
                foreach ($skills as $skill) {
                    /** @var object{id: int, title: string} $skill */
                    DB::table('skills')
                        ->where('id', $skill->id)
                        ->update(['title_normalized' => mb_strtolower(trim($skill->title), 'UTF-8')]);
                }
            });
    }

    /**
     * Объединить навыки пользователя с одинаковым нормализованным названием.
     *
     * Группировка выполняется в БД, чтобы совпадать со сравнением строк будущего уникального индекса.
     */
    private function mergeDuplicates(): void
    {
        $groups = DB::table('skills')
            ->select(['user_id', 'title_normalized'])
            ->groupBy('user_id', 'title_normalized')
            ->havingRaw('count(*) > 1')
            ->get();

        foreach ($groups as $group) {
            /** @var object{user_id: int, title_normalized: string} $group */
            /** @var list<int> $skillIds */
            $skillIds = DB::table('skills')
                ->where('user_id', $group->user_id)
                ->where('title_normalized', $group->title_normalized)
                ->orderBy('id')
                ->pluck('id')
                ->map(static fn (int|string $id): int => (int) $id)
                ->all();

            $keeperId = array_shift($skillIds);

            if ($keeperId === null) {
                continue;
            }

            foreach ($skillIds as $duplicateId) {
                $this->moveJobLinks($duplicateId, $keeperId);
            }

            DB::table('skills')->whereIn('id', $skillIds)->delete();
        }
    }

    /**
     * Перенести связи с вакансиями от дубля к оставляемому навыку без повторных пар.
     */
    private function moveJobLinks(int $duplicateId, int $keeperId): void
    {
        $keeperJobIds = DB::table('job_skill')
            ->where('skill_id', $keeperId)
            ->pluck('job_id')
            ->all();

        DB::table('job_skill')
            ->where('skill_id', $duplicateId)
            ->whereIn('job_id', $keeperJobIds)
            ->delete();

        DB::table('job_skill')
            ->where('skill_id', $duplicateId)
            ->update(['skill_id' => $keeperId]);
    }
};
