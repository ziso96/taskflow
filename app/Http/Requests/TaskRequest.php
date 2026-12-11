<?php

namespace App\Http\Requests;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // checked by the policies in TaskController
    }

    public function rules(): array
    {
        /** @var Project $project */
        $project = $this->route('project') ?? $this->route('task')->project;

        return [
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::enum(TaskStatus::class)],
            'priority' => ['required', Rule::enum(TaskPriority::class)],
            'due_date' => ['nullable', 'date'],
            // Only members of this project can be assigned.
            'assignee_id' => ['nullable', 'integer', Rule::exists('project_user', 'user_id')->where('project_id', $project->id)],
        ];
    }

    public function messages(): array
    {
        return ['assignee_id.exists' => 'The assignee must be a member of this project.'];
    }
}
