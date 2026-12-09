<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\School;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    /**
     * Display a listing of the users.
     */
    public function index()
    {
        $users = User::latest()->paginate(10);
        $schools = School::all();

        return view('users.index', [
            'users' => $users,
            'schools' => $schools,
            'totalUsers' => User::count(),
            'systemAdminsCount' => User::where('role', User::ROLE_SUPER_ADMIN)->count(),
            'adminsCount' => User::where('role', User::ROLE_ADMIN)->count(),
        ]);
    }

    /**
     * Store a newly created user in storage.
     */
    public function store(Request $request)
    {
        // Ensure UI values like 'Deactivated' map correctly to the database 'inactive' state
        if (strtolower($request->input('status')) === 'deactivated') {
            $request->merge(['status' => 'inactive']);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email:rfc,dns|unique:users,email',
            'role' => 'required|integer|in:0,1',
            'status' => 'required|string|in:active,inactive',
            'department' => $this->departmentRule(),
            'password' => 'required|string|min:8|confirmed',
        ], ['department.required_if' => 'An Admin must belong to a department.']);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'status' => $validated['status'],
            'department' => $validated['department'],
            'password' => Hash::make($validated['password']),
        ]);

        AuditLog::create([
            'user_id' => Auth::id() ?? $user->id,
            'action' => 'User Created',
            'description' => "Created new user: {$user->email}",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('users.index')->with('success', 'User created successfully!');
    }

    /**
     * Update the specified user in storage.
     */
    public function update(Request $request, User $user)
    {
        // Ensure UI values like 'Deactivated' or 'Disabled' map correctly to the database 'inactive' state
        $statusInput = strtolower($request->input('status'));
        if (in_array($statusInput, ['deactivated', 'disabled'])) {
            $request->merge(['status' => 'inactive']);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => "required|email:rfc,dns|unique:users,email,{$user->id}",
            'role' => 'required|integer|in:0,1',
            'status' => 'required|string|in:active,inactive',
            'department' => $this->departmentRule(),
            'password' => 'nullable|string|min:8|confirmed',
        ], ['department.required_if' => 'An Admin must belong to a department.']);

        // Never leave the system without an active Super Admin: nobody could manage users or settings.
        $staysActiveSuperAdmin = (int) $validated['role'] === User::ROLE_SUPER_ADMIN && $validated['status'] === 'active';
        $isLastActiveSuperAdmin = $user->isSuperAdmin() && $user->status === 'active'
            && User::where('role', User::ROLE_SUPER_ADMIN)->where('status', 'active')->whereKeyNot($user->id)->doesntExist();

        if ($isLastActiveSuperAdmin && ! $staysActiveSuperAdmin) {
            throw ValidationException::withMessages([
                'role' => 'At least one active Super Admin must remain.',
            ]);
        }

        $updateData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'status' => $validated['status'],
            'department' => $validated['department'],
        ];

        if (! empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $user->update($updateData);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'User Updated',
            'description' => "Updated user: {$user->email}",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('users.index')->with('success', 'User updated successfully!');
    }

    /**
     * Admins are scoped to their department, so they must have one. Super Admins may have none.
     */
    private function departmentRule(): array
    {
        return ['nullable', 'required_if:role,'.User::ROLE_ADMIN, 'string', 'exists:schools,code'];
    }
}
