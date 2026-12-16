<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Bed;
use App\Models\Consultation;
use App\Models\Currency;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\DoctorShift;
use App\Models\DoctorShiftCounter;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Patient;
use App\Models\PatientVital;
use App\Models\User;
use App\Models\Ward;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::create([
            'name' => 'Dr. Farhan Kabir (Admin)',
            'email' => 'admin@medicore.local',
            'password' => Hash::make('password'),
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $receptionist = User::create([
            'name' => 'Nadia Sultana',
            'email' => 'reception@medicore.local',
            'password' => Hash::make('password'),
            'role' => User::ROLE_RECEPTIONIST,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $departments = $this->seedDepartments();
        $doctors = $this->seedDoctors($departments);
        $this->seedWardsAndBeds();
        $this->seedCurrencies();
        $this->seedPatientsAndSampleWorkflow($doctors, $receptionist);
    }

    /**
     * @return array<string, Department>
     */
    private function seedDepartments(): array
    {
        $items = [
            ['name' => 'Cardiology', 'slug' => 'cardiology', 'icon' => 'organ-heart.webp', 'description' => 'Comprehensive heart & vascular diagnostics, interventional cardiology, and preventive cardiac care.'],
            ['name' => 'Neurology', 'slug' => 'neurology', 'icon' => 'organ-brain.webp', 'description' => 'Stroke response, epilepsy monitoring, migraine management, and neuro-rehabilitation.'],
            ['name' => 'Pediatrics', 'slug' => 'pediatrics', 'icon' => 'organ-pediatric.webp', 'description' => 'Gentle newborn, child, and adolescent wellness checkups and immunization clinics.'],
            ['name' => 'Orthopedics', 'slug' => 'orthopedics', 'icon' => 'organ-joint.webp', 'description' => 'Joint preservation, sports injury recovery, spine care, and trauma surgery.'],
            ['name' => 'Dermatology', 'slug' => 'dermatology', 'icon' => 'organ-skin.webp', 'description' => 'Clinical skin, hair, and allergy diagnostics with evidence-based dermatologic treatments.'],
            ['name' => 'Emergency Care', 'slug' => 'emergency-care', 'icon' => 'organ-emergency.webp', 'description' => '24/7 acute triage, trauma stabilization, and rapid specialist escalation.'],
        ];

        $seeded = [];
        foreach ($items as $item) {
            $seeded[$item['slug']] = Department::create([...$item, 'is_active' => true]);
        }

        return $seeded;
    }

    /**
     * @param  array<string, Department>  $departments
     * @return array<int, Doctor>
     */
    private function seedDoctors(array $departments): array
    {
        $profiles = [
            [
                'name' => 'Dr. Sarah Mitchell',
                'email' => 'sarah.mitchell@medicore.local',
                'department' => 'dermatology',
                'qualification' => 'MBBS, MD (Dermatology)',
                'specialization' => 'Clinical & Cosmetic Dermatology',
                'registration_no' => 'BMDC-A-41021',
                'fee' => 1200.00,
                'avatar_path' => '/images/medicore/dr-sarah-mitchell.webp',
                'bio' => '10+ years treating complex inflammatory skin disorders, pediatric eczema, and dermoscopy screening.',
            ],
            [
                'name' => 'Dr. Marcus Lee',
                'email' => 'doctor@medicore.local',
                'department' => 'cardiology',
                'qualification' => 'MBBS, FCPS, FACC',
                'specialization' => 'Interventional & Clinical Cardiology',
                'registration_no' => 'BMDC-A-38912',
                'fee' => 1500.00,
                'avatar_path' => '/images/medicore/dr-marcus-lee.webp',
                'bio' => 'Senior cardiologist specializing in hypertension, echocardiography, and preventive heart care.',
            ],
            [
                'name' => 'Dr. Emily Rhodes',
                'email' => 'emily.rhodes@medicore.local',
                'department' => 'pediatrics',
                'qualification' => 'MBBS, DCH, FCPS (Pediatrics)',
                'specialization' => 'Neonatal & Pediatric Care',
                'registration_no' => 'BMDC-A-44205',
                'fee' => 1000.00,
                'avatar_path' => '/images/medicore/dr-emily-rhodes.webp',
                'bio' => 'Dedicated pediatrician guiding families through developmental milestones and acute childhood illnesses.',
            ],
            [
                'name' => 'Dr. Aisha Rahman',
                'email' => 'aisha.rahman@medicore.local',
                'department' => 'neurology',
                'qualification' => 'MBBS, MD (Neurology)',
                'specialization' => 'Stroke & Headache Medicine',
                'registration_no' => 'BMDC-A-40188',
                'fee' => 1400.00,
                'avatar_path' => '/images/medicore/dr-aisha-rahman.webp',
                'bio' => 'Neurologist focused on migraine prophylaxis, seizure disorders, and acute stroke pathways.',
            ],
            [
                'name' => 'Dr. Sarah Ahmed',
                'email' => 'sarah.ahmed@medicore.local',
                'department' => 'orthopedics',
                'qualification' => 'MBBS, MS (Ortho)',
                'specialization' => 'Joint & Sports Orthopedics',
                'registration_no' => 'BMDC-A-45890',
                'fee' => 1300.00,
                'avatar_path' => '/images/medicore/dr-sarah-ahmed.webp',
                'bio' => 'Orthopedic specialist focused on minimally invasive joint reconstruction and sports rehabilitation.',
            ],
        ];

        $seeded = [];
        foreach ($profiles as $profile) {
            $user = User::create([
                'name' => $profile['name'],
                'email' => $profile['email'],
                'password' => Hash::make('password'),
                'role' => User::ROLE_DOCTOR,
                'is_active' => true,
                'email_verified_at' => now(),
            ]);

            $doctor = Doctor::create([
                'user_id' => $user->id,
                'department_id' => $departments[$profile['department']]->id,
                'qualification' => $profile['qualification'],
                'specialization' => $profile['specialization'],
                'registration_no' => $profile['registration_no'],
                'consultation_fee_bdt' => $profile['fee'],
                'bio' => $profile['bio'],
                'avatar_path' => $profile['avatar_path'],
                'is_available' => true,
            ]);

            foreach (range(0, 6) as $dayOfWeek) {
                if ($dayOfWeek === 5) {
                    continue;
                }

                DoctorShift::create([
                    'doctor_id' => $doctor->id,
                    'day_of_week' => $dayOfWeek,
                    'shift_name' => 'Morning Shift',
                    'start_time' => '09:00:00',
                    'end_time' => '13:00:00',
                    'default_patient_limit' => 25,
                    'is_active' => true,
                ]);

                DoctorShift::create([
                    'doctor_id' => $doctor->id,
                    'day_of_week' => $dayOfWeek,
                    'shift_name' => 'Evening Shift',
                    'start_time' => '17:00:00',
                    'end_time' => '21:00:00',
                    'default_patient_limit' => 20,
                    'is_active' => true,
                ]);
            }

            $seeded[] = $doctor;
        }

        return $seeded;
    }

    private function seedWardsAndBeds(): void
    {
        $wards = [
            ['name' => 'General Ward A', 'ward_type' => 'general', 'daily_rate_bdt' => 1500.00, 'floor_label' => '2nd Floor', 'beds' => ['GW-101', 'GW-102', 'GW-103', 'GW-104']],
            ['name' => 'Semi-Private Wing', 'ward_type' => 'semi_private', 'daily_rate_bdt' => 3200.00, 'floor_label' => '3rd Floor', 'beds' => ['SP-201', 'SP-202', 'SP-203', 'SP-204']],
            ['name' => 'Private Cabin Suite', 'ward_type' => 'private_cabin', 'daily_rate_bdt' => 5500.00, 'floor_label' => '4th Floor', 'beds' => ['PC-301', 'PC-302', 'PC-303', 'PC-304']],
            ['name' => 'Intensive Care Unit (ICU)', 'ward_type' => 'icu', 'daily_rate_bdt' => 8000.00, 'floor_label' => '5th Floor', 'beds' => ['ICU-01', 'ICU-02', 'ICU-03', 'ICU-04']],
        ];

        foreach ($wards as $wardData) {
            $ward = Ward::create([
                'name' => $wardData['name'],
                'ward_type' => $wardData['ward_type'],
                'daily_rate_bdt' => $wardData['daily_rate_bdt'],
                'floor_label' => $wardData['floor_label'],
                'is_active' => true,
            ]);

            foreach ($wardData['beds'] as $index => $bedNumber) {
                Bed::create([
                    'ward_id' => $ward->id,
                    'bed_number' => $bedNumber,
                    'status' => ($wardData['ward_type'] === 'general' && $index === 3) ? 'maintenance' : 'available',
                ]);
            }
        }
    }

    private function seedCurrencies(): void
    {
        $currencies = [
            ['code' => 'BDT', 'symbol' => '৳', 'name' => 'Bangladeshi Taka', 'rate_from_bdt' => 1.000000, 'is_primary' => true],
            ['code' => 'USD', 'symbol' => '$', 'name' => 'US Dollar', 'rate_from_bdt' => 0.008400, 'is_primary' => false],
            ['code' => 'EUR', 'symbol' => '€', 'name' => 'Euro', 'rate_from_bdt' => 0.007800, 'is_primary' => false],
            ['code' => 'INR', 'symbol' => '₹', 'name' => 'Indian Rupee', 'rate_from_bdt' => 0.710000, 'is_primary' => false],
        ];

        foreach ($currencies as $currency) {
            Currency::create([...$currency, 'is_active' => true]);
        }
    }

    /**
     * @param  array<int, Doctor>  $doctors
     */
    private function seedPatientsAndSampleWorkflow(array $doctors, User $receptionist): void
    {
        $patientUser = User::create([
            'name' => 'Chloe Watson',
            'email' => 'patient@medicore.local',
            'password' => Hash::make('password'),
            'role' => User::ROLE_PATIENT,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $registeredPatient = Patient::create([
            'user_id' => $patientUser->id,
            'patient_code' => 'PAT-2026-00002',
            'full_name' => 'Chloe Watson',
            'phone' => '01711223344',
            'date_of_birth' => '1993-08-14',
            'gender' => 'female',
            'blood_group' => 'O+',
            'address' => 'Dhanmondi, Dhaka',
            'allergies_text' => 'Penicillin (mild rash)',
            'chronic_conditions_text' => 'Mild seasonal asthma',
        ]);

        // Unclaimed walk-in patient ready for /register claim-code evaluation
        $walkInPatient = Patient::create([
            'user_id' => null,
            'patient_code' => 'PAT-2026-00001',
            'claim_code_hash' => Hash::make('K9X2M4'),
            'full_name' => 'Tariq Mahmud',
            'phone' => '01711000000',
            'date_of_birth' => '1995-05-10',
            'gender' => 'male',
            'blood_group' => 'B+',
            'address' => 'Banani, Dhaka',
            'allergies_text' => 'Sulfa drugs',
            'chronic_conditions_text' => 'Essential hypertension',
        ]);

        $primaryDoctor = $doctors[1]; // Dr. Marcus Lee
        $today = now()->toDateString();
        $shift = $primaryDoctor->shifts()->first();

        if (! $shift) {
            return;
        }

        $counter = DoctorShiftCounter::create([
            'doctor_id' => $primaryDoctor->id,
            'doctor_shift_id' => $shift->id,
            'shift_date' => $today,
            'patient_limit' => $shift->default_patient_limit,
            'last_issued_serial' => 2,
            'active_bookings_count' => 2,
            'status' => 'open',
        ]);

        $walkInAppt = Appointment::create([
            'patient_id' => $walkInPatient->id,
            'doctor_id' => $primaryDoctor->id,
            'doctor_shift_id' => $shift->id,
            'shift_counter_id' => $counter->id,
            'appointment_date' => $today,
            'serial_number' => 1,
            'queue_order' => 1,
            'booking_source' => 'walk_in',
            'status' => 'completed',
            'reason_for_visit' => 'Chest tightness and elevated blood pressure check',
            'checked_in_at' => now()->subHours(3),
            'completed_at' => now()->subHours(2),
        ]);

        PatientVital::create([
            'appointment_id' => $walkInAppt->id,
            'patient_id' => $walkInPatient->id,
            'recorded_by' => $receptionist->id,
            'bp_systolic' => 148,
            'bp_diastolic' => 94,
            'pulse_bpm' => 92,
            'temperature_c' => 37.1,
            'spo2_percent' => 98,
            'weight_kg' => 74.50,
            'triage_level' => 'urgent',
            'red_flags_json' => ['Elevated blood pressure (148/94 mmHg)'],
        ]);

        Consultation::create([
            'appointment_id' => $walkInAppt->id,
            'doctor_id' => $primaryDoctor->id,
            'patient_id' => $walkInPatient->id,
            'chief_complaint' => 'Intermittent chest heaviness over 2 days',
            'history_of_illness' => 'History of hypertension; missed morning antihypertensive dose.',
            'examination_findings' => 'S1 S2 normal, no murmur, clear lung fields.',
            'diagnosis' => 'Uncontrolled essential hypertension',
            'clinical_advice' => 'Resume prescribed antihypertensive, low-sodium diet, 12-lead ECG follow-up.',
            'follow_up_date' => now()->addDays(7)->toDateString(),
            'ai_draft_used' => false,
        ]);

        $onlineAppt = Appointment::create([
            'patient_id' => $registeredPatient->id,
            'doctor_id' => $primaryDoctor->id,
            'doctor_shift_id' => $shift->id,
            'shift_counter_id' => $counter->id,
            'appointment_date' => $today,
            'serial_number' => 2,
            'queue_order' => 2,
            'booking_source' => 'online',
            'status' => 'checked_in',
            'reason_for_visit' => 'Routine palpitations review',
            'checked_in_at' => now()->subMinutes(20),
        ]);

        PatientVital::create([
            'appointment_id' => $onlineAppt->id,
            'patient_id' => $registeredPatient->id,
            'recorded_by' => $receptionist->id,
            'bp_systolic' => 118,
            'bp_diastolic' => 76,
            'pulse_bpm' => 78,
            'temperature_c' => 36.7,
            'spo2_percent' => 99,
            'weight_kg' => 60.20,
            'triage_level' => 'normal',
            'red_flags_json' => [],
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-2026-00001',
            'patient_id' => $walkInPatient->id,
            'appointment_id' => $walkInAppt->id,
            'created_by' => $receptionist->id,
            'subtotal_bdt' => 1500.00,
            'discount_bdt' => 0.00,
            'total_bdt' => 1500.00,
            'paid_bdt' => 0.00,
            'display_currency_code' => 'BDT',
            'exchange_rate_snapshot' => 1.000000,
            'status' => 'unpaid',
        ]);

        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'item_type' => 'consultation',
            'description' => 'Cardiology OPD Consultation — Dr. Marcus Lee',
            'quantity' => 1.00,
            'unit_price_bdt' => 1500.00,
            'line_total_bdt' => 1500.00,
        ]);
    }
}
