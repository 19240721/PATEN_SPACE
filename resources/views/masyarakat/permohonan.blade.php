@extends('layouts.app')

@section('title', 'Ajukan Permohonan - PATEN SPACE')

@section('content')
@php
    $isCitizen = true;
    $pendaftaran = $pendaftaran ?? new \App\Models\Pendaftaran();
    $isEdit = isset($pendaftaran->id);
    $actionUrl = $isCitizen ? route('masyarakat.permohonan.store') : route('pendaftaran.store');
    $citizen = auth()->user();
    $fixedService = request('jenis_layanan');
    $hasFixedService = in_array($fixedService, ['PRR','KTP','KK','Akta Kematian','Akta Lahir','Kedatangan','Pindah'], true);
    $selectedService = old('jenis_layanan', $fixedService ?? '');
@endphp

<style>
    :root {
        --khaki-darker: #5c4728;
        --khaki-dark: #785e3a;
        --khaki-primary: #8a6c42;
        --khaki-mid: #9c7b4f;
        --khaki-light: #b89768;
        --khaki-soft: #f2ebd9;
        --khaki-bg: #f7f4ec;
        --khaki-canvas: #ebe3d3;
        --khaki-border: #e2d7c3;
    }

    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    /* ── Warm Khaki Canvas Background ── */
    body {
        background: var(--khaki-canvas);
        font-family: 'Segoe UI', system-ui, -apple-system, BlinkMacSystemFont, Roboto, sans-serif;
        color: #292524;
        min-height: 100vh;
        height: 100vh;
        margin: 0;
        padding: 0;
        display: flex;
        justify-content: center;
        align-items: center;
        overflow: hidden;
    }

    /* ── Mobile Container (Tampilan HP Khaki) ── */
    .mob-shell {
        width: 100%;
        max-width: 430px;
        height: 100vh;
        height: 100dvh;
        background: var(--khaki-bg);
        display: flex;
        flex-direction: column;
        position: relative;
        overflow: hidden;
        box-shadow: 0 10px 40px rgba(92, 71, 40, 0.15);
    }
    @media (min-width: 481px) {
        .mob-shell {
            height: min(94vh, 880px);
            border-radius: 46px;
            overflow: hidden;
            border: 10px solid #282017;
            outline: 2px solid #9c7b4f;
            box-shadow: 0 25px 65px rgba(50, 36, 18, 0.35), 0 0 0 1px rgba(255, 255, 255, 0.2) inset;
        }
    }

    /* ── Status Bar Ponsel (Diam Permanen di Atas, Tidak Gerak Saat Scroll) ── */
    .phone-status-bar {
        width: 100%;
        height: 38px;
        min-height: 38px;
        padding: 6px 16px 2px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 0.75rem;
        font-weight: 700;
        color: #ffffff;
        background: var(--khaki-dark);
        position: relative;
        flex-shrink: 0;
        z-index: 100;
        user-select: none;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
    }
    .psb-clock {
        font-weight: 800;
        font-size: 0.82rem;
        letter-spacing: -0.02em;
        min-width: 44px;
    }
    .psb-notch {
        position: absolute;
        left: 50%;
        transform: translateX(-50%);
        top: 6px;
        width: 96px;
        height: 22px;
        background: #17130e;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        box-shadow: inset 0 1px 2px rgba(0,0,0,0.6);
    }
    .psb-speaker {
        width: 32px;
        height: 3.5px;
        background: #2b251d;
        border-radius: 3px;
    }
    .psb-camera-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #0d1a2d;
        border: 1.5px solid #201a14;
        box-shadow: inset 0 0 2px #3b82f6;
    }
    .psb-indicators {
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .psb-signal {
        display: inline-flex;
        align-items: center;
        gap: 2px;
    }
    .psb-net-type {
        font-size: 0.65rem;
        font-weight: 900;
        line-height: 1;
    }
    .psb-wifi {
        display: inline-flex;
        align-items: center;
    }
    .psb-battery-unit {
        display: inline-flex;
        align-items: center;
        gap: 3px;
    }
    .psb-battery-text {
        font-size: 0.68rem;
        font-weight: 800;
    }
    .psb-battery-outline {
        width: 22px;
        height: 11px;
        border: 1.5px solid #ffffff;
        border-radius: 3.5px;
        padding: 1px;
        display: flex;
        align-items: center;
    }
    .psb-battery-level {
        width: 85%;
        height: 100%;
        background: #22c55e;
        border-radius: 1.5px;
    }
    .psb-battery-cap {
        width: 2px;
        height: 5px;
        background: #ffffff;
        border-radius: 0 1.5px 1.5px 0;
    }

    /* ── Area Konten yang Bisa di-Scroll di Bawah Status Bar ── */
    .mob-scroll-area {
        flex: 1;
        overflow-y: auto;
        overflow-x: hidden;
        -webkit-overflow-scrolling: touch;
        display: flex;
        flex-direction: column;
    }
    .mob-scroll-area::-webkit-scrollbar {
        width: 4px;
    }
    .mob-scroll-area::-webkit-scrollbar-thumb {
        background: var(--khaki-light);
        border-radius: 4px;
    }

    /* ── Khaki Header ── */
    .mob-header {
        background: linear-gradient(135deg, var(--khaki-dark) 0%, var(--khaki-primary) 55%, var(--khaki-light) 100%);
        color: #ffffff;
        padding: 16px 18px 20px;
        position: sticky;
        top: 0;
        z-index: 50;
        box-shadow: 0 4px 18px rgba(92, 71, 40, 0.2);
    }
    .mob-header-inner {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .mob-back-btn {
        width: 38px;
        height: 38px;
        border-radius: 12px;
        background: rgba(255, 255, 255, 0.22);
        border: 1px solid rgba(255, 255, 255, 0.35);
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        font-size: 1.1rem;
        flex-shrink: 0;
        transition: background 0.15s;
    }
    .mob-back-btn:active { background: rgba(255, 255, 255, 0.35); }
    .mob-header-info { flex: 1; }
    .mob-header-title {
        font-size: 1.05rem;
        font-weight: 800;
        letter-spacing: -0.01em;
        line-height: 1.2;
    }
    .mob-header-sub {
        font-size: 0.72rem;
        opacity: 0.92;
        margin-top: 2px;
    }

    /* ── Stepper Bar ── */
    .mob-steps-wrap {
        background: #ffffff;
        border-bottom: 1px solid var(--khaki-border);
        padding: 14px 16px 12px;
        box-shadow: 0 2px 8px rgba(92, 71, 40, 0.02);
    }
    .mob-steps {
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .mob-step {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 4px;
        flex: 1;
    }
    .mob-step-dot {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: var(--khaki-soft);
        border: 2px solid var(--khaki-border);
        color: var(--khaki-darker);
        display: grid;
        place-items: center;
        font-size: 0.75rem;
        font-weight: 800;
        transition: all 0.2s ease;
    }
    .mob-step-dot.active {
        background: var(--khaki-primary);
        border-color: var(--khaki-primary);
        color: #ffffff;
        box-shadow: 0 2px 10px rgba(138, 108, 66, 0.35);
    }
    .mob-step-dot.done {
        background: #10b981;
        border-color: #10b981;
        color: #ffffff;
    }
    .mob-step-label {
        font-size: 0.65rem;
        color: #78716c;
        font-weight: 600;
        text-align: center;
    }
    .mob-step-label.active {
        color: var(--khaki-darker);
        font-weight: 800;
    }
    .mob-step-line {
        flex: 1;
        height: 2px;
        background: var(--khaki-border);
        margin-bottom: 16px;
    }
    .mob-step-line.done { background: #10b981; }

    /* ── Content Container ── */
    .mob-body {
        padding: 16px 16px 24px;
        flex: 1;
    }

    /* ── Card (Ukuran Lebih Ringkas & Kecil) ── */
    .mob-card {
        background: #ffffff;
        border-radius: 14px;
        padding: 12px 12px;
        margin-bottom: 12px;
        border: 1px solid var(--khaki-border);
        box-shadow: 0 2px 10px rgba(92, 71, 40, 0.04);
    }
    .mob-card-head {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 0.84rem;
        font-weight: 800;
        color: #292524;
        margin-bottom: 10px;
        padding-bottom: 8px;
        border-bottom: 1px solid #f5f1e8;
    }

    /* ── Service Pills Grid (Lebih Kecil) ── */
    .mob-services-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
        margin-bottom: 6px;
    }
    .mob-service-pill {
        background: #fdfcf9;
        border: 1.5px solid var(--khaki-border);
        border-radius: 12px;
        padding: 10px 8px;
        cursor: pointer;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 6px;
        text-align: center;
        transition: all 0.18s ease;
        box-shadow: 0 1px 4px rgba(92, 71, 40, 0.02);
    }
    .mob-service-pill:hover {
        border-color: var(--khaki-light);
        background: var(--khaki-soft);
        transform: translateY(-1px);
    }
    .mob-service-pill.selected {
        border-color: var(--khaki-primary);
        background: var(--khaki-soft);
        box-shadow: 0 2px 10px rgba(138, 108, 66, 0.2);
    }
    .msp-icon-box {
        width: 36px;
        height: 36px;
        border-radius: 9px;
        background: var(--khaki-soft);
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--khaki-primary);
        transition: background 0.15s;
    }
    .mob-service-pill.selected .msp-icon-box {
        background: var(--khaki-primary);
        color: #ffffff;
    }
    .msp-title {
        font-size: 0.74rem;
        font-weight: 700;
        color: #292524;
        line-height: 1.25;
    }
    .mob-service-pill.selected .msp-title {
        color: var(--khaki-darker);
    }

    /* ── Form Inputs Ringkas ── */
    .mob-field { margin-bottom: 10px; }
    .mob-label {
        display: block;
        font-size: 0.74rem;
        font-weight: 700;
        color: #443521;
        margin-bottom: 4px;
    }
    .mob-label span { color: #ef4444; }
    .mob-input, .mob-select, .mob-textarea {
        width: 100%;
        padding: 9px 11px;
        border: 1.5px solid var(--khaki-border);
        border-radius: 9px;
        font-size: 0.82rem;
        color: #292524;
        background: #ffffff;
        transition: all 0.15s;
    }
    .mob-input:focus, .mob-select:focus, .mob-textarea:focus {
        outline: none;
        border-color: var(--khaki-primary);
        box-shadow: 0 0 0 3px rgba(138, 108, 66, 0.15);
    }
    .mob-input:read-only {
        background: var(--khaki-soft);
        color: #78716c;
        cursor: not-allowed;
    }
    .mob-input.error, .mob-select.error { border-color: #ef4444; }
    .mob-error { color: #dc2626; font-size: 0.7rem; margin-top: 3px; font-weight: 600; }
    .mob-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }

    /* ── Collapsible Accordions (KK Anggota & Perubahan Data) ── */
    .mob-accordion-card {
        border: 1.5px solid var(--khaki-border, #e5e0d3);
        border-radius: 12px;
        background: #ffffff;
        margin-top: 14px;
        overflow: hidden;
        transition: border-color 0.2s, box-shadow 0.2s;
    }
    .mob-accordion-card[open] {
        border-color: var(--khaki-accent, #c4a468);
        box-shadow: 0 4px 12px rgba(121, 103, 67, 0.08);
    }
    .mob-accordion-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 11px 13px;
        background: #faf8f5;
        cursor: pointer;
        user-select: none;
        list-style: none;
        transition: background 0.15s;
    }
    .mob-accordion-head::-webkit-details-marker {
        display: none;
    }
    .mob-accordion-head:active {
        background: #f2eee5;
    }
    .mob-accordion-head-left {
        display: flex;
        align-items: center;
        gap: 9px;
        flex: 1;
        min-width: 0;
    }
    .mob-accordion-icon {
        font-size: 1.2rem;
        line-height: 1;
        flex-shrink: 0;
    }
    .mob-accordion-title {
        font-size: 0.82rem;
        font-weight: 700;
        color: var(--khaki-darker, #5b4b2d);
        line-height: 1.25;
    }
    .mob-accordion-desc {
        font-size: 0.68rem;
        color: #78716c;
        margin-top: 2px;
    }
    .mob-accordion-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        color: var(--khaki-primary, #796743);
        background: #ffffff;
        border: 1px solid var(--khaki-border, #e5e0d3);
        border-radius: 50%;
        flex-shrink: 0;
    }
    .mob-accordion-chevron {
        font-size: 0.65rem;
        transition: transform 0.22s ease;
        display: inline-block;
    }
    .mob-accordion-card[open] > .mob-accordion-head .mob-accordion-chevron {
        transform: rotate(180deg);
    }
    .mob-accordion-body {
        padding: 12px 12px;
        background: #fdfcf9;
        border-top: 1px dashed var(--khaki-border, #e5e0d3);
    }

    /* Sub-accordion items inside (each family member & change) */
    .mob-sub-accordion {
        background: #ffffff;
        border: 1px solid var(--khaki-border, #e5e0d3);
        border-radius: 10px;
        margin-bottom: 8px;
        overflow: hidden;
        transition: border-color 0.18s, box-shadow 0.18s;
    }
    .mob-sub-accordion[open] {
        border-color: var(--khaki-primary, #796743);
        box-shadow: 0 2px 8px rgba(121, 103, 67, 0.08);
    }
    .mob-sub-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 8px 11px;
        background: #f9f7f3;
        cursor: pointer;
        user-select: none;
        list-style: none;
        font-size: 0.74rem;
        font-weight: 700;
        color: var(--khaki-darker, #5b4b2d);
    }
    .mob-sub-head::-webkit-details-marker {
        display: none;
    }
    .mob-sub-head:active {
        background: #f2eee5;
    }
    .mob-sub-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        min-width: 0;
    }
    .mob-sub-tag {
        background: var(--khaki-soft, #f7f5f0);
        border: 1px solid var(--khaki-border, #e5e0d3);
        padding: 2px 6px;
        border-radius: 5px;
        font-size: 0.68rem;
        font-weight: 800;
        color: var(--khaki-darker, #5b4b2d);
        flex-shrink: 0;
    }
    .mob-sub-preview {
        font-weight: 600;
        color: #78716c;
        font-size: 0.7rem;
        max-width: 130px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .mob-sub-btn {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        font-size: 0.68rem;
        font-weight: 700;
        color: var(--khaki-primary, #796743);
        flex-shrink: 0;
    }
    .mob-sub-chevron {
        font-size: 0.6rem;
        transition: transform 0.2s ease;
        display: inline-block;
    }
    .mob-sub-accordion[open] > .mob-sub-head .mob-sub-chevron {
        transform: rotate(180deg);
    }
    .mob-sub-content {
        padding: 10px 10px 10px;
        border-top: 1px solid #f2eee5;
    }
    .mob-sublabel {
        display: block;
        font-size: 0.7rem;
        font-weight: 700;
        color: #78716c;
        margin-bottom: 4px;
    }

    /* ── Step 3 Service Detail Sections ── */
    .mob-service-section { display: none; }
    .mob-service-section.show { display: block; }

    /* ── Requirement Notice Box (Berkas yang Harus Dilengkapi) ── */
    .mob-req-notice {
        background: linear-gradient(135deg, #fdfbf7 0%, #f7f3ea 100%);
        border: 1.5px solid var(--khaki-border, #e5e0d3);
        border-left: 4px solid var(--khaki-primary, #796743);
        border-radius: 12px;
        padding: 11px 13px;
        margin-bottom: 14px;
    }
    .mob-req-notice-head {
        display: flex;
        align-items: center;
        gap: 7px;
        font-size: 0.77rem;
        font-weight: 800;
        color: var(--khaki-darker, #5b4b2d);
        margin-bottom: 6px;
    }
    .mob-req-notice-icon {
        font-size: 0.95rem;
        line-height: 1;
    }
    .mob-req-list {
        margin: 0;
        padding-left: 18px;
        font-size: 0.72rem;
        color: #4b5563;
        line-height: 1.5;
    }
    .mob-req-list li {
        margin-bottom: 3px;
    }
    .mob-req-list li:last-child {
        margin-bottom: 0;
    }

    /* ── Camera & Upload Area (Step 4 Ringkas) ── */
    .mob-scan-card {
        border: 2px dashed var(--khaki-primary);
        border-radius: 12px;
        padding: 14px 10px;
        text-align: center;
        background: var(--khaki-soft);
        margin-bottom: 10px;
        cursor: pointer;
        transition: background 0.15s;
    }
    .mob-scan-card:active { background: #e8deca; }
    .msc-icon {
        width: 40px;
        height: 40px;
        background: var(--khaki-primary);
        color: #ffffff;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 6px;
        box-shadow: 0 2px 8px rgba(138, 108, 66, 0.25);
    }
    .msc-title { font-weight: 800; font-size: 0.82rem; color: var(--khaki-darker); margin-bottom: 2px; }
    .msc-desc { font-size: 0.68rem; color: var(--khaki-mid); }
    #scan-camera-input { display: none; }

    .mob-upload-btn {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        width: 100%;
        padding: 10px;
        border: 1.5px dashed var(--khaki-border);
        border-radius: 10px;
        background: #fdfcf9;
        color: var(--khaki-darker);
        font-size: 0.76rem;
        font-weight: 700;
        cursor: pointer;
    }
    #scan-file-input { display: none; }

    .mob-file-list { display: flex; flex-direction: column; gap: 6px; margin-top: 10px; }
    .mob-file-item {
        display: flex;
        align-items: center;
        gap: 8px;
        background: var(--khaki-bg);
        border: 1px solid var(--khaki-border);
        border-radius: 8px;
        padding: 6px 10px;
    }
    .mob-file-thumb {
        width: 36px;
        height: 36px;
        border-radius: 6px;
        background: var(--khaki-soft);
        display: grid;
        place-items: center;
        font-size: 1rem;
        flex-shrink: 0;
    }
    .mob-file-thumb img { width: 36px; height: 36px; border-radius: 6px; object-fit: cover; }
    .mob-file-info { flex: 1; min-width: 0; }
    .mob-file-name { font-size: 0.74rem; font-weight: 700; color: #292524; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .mob-file-size { font-size: 0.64rem; color: #78716c; margin-top: 1px; }
    .mob-file-del {
        background: #fee2e2;
        border: none;
        border-radius: 6px;
        color: #dc2626;
        cursor: pointer;
        padding: 3px 6px;
        font-size: 0.74rem;
        font-weight: 700;
    }

    /* ── Action Buttons ── */
    .btn-step-next {
        width: 100%;
        padding: 11px;
        background: linear-gradient(135deg, var(--khaki-dark) 0%, var(--khaki-primary) 100%);
        color: #ffffff;
        border: none;
        border-radius: 11px;
        font-size: 0.88rem;
        font-weight: 800;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        box-shadow: 0 3px 12px rgba(138, 108, 66, 0.3);
        transition: transform 0.12s;
    }
    .btn-step-next:active { transform: scale(0.98); }

    .mob-submit {
        width: 100%;
        padding: 12px;
        background: linear-gradient(135deg, #059669 0%, #10b981 100%);
        color: #ffffff;
        border: none;
        border-radius: 11px;
        font-size: 0.92rem;
        font-weight: 800;
        cursor: pointer;
        box-shadow: 0 3px 12px rgba(16, 185, 129, 0.3);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        margin-top: 10px;
    }
    .mob-submit:active { transform: scale(0.98); }
    .mob-submit:disabled { opacity: 0.7; cursor: not-allowed; }

    /* ── Bottom Navigation Bar (Khaki) ── */
    .mob-bottom-nav {
        flex-shrink: 0;
        width: 100%;
        background: #ffffff;
        border-top: 1px solid var(--khaki-border);
        display: flex;
        align-items: center;
        justify-content: space-around;
        padding: 8px 6px 6px;
        box-shadow: 0 -4px 16px rgba(92, 71, 40, 0.08);
        z-index: 90;
        position: relative;
    }
    .mbn-link {
        flex: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 3px;
        text-decoration: none;
        color: #78716c;
        font-size: 0.65rem;
        font-weight: 700;
    }
    .mbn-link.active { color: var(--khaki-primary); }
    .mbn-icon { font-size: 1.25rem; line-height: 1; display: inline-flex; align-items: center; justify-content: center; }
    .mbn-icon svg { display: block; }

    /* ── Tombol Navigasi Virtual Ponsel (Android 3-Button Bar) ── */
    .phone-nav-bar {
        flex-shrink: 0;
        width: 100%;
        height: 42px;
        min-height: 42px;
        background: #17130e;
        display: flex;
        align-items: center;
        justify-content: space-around;
        z-index: 100;
        border-top: 1px solid rgba(255, 255, 255, 0.08);
        position: relative;
    }
    @media (min-width: 481px) {
        .phone-nav-bar {
            border-bottom-left-radius: 35px;
            border-bottom-right-radius: 35px;
        }
    }
    .pnb-key {
        background: none;
        border: none;
        color: #d1c7bc;
        padding: 8px 24px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        transition: background 0.15s, color 0.15s;
        text-decoration: none;
    }
    .pnb-key:hover, .pnb-key:active {
        background: rgba(255, 255, 255, 0.15);
        color: #ffffff;
    }
    .pnb-home-circle {
        width: 13px;
        height: 13px;
        border-radius: 50%;
        border: 2px solid currentColor;
    }
    .pnb-recent-square {
        width: 12px;
        height: 12px;
        border-radius: 2.5px;
        border: 2px solid currentColor;
    }

    /* ── Camera Modal ── */
    .cam-modal {
        display: none; position: fixed; inset: 0; z-index: 200;
        background: #000; flex-direction: column;
    }
    .cam-modal.open { display: flex; }
    .cam-topbar {
        display: flex; align-items: center; justify-content: space-between;
        padding: 16px 20px; background: rgba(0,0,0,.6);
        color: #fff; position: absolute; top: 0; left: 0; right: 0; z-index: 10;
    }
    .cam-close { background: none; border: none; color: #fff; font-size: 1.4rem; cursor: pointer; }
    #cam-video { width: 100%; height: 100%; object-fit: cover; }
    .cam-controls {
        position: absolute; bottom: 0; left: 0; right: 0;
        padding: 24px 40px env(safe-area-inset-bottom, 24px);
        display: flex; align-items: center; justify-content: space-between;
        background: rgba(0,0,0,.5);
    }
    .cam-switch, .cam-flash {
        width: 44px; height: 44px; border-radius: 50%;
        background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.3);
        color: #fff; font-size: 1.3rem; cursor: pointer;
        display: grid; place-items: center;
    }
    .cam-shutter {
        width: 68px; height: 68px; border-radius: 50%;
        background: #fff; border: 4px solid rgba(255,255,255,.4);
        cursor: pointer;
    }
    #cam-canvas { display: none; }
</style>

<div class="mob-shell">

    {{-- Status Bar Ponsel (Diam Permanen di Atas, Tidak Gerak Saat Scroll) --}}
    <div class="phone-status-bar">
        <div class="psb-clock" id="phone-clock">{{ now()->format('H:i') }}</div>
        <div class="psb-notch">
            <span class="psb-speaker"></span>
            <span class="psb-camera-dot"></span>
        </div>
        <div class="psb-indicators">
            <span class="psb-signal" title="Sinyal 5G">
                <svg width="15" height="11" viewBox="0 0 15 11" fill="currentColor">
                    <rect x="0" y="8" width="2" height="3" rx="0.5"/>
                    <rect x="3.2" y="6" width="2" height="5" rx="0.5"/>
                    <rect x="6.4" y="4" width="2" height="7" rx="0.5"/>
                    <rect x="9.6" y="2" width="2" height="9" rx="0.5"/>
                    <rect x="12.8" y="0" width="2" height="11" rx="0.5"/>
                </svg>
                <span class="psb-net-type">5G</span>
            </span>
            <span class="psb-wifi" title="Wi-Fi">
                <svg width="14" height="11" viewBox="0 0 16 12" fill="currentColor">
                    <path d="M8 9.5a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3zm-4.24-3.53a6 6 0 0 1 8.48 0l-1.41 1.41a4 4 0 0 0-5.66 0L3.76 5.97zm-2.83-2.83a10 10 0 0 1 14.14 0l-1.41 1.41a8 8 0 0 0-11.32 0L.93 3.14z"/>
                </svg>
            </span>
            <div class="psb-battery-unit" title="Baterai 98%">
                <span class="psb-battery-text">98%</span>
                <div class="psb-battery-outline">
                    <div class="psb-battery-level"></div>
                </div>
                <div class="psb-battery-cap"></div>
            </div>
        </div>
    </div>

    {{-- Area Konten yang Bisa di-Scroll di Bawah Status Bar --}}
    <div class="mob-scroll-area">

        {{-- Khaki Header --}}
        <header class="mob-header">
        <div class="mob-header-inner">
            <a href="{{ route('masyarakat.dashboard') }}" class="mob-back-btn">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="19" y1="12" x2="5" y2="12"></line>
                    <polyline points="12 19 5 12 12 5"></polyline>
                </svg>
            </a>
            <div class="mob-header-info">
                <h1 class="mob-header-title">Ajukan Permohonan</h1>
                <div class="mob-header-sub">PATEN SPACE · Kecamatan Jatisari</div>
            </div>
        </div>
    </header>

    {{-- Stepper Bar --}}
    <div class="mob-steps-wrap">
        <div class="mob-steps">
            <div class="mob-step">
                <div class="mob-step-dot active" id="step-dot-1">1</div>
                <div class="mob-step-label active" id="step-lbl-1">Layanan</div>
            </div>
            <div class="mob-step-line" id="step-line-1"></div>
            <div class="mob-step">
                <div class="mob-step-dot" id="step-dot-2">2</div>
                <div class="mob-step-label" id="step-lbl-2">Data Diri</div>
            </div>
            <div class="mob-step-line" id="step-line-2"></div>
            <div class="mob-step">
                <div class="mob-step-dot" id="step-dot-3">3</div>
                <div class="mob-step-label" id="step-lbl-3">Detail</div>
            </div>
            <div class="mob-step-line" id="step-line-3"></div>
            <div class="mob-step">
                <div class="mob-step-dot" id="step-dot-4">4</div>
                <div class="mob-step-label" id="step-lbl-4">Dokumen</div>
            </div>
        </div>
    </div>

    {{-- Form Body --}}
    <div class="mob-body">

        @if($hasSubmittedToday ?? false)
            <div style="background:#fffbeb;border:1.5px solid #fde68a;color:#92400e;border-radius:12px;padding:14px 16px;font-size:0.8rem;margin-bottom:14px;">
                <strong>⚠️ Batas Pengajuan Harian Tercapai</strong>
                <p style="margin:4px 0 8px;font-size:0.75rem;line-height:1.4;">
                    Anda sudah mengajukan 1 permohonan hari ini. Berdasarkan ketentuan, setiap masyarakat hanya diperbolehkan mengajukan <strong>1 permohonan setiap harinya</strong>. Anda dapat mengajukan kembali besok.
                </p>
                <a href="{{ route('masyarakat.riwayat') }}" style="display:inline-block;background:var(--khaki-primary);color:#fff;padding:7px 14px;border-radius:8px;font-size:0.74rem;font-weight:700;text-decoration:none;">
                    Lihat Riwayat Pengajuan
                </a>
            </div>
        @endif

        @if($errors->any())
            <div style="background:#fee2e2;border:1px solid #fca5a5;color:#991b1b;border-radius:12px;padding:12px 14px;font-size:0.78rem;margin-bottom:14px;">
                <strong>⚠️ Mohon periksa kembali isian:</strong>
                <ul style="margin:4px 0 0 16px;">
                    @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                </ul>
            </div>
        @endif

        <form action="{{ $actionUrl }}" method="POST" enctype="multipart/form-data" id="mob-form">
            @csrf
            <input type="hidden" name="tanggal_daftar" value="{{ now()->format('Y-m-d') }}">
            <input type="hidden" id="hidden-jenis-layanan" name="jenis_layanan" value="{{ old('jenis_layanan', $selectedService) }}">

            {{-- STEP 1: Pilih Layanan --}}
            <div id="mob-step-1">
                <div class="mob-card">
                    <div class="mob-card-head">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--khaki-primary)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="7" height="7"></rect>
                            <rect x="14" y="3" width="7" height="7"></rect>
                            <rect x="14" y="14" width="7" height="7"></rect>
                            <rect x="3" y="14" width="7" height="7"></rect>
                        </svg>
                        Pilih Jenis Layanan Administrasi
                    </div>

                    <div class="mob-services-grid">
                        {{-- KTP --}}
                        <button type="button"
                            class="mob-service-pill {{ old('jenis_layanan', $selectedService) === 'KTP' ? 'selected' : '' }}"
                            data-service="KTP" onclick="selectService('KTP')">
                            <div class="msp-icon-box">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="4" width="18" height="16" rx="3"></rect>
                                    <circle cx="9" cy="10" r="2"></circle>
                                    <line x1="15" y1="8" x2="17" y2="8"></line>
                                    <line x1="15" y1="12" x2="17" y2="12"></line>
                                    <line x1="7" y1="16" x2="17" y2="16"></line>
                                </svg>
                            </div>
                            <div class="msp-title">KTP Pembaharuan</div>
                        </button>

                        {{-- PRR --}}
                        <button type="button"
                            class="mob-service-pill {{ old('jenis_layanan', $selectedService) === 'PRR' ? 'selected' : '' }}"
                            data-service="PRR" onclick="selectService('PRR')">
                            <div class="msp-icon-box">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path>
                                    <rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect>
                                    <path d="M9 14l2 2 4-4"></path>
                                </svg>
                            </div>
                            <div class="msp-title">PRR / KTP Baru</div>
                        </button>

                        {{-- KK --}}
                        <button type="button"
                            class="mob-service-pill {{ old('jenis_layanan', $selectedService) === 'KK' ? 'selected' : '' }}"
                            data-service="KK" onclick="selectService('KK')">
                            <div class="msp-icon-box">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="9" cy="7" r="4"></circle>
                                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                                </svg>
                            </div>
                            <div class="msp-title">Kartu Keluarga</div>
                        </button>

                        {{-- Akta Lahir --}}
                        <button type="button"
                            class="mob-service-pill {{ old('jenis_layanan', $selectedService) === 'Akta Lahir' ? 'selected' : '' }}"
                            data-service="Akta Lahir" onclick="selectService('Akta Lahir')">
                            <div class="msp-icon-box">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 2a5 5 0 0 1 5 5c0 2-1 3.5-2.5 4.5l1.5 6.5-4-2-4 2 1.5-6.5C8 10.5 7 9 7 7a5 5 0 0 1 5-5z"></path>
                                </svg>
                            </div>
                            <div class="msp-title">Akta Kelahiran</div>
                        </button>

                        {{-- Akta Kematian --}}
                        <button type="button"
                            class="mob-service-pill {{ old('jenis_layanan', $selectedService) === 'Akta Kematian' ? 'selected' : '' }}"
                            data-service="Akta Kematian" onclick="selectService('Akta Kematian')">
                            <div class="msp-icon-box">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                    <polyline points="14 2 14 8 20 8"></polyline>
                                    <line x1="16" y1="13" x2="8" y2="13"></line>
                                    <line x1="16" y1="17" x2="8" y2="17"></line>
                                </svg>
                            </div>
                            <div class="msp-title">Akta Kematian</div>
                        </button>

                        {{-- Kedatangan --}}
                        <button type="button"
                            class="mob-service-pill {{ old('jenis_layanan', $selectedService) === 'Kedatangan' ? 'selected' : '' }}"
                            data-service="Kedatangan" onclick="selectService('Kedatangan')">
                            <div class="msp-icon-box">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                                    <polyline points="9 22 9 12 15 12 15 22"></polyline>
                                </svg>
                            </div>
                            <div class="msp-title">Kedatangan</div>
                        </button>

                        {{-- Pindah --}}
                        <button type="button"
                            class="mob-service-pill {{ old('jenis_layanan', $selectedService) === 'Pindah' ? 'selected' : '' }}"
                            data-service="Pindah" onclick="selectService('Pindah')" style="grid-column: span 2;">
                            <div class="msp-icon-box">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="1" y="3" width="15" height="13"></rect>
                                    <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon>
                                    <circle cx="5.5" cy="18.5" r="2.5"></circle>
                                    <circle cx="18.5" cy="18.5" r="2.5"></circle>
                                </svg>
                            </div>
                            <div class="msp-title">Surat Pindah (SKPWNI)</div>
                        </button>
                    </div>

                    @error('jenis_layanan')<p class="mob-error">{{ $message }}</p>@enderror

                    {{-- Live Requirement Preview on Step 1 --}}
                    <div id="mob-step1-req-preview" class="mob-req-notice" style="margin-top:14px;display:none;">
                        <div class="mob-req-notice-head">
                            <span class="mob-req-notice-icon">📋</span>
                            <span id="mob-step1-req-title">Berkas Persyaratan:</span>
                        </div>
                        <ul id="mob-step1-req-list" class="mob-req-list"></ul>
                    </div>
                </div>

                <button type="button" onclick="goStep(2)" class="btn-step-next">
                    Lanjut ke Data Diri →
                </button>
            </div>

            {{-- STEP 2: Data Diri --}}
            <div id="mob-step-2" style="display:none;">
                <div class="mob-card">
                    <div class="mob-card-head">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--khaki-primary)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                        Identitas Pemohon
                    </div>

                    <div class="mob-field">
                        <label class="mob-label">Nama Lengkap <span>*</span></label>
                        <input class="mob-input {{ $errors->has('nama_lengkap') ? 'error' : '' }}"
                            name="nama_lengkap" type="text"
                            placeholder="Nama sesuai KTP"
                            value="{{ old('nama_lengkap', $citizen->name ?? '') }}" required>
                        @error('nama_lengkap')<p class="mob-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="mob-field">
                        <label class="mob-label">Nomor Induk Kependudukan (NIK) <span>*</span></label>
                        <input class="mob-input {{ $errors->has('nik') ? 'error' : '' }}" name="nik" type="text"
                            inputmode="numeric" maxlength="16"
                            placeholder="16 digit NIK"
                            value="{{ old('nik', $citizen->nik ?? '') }}" required>
                        @error('nik')<p class="mob-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="mob-grid-2">
                        <div class="mob-field">
                            <label class="mob-label">Jenis Kelamin</label>
                            <select class="mob-select" name="jenis_kelamin">
                                <option value="">Pilih</option>
                                <option value="L" {{ old('jenis_kelamin') == 'L' ? 'selected' : '' }}>Laki-laki</option>
                                <option value="P" {{ old('jenis_kelamin') == 'P' ? 'selected' : '' }}>Perempuan</option>
                            </select>
                        </div>
                        <div class="mob-field">
                            <label class="mob-label">No. Telepon / WA</label>
                            <input class="mob-input" name="no_telepon" type="tel"
                                placeholder="08xxxxxxxxxx"
                                value="{{ old('no_telepon', $citizen->no_telepon ?? '') }}">
                        </div>
                    </div>

                    <div class="mob-grid-2" id="mob-ttl-group" style="{{ in_array(old('jenis_layanan', $selectedService), ['KK', 'Kedatangan', 'Pindah'], true) ? 'display:none;' : '' }}">
                        <div class="mob-field">
                            <label class="mob-label">Tempat Lahir</label>
                            <input class="mob-input" name="tempat_lahir" type="text"
                                placeholder="Kota Lahir"
                                value="{{ old('tempat_lahir') }}">
                        </div>
                        <div class="mob-field">
                            <label class="mob-label">Tanggal Lahir</label>
                            <input class="mob-input" name="tanggal_lahir" type="text"
                                placeholder="dd-mm-yyyy"
                                value="{{ old('tanggal_lahir') }}">
                        </div>
                    </div>

                    <div class="mob-field">
                        <label class="mob-label">Alamat / Nama Jalan</label>
                        <input class="mob-input" name="jalan" type="text"
                            placeholder="Dusun Krajan / Jl. Mawar" value="{{ old('jalan') }}">
                    </div>

                    <div class="mob-grid-2">
                        <div class="mob-field">
                            <label class="mob-label">RT</label>
                            <input class="mob-input" name="rt" type="text" placeholder="001" value="{{ old('rt') }}">
                        </div>
                        <div class="mob-field">
                            <label class="mob-label">RW</label>
                            <input class="mob-input" name="rw" type="text" placeholder="002" value="{{ old('rw') }}">
                        </div>
                    </div>

                    <div class="mob-field">
                        <label class="mob-label">Desa / Kelurahan</label>
                        <select class="mob-select" name="desa">
                            <option value="">Pilih Desa di Jatisari</option>
                            @foreach(['Barugbug','Situdam','Balonggandu','Kalijati','Jatisari','Mekarsari','Cirejag','Cikalongsari','Jatiragas','Jatiwangi','Jatibaru','Telarsari','Sukamekar','Pacing'] as $desa)
                                <option value="{{ $desa }}" {{ old('desa') == $desa ? 'selected' : '' }}>{{ $desa }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div style="display:flex;gap:10px;">
                    <button type="button" onclick="goStep(1)"
                        style="flex:0 0 48px;padding:14px;background:var(--khaki-soft);color:var(--khaki-darker);border:1px solid var(--khaki-border);border-radius:14px;font-size:0.95rem;font-weight:700;cursor:pointer;">←</button>
                    <button type="button" onclick="goStep(3)" class="btn-step-next" style="flex:1;">
                        Lanjut ke Detail Layanan →
                    </button>
                </div>
            </div>

            {{-- STEP 3: Detail Layanan --}}
            <div id="mob-step-3" style="display:none;">

                {{-- KTP --}}
                <div class="mob-service-section" data-for="KTP">
                    <div class="mob-card">
                        <div class="mob-card-head">Detail KTP Pembaharuan</div>

                        {{-- Persyaratan Berkas --}}
                        <div class="mob-req-notice">
                            <div class="mob-req-notice-head">
                                <span class="mob-req-notice-icon">📋</span>
                                <span>Berkas yang Harus Dilengkapi:</span>
                            </div>
                            <ul class="mob-req-list">
                                <li>KTP asli (bagi KTP rusak / perubahan data)</li>
                                <li>Fotocopy Kartu Keluarga (KK)</li>
                                <li>Surat kehilangan dari kepolisian (wajib jika KTP hilang)</li>
                                <li>Dokumen pendukung lainnya</li>
                            </ul>
                        </div>

                        <div class="mob-field">
                            <label class="mob-label">Nomor KK</label>
                            <input class="mob-input" name="nomor_kk" type="text" placeholder="16 digit nomor KK" value="{{ old('nomor_kk') }}">
                        </div>

                        <div class="mob-field">
                            <label class="mob-label">Alasan Pembaharuan</label>
                            <select class="mob-select" name="alasan_pembaruan" id="ktp_alasan_pembaruan" onchange="checkKtpAlasan(this.value)">
                                <option value="">Pilih alasan</option>
                                <option value="Hilang" {{ old('alasan_pembaruan')=='Hilang'?'selected':'' }}>Hilang</option>
                                <option value="Rusak" {{ old('alasan_pembaruan')=='Rusak'?'selected':'' }}>Rusak</option>
                                <option value="Perubahan Data" {{ old('alasan_pembaruan')=='Perubahan Data'?'selected':'' }}>Perubahan Data</option>
                            </select>
                        </div>

                        <div id="ktp-hilang-info" style="{{ old('alasan_pembaruan') === 'Hilang' ? '' : 'display:none;' }}background:#fffbeb;border:1px solid #fde68a;border-left:4px solid #d97706;border-radius:10px;padding:10px 13px;margin-top:10px;font-size:0.8rem;color:#92400e;line-height:1.45;">
                            <div style="font-weight:700;display:flex;align-items:center;gap:6px;margin-bottom:3px;">
                                <span>⚠️</span>
                                <span>Catatan Pengajuan KTP Hilang:</span>
                            </div>
                            <p style="margin:0;">Silakan lampirkan <strong>Surat Keterangan Kehilangan dari Kepolisian</strong> serta <strong>dokumen pendukung</strong> (seperti Fotocopy KK) pada langkah upload dokumen.</p>
                        </div>
                    </div>
                </div>

                {{-- PRR --}}
                <div class="mob-service-section" data-for="PRR">
                    <div class="mob-card">
                        <div class="mob-card-head">Detail PRR / KTP Baru</div>

                        {{-- Persyaratan Berkas --}}
                        <div class="mob-req-notice">
                            <div class="mob-req-notice-head">
                                <span class="mob-req-notice-icon">📋</span>
                                <span>Berkas yang Harus Dilengkapi:</span>
                            </div>
                            <ul class="mob-req-list">
                                <li>Fotocopy Kartu Keluarga (KK)</li>
                                <li>Akta kelahiran / Ijazah</li>
                            </ul>
                        </div>

                        <div class="mob-field">
                            <label class="mob-label">Tanggal Kedatangan</label>
                            <input class="mob-input" id="prr_tanggal_kedatangan" name="tanggal_kedatangan" type="date" value="{{ old('tanggal_kedatangan') }}">
                        </div>
                        <div class="mob-grid-2">
                            <div class="mob-field">
                                <label class="mob-label">Bulan</label>
                                <input class="mob-input" id="prr_bulan" name="bulan" type="text" placeholder="Contoh: JAN" value="{{ old('bulan') }}">
                            </div>
                            <div class="mob-field">
                                <label class="mob-label">Minggu Ke</label>
                                <input class="mob-input" id="prr_minggu_ke" name="minggu_ke" type="text" placeholder="1" value="{{ old('minggu_ke') }}">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- KK --}}
                <div class="mob-service-section" data-for="KK">
                    <div class="mob-card">
                        <div class="mob-card-head">Detail Kartu Keluarga</div>

                        {{-- Persyaratan Berkas --}}
                        <div class="mob-req-notice">
                            <div class="mob-req-notice-head">
                                <span class="mob-req-notice-icon">📋</span>
                                <span>Berkas yang Harus Dilengkapi:</span>
                            </div>
                            <ul class="mob-req-list">
                                <li>Kartu Keluarga (KK) asli</li>
                                <li>KTP Kepala Keluarga</li>
                                <li>Buku nikah (3 lembar utama)</li>
                                <li>Berkas pendukung lainnya seperti ijazah, surat keterangan pekerjaan jika ada perubahan (lampirkan)</li>
                            </ul>
                        </div>

                        <div class="mob-field">
                            <label class="mob-label">Nomor KK</label>
                            <input class="mob-input" name="nomor_kk" type="text" placeholder="16 digit nomor KK" value="{{ old('nomor_kk') }}">
                        </div>
                        <div class="mob-field">
                            <label class="mob-label">Nama Kepala Keluarga</label>
                            <input class="mob-input" name="kepala_keluarga" type="text" placeholder="Nama Kepala Keluarga" value="{{ old('kepala_keluarga') }}">
                        </div>
                        <div class="mob-grid-2">
                            <div class="mob-field">
                                <label class="mob-label">Hubungan</label>
                                <input class="mob-input" name="hubungan" type="text" placeholder="Hubungan" value="{{ old('hubungan') }}">
                            </div>
                            <div class="mob-field">
                                <label class="mob-label">Jumlah Anggota</label>
                                <input class="mob-input" name="jumlah_anggota" type="text" placeholder="Contoh: 4" value="{{ old('jumlah_anggota') }}">
                            </div>
                        </div>
                        <div class="mob-field">
                            <label class="mob-label">Keterangan</label>
                            <textarea class="mob-textarea" name="keterangan_kk" rows="2" placeholder="Keterangan permohonan KK">{{ old('keterangan_kk') }}</textarea>
                        </div>

                        @php
                            $hasAnggotaOld = false;
                            for ($chk = 0; $chk < 7; $chk++) {
                                if (old('anggota_kk.'.$chk.'.nama') || old('anggota_kk.'.$chk.'.nik') || old('anggota_kk.'.$chk.'.shdk')) {
                                    $hasAnggotaOld = true;
                                    break;
                                }
                            }
                            $hasPerubahanOld = false;
                            for ($chk = 0; $chk < 5; $chk++) {
                                if (old('perubahan_kk.'.$chk.'.semula') || old('perubahan_kk.'.$chk.'.menjadi') || old('perubahan_kk.'.$chk.'.dasar')) {
                                    $hasPerubahanOld = true;
                                    break;
                                }
                            }
                        @endphp

                        {{-- Daftar Anggota Keluarga (Collapsible Accordion) --}}
                        <details class="mob-accordion-card" {{ $hasAnggotaOld ? 'open' : '' }}>
                            <summary class="mob-accordion-head">
                                <div class="mob-accordion-head-left">
                                    <span class="mob-accordion-icon">👨‍👩‍👧‍👦</span>
                                    <div>
                                        <div class="mob-accordion-title">Daftar Anggota Keluarga</div>
                                        <div class="mob-accordion-desc">Data anggota keluarga (hingga 7 orang)</div>
                                    </div>
                                </div>
                                <span class="mob-accordion-pill">
                                    <span class="mob-accordion-chevron">▾</span>
                                </span>
                            </summary>
                            <div class="mob-accordion-body">
                                <p style="font-size:0.7rem;color:#78716c;margin:0 0 10px;">Isi data anggota keluarga yang akan dimasukkan ke KK:</p>

                                {{-- Anggota #1: Terbuka default --}}
                                <div class="mob-sub-accordion" style="border-color:var(--khaki-border,#e5e0d3);">
                                    <div class="mob-sub-head" style="background:#f4f0e6;cursor:default;">
                                        <div class="mob-sub-badge">
                                            <span class="mob-sub-tag">Anggota #1</span>
                                            <span style="font-size:0.68rem;color:#78716c;font-weight:600;">(Utama)</span>
                                        </div>
                                    </div>
                                    <div class="mob-sub-content">
                                        <div class="mob-field" style="margin-bottom:8px;">
                                            <label class="mob-sublabel">Nama Lengkap</label>
                                            <input class="mob-input" type="text" name="anggota_kk[0][nama]"
                                                   value="{{ old('anggota_kk.0.nama') }}"
                                                   placeholder="Nama lengkap anggota keluarga">
                                        </div>
                                        <div class="mob-grid-2">
                                            <div class="mob-field" style="margin-bottom:0;">
                                                <label class="mob-sublabel">NIK (16 Digit)</label>
                                                <input class="mob-input" type="text" name="anggota_kk[0][nik]"
                                                       value="{{ old('anggota_kk.0.nik') }}"
                                                       placeholder="16 digit NIK" maxlength="16" inputmode="numeric">
                                            </div>
                                            <div class="mob-field" style="margin-bottom:0;">
                                                <label class="mob-sublabel">SHDK</label>
                                                <input class="mob-input" type="text" name="anggota_kk[0][shdk]"
                                                       value="{{ old('anggota_kk.0.shdk') }}"
                                                       placeholder="Kepala / Istri / Anak">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Anggota #2 s/d #7: Sub-accordion buka/tutup --}}
                                @for($i = 1; $i < 7; $i++)
                                @php
                                    $itemFilled = old('anggota_kk.'.$i.'.nama') || old('anggota_kk.'.$i.'.nik') || old('anggota_kk.'.$i.'.shdk');
                                    $namaVal = old('anggota_kk.'.$i.'.nama');
                                @endphp
                                <details class="mob-sub-accordion" {{ $itemFilled ? 'open' : '' }}>
                                    <summary class="mob-sub-head">
                                        <div class="mob-sub-badge">
                                            <span class="mob-sub-tag">Anggota #{{ $i + 1 }}</span>
                                            <span class="mob-sub-preview" id="preview-anggota-{{ $i }}">{{ $namaVal ? '• '.$namaVal : '' }}</span>
                                        </div>
                                        <span class="mob-sub-btn" id="btn-anggota-{{ $i }}">
                                            <span>{{ $itemFilled ? '✓ Terisi' : '+ Tambah' }}</span>
                                            <span class="mob-sub-chevron">▾</span>
                                        </span>
                                    </summary>
                                    <div class="mob-sub-content">
                                        <div class="mob-field" style="margin-bottom:8px;">
                                            <label class="mob-sublabel">Nama Lengkap</label>
                                            <input class="mob-input" type="text" name="anggota_kk[{{ $i }}][nama]"
                                                   value="{{ old('anggota_kk.'.$i.'.nama') }}"
                                                   placeholder="Nama lengkap anggota keluarga">
                                        </div>
                                        <div class="mob-grid-2">
                                            <div class="mob-field" style="margin-bottom:0;">
                                                <label class="mob-sublabel">NIK (16 Digit)</label>
                                                <input class="mob-input" type="text" name="anggota_kk[{{ $i }}][nik]"
                                                       value="{{ old('anggota_kk.'.$i.'.nik') }}"
                                                       placeholder="16 digit NIK" maxlength="16" inputmode="numeric">
                                            </div>
                                            <div class="mob-field" style="margin-bottom:0;">
                                                <label class="mob-sublabel">SHDK</label>
                                                <input class="mob-input" type="text" name="anggota_kk[{{ $i }}][shdk]"
                                                       value="{{ old('anggota_kk.'.$i.'.shdk') }}"
                                                       placeholder="Hubungan">
                                            </div>
                                        </div>
                                    </div>
                                </details>
                                @endfor
                            </div>
                        </details>

                        {{-- Perubahan Data (Collapsible Accordion) --}}
                        <details class="mob-accordion-card" {{ $hasPerubahanOld ? 'open' : '' }}>
                            <summary class="mob-accordion-head">
                                <div class="mob-accordion-head-left">
                                    <span class="mob-accordion-icon">📝</span>
                                    <div>
                                        <div class="mob-accordion-title">Perubahan Data</div>
                                        <div class="mob-accordion-desc">Pendidikan, pekerjaan, agama, dll (Opsional)</div>
                                    </div>
                                </div>
                                <span class="mob-accordion-pill">
                                    <span class="mob-accordion-chevron">▾</span>
                                </span>
                            </summary>
                            <div class="mob-accordion-body">
                                <p style="font-size:0.7rem;color:#78716c;margin:0 0 10px;">Isi jika terdapat data yang diperbarui:</p>

                                {{-- Perubahan #1: Terbuka default di dalam section perubahan --}}
                                <div class="mob-sub-accordion" style="border-color:var(--khaki-border,#e5e0d3);">
                                    <div class="mob-sub-head" style="background:#f4f0e6;cursor:default;">
                                        <div class="mob-sub-badge">
                                            <span class="mob-sub-tag">Perubahan #1</span>
                                            <span style="font-size:0.68rem;color:#78716c;font-weight:600;">(Baris 1)</span>
                                        </div>
                                    </div>
                                    <div class="mob-sub-content">
                                        <div class="mob-grid-2" style="margin-bottom:8px;">
                                            <div class="mob-field" style="margin-bottom:0;">
                                                <label class="mob-sublabel">Data Semula</label>
                                                <input class="mob-input" type="text" name="perubahan_kk[0][semula]"
                                                       value="{{ old('perubahan_kk.0.semula') }}"
                                                       placeholder="Sebelumnya">
                                            </div>
                                            <div class="mob-field" style="margin-bottom:0;">
                                                <label class="mob-sublabel">Data Menjadi</label>
                                                <input class="mob-input" type="text" name="perubahan_kk[0][menjadi]"
                                                       value="{{ old('perubahan_kk.0.menjadi') }}"
                                                       placeholder="Data baru">
                                            </div>
                                        </div>
                                        <div class="mob-field" style="margin-bottom:0;">
                                            <label class="mob-sublabel">Dasar Perubahan</label>
                                            <input class="mob-input" type="text" name="perubahan_kk[0][dasar]"
                                                   value="{{ old('perubahan_kk.0.dasar') }}"
                                                   placeholder="Contoh: Ijazah / SK / Buku Nikah">
                                        </div>
                                    </div>
                                </div>

                                {{-- Perubahan #2 s/d #5: Sub-accordion buka/tutup --}}
                                @for($i = 1; $i < 5; $i++)
                                @php
                                    $itemFilled = old('perubahan_kk.'.$i.'.semula') || old('perubahan_kk.'.$i.'.menjadi') || old('perubahan_kk.'.$i.'.dasar');
                                    $semulaVal = old('perubahan_kk.'.$i.'.semula');
                                    $menjadiVal = old('perubahan_kk.'.$i.'.menjadi');
                                    $prevText = ($semulaVal && $menjadiVal) ? ($semulaVal . ' → ' . $menjadiVal) : ($semulaVal ?: $menjadiVal);
                                @endphp
                                <details class="mob-sub-accordion" {{ $itemFilled ? 'open' : '' }}>
                                    <summary class="mob-sub-head">
                                        <div class="mob-sub-badge">
                                            <span class="mob-sub-tag">Perubahan #{{ $i + 1 }}</span>
                                            <span class="mob-sub-preview" id="preview-perubahan-{{ $i }}">{{ $prevText ? '• '.$prevText : '' }}</span>
                                        </div>
                                        <span class="mob-sub-btn" id="btn-perubahan-{{ $i }}">
                                            <span>{{ $itemFilled ? '✓ Terisi' : '+ Tambah' }}</span>
                                            <span class="mob-sub-chevron">▾</span>
                                        </span>
                                    </summary>
                                    <div class="mob-sub-content">
                                        <div class="mob-grid-2" style="margin-bottom:8px;">
                                            <div class="mob-field" style="margin-bottom:0;">
                                                <label class="mob-sublabel">Data Semula</label>
                                                <input class="mob-input" type="text" name="perubahan_kk[{{ $i }}][semula]"
                                                       value="{{ old('perubahan_kk.'.$i.'.semula') }}"
                                                       placeholder="Sebelumnya">
                                            </div>
                                            <div class="mob-field" style="margin-bottom:0;">
                                                <label class="mob-sublabel">Data Menjadi</label>
                                                <input class="mob-input" type="text" name="perubahan_kk[{{ $i }}][menjadi]"
                                                       value="{{ old('perubahan_kk.'.$i.'.menjadi') }}"
                                                       placeholder="Data baru">
                                            </div>
                                        </div>
                                        <div class="mob-field" style="margin-bottom:0;">
                                            <label class="mob-sublabel">Dasar Perubahan</label>
                                            <input class="mob-input" type="text" name="perubahan_kk[{{ $i }}][dasar]"
                                                   value="{{ old('perubahan_kk.'.$i.'.dasar') }}"
                                                   placeholder="Contoh: Ijazah / SK / Buku Nikah">
                                        </div>
                                    </div>
                                </details>
                                @endfor
                            </div>
                        </details>
                    </div>
                </div>

                {{-- Akta Lahir --}}
                <div class="mob-service-section" data-for="Akta Lahir">
                    <div class="mob-card">
                        <div class="mob-card-head">Detail Akta Kelahiran</div>

                        {{-- Persyaratan Berkas --}}
                        <div class="mob-req-notice">
                            <div class="mob-req-notice-head">
                                <span class="mob-req-notice-icon">📋</span>
                                <span>Berkas yang Harus Dilengkapi:</span>
                            </div>
                            <ul class="mob-req-list">
                                <li>Fotocopy KTP pelapor, orang tua, dan 2 orang saksi</li>
                                <li>Fotocopy buku nikah (3 lembar utama)</li>
                                <li>Surat keterangan lahir</li>
                            </ul>
                        </div>

                        <div class="mob-field">
                            <label class="mob-label">Nama Anak</label>
                            <input class="mob-input" name="nama_anak_lahir" type="text" placeholder="Nama lengkap anak" value="{{ old('nama_anak_lahir') }}">
                        </div>
                        <div class="mob-grid-2">
                            <div class="mob-field">
                                <label class="mob-label">Berat Badan (kg)</label>
                                <input class="mob-input" name="berat_badan" type="text" placeholder="Contoh: 3.2" value="{{ old('berat_badan') }}">
                            </div>
                            <div class="mob-field">
                                <label class="mob-label">Panjang (cm)</label>
                                <input class="mob-input" name="panjang_badan" type="text" placeholder="Contoh: 49" value="{{ old('panjang_badan') }}">
                            </div>
                        </div>
                        <div class="mob-field">
                            <label class="mob-label">Tempat Lahir Detail</label>
                            <input class="mob-input" name="tempat_lahir_detail" type="text" placeholder="Klinik / RS / Bidan" value="{{ old('tempat_lahir_detail') }}">
                        </div>

                        {{-- Identitas Orang Tua --}}
                        <div class="mob-card-head" style="margin-top: 16px; border-top: 1px dashed var(--khaki-border, #e5e0d3); padding-top: 12px;">Identitas Orang Tua</div>
                        <div class="mob-grid-2">
                            <div class="mob-field">
                                <label class="mob-label">Nama Ayah</label>
                                <input class="mob-input" name="nama_ayah_lahir" type="text" placeholder="Nama ayah" value="{{ old('nama_ayah_lahir') }}">
                            </div>
                            <div class="mob-field">
                                <label class="mob-label">NIK Ayah</label>
                                <input class="mob-input" name="nik_ayah" type="text" placeholder="16 digit NIK ayah" maxlength="16" inputmode="numeric" value="{{ old('nik_ayah') }}">
                            </div>
                        </div>
                        <div class="mob-grid-2">
                            <div class="mob-field">
                                <label class="mob-label">Nama Ibu</label>
                                <input class="mob-input" name="nama_ibu_lahir" type="text" placeholder="Nama ibu" value="{{ old('nama_ibu_lahir') }}">
                            </div>
                            <div class="mob-field">
                                <label class="mob-label">NIK Ibu</label>
                                <input class="mob-input" name="nik_ibu" type="text" placeholder="16 digit NIK ibu" maxlength="16" inputmode="numeric" value="{{ old('nik_ibu') }}">
                            </div>
                        </div>

                        {{-- Identitas Pelapor --}}
                        <div class="mob-card-head" style="margin-top: 16px; border-top: 1px dashed var(--khaki-border, #e5e0d3); padding-top: 12px;">Identitas Pelapor</div>
                        <div class="mob-grid-2">
                            <div class="mob-field">
                                <label class="mob-label">Nama Pelapor</label>
                                <input class="mob-input" name="nama_pelapor" type="text" placeholder="Nama lengkap pelapor" value="{{ old('nama_pelapor') }}">
                            </div>
                            <div class="mob-field">
                                <label class="mob-label">NIK Pelapor</label>
                                <input class="mob-input" name="nik_pelapor" type="text" placeholder="16 digit NIK pelapor" maxlength="16" inputmode="numeric" value="{{ old('nik_pelapor') }}">
                            </div>
                        </div>

                        {{-- Identitas Saksi (2 Orang) --}}
                        <div class="mob-card-head" style="margin-top: 16px; border-top: 1px dashed var(--khaki-border, #e5e0d3); padding-top: 12px;">Identitas Saksi (2 Orang)</div>
                        <div class="mob-grid-2">
                            <div class="mob-field">
                                <label class="mob-label">Nama Saksi I</label>
                                <input class="mob-input" name="nama_saksi1" type="text" placeholder="Nama saksi 1" value="{{ old('nama_saksi1') }}">
                            </div>
                            <div class="mob-field">
                                <label class="mob-label">NIK Saksi I</label>
                                <input class="mob-input" name="nik_saksi1" type="text" placeholder="16 digit NIK saksi 1" maxlength="16" inputmode="numeric" value="{{ old('nik_saksi1') }}">
                            </div>
                        </div>
                        <div class="mob-grid-2">
                            <div class="mob-field">
                                <label class="mob-label">Nama Saksi II</label>
                                <input class="mob-input" name="nama_saksi2" type="text" placeholder="Nama saksi 2" value="{{ old('nama_saksi2') }}">
                            </div>
                            <div class="mob-field">
                                <label class="mob-label">NIK Saksi II</label>
                                <input class="mob-input" name="nik_saksi2" type="text" placeholder="16 digit NIK saksi 2" maxlength="16" inputmode="numeric" value="{{ old('nik_saksi2') }}">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Akta Kematian --}}
                <div class="mob-service-section" data-for="Akta Kematian">
                    <div class="mob-card">
                        <div class="mob-card-head">Detail Akta Kematian</div>

                        {{-- Persyaratan Berkas --}}
                        <div class="mob-req-notice">
                            <div class="mob-req-notice-head">
                                <span class="mob-req-notice-icon">📋</span>
                                <span>Berkas yang Harus Dilengkapi:</span>
                            </div>
                            <ul class="mob-req-list">
                                <li>Fotocopy KTP jenazah, pelapor, dan 2 orang saksi</li>
                                <li>Surat keterangan kematian dari desa</li>
                                <li>Fotocopy Kartu Keluarga (KK)</li>
                            </ul>
                        </div>

                        <div class="mob-field">
                            <label class="mob-label">Nama Almarhum/ah</label>
                            <input class="mob-input" name="nama_alm" type="text" placeholder="Nama lengkap" value="{{ old('nama_alm') }}">
                        </div>
                        <div class="mob-field">
                            <label class="mob-label">Tempat Meninggal</label>
                            <input class="mob-input" name="tempat_meninggal" type="text" placeholder="Tempat meninggal" value="{{ old('tempat_meninggal') }}">
                        </div>
                        <div class="mob-field">
                            <label class="mob-label">Tanggal Meninggal</label>
                            <input class="mob-input" name="tanggal_meninggal" type="date" value="{{ old('tanggal_meninggal') }}">
                        </div>
                        <div class="mob-field">
                            <label class="mob-label">Keterangan</label>
                            <textarea class="mob-textarea" name="keterangan_kematian" rows="2" placeholder="Penyebab / keterangan">{{ old('keterangan_kematian') }}</textarea>
                        </div>

                        {{-- Opsi SPTJM Kebenaran Data Kematian --}}
                        <div style="margin-top:14px;padding:12px 14px;background:#fdfcf9;border:1.5px solid #dcd3be;border-radius:12px;">
                            <label style="display:flex;align-items:flex-start;gap:10px;cursor:pointer;margin-bottom:0;">
                                <input type="hidden" name="sptjm_kematian" value="0">
                                <input type="checkbox" name="sptjm_kematian" id="mob_sptjm_kematian" value="1"
                                       {{ old('sptjm_kematian') ? 'checked' : '' }}
                                       onchange="toggleMobSptjm(this.checked)"
                                       style="width:20px;height:20px;accent-color:var(--khaki-primary);margin-top:2px;cursor:pointer;">
                                <div style="flex:1;">
                                    <div style="font-weight:800;font-size:0.84rem;color:var(--khaki-darker);">
                                        📄 KTP Jenazah Tidak Ada? (Gunakan SPTJM Kematian)
                                    </div>
                                    <div style="font-size:0.71rem;color:#78716c;margin-top:2px;line-height:1.4;">
                                        Centang opsi ini jika KTP almarhum/ah tidak ada. Sistem akan menyiapkan <strong>Surat Pernyataan Tanggung Jawab Mutlak (SPTJM)</strong> bermaterai Rp 10.000 disertai tanda tangan yang menyatakan dan 2 orang saksi.
                                    </div>
                                </div>
                            </label>

                            {{-- Form Khusus SPTJM Kematian --}}
                            <div id="mob_sptjm_fields" style="{{ old('sptjm_kematian') ? '' : 'display:none;' }} margin-top:12px;padding-top:12px;border-top:1px dashed var(--khaki-border,#e5e0d3);">
                                <div style="font-size:0.75rem;font-weight:800;color:var(--khaki-darker);margin-bottom:10px;display:flex;align-items:center;gap:6px;">
                                    <span>📝</span> Kelengkapan Data Jenazah untuk SPTJM:
                                </div>

                                <div class="mob-grid-2">
                                    <div class="mob-field">
                                        <label class="mob-sublabel">NIK Jenazah</label>
                                        <input class="mob-input" type="text" name="nik_jenazah"
                                               value="{{ old('nik_jenazah') }}"
                                               placeholder="16 digit NIK almarhum/ah" maxlength="16" inputmode="numeric">
                                    </div>
                                    <div class="mob-field">
                                        <label class="mob-sublabel">Tempat Lahir Jenazah</label>
                                        <input class="mob-input" type="text" name="tempat_lahir_jenazah"
                                               value="{{ old('tempat_lahir_jenazah') }}"
                                               placeholder="Kota / Kab. Lahir">
                                    </div>
                                </div>

                                <div class="mob-grid-2">
                                    <div class="mob-field">
                                        <label class="mob-sublabel">Tanggal Lahir Jenazah</label>
                                        <input class="mob-input" type="date" name="tanggal_lahir_jenazah"
                                               value="{{ old('tanggal_lahir_jenazah') }}">
                                    </div>
                                    <div class="mob-field">
                                        <label class="mob-sublabel">Penyebab Kematian</label>
                                        <input class="mob-input" type="text" name="penyebab_kematian"
                                               value="{{ old('penyebab_kematian') }}"
                                               placeholder="Contoh: Sakit Wajar / Usia Lanjut">
                                    </div>
                                </div>

                                <div class="mob-field">
                                    <label class="mob-sublabel">Alamat Terakhir Jenazah</label>
                                    <input class="mob-input" type="text" name="alamat_jenazah"
                                           value="{{ old('alamat_jenazah') }}"
                                           placeholder="Alamat domisili terakhir almarhum/ah">
                                </div>

                                <div style="font-size:0.75rem;font-weight:800;color:var(--khaki-darker);margin:12px 0 8px;display:flex;align-items:center;gap:6px;">
                                    <span>✍️</span> Data Yang Membuat Pernyataan:
                                </div>

                                <div class="mob-grid-2">
                                    <div class="mob-field">
                                        <label class="mob-sublabel">Nama Yang Menyatakan</label>
                                        <input class="mob-input" type="text" name="yang_menyatakan"
                                               value="{{ old('yang_menyatakan') }}"
                                               placeholder="Nama lengkap pembuat pernyataan">
                                    </div>
                                    <div class="mob-field">
                                        <label class="mob-sublabel">Hubungan dengan Jenazah</label>
                                        <input class="mob-input" type="text" name="hubungan_yang_menyatakan"
                                               value="{{ old('hubungan_yang_menyatakan') }}"
                                               placeholder="Contoh: Anak Kandung / Suami / Istri">
                                    </div>
                                </div>

                                <div class="mob-field">
                                    <label class="mob-sublabel">NIK Yang Menyatakan</label>
                                    <input class="mob-input" type="text" name="nik_yang_menyatakan"
                                           value="{{ old('nik_yang_menyatakan') }}"
                                           placeholder="16 digit NIK pembuat pernyataan" maxlength="16" inputmode="numeric">
                                </div>

                                <div style="padding:8px 10px;background:#f5f2eb;border-radius:8px;font-size:0.7rem;color:#5b4b2d;line-height:1.45;margin-top:6px;">
                                    📌 <strong>Perhatian:</strong> SPTJM harus ditempel <strong>Materai Rp 10.000</strong> dan ditandatangani oleh pembuat pernyataan serta <strong>2 orang saksi</strong> (yang datanya diisikan pada bagian Saksi di bawah).
                                </div>
                            </div>
                        </div>

                        {{-- Identitas Kedua Orang Tua --}}
                        <div class="mob-card-head" style="margin-top: 16px; border-top: 1px dashed var(--khaki-border, #e5e0d3); padding-top: 12px;">Identitas Kedua Orang Tua</div>
                        <div class="mob-grid-2">
                            <div class="mob-field">
                                <label class="mob-label">Nama Ayah</label>
                                <input class="mob-input" name="nama_ayah" type="text" placeholder="Nama ayah" value="{{ old('nama_ayah') }}">
                            </div>
                            <div class="mob-field">
                                <label class="mob-label">NIK Ayah</label>
                                <input class="mob-input" name="nik_ayah" type="text" placeholder="16 digit NIK ayah" maxlength="16" inputmode="numeric" value="{{ old('nik_ayah') }}">
                            </div>
                        </div>
                        <div class="mob-grid-2">
                            <div class="mob-field">
                                <label class="mob-label">Nama Ibu</label>
                                <input class="mob-input" name="nama_ibu" type="text" placeholder="Nama ibu" value="{{ old('nama_ibu') }}">
                            </div>
                            <div class="mob-field">
                                <label class="mob-label">NIK Ibu</label>
                                <input class="mob-input" name="nik_ibu" type="text" placeholder="16 digit NIK ibu" maxlength="16" inputmode="numeric" value="{{ old('nik_ibu') }}">
                            </div>
                        </div>

                        {{-- Identitas Pelapor --}}
                        <div class="mob-card-head" style="margin-top: 16px; border-top: 1px dashed var(--khaki-border, #e5e0d3); padding-top: 12px;">Identitas Pelapor</div>
                        <div class="mob-grid-2">
                            <div class="mob-field">
                                <label class="mob-label">Nama Pelapor</label>
                                <input class="mob-input" name="nama_pelapor" type="text" placeholder="Nama lengkap pelapor" value="{{ old('nama_pelapor') }}">
                            </div>
                            <div class="mob-field">
                                <label class="mob-label">NIK Pelapor</label>
                                <input class="mob-input" name="nik_pelapor" type="text" placeholder="16 digit NIK pelapor" maxlength="16" inputmode="numeric" value="{{ old('nik_pelapor') }}">
                            </div>
                        </div>

                        {{-- Identitas Saksi (2 Orang) --}}
                        <div class="mob-card-head" style="margin-top: 16px; border-top: 1px dashed var(--khaki-border, #e5e0d3); padding-top: 12px;">Identitas Saksi (2 Orang)</div>
                        <div class="mob-grid-2">
                            <div class="mob-field">
                                <label class="mob-label">Nama Saksi I</label>
                                <input class="mob-input" name="nama_saksi1" type="text" placeholder="Nama saksi 1" value="{{ old('nama_saksi1') }}">
                            </div>
                            <div class="mob-field">
                                <label class="mob-label">NIK Saksi I</label>
                                <input class="mob-input" name="nik_saksi1" type="text" placeholder="16 digit NIK saksi 1" maxlength="16" inputmode="numeric" value="{{ old('nik_saksi1') }}">
                            </div>
                        </div>
                        <div class="mob-grid-2">
                            <div class="mob-field">
                                <label class="mob-label">Nama Saksi II</label>
                                <input class="mob-input" name="nama_saksi2" type="text" placeholder="Nama saksi 2" value="{{ old('nama_saksi2') }}">
                            </div>
                            <div class="mob-field">
                                <label class="mob-label">NIK Saksi II</label>
                                <input class="mob-input" name="nik_saksi2" type="text" placeholder="16 digit NIK saksi 2" maxlength="16" inputmode="numeric" value="{{ old('nik_saksi2') }}">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Kedatangan --}}
                <div class="mob-service-section" data-for="Kedatangan">
                    <div class="mob-card">
                        <div class="mob-card-head">Detail Kedatangan</div>

                        {{-- Persyaratan Berkas --}}
                        <div class="mob-req-notice">
                            <div class="mob-req-notice-head">
                                <span class="mob-req-notice-icon">📋</span>
                                <span>Berkas yang Harus Dilengkapi:</span>
                            </div>
                            <ul class="mob-req-list">
                                <li>Surat pindah</li>
                                <li>Fotocopy KTP dan Kartu Keluarga (KK)</li>
                            </ul>
                        </div>

                        <div class="mob-field">
                            <label class="mob-label">Nama</label>
                            <input class="mob-input" name="nama_kedatangan" type="text" placeholder="Nama lengkap" value="{{ old('nama_kedatangan') }}">
                        </div>
                        <div class="mob-field">
                            <label class="mob-label">NIK</label>
                            <input class="mob-input" name="nik_kedatangan" type="text" placeholder="NIK 16 digit" value="{{ old('nik_kedatangan') }}">
                        </div>
                        <div class="mob-field">
                            <label class="mob-label">Alamat Asal</label>
                            <input class="mob-input" name="alamat_asal_kedatangan" type="text" placeholder="Alamat lengkap asal" value="{{ old('alamat_asal_kedatangan') }}">
                        </div>
                        <div class="mob-field">
                            <label class="mob-label">Alamat Tujuan di Jatisari</label>
                            <input class="mob-input" name="alamat_tujuan_kedatangan" type="text" placeholder="Dusun / RT / RW / Desa tujuan" value="{{ old('alamat_tujuan_kedatangan') }}">
                        </div>
                        <div class="mob-field">
                            <label class="mob-label">Keterangan</label>
                            <textarea class="mob-textarea" name="keterangan_kedatangan" rows="2">{{ old('keterangan_kedatangan') }}</textarea>
                        </div>
                    </div>
                </div>

                {{-- Pindah --}}
                <div class="mob-service-section" data-for="Pindah">
                    <div class="mob-card">
                        <div class="mob-card-head">Detail Surat Pindah</div>

                        {{-- Persyaratan Berkas --}}
                        <div class="mob-req-notice">
                            <div class="mob-req-notice-head">
                                <span class="mob-req-notice-icon">📋</span>
                                <span>Berkas yang Harus Dilengkapi:</span>
                            </div>
                            <ul class="mob-req-list">
                                <li>Fotocopy KTP</li>
                                <li>Fotocopy Kartu Keluarga (KK)</li>
                            </ul>
                        </div>

                        <div class="mob-field">
                            <label class="mob-label">Nama</label>
                            <input class="mob-input" name="nama_pindah" type="text" placeholder="Nama lengkap" value="{{ old('nama_pindah') }}">
                        </div>
                        <div class="mob-field">
                            <label class="mob-label">NIK</label>
                            <input class="mob-input" name="nik_pindah" type="text" placeholder="NIK 16 digit" value="{{ old('nik_pindah') }}">
                        </div>
                        <div class="mob-field">
                            <label class="mob-label">Alamat Asal di Jatisari</label>
                            <input class="mob-input" name="alamat_asal_pindah" type="text" placeholder="Alamat asal" value="{{ old('alamat_asal_pindah') }}">
                        </div>
                        <div class="mob-field">
                            <label class="mob-label">Alamat Tujuan Pindah</label>
                            <input class="mob-input" name="alamat_tujuan_pindah" type="text" placeholder="Kota / Kabupaten tujuan" value="{{ old('alamat_tujuan_pindah') }}">
                        </div>
                        <div class="mob-field">
                            <label class="mob-label">Alasan Pindah</label>
                            <textarea class="mob-textarea" name="alasan_pindah" rows="2" placeholder="Alasan kepindahan">{{ old('alasan_pindah') }}</textarea>
                        </div>
                    </div>
                </div>

                <div style="display:flex;gap:10px;">
                    <button type="button" onclick="goStep(2)"
                        style="flex:0 0 48px;padding:14px;background:var(--khaki-soft);color:var(--khaki-darker);border:1px solid var(--khaki-border);border-radius:14px;font-size:0.95rem;font-weight:700;cursor:pointer;">←</button>
                    <button type="button" onclick="goStep(4)" class="btn-step-next" style="flex:1;">
                        Lanjut ke Dokumen →
                    </button>
                </div>
            </div>

            {{-- STEP 4: Upload Dokumen & Camera Scan --}}
            <div id="mob-step-4" style="display:none;">
                <div class="mob-card" id="dokumen">
                    <div class="mob-card-head">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--khaki-primary)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"></path>
                        </svg>
                        Upload Dokumen Persyaratan
                    </div>
                    <p style="font-size:0.75rem;color:#78716c;margin-bottom:14px;line-height:1.45;">
                        Lampirkan foto atau scan dokumen pendukung (KTP asli, Kartu Keluarga, Akta, dll). Maks 5 file, 5 MB per file.
                    </p>

                    {{-- Persyaratan Berkas Khusus Layanan Terpilih --}}
                    <div id="mob-step4-req-box" class="mob-req-notice" style="margin-bottom:14px;">
                        <div class="mob-req-notice-head">
                            <span class="mob-req-notice-icon">📋</span>
                            <span id="mob-step4-req-title">Berkas yang Harus Dilengkapi:</span>
                        </div>
                        <ul id="mob-step4-req-list" class="mob-req-list"></ul>
                    </div>

                    {{-- Camera Scan --}}
                    <div class="mob-scan-card" onclick="openCamera()">
                        <div class="msc-icon">
                            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                                <circle cx="12" cy="13" r="4"></circle>
                            </svg>
                        </div>
                        <div class="msc-title">Foto Dokumen dengan Kamera</div>
                        <div class="msc-desc">Buka kamera ponsel untuk memfoto berkas persyaratan secara instan</div>
                    </div>

                    {{-- File Picker --}}
                    <label class="mob-upload-btn" for="scan-file-input">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                            <polyline points="17 8 12 3 7 8"></polyline>
                            <line x1="12" y1="3" x2="12" y2="15"></line>
                        </svg>
                        Pilih dari Galeri Foto / File PDF
                    </label>
                    <input id="scan-file-input" type="file" accept="image/*,.pdf" multiple>

                    {{-- Hidden file inputs --}}
                    <div id="hidden-file-inputs"></div>

                    {{-- File previews --}}
                    <div id="mob-file-list" class="mob-file-list"></div>

                    @error('documents')  <p class="mob-error">{{ $message }}</p> @enderror
                    @error('documents.*')<p class="mob-error">{{ $message }}</p> @enderror
                </div>

                <button type="submit" class="mob-submit" id="mob-submit-btn" {{ ($hasSubmittedToday ?? false) ? 'disabled style=opacity:0.6;cursor:not-allowed;' : '' }}>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                    Kirim Permohonan
                </button>

                <div style="margin-top:10px;">
                    <button type="button" onclick="goStep(3)"
                        style="width:100%;padding:12px;background:var(--khaki-soft);color:var(--khaki-darker);border:1px solid var(--khaki-border);border-radius:12px;font-size:0.82rem;font-weight:700;cursor:pointer;">
                        ← Kembali ke Detail Layanan
                    </button>
                </div>
            </div>
        </form>

    </div>
    </div>

    {{-- Bottom Navigation Bar Aplikasi --}}
    <nav class="mob-bottom-nav">
        <a class="mbn-link" href="{{ route('masyarakat.dashboard') }}">
            <span class="mbn-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="7" height="7" rx="1.5"></rect>
                    <rect x="14" y="3" width="7" height="7" rx="1.5"></rect>
                    <rect x="14" y="14" width="7" height="7" rx="1.5"></rect>
                    <rect x="3" y="14" width="7" height="7" rx="1.5"></rect>
                </svg>
            </span>
            <span>Beranda</span>
        </a>
        <a class="mbn-link active" href="{{ route('masyarakat.permohonan.create') }}">
            <span class="mbn-icon">📝</span>
            <span>Ajukan</span>
        </a>
        <a class="mbn-link" href="{{ route('masyarakat.dashboard') }}">
            <span class="mbn-icon">📋</span>
            <span>Riwayat</span>
        </a>
        <a class="mbn-link" href="{{ route('profil') }}">
            <span class="mbn-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                </svg>
            </span>
            <span>Profil</span>
        </a>
    </nav>

    {{-- Tombol Navigasi Virtual Ponsel (Android 3-Button Navigation) --}}
    <div class="phone-nav-bar">
        <button type="button" class="pnb-key" onclick="if(window.history.length > 1){ window.history.back(); } else { window.location.href='{{ route('masyarakat.dashboard') }}'; }" title="Kembali (Back)" aria-label="Kembali">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="15 18 9 12 15 6"></polyline>
            </svg>
        </button>
        <a href="{{ route('masyarakat.dashboard') }}" class="pnb-key" title="Beranda (Home)" aria-label="Beranda">
            <span class="pnb-home-circle"></span>
        </a>
        <button type="button" class="pnb-key" onclick="alert('PATEN SPACE Mobile - Sistem online terhubung ke Kecamatan Jatisari.')" title="Recent Apps" aria-label="Aplikasi Terakhir">
            <span class="pnb-recent-square"></span>
        </button>
    </div>

</div>

{{-- Camera Modal --}}
<div class="cam-modal" id="cam-modal">
    <div class="cam-topbar">
        <span style="font-weight:700;font-size:0.95rem;">📷 Pemindai Dokumen</span>
        <button class="cam-close" onclick="closeCamera()">✕</button>
    </div>
    <video id="cam-video" autoplay playsinline muted></video>
    <canvas id="cam-canvas"></canvas>
    <div class="cam-controls">
        <button type="button" class="cam-switch" onclick="switchCamera()" title="Ganti kamera">🔄</button>
        <button type="button" class="cam-shutter" onclick="capturePhoto()" title="Ambil foto"></button>
        <button type="button" class="cam-flash" id="cam-flash-btn" onclick="toggleFlash()" title="Flash">🔦</button>
    </div>
</div>

<script>
let currentStep = {{ $errors->any() ? 4 : 1 }};
const totalSteps = 4;

function goStep(n) {
    if (n === 2 && !validateStep1()) return;
    document.getElementById('mob-step-' + currentStep).style.display = 'none';
    currentStep = n;
    document.getElementById('mob-step-' + n).style.display = 'block';
    updateStepUI();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function updateStepUI() {
    for (let i = 1; i <= totalSteps; i++) {
        const dot = document.getElementById('step-dot-' + i);
        const lbl = document.getElementById('step-lbl-' + i);
        const line = document.getElementById('step-line-' + i);
        dot.className = 'mob-step-dot' + (i < currentStep ? ' done' : i === currentStep ? ' active' : '');
        dot.textContent = i < currentStep ? '✓' : i;
        lbl.className = 'mob-step-label' + (i === currentStep ? ' active' : '');
        if (line) line.className = 'mob-step-line' + (i < currentStep ? ' done' : '');
    }
}

function validateStep1() {
    const svc = document.getElementById('hidden-jenis-layanan').value;
    if (!svc) { alert('Pilih jenis layanan terlebih dahulu.'); return false; }
    return true;
}

const serviceDocsData = {
    'KK': {
        name: 'Kartu Keluarga (KK)',
        docs: [
            'KK asli',
            'KTP kepala keluarga',
            'Buku nikah (3 lembar utama)',
            'Berkas pendukung lainnya seperti ijazah, surat keterangan pekerjaan jika ada perubahan (lampirkan)'
        ]
    },
    'PRR': {
        name: 'PRR / KTP Baru',
        docs: [
            'Fotocopy Kartu Keluarga (KK)',
            'Akta kelahiran / ijazah'
        ]
    },
    'KTP': {
        name: 'KTP Pembaharuan',
        docs: [
            'KTP asli (bagi KTP rusak / perubahan data)',
            'Fotocopy Kartu Keluarga (KK)',
            'Surat kehilangan dari kepolisian (wajib jika KTP hilang)',
            'Dokumen pendukung lainnya'
        ]
    },
    'Akta Kematian': {
        name: 'Akta Kematian',
        docs: [
            'Fotocopy KTP jenazah, pelapor, dan 2 saksi',
            'Surat keterangan kematian dari desa',
            'Fotocopy Kartu Keluarga (KK)'
        ]
    },
    'Akta Lahir': {
        name: 'Akta Kelahiran',
        docs: [
            'Fotocopy KTP pelapor, orang tua, dan 2 saksi',
            'Fotocopy buku nikah (3 lembar utama)',
            'Surat keterangan lahir'
        ]
    },
    'Pindah': {
        name: 'Surat Pindah (SKPWNI)',
        docs: [
            'Fotocopy KTP',
            'Fotocopy Kartu Keluarga (KK)'
        ]
    },
    'Kedatangan': {
        name: 'Kedatangan',
        docs: [
            'Surat pindah',
            'Fotocopy KTP dan Kartu Keluarga (KK)'
        ]
    }
};

function toggleMobSptjm(isChecked) {
    const box = document.getElementById('mob_sptjm_fields');
    if (box) {
        box.style.display = isChecked ? 'block' : 'none';
    }
    if (isChecked) {
        serviceDocsData['Akta Kematian'].docs = [
            'Surat Pernyataan Tanggung Jawab Mutlak (SPTJM) Kebenaran Data Kematian (Bermaterai Rp 10.000, TTD Yang Menyatakan & 2 Saksi)',
            'Fotocopy KTP pelapor dan 2 orang saksi',
            'Surat keterangan kematian dari desa',
            'Fotocopy Kartu Keluarga (KK)'
        ];
    } else {
        serviceDocsData['Akta Kematian'].docs = [
            'Fotocopy KTP jenazah, pelapor, dan 2 orang saksi',
            'Surat keterangan kematian dari desa',
            'Fotocopy Kartu Keluarga (KK)'
        ];
    }
    const currentService = document.getElementById('hidden-jenis-layanan').value;
    if (currentService === 'Akta Kematian') {
        renderServiceRequirements('Akta Kematian');
    }
}

function checkKtpAlasan(val) {
    const info = document.getElementById('ktp-hilang-info');
    if (info) {
        info.style.display = (val === 'Hilang') ? 'block' : 'none';
    }
}

function renderServiceRequirements(value) {
    const data = serviceDocsData[value];
    if (!data) return;

    // Step 1 Preview
    const s1Box = document.getElementById('mob-step1-req-preview');
    const s1Title = document.getElementById('mob-step1-req-title');
    const s1List = document.getElementById('mob-step1-req-list');
    if (s1Box && s1Title && s1List) {
        s1Box.style.display = 'block';
        s1Title.textContent = 'Berkas Persyaratan ' + data.name + ':';
        s1List.innerHTML = data.docs.map(d => '<li>' + d + '</li>').join('');
    }

    // Step 4 Box
    const s4Title = document.getElementById('mob-step4-req-title');
    const s4List = document.getElementById('mob-step4-req-list');
    if (s4Title && s4List) {
        s4Title.textContent = 'Berkas yang Harus Dilengkapi (' + data.name + '):';
        s4List.innerHTML = data.docs.map(d => '<li>' + d + '</li>').join('');
    }
}

function selectService(value) {
    document.getElementById('hidden-jenis-layanan').value = value;
    document.querySelectorAll('.mob-service-pill').forEach(p => {
        p.classList.toggle('selected', p.dataset.service === value);
    });
    document.querySelectorAll('.mob-service-section').forEach(s => {
        s.classList.toggle('show', s.dataset.for === value);
    });

    renderServiceRequirements(value);

    // Sembunyikan Tempat Lahir & Tanggal Lahir untuk permohonan KK, Kedatangan, dan Pindah
    const ttlGroup = document.getElementById('mob-ttl-group');
    if (ttlGroup) {
        if (['KK', 'Kedatangan', 'Pindah'].includes(value)) {
            ttlGroup.style.display = 'none';
            ttlGroup.querySelectorAll('input').forEach(inp => inp.value = '');
        } else {
            ttlGroup.style.display = '';
        }
    }
}

(function() {
    const saved = '{{ old('jenis_layanan', $selectedService) }}';
    if (saved) selectService(saved);
    if (document.getElementById('mob_sptjm_kematian')?.checked) {
        toggleMobSptjm(true);
    }

    const prrTgl = document.getElementById('prr_tanggal_kedatangan');
    if (prrTgl) {
        prrTgl.addEventListener('change', function () {
            if (!this.value) return;
            const d = new Date(this.value);
            if (isNaN(d.getTime())) return;
            const bulanList = ['JAN', 'FEB', 'MAR', 'APR', 'MEI', 'JUN', 'JUL', 'AGT', 'SEP', 'OKT', 'NOV', 'DES'];
            const bulanInput = document.getElementById('prr_bulan');
            const mingguInput = document.getElementById('prr_minggu_ke');
            if (bulanInput) {
                bulanInput.value = bulanList[d.getMonth()];
            }
            if (mingguInput) {
                mingguInput.value = Math.ceil(d.getDate() / 7);
            }
        });
    }

    if ({{ $errors->any() ? 'true' : 'false' }}) {
        for (let i = 1; i <= totalSteps; i++) {
            document.getElementById('mob-step-' + i).style.display = 'none';
        }
        document.getElementById('mob-step-4').style.display = 'block';
        currentStep = 4;
        updateStepUI();
    }
})();

// File management
let fileStore = [];
const MAX_FILES = 5;

function formatBytes(b) {
    return b < 1024*1024 ? (b/1024).toFixed(1)+' KB' : (b/(1024*1024)).toFixed(1)+' MB';
}

function addFile(file) {
    if (fileStore.length >= MAX_FILES) { alert('Maksimal 5 dokumen.'); return; }
    if (file.size > 5 * 1024 * 1024) { alert(file.name + ' melebihi batas 5 MB.'); return; }

    const reader = new FileReader();
    reader.onload = function(e) {
        const item = { file, dataUrl: e.target.result };
        fileStore.push(item);
        renderFileList();
        syncHiddenInputs();
    };
    reader.readAsDataURL(file);
}

function removeFile(idx) {
    fileStore.splice(idx, 1);
    renderFileList();
    syncHiddenInputs();
}

function renderFileList() {
    const list = document.getElementById('mob-file-list');
    list.innerHTML = '';
    fileStore.forEach((item, idx) => {
        const isPdf = item.file.type === 'application/pdf';
        const thumb = isPdf
            ? '<div class="mob-file-thumb">📄</div>'
            : `<div class="mob-file-thumb"><img src="${item.dataUrl}" alt=""></div>`;
        const div = document.createElement('div');
        div.className = 'mob-file-item';
        div.innerHTML = `
            ${thumb}
            <div class="mob-file-info">
                <div class="mob-file-name">${item.file.name}</div>
                <div class="mob-file-size">${formatBytes(item.file.size)}</div>
            </div>
            <button type="button" class="mob-file-del" onclick="removeFile(${idx})">✕</button>
        `;
        list.appendChild(div);
    });
}

function syncHiddenInputs() {
    const container = document.getElementById('hidden-file-inputs');
    container.innerHTML = '';
    fileStore.forEach((item, idx) => {
        const input = document.createElement('input');
        input.type = 'file';
        input.name = 'documents[]';
        input.style.display = 'none';
        container.appendChild(input);
        const dt = new DataTransfer();
        dt.items.add(item.file);
        input.files = dt.files;
    });
}

document.getElementById('scan-file-input').addEventListener('change', function(e) {
    Array.from(e.target.files).forEach(addFile);
    this.value = '';
});

// Camera
let camStream = null;
let facingMode = 'environment';
let flashOn = false;
let flashTrack = null;

async function openCamera() {
    const modal = document.getElementById('cam-modal');
    modal.classList.add('open');
    await startStream();
}

function closeCamera() {
    document.getElementById('cam-modal').classList.remove('open');
    stopStream();
}

async function startStream() {
    stopStream();
    try {
        camStream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode, width: { ideal: 1920 }, height: { ideal: 1080 } },
            audio: false
        });
        const video = document.getElementById('cam-video');
        video.srcObject = camStream;
        flashTrack = camStream.getVideoTracks()[0];
    } catch(err) {
        alert('Tidak dapat mengakses kamera: ' + err.message);
        closeCamera();
    }
}

function stopStream() {
    if (camStream) { camStream.getTracks().forEach(t => t.stop()); camStream = null; }
    flashOn = false;
}

async function switchCamera() {
    facingMode = facingMode === 'environment' ? 'user' : 'environment';
    await startStream();
}

async function toggleFlash() {
    if (!flashTrack) return;
    flashOn = !flashOn;
    try {
        await flashTrack.applyConstraints({ advanced: [{ torch: flashOn }] });
        document.getElementById('cam-flash-btn').textContent = flashOn ? '⚡' : '🔦';
    } catch(e) { flashOn = false; }
}

function capturePhoto() {
    const video  = document.getElementById('cam-video');
    const canvas = document.getElementById('cam-canvas');
    canvas.width  = video.videoWidth;
    canvas.height = video.videoHeight;
    canvas.getContext('2d').drawImage(video, 0, 0);

    canvas.toBlob(blob => {
        const ts   = new Date().toISOString().replace(/[:.]/g,'').slice(0,15);
        const file = new File([blob], `scan-${ts}.jpg`, { type: 'image/jpeg' });
        closeCamera();
        addFile(file);
        goStep(4);
    }, 'image/jpeg', 0.92);
}

// Live update badge preview when typing KK anggota & perubahan
document.addEventListener('input', function(e) {
    if (!e.target || !e.target.name) return;
    if (e.target.name.startsWith('anggota_kk[')) {
        const match = e.target.name.match(/anggota_kk\[(\d+)\]\[nama\]/);
        if (match) {
            const idx = match[1];
            const preview = document.getElementById('preview-anggota-' + idx);
            const btn = document.getElementById('btn-anggota-' + idx);
            if (preview && btn) {
                const val = e.target.value.trim();
                preview.textContent = val ? '• ' + val : '';
                btn.innerHTML = (val ? '✓ Terisi' : '+ Tambah') + ' <span class="mob-sub-chevron">▾</span>';
            }
        }
    } else if (e.target.name.startsWith('perubahan_kk[')) {
        const match = e.target.name.match(/perubahan_kk\[(\d+)\]/);
        if (match) {
            const idx = match[1];
            const preview = document.getElementById('preview-perubahan-' + idx);
            const btn = document.getElementById('btn-perubahan-' + idx);
            if (preview && btn) {
                const semulaInput = document.querySelector('input[name="perubahan_kk[' + idx + '][semula]"]');
                const menjadiInput = document.querySelector('input[name="perubahan_kk[' + idx + '][menjadi]"]');
                const semula = semulaInput ? semulaInput.value.trim() : '';
                const menjadi = menjadiInput ? menjadiInput.value.trim() : '';
                const txt = (semula && menjadi) ? (semula + ' → ' + menjadi) : (semula || menjadi);
                preview.textContent = txt ? '• ' + txt : '';
                btn.innerHTML = (txt ? '✓ Terisi' : '+ Tambah') + ' <span class="mob-sub-chevron">▾</span>';
            }
        }
    }
});

document.getElementById('mob-form').addEventListener('submit', function(e) {
    const btn = document.getElementById('mob-submit-btn');
    btn.disabled = true;
    btn.innerHTML = '<span>⏳</span> Mengirim...';
});

function updatePhoneClock() {
    const el = document.getElementById('phone-clock');
    if (!el) return;
    const now = new Date();
    const hours = String(now.getHours()).padStart(2, '0');
    const minutes = String(now.getMinutes()).padStart(2, '0');
    el.textContent = `${hours}:${minutes}`;
}
setInterval(updatePhoneClock, 30000);
updatePhoneClock();
</script>
@endsection
