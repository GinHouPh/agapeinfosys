<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\BusinessSettingsController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\CollectionController as AdminCollectionController;
use App\Http\Controllers\Admin\Crm\CrmActivityController;
use App\Http\Controllers\Admin\Crm\CrmAutomationController;
use App\Http\Controllers\Admin\Crm\CrmBookingPageController;
use App\Http\Controllers\Admin\Crm\CrmCalendarController;
use App\Http\Controllers\Admin\Crm\CrmCampaignController;
use App\Http\Controllers\Admin\Crm\CrmCommunicationController;
use App\Http\Controllers\Admin\Crm\CrmCompanyController;
use App\Http\Controllers\Admin\Crm\CrmContactController;
use App\Http\Controllers\Admin\Crm\CrmContractController;
use App\Http\Controllers\Admin\Crm\CrmDashboardController;
use App\Http\Controllers\Admin\Crm\CrmDealController;
use App\Http\Controllers\Admin\Crm\CrmDocumentController;
use App\Http\Controllers\Admin\Crm\CrmEmailTemplateController;
use App\Http\Controllers\Admin\Crm\CrmEnrichmentController;
use App\Http\Controllers\Admin\Crm\CrmImportController;
use App\Http\Controllers\Admin\Crm\CrmInvoiceController;
use App\Http\Controllers\Admin\Crm\CrmLeadController;
use App\Http\Controllers\Admin\Crm\CrmNoteController;
use App\Http\Controllers\Admin\Crm\CrmNotificationController;
use App\Http\Controllers\Admin\Crm\CrmProjectController;
use App\Http\Controllers\Admin\Crm\CrmProposalController;
use App\Http\Controllers\Admin\Crm\CrmQuotationController;
use App\Http\Controllers\Admin\Crm\CrmReportController;
use App\Http\Controllers\Admin\Crm\CrmSearchController;
use App\Http\Controllers\Admin\Crm\CrmTicketController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DesignController as AdminDesignController;
use App\Http\Controllers\Admin\Drive\DriveController;
use App\Http\Controllers\Admin\Drive\DriveCrmLinkController;
use App\Http\Controllers\Admin\Drive\DriveDocumentController;
use App\Http\Controllers\Admin\Drive\DriveItemController;
use App\Http\Controllers\Admin\Drive\DriveShareController;
use App\Http\Controllers\Admin\Drive\DriveTeamController;
use App\Http\Controllers\Admin\Erp\ErpAccountController;
use App\Http\Controllers\Admin\Erp\ErpAssetController;
use App\Http\Controllers\Admin\Erp\ErpBuyingController;
use App\Http\Controllers\Admin\Erp\ErpDashboardController;
use App\Http\Controllers\Admin\Erp\ErpManufacturingController;
use App\Http\Controllers\Admin\Erp\ErpSellingController;
use App\Http\Controllers\Admin\Erp\ErpSetupController;
use App\Http\Controllers\Admin\Erp\ErpStockController;
use App\Http\Controllers\Admin\FeatureFlagController as AdminFeatureFlagController;
use App\Http\Controllers\Admin\FormController as AdminFormController;
use App\Http\Controllers\Admin\FormFieldController as AdminFormFieldController;
use App\Http\Controllers\Admin\FormSubmissionController as AdminFormSubmissionController;
use App\Http\Controllers\Admin\GatewayController as AdminGatewayController;
use App\Http\Controllers\Admin\HelpDesk\HelpDeskDashboardController;
use App\Http\Controllers\Admin\HelpDesk\HelpDeskKnowledgeBaseController;
use App\Http\Controllers\Admin\HelpDesk\HelpDeskSavedReplyController;
use App\Http\Controllers\Admin\HelpDesk\HelpDeskSettingsController;
use App\Http\Controllers\Admin\HelpDesk\HelpDeskSlaController;
use App\Http\Controllers\Admin\HelpDesk\HelpDeskTeamController;
use App\Http\Controllers\Admin\HelpDesk\HelpDeskTicketController;
use App\Http\Controllers\Admin\Licensing\AdminLicenseAuditLogController;
use App\Http\Controllers\Admin\Licensing\AdminLicenseController;
use App\Http\Controllers\Admin\Licensing\AdminSoftwareProductController;
use App\Http\Controllers\Admin\Licensing\AdminSoftwareReleaseController;
use App\Http\Controllers\Admin\LocaleController as AdminLocaleController;
use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\MediaController as AdminMediaController;
use App\Http\Controllers\Admin\MenuItemController;
use App\Http\Controllers\Admin\MessageController;
use App\Http\Controllers\Admin\NavigationController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PageBuilderController as AdminPageBuilderController;
use App\Http\Controllers\Admin\PageController as AdminPageController;
use App\Http\Controllers\Admin\PageDesignController as AdminPageDesignController;
use App\Http\Controllers\Admin\PlanController as AdminPlanController;
use App\Http\Controllers\Admin\PostController as AdminPostController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ProfileController as AdminProfileController;
use App\Http\Controllers\Admin\ProjectController as AdminProjectController;
use App\Http\Controllers\Admin\RedirectController as AdminRedirectController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SeoController as AdminSeoController;
use App\Http\Controllers\Admin\ServiceController as AdminServiceController;
use App\Http\Controllers\Admin\ShopOrderController as AdminShopOrderController;
use App\Http\Controllers\Admin\ShowcaseProjectController as AdminShowcaseProjectController;
use App\Http\Controllers\Admin\SubscriptionController as AdminSubscriptionController;
use App\Http\Controllers\Admin\SystemController as AdminSystemController;
use App\Http\Controllers\Admin\TemplateController as AdminTemplateController;
use App\Http\Controllers\Admin\TestimonialController as AdminTestimonialController;
use App\Http\Controllers\Admin\TrafficController as AdminTrafficController;
use App\Http\Controllers\Admin\TranslationController as AdminTranslationController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Auth\LoginController as ClientLoginController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisterController as ClientRegisterController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CollectionController as PublicCollectionController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\Dashboard\CrmPortalController;
use App\Http\Controllers\Dashboard\DashboardController as ClientDashboardController;
use App\Http\Controllers\Dashboard\DrivePortalController;
use App\Http\Controllers\Dashboard\EntitlementController as DashboardEntitlementController;
use App\Http\Controllers\Dashboard\LicenseController;
use App\Http\Controllers\Dashboard\OrderController as DashboardOrderController;
use App\Http\Controllers\Dashboard\ProfileController as DashboardProfileController;
use App\Http\Controllers\Dashboard\SubscriptionController as DashboardSubscriptionController;
use App\Http\Controllers\DrivePublicShareController;
use App\Http\Controllers\FormController;
use App\Http\Controllers\HelpDesk\PublicFeedbackController;
use App\Http\Controllers\HelpDesk\PublicKnowledgeBaseController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\LocaleController as PublicLocaleController;
use App\Http\Controllers\PageController as PageBuilderPageController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\Shop\CartController as ShopCartController;
use App\Http\Controllers\Shop\CheckoutController as ShopCheckoutController;
use App\Http\Controllers\Shop\ShopController;
use App\Http\Controllers\ShowcaseController;
use App\Http\Controllers\SitemapController;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/about', [AboutController::class, 'index'])->name('about');

Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
Route::get('/services/{service:slug}', [ServiceController::class, 'show'])->name('services.show');

Route::get('/portfolio', [ProjectController::class, 'index'])->name('portfolio.index');
Route::get('/portfolio/{project:slug}', [ProjectController::class, 'show'])->name('portfolio.show');

/*
| Poster wall of ongoing & upcoming projects. Registered before the
| root-level {product} catch-all so the static paths are never shadowed.
*/
Route::get('/projects', [ShowcaseController::class, 'index'])->name('projects.index');

/*
| Builder-managed forms. /requirements is a stable alias of the seeded
| requirement specification form; every other form lives at /forms/{slug}.
*/
Route::get('/requirements', [FormController::class, 'showRequirement'])->name('requirements.create');
Route::post('/requirements', [FormController::class, 'storeRequirement'])
    ->middleware('throttle:6,1')
    ->name('requirements.store');
