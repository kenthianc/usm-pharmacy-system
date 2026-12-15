<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class AdminAuditController extends Controller
{
    /**
     * Display searchable and filterable system audit logs.
     */
    public function index(Request $request): View
    {
        $search = $request->query('search');
        $module = $request->query('module');
        $action = $request->query('action');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $role = $request->query('role');

        $query = AuditLog::with('user')->latest();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        if ($module) {
            $query->where('module', $module);
        }

        if ($action) {
            $query->where('action', $action);
        }

        if ($role) {
            $query->where(function ($query) use ($role) {
                $query->whereJsonContains('metadata->actor_roles', $role)
                    ->orWhere(fn ($legacy) => $legacy->whereNull('metadata->actor_roles')
                        ->whereHas('user.roles', fn ($roles) => $roles->where('name', $role)));
            });
        }

        if ($startDate) {
            $query->whereDate('created_at', '>=', $startDate);
        }

        if ($endDate) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        $logs = $query->paginate(20)->withQueryString();

        $modules = AuditLog::select('module')->distinct()->pluck('module');
        $actions = AuditLog::select('action')->distinct()->pluck('action');

        $roles = Role::orderBy('name')->pluck('name');

        return view('admin.audit-logs', compact('logs', 'modules', 'actions', 'roles', 'role', 'search', 'module', 'action', 'startDate', 'endDate'));
    }
}
