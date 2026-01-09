<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use VmEngine\SynAuth\Models\User;

class UserSearchController extends Controller
{
    /**
     * Search users for Select2 AJAX.
     */
    public function __invoke(Request $request): JsonResponse
    {
        // Check permission
        if (! Auth::user()?->can('auth.activity_log.read')) {
            return response()->json(['results' => []], 403);
        }

        $search = $request->get('q', '');
        $page = (int) $request->get('page', 1);
        $perPage = 20;

        $query = User::query()
            ->select(['id', 'name', 'email'])
            ->when($search, function ($q, $search) {
                $q->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->whereHas('activities') // Only users who have activity logs
            ->orderBy('name', 'asc');

        $total = $query->count();
        $users = $query->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        return response()->json([
            'results' => $users->map(fn ($user) => [
                'id' => $user->id,
                'text' => "{$user->name} ({$user->email})",
            ]),
            'pagination' => [
                'more' => ($page * $perPage) < $total,
            ],
        ]);
    }
}
