<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        $totalUsers = User::count();

        $totalProjectManagers = User::where('role', 'project_manager')->count();

        $totalEmployees = User::where('role', 'employee')->count();

        $totalActiveUsers = User::where('status', 'active')->count();

        $recentUsers = User::latest()
            ->take(5)
            ->get();

        return view('admin.dashboard', [
            'totalUsers' => $totalUsers,
            'totalProjectManagers' => $totalProjectManagers,
            'totalEmployees' => $totalEmployees,
            'totalActiveUsers' => $totalActiveUsers,
            'recentUsers' => $recentUsers,
        ]);
    }

    /**
     * Tampilkan halaman User Management.
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'role' => ['nullable', Rule::in(['admin', 'project_manager', 'employee'])],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'email_status' => ['nullable', Rule::in(['missing', 'pending', 'verified'])],
        ]);
        $search = $validated['search'] ?? '';

        $users = User::query()
            ->with('department')
            ->when($search, function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query
                        ->where('name', 'like', '%'.$search.'%')
                        ->orWhere('username', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->when($validated['role'] ?? null, function ($query, string $role): void {
                $query->where('role', $role);
            })
            ->when($validated['status'] ?? null, function ($query, string $status): void {
                $query->where('status', $status);
            })
            ->when(($validated['email_status'] ?? null) === 'missing', function ($query): void {
                $query->whereNull('email');
            })
            ->when(($validated['email_status'] ?? null) === 'pending', function ($query): void {
                $query->whereNotNull('email')->whereNull('email_verified_at');
            })
            ->when(($validated['email_status'] ?? null) === 'verified', function ($query): void {
                $query->whereNotNull('email')->whereNotNull('email_verified_at');
            })
            ->orderBy('name')
            ->get();

        return view('admin.users.index', [
            'users' => $users,
            'filters' => [
                'search' => $search,
                'role' => $validated['role'] ?? '',
                'status' => $validated['status'] ?? '',
                'email_status' => $validated['email_status'] ?? '',
            ],
        ]);
    }

    /**
     * Tampilkan halaman tambah user.
     */
    public function create(): View
    {
        return view('admin.users.create', [
            'departments' => Department::query()->orderBy('name')->get(),
        ]);
    }

    /**
     * Simpan user baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'username' => [
                'required',
                'string',
                'max:50',
                'regex:/^[a-zA-Z0-9._-]+$/',
                'unique:users,username',
            ],
            'email' => ['prohibited'],
            'role' => [
                'required',
                Rule::in([
                    'project_manager',
                    'employee',
                ]),
            ],
            'department_id' => [
                'required',
                'integer',
                Rule::exists('departments', 'id'),
            ],
            'skills' => [
                'nullable',
                'string',
                'max:1000',
            ],
            'phone' => [
                'nullable',
                'string',
                'max:30',
            ],
            'joined_at' => [
                'nullable',
                'date',
            ],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',

            'username.required' => 'Username wajib diisi.',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, tanda hubung, dan garis bawah.',
            'username.unique' => 'Username sudah digunakan.',

            'role.required' => 'Role wajib dipilih.',
        ]);

        $temporaryPassword = $this->generateTemporaryPassword();

        $user = User::create([
            'name' => $validated['name'],
            'username' => strtolower($validated['username']),
            'email' => null,
            'role' => $validated['role'],
            'department_id' => $validated['department_id'],
            'skills' => $validated['skills'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'joined_at' => $validated['joined_at'] ?? null,
            'password' => $temporaryPassword,
            'status' => 'active',
            'must_change_password' => true,
        ]);

        return redirect()
            ->route('admin.users.show', $user)
            ->with(
                'success',
                'Akun pengguna berhasil dibuat.'
            )
            ->with(
                'credentials',
                $this->credentials(
                    $user,
                    $temporaryPassword
                )
            );
    }

    /**
     * Tampilkan detail user.
     */
    public function show(User $user): View
    {
        return view('admin.users.show', [
            'user' => $user,
        ]);
    }

    /**
     * Tampilkan halaman edit user.
     */
    public function edit(User $user): View
    {
        return view('admin.users.edit', [
            'user' => $user,
            'departments' => Department::query()->orderBy('name')->get(),
        ]);
    }

    /**
     * Update data user.
     */
    public function update(
        Request $request,
        User $user
    ): RedirectResponse {
        /*
        |--------------------------------------------------------------------------
        | Administrator Protection
        |--------------------------------------------------------------------------
        |
        | Administrator boleh mengubah informasi profil,
        | tetapi role Administrator tidak boleh diubah
        | melalui User Management.
        |
        */

        $allowedRoles = $user->role === 'admin'
            ? ['admin']
            : [
                'project_manager',
                'employee',
            ];

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'username' => [
                'required',
                'string',
                'max:50',
                'regex:/^[a-zA-Z0-9._-]+$/',
                Rule::unique(
                    'users',
                    'username'
                )->ignore($user->id),
            ],
            'email' => [
                'nullable',
                'string',
                'email',
                'max:255',
                Rule::unique(
                    'users',
                    'email'
                )->ignore($user->id),
            ],
            'role' => [
                'required',
                Rule::in($allowedRoles),
            ],
            'department_id' => [
                Rule::requiredIf($user->role !== 'admin'),
                'nullable',
                'integer',
                Rule::exists('departments', 'id'),
            ],
            'skills' => [
                'nullable',
                'string',
                'max:1000',
            ],
            'phone' => [
                'nullable',
                'string',
                'max:30',
            ],
            'joined_at' => [
                'nullable',
                'date',
            ],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',

            'username.required' => 'Username wajib diisi.',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, tanda hubung, dan garis bawah.',
            'username.unique' => 'Username sudah digunakan.',

            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan.',

            'role.required' => 'Role wajib dipilih.',
        ]);

        $email = ($validated['email'] ?? null) ?: null;
        $emailWasChanged = $user->email !== $email;

        if ($emailWasChanged) {
            $user->email_verified_at = null;
            $user->save();
        }

        $user->update([
            'name' => $validated['name'],
            'username' => strtolower($validated['username']),
            'email' => $email,
            'role' => $validated['role'],
            'department_id' => $validated['department_id'] ?? null,
            'skills' => $validated['skills'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'joined_at' => $validated['joined_at'] ?? null,
        ]);

        return redirect()
            ->route('admin.users.show', $user)
            ->with(
                'success',
                'Data pengguna berhasil diperbarui.'
            );
    }

    /**
     * Aktifkan / nonaktifkan akun user.
     */
    public function toggleStatus(User $user): RedirectResponse
    {
        /*
        |--------------------------------------------------------------------------
        | Administrator Protection
        |--------------------------------------------------------------------------
        |
        | Akun Administrator tidak boleh dinonaktifkan
        | melalui User Management.
        |
        */

        if ($user->role === 'admin') {
            return redirect()
                ->route('admin.users.show', $user)
                ->with(
                    'error',
                    'Akun Administrator tidak dapat dinonaktifkan.'
                );
        }

        $newStatus = $user->status === 'active'
            ? 'inactive'
            : 'active';

        $user->update([
            'status' => $newStatus,
        ]);

        $message = $newStatus === 'active'
            ? 'Akun pengguna berhasil diaktifkan.'
            : 'Akun pengguna berhasil dinonaktifkan.';

        return redirect()
            ->route('admin.users.show', $user)
            ->with('success', $message);
    }

    /**
     * Reset password user.
     */
    public function resetPassword(
        User $user
    ): RedirectResponse {
        if ($user->role === 'admin') {
            return redirect()
                ->route('admin.users.show', $user)
                ->with(
                    'error',
                    'Password Administrator tidak dapat direset melalui User Management.'
                );
        }

        $temporaryPassword = $this->generateTemporaryPassword();

        $user->update([
            'password' => $temporaryPassword,
            'must_change_password' => true,
        ]);

        return redirect()
            ->route('admin.users.show', $user)
            ->with(
                'success',
                'Password sementara baru berhasil dibuat.'
            )
            ->with(
                'credentials',
                $this->credentials(
                    $user,
                    $temporaryPassword
                )
            );
    }

    public function departmentsIndex(): View
    {
        return view('admin.departments.index', [
            'departments' => Department::query()
                ->withCount('users')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function departmentsStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:departments,name'],
        ]);

        Department::create($validated);

        return redirect()
            ->route('admin.departments.index')
            ->with('success', 'Departemen berhasil ditambahkan.');
    }

    public function departmentsUpdate(Request $request, Department $department): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('departments', 'name')->ignore($department->id),
            ],
        ]);

        $department->update($validated);

        return redirect()
            ->route('admin.departments.index')
            ->with('success', 'Departemen berhasil diperbarui.');
    }

    public function departmentsDestroy(Department $department): RedirectResponse
    {
        if ($department->users()->exists()) {
            return redirect()
                ->route('admin.departments.index')
                ->with('error', 'Departemen tidak dapat dihapus karena masih digunakan oleh akun pengguna.');
        }

        $department->delete();

        return redirect()
            ->route('admin.departments.index')
            ->with('success', 'Departemen berhasil dihapus.');
    }

    /**
     * Generate password sementara.
     */
    private function generateTemporaryPassword(): string
    {
        return 'PHub-'
            .Str::upper(Str::random(4))
            .random_int(1000, 9999);
    }

    /**
     * Data kredensial untuk ditampilkan sekali.
     */
    private function credentials(
        User $user,
        string $password
    ): array {
        return [
            'name' => $user->name,
            'username' => $user->username,
            'password' => $password,
        ];
    }
}
