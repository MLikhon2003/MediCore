<?php

namespace App\Providers;

use App\Models\Admission;
use App\Models\Appointment;
use App\Models\Consultation;
use App\Models\Currency;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\SystemSetting;
use App\Models\User;
use App\Observers\AuditObserver;
use App\Policies\AdmissionPolicy;
use App\Policies\AppointmentPolicy;
use App\Policies\ConsultationPolicy;
use App\Policies\InvoicePolicy;
use App\Policies\PatientPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        if ($this->app->environment('production') || str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Gate::policy(Patient::class, PatientPolicy::class);
        Gate::policy(Appointment::class, AppointmentPolicy::class);
        Gate::policy(Consultation::class, ConsultationPolicy::class);
        Gate::policy(Admission::class, AdmissionPolicy::class);
        Gate::policy(Invoice::class, InvoicePolicy::class);

        RateLimiter::for('ai-copilot', function (Request $request): Limit {
            if ($request->user()) {
                return Limit::perMinute(15)->by('ai-user:'.$request->user()->id);
            }

            return Limit::perMinute(5)->by('ai-ip:'.$request->ip());
        });

        foreach ([
            User::class,
            Doctor::class,
            Patient::class,
            Appointment::class,
            Admission::class,
            Invoice::class,
            Payment::class,
            Currency::class,
            SystemSetting::class,
        ] as $auditableModel) {
            $auditableModel::observe(AuditObserver::class);
        }
    }
}
