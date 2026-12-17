<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Contact;
use App\Models\Job;
use App\Models\JobComment;
use App\Models\JobDocument;
use App\Models\JobTask;
use Spatie\LaravelData\Data;

final class JobShowData extends Data
{
    /**
     * @param  list<SkillData>  $skills
     * @param  list<JobCommentData>  $comments
     * @param  list<JobDocumentData>  $documents
     * @param  list<ActivityTimelineItemData>  $activities
     * @param  list<ContactData>  $contacts
     * @param  list<JobTaskData>  $tasks
     */
    public function __construct(
        public readonly int $id,
        public readonly ?string $uuid,
        public readonly string $title,
        public readonly string $company_name,
        public readonly ?string $description,
        public readonly ?string $job_url,
        public readonly ?string $resume_version_url,
        public readonly ?string $location_city,
        public readonly ?int $salary,
        public readonly bool $is_favorite,
        public readonly int $job_status_id,
        public readonly int $job_category_id,
        public readonly string $created_at,
        public readonly string $updated_at,
        public readonly JobStatusData $status,
        public readonly JobCategoryData $category,
        public readonly array $skills = [],
        public readonly array $comments = [],
        public readonly array $documents = [],
        public readonly array $activities = [],
        public readonly array $contacts = [],
        public readonly array $tasks = [],
        public readonly ?CompanyInfoData $company_info = null,
        public readonly ?string $company_research_status = null,
        public readonly ?string $contact_research_status = null,
    ) {}

    /**
     * Единый маппинг вакансии для страницы просмотра, списков и ответов API.
     *
     * Статус, категория и навыки должны быть загружены. Комментарии, документы, контакты и задачи
     * берутся из загруженных связей; незагруженная связь даёт пустой список.
     *
     * @param  list<ActivityTimelineItemData>  $activities
     */
    public static function fromModel(
        Job $job,
        ?CompanyInfoData $companyInfo = null,
        array $activities = [],
        ?string $companyResearchStatus = null,
        ?string $contactResearchStatus = null,
    ): self {
        return new self(
            id: $job->id,
            uuid: $job->uuid,
            title: $job->title,
            company_name: $job->company_name,
            description: $job->description,
            job_url: $job->job_url,
            resume_version_url: $job->resume_version_url,
            location_city: $job->location_city,
            salary: $job->salary,
            is_favorite: $job->is_favorite,
            job_status_id: $job->job_status_id,
            job_category_id: $job->job_category_id,
            created_at: $job->created_at?->toISOString() ?? '',
            updated_at: $job->updated_at?->toISOString() ?? '',
            status: JobStatusData::from($job->status),
            category: JobCategoryData::from($job->category),
            skills: array_values(SkillData::collect($job->skills)->all()),
            comments: $job->relationLoaded('comments')
                ? array_values($job->comments->map(static fn (JobComment $comment): JobCommentData => JobCommentData::fromModel($comment))->all())
                : [],
            documents: $job->relationLoaded('documents')
                ? array_values($job->documents->map(static fn (JobDocument $document): JobDocumentData => JobDocumentData::fromModel($document))->all())
                : [],
            activities: $activities,
            contacts: $job->relationLoaded('contacts')
                ? array_values($job->contacts->map(static fn (Contact $contact): ContactData => ContactData::fromModel($contact))->all())
                : [],
            tasks: $job->relationLoaded('tasks')
                ? array_values($job->tasks->map(static fn (JobTask $task): JobTaskData => JobTaskData::fromModel($task))->all())
                : [],
            company_info: $companyInfo,
            company_research_status: $companyResearchStatus,
            contact_research_status: $contactResearchStatus,
        );
    }
}
