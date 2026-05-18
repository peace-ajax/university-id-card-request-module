<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;

class CheckRole
{
    public function handle(Request $request, Closure $next, ...$roles)
    {
        $user = $request->user();

        // Get the user's active role names
        $userRoles = $user->roles()
            ->where('is_active', 1)
            ->with('role')
            ->get()
            ->pluck('role.role_name')
            ->toArray();

        // Check if any of the required roles match
        foreach ($roles as $role) {
            if (in_array($role, $userRoles)) {
                return $next($request);
            }
        }

        return response()->json([
            'success' => false,
            'message' => 'You do not have permission to perform this action.',
        ], 403);
    }
}
