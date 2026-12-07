<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Importadora Anturios — Sistema de Gestión')</title>

    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="{{ asset('LogoEmpresa.ico') }}">

    <!-- Google Fonts: Inter + JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Driver.js — Onboarding Tour -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.css">

    <style>
        /* ============================================
           DESIGN SYSTEM — Interface Design Tokens
           Personality: Sophistication & Trust
           Foundation: Warm (stone/cream)
           ============================================ */
        :root {
            /* ── Background ── */
            --bg-base:       #faf9f7;
            --bg-surface:    #ffffff;
            --bg-elevated:   #ffffff;
            --bg-sidebar:    #1c1917;
            --bg-sidebar-hover: rgba(255,255,255,0.06);
            --bg-sidebar-active: rgba(233,30,140,0.12);

            /* ── Borders ── */
            --border:        #e7e5e2;
            --border-light:  #f0eeeb;
            --border-sidebar: rgba(255,255,255,0.06);

            /* ── Text ── */
            --foreground:    #1c1917;
            --secondary:     #57534e;
            --muted:         #a8a29e;
            --faint:         #e7e5e4;
            --on-dark:       #f5f5f4;
            --on-dark-muted: rgba(255,255,255,0.5);

            /* ── Brand / Accent ── */
            --accent:        #E91E8C;
            --accent-dark:   #C4177A;
            --accent-light:  #F472B6;
            --accent-subtle: rgba(233,30,140,0.08);
            --accent-ring:   rgba(233,30,140,0.15);

            /* ── Semantic ── */
            --success:       #059669;
            --success-bg:    #ecfdf5;
            --success-border:#a7f3d0;
            --warning:       #d97706;
            --warning-bg:    #fffbeb;
            --warning-border:#fde68a;
            --danger:        #dc2626;
            --danger-bg:     #fef2f2;
            --danger-border: #fecaca;
            --info:          #0284c7;
            --info-bg:       #f0f9ff;
            --info-border:   #bae6fd;

            /* ── Spacing ── */
            --space-1: 4px;
            --space-2: 8px;
            --space-3: 12px;
            --space-4: 16px;
            --space-5: 20px;
            --space-6: 24px;
            --space-8: 32px;
            --space-10: 40px;
            --space-12: 48px;
            --space-16: 64px;

            /* ── Radius ── */
            --radius-xs: 4px;
            --radius-sm: 6px;
            --radius-md: 8px;
            --radius-lg: 12px;

            /* ── Shadows ── */
            --shadow-xs: 0 1px 2px rgba(0,0,0,0.04);
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.06), 0 1px 2px rgba(0,0,0,0.04);
            --shadow-md: 0 4px 6px -1px rgba(0,0,0,0.06), 0 2px 4px -2px rgba(0,0,0,0.04);

            /* ── Typography ── */
            --font-sans: 'Inter', -apple-system, BlinkMacSystemFont, system-ui, sans-serif;
            --font-mono: 'JetBrains Mono', 'Fira Code', monospace;

            /* ── Transitions ── */
            --ease: cubic-bezier(0.4, 0, 0.2, 1);
            --duration: 0.2s;

            /* ── Sidebar ── */
            --sidebar-width: 260px;
        }

        /* ============================================
           RESET & BASE
           ============================================ */
        *, *::before, *::after {
            box-sizing: border-box;
        }

        body {
            font-family: var(--font-sans);
            background-color: var(--bg-base);
            color: var(--foreground);
            margin: 0;
            padding: 0;
            height: 100vh;
            /* overflow: hidden; REMOVED to allow mobile scrolling */
            font-size: 14px;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        /* ============================================
           LAYOUT
           ============================================ */
        #wrapper {
            display: flex;
            height: 100vh;
            width: 100vw;
            overflow: hidden; /* Added here instead of body */
        }

        /* ============================================
           SIDEBAR
           ============================================ */
        #sidebar-wrapper {
            width: var(--sidebar-width);
            min-width: var(--sidebar-width);
            background: var(--bg-sidebar);
            color: var(--on-dark);
            display: flex;
            flex-direction: column;
            transition: transform var(--duration) var(--ease);
            z-index: 1050;
            border-right: 1px solid rgba(255,255,255,0.04);
            height: 100%;
        }

        /* Sidebar Header */
        .sidebar-header {
            padding: var(--space-5) var(--space-5);
            border-bottom: 1px solid var(--border-sidebar);
        }

        .sidebar-brand {
            color: var(--on-dark);
            font-size: 15px;
            font-weight: 600;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: var(--space-2);
            letter-spacing: -0.3px;
        }

        .sidebar-brand:hover {
            color: var(--on-dark);
            text-decoration: none;
        }

        .sidebar-brand i {
            color: var(--accent);
            font-size: 18px;
        }

        /* User Profile */
        .user-profile {
            padding: var(--space-4) var(--space-5);
            border-bottom: 1px solid var(--border-sidebar);
            display: flex;
            align-items: center;
            gap: var(--space-3);
        }

        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: var(--radius-md);
            background: var(--accent);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-weight: 600;
            font-size: 14px;
            flex-shrink: 0;
        }

        .user-profile .user-name {
            font-size: 13px;
            font-weight: 500;
            color: var(--on-dark);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .user-profile .user-role {
            font-size: 11px;
            color: var(--on-dark-muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Navigation */
        .nav-section-title {
            padding: var(--space-5) var(--space-5) var(--space-2);
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1.2px;
            color: var(--on-dark-muted);
            font-weight: 600;
        }

        .sidebar-nav {
            flex: 1;
            overflow-y: auto;
            padding: var(--space-2) var(--space-3);
            scrollbar-width: none;
            -ms-overflow-style: none;
        }

        .sidebar-nav::-webkit-scrollbar {
            display: none;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            padding: var(--space-2) var(--space-3);
            color: var(--on-dark-muted);
            text-decoration: none;
            border-radius: var(--radius-sm);
            margin-bottom: 2px;
            transition: all var(--duration) var(--ease);
            font-weight: 400;
            font-size: 13px;
            border-left: 2px solid transparent;
        }

        .sidebar-link:hover,
        .sidebar-link[aria-expanded="true"] {
            background-color: var(--bg-sidebar-hover);
            color: var(--on-dark);
        }

        .sidebar-link.active {
            background-color: var(--bg-sidebar-active);
            color: var(--accent-light);
            border-left-color: var(--accent);
            font-weight: 500;
        }

        .sidebar-link i.icon-main {
            width: 20px;
            font-size: 14px;
            margin-right: var(--space-3);
            text-align: center;
            opacity: 0.7;
            transition: opacity var(--duration) var(--ease);
        }

        .sidebar-link:hover i.icon-main,
        .sidebar-link.active i.icon-main {
            opacity: 1;
        }

        .sidebar-link .arrow {
            margin-left: auto;
            font-size: 10px;
            transition: transform 0.3s var(--ease);
            opacity: 0.5;
        }

        .sidebar-link[aria-expanded="true"] .arrow {
            transform: rotate(90deg);
        }

        /* Collapse Sub-menus */
        .collapse-inner {
            padding-left: 44px;
            padding-right: var(--space-3);
            margin-bottom: var(--space-2);
        }

        .collapse-item {
            display: flex;
            align-items: center;
            padding: var(--space-2) var(--space-3);
            color: var(--on-dark-muted);
            text-decoration: none;
            font-size: 13px;
            border-radius: var(--radius-xs);
            transition: all var(--duration) var(--ease);
        }

        .collapse-item:hover {
            color: var(--on-dark);
            background-color: var(--bg-sidebar-hover);
        }

        .collapse-item i {
            font-size: 12px;
            opacity: 0.6;
        }

        /* Logout */
        .logout-container {
            padding: var(--space-3) var(--space-4);
            border-top: 1px solid var(--border-sidebar);
        }

        .btn-logout {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: var(--space-2);
            background: transparent;
            color: var(--on-dark-muted);
            border: 1px solid rgba(255,255,255,0.08);
            padding: var(--space-2) var(--space-3);
            border-radius: var(--radius-sm);
            transition: all var(--duration) var(--ease);
            font-weight: 500;
            font-size: 13px;
            cursor: pointer;
            font-family: var(--font-sans);
        }

        .btn-logout:hover {
            background: rgba(220,38,38,0.12);
            color: #fca5a5;
            border-color: rgba(220,38,38,0.2);
        }

        /* ============================================
           MAIN CONTENT
           ============================================ */
        #page-content-wrapper {
            flex: 1;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            min-width: 0;
        }

        .top-navbar {
            display: flex;
            background: var(--bg-surface);
            padding: var(--space-3) var(--space-4);
            border-bottom: 1px solid var(--border);
            align-items: center;
        }

        @media (min-width: 992px) {
            .top-navbar {
                display: none;
            }
        }

        .content-scrollable {
            flex: 1;
            overflow-y: auto;
            padding: var(--space-8);
            position: relative;
            -webkit-overflow-scrolling: touch;
        }

        /* Subtle logo watermark */
        .content-scrollable::before {
            content: "";
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 300px;
            height: 300px;
            background: url("{{ asset('images/logo-empresa.png') }}") no-repeat center center;
            background-size: contain;
            opacity: 0.02;
            pointer-events: none;
            z-index: 0;
        }

        /* ============================================
           BREADCRUMBS
           ============================================ */
        .breadcrumb {
            background: transparent;
            padding: 0;
            margin: 0 0 var(--space-6) 0;
            font-size: 12px;
        }

        .breadcrumb-item a {
            color: var(--muted);
            text-decoration: none;
            transition: color var(--duration) var(--ease);
        }

        .breadcrumb-item a:hover {
            color: var(--accent);
        }

        .breadcrumb-item.active span {
            color: var(--secondary);
            font-weight: 500;
        }

        .breadcrumb-item + .breadcrumb-item::before {
            color: var(--muted);
        }

        /* ============================================
           PAGE HEADERS
           ============================================ */
        .page-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            margin-bottom: var(--space-6);
            flex-wrap: wrap;
            gap: var(--space-4);
        }

        .page-header h3,
        .page-header h2 {
            font-size: 20px;
            font-weight: 600;
            color: var(--foreground);
            margin: 0;
            line-height: 1.3;
        }

        .page-header .page-subtitle {
            font-size: 13px;
            color: var(--muted);
            margin-top: var(--space-1);
            font-weight: 400;
        }

        /* ============================================
           CARDS
           ============================================ */
        .card {
            border: 1px solid var(--border);
            box-shadow: var(--shadow-xs);
            border-radius: var(--radius-md);
            background: var(--bg-surface);
            margin-bottom: var(--space-6);
            transition: box-shadow var(--duration) var(--ease);
            overflow: hidden;
        }

        .card:hover {
            box-shadow: var(--shadow-sm);
            transform: none;
        }

        .card-header {
            background: var(--bg-surface) !important;
            border-bottom: 1px solid var(--border);
            padding: var(--space-4) var(--space-5);
            color: var(--foreground) !important;
            font-size: 14px;
            font-weight: 600;
        }

        .card-body {
            padding: var(--space-5);
        }

        /* Dashboard stat cards */
        .stat-card {
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            background: var(--bg-surface);
            padding: var(--space-5);
            transition: all var(--duration) var(--ease);
            text-decoration: none;
            color: inherit;
            display: block;
        }

        .stat-card:hover {
            border-color: var(--accent);
            box-shadow: var(--shadow-md);
            transform: translateY(-2px);
            color: inherit;
            text-decoration: none;
        }

        .stat-card .stat-icon {
            width: 40px;
            height: 40px;
            border-radius: var(--radius-sm);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            margin-bottom: var(--space-3);
            background: var(--accent-subtle);
            color: var(--accent);
            transition: all var(--duration) var(--ease);
        }

        .stat-card:hover .stat-icon {
            background: var(--accent);
            color: #fff;
        }

        .stat-card .stat-label {
            font-size: 13px;
            font-weight: 500;
            color: var(--foreground);
        }

        .stat-card .stat-sublabel {
            font-size: 11px;
            color: var(--muted);
            margin-top: 2px;
        }

        /* ============================================
           TABLES
           ============================================ */
        .table-responsive {
            border-radius: var(--radius-md);
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            border: 1px solid var(--border);
            width: 100%;
        }

        .table {
            margin-bottom: 0;
            color: var(--foreground);
            font-size: 13px;
        }

        .table thead th {
            background-color: var(--bg-base);
            color: var(--muted);
            font-weight: 600;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.5px;
            padding: var(--space-3) var(--space-4);
            border-bottom: 1px solid var(--border);
            border-top: none;
            white-space: nowrap;
        }

        .table tbody td {
            padding: var(--space-3) var(--space-4);
            vertical-align: middle;
            border-bottom: 1px solid var(--border-light);
            color: var(--secondary);
        }

        .table tbody tr:last-child td {
            border-bottom: none;
        }

        .table tbody tr:hover {
            background-color: rgba(0,0,0,0.015);
        }

        .table-bordered,
        .table-bordered th,
        .table-bordered td {
            border-color: var(--border-light);
        }

        /* Monospace for codes and numbers */
        .font-mono {
            font-family: var(--font-mono);
            font-size: 12px;
        }

        /* ============================================
           BUTTONS
           ============================================ */
        .btn {
            font-family: var(--font-sans);
            font-weight: 500;
            font-size: 13px;
            padding: var(--space-2) var(--space-4);
            border-radius: var(--radius-sm);
            transition: all var(--duration) var(--ease);
            letter-spacing: 0;
            display: inline-flex;
            align-items: center;
            gap: var(--space-2);
            line-height: 1.5;
            border: 1px solid transparent;
        }

        .btn:hover {
            transform: translateY(-1px);
            box-shadow: var(--shadow-sm);
        }

        .btn:active {
            transform: translateY(0);
        }

        /* Primary (accent) */
        .btn-info,
        .btn-primary {
            background: var(--accent);
            border-color: var(--accent);
            color: #fff;
        }

        .btn-info:hover,
        .btn-primary:hover {
            background: var(--accent-dark);
            border-color: var(--accent-dark);
            color: #fff;
            box-shadow: 0 4px 12px var(--accent-ring);
        }

        /* Success */
        .btn-success {
            background: var(--success);
            border-color: var(--success);
            color: #fff;
        }

        .btn-success:hover {
            background: #047857;
            border-color: #047857;
            color: #fff;
        }

        /* Warning */
        .btn-warning {
            background: var(--warning);
            border-color: var(--warning);
            color: #fff;
        }

        .btn-warning:hover {
            background: #b45309;
            border-color: #b45309;
            color: #fff;
        }

        /* Danger */
        .btn-danger {
            background: var(--danger);
            border-color: var(--danger);
            color: #fff;
        }

        .btn-danger:hover {
            background: #b91c1c;
            border-color: #b91c1c;
            color: #fff;
        }

        /* Secondary / Outline */
        .btn-secondary {
            background: var(--bg-surface);
            border-color: var(--border);
            color: var(--secondary);
        }

        .btn-secondary:hover {
            background: var(--bg-base);
            border-color: var(--muted);
            color: var(--foreground);
        }

        .btn-outline-secondary {
            background: transparent;
            border-color: var(--border);
            color: var(--secondary);
        }

        .btn-outline-secondary:hover {
            background: var(--bg-base);
            border-color: var(--muted);
            color: var(--foreground);
        }

        .btn-light {
            background: var(--bg-base);
            border-color: var(--border);
            color: var(--secondary);
        }

        .btn-light:hover {
            background: var(--faint);
            color: var(--foreground);
        }

        /* Small buttons */
        .btn-sm {
            padding: var(--space-1) var(--space-2);
            font-size: 12px;
            border-radius: var(--radius-xs);
        }

        /* Icon-only buttons */
        .btn-icon {
            width: 32px;
            height: 32px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: var(--radius-sm);
        }

        /* Remove pill from all buttons */
        .rounded-pill {
            border-radius: var(--radius-sm) !important;
        }

        /* ============================================
           FORMS
           ============================================ */
        .form-control,
        .form-select {
            font-family: var(--font-sans);
            font-size: 13px;
            border-radius: var(--radius-sm);
            border: 1px solid var(--border);
            padding: var(--space-2) var(--space-3);
            color: var(--foreground);
            background-color: var(--bg-surface);
            transition: border-color var(--duration) var(--ease), box-shadow var(--duration) var(--ease);
            height: 38px;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px var(--accent-ring);
            background-color: var(--bg-surface);
            color: var(--foreground);
        }

        .form-control::placeholder {
            color: var(--muted);
        }

        textarea.form-control {
            height: auto;
            min-height: 80px;
        }

        .form-label {
            font-weight: 500;
            color: var(--secondary);
            font-size: 13px;
            margin-bottom: var(--space-1);
        }

        .form-text {
            font-size: 12px;
            color: var(--muted);
        }

        /* Input groups */
        .input-group .form-control {
            border-radius: var(--radius-sm);
        }

        .input-group-text {
            background: var(--bg-base);
            border: 1px solid var(--border);
            color: var(--muted);
            font-size: 13px;
        }

        /* ============================================
           BADGES
           ============================================ */
        .badge {
            font-weight: 500;
            font-size: 11px;
            padding: 3px 8px;
            border-radius: var(--radius-xs);
            letter-spacing: 0.3px;
        }

        .badge.bg-success,
        .badge-success {
            background-color: var(--success-bg) !important;
            color: var(--success) !important;
            border: 1px solid var(--success-border);
        }

        .badge.bg-warning,
        .badge-warning {
            background-color: var(--warning-bg) !important;
            color: var(--warning) !important;
            border: 1px solid var(--warning-border);
        }

        .badge.bg-danger,
        .badge-danger {
            background-color: var(--danger-bg) !important;
            color: var(--danger) !important;
            border: 1px solid var(--danger-border);
        }

        .badge.bg-info,
        .badge-info {
            background-color: var(--info-bg) !important;
            color: var(--info) !important;
            border: 1px solid var(--info-border);
        }

        .badge.bg-primary {
            background-color: var(--accent-subtle) !important;
            color: var(--accent) !important;
            border: 1px solid rgba(233,30,140,0.2);
        }

        .badge.bg-secondary {
            background-color: var(--bg-base) !important;
            color: var(--secondary) !important;
            border: 1px solid var(--border);
        }

        /* ============================================
           ALERTS
           ============================================ */
        .alert {
            border: none;
            border-radius: var(--radius-md);
            padding: var(--space-3) var(--space-4);
            font-size: 13px;
            border-left: 3px solid;
        }

        .alert-success {
            background-color: var(--success-bg);
            color: #065f46;
            border-left-color: var(--success);
        }

        .alert-danger {
            background-color: var(--danger-bg);
            color: #991b1b;
            border-left-color: var(--danger);
        }

        .alert-warning {
            background-color: var(--warning-bg);
            color: #92400e;
            border-left-color: var(--warning);
        }

        .alert-info {
            background-color: var(--info-bg);
            color: #075985;
            border-left-color: var(--info);
        }

        /* ============================================
           PAGINATION
           ============================================ */
        .pagination {
            gap: var(--space-1);
        }

        .pagination .page-link {
            border-radius: var(--radius-sm);
            border: 1px solid var(--border);
            color: var(--secondary);
            font-size: 13px;
            font-weight: 500;
            padding: var(--space-2) var(--space-3);
            transition: all var(--duration) var(--ease);
            margin: 0;
            min-width: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .pagination .page-item.active .page-link {
            background-color: var(--accent);
            border-color: var(--accent);
            color: #fff;
            box-shadow: 0 2px 8px var(--accent-ring);
        }

        .pagination .page-item:not(.active) .page-link:hover {
            background-color: var(--bg-base);
            border-color: var(--muted);
            color: var(--foreground);
        }

        .pagination .page-item.disabled .page-link {
            background-color: var(--bg-base);
            border-color: var(--border-light);
            color: var(--muted);
        }

        /* ============================================
           MODALS
           ============================================ */
        .modal-content {
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            box-shadow: 0 20px 60px rgba(0,0,0,0.15);
        }

        .modal-header {
            border-bottom: 1px solid var(--border);
            padding: var(--space-4) var(--space-5);
        }

        .modal-title {
            font-size: 16px;
            font-weight: 600;
        }

        .modal-body {
            padding: var(--space-5);
        }

        .modal-footer {
            border-top: 1px solid var(--border);
            padding: var(--space-3) var(--space-5);
        }

        /* ============================================
           UTILITY CLASSES
           ============================================ */
        .text-brand {
            color: var(--accent) !important;
        }

        .bg-brand {
            background-color: var(--accent) !important;
            color: white !important;
        }

        .bg-brand-light {
            background-color: var(--accent-subtle) !important;
        }

        .text-muted {
            color: var(--muted) !important;
        }

        .text-secondary {
            color: var(--secondary) !important;
        }

        .border-accent {
            border-color: var(--accent) !important;
        }

        /* Empty states */
        .empty-state {
            text-align: center;
            padding: var(--space-12) var(--space-8);
            color: var(--muted);
        }

        .empty-state i {
            font-size: 40px;
            margin-bottom: var(--space-4);
            opacity: 0.4;
        }

        .empty-state h4 {
            font-size: 16px;
            font-weight: 500;
            color: var(--secondary);
            margin-bottom: var(--space-2);
        }

        .empty-state p {
            font-size: 13px;
        }

        /* ============================================
           IMPECCABLE DESIGN SYSTEM (Operate Mode)
           ============================================ */
        .font-mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace !important;
            font-feature-settings: "tnum" 1;
        }
        .tracking-tight {
            letter-spacing: -0.025em;
        }

        /* Status Wayfinding Pill */
        .status-indicator-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 3px 10px;
            border-radius: 9999px;
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            color: #334155;
            font-size: 12px;
            font-weight: 500;
        }
        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background-color: #10b981;
            display: inline-block;
        }
        .pulse-green {
            background-color: #10b981;
            box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
            animation: statusPulseGreen 2s infinite;
        }
        .pulse-amber {
            background-color: #f59e0b;
            box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.7);
            animation: statusPulseAmber 2s infinite;
        }
        @keyframes statusPulseGreen {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
            70% { transform: scale(1); box-shadow: 0 0 0 6px rgba(16, 185, 129, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
        }
        @keyframes statusPulseAmber {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.7); }
            70% { transform: scale(1); box-shadow: 0 0 0 6px rgba(245, 158, 11, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(245, 158, 11, 0); }
        }

        /* Metric Cards: Precision White Surface, Hairline Border, Tabular Figures */
        .metric-card {
            background: #ffffff;
            border: 1px solid #e2e8f0 !important;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .metric-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.06);
        }
        .metric-label {
            font-size: 11.5px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
        }
        .metric-value {
            font-size: 26px;
            font-weight: 700;
            line-height: 1.15;
            font-family: inherit;
            font-feature-settings: "tnum" 1;
            color: #0f172a;
        }
        .metric-unit {
            font-size: 13px;
            font-weight: 500;
            color: #94a3b8;
            margin-left: 2px;
        }
        .metric-caption {
            font-size: 12px;
        }

        /* Segmented Control Rails */
        .segmented-rail {
            display: inline-flex;
            background: #f1f5f9;
            padding: 3px;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            gap: 2px;
            flex-wrap: wrap;
        }
        .segmented-tab {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            font-size: 13px;
            font-weight: 500;
            color: #64748b;
            background: transparent;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none !important;
            transition: all 0.15s ease;
        }
        .segmented-tab:hover {
            color: #0f172a;
        }
        .segmented-tab.active {
            background: #ffffff;
            color: #0f172a;
            font-weight: 600;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
        }
        .counter-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 1px 7px;
            font-size: 11px;
            font-weight: 600;
            border-radius: 9999px;
            background: rgba(0, 0, 0, 0.06);
            color: inherit;
        }
        .segmented-tab.active .counter-badge {
            background: rgba(0, 151, 167, 0.12);
            color: var(--primary);
        }

        /* Table Quick Search Box */
        .table-search-box {
            position: relative;
            display: flex;
            align-items: center;
            width: 100%;
            max-width: 320px;
        }
        .table-search-box .search-icon {
            position: absolute;
            left: 12px;
            font-size: 12px;
            pointer-events: none;
        }
        .table-search-box .search-input {
            padding-left: 32px;
            padding-right: 32px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            font-size: 13px;
            background: #f8fafc;
            transition: border-color 0.15s ease, background 0.15s ease, box-shadow 0.15s ease;
        }
        .table-search-box .search-input:focus {
            background: #ffffff;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(0, 151, 167, 0.12);
        }
        .search-kbd-hint {
            position: absolute;
            right: 10px;
            font-size: 11px;
            color: #94a3b8;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 1px 5px;
            pointer-events: none;
            line-height: 1.2;
        }

        /* Operational Tables */
        .operational-table thead th,
        .inventory-table thead th {
            font-size: 11.5px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding-top: 12px;
            padding-bottom: 12px;
        }
        .operational-row:hover,
        .inventory-row:hover {
            background-color: #f8fafc;
        }

        /* Semantic Status Badges */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 10px;
            border-radius: 9999px;
            font-size: 11.5px;
            font-weight: 600;
        }
        .status-badge.status-high,
        .status-badge.status-success {
            background: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
        }
        .status-badge.status-medium,
        .status-badge.status-info {
            background: #f0fdf4;
            color: #166534;
            border: 1px solid #bbf7d0;
        }
        .status-badge.status-warning {
            background: #fffbeb;
            color: #b45309;
            border: 1px solid #fde68a;
        }
        .status-badge.status-low,
        .status-badge.status-danger {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }
        .status-indicator-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background-color: currentColor;
            display: inline-block;
        }

        /* Clean Micro Action Buttons */
        .btn-action-circle {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            color: #475569;
            transition: all 0.15s ease;
        }
        .btn-action-circle:hover {
            background: #f1f5f9;
            color: #0f172a;
            border-color: #cbd5e1;
        }
        .btn-action-circle.danger:hover {
            background: #fef2f2;
            color: #dc2626;
            border-color: #fca5a5;
        }

        /* Hover Lift */
        .hover-lift {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .hover-lift:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.06) !important;
        }

        /* ============================================
           RESPONSIVE
           ============================================ */
        @media (max-width: 991.98px) {
            #sidebar-wrapper {
                margin-left: calc(var(--sidebar-width) * -1);
                position: absolute;
                height: 100%;
            }

            #wrapper.toggled #sidebar-wrapper {
                margin-left: 0;
            }

            .sidebar-backdrop {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                width: 100vw;
                height: 100vh;
                background: rgba(0,0,0,0.5);
                z-index: 999;
                opacity: 0;
                transition: opacity var(--duration) var(--ease);
            }

            #wrapper.toggled .sidebar-backdrop {
                display: block;
                opacity: 1;
            }

            .top-navbar {
                display: flex;
            }

            .content-scrollable {
                padding: var(--space-3);
            }

            .page-header {
                flex-direction: column;
                align-items: flex-start !important;
                gap: 12px;
            }

            .table-responsive {
                -webkit-overflow-scrolling: touch;
            }
        }

        @media (max-width: 575.98px) {
            .container-fluid {
                padding-left: 8px !important;
                padding-right: 8px !important;
            }

            .card-body {
                padding: 1rem !important;
            }

            h3, .h3 {
                font-size: 1.35rem !important;
            }

            h2, .h2 {
                font-size: 1.5rem !important;
            }

            .btn {
                font-size: 13px;
            }

            .badge {
                white-space: normal;
                word-break: break-word;
            }
        }

        /* ============================================
           SCROLL BARS (subtle)
           ============================================ */
        .content-scrollable::-webkit-scrollbar {
            width: 6px;
        }

        .content-scrollable::-webkit-scrollbar-track {
            background: transparent;
        }

        .content-scrollable::-webkit-scrollbar-thumb {
            background: var(--faint);
            border-radius: 3px;
        }

        .content-scrollable::-webkit-scrollbar-thumb:hover {
            background: var(--muted);
        }

        /* ============================================
           SPINNER OVERRIDE
           ============================================ */
        .spinner-border {
            color: var(--accent);
        }

        /* ============================================
           DRIVER.JS — Custom Onboarding Tour Theme
           ============================================ */
        div#driver-popover-content {
            font-family: var(--font-sans);
        }

        .driver-popover {
            background: var(--bg-surface) !important;
            border: 1px solid var(--border) !important;
            border-radius: var(--radius-lg) !important;
            box-shadow: 0 20px 60px rgba(0,0,0,0.18), 0 0 0 1px rgba(0,0,0,0.04) !important;
            max-width: 380px !important;
            padding: 0 !important;
            overflow: hidden;
        }

        .driver-popover .driver-popover-title {
            font-family: var(--font-sans) !important;
            font-size: 16px !important;
            font-weight: 600 !important;
            color: var(--foreground) !important;
            padding: var(--space-5) 36px var(--space-2) var(--space-5) !important;
            line-height: 1.3 !important;
            display: flex !important;
            align-items: center !important;
            gap: 10px !important;
        }

        .tour-title-icon {
            width: 30px;
            height: 30px;
            min-width: 30px;
            border-radius: var(--radius-md);
            background: var(--accent-subtle);
            color: var(--accent);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
        }

        @media (max-width: 991.98px) {
            .driver-popover {
                max-width: calc(100vw - 24px) !important;
                min-width: 260px !important;
            }
            .driver-popover .driver-popover-title {
                font-size: 15px !important;
                padding: var(--space-4) 36px var(--space-2) var(--space-4) !important;
            }
            .driver-popover .driver-popover-description {
                font-size: 12.5px !important;
                padding: 0 var(--space-4) var(--space-3) !important;
            }
            .driver-popover .driver-popover-footer {
                padding: var(--space-3) var(--space-4) !important;
            }
        }

        .driver-popover .driver-popover-description {
            font-family: var(--font-sans) !important;
            font-size: 13px !important;
            color: var(--secondary) !important;
            line-height: 1.6 !important;
            padding: 0 var(--space-5) var(--space-4) !important;
        }

        .driver-popover .driver-popover-progress-text {
            font-family: var(--font-sans) !important;
            font-size: 11px !important;
            color: var(--muted) !important;
            font-weight: 500 !important;
        }

        .driver-popover .driver-popover-footer {
            padding: var(--space-3) var(--space-5) var(--space-4) !important;
            border-top: 1px solid var(--border-light) !important;
            background: var(--bg-base) !important;
        }

        .driver-popover .driver-popover-navigation-btns {
            gap: var(--space-2) !important;
        }

        .driver-popover .driver-popover-prev-btn {
            font-family: var(--font-sans) !important;
            font-size: 13px !important;
            font-weight: 500 !important;
            color: var(--secondary) !important;
            background: var(--bg-surface) !important;
            border: 1px solid var(--border) !important;
            border-radius: var(--radius-sm) !important;
            padding: var(--space-2) var(--space-4) !important;
            transition: all var(--duration) var(--ease) !important;
            text-shadow: none !important;
        }

        .driver-popover .driver-popover-prev-btn:hover {
            background: var(--bg-base) !important;
            border-color: var(--muted) !important;
            color: var(--foreground) !important;
        }

        .driver-popover .driver-popover-next-btn {
            font-family: var(--font-sans) !important;
            font-size: 13px !important;
            font-weight: 500 !important;
            background: var(--accent) !important;
            border: 1px solid var(--accent) !important;
            border-radius: var(--radius-sm) !important;
            padding: var(--space-2) var(--space-4) !important;
            color: #fff !important;
            transition: all var(--duration) var(--ease) !important;
            text-shadow: none !important;
        }

        .driver-popover .driver-popover-next-btn:hover {
            background: var(--accent-dark) !important;
            border-color: var(--accent-dark) !important;
            box-shadow: 0 4px 12px var(--accent-ring) !important;
        }

        .driver-popover .driver-popover-close-btn {
            color: var(--muted) !important;
            font-size: 18px !important;
            top: var(--space-3) !important;
            right: var(--space-3) !important;
        }

        .driver-popover .driver-popover-close-btn:hover {
            color: var(--foreground) !important;
        }

        .driver-popover-arrow {
            border: 5px solid var(--bg-surface) !important;
        }

        /* Overlay highlight ring */
        .driver-active-element {
            box-shadow: 0 0 0 4px var(--accent-ring) !important;
            border-radius: var(--radius-sm) !important;
        }

        /* ── Help Button (Floating) ── */
        .tour-help-btn {
            position: fixed;
            bottom: 24px;
            right: 24px;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: var(--accent);
            color: #fff;
            border: none;
            box-shadow: 0 4px 16px var(--accent-ring), 0 2px 4px rgba(0,0,0,0.1);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            z-index: 1040;
            transition: all 0.3s var(--ease);
        }

        .tour-help-btn:hover {
            background: var(--accent-dark);
            transform: translateY(-2px) scale(1.05);
            box-shadow: 0 6px 24px var(--accent-ring), 0 4px 8px rgba(0,0,0,0.12);
        }

        .tour-help-btn:active {
            transform: translateY(0) scale(1);
        }

        .tour-help-btn .tour-help-tooltip {
            position: absolute;
            right: 54px;
            background: var(--bg-sidebar);
            color: var(--on-dark);
            padding: 6px 12px;
            border-radius: var(--radius-sm);
            font-size: 12px;
            font-weight: 500;
            white-space: nowrap;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.2s var(--ease);
            font-family: var(--font-sans);
        }

        .tour-help-btn:hover .tour-help-tooltip {
            opacity: 1;
        }

        @yield('styles')
    </style>
