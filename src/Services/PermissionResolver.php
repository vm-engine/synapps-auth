<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use VmEngine\SynAuth\Models\RolePermission;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserPermission;

class PermissionResolver
{
    public function __construct(
        private readonly ConditionEvaluator $conditionEvaluator,
    ) {}

    /**
     * Resolve whether $user may perform $action on module.feature[.subFeature],
     * checking (in order): dev bypass, direct deny, direct allow, role grant,
     * default deny. Each tier prefers an exact match over a '*' wildcard match.
     *
     * $subject is optional context (e.g. the model being acted on) used to
     * evaluate any row-level condition; a row with a condition only counts if
     * $subject is given AND the condition passes against it (fails closed).
     */
    public function resolve(
        User $user,
        string $module,
        string $feature,
        ?string $subFeature,
        string $action,
        mixed $subject = null,
    ): PermissionResult {
        if ($user->isDev()) {
            return new PermissionResult(true, 'dev_bypass', 'dev_bypass');
        }

        $deny = $this->mostSpecificMatch(
            UserPermission::where('user_id', $user->id)
                ->where('type', 'deny')
                ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now())),
            $module,
            $feature,
            $subFeature,
            $action,
            $user,
            $subject,
        );
        if ($deny !== null) {
            return new PermissionResult(false, 'direct_deny', 'direct_deny', $deny->id);
        }

        $allow = $this->mostSpecificMatch(
            UserPermission::where('user_id', $user->id)
                ->where('type', 'allow')
                ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now())),
            $module,
            $feature,
            $subFeature,
            $action,
            $user,
            $subject,
        );
        if ($allow !== null) {
            return new PermissionResult(true, 'direct_allow', 'direct_allow', $allow->id);
        }

        $roleIds = $user->roles->pluck('id')->all();
        if ($roleIds !== []) {
            $role = $this->mostSpecificMatch(
                RolePermission::whereIn('role_id', $roleIds),
                $module,
                $feature,
                $subFeature,
                $action,
                $user,
                $subject,
            );
            if ($role !== null) {
                return new PermissionResult(true, 'role', 'role', $role->role_id);
            }
        }

        return new PermissionResult(false, 'default_deny', 'default_deny');
    }

    /**
     * Find the most specific row in $query matching the ability: an exact
     * module/feature/sub-feature match outranks a '*' wildcard match. Rows
     * whose condition fails (or that have a condition but no $subject) are
     * dropped before specificity is considered.
     *
     * Preserves the legacy "any" feature convention: when $feature === 'any',
     * every row in the module matches, regardless of feature/sub-feature.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return TModel|null
     */
    private function mostSpecificMatch(
        Builder $query,
        string $module,
        string $feature,
        ?string $subFeature,
        string $action,
        User $user,
        mixed $subject,
    ): ?Model {
        $query->where('can_'.$action, true)
            ->where(fn (Builder $q) => $q->where('module_slug', $module)->orWhere('module_slug', '*'));

        if ($feature !== 'any') {
            $query->where(fn (Builder $q) => $q->where('feature_slug', $feature)->orWhere('feature_slug', '*'))
                ->where(fn (Builder $q) => $q->where('sub_feature_slug', $subFeature)->orWhere('sub_feature_slug', '*'));
        }

        return $query->get()
            ->filter(fn (Model $row) => $this->conditionPasses($row, $subject, $user))
            ->sortBy(fn (Model $row) => ($row->module_slug === '*' ? 1 : 0)
                + ($row->feature_slug === '*' ? 1 : 0)
                + ($row->sub_feature_slug === '*' ? 1 : 0))
            ->first();
    }

    private function conditionPasses(Model $row, mixed $subject, User $user): bool
    {
        $condition = $row->condition ?? null;

        if ($condition === null) {
            return true;
        }

        if ($subject === null) {
            return false;
        }

        return $this->conditionEvaluator->evaluate($condition, $subject, $user);
    }
}
