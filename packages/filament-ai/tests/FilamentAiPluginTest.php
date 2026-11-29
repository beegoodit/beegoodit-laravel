<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Tests;

use BeegoodIT\FilamentAi\Filament\FilamentAiPlugin;
use PHPUnit\Framework\Attributes\Test;

class FilamentAiPluginTest extends TestCase
{
    #[Test]
    public function it_offers_remote_mcp_unless_switched_off(): void
    {
        $this->assertTrue(FilamentAiPlugin::make()->hasRemoteMcp());
        $this->assertFalse(FilamentAiPlugin::make()->remoteMcp(false)->hasRemoteMcp());
    }
}
