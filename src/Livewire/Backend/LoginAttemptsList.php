<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire\Backend;

use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use VmEngine\Synapse\Services\Helper\Breadcrumbs;
use VmEngine\Synapse\Traits\RemembersQueryParams;
use VmEngine\Synapse\Traits\WithSortablePagination;
use VmEngine\SynAuth\Models\LoginAttempt;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Services\FailureReasonResolver;
use VmEngine\SynAuth\Services\LoginAttemptService;
use VmEngine\SynAuth\Services\UserService;

class LoginAttemptsList extends Component
{
    use RemembersQueryParams;
    use WithPagination;
    use WithSortablePagination;

    #[Url()]
    public string $search = '';

    #[Url()]
    public int|string|null $filterUser = null;

    #[Url()]
    public ?string $filterReason = null;

    #[Url()]
    public ?string $dateFrom = null;

    #[Url()]
    public ?string $dateTo = null;

    /**
     * @return list<string>
     */
    protected function rememberedParams(): array
    {
        return ['search', 'filterUser', 'filterReason', 'dateFrom', 'dateTo', 'sortField', 'sortDirection'];
    }

    /**
     * @return list<string>
     */
    protected function allowedSortFields(): array
    {
        return ['attempted_at', 'email'];
    }

    public function mount(): void
    {
        // Defaults (WithSortablePagination's own defaults are 'id'/15; sortField/
        // sortDirection are overridden after mount() by RemembersQueryParams if a
        // session value exists).
        $this->perPage = 25;
        $this->sortField = 'attempted_at';

        /** @var User $user */
        $user = Auth::user();
        if (! $user->can('auth.login_attempts.read')) {
            session()->flash('error', __('synauth::login_attempts.messages.no_permission'));
            $this->redirectRoute(backend_route('home.dashboard', nameOnly: true), navigate: true);
        }

        if (! $this->dateFrom) {
            $this->dateFrom = now()->subDays(7)->format('Y-m-d');
        }
        if (! $this->dateTo) {
            $this->dateTo = now()->format('Y-m-d');
        }
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'filterUser', 'filterReason']);
        $this->dateFrom = now()->subDays(7)->format('Y-m-d');
        $this->dateTo = now()->format('Y-m-d');
        $this->resetPage();
        $this->forgetRememberedParams();
    }

    /**
     * @return JsonResponse|Collection<int, array{value: int, label: non-falsy-string}>
     */
    public function searchUser(string $search, UserService $userService): JsonResponse|Collection
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user?->can('auth.login_attempts.read')) {
            return response()->json(['results' => []], 403);
        }

        $result = $userService->usersWithActivities(1, 100, $search);

        return $result['users']->map(fn (User $user) => [
            'value' => $user->id,
            'label' => "{$user->name} ({$user->email})",
        ]);
    }

    /**
     * @return LengthAwarePaginator<int, LoginAttempt>
     */
    #[Computed()]
    public function attempts(): LengthAwarePaginator
    {
        return app(LoginAttemptService::class)->paginateFailed(
            search: $this->search,
            userId: $this->filterUser,
            reason: $this->filterReason,
            dateFrom: $this->dateFrom,
            dateTo: $this->dateTo,
            sortField: $this->validatedSortField(),
            sortDirection: $this->validatedSortDirection(),
            perPage: $this->perPage,
        );
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    #[Computed()]
    public function reasonOptions(): array
    {
        return app(FailureReasonResolver::class)->options();
    }

    /**
     * @return array{label: string, color: string}
     */
    public function reasonBadge(?string $failureReason): array
    {
        return app(FailureReasonResolver::class)->resolve($failureReason);
    }

    public function render(): View
    {
        synav()->setActiveMenu('auth.login_attempts');

        $breadcrumbs = Breadcrumbs::make(
            label: __('auth::menu.be.auth'),
            icon: 'ph ph-user-gear',
        )->add(
            label: __('synauth::login_attempts.title'),
            icon: 'ph ph-warning',
        );

        return view('synauth::livewire.backend.login-attempts-list', [
            'breadcrumbs' => $breadcrumbs,
        ])->title(page_title(__('synauth::login_attempts.title')));
    }
}
