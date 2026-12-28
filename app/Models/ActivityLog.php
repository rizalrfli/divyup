<?php

namespace App\Models;

use App\Enums\LogAction;
use App\Enums\LogModule;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable(['project_id', 'actor_id', 'action', 'detail'])]
class ActivityLog extends Model
{
    public static function record(LogAction $action, ?User $actor, ?string $detail = null, ?Project $project = null): self
    {
        return self::create([
            'project_id' => $project?->id,
            'actor_id' => $actor?->id,
            'action' => $action->value,
            // Kolom detail varchar(255); PostgreSQL menolak teks yang lebih panjang.
            'detail' => $detail === null ? null : Str::limit($detail, 250),
        ]);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /** Admin melihat semua log; tim hanya log proyeknya dan login miliknya sendiri. */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->isAdmin()) {
            return;
        }

        $query->where(fn (Builder $query) => $query
            ->whereHas('project', fn (Builder $project) => $project->where('team_id', $user->id))
            ->orWhere(fn (Builder $own) => $own->whereNull('project_id')->where('actor_id', $user->id)));
    }

    public function scopeInModule(Builder $query, ?LogModule $module): void
    {
        if ($module) {
            $query->whereIn('action', $module->actions());
        }
    }

    public function actionLabel(): string
    {
        return LogAction::tryFrom($this->action)?->label() ?? $this->action;
    }

    public function moduleLabel(): string
    {
        return LogAction::tryFrom($this->action)?->module()->label() ?? '-';
    }
}
