<?php

namespace App\Models;

use App\Enums\OpportunityStatus;
use App\Services\AnalyticsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Opportunity extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['title', 'description', 'type', 'work_mode', 'city', 'salary_min', 'salary_max', 'status', 'deadline'];

    protected $attributes = ['moderation_status' => 'approved'];

    protected static function booted(): void
    {
        static::saved(fn () => AnalyticsService::forget());
        static::deleted(fn () => AnalyticsService::forget());
    }

    protected function casts(): array
    {
        return [
            'status' => OpportunityStatus::class,
            'deadline' => 'date:Y-m-d',
            'published_at' => 'datetime',
            'salary_min' => 'integer',
            'salary_max' => 'integer',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function poster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', OpportunityStatus::Active)
            ->where('moderation_status', 'approved')
            ->where(fn (Builder $open) => $open->whereNull('deadline')->orWhereDate('deadline', '>=', today()));
    }

    public function scopeForCompany(Builder $query, Company|int $company): Builder
    {
        return $query->where('company_id', $company instanceof Company ? $company->id : $company);
    }

    public function isOpen(): bool
    {
        return $this->status === OpportunityStatus::Active
            && $this->moderation_status === 'approved'
            && ($this->deadline === null || $this->deadline->gte(today()));
    }
}
