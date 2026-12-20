<?php

namespace BeegoodIT\EloquentRichCrud\Tests\Fixtures\Models;

use BeegoodIT\EloquentRichCrud\Provisionable;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use Provisionable;

    protected $table = 'provisionable_test_models';

    protected $guarded = [];
}
