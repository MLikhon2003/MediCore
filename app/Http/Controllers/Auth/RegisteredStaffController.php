<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterStaffRequest;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RegisteredStaffController extends Controller
{
    public function create(): View
    {
        $departments = Department::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('auth.register-staff', [
            'departments' => $departments,
        ]);
    }

    public function store(RegisterStaffRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = DB::transaction(function () use ($data): User {
            $user = User::forceCreate([
                'name' => (string) $data['name'],
                'email' => (string) $data['email'],
                'password' => (string) $data['password'],
                'role' => (string) $data['role'],
                'is_active' => true,
            ]);

            if ($data['role'] === User::ROLE_DOCTOR) {
                Doctor::create([
                    'user_id' => $user->id,
                    'department_id' => (int) $data['department_id'],
                    'qualification' => (string) $data['qualification'],
                    'specialization' => (string) $data['specialization'],
                    'registration_no' => (string) $data['registration_no'],
                    'consultation_fee_bdt' => number_format((float) $data['consultation_fee_bdt'], 2, '.', ''),
                    'is_available' => true,
                ]);
            }

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route($user->dashboardRoute())
            ->with('status', 'Staff workspace account created. Welcome to MediCore Hospital.');
    }
}
