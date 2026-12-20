<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Tests;

use BeegoodIT\FilamentAi\Concerns\PagesWithCursor;
use BeegoodIT\FilamentAi\Tests\Support\StubNote;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;

final class PagesWithCursorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('stub_notes', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->dateTime('written_at')->nullable();
            $table->timestamps();
        });
    }

    public function test_the_cursor_goes_through_every_record_once_newest_first(): void
    {
        $this->notes(['b' => '2026-12-01', 'a' => null, 'd' => '2026-12-03', 'c' => '2026-12-01', 'z' => null]);

        $this->assertSame([['d', 'c'], ['b', 'z'], ['a']], $this->allPages(2));
    }

    public function test_records_that_leave_the_list_in_between_make_no_other_be_skipped(): void
    {
        $this->notes(['a' => '2026-12-01', 'b' => '2026-12-02', 'c' => '2026-12-03', 'd' => '2026-12-04']);
        $tool = $this->tool();

        $first = $tool->page(2);
        StubNote::query()->whereIn('title', $first['titles'])->delete();
        $second = $tool->page(2, $first['next_cursor']);

        $this->assertSame(['d', 'c'], $first['titles']);
        $this->assertSame(['b', 'a'], $second['titles']);
        $this->assertNull($second['next_cursor']);
    }

    #[DataProvider('foreignCursors')]
    public function test_a_cursor_the_tool_did_not_give_out_is_refused(string $kind): void
    {
        $this->notes(['a' => '2026-12-01', 'b' => '2026-12-02']);
        $cursor = $this->tool()->page(1)['next_cursor'];
        $other = new class extends CursorTool {};

        $this->assertNull(match ($kind) {
            'text' => $this->tool()->page(1, 'page 2'),
            'changed' => $this->tool()->page(1, 'x'.$cursor),
            'of another tool' => $other->page(1, $cursor),
        });
    }

    /**
     * @return array<string, array{string}>
     */
    public static function foreignCursors(): array
    {
        return ['text' => ['text'], 'changed' => ['changed'], 'of another tool' => ['of another tool']];
    }

    /**
     * @param  array<string, string|null>  $notes
     */
    private function notes(array $notes): void
    {
        foreach ($notes as $title => $date) {
            StubNote::query()->create(['title' => $title, 'written_at' => $date === null ? null : $date.' 10:00:00']);
        }
    }

    /**
     * @return list<list<string>>
     */
    private function allPages(int $limit): array
    {
        $pages = [];
        $cursor = null;

        do {
            $page = $this->tool()->page($limit, $cursor);
            $pages[] = $page['titles'];
            $cursor = $page['next_cursor'];
        } while ($cursor !== null && count($pages) < 10);

        return $pages;
    }

    private function tool(): CursorTool
    {
        return new CursorTool;
    }
}

class CursorTool
{
    use PagesWithCursor;

    /**
     * @return array{titles: list<string>, next_cursor: string|null}|null
     */
    public function page(int $limit, ?string $cursor = null): ?array
    {
        $page = $this->cursorPage(StubNote::query(), 'written_at', $limit, $cursor);

        return $page === null
            ? null
            : ['titles' => $page['records']->pluck('title')->all(), 'next_cursor' => $page['next_cursor']];
    }
}
