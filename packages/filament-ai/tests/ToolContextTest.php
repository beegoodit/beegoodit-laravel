<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Tests;

use BeegoodIT\FilamentAi\Models\Conversation;
use BeegoodIT\FilamentAi\Services\ToolContext;
use BeegoodIT\FilamentAi\Support\ChatMode;
use BeegoodIT\FilamentAi\Tests\Fixtures\OtherSubjectOwner;
use BeegoodIT\FilamentAi\Tests\Fixtures\SubjectOwner;
use Illuminate\Database\Eloquent\Model;
use PHPUnit\Framework\Attributes\Test;

class ToolContextTest extends TestCase
{
    #[Test]
    public function it_tells_two_owner_types_with_the_same_id_apart(): void
    {
        $user = $this->actingAsUser();
        $this->conversationOwnedBy($user, 'conv-a', new SubjectOwner(['id' => '5']));
        $this->conversationOwnedBy($user, 'conv-b', new OtherSubjectOwner(['id' => '5']));

        $first = ToolContext::fromRequest('conv-a');
        $second = ToolContext::fromRequest('conv-b');

        $this->assertSame('5', (string) $first->tenantId);
        $this->assertSame('5', (string) $second->tenantId);
        $this->assertSame(SubjectOwner::class, $first->subjectType);
        $this->assertSame(OtherSubjectOwner::class, $second->subjectType);
    }

    #[Test]
    public function it_takes_the_owner_type_from_the_current_subject_without_a_conversation(): void
    {
        $this->actingAsUser();
        config(['filament-ai.tenant_resolver' => fn (): Model => new OtherSubjectOwner(['id' => '7'])]);

        $context = ToolContext::fromRequest();

        $this->assertSame('7', (string) $context->tenantId);
        $this->assertSame(OtherSubjectOwner::class, $context->subjectType);
    }

    #[Test]
    public function it_has_no_owner_type_without_an_owner(): void
    {
        $this->actingAsUser();
        config(['filament-ai.tenant_resolver' => null]);

        $context = ToolContext::fromRequest();

        $this->assertNull($context->tenantId);
        $this->assertNull($context->subjectType);
    }

    #[Test]
    public function it_binds_and_clears_the_owner_type(): void
    {
        $context = app(ToolContext::class);

        $context->bind(tenantId: '5', subjectType: OtherSubjectOwner::class);
        $this->assertSame(OtherSubjectOwner::class, $context->subjectType);

        $context->clear();
        $this->assertNull($context->subjectType);
    }

    private function conversationOwnedBy(object $participant, string $id, Model $owner): void
    {
        Conversation::query()->create([
            'id' => $id,
            'participant_type' => Conversation::participantType($participant),
            'participant_id' => Conversation::participantKey($participant),
            'title' => $id,
            'mode' => ChatMode::Ask->value,
            'subject_type' => $owner->getMorphClass(),
            'subject_id' => (string) $owner->getKey(),
        ]);
    }
}
