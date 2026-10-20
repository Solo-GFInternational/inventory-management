<?php

namespace App\Models;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasStandardColumns;
use App\Services\AssetCodeGenerator;
use Database\Factories\AssetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'asset_tag',
    'category_id',
    'name',
    'manufacturer',
    'model',
    'serial_number',
    'status',
    'condition',
    'location',
    'purchased_at',
    'purchase_cost',
    'warranty_expires_at',
    'specifications',
    'notes',
])]
class Asset extends Model
{
    /** @use HasFactory<AssetFactory> */
    use Auditable, HasFactory, HasStandardColumns;

    protected $table = 'inventory.assets';

    /**
     * Generate the asset code (e.g. "ICT-LAP-000042") once the asset has an ID, if none was supplied.
     *
     * Registered before the traits boot so the code exists when Auditable records the creation.
     */
    protected static function boot(): void
    {
        static::created(function (Asset $asset) {
            if (filled($asset->asset_tag)) {
                return;
            }

            // A targeted update rather than save(): during "created" the new id still
            // counts as dirty, and SQL Server refuses to write an identity column.
            $asset->asset_tag = app(AssetCodeGenerator::class)->generate($asset);
            $asset->newQueryWithoutScopes()->whereKey($asset->getKey())->update(['asset_tag' => $asset->asset_tag]);
        });

        parent::boot();
    }

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'available',
        'condition' => 'good',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => AssetStatus::class,
            'condition' => AssetCondition::class,
            'purchased_at' => 'date',
            'purchase_cost' => 'decimal:2',
            'warranty_expires_at' => 'date',
            'specifications' => 'array',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'asset_tag';
    }

    public function auditLabel(): string
    {
        return "asset {$this->asset_tag}";
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return HasMany<AssetAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(AssetAssignment::class);
    }

    /**
     * The open assignment, if the asset is currently with an employee.
     *
     * @return HasOne<AssetAssignment, $this>
     */
    public function currentAssignment(): HasOne
    {
        return $this->hasOne(AssetAssignment::class)->whereNull('returned_at')->latestOfMany('assigned_at');
    }

    public function isAssignable(): bool
    {
        return $this->active_yn && $this->status === AssetStatus::Available;
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        if (blank($term)) {
            return;
        }

        $query->where(function (Builder $query) use ($term) {
            $query->whereLike('asset_tag', "%{$term}%")
                ->orWhereLike('name', "%{$term}%")
                ->orWhereLike('serial_number', "%{$term}%")
                ->orWhereLike('manufacturer', "%{$term}%")
                ->orWhereLike('model', "%{$term}%");
        });
    }
}
