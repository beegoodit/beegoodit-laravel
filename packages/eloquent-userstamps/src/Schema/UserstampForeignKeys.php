<?php

declare(strict_types=1);

namespace BeegoodIT\EloquentUserstamps\Schema;

use Illuminate\Database\Schema\ForeignKeyDefinition;

/**
 * The foreign keys of the two userstamp columns, as `constrained()` returns
 * them. What happens to a stamp when its user is deleted is chained here, in
 * Laravel's words. Cascading is not offered: it would delete every record the
 * user ever touched.
 */
final readonly class UserstampForeignKeys
{
    public function __construct(
        private ForeignKeyDefinition $createdBy,
        private ForeignKeyDefinition $updatedBy,
    ) {}

    /**
     * Deleting the user is refused while a stamp names them. The app empties the stamps first.
     */
    public function restrictOnDelete(): self
    {
        $this->createdBy->restrictOnDelete();
        $this->updatedBy->restrictOnDelete();

        return $this;
    }

    /**
     * The database empties the stamps when the user is deleted.
     */
    public function nullOnDelete(): self
    {
        $this->createdBy->nullOnDelete();
        $this->updatedBy->nullOnDelete();

        return $this;
    }

    public function noActionOnDelete(): self
    {
        $this->createdBy->noActionOnDelete();
        $this->updatedBy->noActionOnDelete();

        return $this;
    }
}
