<style>
    /* ── Responsive Citizen Layout (Mobile Native & Desktop Web) ── */
    html,
    body {
        height: auto !important;
        min-height: 100vh !important;
        min-height: 100dvh !important;
        display: block !important;
        overflow-x: hidden !important;
        overflow-y: auto !important;
        background: var(--khaki-bg) !important;
        padding: 0 !important;
        margin: 0 !important;
    }

    .mob-shell {
        width: 100% !important;
        max-width: 100% !important;
        height: auto !important;
        min-height: 100vh !important;
        min-height: 100dvh !important;
        border: none !important;
        outline: none !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        overflow: visible !important;
        display: flex !important;
        flex-direction: column !important;
        background: var(--khaki-bg);
    }

    .mob-scroll-area,
    .mob-prof-scroll {
        flex: 1 0 auto !important;
        overflow: visible !important;
        padding-bottom: 92px !important;
    }

    .mob-bottom-nav {
        position: fixed !important;
        bottom: 0;
        left: 0;
        right: 0;
        width: 100%;
        padding: 8px 6px calc(8px + env(safe-area-inset-bottom, 0px)) !important;
        background: rgba(255, 255, 255, 0.96) !important;
        backdrop-filter: blur(10px);
        z-index: 90;
    }

    @media (min-width: 768px) {
        body {
            background: var(--khaki-canvas) !important;
            padding: 24px 20px 36px !important;
        }

        .mob-shell {
            max-width: 1060px !important;
            margin: 0 auto !important;
            min-height: calc(100vh - 60px) !important;
            border-radius: 24px !important;
            border: 1px solid var(--khaki-border) !important;
            box-shadow: 0 18px 48px rgba(92, 71, 40, 0.14) !important;
            overflow: hidden !important;
        }

        .mob-scroll-area,
        .mob-prof-scroll {
            padding-bottom: 24px !important;
        }

        /* Headers */
        .mob-header {
            padding: 24px 32px 32px !important;
        }

        .page-header,
        .mob-prof-header,
        .mob-header-success {
            padding: 22px 32px 28px !important;
        }

        .mob-brand-mark {
            width: 36px !important;
            height: 46px !important;
        }

        .mob-brand-text h1 {
            font-size: 1.4rem !important;
        }

        .mob-brand-text p {
            font-size: 0.8rem !important;
        }

        .mob-greeting-name {
            font-size: 1.7rem !important;
        }

        .mob-status-chips {
            max-width: 700px;
            gap: 12px !important;
        }

        .msc-chip {
            flex-direction: row !important;
            justify-content: center;
            gap: 8px !important;
            padding: 9px 12px !important;
        }

        .msc-lbl {
            font-size: 0.74rem !important;
        }

        .msc-val {
            font-size: 1.05rem !important;
        }

        /* Dashboard & Riwayat Content */
        .mob-content {
            padding: 28px 32px 32px !important;
            gap: 24px !important;
        }

        .quick-actions-grid {
            gap: 16px !important;
        }

        .qa-card {
            padding: 16px 20px !important;
            border-radius: 16px !important;
            gap: 6px !important;
        }

        .qa-icon {
            width: 38px !important;
            height: 38px !important;
            font-size: 1.2rem !important;
        }

        .qa-title {
            font-size: 0.96rem !important;
        }

        .qa-desc {
            font-size: 0.76rem !important;
        }

        .services-panel {
            padding: 20px 24px !important;
            border-radius: 18px !important;
        }

        .services-list-grid,
        .mob-services-grid {
            grid-template-columns: repeat(3, 1fr) !important;
            gap: 12px !important;
        }

        .service-item-btn,
        .mob-service-pill {
            padding: 14px 10px !important;
            border-radius: 14px !important;
            gap: 7px !important;
        }

        .sib-icon-wrap,
        .msp-icon-box {
            width: 40px !important;
            height: 40px !important;
        }

        .sib-title,
        .msp-title {
            font-size: 0.82rem !important;
        }

        .app-cards-list,
        .list-container {
            display: grid !important;
            grid-template-columns: repeat(2, 1fr) !important;
            gap: 14px !important;
        }

        .list-container {
            padding: 16px 32px 28px !important;
        }

        .search-wrap,
        .summary-row {
            padding-left: 32px !important;
            padding-right: 32px !important;
        }

        .app-cards-list > div:only-child,
        .empty-state {
            grid-column: 1 / -1;
        }

        /* Form, Receipt, & Profile Pages */
        .mob-steps-wrap {
            padding: 16px 32px !important;
        }

        .mob-steps {
            max-width: 720px;
            margin: 0 auto;
        }

        .mob-body {
            padding: 24px 32px 32px !important;
            max-width: 820px;
            width: 100%;
            margin: 0 auto;
        }

        .mob-prof-scroll {
            padding: 24px 32px 32px !important;
            max-width: 820px;
            width: 100%;
            margin: 0 auto;
        }

        .mob-detail-list {
            display: grid !important;
            grid-template-columns: repeat(2, 1fr) !important;
            gap: 12px !important;
        }

        /* Bottom Nav -> Clean Desktop Dock Bar */
        .mob-bottom-nav {
            position: sticky !important;
            bottom: 0 !important;
            left: auto !important;
            right: auto !important;
            justify-content: center !important;
            gap: 12px !important;
            padding: 10px 28px !important;
            background: #ffffff !important;
            box-shadow: 0 -4px 20px rgba(92, 71, 40, 0.06) !important;
        }

        .mbn-link {
            flex: 0 1 auto !important;
            flex-direction: row !important;
            gap: 8px !important;
            padding: 8px 18px !important;
            border-radius: 10px !important;
            font-size: 0.84rem !important;
        }

        .mbn-link:hover,
        .mbn-link.active {
            background: var(--khaki-soft);
            color: var(--khaki-darker);
        }

        .mbn-fab-wrap {
            flex: 0 1 auto !important;
            top: 0 !important;
        }

        .mbn-fab {
            margin-top: 0 !important;
            width: 40px !important;
            height: 40px !important;
            font-size: 1.1rem !important;
            border-width: 2px !important;
        }
    }

    @media (min-width: 1024px) {
        .services-list-grid {
            grid-template-columns: repeat(6, 1fr) !important;
        }
    }
</style>
