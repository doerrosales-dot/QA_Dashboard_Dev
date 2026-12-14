<?php

namespace Tests\Unit;

use App\ProjectType;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ProjectTypeTest extends TestCase
{
    #[Test]
    public function it_matches_highlighted_type_values(): void
    {
        $this->assertSame(ProjectType::Marketplaces, ProjectType::tryFromLabel('Marketplaces'));
        $this->assertSame(ProjectType::PsSwpFrontend, ProjectType::tryFromLabel('PS & SWP: Frontend'));
        $this->assertSame(ProjectType::PsSwpBackend, ProjectType::tryFromLabel('PS & SWP: Back-end'));
        $this->assertSame(ProjectType::GoGreen, ProjectType::tryFromLabel('GO Green'));
        $this->assertSame(ProjectType::GoGreen, ProjectType::tryFromLabel('go-green'));
    }

    #[Test]
    public function it_rejects_non_project_types(): void
    {
        $this->assertNull(ProjectType::tryFromLabel('Bugs / Urgent'));
        $this->assertNull(ProjectType::tryFromLabel('Research'));
        $this->assertNull(ProjectType::tryFromLabel(null));
        $this->assertNull(ProjectType::tryFromLabel(''));
    }
}
