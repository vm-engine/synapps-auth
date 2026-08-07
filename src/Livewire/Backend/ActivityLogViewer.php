<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire\Backend;

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use VmEngine\Synapse\Services\Helper\Breadcrumbs;
use VmEngine\Synapse\Traits\RemembersQueryParams;
use VmEngine\Synapse\Traits\WithSortablePagination;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;
use VmEngine\SynAuth\Services\UserService;

class ActivityLogViewer extends Component
{
    use RemembersQueryParams;
    use WithPagination;
    use WithSortablePagination;

    #[Url()]
    public $search = '';

    #[Url()]
    public $filterUser = null;

    #[Url()]
    public $filterModule = null;

    #[Url()]
    public $filterAction = null;

    #[Url()]
    public $dateFrom = null;

    #[Url()]
    public $dateTo = null;

    protected function rememberedParams(): array
    {
        return ['search', 'filterUser', 'filterModule', 'filterAction', 'dateFrom', 'dateTo', 'sortField', 'sortDirection'];
    }

    protected function allowedSortFields(): array
    {
        return ['created_at', 'action', 'module', 'user_id'];
    }

    public function mount(): void
    {
        // Defaults (WithSortablePagination's own defaults are 'id'/15; sortField/
        // sortDirection are overridden after mount() by RemembersQueryParams if a
        // session value exists).
        $this->perPage = 25;
        $this->sortField = 'created_at';

        // Check if user has permission to view activity logs
        /** @var User $user */
        $user = Auth::user();
        if (! $user->can('auth.activity_log.read')) {
            session()->flash('error', __('synauth::activity.messages.no_permission'));
            $this->redirectRoute(backend_route('home.dashboard', nameOnly: true), navigate: true);
        }

        // Set default date range (last 7 days)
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
        $this->reset(['search', 'filterUser', 'filterModule', 'filterAction']);
        $this->dateFrom = now()->subDays(7)->format('Y-m-d');
        $this->dateTo = now()->format('Y-m-d');
        $this->resetPage();
        $this->forgetRememberedParams();
    }

    public function exportCsv(): void
    {
        // Export current filtered results to CSV
        $activities = $this->getFilteredQuery()->get();

        $filename = 'activity-log-'.now()->format('Y-m-d-His').'.csv';
        $handle = fopen('php://temp', 'w+');

        // CSV headers
        fputcsv($handle, [
            __('synauth::activity.table.user'),
            __('synauth::activity.table.action'),
            __('synauth::activity.table.module'),
            __('synauth::activity.table.feature'),
            __('synauth::activity.table.description'),
            __('synauth::activity.table.ip_address'),
            __('synauth::activity.table.date'),
        ]);

        // CSV rows
        foreach ($activities as $activity) {
            fputcsv($handle, [
                $activity->user->name ?? 'System',
                $activity->action,
                $activity->module ?? '-',
                $activity->feature ?? '-',
                $activity->description ?? '-',
                $activity->ip_address ?? '-',
                $activity->created_at->format('Y-m-d H:i:s'),
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        // Dispatch download event (Livewire v3 uses named parameters)
        $this->dispatch('download-csv',
            filename: $filename,
            content: base64_encode($csv)
        );

        session()->flash('success', __('synauth::activity.messages.exported'));
    }

    public function searchUser($search, UserService $userService)
    {
        // Check permission
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user?->can('auth.activity_log.read')) {
            return response()->json(['results' => []], 403);
        }

        $page = 1;
        $perPage = 100;

        $result = $userService->usersWithActivities($page, $perPage, $search);

        return $result['users']->map(fn ($user) => [
            'value' => $user->id,
            'label' => "{$user->name} ({$user->email})",
        ]);
    }

    protected function getFilteredQuery()
    {
        $query = UserActivity::query()->with('user:id,name,email');

        // Apply search filter (user name, email, description)
        if (! empty($this->search) && strlen($this->search) >= 2) {
            $query->where(function ($q) {
                $q->where('description', 'like', "%{$this->search}%")
                    ->orWhereHas('user', function ($userQuery) {
                        $userQuery->where('name', 'like', "%{$this->search}%")
                            ->orWhere('email', 'like', "%{$this->search}%");
                    });
            });
        }

        // Apply user filter
        if (! empty($this->filterUser)) {
            $query->where('user_id', $this->filterUser);
        }

        // Apply module filter
        if (! empty($this->filterModule)) {
            $query->where('module', $this->filterModule);
        }

        // Apply action filter
        if (! empty($this->filterAction)) {
            $query->where('action', $this->filterAction);
        }

        // Apply date range filter
        if (! empty($this->dateFrom)) {
            $query->whereDate('created_at', '>=', $this->dateFrom);
        }
        if (! empty($this->dateTo)) {
            $query->whereDate('created_at', '<=', $this->dateTo);
        }

        return $query;
    }

    #[Computed()]
    public function activities()
    {
        return $this->getFilteredQuery()
            ->orderBy($this->validatedSortField(), $this->validatedSortDirection())
            ->paginate($this->perPage)
            ->onEachSide(1);
    }

    #[Computed()]
    public function users()
    {
        // Get unique users who have activity logs
        return User::whereHas('activities')
            ->orderBy('name', 'asc')
            ->get(['id', 'name', 'email']);
    }

    #[Computed()]
    public function modules()
    {
        // Get unique modules from activity logs
        return UserActivity::query()
            ->select('module')
            ->distinct()
            ->whereNotNull('module')
            ->orderBy('module')
            ->pluck('module');
    }

    #[Computed()]
    public function actions()
    {
        // Get unique actions from activity logs
        return UserActivity::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');
    }

    public function render()
    {
        synav()->setActiveMenu('auth.activity_log');

        $breadcrumbs = Breadcrumbs::make(
            label: __('auth::menu.be.auth'),
            icon: 'fa-solid fa-users-gear',
        )->add(
            label: __('synauth::activity.title'),
            icon: 'fa-solid fa-clock-rotate-left',
        );

        return view('synauth::livewire.backend.activity-log-viewer', [
            'breadcrumbs' => $breadcrumbs,
        ])->title(page_title(__('synauth::activity.title')));
    }
}