</head>
<body>

@if (Auth::check() && !auth()->user()->must_change_password)
    <div id="wrapper">
        
        <!-- Sidebar Backdrop for Mobile -->
        <div class="sidebar-backdrop" id="sidebar-backdrop"></div>

        <!-- Sidebar -->
        <div id="sidebar-wrapper">
            
            <div class="sidebar-header" id="tour-sidebar-brand">
                <a href="{{ route('home') }}" class="sidebar-brand">
                    <i class="fas fa-seedling"></i>
                    <span>Anturios</span>
                </a>
            </div>

            <div class="user-profile" id="tour-user-profile">
                <div class="user-avatar">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </div>
                <div style="overflow: hidden; min-width: 0;">
                    <div class="user-name">{{ auth()->user()->name }}</div>
                    <div class="user-role">{{ auth()->user()->cargoNombre() }}</div>
                </div>
            </div>

            <div class="sidebar-nav" id="tour-sidebar-nav">
                <div id="tour-sidebar-nav-inner">
                
                @if(auth()->user()->can('ver dashboard general') || auth()->user()->can('ver dashboard vendedor'))
                <div class="nav-section-title">Principal</div>
                <a href="{{ route('home') }}" class="sidebar-link {{ request()->routeIs('home') ? 'active' : '' }}">
                    <i class="fas fa-home icon-main"></i>
                    <span>Dashboard</span>
                </a>
                @can('ver kpis')
                <a href="{{ route('kpis.index') }}" class="sidebar-link {{ request()->routeIs('kpis.index') ? 'active' : '' }}">
                    <i class="fas fa-chart-line icon-main"></i>
                    <span>KPIs y Analítica</span>
                </a>
                @endcan
                @endif

                @if(auth()->user()->can('ver productos') || auth()->user()->can('ver inventario global'))
                <div class="nav-section-title">Almacén</div>
                
                <a href="#inventarioSubmenu" data-bs-toggle="collapse" class="sidebar-link" aria-expanded="false">
                    <i class="fas fa-boxes icon-main"></i>
                    <span>Inventario</span>
                    <i class="fas fa-chevron-right arrow"></i>
                </a>
                <div class="collapse" id="inventarioSubmenu">
                    <div class="collapse-inner">
                        @can('ver productos')
                        <a href="{{ route('productos.index') }}" class="collapse-item">
                            <i class="fas fa-cube me-2"></i>Catálogo de Productos
                        </a>
                        @endcan
                    </div>
                </div>
                @endif

                @if(auth()->user()->can('gestionar mis solicitudes') || auth()->user()->can('aprobar solicitudes'))
                <div class="nav-section-title">Operaciones</div>
                
                <a href="#movimientosSubmenu" data-bs-toggle="collapse" class="sidebar-link" aria-expanded="false">
                    <i class="fas fa-truck-loading icon-main"></i>
                    <span>Movimientos</span>
                    <i class="fas fa-chevron-right arrow"></i>
                </a>
                <div class="collapse" id="movimientosSubmenu">
                    <div class="collapse-inner">
                        @can('gestionar mis solicitudes')
                        <a href="{{ route('tipoNota.index') }}" class="collapse-item">
                            <i class="fas fa-file-invoice me-2"></i>Mis Solicitudes
                        </a>
                        @endcan
                        @can('aprobar solicitudes')
                        <a href="{{ route('transaccionProducto.index') }}" class="collapse-item">
                            <i class="fas fa-clipboard-check me-2"></i>Aprobaciones
                        </a>
                        @endcan
                    </div>
                </div>
                @endif

                @if(auth()->user()->can('ver ventas') || auth()->user()->can('registrar ventas') || auth()->user()->can('gestionar cuentas cobrar'))
                <div class="nav-section-title">Ventas</div>
                
                <a href="#ventasSubmenu" data-bs-toggle="collapse" class="sidebar-link" aria-expanded="false">
                    <i class="fas fa-cash-register icon-main"></i>
                    <span>Ventas y Recaudación</span>
                    <i class="fas fa-chevron-right arrow"></i>
                </a>
                <div class="collapse" id="ventasSubmenu">
                    <div class="collapse-inner">
                        @can('ver ventas')
                        <a href="{{ route('venta.index') }}" class="collapse-item">
                            <i class="fas fa-shopping-cart me-2"></i>Historial de Ventas
                        </a>
                        <a href="{{ route('clientes.index') }}" class="collapse-item {{ request()->routeIs('clientes.*') ? 'active' : '' }}">
                            <i class="fas fa-user-friends me-2"></i>Gestión de Clientes
                        </a>
                        @endcan
                    </div>
                </div>
                @endif

                @if(auth()->user()->can('ver empleados') || \Illuminate\Support\Facades\Gate::allows('viewAny', \App\Models\Bodega::class) || auth()->user()->can('ver usuarios') || auth()->user()->can('ver roles') || auth()->user()->can('ver auditorias'))
                <div class="nav-section-title">Configuración</div>
                
                <a href="#adminSubmenu" data-bs-toggle="collapse" class="sidebar-link" aria-expanded="false">
                    <i class="fas fa-cogs icon-main"></i>
                    <span>Administración</span>
                    <i class="fas fa-chevron-right arrow"></i>
                </a>
                <div class="collapse" id="adminSubmenu">
                    <div class="collapse-inner">
                        @can('ver empleados')
                        <a href="{{ route('empleados.index') }}" class="collapse-item">
                            <i class="fas fa-id-card me-2"></i>Empleados
                        </a>
                        @endcan
                        @can('viewAny', \App\Models\Bodega::class)
                        <a href="{{ route('bodegas.index') }}" class="collapse-item">
                            <i class="fas fa-store me-2"></i>Bodegas
                        </a>
                        @endcan
                        @can('ver usuarios')
                        <a href="{{ route('users.index') }}" class="collapse-item">
                            <i class="fas fa-users-cog me-2"></i>Usuarios
                        </a>
                        @endcan
                        @can('ver roles')
                        <a href="{{ route('roles.index') }}" class="collapse-item">
                            <i class="fas fa-user-shield me-2"></i>Roles y Permisos
                        </a>
                        @endcan
                        @can('ver auditorias')
                        <a href="{{ route('auditorias.index') }}" class="collapse-item">
                            <i class="fas fa-history me-2"></i>Auditorías
                        </a>
                        @endcan
                    </div>
                </div>
                @endif

                </div>
            </div>

            <div class="logout-container" id="tour-logout">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn-logout">
                        <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                    </button>
                </form>
            </div>
        </div>
        <!-- /#sidebar-wrapper -->

        <!-- Page Content -->
        <div id="page-content-wrapper">
            
            <!-- Navbar Mobile Toggle -->
            <div class="top-navbar">
                <button class="btn btn-light" id="menu-toggle">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="ms-3 fw-bold" style="color: var(--foreground);">
                    Importadora Anturios
                </div>
            </div>

            <!-- Main Dynamic Content -->
            <div class="content-scrollable" id="tour-content-area">
                <div style="position: relative; z-index: 1;">
                    
                    <!-- Dynamic Breadcrumbs -->
                    @if(!request()->routeIs('home', 'login', 'venta.index', 'venta.index.bodega'))
                    <div class="mb-4">
                        <nav aria-label="breadcrumb">
                            <ol class="breadcrumb bg-transparent p-0 m-0">
                                <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none"><i class="fas fa-home"></i> Inicio</a></li>
                                @php $segments = ''; @endphp
                                @foreach(request()->segments() as $segment)
                                    @php $segments .= '/'.$segment; @endphp
                                    <li class="breadcrumb-item {{ $loop->last ? 'active' : '' }}" aria-current="page">
                                        @if(!$loop->last)
                                            <a href="{{ url($segments) }}" class="text-decoration-none text-capitalize">{{ str_replace('-', ' ', $segment) }}</a>
                                        @else
                                            <span class="text-capitalize">{{ str_replace('-', ' ', $segment) }}</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ol>
                        </nav>
                    </div>
                    @endif

                    @yield('content')
                </div>
            </div>

        </div>
        <!-- /#page-content-wrapper -->

    </div>
    <!-- /#wrapper -->

