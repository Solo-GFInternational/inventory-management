<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasStandardColumns;
use Database\Factories\LookupTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * General-purpose reference data backing dropdowns (ref.types), structured as
 * in the tender-management project. Only for genuinely fixed configuration
 * lists — a dropdown built from live records (employees, users, categories)
 * does not belong here.
 */
#[Fillable(['type_group', 'type_name'])]
class LookupType extends Model
{
    /** @use HasFactory<LookupTypeFactory> */
    use Auditable, HasFactory, HasStandardColumns;

    protected $table = 'ref.types';

    /**
     * The active options for a dropdown group, in insertion order,
     * e.g. LookupType::options('location').
     *
     * @return Collection<int, self>
     */
    public static function options(string $group): Collection
    {
        return static::query()
            ->active()
            ->where('type_group', $group)
            ->orderBy('id')
            ->get();
    }

    public function auditLabel(): string
    {
        return "type \"{$this->type_group}: {$this->type_name}\"";
    }
}
