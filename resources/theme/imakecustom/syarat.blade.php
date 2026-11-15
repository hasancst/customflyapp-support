@extends('tema::layout')

@section('title', 'Terms & Conditions | ' . ($pengaturan['nama_situs'] ?? 'iMakeCustom'))

@section('konten')
<section class="page-header" style="padding-top: 10rem; padding-bottom: 4rem;">
    <div class="container text-center reveal">
        <h1 class="section-title">Terms & <span>Conditions</span></h1>
        <p class="text-muted">Agreement between You and {{ $pengaturan['nama_situs'] ?? 'iMakeCustom' }}</p>
    </div>
</section>

<section class="terms-content" style="padding-bottom: 8rem;">
    <div class="container">
        <div class="glass-card reveal" style="display: block; max-width: 900px; margin: 0 auto; padding: 3.5rem; line-height: 1.8;">
            <h2>1. Acceptance of Terms</h2>
            <p>By accessing or using our services, you agree to be bound by these Terms and Conditions. If you do not agree to all of these terms, do not use our services.</p>

            <h2>2. Shopify Apps &amp; Custom Services</h2>
            <p>Our applications (Customfly, Uploadfly, and Optionfly) and custom development services are provided for Shopify merchants in accordance with Shopify App Store guidelines and your selected plan.</p>

            <h2>3. Intellectual Property</h2>
            <p>You retain all ownership rights to your store assets, product designs, and customer uploads. {{ $pengaturan['nama_situs'] ?? 'iMakeCustom' }} retains ownership of its proprietary software, codebase, and customization tools.</p>

            <h2>4. Limitation of Liability</h2>
            <p>In no event shall {{ $pengaturan['nama_situs'] ?? 'iMakeCustom' }} be liable for any indirect, incidental, special, consequential or punitive damages arising out of or in connection with our services.</p>
        </div>
    </div>
</section>
@endsection

@section('styles')
<style>
    .terms-content .glass-card {
        position: relative !important;
        bottom: auto !important;
        left: auto !important;
        display: block !important;
        width: 100%;
        border-radius: 20px;
        border: 1px solid rgba(255, 255, 255, 0.08);
        background: rgba(15, 23, 42, 0.72);
    }
    .terms-content h2 { margin: 2rem 0 0.75rem; color: var(--primary); font-size: 1.4rem; }
    .terms-content h2:first-child { margin-top: 0; }
    .terms-content p { margin-bottom: 1.25rem; color: var(--text-main); }
</style>
@endsection
