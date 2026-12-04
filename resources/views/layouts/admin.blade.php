<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">

    <title>@yield('title', 'Dashboard') — {{ config('app.name') }} Admin</title>

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <script>
        // Apply the persisted sidebar state before first paint to avoid a flash.
        try {
            if (localStorage.getItem('admin-sidebar-collapsed') === '1') {
                document.documentElement.setAttribute('data-admin-sidebar', 'collapsed');
            }
        } catch (e) {}
    </script>

    @stack('head')
</head>
<body class="admin-shell">
    @php
        $user = auth()->user();

        $rawCategories = [
            'overview' => [
                'label' => 'Overview',
                'icon' => 'dashboard',
                'items' => [
                    ['route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'label' => 'Dashboard', 'icon' => 'dashboard', 'permission' => 'dashboard.view'],
                    ['route' => 'admin.reports.index', 'active' => 'admin.reports.*', 'label' => 'Reports', 'icon' => 'reports', 'permission' => 'dashboard.view'],
                    ['route' => 'admin.traffic.index', 'active' => 'admin.traffic.*', 'label' => 'Traffic', 'icon' => 'traffic', 'permission' => 'dashboard.view'],
                ],
            ],
            'content' => [
                'label' => 'Content',
                'icon' => 'pages',
                'items' => [
                    ['route' => 'admin.pages.index', 'active' => 'admin.pages.*', 'label' => 'Pages', 'icon' => 'pages', 'permission' => 'pages.manage'],
                    ['route' => 'admin.navigation.index', 'active' => 'admin.navigation.*', 'label' => 'Navigation', 'icon' => 'navigation', 'permission' => 'navigation.manage'],
                    ['route' => 'admin.services.index', 'active' => 'admin.services.*', 'label' => 'Services', 'icon' => 'services', 'permission' => 'services.manage'],
                    ['route' => 'admin.projects.index', 'active' => 'admin.projects.*', 'label' => 'Case Studies', 'icon' => 'cases', 'permission' => 'projects.manage'],
                    ['route' => 'admin.posts.index', 'active' => 'admin.posts.*', 'label' => 'Articles', 'icon' => 'articles', 'permission' => 'posts.manage'],
                    ['route' => 'admin.testimonials.index', 'active' => 'admin.testimonials.*', 'label' => 'Testimonials', 'icon' => 'testimonials', 'permission' => 'testimonials.manage'],
                    ['route' => 'admin.forms.index', 'active' => 'admin.forms.*', 'label' => 'Forms', 'icon' => 'forms', 'permission' => 'forms.manage'],
                    ['route' => 'admin.media.index', 'active' => 'admin.media.*', 'label' => 'Media Library', 'icon' => 'media', 'permission' => 'media.manage'],
                    ['route' => 'admin.locales.index', 'active' => 'admin.locales.*', 'label' => 'Languages', 'icon' => 'locales', 'permission' => 'locales.manage'],
                    ['route' => 'admin.collections.index', 'active' => 'admin.collections.*', 'label' => 'Collections', 'icon' => 'collections', 'permission' => 'collections.manage'],
                    ['route' => 'admin.design.index', 'active' => 'admin.design.*', 'label' => 'Design System', 'icon' => 'design', 'permission' => 'design.manage'],
                    ['route' => 'admin.seo.redirects', 'active' => 'admin.seo.*', 'label' => 'SEO & Redirects', 'icon' => 'seo', 'permission' => 'seo.manage'],
                ],
            ],
            'showcase' => [
                'label' => 'Showcase',
                'icon' => 'showcase',
                'items' => [
                    ['route' => 'admin.showcase-projects.index', 'active' => 'admin.showcase-projects.*', 'label' => 'Projects', 'icon' => 'showcase', 'permission' => 'showcase.manage'],
                ],
            ],
            'crm' => [
                'label' => 'CRM',
                'icon' => 'pipeline',
                'items' => [
                    ['route' => 'admin.crm.dashboard', 'active' => 'admin.crm.dashboard', 'label' => 'CRM Overview', 'icon' => 'dashboard', 'permission' => 'crm.dashboard.view'],
                    ['route' => 'admin.crm.leads.index', 'active' => 'admin.crm.leads.*', 'label' => 'Leads', 'icon' => 'traffic', 'permission' => 'crm.leads.manage'],
                    ['route' => 'admin.crm.contacts.index', 'active' => 'admin.crm.contacts.*', 'label' => 'Contacts', 'icon' => 'users', 'permission' => 'crm.contacts.manage'],
                    ['route' => 'admin.crm.companies.index', 'active' => 'admin.crm.companies.*', 'label' => 'Companies', 'icon' => 'business', 'permission' => 'crm.contacts.manage'],
                    ['route' => 'admin.crm.deals.index', 'active' => ['admin.crm.deals.index', 'admin.crm.deals.create', 'admin.crm.deals.show', 'admin.crm.deals.edit'], 'label' => 'Deals', 'icon' => 'cases', 'permission' => 'crm.deals.manage'],
                    ['route' => 'admin.crm.deals.pipeline', 'active' => 'admin.crm.deals.pipeline', 'label' => 'Sales Pipeline', 'icon' => 'pipeline', 'permission' => 'crm.deals.manage'],
                    ['route' => 'admin.crm.activities.index', 'active' => 'admin.crm.activities.*', 'label' => 'Activities', 'icon' => 'activity', 'permission' => 'crm.activities.manage'],
                    ['route' => 'admin.crm.calendar.index', 'active' => 'admin.crm.calendar.*', 'label' => 'Calendar', 'icon' => 'calendar', 'permission' => 'crm.activities.manage'],
                    ['route' => 'admin.crm.booking-pages.index', 'active' => 'admin.crm.booking-pages.*', 'label' => 'Booking Pages', 'icon' => 'calendar', 'permission' => 'crm.activities.manage'],
                    [
                        'key' => 'crm-communications',
                        'route' => 'admin.crm.communications.index',
                        'active' => ['admin.crm.communications.*', 'admin.crm.email-templates.*'],
                        'label' => 'Communications',
                        'icon' => 'messages',
                        'permission' => 'crm.activities.manage',
                        'children' => [
                            ['route' => 'admin.crm.communications.index', 'active' => 'admin.crm.communications.*', 'label' => 'Messages & Logs', 'icon' => 'messages', 'permission' => 'crm.activities.manage'],
                            ['route' => 'admin.crm.email-templates.index', 'active' => 'admin.crm.email-templates.*', 'label' => 'Email Templates', 'icon' => 'articles', 'permission' => 'crm.activities.manage'],
                        ],
                    ],
                    ['route' => 'admin.crm.quotations.index', 'active' => 'admin.crm.quotations.*', 'label' => 'Quotations', 'icon' => 'forms', 'permission' => 'crm.sales_docs.manage'],
                    ['route' => 'admin.crm.proposals.index', 'active' => 'admin.crm.proposals.*', 'label' => 'Proposals', 'icon' => 'pages', 'permission' => 'crm.sales_docs.manage'],
                    ['route' => 'admin.crm.contracts.index', 'active' => 'admin.crm.contracts.*', 'label' => 'Contracts', 'icon' => 'roles', 'permission' => 'crm.sales_docs.manage'],
                    ['route' => 'admin.crm.projects.index', 'active' => 'admin.crm.projects.*', 'label' => 'Client Projects', 'icon' => 'showcase', 'permission' => 'crm.projects.manage'],
                    ['route' => 'admin.crm.tickets.index', 'active' => 'admin.crm.tickets.*', 'label' => 'Support Tickets', 'icon' => 'tickets', 'permission' => 'crm.tickets.manage'],
                    ['route' => 'admin.crm.invoices.index', 'active' => 'admin.crm.invoices.*', 'label' => 'CRM Invoices', 'icon' => 'invoices', 'permission' => 'crm.invoices.manage'],
                    ['route' => 'admin.crm.documents.index', 'active' => 'admin.crm.documents.*', 'label' => 'Documents', 'icon' => 'documents', 'permission' => 'crm.documents.manage'],
                    ['route' => 'admin.crm.campaigns.index', 'active' => 'admin.crm.campaigns.*', 'label' => 'Campaigns', 'icon' => 'plans', 'permission' => 'crm.marketing.manage'],
                    ['route' => 'admin.crm.automation.index', 'active' => 'admin.crm.automation.*', 'label' => 'Automation', 'icon' => 'automation', 'permission' => 'crm.marketing.manage'],
                    ['route' => 'admin.crm.import.index', 'active' => 'admin.crm.import.*', 'label' => 'Import CSV', 'icon' => 'releases', 'permission' => 'crm.leads.manage'],
                    ['route' => 'admin.crm.reports.index', 'active' => 'admin.crm.reports.*', 'label' => 'CRM Reports', 'icon' => 'reports', 'permission' => 'crm.dashboard.view'],
                ],
            ],
            'helpdesk' => [
                'label' => 'HelpDesk',
                'icon' => 'tickets',
                'items' => [
                    ['route' => 'admin.helpdesk.dashboard', 'active' => 'admin.helpdesk.dashboard', 'label' => 'Overview', 'icon' => 'reports', 'permission' => 'helpdesk.dashboard.view'],
                    ['route' => 'admin.helpdesk.tickets.index', 'active' => 'admin.helpdesk.tickets.*', 'label' => 'Ticket Queue', 'icon' => 'tickets', 'permission' => 'helpdesk.tickets.manage'],
                    ['route' => 'admin.helpdesk.kb.index', 'active' => 'admin.helpdesk.kb.*', 'label' => 'Knowledge Base', 'icon' => 'articles', 'permission' => 'helpdesk.kb.manage'],
                    ['route' => 'admin.helpdesk.teams.index', 'active' => 'admin.helpdesk.teams.*', 'label' => 'Teams & Agents', 'icon' => 'users', 'permission' => 'helpdesk.tickets.manage'],
                    ['route' => 'admin.helpdesk.sla.index', 'active' => 'admin.helpdesk.sla.*', 'label' => 'SLA & Holidays', 'icon' => 'automation', 'permission' => 'helpdesk.settings.manage'],
                    ['route' => 'admin.helpdesk.saved-replies.index', 'active' => 'admin.helpdesk.saved-replies.*', 'label' => 'Saved Replies', 'icon' => 'messages', 'permission' => 'helpdesk.settings.manage'],
                    ['route' => 'admin.helpdesk.settings.index', 'active' => 'admin.helpdesk.settings.*', 'label' => 'Settings', 'icon' => 'system', 'permission' => 'helpdesk.settings.manage'],
                ],
            ],
            'erp' => [
                'label' => 'ERP',
                'icon' => 'business',
                'items' => [
                    ['route' => 'admin.erp.dashboard', 'active' => 'admin.erp.dashboard', 'label' => 'ERP Overview', 'icon' => 'dashboard', 'permission' => 'erp.dashboard.view'],
                    ['route' => 'admin.erp.reports', 'active' => 'admin.erp.reports', 'label' => 'Financial Reports', 'icon' => 'reports', 'permission' => 'erp.dashboard.view'],
                    ['route' => 'admin.erp.accounting.accounts.index', 'active' => 'admin.erp.accounting.accounts.*', 'label' => 'Chart of Accounts', 'icon' => 'invoices', 'permission' => 'erp.accounting.manage'],
                    ['route' => 'admin.erp.accounting.journal-entries.index', 'active' => 'admin.erp.accounting.journal-entries.*', 'label' => 'Journal Entries', 'icon' => 'forms', 'permission' => 'erp.accounting.manage'],
                    ['route' => 'admin.erp.accounting.payment-entries.index', 'active' => 'admin.erp.accounting.payment-entries.*', 'label' => 'Payment Entries', 'icon' => 'plans', 'permission' => 'erp.accounting.manage'],
                    ['route' => 'admin.erp.selling.customers.index', 'active' => 'admin.erp.selling.customers.*', 'label' => 'Customers', 'icon' => 'users', 'permission' => 'erp.selling.manage'],
                    ['route' => 'admin.erp.selling.sales-orders.index', 'active' => 'admin.erp.selling.sales-orders.*', 'label' => 'Sales Orders', 'icon' => 'orders', 'permission' => 'erp.selling.manage'],
                    ['route' => 'admin.erp.selling.delivery-notes.index', 'active' => 'admin.erp.selling.delivery-notes.*', 'label' => 'Delivery Notes', 'icon' => 'releases', 'permission' => 'erp.selling.manage'],
                    ['route' => 'admin.erp.selling.sales-invoices.index', 'active' => 'admin.erp.selling.sales-invoices.*', 'label' => 'Sales Invoices', 'icon' => 'invoices', 'permission' => 'erp.selling.manage'],
                    ['route' => 'admin.erp.buying.suppliers.index', 'active' => 'admin.erp.buying.suppliers.*', 'label' => 'Suppliers', 'icon' => 'business', 'permission' => 'erp.buying.manage'],
                    ['route' => 'admin.erp.buying.purchase-orders.index', 'active' => 'admin.erp.buying.purchase-orders.*', 'label' => 'Purchase Orders', 'icon' => 'orders', 'permission' => 'erp.buying.manage'],
                    ['route' => 'admin.erp.buying.purchase-receipts.index', 'active' => 'admin.erp.buying.purchase-receipts.*', 'label' => 'Purchase Receipts', 'icon' => 'releases', 'permission' => 'erp.buying.manage'],
                    ['route' => 'admin.erp.buying.purchase-invoices.index', 'active' => 'admin.erp.buying.purchase-invoices.*', 'label' => 'Purchase Invoices', 'icon' => 'invoices', 'permission' => 'erp.buying.manage'],
                    ['route' => 'admin.erp.stock.items.index', 'active' => 'admin.erp.stock.items.*', 'label' => 'Items', 'icon' => 'products', 'permission' => 'erp.stock.manage'],
                    ['route' => 'admin.erp.stock.warehouses.index', 'active' => 'admin.erp.stock.warehouses.*', 'label' => 'Warehouses & Stock', 'icon' => 'categories', 'permission' => 'erp.stock.manage'],
                    ['route' => 'admin.erp.stock.entries.index', 'active' => 'admin.erp.stock.entries.*', 'label' => 'Stock Entries', 'icon' => 'activity', 'permission' => 'erp.stock.manage'],
                    ['route' => 'admin.erp.manufacturing.boms.index', 'active' => 'admin.erp.manufacturing.boms.*', 'label' => 'Bills of Materials', 'icon' => 'pages', 'permission' => 'erp.manufacturing.manage'],
                    ['route' => 'admin.erp.manufacturing.work-orders.index', 'active' => 'admin.erp.manufacturing.work-orders.*', 'label' => 'Work Orders', 'icon' => 'automation', 'permission' => 'erp.manufacturing.manage'],
                    ['route' => 'admin.erp.assets.index', 'active' => 'admin.erp.assets.*', 'label' => 'Fixed Assets', 'icon' => 'cases', 'permission' => 'erp.assets.manage'],
                    ['route' => 'admin.erp.setup.index', 'active' => 'admin.erp.setup.*', 'label' => 'ERP Setup', 'icon' => 'system', 'permission' => 'erp.setup.manage'],
                ],
            ],
            'drive' => [
                'label' => 'Drive',
                'icon' => 'documents',
                'items' => [
                    ['route' => 'admin.drive.index', 'active' => ['admin.drive.index', 'admin.drive.folder'], 'label' => 'My Drive', 'icon' => 'documents', 'permission' => 'drive.access'],
                    ['route' => 'admin.drive.shared', 'active' => 'admin.drive.shared', 'label' => 'Shared with Me', 'icon' => 'users', 'permission' => 'drive.access'],
                    ['route' => 'admin.drive.teams.index', 'active' => 'admin.drive.teams.*', 'label' => 'Team Drives', 'icon' => 'business', 'permission' => 'drive.access'],
                    ['route' => 'admin.drive.favourites', 'active' => 'admin.drive.favourites', 'label' => 'Favourites', 'icon' => 'plans', 'permission' => 'drive.access'],
                    ['route' => 'admin.drive.recents', 'active' => 'admin.drive.recents', 'label' => 'Recents', 'icon' => 'activity', 'permission' => 'drive.access'],
                    ['route' => 'admin.drive.trash', 'active' => 'admin.drive.trash', 'label' => 'Trash', 'icon' => 'system', 'permission' => 'drive.access'],
                ],
            ],
            'inbox' => [
                'label' => 'Inbox',
                'icon' => 'messages',
                'items' => [
                    ['route' => 'admin.messages.index', 'active' => 'admin.messages.*', 'label' => 'Messages', 'icon' => 'messages', 'permission' => 'messages.manage'],
                    ['route' => 'admin.submissions.index', 'active' => 'admin.submissions.*', 'label' => 'Submissions', 'icon' => 'submissions', 'permission' => 'submissions.manage'],
                ],
            ],
            'clients' => [
                'label' => 'Clients',
                'icon' => 'users',
                'items' => [
                    ['route' => 'admin.users.index', 'active' => 'admin.users.*', 'label' => 'Client Accounts', 'icon' => 'users', 'permission' => 'users.manage'],
                    ['route' => 'admin.roles.index', 'active' => 'admin.roles.*', 'label' => 'Roles & Access', 'icon' => 'roles', 'permission' => 'roles.manage'],
                    ['route' => 'admin.activity.index', 'active' => 'admin.activity.*', 'label' => 'Activity Log', 'icon' => 'activity', 'permission' => 'activity.view'],
                ],
            ],
            'commerce' => [
                'label' => 'Commerce',
                'icon' => 'products',
                'items' => [
                    ['route' => 'admin.products.index', 'active' => 'admin.products.*', 'label' => 'Products', 'icon' => 'products', 'permission' => 'products.manage'],
                    ['route' => 'admin.categories.index', 'active' => 'admin.categories.*', 'label' => 'Categories', 'icon' => 'categories', 'permission' => 'categories.manage'],
                    ['route' => 'admin.plans.index', 'active' => 'admin.plans.*', 'label' => 'Plans', 'icon' => 'plans', 'permission' => 'plans.manage'],
                    ['route' => 'admin.orders.index', 'active' => 'admin.orders.*', 'label' => 'Orders', 'icon' => 'orders', 'permission' => 'orders.view'],
                    ['route' => 'admin.shop-orders.index', 'active' => 'admin.shop-orders.*', 'label' => 'Shop Orders', 'icon' => 'shop-orders', 'permission' => 'orders.view'],
                    ['route' => 'admin.subscriptions.index', 'active' => 'admin.subscriptions.*', 'label' => 'Subscriptions', 'icon' => 'subscriptions', 'permission' => 'subscriptions.view'],
                    ['route' => 'admin.gateways.index', 'active' => 'admin.gateways.*', 'label' => 'Gateways', 'icon' => 'gateways', 'permission' => 'gateways.manage'],
                ],
            ],
            'licensing' => [
                'label' => 'Licensing',
                'icon' => 'licensing',
                'items' => [
                    ['route' => 'admin.licensing.products.index', 'active' => 'admin.licensing.products.*', 'label' => 'Software Products', 'icon' => 'products', 'permission' => 'licensing.manage'],
                    ['route' => 'admin.licensing.licenses.index', 'active' => 'admin.licensing.licenses.*', 'label' => 'Licenses', 'icon' => 'licensing', 'permission' => 'licensing.manage'],
                    ['route' => 'admin.licensing.releases.index', 'active' => 'admin.licensing.releases.*', 'label' => 'Releases', 'icon' => 'releases', 'permission' => 'licensing.manage'],
                    ['route' => 'admin.licensing.audit-logs.index', 'active' => 'admin.licensing.audit-logs.*', 'label' => 'Audit Trail', 'icon' => 'activity', 'permission' => 'licensing.manage'],
                ],
            ],
            'settings' => [
                'label' => 'Settings',
                'icon' => 'system',
                'items' => [
                    ['route' => 'admin.profile.edit', 'active' => 'admin.profile.*', 'label' => 'My Profile', 'icon' => 'profile', 'permission' => null],
                    ['route' => 'admin.business.edit', 'active' => 'admin.business.*', 'label' => 'Business Details', 'icon' => 'business', 'permission' => 'business.manage'],
                    ['route' => 'admin.system.index', 'active' => 'admin.system.*', 'label' => 'System', 'icon' => 'system', 'permission' => 'system.manage'],
                ],
            ],
        ];

        $adminCategories = [];
        $adminSubmenus = [];
        $activeCategory = null;
        $activeSubmenu = null;

        foreach ($rawCategories as $key => $category) {
            $visibleItems = [];

            foreach ($category['items'] as $item) {
                if ($item['permission'] !== null && ! $user?->hasPermission($item['permission'])) {
                    continue;
                }

                $patterns = is_array($item['active']) ? $item['active'] : [$item['active']];
                $item['is_active'] = request()->routeIs(...$patterns);

                if (isset($item['children'])) {
                    $visibleChildren = array_values(array_filter(
                        $item['children'],
                        static fn (array $child): bool => $child['permission'] === null || (bool) $user?->hasPermission($child['permission'])
                    ));

                    if ($visibleChildren !== []) {
                        foreach ($visibleChildren as &$child) {
                            $childPatterns = is_array($child['active']) ? $child['active'] : [$child['active']];
                            $child['is_active'] = request()->routeIs(...$childPatterns);
                            if ($child['is_active']) {
                                $item['is_active'] = true;
                            }
                        }
                        unset($child);

                        $submenuKey = $item['key'] ?? ($key.'-'.\Illuminate\Support\Str::slug($item['label']));
                        $item['submenu_key'] = $submenuKey;
                        $adminSubmenus[$submenuKey] = [
                            'category' => $key,
                            'label' => $item['label'],
                            'items' => $visibleChildren,
                        ];

                        if ($item['is_active'] && $activeSubmenu === null) {
                            $activeSubmenu = $submenuKey;
                        }
                    }
                }

                $visibleItems[] = $item;
            }

            if ($visibleItems === []) {
                continue;
            }

            $isCategoryActive = collect($visibleItems)->contains('is_active', true);

            if ($isCategoryActive && $activeCategory === null) {
                $activeCategory = $key;
            }

            $defaultRoute = $visibleItems[0]['route'];
            if ($key === 'settings') {
                foreach ($visibleItems as $visibleItem) {
                    if ($visibleItem['route'] === 'admin.business.edit') {
                        $defaultRoute = 'admin.business.edit';
                        break;
                    }
                }
            }

            $adminCategories[$key] = [
                'label' => $category['label'],
                'icon' => $category['icon'],
                'items' => $visibleItems,
                'default_route' => $defaultRoute,
                'is_active' => $isCategoryActive,
            ];
        }

        if ($activeCategory === null && $adminCategories !== []) {
            $activeCategory = array_key_first($adminCategories);
        }
    @endphp

    <div class="flex min-h-screen" data-admin-nav-root data-active-category="{{ $activeCategory }}" data-active-submenu="{{ $activeSubmenu ?? '' }}" data-mobile-sidebar="false">
        <div class="admin-sidebars lg:sticky lg:top-0 lg:z-40 lg:flex lg:h-screen lg:shrink-0">
            <aside data-admin-sidebar class="admin-sidebar hidden h-screen w-60 shrink-0 flex-col border-r border-line bg-ink lg:flex">
                <a href="{{ route('home') }}" class="admin-sidebar__brand flex h-20 items-center gap-3 border-b border-line px-6" title="AgapeInfosys">
                    <x-brand text-class="admin-sidebar__text font-display text-sm tracking-[0.2em] text-white uppercase" />
                </a>

                <nav class="admin-sidebar__nav flex-1 overflow-y-auto p-3" aria-label="Admin">
                    <p data-admin-sidebar-category class="admin-sidebar__heading px-4 pt-2 pb-3 font-display text-[11px] tracking-[0.24em] text-muted uppercase">
                        {{ $activeCategory ? ($adminCategories[$activeCategory]['label'] ?? '') : '' }}
                    </p>

                    @foreach ($adminCategories as $key => $category)
                        <div data-admin-category-panel="{{ $key }}" @if ($key !== $activeCategory) hidden @endif class="space-y-1">
                            @foreach ($category['items'] as $item)
                                @if (! empty($item['submenu_key']))
                                    <button
                                        type="button"
                                        data-admin-submenu-trigger="{{ $item['submenu_key'] }}"
                                        @class(['admin-nav-link admin-submenu-btn w-full text-left', 'is-active' => $item['is_active']])
                                        aria-expanded="{{ $item['submenu_key'] === $activeSubmenu ? 'true' : 'false' }}"
                                        title="{{ $item['label'] }}"
                                    >
                                        <x-admin-icon :name="$item['icon']" />
                                        <span class="admin-nav-link__label flex-1">{{ $item['label'] }}</span>
                                        <svg class="admin-submenu-btn__chevron h-3.5 w-3.5 shrink-0 text-muted" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                            <path d="m6 3.5 4.5 4.5L6 12.5" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </button>
                                @else
                                    <x-admin-link
                                        :href="route($item['route'])"
                                        :active="$item['is_active']"
                                        :label="$item['label']"
                                        :icon="$item['icon']"
                                        :permission="$item['permission']"
                                    />
                                @endif
                            @endforeach
                        </div>
                    @endforeach
                </nav>

                <div class="border-t border-line p-3">
                    <a href="{{ route('admin.profile.edit') }}" class="admin-nav-link" title="My profile">
                        <x-admin-icon name="profile" />
                        <span class="admin-nav-link__label">{{ $user?->name }}</span>
                    </a>

                    <form action="{{ route('admin.logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="admin-nav-link w-full text-left" title="Sign out">
                            <x-admin-icon name="sign-out" />
                            <span class="admin-nav-link__label">Sign out</span>
                        </button>
                    </form>
                </div>
            </aside>

            <aside
                data-admin-subsidebar
                data-open="{{ $activeSubmenu ? 'true' : 'false' }}"
                class="admin-subsidebar h-screen shrink-0 flex-col border-r border-line bg-surface"
                aria-label="Submenu"
            >
                <div class="flex h-20 items-center justify-between border-b border-line px-5">
                    <div class="min-w-0">
                        <p class="font-display text-[10px] tracking-[0.24em] text-muted uppercase">Submenu</p>
                        <p data-admin-subsidebar-title class="truncate font-display text-sm tracking-[0.16em] text-white uppercase">
                            {{ $activeSubmenu ? ($adminSubmenus[$activeSubmenu]['label'] ?? '') : '' }}
                        </p>
                    </div>
                    <button
                        type="button"
                        data-admin-subsidebar-close
                        class="admin-icon-btn grid"
                        aria-label="Close submenu"
                        title="Close submenu"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <path d="M4 4l8 8M12 4l-8 8" stroke-linecap="round"/>
                        </svg>
                    </button>
                </div>

                <nav class="flex-1 overflow-y-auto p-3" aria-label="Submenu Links">
                    @foreach ($adminSubmenus as $submenuKey => $submenu)
                        <div data-admin-submenu-panel="{{ $submenuKey }}" @if ($submenuKey !== $activeSubmenu) hidden @endif class="space-y-1">
                            @foreach ($submenu['items'] as $subItem)
                                <x-admin-link
                                    :href="route($subItem['route'])"
                                    :active="$subItem['is_active']"
                                    :label="$subItem['label']"
                                    :icon="$subItem['icon']"
                                    :permission="$subItem['permission']"
                                />
                            @endforeach
                        </div>
                    @endforeach
                </nav>
            </aside>
        </div>

        <div data-admin-sidebar-backdrop class="admin-subsidebar-backdrop lg:hidden" hidden></div>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-40 flex h-20 items-center justify-between gap-4 border-b border-line bg-surface/95 px-5 backdrop-blur sm:px-8">
                <div class="flex items-center gap-4">
                    <button type="button" data-admin-sidebar-toggle class="admin-icon-btn hidden lg:grid" aria-label="Toggle sidebar" aria-expanded="true">
                        <svg class="h-4 w-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <path d="M2 4h12M2 8h12M2 12h12" stroke-linecap="round"/>
                        </svg>
                    </button>
                    <a href="{{ route('home') }}" class="lg:hidden">
                        <x-brand :show-text="false" />
                    </a>
                    <h1 class="font-display text-lg tracking-[0.1em] text-white capitalize">
                        @yield('heading', 'Dashboard')
                    </h1>
                </div>

                <div class="flex items-center gap-3">
                    <button type="button" id="crm-cmd-trigger" class="tag hover:border-accent hover:text-accent" title="Search CRM (Ctrl+K)">
                        Search <span class="ml-1 opacity-60">Ctrl+K</span>
                    </button>
                    @php
                        $unreadCrmNotifications = auth()->check()
                            ? \App\Models\Crm\CrmNotification::query()->where('user_id', auth()->id())->whereNull('read_at')->count()
                            : 0;
                    @endphp
                    <a href="{{ route('admin.crm.notifications.index') }}" class="tag hover:border-accent hover:text-accent" @class(['!border-accent !text-accent' => request()->routeIs('admin.crm.notifications.*')])>
                        Alerts{{ $unreadCrmNotifications > 0 ? " ({$unreadCrmNotifications})" : '' }}
                    </a>
                    <a href="{{ route('home') }}" target="_blank" rel="noopener" class="tag hover:border-accent hover:text-accent">
                        View site
                    </a>
                    <a href="{{ route('admin.profile.edit') }}" class="tag hover:border-accent hover:text-accent" @class(['!border-accent !text-accent' => request()->routeIs('admin.profile.*')])>
                        My Profile
                    </a>
                    <form action="{{ route('admin.logout') }}" method="POST" class="lg:hidden">
                        @csrf
                        <button type="submit" class="tag hover:border-accent hover:text-accent">Sign out</button>
                    </form>
                </div>
            </header>

            <main class="flex-1 px-5 pt-8 pb-24 sm:px-8">
                @if (session('status'))
                    <p class="form-status" role="status">{{ session('status') }}</p>
                @endif

                @if (session('error'))
                    <p class="form-status" role="alert">{{ session('error') }}</p>
                @endif

                @if ($errors->any())
                    <div class="form-status" role="alert">
                        <ul class="list-disc space-y-1 pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    <div class="admin-bottom-nav" data-admin-bottom-nav data-expanded="false">
        <button
            type="button"
            class="admin-bottom-nav__trigger"
            data-admin-bottom-trigger
            aria-expanded="false"
            aria-label="Open category navigation"
            title="Categories"
        >
            <svg class="admin-bottom-nav__icon-open h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="3" width="5.5" height="5.5" rx="1"/>
                <rect x="11.5" y="3" width="5.5" height="5.5" rx="1"/>
                <rect x="3" y="11.5" width="5.5" height="5.5" rx="1"/>
                <rect x="11.5" y="11.5" width="5.5" height="5.5" rx="1"/>
            </svg>
            <svg class="admin-bottom-nav__icon-close h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5 5l10 10M15 5 5 15"/>
            </svg>
        </button>

        <nav class="admin-bottom-nav__menu" data-admin-bottom-menu aria-label="Main categories">
            @foreach ($adminCategories as $key => $category)
                <a
                    href="{{ route($category['default_route']) }}"
                    data-admin-bottom-item="{{ $key }}"
                    @class(['admin-bottom-nav__item', 'is-active' => $key === $activeCategory])
                    title="{{ $category['label'] }}"
                >
                    <x-admin-icon :name="$category['icon']" />
                    <span class="admin-bottom-nav__label">{{ $category['label'] }}</span>
                </a>
            @endforeach
        </nav>
    </div>

    @include('admin.crm.partials.command-palette')

    @stack('scripts')
</body>
</html>
