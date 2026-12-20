# BeeGoodIT Eloquent Userstamps

Automatically track which user created and last updated your Eloquent models.

## Installation

```bash
composer require beegoodit/eloquent-userstamps
```

## Usage

### 1. Add the columns

The package adds schema calls to Laravel's `Blueprint`, in the style of `timestamps()` and `morphs()`. They create `created_by_id` and `updated_by_id`, both nullable.

```php
Schema::create('posts', function (Blueprint $table) {
    $table->id();
    $table->userstamps();
    $table->timestamps();
});
```

**The type follows your users.** `userstamps()` takes the key type of the host's user model (`auth.providers.users.model`): numbers for a stock Laravel app, UUIDs or ULIDs when the model uses `HasUuids` or `HasUlids`. A package that calls `userstamps()` in its migrations works in both kinds of host.

To force a type, whatever the host has:

```php
$table->numericUserstamps();
$table->uuidUserstamps();
$table->ulidUserstamps();
```

**A stamp is a note, or a protected reference.** Choose per table:

| Call | Foreign key | Deleting a user a stamp names |
|---|---|---|
| `$table->userstamps()` | none | allowed; the stamp then names nobody |
| `$table->userstamps()->constrained()` | to the user model's table | refused until the app has emptied the stamps |
| `$table->userstamps()->constrained()->nullOnDelete()` | to the user model's table | allowed; the database empties the stamps |

`constrained()` takes the table and key of the host's user model; pass `constrained('accounts', 'id')` for another table. Where the default key names do not fit, name the two keys: `constrained(indexNames: ['posts_created_fk', 'posts_updated_fk'])`. `restrictOnDelete()` and `noActionOnDelete()` can be chained as well. Cascading is not offered: it would delete every record the user ever touched.

**With `constrained()`, empty a user's stamps before deleting the user.** Otherwise the database refuses the deletion:

```php
use BeegoodIT\EloquentUserstamps\Userstamps;

DB::transaction(function () use ($user) {
    Userstamps::forget($user);   // empties every stamp that names this user, in all stamped tables
    $user->delete();
});
```

`forget()` finds the tables by their two columns, so it needs no list of models. It updates the rows in the database directly: no model events fire and `updated_at` stays. It returns the number of stamps emptied.

To remove the columns, with their foreign keys if they have any:

```php
$table->dropUserstamps();
```

For an existing table, publish a migration to start from and replace `your_table_name`:

```bash
php artisan vendor:publish --tag=eloquent-userstamps-migrations
```

### 2. Add Trait to Model

```php
use BeegoodIT\EloquentUserstamps\HasUserStamps;

class Post extends Model
{
    use HasUserStamps;
}
```

### 3. Use Relationships

```php
$post = Post::find(1);

// Get who created the post
$creator = $post->createdBy;

// Get who last updated the post
$updater = $post->updatedBy;
```

## How It Works

When a user creates or updates a model with this trait:
- On **create**: Sets both `created_by_id` and `updated_by_id` to current user
- On **update**: Sets `updated_by_id` to current user

## Requirements

- PHP 8.3–8.5 on Laravel 12 or PHP 8.3–8.6 on Laravel 13

## Testing

```bash
composer test
```

## License

MIT License. See [LICENSE](LICENSE) for details.