Route::get('/srs', [FormController::class, 'showSrs'])->name('srs.create');
Route::post('/srs', [FormController::class, 'storeSrs'])
    ->middleware('throttle:6,1')
    ->name('srs.store');
Route::get('/forms/{form:slug}', [FormController::class, 'show'])->name('forms.show');
Route::post('/forms/{form:slug}', [FormController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('forms.store');

Route::get('/blog', [PostController::class, 'index'])->name('blog.index');
Route::get('/blog/{post:slug}', [PostController::class, 'show'])->name('blog.show');

/*
| Site search across published services, case studies, articles and
| products. Registered before the root-level {product} catch-all.
*/
Route::get('/search', [SearchController::class, 'index'])->name('search.index');

/*
| The sitemap and the robots policy. The static public/robots.txt was
| removed so these routes are what a crawler actually receives.
*/
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap.xml');
Route::get('/sitemap_news.xml', [SitemapController::class, 'news'])->name('sitemap.news');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots.txt');

/*
| The language switcher. A visitor picks a language; the choice is kept in
| a cookie and the site is served in it from then on.
*/
Route::get('/locale/{code}', [PublicLocaleController::class, 'choose'])->name('locale.choose');

/*
| Builder-managed pages. Registered before the root-level {product}
| catch-all so a landing page slug is never shadowed by a product. A
| nested page's path carries its ancestors: /pages/about/team.
*/
Route::get('/pages/{page:path}', [PageBuilderPageController::class, 'show'])
    ->where('page', '[A-Za-z0-9\-_\/]+')
    ->name('pages.show');

Route::get('/contact', [ContactController::class, 'create'])->name('contact.create');
Route::post('/contact', [ContactController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('contact.store');

/*
| Public consultation booking pages (inspired by Frappe CRM).
*/
Route::get('/book/{bookingPage:slug}', [BookingController::class, 'show'])->name('booking.show');
Route::get('/book/{bookingPage:slug}/slots', [BookingController::class, 'slots'])->name('booking.slots');
Route::post('/book/{bookingPage:slug}', [BookingController::class, 'reserve'])
    ->middleware('throttle:6,1')
    ->name('booking.reserve');

/*
| Legal pages. Each one is editable in the page builder under its reserved
| slug and falls back to the hand-built policy view until published.
*/
Route::get('/privacy-policy', [LegalController::class, 'privacy'])->name('legal.privacy');
Route::get('/terms-and-conditions', [LegalController::class, 'terms'])->name('legal.terms');
Route::get('/cancellation-and-refunds', [LegalController::class, 'refunds'])->name('legal.refunds');
Route::get('/delivery-policy', [LegalController::class, 'delivery'])->name('legal.delivery');

/*
|--------------------------------------------------------------------------
| Client accounts — sign in, register, manage purchases
|--------------------------------------------------------------------------
|
| Clients are non-admin users. Orders are recorded against the email used
| at checkout, so an account sees every purchase made with its address.
|
*/
Route::get('/login', [ClientLoginController::class, 'create'])->name('login');
Route::post('/login', [ClientLoginController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('login.attempt');
Route::get('/register', [ClientRegisterController::class, 'create'])->name('register');
Route::post('/register', [ClientRegisterController::class, 'store'])
    ->middleware('throttle:3,1')
    ->name('register.store');

/*
| Password reset for client accounts. The reset link is emailed by the
| password broker and consumed on the reset route.
*/
Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('password.email');
Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
Route::post('/reset-password', [NewPasswordController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('password.update');

Route::prefix('dashboard')->middleware('auth')->group(function (): void {
    Route::post('/logout', [ClientLoginController::class, 'destroy'])->name('logout');

    Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
        $request->fulfill();

        return redirect()->route('dashboard.index')->with('status', 'Email address verified.');
    })->middleware(['signed', 'throttle:6,1'])->name('verification.verify');

    Route::post('/email/verification-notification', function (Request $request) {
        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'Verification link sent.');
    })->middleware('throttle:6,1')->name('verification.send');

    Route::get('/', [ClientDashboardController::class, 'index'])->name('dashboard.index');

    Route::get('/licenses', [LicenseController::class, 'index'])->name('dashboard.licenses.index');
    Route::post('/licenses/{license}/unbind/{domainBinding}', [LicenseController::class, 'unbindDomain'])->name('dashboard.licenses.unbind');
    Route::get('/licenses/{license}/download', [LicenseController::class, 'downloadRelease'])->name('dashboard.licenses.download');

    Route::get('/orders', [DashboardOrderController::class, 'index'])->name('dashboard.orders.index');
    Route::get('/orders/{order}', [DashboardOrderController::class, 'show'])->name('dashboard.orders.show');

    Route::get('/subscriptions', [DashboardSubscriptionController::class, 'index'])->name('dashboard.subscriptions.index');
    Route::post('/subscriptions/{subscription}/cancel', [DashboardSubscriptionController::class, 'cancel'])
        ->name('dashboard.subscriptions.cancel');

    Route::get('/access', [DashboardEntitlementController::class, 'index'])->name('dashboard.access.index');

    Route::get('/profile', [DashboardProfileController::class, 'edit'])->name('dashboard.profile.edit');
    Route::put('/profile', [DashboardProfileController::class, 'update'])->name('dashboard.profile.update');
    Route::put('/password', [DashboardProfileController::class, 'updatePassword'])->name('dashboard.password.update');

    /*
    | Client Portal CRM — quotations, invoices, projects & support tickets
    */
    Route::prefix('crm')->name('dashboard.crm.')->group(function (): void {
        Route::get('/quotations', [CrmPortalController::class, 'quotations'])->name('quotations.index');
        Route::get('/quotations/{quotation}', [CrmPortalController::class, 'showQuotation'])->name('quotations.show');
        Route::post('/quotations/{quotation}/respond', [CrmPortalController::class, 'respondQuotation'])->name('quotations.respond');
        Route::get('/invoices', [CrmPortalController::class, 'invoices'])->name('invoices.index');
        Route::get('/invoices/{invoice}', [CrmPortalController::class, 'showInvoice'])->name('invoices.show');
        Route::get('/projects', [CrmPortalController::class, 'projects'])->name('projects.index');
        Route::get('/tickets', [CrmPortalController::class, 'tickets'])->name('tickets.index');
        Route::post('/tickets', [CrmPortalController::class, 'storeTicket'])->name('tickets.store');
        Route::get('/tickets/{ticket}', [CrmPortalController::class, 'showTicket'])->name('tickets.show');
        Route::post('/tickets/{ticket}/reply', [CrmPortalController::class, 'replyTicket'])->name('tickets.reply');
        Route::post('/tickets/{ticket}/close', [CrmPortalController::class, 'closeTicket'])->name('tickets.close');
    });

    /*
    | Client Portal Drive — shared files, project deliverables & uploads
    */
    Route::prefix('drive')->name('dashboard.drive.')->group(function (): void {
        Route::get('/', [DrivePortalController::class, 'index'])->name('index');
        Route::get('/folders/{folder}', [DrivePortalController::class, 'index'])->name('folder');
        Route::get('/items/{item}/download', [DrivePortalController::class, 'download'])->name('download');
        Route::post('/folders/{folder}/upload', [DrivePortalController::class, 'upload'])->name('upload');
        Route::post('/items/{item}/comments', [DrivePortalController::class, 'comment'])->name('comment');
    });
});

/*
|--------------------------------------------------------------------------
| Shop — browse the product catalog and check out a cart
|--------------------------------------------------------------------------
|
| Registered before the root-level {product} catch-all below so "/shop"
| is never swallowed by a product slug.
|
*/
Route::get('/shop', [ShopController::class, 'index'])->name('shop.index');
Route::get('/shop/category/{category:slug}', [ShopController::class, 'category'])->name('shop.category');
Route::get('/shop/cart', [ShopCartController::class, 'index'])->name('shop.cart.index');
Route::post('/shop/cart', [ShopCartController::class, 'store'])->name('shop.cart.store');
Route::delete('/shop/cart', [ShopCartController::class, 'destroy'])->name('shop.cart.destroy');
Route::get('/shop/checkout', [ShopCheckoutController::class, 'show'])->name('shop.checkout.show');
Route::post('/shop/checkout', [ShopCheckoutController::class, 'store'])->name('shop.checkout.store');
Route::get('/shop/orders/{order:reference}/pay', [ShopCheckoutController::class, 'pay'])
    ->name('shop.pay');
Route::match(['get', 'post'], '/shop/orders/{order:reference}', [ShopCheckoutController::class, 'result'])
    ->name('shop.result');
Route::get('/shop/{product:slug}', [ShopController::class, 'show'])->name('shop.show');

Route::prefix('admin')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('admin.login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:6,1')->name('admin.login.attempt');

    Route::middleware('admin')->group(function (): void {
        Route::post('/logout', [LoginController::class, 'destroy'])->name('admin.logout');

        Route::get('/', [DashboardController::class, 'index'])
            ->middleware('can:dashboard.view')
            ->name('admin.dashboard');

        Route::get('traffic', [AdminTrafficController::class, 'index'])
            ->middleware('can:dashboard.view')
            ->name('admin.traffic.index');

        Route::get('reports', [AdminReportController::class, 'index'])
            ->middleware('can:dashboard.view')
            ->name('admin.reports.index');
        Route::get('reports/export', [AdminReportController::class, 'export'])
            ->middleware('can:dashboard.view')
            ->name('admin.reports.export');

        Route::resource('services', AdminServiceController::class, ['as' => 'admin'])
            ->except('show')->middleware('can:services.manage');
        Route::resource('projects', AdminProjectController::class, ['as' => 'admin'])
            ->except('show')->middleware('can:projects.manage');
        Route::resource('showcase-projects', AdminShowcaseProjectController::class, ['as' => 'admin'])
            ->except('show')->middleware('can:showcase.manage');
        Route::resource('posts', AdminPostController::class, ['as' => 'admin'])
            ->except('show')->middleware('can:posts.manage');
        Route::resource('testimonials', AdminTestimonialController::class, ['as' => 'admin'])
            ->except('show')->middleware('can:testimonials.manage');

        /*
        | Client/user management — the accounts behind the client dashboard
        */
        Route::resource('users', AdminUserController::class, ['as' => 'admin'])
            ->middleware('can:users.manage');

        Route::get('messages', [MessageController::class, 'index'])->middleware('can:messages.manage')->name('admin.messages.index');
        Route::get('messages/{message}', [MessageController::class, 'show'])->middleware('can:messages.manage')->name('admin.messages.show');
        Route::delete('messages/{message}', [MessageController::class, 'destroy'])->middleware('can:messages.manage')->name('admin.messages.destroy');

        /*
        | Dynamic form builder + submissions inbox
        */
        Route::resource('forms', AdminFormController::class, ['as' => 'admin'])
            ->except('show')->middleware('can:forms.manage');
        Route::post('forms/{form}/duplicate', [AdminFormController::class, 'duplicate'])->middleware('can:forms.manage')->name('admin.forms.duplicate');
        Route::put('forms/{form}/builder', [AdminFormFieldController::class, 'sync'])->middleware('can:forms.manage')->name('admin.forms.builder.sync');
        Route::post('forms/{form}/fields', [AdminFormFieldController::class, 'store'])->middleware('can:forms.manage')->name('admin.forms.fields.store');
        Route::put('forms/{form}/fields/{field}', [AdminFormFieldController::class, 'update'])->middleware('can:forms.manage')->name('admin.forms.fields.update');
        Route::delete('forms/{form}/fields/{field}', [AdminFormFieldController::class, 'destroy'])->middleware('can:forms.manage')->name('admin.forms.fields.destroy');
        Route::get('submissions', [AdminFormSubmissionController::class, 'index'])->middleware('can:submissions.manage')->name('admin.submissions.index');
        Route::get('submissions/export', [AdminFormSubmissionController::class, 'export'])->middleware('can:submissions.manage')->name('admin.submissions.export');
        Route::get('submissions/{submission}', [AdminFormSubmissionController::class, 'show'])->middleware('can:submissions.manage')->name('admin.submissions.show');
        Route::patch('submissions/{submission}/status', [AdminFormSubmissionController::class, 'status'])->middleware('can:submissions.manage')->name('admin.submissions.status');
        Route::delete('submissions/{submission}', [AdminFormSubmissionController::class, 'destroy'])->middleware('can:submissions.manage')->name('admin.submissions.destroy');

        Route::get('business', [BusinessSettingsController::class, 'edit'])->middleware('can:business.manage')->name('admin.business.edit');
        Route::put('business', [BusinessSettingsController::class, 'update'])->middleware('can:business.manage')->name('admin.business.update');

        /*
        | Navigation management — menus, items and their order
        */
        Route::get('navigation', [NavigationController::class, 'index'])->middleware('can:navigation.manage')->name('admin.navigation.index');
        Route::post('navigation', [NavigationController::class, 'store'])->middleware('can:navigation.manage')->name('admin.navigation.store');
        Route::get('navigation/{menu}/edit', [NavigationController::class, 'edit'])->middleware('can:navigation.manage')->name('admin.navigation.edit');
        Route::put('navigation/{menu}', [NavigationController::class, 'update'])->middleware('can:navigation.manage')->name('admin.navigation.update');
        Route::delete('navigation/{menu}', [NavigationController::class, 'destroy'])->middleware('can:navigation.manage')->name('admin.navigation.destroy');
        Route::post('navigation/{menu}/items', [MenuItemController::class, 'store'])->middleware('can:navigation.manage')->name('admin.navigation.items.store');
        Route::put('navigation/{menu}/items/{item}', [MenuItemController::class, 'update'])->middleware('can:navigation.manage')->name('admin.navigation.items.update');
        Route::delete('navigation/{menu}/items/{item}', [MenuItemController::class, 'destroy'])->middleware('can:navigation.manage')->name('admin.navigation.items.destroy');

        /*
        | Templates and reusable components
        */
        Route::get('templates', [AdminTemplateController::class, 'index'])->middleware('can:templates.manage')->name('admin.templates.index');
        Route::post('templates/components', [AdminTemplateController::class, 'storeComponent'])->middleware('can:templates.manage')->name('admin.templates.components.store');
        Route::delete('templates/components/{component}', [AdminTemplateController::class, 'destroyComponent'])->middleware('can:templates.manage')->name('admin.templates.components.destroy');
        Route::post('templates/pages', [AdminTemplateController::class, 'storePageTemplate'])->middleware('can:templates.manage')->name('admin.templates.pages.store');
        Route::delete('templates/pages/{template}', [AdminTemplateController::class, 'destroyPageTemplate'])->middleware('can:templates.manage')->name('admin.templates.pages.destroy');

        // Read by the builder canvas, so it follows the page permission.
        Route::get('templates/components', [AdminTemplateController::class, 'components'])->middleware('can:pages.manage')->name('admin.templates.components');
        Route::post('templates/components/{component}/insert', [AdminTemplateController::class, 'insert'])->middleware('can:pages.manage')->name('admin.templates.components.insert');

        Route::get('media', [AdminMediaController::class, 'index'])->middleware('can:media.manage')->name('admin.media.index');
        Route::get('media/library', [AdminMediaController::class, 'library'])->middleware('can:media.manage')->name('admin.media.library');
        Route::post('media', [AdminMediaController::class, 'store'])->middleware('can:media.manage')->name('admin.media.store');
        Route::put('media/{media}', [AdminMediaController::class, 'update'])->middleware('can:media.manage')->name('admin.media.update');
        Route::delete('media/{media}', [AdminMediaController::class, 'destroy'])->middleware('can:media.manage')->name('admin.media.destroy');

        /*
        | Design system — themes, tokens, fonts and surfaces
        */
        Route::get('design', [AdminDesignController::class, 'index'])->middleware('can:design.manage')->name('admin.design.index');
        Route::post('design', [AdminDesignController::class, 'store'])->middleware('can:design.manage')->name('admin.design.store');
        Route::get('design/{theme}/edit', [AdminDesignController::class, 'edit'])->middleware('can:design.manage')->name('admin.design.edit');
        Route::put('design/{theme}', [AdminDesignController::class, 'update'])->middleware('can:design.manage')->name('admin.design.update');
        Route::delete('design/{theme}', [AdminDesignController::class, 'destroy'])->middleware('can:design.manage')->name('admin.design.destroy');
        Route::post('design/{theme}/activate', [AdminDesignController::class, 'activate'])->middleware('can:design.manage')->name('admin.design.activate');

        /*
        | Collections — content types an author defines
        */
        Route::get('collections', [AdminCollectionController::class, 'index'])->middleware('can:collections.manage')->name('admin.collections.index');
        Route::post('collections', [AdminCollectionController::class, 'store'])->middleware('can:collections.manage')->name('admin.collections.store');
        Route::put('collections/{type}', [AdminCollectionController::class, 'update'])->middleware('can:collections.manage')->name('admin.collections.update');
        Route::delete('collections/{type}', [AdminCollectionController::class, 'destroy'])->middleware('can:collections.manage')->name('admin.collections.destroy');
        Route::post('collections/{type}/fields', [AdminCollectionController::class, 'storeField'])->middleware('can:collections.manage')->name('admin.collections.fields.store');
        Route::put('collections/{type}/fields/{field}', [AdminCollectionController::class, 'updateField'])->middleware('can:collections.manage')->name('admin.collections.fields.update');
        Route::delete('collections/{type}/fields/{field}', [AdminCollectionController::class, 'destroyField'])->middleware('can:collections.manage')->name('admin.collections.fields.destroy');
        Route::get('collections/{type}/records', [AdminCollectionController::class, 'records'])->middleware('can:collections.manage')->name('admin.collections.records');
        Route::post('collections/{type}/records', [AdminCollectionController::class, 'storeRecord'])->middleware('can:collections.manage')->name('admin.collections.records.store');
        Route::put('collections/{type}/records/{record}', [AdminCollectionController::class, 'updateRecord'])->middleware('can:collections.manage')->name('admin.collections.records.update');
        Route::delete('collections/{type}/records/{record}', [AdminCollectionController::class, 'destroyRecord'])->middleware('can:collections.manage')->name('admin.collections.records.destroy');

        /*
        | Languages and translations
        */
        Route::get('locales', [AdminLocaleController::class, 'index'])->middleware('can:locales.manage')->name('admin.locales.index');
        Route::post('locales', [AdminLocaleController::class, 'store'])->middleware('can:locales.manage')->name('admin.locales.store');
        Route::post('locales/{locale}/activate', [AdminLocaleController::class, 'activate'])->middleware('can:locales.manage')->name('admin.locales.activate');
        Route::delete('locales/{locale}', [AdminLocaleController::class, 'destroy'])->middleware('can:locales.manage')->name('admin.locales.destroy');
        Route::get('locales/{type}/{id}/{locale}', [AdminTranslationController::class, 'edit'])->middleware('can:locales.manage')->name('admin.locales.edit');
        Route::put('locales/{type}/{id}/{locale}', [AdminTranslationController::class, 'update'])->middleware('can:locales.manage')->name('admin.locales.translations.update');

        /*
        | Search metadata and redirect management
        */
        Route::get('seo/{type}/{id}/edit', [AdminSeoController::class, 'edit'])->middleware('can:seo.manage')->name('admin.seo.edit');
        Route::put('seo/{type}/{id}', [AdminSeoController::class, 'update'])->middleware('can:seo.manage')->name('admin.seo.update');
        Route::get('seo/redirects', [AdminRedirectController::class, 'index'])->middleware('can:seo.manage')->name('admin.seo.redirects');
        Route::post('seo/redirects', [AdminRedirectController::class, 'store'])->middleware('can:seo.manage')->name('admin.seo.redirects.store');
        Route::delete('seo/redirects/{redirect}', [AdminRedirectController::class, 'destroy'])->middleware('can:seo.manage')->name('admin.seo.redirects.destroy');

        /*
        | Platform administration — health, flags and maintenance
        */
        Route::get('system', [AdminSystemController::class, 'index'])->middleware('can:system.manage')->name('admin.system.index');
        Route::put('system/maintenance', [AdminSystemController::class, 'maintenance'])->middleware('can:system.manage')->name('admin.system.maintenance');
        Route::get('system/flags', [AdminFeatureFlagController::class, 'index'])->middleware('can:system.manage')->name('admin.system.flags');
        Route::post('system/flags', [AdminFeatureFlagController::class, 'store'])->middleware('can:system.manage')->name('admin.system.flags.store');
        Route::put('system/flags/{flag}', [AdminFeatureFlagController::class, 'update'])->middleware('can:system.manage')->name('admin.system.flags.update');
        Route::delete('system/flags/{flag}', [AdminFeatureFlagController::class, 'destroy'])->middleware('can:system.manage')->name('admin.system.flags.destroy');

        /*
        | Roles, permissions and the audit trail
        */
        Route::get('roles', [RoleController::class, 'index'])->middleware('can:roles.manage')->name('admin.roles.index');
        Route::post('roles', [RoleController::class, 'store'])->middleware('can:roles.manage')->name('admin.roles.store');
        Route::get('roles/{role}/edit', [RoleController::class, 'edit'])->middleware('can:roles.manage')->name('admin.roles.edit');
        Route::put('roles/{role}', [RoleController::class, 'update'])->middleware('can:roles.manage')->name('admin.roles.update');
        Route::delete('roles/{role}', [RoleController::class, 'destroy'])->middleware('can:roles.manage')->name('admin.roles.destroy');
        Route::get('activity', [ActivityLogController::class, 'index'])->middleware('can:activity.view')->name('admin.activity.index');

        /*
        | The administrator's own account — details, password, and deletion
        */
        Route::get('profile', [AdminProfileController::class, 'edit'])->name('admin.profile.edit');
        Route::put('profile', [AdminProfileController::class, 'update'])->name('admin.profile.update');
        Route::put('profile/password', [AdminProfileController::class, 'updatePassword'])->name('admin.password.update');
        Route::delete('profile', [AdminProfileController::class, 'destroy'])->name('admin.profile.destroy');

        /*
        | Visual page builder
        */
        Route::resource('pages', AdminPageController::class, ['as' => 'admin'])
            ->except('show')->middleware('can:pages.manage');
        Route::post('pages/reorder', [AdminPageController::class, 'reorder'])->middleware('can:pages.manage')->name('admin.pages.reorder');
        Route::post('pages/{page}/duplicate', [AdminPageController::class, 'duplicate'])->middleware('can:pages.manage')->name('admin.pages.duplicate');
        Route::get('pages/{page}/design', [AdminPageDesignController::class, 'edit'])->middleware('can:design.manage')->name('admin.pages.design');
        Route::put('pages/{page}/design', [AdminPageDesignController::class, 'update'])->middleware('can:design.manage')->name('admin.pages.design.update');
        Route::get('pages/{page}/revisions', [AdminPageController::class, 'revisions'])->middleware('can:pages.manage')->name('admin.pages.revisions');
        Route::get('pages/{page}/revisions/{revision}', [AdminPageController::class, 'diff'])->middleware('can:pages.manage')->name('admin.pages.diff');
        Route::post('pages/{page}/revisions/{revision}/restore', [AdminPageController::class, 'restore'])->middleware('can:pages.manage')->name('admin.pages.restore');
        Route::post('builder/preview', [AdminPageBuilderController::class, 'preview'])->middleware('can:pages.manage')->name('admin.builder.preview');
        Route::post('builder/widget-schema', [AdminPageBuilderController::class, 'widgetSchema'])->middleware('can:pages.manage')->name('admin.builder.widget-schema');
        Route::post('builder/upload', [AdminPageBuilderController::class, 'upload'])->middleware('can:pages.manage')->name('admin.builder.upload');

        /*
        | Digital products, plans, gateways, orders & subscriptions
        */
        Route::resource('products', AdminProductController::class, ['as' => 'admin'])
            ->except('show')->middleware('can:products.manage');
        Route::post('products/{product}/rotate', [AdminProductController::class, 'rotate'])->middleware('can:products.manage')->name('admin.products.rotate');
        Route::resource('categories', AdminCategoryController::class, ['as' => 'admin'])
            ->except('show')->middleware('can:categories.manage');
        Route::resource('plans', AdminPlanController::class, ['as' => 'admin'])
            ->except('show')->middleware('can:plans.manage');
        Route::get('gateways', [AdminGatewayController::class, 'index'])->middleware('can:gateways.manage')->name('admin.gateways.index');
        Route::get('gateways/{gateway}/edit', [AdminGatewayController::class, 'edit'])->middleware('can:gateways.manage')->name('admin.gateways.edit');
        Route::put('gateways/{gateway}', [AdminGatewayController::class, 'update'])->middleware('can:gateways.manage')->name('admin.gateways.update');
        Route::get('orders', [AdminOrderController::class, 'index'])->middleware('can:orders.view')->name('admin.orders.index');
        Route::get('orders/{order}', [AdminOrderController::class, 'show'])->middleware('can:orders.view')->name('admin.orders.show');
        Route::get('shop-orders', [AdminShopOrderController::class, 'index'])->middleware('can:orders.view')->name('admin.shop-orders.index');
        Route::get('shop-orders/{order}', [AdminShopOrderController::class, 'show'])->middleware('can:orders.view')->name('admin.shop-orders.show');
        Route::get('subscriptions', [AdminSubscriptionController::class, 'index'])->middleware('can:subscriptions.view')->name('admin.subscriptions.index');

        /*
        | Central Licensing Server — software products, licenses, releases & audit logs
        */
        Route::prefix('licensing')->name('admin.licensing.')->middleware('can:licensing.manage')->group(function (): void {
            Route::resource('products', AdminSoftwareProductController::class)->except('show');
            Route::resource('licenses', AdminLicenseController::class)->except(['edit', 'destroy']);
            Route::post('licenses/{license}/status', [AdminLicenseController::class, 'updateStatus'])->name('licenses.status');
            Route::post('licenses/{license}/domains/{domainBinding}/unbind', [AdminLicenseController::class, 'unbindDomain'])->name('licenses.unbind');
            Route::post('licenses/{license}/extend-support', [AdminLicenseController::class, 'extendSupport'])->name('licenses.extend-support');
            Route::post('licenses/{license}/reissue-salt', [AdminLicenseController::class, 'reissueSalt'])->name('licenses.reissue-salt');
            Route::resource('releases', AdminSoftwareReleaseController::class)->except('show');
            Route::get('releases/{release}/download', [AdminSoftwareReleaseController::class, 'download'])->name('releases.download');
            Route::post('releases/{release}/verify-integrity', [AdminSoftwareReleaseController::class, 'verifyIntegrity'])->name('releases.verify-integrity');
            Route::get('audit-logs', [AdminLicenseAuditLogController::class, 'index'])->name('audit-logs.index');
        });

        /*
        | CRM Suite — leads, contacts, companies, deals, pipeline, quotations, proposals, contracts, projects, support, invoices, documents, campaigns, reports & automation
        */
        Route::prefix('crm')->name('admin.crm.')->group(function (): void {
            Route::get('/', [CrmDashboardController::class, 'index'])
                ->middleware('can:crm.dashboard.view')
                ->name('dashboard');

            Route::get('reports', [CrmReportController::class, 'index'])
                ->middleware('can:crm.dashboard.view')
                ->name('reports.index');
            Route::get('reports/export', [CrmReportController::class, 'export'])
                ->middleware('can:crm.dashboard.view')
                ->name('reports.export');

            Route::get('leads/export', [CrmLeadController::class, 'export'])
                ->middleware('can:crm.leads.manage')
                ->name('leads.export');
            Route::post('leads/bulk', [CrmLeadController::class, 'bulk'])
                ->middleware('can:crm.leads.manage')
                ->name('leads.bulk');
            Route::post('leads/{lead}/convert', [CrmLeadController::class, 'convert'])
                ->middleware('can:crm.leads.manage')
                ->name('leads.convert');
            Route::resource('leads', CrmLeadController::class)
                ->middleware('can:crm.leads.manage');

            Route::resource('companies', CrmCompanyController::class)
                ->middleware('can:crm.contacts.manage');
            Route::resource('contacts', CrmContactController::class)
                ->middleware('can:crm.contacts.manage');

            Route::get('deals/pipeline', [CrmDealController::class, 'pipeline'])
                ->middleware('can:crm.deals.manage')
                ->name('deals.pipeline');
            Route::post('deals/bulk', [CrmDealController::class, 'bulk'])
                ->middleware('can:crm.deals.manage')
                ->name('deals.bulk');
            Route::patch('deals/{deal}/stage', [CrmDealController::class, 'updateStage'])
                ->middleware('can:crm.deals.manage')
                ->name('deals.stage');
            Route::resource('deals', CrmDealController::class)
                ->middleware('can:crm.deals.manage');

            Route::get('activities', [CrmActivityController::class, 'index'])
                ->middleware('can:crm.activities.manage')
                ->name('activities.index');
            Route::post('activities', [CrmActivityController::class, 'store'])
                ->middleware('can:crm.activities.manage')
                ->name('activities.store');
            Route::post('activities/{activity}/complete', [CrmActivityController::class, 'complete'])
                ->middleware('can:crm.activities.manage')
                ->name('activities.complete');
            Route::delete('activities/{activity}', [CrmActivityController::class, 'destroy'])
                ->middleware('can:crm.activities.manage')
                ->name('activities.destroy');

            Route::get('calendar', [CrmCalendarController::class, 'index'])
                ->middleware('can:crm.activities.manage')
                ->name('calendar.index');

            Route::get('communications', [CrmCommunicationController::class, 'index'])
                ->middleware('can:crm.activities.manage')
                ->name('communications.index');
            Route::post('communications', [CrmCommunicationController::class, 'store'])
                ->middleware('can:crm.activities.manage')
                ->name('communications.store');
            Route::get('email-templates', [CrmEmailTemplateController::class, 'index'])
                ->middleware('can:crm.activities.manage')
                ->name('email-templates.index');
            Route::post('email-templates', [CrmEmailTemplateController::class, 'store'])
                ->middleware('can:crm.activities.manage')
                ->name('email-templates.store');
            Route::delete('email-templates/{template}', [CrmEmailTemplateController::class, 'destroy'])
                ->middleware('can:crm.activities.manage')
                ->name('email-templates.destroy');

            Route::post('quotations/{quotation}/convert-to-invoice', [CrmQuotationController::class, 'convertToInvoice'])
                ->middleware('can:crm.sales_docs.manage')
                ->name('quotations.convert-to-invoice');
            Route::resource('quotations', CrmQuotationController::class)
                ->middleware('can:crm.sales_docs.manage');

            Route::post('proposals/{proposal}/convert-to-project', [CrmProposalController::class, 'convertToProject'])
                ->middleware('can:crm.sales_docs.manage')
                ->name('proposals.convert-to-project');
            Route::resource('proposals', CrmProposalController::class)
                ->middleware('can:crm.sales_docs.manage');

            Route::resource('contracts', CrmContractController::class)
                ->middleware('can:crm.sales_docs.manage');

            Route::post('projects/{project}/tasks', [CrmProjectController::class, 'storeTask'])
                ->middleware('can:crm.projects.manage')
                ->name('projects.tasks.store');
            Route::patch('projects/{project}/tasks/{task}/status', [CrmProjectController::class, 'updateTaskStatus'])
                ->middleware('can:crm.projects.manage')
                ->name('projects.tasks.status');
            Route::post('projects/{project}/milestones', [CrmProjectController::class, 'storeMilestone'])
                ->middleware('can:crm.projects.manage')
                ->name('projects.milestones.store');
            Route::patch('projects/{project}/milestones/{milestone}/status', [CrmProjectController::class, 'updateMilestoneStatus'])
                ->middleware('can:crm.projects.manage')
                ->name('projects.milestones.status');
            Route::resource('projects', CrmProjectController::class)
                ->middleware('can:crm.projects.manage');

            Route::post('tickets/{ticket}/reply', [CrmTicketController::class, 'reply'])
                ->middleware('can:crm.tickets.manage')
                ->name('tickets.reply');
            Route::resource('tickets', CrmTicketController::class)
                ->except(['edit'])
                ->middleware('can:crm.tickets.manage');

            Route::post('invoices/{invoice}/payments', [CrmInvoiceController::class, 'recordPayment'])
                ->middleware('can:crm.invoices.manage')
                ->name('invoices.payments.store');
            Route::resource('invoices', CrmInvoiceController::class)
                ->middleware('can:crm.invoices.manage');

            Route::get('documents', [CrmDocumentController::class, 'index'])
                ->middleware('can:crm.documents.manage')
                ->name('documents.index');
            Route::post('documents', [CrmDocumentController::class, 'store'])
                ->middleware('can:crm.documents.manage')
                ->name('documents.store');
            Route::get('documents/{document}/download', [CrmDocumentController::class, 'download'])
                ->middleware('can:crm.documents.manage')
                ->name('documents.download');
            Route::delete('documents/{document}', [CrmDocumentController::class, 'destroy'])
                ->middleware('can:crm.documents.manage')
                ->name('documents.destroy');

            Route::resource('campaigns', CrmCampaignController::class)
                ->except(['show'])
                ->middleware('can:crm.marketing.manage');

            Route::get('automation', [CrmAutomationController::class, 'index'])
                ->middleware('can:crm.marketing.manage')
                ->name('automation.index');
            Route::post('automation/{rule}/toggle', [CrmAutomationController::class, 'toggle'])
                ->middleware('can:crm.marketing.manage')
                ->name('automation.toggle');
            Route::post('automation/assignment-rules', [CrmAutomationController::class, 'storeAssignmentRule'])
                ->middleware('can:crm.marketing.manage')
                ->name('automation.assignment.store');
            Route::post('automation/assignment-rules/{assignmentRule}/toggle', [CrmAutomationController::class, 'toggleAssignmentRule'])
                ->middleware('can:crm.marketing.manage')
                ->name('automation.assignment.toggle');
            Route::post('automation/sla-policies', [CrmAutomationController::class, 'storeSlaPolicy'])
                ->middleware('can:crm.marketing.manage')
                ->name('automation.sla.store');

            Route::get('search', [CrmSearchController::class, 'index'])
                ->name('search');
            Route::post('enrich', [CrmEnrichmentController::class, 'enrich'])
                ->middleware('can:crm.leads.manage')
                ->name('enrich');

            Route::post('notes', [CrmNoteController::class, 'store'])
                ->name('notes.store');
            Route::post('notes/{note}/pin', [CrmNoteController::class, 'togglePin'])
                ->name('notes.pin');
            Route::delete('notes/{note}', [CrmNoteController::class, 'destroy'])
                ->name('notes.destroy');

            Route::get('import', [CrmImportController::class, 'index'])
                ->middleware('can:crm.leads.manage')
                ->name('import.index');
            Route::post('import', [CrmImportController::class, 'store'])
                ->middleware('can:crm.leads.manage')
                ->name('import.store');

            Route::get('booking-pages', [CrmBookingPageController::class, 'index'])
                ->middleware('can:crm.activities.manage')
                ->name('booking-pages.index');
            Route::post('booking-pages', [CrmBookingPageController::class, 'store'])
                ->middleware('can:crm.activities.manage')
                ->name('booking-pages.store');
            Route::post('booking-pages/{bookingPage}/toggle', [CrmBookingPageController::class, 'toggle'])
                ->middleware('can:crm.activities.manage')
                ->name('booking-pages.toggle');
            Route::delete('booking-pages/{bookingPage}', [CrmBookingPageController::class, 'destroy'])
                ->middleware('can:crm.activities.manage')
                ->name('booking-pages.destroy');

            Route::prefix('notifications')->middleware('can:crm.dashboard.view')->group(function (): void {
                Route::get('/', [CrmNotificationController::class, 'index'])
                    ->name('notifications.index');
                Route::post('/{notification}/read', [CrmNotificationController::class, 'markRead'])
                    ->name('notifications.read');
                Route::post('/read-all', [CrmNotificationController::class, 'markAllRead'])
                    ->name('notifications.read-all');
            });
        });

        /*
        |----------------------------------------------------------------------
        | HelpDesk Suite (Frappe Helpdesk)
        |----------------------------------------------------------------------
        */
        Route::prefix('helpdesk')->name('admin.helpdesk.')->group(function (): void {
            Route::get('/', [HelpDeskDashboardController::class, 'index'])
                ->middleware('can:helpdesk.dashboard.view')
                ->name('dashboard');

            Route::middleware('can:helpdesk.tickets.manage')->group(function (): void {
                Route::get('tickets', [HelpDeskTicketController::class, 'index'])->name('tickets.index');
                Route::get('tickets/create', [HelpDeskTicketController::class, 'create'])->name('tickets.create');
                Route::post('tickets', [HelpDeskTicketController::class, 'store'])->name('tickets.store');
                Route::post('tickets/bulk', [HelpDeskTicketController::class, 'bulkAction'])->name('tickets.bulk');
                Route::post('tickets/views', [HelpDeskTicketController::class, 'saveView'])->name('tickets.views.store');
                Route::get('tickets/{ticket}', [HelpDeskTicketController::class, 'show'])->name('tickets.show');
                Route::put('tickets/{ticket}', [HelpDeskTicketController::class, 'update'])->name('tickets.update');
                Route::delete('tickets/{ticket}', [HelpDeskTicketController::class, 'destroy'])->name('tickets.destroy');
                Route::post('tickets/{ticket}/reply', [HelpDeskTicketController::class, 'reply'])->name('tickets.reply');
                Route::post('tickets/{ticket}/replies/{reply}/pin', [HelpDeskTicketController::class, 'togglePinReply'])->name('tickets.replies.pin');
                Route::post('tickets/{ticket}/replies/{reply}/react', [HelpDeskTicketController::class, 'toggleReaction'])->name('tickets.replies.react');
                Route::post('tickets/{ticket}/merge', [HelpDeskTicketController::class, 'merge'])->name('tickets.merge');
                Route::post('tickets/{ticket}/replies/{reply}/split', [HelpDeskTicketController::class, 'split'])->name('tickets.split');

                Route::get('teams', [HelpDeskTeamController::class, 'index'])->name('teams.index');
                Route::post('teams', [HelpDeskTeamController::class, 'store'])->name('teams.store');
                Route::post('teams/{team}/members', [HelpDeskTeamController::class, 'syncMembers'])->name('teams.members');
                Route::delete('teams/{team}', [HelpDeskTeamController::class, 'destroy'])->name('teams.destroy');
                Route::post('agents/{user}/availability', [HelpDeskTeamController::class, 'updateAvailability'])->name('agents.availability');
            });

            Route::prefix('kb')->name('kb.')->middleware('can:helpdesk.kb.manage')->group(function (): void {
                Route::get('/', [HelpDeskKnowledgeBaseController::class, 'index'])->name('index');
                Route::get('articles/create', [HelpDeskKnowledgeBaseController::class, 'createArticle'])->name('articles.create');
                Route::post('articles', [HelpDeskKnowledgeBaseController::class, 'storeArticle'])->name('articles.store');
                Route::get('articles/{article}/edit', [HelpDeskKnowledgeBaseController::class, 'editArticle'])->name('articles.edit');
                Route::put('articles/{article}', [HelpDeskKnowledgeBaseController::class, 'updateArticle'])->name('articles.update');
                Route::delete('articles/{article}', [HelpDeskKnowledgeBaseController::class, 'destroyArticle'])->name('articles.destroy');
                Route::post('categories', [HelpDeskKnowledgeBaseController::class, 'storeCategory'])->name('categories.store');
                Route::delete('categories/{category}', [HelpDeskKnowledgeBaseController::class, 'destroyCategory'])->name('categories.destroy');
            });

            Route::middleware('can:helpdesk.settings.manage')->group(function (): void {
                Route::get('sla', [HelpDeskSlaController::class, 'index'])->name('sla.index');
                Route::post('sla/policies', [HelpDeskSlaController::class, 'storePolicy'])->name('sla.policies.store');
                Route::post('sla/policies/{policy}/toggle', [HelpDeskSlaController::class, 'togglePolicy'])->name('sla.policies.toggle');
                Route::post('sla/holiday-lists', [HelpDeskSlaController::class, 'storeHolidayList'])->name('sla.holiday-lists.store');
                Route::post('sla/holiday-lists/{holidayList}/holidays', [HelpDeskSlaController::class, 'storeHoliday'])->name('sla.holidays.store');
                Route::delete('sla/holidays/{holiday}', [HelpDeskSlaController::class, 'destroyHoliday'])->name('sla.holidays.destroy');

                Route::get('saved-replies', [HelpDeskSavedReplyController::class, 'index'])->name('saved-replies.index');
                Route::post('saved-replies', [HelpDeskSavedReplyController::class, 'store'])->name('saved-replies.store');
                Route::delete('saved-replies/{savedReply}', [HelpDeskSavedReplyController::class, 'destroy'])->name('saved-replies.destroy');

                Route::get('settings', [HelpDeskSettingsController::class, 'index'])->name('settings.index');
                Route::put('settings', [HelpDeskSettingsController::class, 'update'])->name('settings.update');
                Route::post('settings/types', [HelpDeskSettingsController::class, 'storeTicketType'])->name('settings.types.store');
                Route::post('settings/templates', [HelpDeskSettingsController::class, 'storeTemplate'])->name('settings.templates.store');
            });
        });

        /*
        |----------------------------------------------------------------------
        | ERP Suite (Frappe ERPNext)
        |----------------------------------------------------------------------
        */
        Route::prefix('erp')->name('admin.erp.')->group(function (): void {
            Route::get('/', [ErpDashboardController::class, 'index'])
                ->middleware('can:erp.dashboard.view')
                ->name('dashboard');
            Route::get('reports', [ErpDashboardController::class, 'reports'])
                ->middleware('can:erp.dashboard.view')
                ->name('reports');

            Route::middleware('can:erp.setup.manage')->prefix('setup')->name('setup.')->group(function (): void {
                Route::get('/', [ErpSetupController::class, 'index'])->name('index');
                Route::post('companies', [ErpSetupController::class, 'storeCompany'])->name('companies.store');
                Route::post('fiscal-years', [ErpSetupController::class, 'storeFiscalYear'])->name('fiscal-years.store');
                Route::post('cost-centers', [ErpSetupController::class, 'storeCostCenter'])->name('cost-centers.store');
                Route::post('uoms', [ErpSetupController::class, 'storeUom'])->name('uoms.store');
                Route::post('tax-templates', [ErpSetupController::class, 'storeTaxTemplate'])->name('tax-templates.store');
            });

            Route::middleware('can:erp.accounting.manage')->prefix('accounting')->name('accounting.')->group(function (): void {
                Route::get('accounts', [ErpAccountController::class, 'chartOfAccounts'])->name('accounts.index');
                Route::post('accounts', [ErpAccountController::class, 'storeAccount'])->name('accounts.store');

                Route::get('journal-entries', [ErpAccountController::class, 'journalEntries'])->name('journal-entries.index');
                Route::post('journal-entries', [ErpAccountController::class, 'storeJournalEntry'])->name('journal-entries.store');
                Route::post('journal-entries/{journalEntry}/submit', [ErpAccountController::class, 'submitJournalEntry'])->name('journal-entries.submit');
                Route::post('journal-entries/{journalEntry}/cancel', [ErpAccountController::class, 'cancelJournalEntry'])->name('journal-entries.cancel');

                Route::get('payment-entries', [ErpAccountController::class, 'paymentEntries'])->name('payment-entries.index');
                Route::post('payment-entries', [ErpAccountController::class, 'storePaymentEntry'])->name('payment-entries.store');
                Route::post('payment-entries/{paymentEntry}/submit', [ErpAccountController::class, 'submitPaymentEntry'])->name('payment-entries.submit');
            });

            Route::middleware('can:erp.stock.manage')->prefix('stock')->name('stock.')->group(function (): void {
                Route::get('items', [ErpStockController::class, 'items'])->name('items.index');
                Route::post('items', [ErpStockController::class, 'storeItem'])->name('items.store');
                Route::get('warehouses', [ErpStockController::class, 'warehouses'])->name('warehouses.index');
                Route::post('warehouses', [ErpStockController::class, 'storeWarehouse'])->name('warehouses.store');
                Route::get('entries', [ErpStockController::class, 'stockEntries'])->name('entries.index');
                Route::post('entries', [ErpStockController::class, 'storeStockEntry'])->name('entries.store');
                Route::post('entries/{stockEntry}/submit', [ErpStockController::class, 'submitStockEntry'])->name('entries.submit');
            });

            Route::middleware('can:erp.buying.manage')->prefix('buying')->name('buying.')->group(function (): void {
                Route::get('suppliers', [ErpBuyingController::class, 'suppliers'])->name('suppliers.index');
                Route::post('suppliers', [ErpBuyingController::class, 'storeSupplier'])->name('suppliers.store');

                Route::get('purchase-orders', [ErpBuyingController::class, 'purchaseOrders'])->name('purchase-orders.index');
                Route::post('purchase-orders', [ErpBuyingController::class, 'storePurchaseOrder'])->name('purchase-orders.store');
                Route::post('purchase-orders/{purchaseOrder}/submit', [ErpBuyingController::class, 'submitPurchaseOrder'])->name('purchase-orders.submit');

                Route::get('purchase-receipts', [ErpBuyingController::class, 'purchaseReceipts'])->name('purchase-receipts.index');
                Route::post('purchase-receipts', [ErpBuyingController::class, 'storePurchaseReceipt'])->name('purchase-receipts.store');
                Route::post('purchase-receipts/{purchaseReceipt}/submit', [ErpBuyingController::class, 'submitPurchaseReceipt'])->name('purchase-receipts.submit');

                Route::get('purchase-invoices', [ErpBuyingController::class, 'purchaseInvoices'])->name('purchase-invoices.index');
                Route::post('purchase-invoices', [ErpBuyingController::class, 'storePurchaseInvoice'])->name('purchase-invoices.store');
                Route::post('purchase-invoices/{purchaseInvoice}/submit', [ErpBuyingController::class, 'submitPurchaseInvoice'])->name('purchase-invoices.submit');
            });

            Route::middleware('can:erp.selling.manage')->prefix('selling')->name('selling.')->group(function (): void {
                Route::get('customers', [ErpSellingController::class, 'customers'])->name('customers.index');
                Route::post('customers', [ErpSellingController::class, 'storeCustomer'])->name('customers.store');

                Route::get('sales-orders', [ErpSellingController::class, 'salesOrders'])->name('sales-orders.index');
                Route::post('sales-orders', [ErpSellingController::class, 'storeSalesOrder'])->name('sales-orders.store');
                Route::post('sales-orders/{salesOrder}/submit', [ErpSellingController::class, 'submitSalesOrder'])->name('sales-orders.submit');

                Route::get('delivery-notes', [ErpSellingController::class, 'deliveryNotes'])->name('delivery-notes.index');
                Route::post('delivery-notes', [ErpSellingController::class, 'storeDeliveryNote'])->name('delivery-notes.store');
                Route::post('delivery-notes/{deliveryNote}/submit', [ErpSellingController::class, 'submitDeliveryNote'])->name('delivery-notes.submit');

                Route::get('sales-invoices', [ErpSellingController::class, 'salesInvoices'])->name('sales-invoices.index');
                Route::post('sales-invoices', [ErpSellingController::class, 'storeSalesInvoice'])->name('sales-invoices.store');
                Route::post('sales-invoices/{salesInvoice}/submit', [ErpSellingController::class, 'submitSalesInvoice'])->name('sales-invoices.submit');
                Route::post('sales-invoices/{salesInvoice}/cancel', [ErpSellingController::class, 'cancelSalesInvoice'])->name('sales-invoices.cancel');
            });

            Route::middleware('can:erp.manufacturing.manage')->prefix('manufacturing')->name('manufacturing.')->group(function (): void {
                Route::get('boms', [ErpManufacturingController::class, 'boms'])->name('boms.index');
                Route::post('boms', [ErpManufacturingController::class, 'storeBom'])->name('boms.store');
                Route::get('work-orders', [ErpManufacturingController::class, 'workOrders'])->name('work-orders.index');
                Route::post('work-orders', [ErpManufacturingController::class, 'storeWorkOrder'])->name('work-orders.store');
                Route::post('work-orders/{workOrder}/complete', [ErpManufacturingController::class, 'completeWorkOrder'])->name('work-orders.complete');
            });

            Route::middleware('can:erp.assets.manage')->prefix('assets')->name('assets.')->group(function (): void {
                Route::get('/', [ErpAssetController::class, 'index'])->name('index');
                Route::post('/', [ErpAssetController::class, 'store'])->name('store');
                Route::post('{asset}/depreciate', [ErpAssetController::class, 'depreciate'])->name('depreciate');
            });
        });

        /*
        |--------------------------------------------------------------------------
        | Drive (File Storage, Sharing & Documents)
        |--------------------------------------------------------------------------
        */
        Route::middleware('can:drive.access')->prefix('drive')->name('admin.drive.')->group(function (): void {
            Route::get('/', [DriveController::class, 'index'])->name('index');
            Route::get('/shared', [DriveController::class, 'shared'])->name('shared');
            Route::get('/favourites', [DriveController::class, 'favourites'])->name('favourites');
            Route::get('/recents', [DriveController::class, 'recents'])->name('recents');
            Route::get('/trash', [DriveController::class, 'trash'])->name('trash');
            Route::get('/folders/{folder}', [DriveController::class, 'index'])->name('folder');

            Route::post('/upload', [DriveItemController::class, 'upload'])->name('upload');
            Route::post('/folders', [DriveItemController::class, 'createFolder'])->name('folders.store');
            Route::post('/links', [DriveItemController::class, 'createLink'])->name('links.store');
            Route::post('/documents', [DriveDocumentController::class, 'store'])->name('documents.store');
            Route::get('/documents/{item}/edit', [DriveDocumentController::class, 'edit'])->name('documents.edit');
            Route::patch('/documents/{item}', [DriveDocumentController::class, 'update'])->name('documents.update');
            Route::post('/documents/{item}/revisions/{revision}/restore', [DriveDocumentController::class, 'restore'])->name('documents.restore');
            Route::post('/documents/{item}/comments', [DriveDocumentController::class, 'storeComment'])->name('documents.comments.store');
            Route::post('/documents/{item}/comments/{comment}/resolve', [DriveDocumentController::class, 'toggleResolveComment'])->name('documents.comments.resolve');
            Route::post('/bulk/download', [DriveItemController::class, 'bulkDownload'])->name('bulk.download');
            Route::post('/bulk/trash', [DriveItemController::class, 'bulkTrash'])->name('bulk.trash');

            Route::patch('/items/{item}/rename', [DriveItemController::class, 'rename'])->name('items.rename');
            Route::patch('/items/{item}/move', [DriveItemController::class, 'move'])->name('items.move');
            Route::post('/items/{item}/favourite', [DriveItemController::class, 'toggleFavourite'])->name('items.favourite');
            Route::post('/items/{item}/trash', [DriveItemController::class, 'trash'])->name('items.trash');
            Route::post('/items/{item}/restore', [DriveItemController::class, 'restore'])->name('items.restore');
            Route::delete('/items/{item}', [DriveItemController::class, 'destroy'])->name('items.destroy');
            Route::get('/items/{item}/download', [DriveItemController::class, 'download'])->name('items.download');
            Route::get('/items/{item}/preview', [DriveItemController::class, 'preview'])->name('items.preview');

            Route::get('/items/{item}/share', [DriveShareController::class, 'show'])->name('share.show');
            Route::post('/items/{item}/share/permissions', [DriveShareController::class, 'storePermission'])->name('share.permissions.store');
            Route::delete('/items/{item}/share/permissions/{permission}', [DriveShareController::class, 'destroyPermission'])->name('share.permissions.destroy');
            Route::post('/items/{item}/share/links', [DriveShareController::class, 'storeLink'])->name('share.links.store');
            Route::delete('/items/{item}/share/links/{link}', [DriveShareController::class, 'destroyLink'])->name('share.links.destroy');

            Route::post('/items/{item}/crm', [DriveCrmLinkController::class, 'store'])->name('crm.store');
            Route::delete('/items/{item}/crm/{link}', [DriveCrmLinkController::class, 'destroy'])->name('crm.destroy');

            Route::prefix('teams')->name('teams.')->group(function (): void {
                Route::get('/', [DriveTeamController::class, 'index'])->name('index');
                Route::post('/', [DriveTeamController::class, 'store'])->middleware('can:drive.teams.manage')->name('store');
                Route::post('/{team}/members', [DriveTeamController::class, 'addMember'])->name('members.add');
                Route::delete('/{team}/members/{member}', [DriveTeamController::class, 'removeMember'])->name('members.remove');
                Route::patch('/{team}/quota', [DriveTeamController::class, 'updateQuota'])->middleware('can:drive.quotas.manage')->name('quota');
            });
        });
    });
});

Route::prefix('drive/s')->name('drive.public.')->group(function (): void {
    Route::get('/{token}', [DrivePublicShareController::class, 'show'])->name('show');
    Route::post('/{token}/unlock', [DrivePublicShareController::class, 'unlock'])->name('unlock');
    Route::get('/{token}/download/{child?}', [DrivePublicShareController::class, 'download'])->name('download');
});

/*
|--------------------------------------------------------------------------
| Public HelpDesk Knowledge Base & CSAT Feedback
|--------------------------------------------------------------------------
*/
Route::prefix('help')->name('help.')->group(function (): void {
    Route::get('/', [PublicKnowledgeBaseController::class, 'index'])->name('index');
    Route::get('/search', [PublicKnowledgeBaseController::class, 'searchJson'])->name('search');
    Route::get('/categories/{category:slug}', [PublicKnowledgeBaseController::class, 'category'])->name('category');
    Route::get('/articles/{article:slug}.md', [PublicKnowledgeBaseController::class, 'markdown'])->name('article.markdown');
    Route::get('/articles/{article:slug}', [PublicKnowledgeBaseController::class, 'article'])->name('article');
    Route::post('/articles/{article}/vote', [PublicKnowledgeBaseController::class, 'vote'])->name('article.vote');
    Route::get('/feedback/{token}', [PublicFeedbackController::class, 'show'])->name('feedback.show');
    Route::post('/feedback/{token}', [PublicFeedbackController::class, 'submit'])->name('feedback.submit');
});

/*
| The records of a collection. Registered last, just before the root-level
| {product} catch-all, so every named two-segment route above — /admin/…,
| /shop/…, /services/… — is matched first.
*/
Route::get('/{collection}/{record}', [PublicCollectionController::class, 'show'])
    ->where(['collection' => '[a-z0-9\-_]+', 'record' => '[a-z0-9\-_]+'])
    ->name('collections.show');

/*
|--------------------------------------------------------------------------
| Product checkout
|--------------------------------------------------------------------------
|
| Registered last: the root-level {product} binding must never shadow the
| static pages above.
|
*/
Route::get('/{product:slug}', [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('/{product:slug}', [CheckoutController::class, 'store'])->name('checkout.store');
Route::get('/{product:slug}/pay/{order:reference}', [CheckoutController::class, 'pay'])
    ->name('checkout.pay');
Route::match(['get', 'post'], '/{product:slug}/orders/{order:reference}', [CheckoutController::class, 'result'])
    ->name('checkout.result');
