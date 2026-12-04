<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Tests;

use BeegoodIT\FilamentAi\Agents\ShellAgent;
use BeegoodIT\FilamentAi\Models\Conversation;
use BeegoodIT\FilamentAi\Models\McpToken;
use BeegoodIT\FilamentAi\Models\Setting;
use BeegoodIT\FilamentAi\Services\DataDeletion;
use BeegoodIT\FilamentAi\Support\ChatMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Ai\Enums\Lab;
use PHPUnit\Framework\Attributes\Test;

final class DataDeletionTest extends TestCase
{
    #[Test]
    public function deleting_a_subject_removes_its_settings_conversations_files_and_tokens_only(): void
    {
        Storage::fake('local');
        $user = $this->actingAsUser();
        $gone = $this->subject('gone');
        $kept = $this->subject('kept');

        $this->settingsFor($gone);
        $this->settingsFor($kept);
        $this->conversation('conv-gone', $user, $gone, 'filament-ai/chat-attachments/gone.txt');
        $this->conversation('conv-kept', $user, $kept, 'filament-ai/chat-attachments/kept.txt');
        McpToken::issue(label: 'gone', subject: $gone, createdByUserId: $user->id);
        McpToken::issue(label: 'kept', subject: $kept, createdByUserId: $user->id);

        app(DataDeletion::class)->forSubject($gone);

        $this->assertSame(['kept'], Setting::query()->pluck('subject_id')->all());
        $this->assertSame(['conv-kept'], Conversation::query()->pluck('id')->all());
        $this->assertSame(['conv-kept'], DB::table('agent_conversation_messages')->pluck('conversation_id')->all());
        $this->assertSame(['kept'], McpToken::query()->pluck('label')->all());
        Storage::disk('local')->assertMissing('filament-ai/chat-attachments/gone.txt');
        Storage::disk('local')->assertExists('filament-ai/chat-attachments/kept.txt');
    }

    #[Test]
    public function deleting_a_participant_removes_their_conversations_and_tokens_in_every_scope(): void
    {
        Storage::fake('local');
        $leaving = $this->actingAsUser();
        $staying = User::query()->create(['name' => 'Other', 'email' => 'other@example.com', 'password' => 'password']);
        $team = $this->subject('team');

        $this->conversation('conv-leaving-team', $leaving, $team, 'filament-ai/chat-attachments/leaving.txt');
        $this->conversation('conv-leaving-personal', $leaving, null);
        $this->conversation('conv-staying', $staying, $team);
        McpToken::issue(label: 'leaving', subject: $team, createdByUserId: $leaving->id);
        McpToken::issue(label: 'staying', subject: $team, createdByUserId: $staying->id);

        app(DataDeletion::class)->forParticipant($leaving);

        $this->assertSame(['conv-staying'], Conversation::query()->pluck('id')->all());
        $this->assertSame(['staying'], McpToken::query()->pluck('label')->all());
        Storage::disk('local')->assertMissing('filament-ai/chat-attachments/leaving.txt');
    }

    #[Test]
    public function a_rolled_back_deletion_keeps_the_attachment_files(): void
    {
        Storage::fake('local');
        $user = $this->actingAsUser();
        $team = $this->subject('team');
        $this->conversation('conv', $user, $team, 'filament-ai/chat-attachments/kept.txt');

        try {
            DB::transaction(function () use ($team): void {
                app(DataDeletion::class)->forSubject($team);

                throw new \RuntimeException('rollback');
            });
        } catch (\RuntimeException) {
        }

        $this->assertSame(['conv'], Conversation::query()->pluck('id')->all());
        Storage::disk('local')->assertExists('filament-ai/chat-attachments/kept.txt');
    }

    private function settingsFor(Model $subject): void
    {
        Setting::query()->create([
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => (string) $subject->getKey(),
            'provider' => Lab::OpenAI,
            'api_key' => 'sk-test',
            'model' => 'gpt-4o-mini',
            'enabled' => true,
        ]);
    }

    private function conversation(string $id, User $user, ?Model $subject, ?string $attachment = null): void
    {
        $conversation = Conversation::query()->create([
            'id' => $id,
            'participant_type' => Conversation::participantType($user),
            'participant_id' => Conversation::participantKey($user),
            'title' => $id,
            'mode' => ChatMode::Ask->value,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject === null ? null : (string) $subject->getKey(),
        ]);

        if ($attachment !== null) {
            Storage::disk('local')->put($attachment, 'content');
        }

        $conversation->messages()->create([
            'id' => $id.'-msg',
            'participant_type' => Conversation::participantType($user),
            'participant_id' => Conversation::participantKey($user),
            'agent' => ShellAgent::class,
            'role' => 'user',
            'content' => 'hi',
            'attachments' => $attachment === null ? [] : [['path' => $attachment, 'disk' => 'local', 'name' => 'file.txt']],
            'steps' => [],
            'usage' => [],
            'meta' => [],
            'status' => 'completed',
        ]);
    }
}
