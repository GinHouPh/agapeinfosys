<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Permission catalogue
    |--------------------------------------------------------------------------
    |
    | Every capability the admin area is split into. The keys are the
    | permission slugs used by the "can:" middleware; the values are the
    | labels shown in the role editor.
    |
    | A user with "is_admin" set is a superuser and bypasses this catalogue
    | entirely. Everyone else reaches only what their roles grant.
    |
    */

    'groups' => [
        'Dashboard' => [
            'dashboard.view' => 'View the dashboard',
        ],

        'Content' => [
            'pages.manage' => 'Create, edit and publish pages',
            'navigation.manage' => 'Manage menus and navigation items',
            'services.manage' => 'Manage services',
            'projects.manage' => 'Manage case studies',
            'showcase.manage' => 'Manage showcase projects',
            'posts.manage' => 'Manage articles',
            'testimonials.manage' => 'Manage testimonials',
            'forms.manage' => 'Build forms and questions',
            'media.manage' => 'Manage the media library',
            'templates.manage' => 'Manage templates and components',
            'design.manage' => 'Manage themes and design tokens',
            'seo.manage' => 'Manage SEO metadata',
            'locales.manage' => 'Manage languages and translations',
            'collections.manage' => 'Manage collections and their records',
        ],

        'Inbox' => [
            'messages.manage' => 'Read and reply to contact messages',
            'submissions.manage' => 'Read and triage form submissions',
        ],

        'Commerce' => [
            'products.manage' => 'Manage products',
            'categories.manage' => 'Manage shop categories',
            'plans.manage' => 'Manage plans',
            'orders.view' => 'View orders and shop orders',
            'subscriptions.view' => 'View subscriptions',
            'gateways.manage' => 'Manage payment gateways',
        ],

        'Licensing' => [
            'licensing.manage' => 'Manage software products, licenses, releases and audit logs',
        ],

        'CRM' => [
            'crm.dashboard.view' => 'View CRM dashboard and reports',
            'crm.leads.manage' => 'Manage CRM leads and lead conversion',
            'crm.contacts.manage' => 'Manage CRM contacts and companies',
            'crm.deals.manage' => 'Manage CRM deals and sales pipeline',
            'crm.activities.manage' => 'Manage CRM activities, calendar and communications',
            'crm.sales_docs.manage' => 'Manage quotations, proposals and contracts',
            'crm.projects.manage' => 'Manage client projects, tasks and milestones',
            'crm.tickets.manage' => 'Manage customer support tickets',
            'crm.invoices.manage' => 'Manage CRM invoices and payments',
            'crm.documents.manage' => 'Manage CRM documents',
            'crm.marketing.manage' => 'Manage marketing campaigns and workflow automation',
        ],

        'HelpDesk' => [
            'helpdesk.dashboard.view' => 'View HelpDesk analytics and reports',
            'helpdesk.tickets.manage' => 'Manage HelpDesk tickets, replies, merge/split and teams',
            'helpdesk.kb.manage' => 'Author and manage Knowledge Base categories and articles',
            'helpdesk.settings.manage' => 'Manage HelpDesk SLAs, templates, saved replies and settings',
        ],

        'ERP' => [
            'erp.dashboard.view' => 'View ERP overview and financial reports',
            'erp.setup.manage' => 'Manage ERP companies, fiscal years, cost centers, UOMs and taxes',
            'erp.accounting.manage' => 'Manage chart of accounts, journal entries and payments',
            'erp.buying.manage' => 'Manage suppliers, purchase orders, receipts and purchase invoices',
            'erp.selling.manage' => 'Manage customers, sales orders, delivery notes and sales invoices',
            'erp.stock.manage' => 'Manage items, warehouses, stock entries and stock ledger',
            'erp.manufacturing.manage' => 'Manage bills of materials and work orders',
            'erp.assets.manage' => 'Manage fixed assets and depreciation',
        ],

        'Drive' => [
            'drive.access' => 'Access Drive workspace, upload files and manage personal folders',
            'drive.teams.manage' => 'Create and manage shared Drive teams and members',
            'drive.quotas.manage' => 'Manage Drive storage quotas and inspect all team storage',
        ],

        'Clients' => [
            'users.manage' => 'Manage client accounts',
            'roles.manage' => 'Manage roles and permissions',
            'activity.view' => 'View the activity log',
        ],

        'System' => [
            'business.manage' => 'Manage business details and branding',
            'system.manage' => 'Manage platform settings, flags and maintenance',
        ],
    ],
];
