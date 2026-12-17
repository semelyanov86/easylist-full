<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use App\Data\ContactData;
use App\Data\JobCommentData;
use App\Data\JobDocumentData;
use App\Data\JobIncludesData;
use App\Data\JobShowData;
use App\Data\JobTaskData;
use App\Data\SkillData;
use App\Enums\JobInclude;
use Illuminate\Http\Request;

/**
 * Ресурс вакансии: одинаковые атрибуты и связи для списка, просмотра и ответов на запись.
 *
 * Связи status, category и skills есть всегда (skills — пустой список, если навыков нет),
 * остальные — только если запрошены. В included попадают только запрошенные связи.
 *
 * @property JobShowData $resource
 */
final class JobResource extends BaseJsonApiResource
{
    public function __construct(
        JobShowData $resource,
        private readonly JobIncludesData $includes = new JobIncludesData(),
    ) {
        parent::__construct($resource);
    }

    /**
     * Построить массив included ресурсов для JSON:API.
     *
     * @return list<array<string, mixed>>
     */
    public function buildIncluded(Request $request): array
    {
        $included = [];

        if ($this->includes->has(JobInclude::Status)) {
            $included[] = new JobStatusResource($this->resource->status)->toArray($request);
        }

        if ($this->includes->has(JobInclude::Category)) {
            $included[] = new JobCategoryResource($this->resource->category)->toArray($request);
        }

        if ($this->includes->has(JobInclude::Skills)) {
            foreach ($this->resource->skills as $skill) {
                $included[] = new SkillResource($skill)->toArray($request);
            }
        }

        if ($this->includes->has(JobInclude::Contacts)) {
            foreach ($this->resource->contacts as $contact) {
                $included[] = new ContactResource($contact)->toArray($request);
            }
        }

        if ($this->includes->has(JobInclude::Comments)) {
            foreach ($this->resource->comments as $comment) {
                $included[] = new JobCommentResource($comment)->toArray($request);
            }
        }

        if ($this->includes->has(JobInclude::Documents)) {
            foreach ($this->resource->documents as $document) {
                $included[] = new JobDocumentResource($document)->toArray($request);
            }
        }

        if ($this->includes->has(JobInclude::Tasks)) {
            foreach ($this->resource->tasks as $task) {
                $included[] = new JobTaskResource($task)->toArray($request);
            }
        }

        if ($this->includes->has(JobInclude::CompanyInfo) && $this->resource->company_info !== null) {
            $included[] = new CompanyInfoResource($this->resource->company_info)->toArray($request);
        }

        return $included;
    }

    protected function resourceType(): string
    {
        return 'jobs';
    }

    /**
     * @return array<string, mixed>
     */
    protected function resourceAttributes(Request $request): array
    {
        return [
            'uuid' => $this->resource->uuid,
            'title' => $this->resource->title,
            'company_name' => $this->resource->company_name,
            'description' => $this->resource->description,
            'job_url' => $this->resource->job_url,
            'resume_version_url' => $this->resource->resume_version_url,
            'location_city' => $this->resource->location_city,
            'salary' => $this->resource->salary,
            'is_favorite' => $this->resource->is_favorite,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    #[\Override]
    protected function resourceRelationships(Request $request): array
    {
        $relationships = [
            'status' => $this->toOneRelationship('job-statuses', $this->resource->job_status_id),
            'category' => $this->toOneRelationship('job-categories', $this->resource->job_category_id),
            'skills' => $this->toManyRelationship(
                'skills',
                array_map(static fn (SkillData $skill): int => $skill->id, $this->resource->skills),
            ),
        ];

        if ($this->includes->has(JobInclude::Contacts)) {
            $relationships['contacts'] = $this->toManyRelationship(
                'contacts',
                array_map(static fn (ContactData $contact): int => $contact->id, $this->resource->contacts),
            );
        }

        if ($this->includes->has(JobInclude::Comments)) {
            $relationships['comments'] = $this->toManyRelationship(
                'comments',
                array_map(static fn (JobCommentData $comment): int => $comment->id, $this->resource->comments),
            );
        }

        if ($this->includes->has(JobInclude::Documents)) {
            $relationships['documents'] = $this->toManyRelationship(
                'documents',
                array_map(static fn (JobDocumentData $document): int => $document->id, $this->resource->documents),
            );
        }

        if ($this->includes->has(JobInclude::Tasks)) {
            $relationships['tasks'] = $this->toManyRelationship(
                'tasks',
                array_map(static fn (JobTaskData $task): int => $task->id, $this->resource->tasks),
            );
        }

        if ($this->includes->has(JobInclude::CompanyInfo)) {
            $relationships['company-info'] = $this->toOneRelationship(
                'company-infos',
                $this->resource->company_info?->id,
            );
        }

        return $relationships;
    }
}