@else
    <!-- Si no está logueado, muestra el contenido directo (ej. pantalla login) -->
    @yield('content')
@endif

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>

<!-- Menu Toggle Script -->
<script>
    document.getElementById("menu-toggle")?.addEventListener("click", function(e) {
        e.preventDefault();
        document.getElementById("wrapper").classList.toggle("toggled");
    });

    document.getElementById("sidebar-backdrop")?.addEventListener("click", function() {
        document.getElementById("wrapper").classList.remove("toggled");
    });

    // Global Form Loading State
    document.addEventListener('submit', function(e) {
        const form = e.target;
        if(!form.classList.contains('no-spinner')) {
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span> Procesando...';
                
                setTimeout(() => {
                    if(!form.checkValidity()) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = originalText;
                    }
                }, 50);
            }
        }
    });
</script>

@if(Auth::check() && !auth()->user()->must_change_password)
<!-- Botón de ayuda flotante para repetir el tour -->
<button class="tour-help-btn" id="tour-help-btn" title="Ver guía interactiva">
    <i class="fas fa-question"></i>
    <span class="tour-help-tooltip">Repetir guía interactiva</span>
</button>

<!-- Driver.js -->
<script src="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.js.iife.js"></script>
<script>
(function() {
    'use strict';

    const pasosConSidebar = [1, 2, 4];

    function esMovil() {
        return window.innerWidth < 992;
    }

    function setSidebarMobileOpen(open) {
        const wrapper = document.getElementById('wrapper');
        if (!wrapper) return;
        if (open && esMovil()) {
            wrapper.classList.add('toggled');
        } else {
            wrapper.classList.remove('toggled');
        }
    }

    function syncSidebarParaPaso(index) {
        if (!esMovil()) return;
        setSidebarMobileOpen(pasosConSidebar.indexOf(index) !== -1);
    }

    function crearTourAnturios() {
        const driver = window.driver.js.driver;
        const isMobile = esMovil();

        const tourInstance = driver({
            showProgress: true,
            animate: true,
            smoothScroll: true,
            stagePadding: 8,
            stageRadius: 8,
            allowClose: true,
            overlayColor: 'rgba(28, 25, 23, 0.7)',
            popoverClass: 'anturios-tour-popover',
            progressText: 'Paso @{{current}} de @{{total}}',
            nextBtnText: 'Siguiente →',
            prevBtnText: '← Atrás',
            doneBtnText: '¡Entendido! ✓',
            onNextClick: function() {
                if (tourInstance.isLastStep()) {
                    setSidebarMobileOpen(false);
                    completarTour();
                    tourInstance.destroy();
                    return;
                }
                const currentIndex = tourInstance.getActiveIndex();
                const nextIndex = typeof currentIndex === 'number' ? currentIndex + 1 : 0;
                syncSidebarParaPaso(nextIndex);
                requestAnimationFrame(function() {
                    tourInstance.moveNext();
                });
            },
            onPrevClick: function() {
                const currentIndex = tourInstance.getActiveIndex();
                if (typeof currentIndex === 'number' && currentIndex > 0) {
                    syncSidebarParaPaso(currentIndex - 1);
                    requestAnimationFrame(function() {
                        tourInstance.movePrevious();
                    });
                }
            },
            onHighlightStarted: function() {
                if (!esMovil()) return;
                const activeIndex = tourInstance.getActiveIndex();
                if (typeof activeIndex !== 'number') return;
                const wrapper = document.getElementById('wrapper');
                if (!wrapper) return;
                const debeEstarAbierto = pasosConSidebar.indexOf(activeIndex) !== -1;
                const estaAbierto = wrapper.classList.contains('toggled');
                if (estaAbierto !== debeEstarAbierto) {
                    setSidebarMobileOpen(debeEstarAbierto);
                    requestAnimationFrame(function() {
                        tourInstance.refresh();
                    });
                }
            },
            onDestroyStarted: function() {
                // Cerrar menú móvil y marcar como completado cuando cierra o finaliza
                setSidebarMobileOpen(false);
                completarTour();
                tourInstance.destroy();
            },
            steps: [
                {
                    popover: {
                        title: '<span class="tour-title-icon"><i class="fas fa-seedling"></i></span><span>¡Bienvenido a Anturios!</span>',
                        description: 'Te daremos un recorrido rápido por las funciones principales del sistema de gestión. Solo tomará un momento.<br><br><strong style="color: var(--muted); font-size: 12px;">Puedes cerrar esta guía en cualquier momento con la X.</strong>',
                        side: 'over',
                        align: 'center'
                    }
                },
                {
                    element: '#tour-sidebar-brand',
                    popover: {
                        title: '<span class="tour-title-icon"><i class="fas fa-home"></i></span><span>Navegación Principal</span>',
                        description: 'Este es el logo del sistema. Haz clic aquí en cualquier momento para <strong>volver al panel principal</strong> (Dashboard) desde cualquier página.',
                        side: isMobile ? 'bottom' : 'right',
                        align: 'start'
                    }
                },
                {
                    element: isMobile ? '#tour-sidebar-nav-inner' : '#tour-sidebar-nav',
                    popover: {
                        title: '<span class="tour-title-icon"><i class="fas fa-clipboard-list"></i></span><span>Menú de Módulos</span>',
                        description: 'Aquí encontrarás todos los módulos disponibles según tu rol:<br><br>• <strong>Almacén</strong> — Catálogo e inventario<br>• <strong>Operaciones</strong> — Solicitudes y aprobaciones<br>• <strong>Ventas</strong> — Historial y registro<br>• <strong>Configuración</strong> — Empleados, bodegas y usuarios<br><br>Haz clic en cada sección para expandir sus opciones.',
                        side: isMobile ? 'bottom' : 'right',
                        align: isMobile ? 'start' : 'center'
                    }
                },
                {
                    element: '#tour-content-area',
                    popover: {
                        title: '<span class="tour-title-icon"><i class="fas fa-chart-bar"></i></span><span>Área de Trabajo</span>',
                        description: 'Este es el espacio principal donde se muestra el contenido de cada módulo: tablas de datos, formularios, reportes y estadísticas. Todo aparece aquí.',
                        side: isMobile ? 'top' : 'left',
                        align: 'center'
                    }
                },
                {
                    element: '#tour-user-profile',
                    popover: {
                        title: '<span class="tour-title-icon"><i class="fas fa-user"></i></span><span>Tu Perfil</span>',
                        description: 'Aquí puedes ver tu <strong>nombre de usuario</strong> y tu <strong>rol actual</strong> en el sistema. Los módulos y funciones que ves dependen de los permisos asignados a tu rol.',
                        side: isMobile ? 'bottom' : 'right',
                        align: 'start'
                    }
                },
                {
                    element: '#tour-help-btn',
                    popover: {
                        title: '<span class="tour-title-icon"><i class="fas fa-question-circle"></i></span><span>¿Necesitas Ayuda?</span>',
                        description: 'Si en algún momento quieres <strong>volver a ver esta guía</strong>, solo haz clic en este botón de ayuda. ¡Siempre estará aquí para ti!<br><br><strong style="color: var(--accent);">¡Listo! Ya puedes empezar a usar el sistema. <i class="fas fa-check-circle ms-1"></i></strong>',
                        side: isMobile ? 'top' : 'left',
                        align: 'end'
                    }
                }
            ]
        });

        return tourInstance;
    }

    function completarTour() {
        fetch('{{ route("tour.completar") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json'
            }
        }).catch(function(err) {
            console.warn('No se pudo guardar el estado del tour:', err);
        });
    }

    // Iniciar tour automáticamente si el usuario no lo ha completado
    @if(!auth()->user()->tour_completado)
    document.addEventListener('DOMContentLoaded', function() {
        setTimeout(function() {
            setSidebarMobileOpen(false);
            var tour = crearTourAnturios();
            tour.drive();
        }, 800);
    });
    @endif

    // Botón de ayuda para repetir el tour manualmente
    document.addEventListener('DOMContentLoaded', function() {
        var helpBtn = document.getElementById('tour-help-btn');
        if (helpBtn) {
            helpBtn.addEventListener('click', function() {
                setSidebarMobileOpen(false);
                var tour = crearTourAnturios();
                tour.drive();
            });
        }
    });
})();
</script>
@endif

@yield('scripts')
</body>
</html>
