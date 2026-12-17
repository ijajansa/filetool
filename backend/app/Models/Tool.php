<?php

namespace App\Models;

use App\Services\ProcessingTools;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tool extends Model
{
    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'description',
        'seo_title',
        'seo_description',
        'icon',
        'processing_type',
        'python_task',
        'sort_order',
        'is_active',
        'is_featured',
        'maintenance_mode',
        'max_upload_mb',
        'max_files',
        'is_private',
        'allow_guests',
        'max_pdf_pages',
        'allowed_formats',
        'operation_defaults',
        'requests_per_minute',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'maintenance_mode' => 'boolean',
            'max_upload_mb' => 'integer',
            'max_files' => 'integer',
            'is_private' => 'boolean',
            'allow_guests' => 'boolean',
            'max_pdf_pages' => 'integer',
            'operation_defaults' => 'array',
            'requests_per_minute' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function scopePublicCatalog(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('is_private', false)
            ->where(fn (Builder $tools) => $tools->where('slug', '!=', 'images-to-pdf')
                ->orWhere('python_task', '!=', 'images_to_pdf')
                ->orWhereNull('python_task')
                ->orWhereNotExists(fn ($replacement) => $replacement->selectRaw('1')->from('tools as replacement')
                    ->where('replacement.python_task', 'image_to_pdf')));
    }

    public function scopeIndexableCatalog(Builder $query): Builder
    {
        return $query->publicCatalog()->where(fn (Builder $tools) => $tools
            ->whereIn('python_task', array_keys(ProcessingTools::OPERATIONS))
            ->orWhere('processing_type', 'calculator'));
    }

    public static function imagePdfReplacement(): ?self
    {
        return self::where('python_task', 'image_to_pdf')->with('category')->orderBy('id')->first();
    }

    public function permits(?User $user): bool
    {
        return $user ? $user->blocked_at === null : ! $this->is_private && $this->allow_guests;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
