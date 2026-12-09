<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    /**
     * Display a listing of the audit logs.
     */
    public function index(Request $request)
    {
        $query = AuditLog::with('user')->latest();

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->input('user_id'));
        }

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->whereLike('action', "%{$search}%")
                    ->orWhereLike('description', "%{$search}%")
                    ->orWhereHas('user', function ($u) use ($search) {
                        $u->whereLike('name', "%{$search}%");
                    });
            });
        }

        $logs = $query->paginate(20);
        $users = User::orderBy('name')->get();

        return view('audit-logs.index', compact('logs', 'users'));
    }
}
