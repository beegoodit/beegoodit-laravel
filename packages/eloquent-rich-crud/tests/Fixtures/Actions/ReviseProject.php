<?php

namespace BeegoodIT\EloquentRichCrud\Tests\Fixtures\Actions;

use BeegoodIT\EloquentRichCrud\Tests\Fixtures\Models\Project;
use Illuminate\Contracts\Config\Repository;

class ReviseProject
{
    public function __construct(private Repository $config) {}

    public function handle(Project $project, string $name): void
    {
        $project->updateAllowed(['name' => $this->config->get('project.prefix').$name]);
    }
}
