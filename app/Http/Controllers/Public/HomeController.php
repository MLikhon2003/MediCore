<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Models\Department;
use App\Models\Doctor;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request): View
    {
        $departments = Department::query()
            ->where('is_active', true)
            ->withCount(['doctors' => static fn ($q) => $q->where('is_available', true)])
            ->orderBy('id')
            ->get();

        $doctors = Doctor::query()
            ->with(['user:id,name', 'department:id,name,slug'])
            ->where('is_available', true)
            ->orderBy('id')
            ->get();

        $currencies = Currency::query()
            ->where('is_active', true)
            ->orderByDesc('is_primary')
            ->get();

        $selectedCurrencyCode = strtoupper((string) $request->query('currency', 'BDT'));
        $activeCurrency = $currencies->firstWhere('code', $selectedCurrencyCode)
            ?? $currencies->firstWhere('is_primary', true);

        return view('public.home', [
            'departments' => $departments,
            'doctors' => $doctors,
            'currencies' => $currencies,
            'activeCurrency' => $activeCurrency,
        ]);
    }
}
