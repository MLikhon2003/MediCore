<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class SeoMetaTagsTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_renders_standard_open_graph_and_twitter_meta_tags(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $html = $response->getContent();

        $homeCanonical = rtrim(url('/'), '/').'/';

        $this->assertStringContainsString('<title>MediCore Hospital | Multi-Specialty Care, Online Serials &amp; AI HMS</title>', $html);
        $this->assertStringContainsString('<meta name="title" content="MediCore Hospital | Multi-Specialty Care, Online Serials &amp; AI HMS">', $html);
        $this->assertStringContainsString('<meta name="theme-color" content="#EFF0FE">', $html);
        $this->assertStringContainsString('<meta name="description"', $html);
        $this->assertStringContainsString('<meta name="keywords"', $html);
        $this->assertStringContainsString('<meta name="robots" content="index, follow">', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.$homeCanonical.'">', $html);
        $this->assertStringContainsString('<link rel="icon" href="'.asset('favicon.ico').'" sizes="any">', $html);
        $this->assertStringContainsString('<link rel="apple-touch-icon" sizes="180x180" href="'.asset('apple-touch-icon.png').'">', $html);
        $this->assertFileExists(public_path('images/medicore/og-preview.jpg'));
        $this->assertFileExists(public_path('apple-touch-icon.png'));

        // Open Graph
        $this->assertStringContainsString('<meta property="og:title"', $html);
        $this->assertStringContainsString('<meta property="og:description"', $html);
        $this->assertStringContainsString('<meta property="og:image" content="'.asset('images/medicore/og-preview.jpg').'">', $html);
        $this->assertStringContainsString('<meta property="og:url" content="'.$homeCanonical.'">', $html);
        $this->assertStringContainsString('<meta property="og:type" content="website">', $html);
        $this->assertStringContainsString('<meta property="og:site_name" content="MediCore Hospital">', $html);
        $this->assertStringContainsString('<meta property="og:image:type" content="image/jpeg">', $html);
        $this->assertStringContainsString('<meta property="og:image:width" content="1200">', $html);
        $this->assertStringContainsString('<meta property="og:image:height" content="630">', $html);
        $this->assertStringContainsString('<meta property="og:image:alt"', $html);
        $this->assertStringContainsString('<meta property="og:locale" content="en_US">', $html);

        // Twitter / X
        $this->assertStringContainsString('<meta name="twitter:card" content="summary_large_image">', $html);
        $this->assertStringContainsString('<meta name="twitter:title"', $html);
        $this->assertStringContainsString('<meta name="twitter:description"', $html);
        $this->assertStringContainsString('<meta name="twitter:image" content="'.asset('images/medicore/og-preview.jpg').'">', $html);
        $this->assertStringContainsString('<meta name="twitter:image:alt"', $html);

        // Optional / article tags omitted when unset
        $this->assertStringNotContainsString('twitter:site', $html);
        $this->assertStringNotContainsString('twitter:creator', $html);
        $this->assertStringNotContainsString('og:audio', $html);
        $this->assertStringNotContainsString('og:video', $html);
        $this->assertStringNotContainsString('article:published_time', $html);
    }

    public function test_doctors_directory_uses_clean_canonical_url_without_filter_query_noise(): void
    {
        $response = $this->get(route('doctors.index', ['q' => 'cardiology', 'currency' => 'USD']));

        $response->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('<title>Find Doctors &amp; Book Serials | MediCore Hospital</title>', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.route('doctors.index').'">', $html);
        $this->assertStringContainsString('<meta property="og:url" content="'.route('doctors.index').'">', $html);
    }

    public function test_auth_pages_render_tailored_seo_and_staff_registration_has_noindex(): void
    {
        $loginHtml = $this->get(route('login'))->assertOk()->getContent();
        $this->assertStringContainsString('<title>Portal Sign In | MediCore Hospital</title>', $loginHtml);
        $this->assertStringContainsString('og:title', $loginHtml);

        $registerHtml = $this->get(route('register'))->assertOk()->getContent();
        $this->assertStringContainsString('<title>Patient Registration &amp; Walk-In Claim | MediCore Hospital</title>', $registerHtml);

        $staffHtml = $this->get(route('register.staff'))->assertOk()->getContent();
        $this->assertStringContainsString('<title>Staff Registration | MediCore Hospital</title>', $staffHtml);
        $this->assertStringContainsString('<meta name="robots" content="noindex, nofollow">', $staffHtml);
    }

    public function test_authenticated_portal_never_leaks_phi_into_meta_tags_and_sets_noindex(): void
    {
        $patientUser = User::forceCreate([
            'name' => 'Secret Patient Name',
            'email' => 'secret.pat@medicore.local',
            'password' => 'SecretPass123!',
            'role' => User::ROLE_PATIENT,
            'is_active' => true,
        ]);

        Patient::forceCreate([
            'user_id' => $patientUser->id,
            'patient_code' => 'PAT-2026-99887',
            'full_name' => 'Secret Patient Name',
            'phone' => '01799999887',
            'date_of_birth' => '1991-01-01',
            'gender' => 'female',
        ]);

        $html = $this->actingAs($patientUser)->get(route('patient.dashboard'))->assertOk()->getContent();
        preg_match('/<head>(.*?)<\/head>/s', $html, $matches);
        $headHtml = $matches[1] ?? '';

        $this->assertStringContainsString('<meta name="robots" content="noindex, nofollow">', $headHtml);
        $this->assertStringContainsString('<title>MediCore Hospital Portal</title>', $headHtml);
        $this->assertStringContainsString('<meta property="og:title" content="MediCore Hospital Portal">', $headHtml);
        $this->assertStringNotContainsString('Secret Patient Name', $headHtml);
        $this->assertStringNotContainsString('PAT-2026-99887', $headHtml);
    }

    public function test_seo_component_renders_https_secure_url_article_tags_and_escapes_xss(): void
    {
        config(['app.url' => 'https://medicore-bd.vercel.app']);

        $rendered = Blade::render(
            '<x-mc.seo-meta
                :title="$title"
                :description="$description"
                type="article"
                image="https://medicore-bd.vercel.app/images/medicore/og-preview.png"
                :locale-alternates="$alternates"
                twitter-site="medicore_bd"
                twitter-creator="@mlikhon2003"
                published-time="2026-12-28T10:00:00Z"
                modified-time="2026-12-28T12:00:00Z"
                expiration-time="2027-12-28T10:00:00Z"
                section="Cardiology"
                :tags="$tags"
                audio="https://medicore-bd.vercel.app/media/intro.mp3"
                video="https://medicore-bd.vercel.app/media/tour.mp4"
            />',
            [
                'title' => 'Heart Health <script>alert(1)</script>',
                'description' => '<b>Guide</b> "for" patients',
                'alternates' => ['bn_BD', 'en_GB'],
                'tags' => ['Cardiology', 'Preventive Care'],
            ]
        );

        $this->assertStringContainsString('<meta property="og:image:secure_url" content="https://medicore-bd.vercel.app/images/medicore/og-preview.png">', $rendered);
        $this->assertStringContainsString('<meta property="og:locale:alternate" content="bn_BD">', $rendered);
        $this->assertStringContainsString('<meta property="og:locale:alternate" content="en_GB">', $rendered);
        $this->assertStringContainsString('<meta property="og:audio" content="https://medicore-bd.vercel.app/media/intro.mp3">', $rendered);
        $this->assertStringContainsString('<meta property="og:video" content="https://medicore-bd.vercel.app/media/tour.mp4">', $rendered);
        $this->assertStringContainsString('<meta name="twitter:site" content="@medicore_bd">', $rendered);
        $this->assertStringContainsString('<meta name="twitter:creator" content="@mlikhon2003">', $rendered);
        $this->assertStringContainsString('<meta property="article:published_time" content="2026-12-28T10:00:00Z">', $rendered);
        $this->assertStringContainsString('<meta property="article:modified_time" content="2026-12-28T12:00:00Z">', $rendered);
        $this->assertStringContainsString('<meta property="article:expiration_time" content="2027-12-28T10:00:00Z">', $rendered);
        $this->assertStringContainsString('<meta property="article:author" content="https://github.com/MLikhon2003">', $rendered);
        $this->assertStringContainsString('<meta property="article:section" content="Cardiology">', $rendered);
        $this->assertStringContainsString('<meta property="article:tag" content="Cardiology">', $rendered);
        $this->assertStringContainsString('<meta property="article:tag" content="Preventive Care">', $rendered);

        // Escaping guarantees
        $this->assertStringNotContainsString('<script>alert(1)</script>', $rendered);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $rendered);
        $this->assertStringContainsString('&quot;for&quot; patients', $rendered);
    }
}
