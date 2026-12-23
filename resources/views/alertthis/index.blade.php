<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex,nofollow,noarchive">
        <meta http-equiv="Cache-Control" content="no-store, no-cache, must-revalidate, max-age=0">
        <meta http-equiv="Pragma" content="no-cache">
        <meta http-equiv="Expires" content="0">
        <title>AlertThis</title>
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
        <style>
            :root {
                --at-bg: #eef8f7;
                --at-bg-soft: #f7fbfd;
                --at-card: rgba(255, 255, 255, 0.92);
                --at-line: #d7e8e7;
                --at-text: #102a35;
                --at-muted: #5e7380;
                --at-primary: #0f8b8d;
                --at-primary-strong: #086b73;
                --at-primary-soft: #dff6f5;
                --at-blue: #2563eb;
                --at-amber: #b45309;
                --at-red: #b42318;
                --at-shadow: 0 20px 60px rgba(8, 46, 59, 0.12);
                --at-radius: 18px;
            }

            * {
                box-sizing: border-box;
            }

            body.alertthis-ui {
                min-height: 100vh;
                margin: 0;
                color: var(--at-text);
                font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
                background:
                    radial-gradient(circle at 12% 8%, rgba(15, 139, 141, 0.16), transparent 32rem),
                    radial-gradient(circle at 92% 12%, rgba(37, 99, 235, 0.12), transparent 28rem),
                    linear-gradient(180deg, #f6fcfd 0%, var(--at-bg) 54%, #f8fbfb 100%);
            }

            .at-shell {
                width: min(1160px, calc(100% - 32px));
                min-height: 100vh;
                margin: 0 auto;
                padding: 18px 0 36px;
            }

            .at-hero {
                position: relative;
                overflow: hidden;
                border: 1px solid rgba(255, 255, 255, 0.72);
                border-radius: 18px;
                background:
                    linear-gradient(135deg, rgba(9, 105, 119, 0.95), rgba(12, 151, 145, 0.88)),
                    linear-gradient(90deg, #0f8b8d, #0b6f8f);
                box-shadow: 0 12px 34px rgba(8, 46, 59, 0.12);
            }

            .at-hero::after {
                content: "";
                position: absolute;
                inset: auto -56px -96px auto;
                width: 260px;
                height: 260px;
                border-radius: 999px;
                background: rgba(255, 255, 255, 0.12);
            }

            .at-hero-inner {
                position: relative;
                z-index: 1;
                display: flex;
                gap: 16px;
                align-items: center;
                justify-content: space-between;
                padding: 12px 18px;
            }

            .at-brand {
                display: inline-flex;
                align-items: center;
                gap: 10px;
                color: #d9fffb;
                font-size: 13px;
                font-weight: 700;
                letter-spacing: 0.02em;
                white-space: nowrap;
            }

            .at-logo {
                display: inline-grid;
                width: 32px;
                height: 32px;
                place-items: center;
                border-radius: 10px;
                color: var(--at-primary-strong);
                background: #ffffff;
                box-shadow: 0 8px 18px rgba(0, 0, 0, 0.12);
            }

            .at-hero h1 {
                margin: 0;
                color: #ffffff;
                font-size: clamp(19px, 2.4vw, 26px);
                line-height: 1.18;
                letter-spacing: 0;
                white-space: nowrap;
            }

            .at-hero-title-row {
                display: flex;
                gap: 12px;
                align-items: center;
                min-width: 0;
            }

            .at-hero-title-row > .at-brand {
                flex: 0 0 auto;
            }

            .at-hero-badge {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                border: 1px solid rgba(255, 255, 255, 0.24);
                border-radius: 999px;
                padding: 8px 12px;
                color: #ffffff;
                background: rgba(255, 255, 255, 0.13);
                backdrop-filter: blur(12px);
                white-space: nowrap;
            }

            .at-hero-badge span {
                display: inline;
                color: rgba(255, 255, 255, 0.72);
                font-size: 12px;
            }

            .at-hero-badge strong {
                display: inline;
                margin-top: 0;
                font-size: 15px;
            }

            .at-grid {
                display: grid;
                grid-template-columns: 1fr;
                gap: 18px;
                margin-top: 14px;
            }

            .at-panel {
                border: 1px solid var(--at-line);
                border-radius: var(--at-radius);
                background: var(--at-card);
                box-shadow: 0 14px 38px rgba(25, 69, 82, 0.08);
                backdrop-filter: blur(18px);
            }

            .at-panel-pad {
                padding: 14px;
            }

            .at-search-panel {
                position: static;
                display: grid;
                gap: 10px;
                align-items: center;
            }

            .at-panel-title {
                display: flex;
                align-items: flex-start;
                justify-content: space-between;
                gap: 16px;
                margin-bottom: 0;
            }

            .at-panel-title h2,
            .at-result-title h2 {
                margin: 0;
                font-size: 19px;
                line-height: 1.3;
            }

            .at-panel-title p,
            .at-result-title p {
                margin: 6px 0 0;
                color: var(--at-muted);
                font-size: 14px;
                line-height: 1.55;
            }

            .at-chip {
                display: inline-flex;
                align-items: center;
                gap: 7px;
                border-radius: 999px;
                padding: 7px 10px;
                color: var(--at-primary-strong);
                background: var(--at-primary-soft);
                font-size: 12px;
                font-weight: 700;
                white-space: nowrap;
            }

            .at-form {
                display: grid;
                grid-template-columns: minmax(220px, 360px) auto;
                gap: 10px;
                align-items: end;
            }

            .at-label {
                display: grid;
                gap: 8px;
                color: #24434f;
                font-size: 14px;
                font-weight: 700;
            }

            .at-input-wrap {
                display: flex;
                align-items: center;
                gap: 8px;
                border: 1px solid #c9dddf;
                border-radius: 12px;
                padding: 2px 4px 2px 12px;
                background: #ffffff;
                transition: border-color 0.2s ease, box-shadow 0.2s ease;
            }

            .at-input-wrap:focus-within {
                border-color: var(--at-primary);
                box-shadow: 0 0 0 4px rgba(15, 139, 141, 0.12);
            }

            .at-input-prefix {
                color: var(--at-muted);
                font-size: 13px;
                font-weight: 800;
            }

            .at-input {
                width: 100%;
                min-width: 0;
                border: 0;
                outline: none;
                padding: 9px 8px;
                color: var(--at-text);
                background: transparent;
                font-size: 17px;
                font-weight: 750;
                letter-spacing: 0.08em;
            }

            .at-button {
                display: inline-flex;
                min-height: 40px;
                align-items: center;
                justify-content: center;
                gap: 8px;
                border: 0;
                border-radius: 12px;
                padding: 9px 14px;
                color: #ffffff;
                background: linear-gradient(135deg, var(--at-primary), var(--at-primary-strong));
                box-shadow: 0 10px 22px rgba(8, 107, 115, 0.2);
                cursor: pointer;
                font-size: 14px;
                font-weight: 800;
            }

            .at-button:hover {
                filter: brightness(0.96);
            }

            .at-button:disabled,
            .at-button-secondary:disabled {
                cursor: wait;
                opacity: 0.72;
            }

            .at-form .at-button {
                white-space: nowrap;
            }

            .at-button-secondary {
                min-height: 40px;
                border: 1px solid #b9d7d9;
                border-radius: 12px;
                padding: 9px 13px;
                color: var(--at-primary-strong);
                background: #ffffff;
                cursor: pointer;
                font-size: 14px;
                font-weight: 800;
            }

            .at-button-secondary:hover {
                background: #f0fbfa;
            }

            .at-button-ghost {
                color: #28404c;
                border-color: #d7e1e4;
            }

            .at-note,
            .at-alert {
                border-radius: 14px;
                padding: 13px 14px;
                font-size: 14px;
                line-height: 1.55;
            }

            .at-note {
                border: 1px solid #b9ebe8;
                color: #075d63;
                background: #e8fbf9;
            }

            .at-search-panel > .at-note {
                grid-column: 1 / -1;
                margin-top: 0 !important;
            }

            .at-alert {
                border: 1px solid #f5c97b;
                color: #87420c;
                background: #fff7e8;
            }

            .at-qr-error {
                display: grid;
                gap: 18px;
                overflow: hidden;
                padding: 24px;
                border-color: #f3c5bd;
                background:
                    linear-gradient(135deg, rgba(255, 247, 232, 0.96), rgba(255, 255, 255, 0.94)),
                    #ffffff;
            }

            .at-qr-error-head {
                display: grid;
                grid-template-columns: auto 1fr;
                gap: 16px;
                align-items: start;
            }

            .at-qr-error-icon {
                display: grid;
                width: 58px;
                height: 58px;
                place-items: center;
                border-radius: 18px;
                color: #9f2f24;
                background: #ffe8e4;
                font-size: 28px;
                font-weight: 900;
            }

            .at-qr-error h2 {
                margin: 0;
                color: #7f1d1d;
                font-size: 22px;
                line-height: 1.35;
            }

            .at-qr-error p {
                margin: 8px 0 0;
                color: #6f4a3f;
                line-height: 1.7;
            }

            .at-qr-help {
                display: grid;
                gap: 10px;
                margin: 0;
                padding: 0;
                list-style: none;
            }

            .at-qr-help li {
                display: flex;
                gap: 10px;
                align-items: flex-start;
                color: #5f423a;
                font-size: 14px;
                line-height: 1.55;
            }

            .at-qr-help li::before {
                content: "";
                flex: 0 0 auto;
                width: 8px;
                height: 8px;
                margin-top: 7px;
                border-radius: 999px;
                background: #d97706;
            }

            .at-qr-actions {
                display: flex;
                flex-wrap: wrap;
                gap: 10px;
            }

            .at-link-button {
                text-decoration: none;
            }

            .at-error {
                color: var(--at-red);
                font-size: 13px;
                font-weight: 700;
            }

            .at-form .at-error {
                grid-column: 1 / -1;
                margin: 0;
                order: 3;
            }

            .at-security {
                display: none;
            }

            .at-security-row {
                display: flex;
                gap: 10px;
                align-items: center;
                color: var(--at-muted);
                font-size: 13px;
            }

            .at-dot {
                width: 8px;
                height: 8px;
                border-radius: 999px;
                background: #16a34a;
                box-shadow: 0 0 0 4px rgba(22, 163, 74, 0.12);
            }

            .at-stack {
                display: grid;
                gap: 16px;
            }

            .at-data-card {
                background: #ffffff;
                border-color: #b7ddde;
                box-shadow: 0 22px 56px rgba(8, 46, 59, 0.13);
            }

            .at-data-card .at-result-head {
                background: linear-gradient(180deg, #ffffff, #f6fcfc);
            }

            .at-empty {
                padding: 34px 22px;
                text-align: center;
            }

            .at-empty-icon {
                display: grid;
                width: 58px;
                height: 58px;
                margin: 0 auto 14px;
                place-items: center;
                border-radius: 18px;
                color: var(--at-primary-strong);
                background: var(--at-primary-soft);
                font-size: 26px;
                font-weight: 900;
            }

            .at-empty h2 {
                margin: 0;
                font-size: 20px;
            }

            .at-empty p {
                max-width: 440px;
                margin: 8px auto 0;
                color: var(--at-muted);
                line-height: 1.65;
            }

            .at-result-head {
                display: flex;
                align-items: flex-end;
                justify-content: space-between;
                gap: 16px;
                border-bottom: 1px solid var(--at-line);
                padding: 20px 22px;
            }

            .at-count {
                display: inline-flex;
                min-width: 92px;
                align-items: center;
                justify-content: center;
                border-radius: 14px;
                padding: 10px 12px;
                color: var(--at-primary-strong);
                background: #edfafa;
                font-size: 14px;
                font-weight: 900;
            }

            .at-visit-list {
                display: grid;
                gap: 12px;
                padding: 16px;
            }

            .at-service-list {
                display: grid;
                gap: 14px;
                padding: 16px;
            }

            .at-service-card {
                overflow: hidden;
                border: 1px solid #cfe4e5;
                border-radius: 16px;
                background: #ffffff;
                box-shadow: 0 14px 34px rgba(8, 46, 59, 0.08);
            }

            .at-service-header {
                display: grid;
                grid-template-columns: 1fr auto;
                gap: 14px;
                align-items: start;
                border-bottom: 1px solid var(--at-line);
                padding: 16px;
                background: linear-gradient(180deg, #f7fdfd, #ffffff);
            }

            .at-patient-name {
                margin: 0;
                font-size: 21px;
                font-weight: 950;
                line-height: 1.25;
            }

            .at-shared-meta {
                display: flex;
                flex-wrap: wrap;
                gap: 8px 12px;
                margin-top: 9px;
                color: var(--at-muted);
                font-size: 14px;
            }

            .at-service-body {
                display: grid;
                grid-template-columns: repeat(5, minmax(0, 1fr));
                gap: 12px;
                padding: 16px;
            }

            .at-department-list {
                display: grid;
                gap: 12px;
                padding: 16px;
            }

            .at-department-card {
                border: 1px solid #deebec;
                border-radius: 15px;
                background: linear-gradient(180deg, #ffffff, #fbfefe);
                box-shadow: 0 10px 24px rgba(8, 46, 59, 0.06);
            }

            .at-department-head {
                display: flex;
                flex-wrap: wrap;
                gap: 10px;
                align-items: center;
                justify-content: space-between;
                border-bottom: 1px solid #e5eff0;
                padding: 14px 16px;
                background:
                    linear-gradient(135deg, rgba(15, 139, 141, 0.1), rgba(255, 255, 255, 0.74)),
                    #f7fdfd;
            }

            .at-department-title {
                margin: 0;
                color: #0b5960;
                font-size: 16px;
                font-weight: 950;
            }

            .at-department-subtitle {
                margin: 4px 0 0;
                color: var(--at-muted);
                font-size: 12px;
                font-weight: 750;
            }

            .at-department-card .at-service-body {
                padding: 14px;
            }

            .at-info-board {
                display: grid;
                grid-template-columns: repeat(3, minmax(0, 1fr));
                gap: 12px 14px;
                align-items: stretch;
                padding: 14px;
            }

            .at-info-item {
                position: relative;
                overflow: hidden;
                border: 1px solid #d7e8e7;
                border-radius: 15px;
                min-height: 112px;
                padding: 13px 14px;
                background: #ffffff;
            }

            .at-info-item::after {
                content: "";
                position: absolute;
                inset: auto 12px 12px auto;
                width: 42px;
                height: 42px;
                border-radius: 999px;
                background: rgba(15, 139, 141, 0.08);
            }

            .at-info-label {
                position: relative;
                z-index: 1;
                display: block;
                color: var(--at-muted);
                font-size: 12px;
                font-weight: 800;
            }

            .at-info-value {
                position: relative;
                z-index: 1;
                display: block;
                margin-top: 6px;
                color: var(--at-text);
                font-size: clamp(22px, 3vw, 30px);
                font-weight: 950;
                line-height: 1.25;
                overflow-wrap: anywhere;
            }

            .at-info-main {
                grid-column: 1 / -1;
                min-height: 104px;
                border-color: #b8dddd;
                background:
                    linear-gradient(135deg, rgba(223, 246, 245, 0.86), rgba(255, 255, 255, 0.96)),
                    #ffffff;
            }

            .at-info-main .at-info-value {
                color: var(--at-primary-strong);
                font-size: clamp(24px, 3.5vw, 34px);
            }

            .at-info-status {
                border-color: #c7d9ff;
                background:
                    linear-gradient(135deg, rgba(239, 246, 255, 0.95), rgba(255, 255, 255, 0.98)),
                    #ffffff;
            }

            .at-info-status .at-info-value {
                color: var(--at-blue);
            }

            .at-info-queue {
                border-color: #fde68a;
                background:
                    linear-gradient(135deg, rgba(255, 251, 235, 0.98), rgba(255, 255, 255, 0.98)),
                    #ffffff;
            }

            .at-info-queue .at-info-value {
                color: var(--at-amber);
            }

            .at-info-waiting {
                border-color: #fecaca;
                background:
                    linear-gradient(135deg, rgba(254, 242, 242, 0.96), rgba(255, 255, 255, 0.98)),
                    #ffffff;
            }

            .at-info-waiting .at-info-label,
            .at-info-waiting .at-info-value {
                color: var(--at-red);
            }

            .at-info-actions {
                display: flex;
                grid-column: 1 / -1;
                align-items: end;
                justify-content: flex-end;
            }

            .at-service-field {
                border: 1px solid #deebec;
                border-radius: 14px;
                padding: 13px;
                background: #fbfefe;
            }

            .at-service-field dt {
                color: var(--at-muted);
                font-size: 12px;
                font-weight: 750;
            }

            .at-service-field dd {
                margin: 7px 0 0;
                color: var(--at-text);
                font-size: 16px;
                font-weight: 900;
                line-height: 1.35;
                overflow-wrap: anywhere;
            }

            .at-service-alert {
                margin: 0 16px 16px;
            }

            .at-visit-card {
                display: grid;
                grid-template-columns: 1fr auto;
                gap: 16px;
                align-items: center;
                border: 1px solid #deebec;
                border-radius: 16px;
                padding: 16px;
                background: linear-gradient(180deg, #ffffff, #fbfefe);
            }

            .at-visit-card:hover {
                border-color: #b8dddd;
                box-shadow: 0 12px 28px rgba(15, 139, 141, 0.09);
            }

            .at-visit-card.is-selected {
                border-color: var(--at-primary);
                background: linear-gradient(180deg, #f4fffe, #ffffff);
                box-shadow: 0 14px 32px rgba(15, 139, 141, 0.13);
            }

            .at-vn {
                display: flex;
                flex-wrap: wrap;
                gap: 8px;
                align-items: center;
                margin: 0;
                font-size: 18px;
                font-weight: 900;
            }

            .at-vn-pill {
                border-radius: 999px;
                padding: 4px 9px;
                color: #0c6870;
                background: #e8fbf9;
                font-size: 12px;
                font-weight: 900;
            }

            .at-meta {
                display: flex;
                flex-wrap: wrap;
                gap: 8px 14px;
                margin-top: 8px;
                color: var(--at-muted);
                font-size: 14px;
            }

            .at-actions {
                display: flex;
                flex-wrap: wrap;
                gap: 8px;
                justify-content: flex-end;
            }

            .at-actions-primary {
                color: #ffffff;
                border-color: transparent;
                background: linear-gradient(135deg, var(--at-primary), var(--at-primary-strong));
                box-shadow: 0 10px 22px rgba(8, 107, 115, 0.18);
            }

            .at-actions-primary:hover {
                background: linear-gradient(135deg, var(--at-primary), var(--at-primary-strong));
                filter: brightness(0.96);
            }

            .at-status-grid {
                display: grid;
                grid-template-columns: repeat(4, minmax(0, 1fr));
                gap: 12px;
                padding: 16px;
            }

            .at-section-note {
                margin: 0;
                border-top: 1px solid var(--at-line);
                padding: 12px 16px 16px;
                color: var(--at-muted);
                font-size: 13px;
                line-height: 1.55;
            }

            .at-stat {
                border: 1px solid #deebec;
                border-radius: 15px;
                padding: 14px;
                background: #ffffff;
            }

            .at-stat dt {
                color: var(--at-muted);
                font-size: 13px;
            }

            .at-stat dd {
                margin: 8px 0 0;
                color: var(--at-text);
                font-size: 17px;
                font-weight: 900;
                overflow-wrap: anywhere;
            }

            .at-timeline {
                position: relative;
                display: grid;
                gap: 12px;
                padding: 16px 16px 18px;
            }

            .at-timeline-item {
                position: relative;
                border: 1px solid #deebec;
                border-radius: 15px;
                padding: 14px 14px 14px 44px;
                background: #ffffff;
            }

            .at-timeline-item::before {
                content: "";
                position: absolute;
                left: 16px;
                top: 18px;
                width: 12px;
                height: 12px;
                border: 3px solid #dff6f5;
                border-radius: 999px;
                background: var(--at-primary);
            }

            .at-timeline-item p {
                margin: 0;
            }

            .at-timeline-item .at-time {
                margin-top: 6px;
                color: var(--at-muted);
                font-size: 14px;
            }

            @media (max-width: 860px) {
                .at-shell {
                    width: min(100% - 20px, 720px);
                    padding-top: 10px;
                }

                .at-hero-inner {
                    padding: 16px;
                }

                .at-security {
                    grid-template-columns: 1fr;
                }

                .at-status-grid {
                    grid-template-columns: repeat(2, minmax(0, 1fr));
                }

                .at-service-body {
                    grid-template-columns: repeat(2, minmax(0, 1fr));
                }

                .at-info-board {
                    grid-template-columns: repeat(2, minmax(0, 1fr));
                }

                .at-info-main {
                    grid-column: 1 / -1;
                }

                .at-info-actions {
                    grid-column: 1 / -1;
                }
            }

            @media (max-width: 560px) {
                .at-hero h1 {
                    font-size: 18px;
                }

                .at-form {
                    grid-template-columns: 1fr;
                }

                .at-result-head,
                .at-visit-card,
                .at-service-header {
                    grid-template-columns: 1fr;
                }

                .at-actions {
                    justify-content: stretch;
                }

                .at-actions form,
                .at-actions button,
                .at-form .at-button,
                .at-qr-actions,
                .at-qr-actions a,
                .at-button-secondary {
                    width: 100%;
                }

                .at-qr-error-head {
                    grid-template-columns: 1fr;
                }

                .at-status-grid {
                    grid-template-columns: 1fr;
                }

                .at-service-body {
                    grid-template-columns: 1fr;
                }

                .at-info-board {
                    grid-template-columns: 1fr;
                }

                .at-info-main {
                    grid-column: auto;
                }

                .at-info-actions,
                .at-info-actions form,
                .at-info-actions button {
                    width: 100%;
                }
            }
        </style>
    </head>
    <body class="alertthis-ui">
        @php($qrDecodeError = $mode === 'qr' && $error && empty($cid) && ! $visits)
        @php($maskedCid = $cid ? substr($cid, 0, 3).'******'.substr($cid, -4) : null)

        <main class="at-shell">
            <header class="at-hero">
                <div class="at-hero-inner">
                    <div class="at-hero-title-row">
                        <div class="at-brand"><span class="at-logo">+</span><span>THAPTHAN Digital Hospital ตรวจสอบสถานะการรับบริการวันนี้</span></div>
                    </div>
                    <div class="at-hero-badge">
                        <span>วันนี้</span>
                        <strong>{{ now()->format('d/m/Y') }}</strong>
                    </div>
                </div>
            </header>

            <section class="at-grid">
                <aside class="at-panel at-panel-pad at-search-panel">
                    <form method="POST" action="{{ route('alertthis.visits', ['access' => $access]) }}" class="at-form" data-loading-form>
                        @csrf
                        <label class="at-label">
                            เลขบัตรประชาชน
                            <span class="at-input-wrap">
                                <span class="at-input-prefix">CID</span>
                                @if ($cid)
                                    <input type="hidden" name="cid" value="{{ $cid }}" data-current-cid>
                                @endif
                                <input name="{{ $cid ? 'cid_display' : 'cid' }}" value="{{ old('cid', $maskedCid ?? $cid) }}" inputmode="numeric" @if (! $cid) pattern="[0-9]{13}" @endif maxlength="13" autocomplete="off" class="at-input" placeholder="0000000000000" @if ($cid) data-masked-cid @endif>
                            </span>
                        </label>
                        @error('cid')
                            <p class="at-error">กรุณากรอกเลข 13 หลักให้ถูกต้อง</p>
                        @enderror
                        <button class="at-button" type="submit" data-loading-label="กำลังค้นหา...">ค้นหารายการบริการ</button>
                    </form>

                    @if ($mode === 'qr' && ! $qrDecodeError)
                        <div class="at-note" style="margin-top: 16px;">เปิดจาก QR Code ที่ถอดรหัสสำเร็จ ระบบค้นหา VN วันนี้และดึงสถานะล่าสุดให้อัตโนมัติ</div>
                    @endif

                    <div class="at-security">
                        <div class="at-security-row"><span class="at-dot"></span><span>URL ใช้ access key รายวัน</span></div>
                        <div class="at-security-row"><span class="at-dot"></span><span>ปิด cache และ noindex สำหรับข้อมูลผู้รับบริการ</span></div>
                        <div class="at-security-row"><span class="at-dot"></span><span>API payload เข้ารหัสและตรวจ token</span></div>
                    </div>
                </aside>

                <div class="at-stack">
                    @if ($qrDecodeError)
                        <section class="at-panel at-qr-error" role="alert" aria-live="polite">
                            <div class="at-qr-error-head">
                                <div class="at-qr-error-icon">!</div>
                                <div>
                                    <h2>ไม่สามารถเปิดข้อมูลจาก QR Code นี้ได้</h2>
                                    <p>{{ $error }}</p>
                                </div>
                            </div>
                            <ul class="at-qr-help">
                                <li>QR Code อาจหมดอายุ ถูกคัดลอกมาไม่ครบ หรือไม่ได้มาจากระบบ AlertThis</li>
                                <li>ลองสแกน QR Code ใหม่อีกครั้ง หรือกรอกเลขบัตรประชาชน 13 หลักในช่องค้นหา</li>
                                <li>หากยังเปิดไม่ได้ กรุณาติดต่อเจ้าหน้าที่ประจำจุดบริการเพื่อออก QR Code ใหม่</li>
                            </ul>
                            <div class="at-qr-actions">
                                <a class="at-button at-link-button" href="{{ route('alertthis.index', ['access' => $access]) }}">กรอก CID เอง</a>
                            </div>
                        </section>
                    @elseif ($error)
                        <div class="at-alert">{{ $error }}</div>
                    @endif

                    @if (! $qrDecodeError && ! $visits && ! isset($status) && ! isset($timeline))
                        <section class="at-panel at-data-card at-empty">
                            <div class="at-empty-icon">+</div>
                            <h2>พร้อมค้นหาข้อมูลการรับบริการ</h2>
                            <p>เมื่อกรอก CID หรือเปิดจาก QR Code ระบบจะค้นหา VN วันนี้และดึงสถานะล่าสุดให้ทันที</p>
                        </section>
                    @endif

                    @if ($visits)
                        <section class="at-panel at-data-card">
                            <div class="at-result-head">
                                <div class="at-result-title">
                                    <p>ผลการค้นหา</p>
                                    <h2>ข้อมูลการรับบริการวันนี้</h2>
                                </div>
                                <div class="at-count">พบ {{ data_get($visits, 'visit_count', count(data_get($visits, 'visits', []))) }} รายการ</div>
                            </div>

                            <div class="at-service-list">
                                @if (count($serviceCards) > 0)
                                    @php($firstCard = $serviceCards[0])
                                    <article class="at-service-card">
                                        <header class="at-service-header">
                                            <div>
                                                <p class="at-patient-name">{{ data_get($firstCard, 'shared.ptname', '-') }}</p>
                                                <div class="at-shared-meta">
                                                    <span>สิทธิ {{ data_get($firstCard, 'shared.pttype', '-') }}</span>
                                                    <span>วันที่ {{ data_get($firstCard, 'shared.vstdate', '-') }}</span>
                                                    <span>เวลา {{ data_get($firstCard, 'shared.vsttime', '-') }}</span>
                                                </div>
                                            </div>
                                            <span class="at-chip">{{ count($serviceCards) }} แผนก/VN</span>
                                        </header>

                                        <div class="at-department-list">
                                            @foreach ($serviceCards as $card)
                                                <section class="at-department-card">
                                                    <div class="at-department-head">
                                                        <div>
                                                            <p class="at-department-title">{{ data_get($card, 'department', '-') }}</p>
                                                            <p class="at-department-subtitle">แผนกที่รับบริการ</p>
                                                        </div>
                                                        <span class="at-chip">VN {{ data_get($card, 'vn', '-') }}</span>
                                                    </div>
                                                    <div class="at-info-board">
                                                        <div class="at-info-item at-info-main">
                                                            <span class="at-info-label">จุดตรวจปัจจุบัน</span>
                                                            <span class="at-info-value">{{ data_get($card, 'current_service_point', '-') }}</span>
                                                        </div>
                                                        <div class="at-info-item at-info-status">
                                                            <span class="at-info-label">สถานะ</span>
                                                            <span class="at-info-value">{{ data_get($card, 'current_status', '-') }}</span>
                                                        </div>
                                                        <div class="at-info-item at-info-queue">
                                                            <span class="at-info-label">หมายเลขคิว</span>
                                                            <span class="at-info-value">{{ data_get($card, 'q_visit', '-') }}</span>
                                                        </div>
                                                        <div class="at-info-item at-info-waiting">
                                                            <span class="at-info-label">จำนวนคิวรอตรวจอีก</span>
                                                            <span class="at-info-value">{{ filled(data_get($card, 'waiting_before')) ? data_get($card, 'waiting_before') : '-' }}</span>
                                                        </div>
                                                        <div class="at-info-actions">
                                                            <form method="POST" action="{{ route('alertthis.timeline', ['access' => $access]) }}" data-loading-form>
                                                                @csrf
                                                                <input type="hidden" name="cid" value="{{ $cid }}">
                                                                <input type="hidden" name="vn" value="{{ data_get($card, 'vn') }}">
                                                                <button class="at-button-secondary at-button-ghost" type="submit" data-loading-label="กำลังโหลด...">แสดงไทม์ไลน์</button>
                                                            </form>
                                                        </div>
                                                    </div>

                                                    @if (filled(data_get($card, 'status_error')))
                                                        <div class="at-alert at-service-alert">{{ data_get($card, 'status_error') }}</div>
                                                    @endif
                                                </section>
                                            @endforeach
                                        </div>
                                    </article>
                                @else
                                    <div class="at-empty" style="padding: 24px;">
                                        <div class="at-empty-icon">0</div>
                                        <h2>ไม่พบ VN ของวันนี้</h2>
                                        <p>ตรวจสอบเลข CID อีกครั้ง หรือติดต่อเจ้าหน้าที่ประจำจุดบริการ</p>
                                    </div>
                                @endif
                            </div>
                        </section>
                    @endif

                    @isset($status)
                        <section class="at-panel at-data-card">
                            <div class="at-result-head">
                                <div class="at-result-title">
                                    <p>สถานะปัจจุบัน</p>
                                    <h2>VN {{ data_get($status, 'vn', $selectedVn) }}</h2>
                                </div>
                                <span class="at-chip">Live status</span>
                            </div>
                            <dl class="at-status-grid">
                                <div class="at-stat"><dt>จุดบริการปัจจุบัน</dt><dd>{{ data_get($status, 'summary.current_service_point', '-') }}</dd></div>
                                <div class="at-stat"><dt>สถานะ</dt><dd>{{ data_get($status, 'summary.current_status', '-') }}</dd></div>
                                <div class="at-stat"><dt>คิว</dt><dd>{{ data_get($status, 'summary.q_visit', '-') }}</dd></div>
                                <div class="at-stat"><dt>ลำดับรอพบแพทย์</dt><dd>{{ data_get($status, 'summary.doctor_waiting.position', '-') }}</dd></div>
                            </dl>
                            @if (filled(data_get($status, 'summary.doctor_waiting.message')) || filled(data_get($status, 'message')))
                                <p class="at-section-note">{{ data_get($status, 'summary.doctor_waiting.message', data_get($status, 'message')) }}</p>
                            @endif
                        </section>
                    @endisset

                    @isset($timeline)
                        <section class="at-panel at-data-card">
                            <div class="at-result-head">
                                <div class="at-result-title">
                                    <p>เส้นทางการรับบริการ</p>
                                    <h2>Timeline VN {{ data_get($timeline, 'vn', $selectedVn) }}</h2>
                                </div>
                                <span class="at-chip">Today</span>
                            </div>
                            <div class="at-timeline">
                                @forelse (data_get($timeline, 'timeline', []) as $item)
                                    <article class="at-timeline-item">
                                        <p><strong>{{ data_get($item, 'department', '-') }}</strong></p>
                                        <p class="at-time">เข้า {{ data_get($item, 'intime', '-') }} · ออก {{ data_get($item, 'outtime', data_get($item, 'outdate', '-')) ?? '-' }}</p>
                                    </article>
                                @empty
                                    <div class="at-empty" style="padding: 24px;">
                                        <div class="at-empty-icon">0</div>
                                        <h2>ไม่พบ timeline</h2>
                                        <p>ยังไม่มีข้อมูลการเคลื่อนย้ายจุดบริการสำหรับ VN นี้</p>
                                    </div>
                                @endforelse
                            </div>
                        </section>
                    @endisset
                </div>
            </section>
        </main>
        <script>
            document.querySelectorAll('[data-masked-cid]').forEach((input) => {
                const prepareNewSearch = () => {
                    if (input.dataset.readyForNewCid === 'true') {
                        return;
                    }

                    input.dataset.readyForNewCid = 'true';
                    input.value = '';
                    input.name = 'cid';
                    input.pattern = '[0-9]{13}';
                    input.form?.querySelector('[data-current-cid]')?.remove();
                };

                input.addEventListener('focus', prepareNewSearch);
                input.addEventListener('input', prepareNewSearch);
            });

            document.querySelectorAll('[data-loading-form]').forEach((form) => {
                form.addEventListener('submit', () => {
                    const button = form.querySelector('button[type="submit"]');

                    if (! button) {
                        return;
                    }

                    button.disabled = true;
                    button.textContent = button.dataset.loadingLabel || 'กำลังโหลด...';
                });
            });
        </script>
    </body>
</html>
