<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * For tools that list records: one page at a time, newest first, continued with a cursor.
 *
 * A cursor says "after this record". Pages and offsets count positions and skip records when the list gets shorter
 * while the assistant works through it: after it handled the first 50 of an inbox, the next 50 have moved up.
 */
trait PagesWithCursor
{
    /**
     * The next records by the date column, newest first, records without a date last; the key decides between equal
     * dates. Null when the cursor is not one this tool gave out ({@see unknownCursor()}).
     *
     * The query must not be ordered yet and must select the key and the date column.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return array{records: Collection<int, TModel>, next_cursor: string|null}|null
     */
    protected function cursorPage(Builder $query, string $dateColumn, int $limit, mixed $cursor = null): ?array
    {
        $date = $query->qualifyColumn($dateColumn);
        $key = $query->getModel()->getQualifiedKeyName();

        if ($cursor !== null && $cursor !== '') {
            $position = $this->cursorPosition($cursor);

            if ($position === null) {
                return null;
            }

            $this->continueAfter($query, $date, $key, $position);
        }

        $records = $query
            ->orderByRaw('case when '.$query->getGrammar()->wrap($date).' is null then 1 else 0 end')
            ->orderByDesc($date)
            ->orderByDesc($key)
            ->limit($limit + 1)
            ->get();

        $page = $records->take($limit);
        $last = $records->count() > $limit ? $page->last() : null;

        return [
            'records' => $page,
            'next_cursor' => $last === null
                ? null
                : $this->cursorFor([$last->getRawOriginal($dateColumn), $last->getKey()]),
        ];
    }

    /**
     * What a tool answers to a cursor it did not give out. Starting over without a word would list records twice.
     */
    protected function unknownCursor(): string
    {
        return 'Unknown cursor. Pass next_cursor exactly as this tool returned it, or leave cursor out to start from the beginning.';
    }

    /**
     * @param  Builder<covariant Model>  $query
     * @param  array{string|null, int|string}  $position
     */
    private function continueAfter(Builder $query, string $date, string $key, array $position): void
    {
        [$lastDate, $lastKey] = $position;

        if ($lastDate === null) {
            $query->whereNull($date)->where($key, '<', $lastKey);

            return;
        }

        $query->where(fn (Builder $later): Builder => $later
            ->where($date, '<', $lastDate)
            ->orWhere(fn (Builder $sameDate): Builder => $sameDate->where($date, $lastDate)->where($key, '<', $lastKey))
            ->orWhereNull($date));
    }

    /**
     * @param  array{mixed, mixed}  $position
     */
    private function cursorFor(array $position): string
    {
        $payload = rtrim(strtr(base64_encode(json_encode($position, JSON_THROW_ON_ERROR)), '+/', '-_'), '=');

        return $payload.'.'.$this->cursorSignature($payload);
    }

    /**
     * @return array{string|null, int|string}|null
     */
    private function cursorPosition(mixed $cursor): ?array
    {
        if (! is_string($cursor) || substr_count($cursor, '.') !== 1) {
            return null;
        }

        [$payload, $signature] = explode('.', $cursor);

        if (! hash_equals($this->cursorSignature($payload), $signature)) {
            return null;
        }

        $position = json_decode((string) base64_decode(strtr($payload, '-_', '+/'), true), true);

        if (! is_array($position) || count($position) !== 2) {
            return null;
        }

        [$date, $key] = $position;

        return ($date === null || is_string($date)) && (is_string($key) || is_int($key)) ? [$date, $key] : null;
    }

    /**
     * Ties the cursor to this tool: a changed or foreign one is refused before it reaches the database.
     */
    private function cursorSignature(string $payload): string
    {
        return substr(hash_hmac('sha256', static::class.'|'.$payload, (string) config('app.key')), 0, 16);
    }
}
