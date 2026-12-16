<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Doctor;
use App\Models\DoctorShift;
use App\Models\DoctorShiftCounter;
use App\Models\Patient;
use App\Models\User;
use App\Services\SerialBookingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class SerialBookingConcurrencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_atomic_serial_booking_lazy_initializes_counter_and_prevents_duplicates(): void
    {
        [$doctor, $shift, $patientUser, $patient] = $this->seedDoctorAndPatient(limit: 2);
        $targetDate = Carbon::today()->next($shift->day_of_week)->toDateString();

        $service = app(SerialBookingService::class);
        $first = $service->bookSerial($patient, $doctor, $shift, $targetDate, 'online', 'Checkup');

        $this->assertSame(1, $first->serial_number);
        $this->assertSame('#01', $first->formattedSerial());
        $this->assertDatabaseHas('doctor_shift_counters', [
            'doctor_id' => $doctor->id,
            'doctor_shift_id' => $shift->id,
            'patient_limit' => 2,
            'last_issued_serial' => 1,
            'active_bookings_count' => 1,
        ]);

        // Same patient cannot double-book the exact same shift & date.
        $this->expectException(ValidationException::class);
        $service->bookSerial($patient, $doctor, $shift, $targetDate, 'online', 'Duplicate');
    }

    public function test_capacity_limit_enforced_and_cancellation_reopens_capacity_without_renumbering(): void
    {
        [$doctor, $shift, $patient1User, $patient1] = $this->seedDoctorAndPatient(limit: 2);
        $patient2 = $this->createPatient('PAT-2026-00012', 'patient2@medicore.local');
        $patient3 = $this->createPatient('PAT-2026-00013', 'patient3@medicore.local');

        $targetDate = Carbon::today()->next($shift->day_of_week)->toDateString();
        $service = app(SerialBookingService::class);

        $appt1 = $service->bookSerial($patient1, $doctor, $shift, $targetDate, 'online');
        $appt2 = $service->bookSerial($patient2, $doctor, $shift, $targetDate, 'walk_in');

        $this->assertSame(1, $appt1->serial_number);
        $this->assertSame(2, $appt2->serial_number);

        // Third booking hits 409 capacity error.
        try {
            $service->bookSerial($patient3, $doctor, $shift, $targetDate, 'online');
            $this->fail('Expected HttpException 409 when shift is full.');
        } catch (HttpException $e) {
            $this->assertSame(409, $e->getStatusCode());
        }

        // Cancel appt1 >= 2 hours prior -> active_bookings_count drops 2 -> 1, last_issued_serial stays 2.
        Carbon::setTestNow(Carbon::parse("{$targetDate} 09:00:00")->subHours(3));
        $service->cancelAppointment($appt1);
        Carbon::setTestNow();

        $counter = DoctorShiftCounter::where('doctor_shift_id', $shift->id)->firstOrFail();
        $this->assertSame(1, $counter->active_bookings_count);
        $this->assertSame(2, $counter->last_issued_serial);

        // Next booking receives #03 without shifting appt2's #02.
        $appt3 = $service->bookSerial($patient3, $doctor, $shift, $targetDate, 'online');
        $this->assertSame(3, $appt3->serial_number);
        $this->assertSame(2, $appt2->fresh()->serial_number);
    }

    public function test_online_cancellation_is_blocked_within_two_hours_of_shift_start(): void
    {
        [$doctor, $shift, $patientUser, $patient] = $this->seedDoctorAndPatient(limit: 10);
        $targetDate = Carbon::today()->next($shift->day_of_week)->toDateString();

        $service = app(SerialBookingService::class);
        $appt = $service->bookSerial($patient, $doctor, $shift, $targetDate, 'online');

        // 1h 30m before 09:00 shift start => blocked!
        Carbon::setTestNow(Carbon::parse("{$targetDate} 07:30:00"));

        $this->assertFalse($service->canPatientCancelOnline($appt));

        $response = $this->actingAs($patientUser)
            ->post(route('patient.appointments.cancel', $appt));

        $response->assertStatus(422);
        $this->assertSame('booked', $appt->fresh()->status);

        Carbon::setTestNow();
    }

    public function test_doctor_cannot_lower_shift_limit_below_active_bookings(): void
    {
        [$doctor, $shift, $patientUser, $patient1] = $this->seedDoctorAndPatient(limit: 5);
        $patient2 = $this->createPatient('PAT-2026-00022', 'p2@medicore.local');
        $targetDate = Carbon::today()->next($shift->day_of_week)->toDateString();

        $service = app(SerialBookingService::class);
        $service->bookSerial($patient1, $doctor, $shift, $targetDate, 'online');
        $service->bookSerial($patient2, $doctor, $shift, $targetDate, 'online');

        $response = $this->actingAs($doctor->user)
            ->from(route('doctor.shifts'))
            ->put(route('doctor.shifts.update', $shift), [
                'day_of_week' => $shift->day_of_week,
                'shift_name' => $shift->shift_name,
                'start_time' => '09:00',
                'end_time' => '13:00',
                'default_patient_limit' => 1,
                'is_active' => 1,
            ]);

        $response->assertRedirect(route('doctor.shifts'));
        $response->assertSessionHasErrors('default_patient_limit');
    }

    /**
     * @return array{0: Doctor, 1: DoctorShift, 2: User, 3: Patient}
     */
    private function seedDoctorAndPatient(int $limit): array
    {
        $dept = Department::create([
            'name' => 'Cardiology',
            'slug' => 'cardiology-'.uniqid(),
            'is_active' => true,
        ]);

        $docUser = User::forceCreate([
            'name' => 'Dr. Test Heart',
            'email' => 'doc-'.uniqid().'@medicore.local',
            'password' => Hash::make('password'),
            'role' => User::ROLE_DOCTOR,
            'is_active' => true,
        ]);

        $doctor = Doctor::create([
            'user_id' => $docUser->id,
            'department_id' => $dept->id,
            'qualification' => 'MBBS, FCPS',
            'specialization' => 'Cardiology',
            'registration_no' => 'REG-'.uniqid(),
            'consultation_fee_bdt' => 1500.00,
            'is_available' => true,
        ]);

        $shift = DoctorShift::create([
            'doctor_id' => $doctor->id,
            'day_of_week' => Carbon::tomorrow()->dayOfWeek,
            'shift_name' => 'Morning Shift',
            'start_time' => '09:00:00',
            'end_time' => '13:00:00',
            'default_patient_limit' => $limit,
            'is_active' => true,
        ]);

        $patientUser = User::forceCreate([
            'name' => 'Patient One',
            'email' => 'p1-'.uniqid().'@medicore.local',
            'password' => Hash::make('password'),
            'role' => User::ROLE_PATIENT,
            'is_active' => true,
        ]);

        $patient = Patient::forceCreate([
            'user_id' => $patientUser->id,
            'patient_code' => 'PAT-2026-'.random_int(10000, 99999),
            'full_name' => 'Patient One',
            'phone' => '01711111111',
            'date_of_birth' => '1994-01-01',
            'gender' => 'male',
        ]);

        return [$doctor, $shift, $patientUser, $patient];
    }

    private function createPatient(string $code, string $email): Patient
    {
        $user = User::forceCreate([
            'name' => $code,
            'email' => $email,
            'password' => Hash::make('password'),
            'role' => User::ROLE_PATIENT,
            'is_active' => true,
        ]);

        return Patient::forceCreate([
            'user_id' => $user->id,
            'patient_code' => $code,
            'full_name' => $code,
            'phone' => '01712222222',
            'date_of_birth' => '1992-02-02',
            'gender' => 'female',
        ]);
    }
}
