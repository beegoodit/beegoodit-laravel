<?php

namespace BeegoodIT\EloquentRichCrud;

use RuntimeException;

class MustUseRevise extends RuntimeException
{
    public static function for(object $model): self
    {
        $basename = class_basename($model);

        return new self("Call {$basename}->revise() instead of update() for {$basename}.");
    }
}
