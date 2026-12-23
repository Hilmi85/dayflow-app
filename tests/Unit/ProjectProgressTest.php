<?php

namespace Tests\Unit;

use App\Models\Project;
use PHPUnit\Framework\TestCase;

class ProjectProgressTest extends TestCase
{
    public function test_progress_percent_uses_loaded_counts_when_available(): void
    {
        $project = new Project;
        $project->tasks_count = 3;
        $project->done_tasks_count = 1;

        $this->assertSame(33, $project->progressPercent());
    }

    public function test_progress_percent_is_zero_without_tasks(): void
    {
        $project = new Project;
        $project->tasks_count = 0;
        $project->done_tasks_count = 0;

        $this->assertSame(0, $project->progressPercent());
    }

    public function test_progress_percent_rounds_to_nearest_whole_number(): void
    {
        $project = new Project;
        $project->tasks_count = 3;
        $project->done_tasks_count = 2;

        $this->assertSame(67, $project->progressPercent());

        $project->done_tasks_count = 3;
        $this->assertSame(100, $project->progressPercent());
    }
}
