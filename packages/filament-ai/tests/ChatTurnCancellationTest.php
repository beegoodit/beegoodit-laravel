<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Tests;

use BeegoodIT\FilamentAi\Services\ChatTurnCancellation;
use PHPUnit\Framework\Attributes\Test;

class ChatTurnCancellationTest extends TestCase
{
    #[Test]
    public function a_stop_before_the_turn_begins_counts_for_the_same_person_only(): void
    {
        $turns = new ChatTurnCancellation;

        $turns->requestStop('own', 1);
        $turns->begin('own', 1);
        $turns->requestStop('foreign', 2);
        $turns->begin('foreign', 1);

        $this->assertTrue($turns->shouldStop('own'));
        $this->assertFalse($turns->shouldStop('foreign'));
    }

    #[Test]
    public function only_the_person_who_asked_stops_a_running_turn(): void
    {
        $turns = new ChatTurnCancellation;
        $turns->begin('turn', 1);

        $this->assertFalse($turns->requestStop('turn', 2));
        $this->assertFalse($turns->shouldStop('turn'));
        $this->assertTrue($turns->requestStop('turn', 1));
        $this->assertTrue($turns->shouldStop('turn'));

        $turns->forget('turn');
        $this->assertFalse($turns->shouldStop('turn'));
    }
}
