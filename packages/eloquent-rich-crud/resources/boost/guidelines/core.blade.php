# Eloquent Rich CRUD

Install `beegoodit/eloquent-rich-crud` and use `BeegoodIT\EloquentRichCrud\Provisionable` on models with custom domain writes.
Provide all three actions in the sibling `Actions` namespace, e.g. `ProvisionProject`, `ReviseProject` and `DeprovisionProject`.
Use constructor injection and a public `handle()`. Override the corresponding protected static action class method for other locations.

Call `Project::provision(...)`, `$project->revise(...)` and `$project->deprovision(...)` from every entry point.
The last two actions receive the model first. Revision returns the same model. Throw on failure.
Keep `createAllowed()`, `updateAllowed($attributes)` and `deleteAllowed()` inside trusted actions and check their boolean results.
Factories may set `allowEloquentCreate` in `afterMaking`. Never bypass domain rules with quiet saves or query-builder writes.
All guards default to enabled. Override protected static `guardsCreates()`, `guardsUpdates()` or `guardsDeletes()` to return false independently when direct writes are required.
Disabling a guard allows that operation for every caller and field on the model. The action methods still dispatch normally.
Test that enabled guards reject direct writes and that intended framework writes succeed.
