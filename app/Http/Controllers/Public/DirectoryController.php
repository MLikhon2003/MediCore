<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\DoctorShift;
use App\Services\SerialBookingService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DirectoryController extends Controller
{
    public function __construct(private readonly SerialBookingService $serialBookingService) {}

    public function index(Request $request): View
    {
        $departments = Department::query()
            ->where('is_active', true)
            ->withCount(['doctors' => static fn ($q) => $q->where('is_available', true)])
            ->orderBy('name')
            ->get();
        $currencies = Currency::query()->where('is_active', true)->orderByDesc('is_primary')->get();

        $selectedCurrencyCode = strtoupper((string) $request->query('currency', 'BDT'));
        $activeCurrency = $currencies->firstWhere('code', $selectedCurrencyCode)
            ?? $currencies->firstWhere('is_primary', true);

        $targetDate = $this->resolveTargetDate($request->query('date'), $request->query('day'));
        $doctors = $this->queryDoctors($request, $targetDate, $activeCurrency);

        return view('public.doctors', [
            'departments' => $departments,
            'currencies' => $currencies,
            'activeCurrency' => $activeCurrency,
            'doctors' => $doctors,
            'targetDate' => $targetDate,
            'filters' => [
                'q' => (string) $request->query('q', ''),
                'department_id' => $request->query('department_id', ''),
                'day' => $request->query('day', ''),
                'currency' => $activeCurrency?->code ?? 'BDT',
                'date' => $targetDate,
            ],
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $currencies = Currency::query()->where('is_active', true)->get();
        $selectedCode = strtoupper((string) $request->query('currency', 'BDT'));
        $activeCurrency = $currencies->firstWhere('code', $selectedCode)
            ?? $currencies->firstWhere('is_primary', true);

        $targetDate = $this->resolveTargetDate($request->query('date'), $request->query('day'));
        $doctors = $this->queryDoctors($request, $targetDate, $activeCurrency);

        return response()->json([
            'currency' => $activeCurrency?->code ?? 'BDT',
            'date' => $targetDate,
            'data' => $doctors,
        ]);
    }

    public function availability(Request $request, DoctorShift $shift): JsonResponse
    {
        $date = $this->resolveTargetDate($request->query('date'), (string) $shift->day_of_week);

        return response()->json($this->serialBookingService->getAvailability($shift, $date));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function queryDoctors(Request $request, string $targetDate, ?Currency $currency): array
    {
        $q = trim((string) $request->query('q', ''));
        $departmentId = $request->query('department_id');
        $day = $request->query('day');

        $query = Doctor::query()
            ->with([
                'user:id,name,is_active',
                'department:id,name,slug',
                'shifts' => static fn ($shiftQuery) => $shiftQuery->where('is_active', true)->orderBy('day_of_week')->orderBy('start_time'),
            ])
            ->where('is_available', true)
            ->whereHas('user', static fn ($userQuery) => $userQuery->where('is_active', true));

        if ($q !== '') {
            $query->where(static function ($sub) use ($q): void {
                $sub->where('specialization', 'like', "%{$q}%")
                    ->orWhere('qualification', 'like', "%{$q}%")
                    ->orWhereHas('user', static fn ($u) => $u->where('name', 'like', "%{$q}%"))
                    ->orWhereHas('department', static fn ($d) => $d->where('name', 'like', "%{$q}%"));
            });
        }

        if ($departmentId !== null && $departmentId !== '') {
            $query->where('department_id', (int) $departmentId);
        }

        if ($day !== null && $day !== '') {
            $dayInt = (int) $day;
            $query->whereHas('shifts', static fn ($s) => $s->where('is_active', true)->where('day_of_week', $dayInt));
        }

        $rate = (float) ($currency?->rate_from_bdt ?? 1.0);
        $symbol = $currency?->symbol ?? '৳';
        $code = $currency?->code ?? 'BDT';
        $targetDayOfWeek = Carbon::parse($targetDate)->dayOfWeek;

        return $query->orderBy('id')->get()->map(function (Doctor $doctor) use ($rate, $symbol, $code, $targetDate, $targetDayOfWeek, $day): array {
            $feeBdt = (float) $doctor->consultation_fee_bdt;
            $feeConverted = round($feeBdt * $rate, 2);

            $matchingShifts = $doctor->shifts->filter(function (DoctorShift $shift) use ($day, $targetDayOfWeek): bool {
                if ($day !== null && $day !== '') {
                    return (int) $shift->day_of_week === (int) $day;
                }

                return (int) $shift->day_of_week === $targetDayOfWeek;
            });

            if ($matchingShifts->isEmpty()) {
                $matchingShifts = $doctor->shifts->take(2);
            }

            $shifts = $matchingShifts->values()->map(function (DoctorShift $shift) use ($targetDate): array {
                $shiftDate = Carbon::parse($targetDate)->dayOfWeek === (int) $shift->day_of_week
                    ? $targetDate
                    : Carbon::now()->next((int) $shift->day_of_week)->toDateString();

                $availability = $this->serialBookingService->getAvailability($shift, $shiftDate);

                return [
                    'id' => $shift->id,
                    'day_of_week' => $shift->day_of_week,
                    'shift_name' => $shift->shift_name,
                    'start_time' => substr((string) $shift->start_time, 0, 5),
                    'end_time' => substr((string) $shift->end_time, 0, 5),
                    'date' => $availability['date'],
                    'limit' => $availability['limit'],
                    'booked' => $availability['booked'],
                    'remaining' => $availability['remaining'],
                    'next_serial' => $availability['next_serial'],
                    'status' => $availability['status'],
                ];
            })->all();

            return [
                'id' => $doctor->id,
                'name' => $doctor->user?->name ?? 'Specialist',
                'department' => $doctor->department?->name ?? 'General',
                'department_id' => $doctor->department_id,
                'qualification' => $doctor->qualification,
                'specialization' => $doctor->specialization,
                'registration_no' => $doctor->registration_no,
                'bio' => $doctor->bio,
                'avatar_path' => $doctor->avatar_path,
                'fee_bdt' => $feeBdt,
                'fee_converted' => $feeConverted,
                'currency_symbol' => $symbol,
                'currency' => $code,
                'shifts' => $shifts,
                'all_shifts' => $doctor->shifts->map(fn (DoctorShift $s) => [
                    'id' => $s->id,
                    'day_of_week' => $s->day_of_week,
                    'shift_name' => $s->shift_name,
                    'start_time' => substr((string) $s->start_time, 0, 5),
                    'end_time' => substr((string) $s->end_time, 0, 5),
                ])->values()->all(),
            ];
        })->all();
    }

    private function resolveTargetDate(mixed $dateParam, mixed $dayParam): string
    {
        if (is_string($dateParam) && trim($dateParam) !== '') {
            return Carbon::parse($dateParam)->toDateString();
        }

        if ($dayParam !== null && $dayParam !== '') {
            $dayInt = max(0, min(6, (int) $dayParam));
            $today = Carbon::today();

            return $today->dayOfWeek === $dayInt
                ? $today->toDateString()
                : $today->next($dayInt)->toDateString();
        }

        return Carbon::today()->toDateString();
    }
}
