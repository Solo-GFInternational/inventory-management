<?php

namespace App\Providers;

use App\Models\PersonalAccessToken;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('manage-users', fn (User $user) => $user->isAdmin());
        Gate::define('manage-settings', fn (User $user) => $user->isAdmin());
        Gate::define('view-audit-trail', fn (User $user) => $user->isAdmin());

        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);

        $this->registerStandardColumnsMacro();
    }

    /**
     * $table->standardColumns(): the columns every business table carries —
     * active_yn, created_by, created_at, updated_by, updated_at — with the two
     * "by" columns as foreign keys to security.users. Used in place of
     * $table->timestamps(); the HasStandardColumns model trait fills them in.
     *
     * The foreign keys are ON DELETE NO ACTION: users are never hard-deleted, and
     * SQL Server rejects a table with several cascading paths to the same table.
     */
    private function registerStandardColumnsMacro(): void
    {
        Blueprint::macro('standardColumns', function (): void {
            /** @var Blueprint $this */
            $name = str($this->getTable())->afterLast('.')->toString();

            $this->boolean('active_yn')->default(true);
            $this->unsignedBigInteger('created_by')->nullable();
            $this->timestamp('created_at')->nullable();
            $this->unsignedBigInteger('updated_by')->nullable();
            $this->timestamp('updated_at')->nullable();

            $this->index('active_yn', "ix_{$name}_active_yn");

            $this->foreign('created_by', "fk_{$name}_created_by")
                ->references('id')->on('security.users')
                ->noActionOnDelete();

            $this->foreign('updated_by', "fk_{$name}_updated_by")
                ->references('id')->on('security.users')
                ->noActionOnDelete();
        });
    }
}
