<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\AnnouncementController as AdminAnnouncementController;
use App\Http\Controllers\Admin\AssetController;
use App\Http\Controllers\Admin\AssetRequestController as AdminAssetRequestController;
use App\Http\Controllers\Admin\AttendanceChangeRequestController as AdminAttendanceChangeRequestController;
use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\AwardController;
use App\Http\Controllers\Admin\BookingSettingsController;
use App\Http\Controllers\Admin\CareerController;
use App\Http\Controllers\Admin\CompanyDashboardController;
use App\Http\Controllers\Admin\CompanyPolicyAttachmentController;
use App\Http\Controllers\Admin\CompanyPolicyController as AdminCompanyPolicyController;
use App\Http\Controllers\Admin\CompanyProfileController;
use App\Http\Controllers\Admin\CompetencyController;
use App\Http\Controllers\Admin\ConsultationController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\DisciplinaryCaseController;
use App\Http\Controllers\Admin\DisciplinaryRecordAttachmentController;
use App\Http\Controllers\Admin\DisciplinaryRecordController as AdminDisciplinaryRecordController;
use App\Http\Controllers\Admin\DisciplinaryReviewController;
use App\Http\Controllers\Admin\DocumentController;
use App\Http\Controllers\Admin\DocumentTypeController;
use App\Http\Controllers\Admin\EmployeeChangeRequestController as AdminEmployeeChangeRequestController;
use App\Http\Controllers\Admin\EmployeeDocumentMarkController;
use App\Http\Controllers\Admin\EmployeeJobDescriptionController;
use App\Http\Controllers\Admin\EmployeeSalaryController;
use App\Http\Controllers\Admin\EmployeeShiftController;
use App\Http\Controllers\Admin\GalleryAlbumController;
use App\Http\Controllers\Admin\GalleryImageController;
use App\Http\Controllers\Admin\HrBreakdownController;
use App\Http\Controllers\Admin\HrCalendarController;
use App\Http\Controllers\Admin\HrDashboardController;
use App\Http\Controllers\Admin\InventoryDashboardController;
use App\Http\Controllers\Admin\IssuanceController;
use App\Http\Controllers\Admin\JobApplicationController;
use App\Http\Controllers\Admin\KpiController;
use App\Http\Controllers\Admin\KpiReviewController as AdminKpiReviewController;
use App\Http\Controllers\Admin\LearningMaterialAttachmentController as AdminLearningMaterialAttachmentController;
use App\Http\Controllers\Admin\LearningMaterialController as AdminLearningMaterialController;
use App\Http\Controllers\Admin\LeaveController;
use App\Http\Controllers\Admin\LeaveCreditController;
use App\Http\Controllers\Admin\LeaveMonetizationController as AdminLeaveMonetizationController;
use App\Http\Controllers\Admin\OvertimeRequestController as AdminOvertimeRequestController;
use App\Http\Controllers\Admin\PartnerLogoController;
use App\Http\Controllers\Admin\PerformanceEvaluationController as AdminPerformanceEvaluationController;
use App\Http\Controllers\Admin\PositionController;
use App\Http\Controllers\Admin\PostCategoryController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\PostImageController;
use App\Http\Controllers\Admin\RecruitmentDashboardController;
use App\Http\Controllers\Admin\SpotlightController as AdminSpotlightController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\TestimonialController;
use App\Http\Controllers\Admin\ToolUsageController as AdminToolUsageController;
use App\Http\Controllers\Admin\TrustController;
use App\Http\Controllers\Admin\TrustSectionController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WallOfFameController as AdminWallOfFameController;
use App\Http\Controllers\Admin\WorkShiftController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\ArticleChecklistController;
use App\Http\Controllers\AssetRequestApprovalController;
use App\Http\Controllers\AssetRequestCommentController;
use App\Http\Controllers\AssetRequestController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CareerController as PublicCareerController;
use App\Http\Controllers\CaseStudyController;
use App\Http\Controllers\CashAdvanceApprovalController;
use App\Http\Controllers\CashAdvanceController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\CompanyPolicyController;
use App\Http\Controllers\ConsultationController as PublicConsultationController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DecisionNotificationController;
use App\Http\Controllers\DisciplinaryRecordController;
use App\Http\Controllers\Employee\AttendanceChangeRequestController;
use App\Http\Controllers\Employee\EmployeeChangeRequestController;
use App\Http\Controllers\Employee\EmployeeChildController;
use App\Http\Controllers\Employee\EmployeeDocumentController;
use App\Http\Controllers\Employee\EmployeeEducationController;
use App\Http\Controllers\Employee\EmployeeEligibilityController;
use App\Http\Controllers\Employee\EmployeePdsController;
use App\Http\Controllers\Employee\EmployeeReferenceController;
use App\Http\Controllers\Employee\EmployeeSkillController;
use App\Http\Controllers\Employee\EmployeeTrainingCertificateController;
use App\Http\Controllers\Employee\EmployeeTrainingController;
use App\Http\Controllers\Employee\EmployeeVoluntaryWorkController;
use App\Http\Controllers\Employee\EmployeeWorkExperienceController;
use App\Http\Controllers\Employee\My201FileController;
use App\Http\Controllers\Employee\MyJobDescriptionFileController;
use App\Http\Controllers\FaqController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\HowItWorksController;
use App\Http\Controllers\IndustryStaffingController;
use App\Http\Controllers\KpiReviewController;
use App\Http\Controllers\LearningMaterialController;
use App\Http\Controllers\LeaveApprovalController;
use App\Http\Controllers\LeaveFormController;
use App\Http\Controllers\LeaveMonetizationController;
use App\Http\Controllers\LeaveMonetizationFormController;
use App\Http\Controllers\LeaveRequestController;
use App\Http\Controllers\LifeController;
use App\Http\Controllers\MyAssetsController;
use App\Http\Controllers\MyAttendanceReportController;
use App\Http\Controllers\MyTimeController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\OvertimeApprovalController;
use App\Http\Controllers\OvertimeRequestController;
use App\Http\Controllers\PerformanceEvaluationController;
use App\Http\Controllers\PricingController;
use App\Http\Controllers\ReadinessAssessmentController;
use App\Http\Controllers\RoleScorecardController;
use App\Http\Controllers\RoleStaffingController;
use App\Http\Controllers\SampleProfileController;
use App\Http\Controllers\SecurityController;
use App\Http\Controllers\ServicesController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SpotlightController;
use App\Http\Controllers\TeamDisciplinaryRecordController;
use App\Http\Controllers\TimeClockController;
use App\Http\Controllers\ToolUsageController;
use App\Http\Controllers\TradeShowController;
use App\Http\Controllers\WallOfFameController;
use Illuminate\Support\Facades\Route;

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

Route::redirect('/about-2', '/about', 301);

// Legacy self-service URLs → new /my/* paths (keep old bookmarks working).
Route::redirect('/my-time', '/my/time', 301);
Route::redirect('/my-time/report', '/my/time/report', 301);
Route::redirect('/leaves', '/my/leaves', 301);
Route::redirect('/my-assets', '/my/assets', 301);

Route::middleware('track.pageview')->group(function () {
    Route::get('/', HomeController::class)->name('home');
    Route::inertia('/about', 'public/About')->name('about');
    Route::get('/services', ServicesController::class)->name('services');
    // One component, three verticals -- the pages differ only in the content
    // held in config/industries.php.
    Route::get('/services/property-management-offshore-staffing', [IndustryStaffingController::class, 'propertyManagement'])->name('services.property-management');
    Route::get('/services/construction-offshore-staffing', [IndustryStaffingController::class, 'construction'])->name('services.construction');
    Route::get('/services/home-services-offshore-staffing', [IndustryStaffingController::class, 'homeServices'])->name('services.home-services');
    Route::get('/services/accounting-offshore-staffing', [IndustryStaffingController::class, 'accounting'])->name('services.accounting');

    // One page per position we staff. Same shape as the industry pages: a
    // shared component, with the content that makes each distinct in config.
    Route::get('/services/construction-estimator', [RoleStaffingController::class, 'constructionEstimator'])->name('roles.construction-estimator');
    Route::get('/services/project-coordinator', [RoleStaffingController::class, 'projectCoordinator'])->name('roles.project-coordinator');
    Route::get('/services/offshore-cad-drafting', [RoleStaffingController::class, 'cadDrafting'])->name('roles.offshore-cad-drafting');
    Route::get('/services/work-order-coordinator', [RoleStaffingController::class, 'workOrderCoordinator'])->name('roles.work-order-coordinator');
    Route::get('/services/offshore-bookkeeper', [RoleStaffingController::class, 'bookkeeper'])->name('roles.offshore-bookkeeper');
    Route::get('/services/senior-accountant', [RoleStaffingController::class, 'seniorAccountant'])->name('roles.senior-accountant');
    Route::get('/services/executive-assistant', [RoleStaffingController::class, 'executiveAssistant'])->name('roles.executive-assistant');
    Route::get('/how-it-works', HowItWorksController::class)->name('how-it-works');
    // Where the booth's QR code lands. The show is in config/events.php.
    Route::get('/ibs2027', [TradeShowController::class, 'show'])->name('trade-show');
    // Due diligence reading for a U.S. buyer: what protects their data, what
    // keeps the office running, and what we carry as the employer.
    Route::get('/security', SecurityController::class)->name('security');
    Route::get('/faq', FaqController::class)->name('faq');
    // What the cookie banner links to: every cookie the site sets, by category.
    Route::inertia('/cookie-policy', 'public/CookiePolicy')->name('cookie-policy');
    // Pricing has its own page as well as its half of the FAQ: somebody
    // searching for a cost is not asking a question, and the two pages answer
    // for different intents rather than repeating one another.
    Route::get('/pricing', PricingController::class)->name('pricing');
    // Published only once config/case-studies.php has a study in it; 404 until
    // then.
    Route::get('/case-studies', CaseStudyController::class)->name('case-studies');
    Route::get('/contact', ContactController::class)->name('contact');
    // Calendly-style booking of a consultation call. Every booking is also a
    // lead, assigned to the host who takes it.
    Route::get('/book', [BookingController::class, 'show'])->name('bookings.show');
    // Self-serve tools for a visitor who is evaluating rather than buying. Own
    // pages rather than panels on /contact: both are worth indexing, worth
    // linking to from an ad, and long enough to crowd the form out.
    Route::get('/offshore-readiness-assessment', ReadinessAssessmentController::class)->name('readiness-assessment');
    Route::inertia('/offshore-savings-calculator', 'public/SavingsCalculator')->name('savings-calculator');
    Route::get('/wall-of-fame', WallOfFameController::class)->name('wall-of-fame');
    Route::get('/spotlight', [SpotlightController::class, 'index'])->name('spotlight');
    // One spotlight's own address: the link that is shared, and the path its
    // views are counted under.
    Route::get('/spotlight/{spotlight:slug}', [SpotlightController::class, 'show'])->name('spotlight.show');
    Route::get('/life-at-corepath', [LifeController::class, 'index'])->name('life.index');
    Route::get('/life-at-corepath/{album:slug}', [LifeController::class, 'show'])->name('life.show');
    Route::get('/community-services', [CommunityController::class, 'index'])->name('community.index');
    Route::get('/community-services/{album:slug}', [CommunityController::class, 'show'])->name('community.show');
    Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
    Route::get('/blog/{post:slug}', [BlogController::class, 'show'])->name('blog.show');
    Route::get('/careers', [PublicCareerController::class, 'index'])->name('careers.index');
    Route::get('/careers/{jobPosting:slug}', [PublicCareerController::class, 'show'])->name('careers.show');
    Route::get('/careers/{jobPosting:slug}/apply', [PublicCareerController::class, 'apply'])->name('careers.apply.form');
});

Route::post('/careers/{jobPosting:slug}/apply', [JobApplicationController::class, 'store'])
    ->middleware('throttle:3,10')
    ->name('careers.apply');

// The public page stays /contact -- that is what visitors look for and what is
// indexed. Only the admin queue behind it is named for what it collects.
Route::post('/book', [BookingController::class, 'store'])
    ->middleware('throttle:5,10')
    ->name('bookings.store');
// The client's private page for one call, reached by the token in their email.
// Kept outside page-view tracking: the URL is their key and is never logged.
Route::get('/book/manage/{token}', [BookingController::class, 'manage'])
    ->middleware('throttle:30,1')
    ->name('bookings.manage');
Route::post('/book/manage/{token}/reschedule', [BookingController::class, 'reschedule'])
    ->middleware('throttle:5,10')
    ->name('bookings.reschedule');
Route::post('/book/manage/{token}/cancel', [BookingController::class, 'cancel'])
    ->middleware('throttle:5,10')
    ->name('bookings.cancel');

Route::post('/contact', [PublicConsultationController::class, 'store'])
    ->middleware('throttle:3,10')
    ->name('contact.store');

// The contact page's other two offers. Same pipeline, same throttle -- they
// are leads with a different first question, not a different kind of thing.
Route::post('/contact/role-scorecard', [RoleScorecardController::class, 'store'])
    ->middleware('throttle:3,10')
    ->name('role-scorecard.store');

Route::post('/contact/sample-profiles', [SampleProfileController::class, 'store'])
    ->middleware('throttle:3,10')
    ->name('sample-profiles.store');

// The staffing enquiry on an industry landing page. Same pipeline as every
// other form on the site -- a lead with a vertical already attached.
Route::post('/services/staffing-enquiry', [IndustryStaffingController::class, 'store'])
    ->middleware('throttle:3,10')
    ->name('industry-staffing.store');

// A meeting request from the trade show page, tagged with the show's name.
Route::post('/ibs2027/meet', [TradeShowController::class, 'store'])
    ->middleware('throttle:3,10')
    ->name('trade-show.store');

Route::post('/services/role-enquiry', [RoleStaffingController::class, 'store'])
    ->middleware('throttle:3,10')
    ->name('role-staffing.store');

// The checklist offered inside an article. Scoped to the post so the lead
// records which article earned it, and throttled like every other public form.
Route::post('/blog/{post:slug}/checklist', [ArticleChecklistController::class, 'store'])
    ->middleware('throttle:3,10')
    ->name('blog.checklist');

// What the self-serve tools are being used for. Answered as JSON rather than
// as an Inertia redirect: these fire while somebody is mid-question, and a
// page visit would throw away what they had entered. The allowance is
// generous because the calculator updates its run as the numbers change.
Route::post('/tools/usage', [ToolUsageController::class, 'store'])
    ->middleware('throttle:60,1')
    ->name('tools.usage.store');

Route::post('/tools/usage/{toolUsage}/results', [ToolUsageController::class, 'emailResults'])
    ->middleware('throttle:3,10')
    ->name('tools.usage.results');

Route::middleware(['auth', 'verified'])->group(function () {
    // Staff onboarding (reachable before onboarding completes).
    Route::get('onboarding', [OnboardingController::class, 'show'])->name('onboarding.show');
    Route::put('onboarding/password', [OnboardingController::class, 'updatePassword'])->name('onboarding.password');
    Route::post('onboarding', [OnboardingController::class, 'store'])->name('onboarding.profile');

    Route::middleware('onboarded')->group(function () {
        Route::get('dashboard', DashboardController::class)->name('dashboard');

        // Self-service time clock.
        Route::get('time-clock/now', [TimeClockController::class, 'now'])->name('time-clock.now');
        Route::post('time-clock/punch-in', [TimeClockController::class, 'punchIn'])->name('time-clock.punch-in');
        Route::post('time-clock/break-start', [TimeClockController::class, 'startMealBreak'])->name('time-clock.break-start');
        Route::post('time-clock/break-end', [TimeClockController::class, 'endMealBreak'])->name('time-clock.break-end');
        Route::post('time-clock/rest-break/{restBreak}/start', [TimeClockController::class, 'startRestBreak'])->name('time-clock.rest-break.start');
        Route::post('time-clock/rest-break/{restBreak}/end', [TimeClockController::class, 'endRestBreak'])->name('time-clock.rest-break.end');
        Route::post('time-clock/punch-out', [TimeClockController::class, 'punchOut'])->name('time-clock.punch-out');

        // Personal time clock (available to every authenticated user, admins included).
        Route::get('my/time', MyTimeController::class)->name('my-time');

        // Attendance is read-only for the person it belongs to, so a wrong
        // punch is raised as a request an admin rules on.
        Route::post('my/attendance-requests', [AttendanceChangeRequestController::class, 'store'])->name('attendance-requests.store');
        Route::delete('my/attendance-requests/{attendanceChangeRequest}', [AttendanceChangeRequestController::class, 'destroy'])->name('attendance-requests.destroy');
        Route::get('my/time/report', MyAttendanceReportController::class)->name('my-time.report');

        // Self-service leave applications.
        Route::get('my/leaves', [LeaveRequestController::class, 'index'])->name('leaves.index');
        Route::post('my/leaves', [LeaveRequestController::class, 'store'])->name('leaves.store');
        Route::get('my/leaves/{leaveRequest}/form', LeaveFormController::class)->name('leaves.form');
        Route::delete('my/leaves/{leaveRequest}', [LeaveRequestController::class, 'destroy'])->name('leaves.destroy');
        // Leave a supervisor has been asked to decide. Their reports may not
        // share a workspace with them, and a supervisor is often not an admin,
        // so this sits beside their own leave rather than under /admin.
        Route::get('my/approvals', [LeaveApprovalController::class, 'index'])->name('leave-approvals.index');
        Route::post('my/approvals/{leaveRequest}/approve', [LeaveApprovalController::class, 'approve'])->name('leave-approvals.approve');
        Route::post('my/approvals/{leaveRequest}/reject', [LeaveApprovalController::class, 'reject'])->name('leave-approvals.reject');
        // Overtime. Filed either ahead of the hours or against a shift already
        // worked; routed to the same supervisor who decides the person's leave.
        Route::get('my/overtime', [OvertimeRequestController::class, 'index'])->name('overtime.index');
        Route::post('my/overtime', [OvertimeRequestController::class, 'store'])->name('overtime.store');
        Route::delete('my/overtime/{overtimeRequest}', [OvertimeRequestController::class, 'destroy'])->name('overtime.destroy');
        Route::get('my/overtime-approvals', [OvertimeApprovalController::class, 'index'])->name('overtime-approvals.index');
        Route::post('my/overtime-approvals/{overtimeRequest}/approve', [OvertimeApprovalController::class, 'approve'])->name('overtime-approvals.approve');
        Route::post('my/overtime-approvals/{overtimeRequest}/reject', [OvertimeApprovalController::class, 'reject'])->name('overtime-approvals.reject');

        // Cash advances. Staff ask here; the queue that answers them is gated
        // by config, not by admin -- see EnsureCashAdvanceApprover.
        Route::get('my/cash-advances', [CashAdvanceController::class, 'index'])->name('cash-advances.index');
        Route::post('my/cash-advances', [CashAdvanceController::class, 'store'])->name('cash-advances.store');
        Route::delete('my/cash-advances/{cashAdvance}', [CashAdvanceController::class, 'destroy'])->name('cash-advances.destroy');

        Route::middleware('cash-advance-approver')->group(function (): void {
            Route::get('my/cash-advance-approvals', [CashAdvanceApprovalController::class, 'index'])->name('cash-advances.approvals.index');
            Route::post('my/cash-advance-approvals/{cashAdvance}/approve', [CashAdvanceApprovalController::class, 'approve'])->name('cash-advances.approvals.approve');
            Route::post('my/cash-advance-approvals/{cashAdvance}/decline', [CashAdvanceApprovalController::class, 'decline'])->name('cash-advances.approvals.decline');
        });

        Route::post('my/leave-monetizations', [LeaveMonetizationController::class, 'store'])->name('leave-monetizations.store');
        Route::get('my/leave-monetizations/{leaveMonetization}/form', LeaveMonetizationFormController::class)->name('leave-monetizations.form');
        Route::delete('my/leave-monetizations/{leaveMonetization}', [LeaveMonetizationController::class, 'destroy'])->name('leave-monetizations.destroy');

        // Assigned assets & accounts.
        Route::get('my/assets', [MyAssetsController::class, 'index'])->name('my-assets');
        Route::post('my/assets/{issuance}/acknowledge', [MyAssetsController::class, 'acknowledge'])->name('my-assets.acknowledge');
        Route::post('asset-requests', [AssetRequestController::class, 'store'])->name('asset-requests.store');
        Route::post('asset-requests/{assetRequest}/cancel', [AssetRequestController::class, 'cancel'])->name('asset-requests.cancel');
        // The conversation on a request: the requester's supervisor and
        // Inventory post here; the requester only reads. See
        // AssetRequestThread::canComment().
        Route::post('asset-requests/{assetRequest}/comments', [AssetRequestCommentController::class, 'store'])->name('asset-requests.comments.store');
        // A supervisor endorses their own reports' requests before Inventory
        // decides them, from beside their other approvals rather than /admin.
        Route::get('my/asset-approvals', [AssetRequestApprovalController::class, 'index'])->name('asset-approvals.index');
        Route::post('my/asset-approvals/{assetRequest}/endorse', [AssetRequestApprovalController::class, 'endorse'])->name('asset-approvals.endorse');
        Route::post('my/asset-approvals/{assetRequest}/reject', [AssetRequestApprovalController::class, 'reject'])->name('asset-approvals.reject');

        // Official announcements as staff read them. The whole archive, not
        // the four the dashboard card has room for.
        Route::get('my/announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
        Route::post('my/announcements/read-all', [AnnouncementController::class, 'readAll'])->name('announcements.read-all');
        Route::post('my/announcements/{announcement}/read', [AnnouncementController::class, 'read'])->name('announcements.read');

        // Decisions on the user's own requests, as the header bell lists them.
        Route::post('my/notifications/decisions/read-all', [DecisionNotificationController::class, 'readAll'])->name('decision-notifications.read-all');
        Route::post('my/notifications/decisions/{notification}', [DecisionNotificationController::class, 'open'])->name('decision-notifications.open');

        // A staff member's own disciplinary records. Who else may read them is
        // App\Policies\DisciplinaryRecordPolicy's to say.
        Route::get('my/disciplinary-records', [DisciplinaryRecordController::class, 'index'])->name('disciplinary-records.index');
        Route::post('my/disciplinary-records/{record}/acknowledge', [DisciplinaryRecordController::class, 'acknowledge'])->name('disciplinary-records.acknowledge');
        Route::post('my/disciplinary-records/{record}/acknowledge-decision', [DisciplinaryRecordController::class, 'acknowledgeDecision'])->name('disciplinary-records.acknowledge-decision');
        Route::post('my/disciplinary-records/{record}/attachments/{attachment}/acknowledge', [DisciplinaryRecordController::class, 'acknowledgeFile'])->name('disciplinary-records.attachments.acknowledge');
        Route::post('my/disciplinary-records/{record}/reply', [DisciplinaryRecordController::class, 'reply'])->name('disciplinary-records.reply');
        // The one door for these files, used by every screen that shows the
        // records, so there is a single idea of who may read them.
        Route::get('disciplinary-records/{record}/notice', [DisciplinaryRecordController::class, 'notice'])->name('disciplinary-records.notice');
        Route::get('disciplinary-records/{record}/attachments/{attachment}', [DisciplinaryRecordController::class, 'attachment'])->name('disciplinary-records.attachments.show');
        Route::get('disciplinary-records/{record}/attachments/{attachment}/preview', [DisciplinaryRecordController::class, 'preview'])->name('disciplinary-records.attachments.preview');
        // The same records from a supervisor's side, and read-only for admins
        // outside HR. Supervisors are usually not admins, so this sits outside
        // /admin; the writes are HR's own controllers, mounted again here, so
        // DisciplinaryRecordPolicy decides who passes either door.
        Route::get('team/disciplinary-records', [TeamDisciplinaryRecordController::class, 'index'])->name('team.disciplinary-records.index');
        Route::post('team/{employee}/disciplinary-records', [AdminDisciplinaryRecordController::class, 'store'])->name('team.disciplinary-records.store');
        Route::put('team/{employee}/disciplinary-records/{record}', [AdminDisciplinaryRecordController::class, 'update'])->name('team.disciplinary-records.update');
        Route::delete('team/{employee}/disciplinary-records/{record}', [AdminDisciplinaryRecordController::class, 'destroy'])->name('team.disciplinary-records.destroy');
        Route::post('team/{employee}/disciplinary-records/{record}/review', [AdminDisciplinaryRecordController::class, 'review'])->name('team.disciplinary-records.review');
        Route::post('team/{employee}/disciplinary-records/{record}/attachments', [DisciplinaryRecordAttachmentController::class, 'store'])->name('team.disciplinary-records.attachments.store');
        Route::delete('team/{employee}/disciplinary-records/{record}/attachments/{attachment}', [DisciplinaryRecordAttachmentController::class, 'destroy'])->name('team.disciplinary-records.attachments.destroy');

        // A staff member's own KPI reviews. They reach a draft because that is
        // where they rate themselves; HR's ratings are withheld from the
        // payload until release -- see App\Support\KpiReviewPayload.
        Route::get('my/kpi-reviews', [KpiReviewController::class, 'index'])->name('kpi-reviews.index');
        Route::put('my/kpi-reviews/{review}/self-assessment', [KpiReviewController::class, 'selfAssess'])->name('kpi-reviews.self-assessment');
        Route::post('my/kpi-reviews/{review}/acknowledge', [KpiReviewController::class, 'acknowledge'])->name('kpi-reviews.acknowledge');
        // An external app's report behind a KPI score, read by the employee
        // and by HR through the same door.
        Route::get('my/kpi-reviews/{review}/report', [KpiReviewController::class, 'report'])->name('kpi-reviews.report');
        Route::get('my/kpi-reviews/{review}/scores/{score}/report', [KpiReviewController::class, 'externalReport'])->name('kpi-reviews.external-report');

        // A staff member's own semi-annual appraisals. Same rule as the
        // monthly reviews: a draft is reachable so they can self-assess, but
        // HR's half is withheld -- see App\Support\EvaluationPayload.
        Route::get('my/performance-evaluations', [PerformanceEvaluationController::class, 'index'])->name('performance-evaluations.index');
        Route::put('my/performance-evaluations/{evaluation}/self-assessment', [PerformanceEvaluationController::class, 'selfAssess'])->name('performance-evaluations.self-assessment');
        Route::post('my/performance-evaluations/{evaluation}/acknowledge', [PerformanceEvaluationController::class, 'acknowledge'])->name('performance-evaluations.acknowledge');

        // The company handbook. Read-only for everyone signed in, admins
        // included -- it is the same handbook they publish.
        Route::get('my/company-policies', [CompanyPolicyController::class, 'index'])->name('company-policies.index');
        Route::get('my/company-policies/{companyPolicy}', [CompanyPolicyController::class, 'show'])->name('company-policies.show');
        // Files are served inline for reading only. Staff have no download
        // route: the handbook is read here, not saved and passed around.
        Route::get('my/company-policies/{companyPolicy}/attachments/{attachment}/preview', [CompanyPolicyController::class, 'preview'])->name('company-policies.attachments.preview');

        // Learning & Development. Read by everyone signed in; unlike the
        // handbook, files here are meant to be downloaded and used.
        Route::get('my/learning', [LearningMaterialController::class, 'index'])->name('learning.index');
        Route::get('my/learning/{learningMaterial}', [LearningMaterialController::class, 'show'])->name('learning.show');
        Route::get('my/learning/{learningMaterial}/files/{attachment}', [LearningMaterialController::class, 'file'])->name('learning.files.show');

        // 201 file — self-service.
        Route::get('my/201-file', [My201FileController::class, 'show'])->name('my.pds.show');
        Route::get('my/201-file/pdf', [My201FileController::class, 'pdf'])->name('my.pds.pdf');
        Route::post('my/201-file/submit', [My201FileController::class, 'submit'])->name('my.pds.submit');
        Route::get('my/201-file/job-description/files/{file}', [MyJobDescriptionFileController::class, 'download'])->name('my.job-description.files.download');
        Route::get('my/201-file/job-description/files/{file}/preview', [MyJobDescriptionFileController::class, 'preview'])->name('my.job-description.files.preview');
        Route::post('my/201-file/change-requests', [EmployeeChangeRequestController::class, 'store'])->name('my.change-requests.store');
        Route::put('my/201-file/personal', [EmployeePdsController::class, 'update'])->name('my.pds.update');
        Route::post('my/201-file/educations', [EmployeeEducationController::class, 'store'])->name('my.educations.store');
        Route::put('my/201-file/educations/{education}', [EmployeeEducationController::class, 'updateOwn'])->name('my.educations.update');
        Route::delete('my/201-file/educations/{education}', [EmployeeEducationController::class, 'destroyOwn'])->name('my.educations.destroy');
        Route::post('my/201-file/work-experiences', [EmployeeWorkExperienceController::class, 'store'])->name('my.work-experiences.store');
        Route::put('my/201-file/work-experiences/{workExperience}', [EmployeeWorkExperienceController::class, 'updateOwn'])->name('my.work-experiences.update');
        Route::delete('my/201-file/work-experiences/{workExperience}', [EmployeeWorkExperienceController::class, 'destroyOwn'])->name('my.work-experiences.destroy');
        Route::post('my/201-file/trainings', [EmployeeTrainingController::class, 'store'])->name('my.trainings.store');
        Route::put('my/201-file/trainings/{training}', [EmployeeTrainingController::class, 'updateOwn'])->name('my.trainings.update');
        Route::delete('my/201-file/trainings/{training}', [EmployeeTrainingController::class, 'destroyOwn'])->name('my.trainings.destroy');
        Route::post('my/201-file/trainings/{training}/certificates', [EmployeeTrainingCertificateController::class, 'storeOwn'])->name('my.trainings.certificates.store');
        Route::get('my/201-file/trainings/{training}/certificates/{certificate}/download', [EmployeeTrainingCertificateController::class, 'downloadOwn'])->name('my.trainings.certificates.download');
        Route::get('my/201-file/trainings/{training}/certificates/{certificate}/preview', [EmployeeTrainingCertificateController::class, 'previewOwn'])->name('my.trainings.certificates.preview');
        Route::delete('my/201-file/trainings/{training}/certificates/{certificate}', [EmployeeTrainingCertificateController::class, 'destroyOwn'])->name('my.trainings.certificates.destroy');
        Route::post('my/201-file/eligibilities', [EmployeeEligibilityController::class, 'store'])->name('my.eligibilities.store');
        Route::put('my/201-file/eligibilities/{eligibility}', [EmployeeEligibilityController::class, 'updateOwn'])->name('my.eligibilities.update');
        Route::delete('my/201-file/eligibilities/{eligibility}', [EmployeeEligibilityController::class, 'destroyOwn'])->name('my.eligibilities.destroy');
        Route::post('my/201-file/voluntary-works', [EmployeeVoluntaryWorkController::class, 'store'])->name('my.voluntary-works.store');
        Route::put('my/201-file/voluntary-works/{voluntaryWork}', [EmployeeVoluntaryWorkController::class, 'updateOwn'])->name('my.voluntary-works.update');
        Route::delete('my/201-file/voluntary-works/{voluntaryWork}', [EmployeeVoluntaryWorkController::class, 'destroyOwn'])->name('my.voluntary-works.destroy');
        Route::post('my/201-file/children', [EmployeeChildController::class, 'store'])->name('my.children.store');
        Route::put('my/201-file/children/{child}', [EmployeeChildController::class, 'updateOwn'])->name('my.children.update');
        Route::delete('my/201-file/children/{child}', [EmployeeChildController::class, 'destroyOwn'])->name('my.children.destroy');
        Route::post('my/201-file/references', [EmployeeReferenceController::class, 'store'])->name('my.references.store');
        Route::put('my/201-file/references/{reference}', [EmployeeReferenceController::class, 'updateOwn'])->name('my.references.update');
        Route::delete('my/201-file/references/{reference}', [EmployeeReferenceController::class, 'destroyOwn'])->name('my.references.destroy');
        Route::post('my/201-file/skills', [EmployeeSkillController::class, 'store'])->name('my.skills.store');
        Route::put('my/201-file/skills/{skill}', [EmployeeSkillController::class, 'updateOwn'])->name('my.skills.update');
        Route::delete('my/201-file/skills/{skill}', [EmployeeSkillController::class, 'destroyOwn'])->name('my.skills.destroy');
        Route::post('my/201-file/documents', [EmployeeDocumentController::class, 'store'])->name('my.documents.store');
        Route::get('my/201-file/documents/{document}/download', [EmployeeDocumentController::class, 'downloadOwn'])->name('my.documents.download');
        Route::get('my/201-file/documents/{document}/preview', [EmployeeDocumentController::class, 'previewOwn'])->name('my.documents.preview');
        Route::delete('my/201-file/documents/{document}', [EmployeeDocumentController::class, 'destroyOwn'])->name('my.documents.destroy');

        Route::prefix('admin')->name('admin.')->middleware(['admin', 'module'])->group(function () {
            // One dashboard per workspace; the sidebar switcher lands here.
            Route::get('hr', HrDashboardController::class)->name('hr.dashboard');
            // The names behind a figure on the dashboard. Every chart slice
            // links here, so HR reads a count and can then read the people.
            Route::get('hr/breakdown/{metric}', HrBreakdownController::class)->name('hr.breakdown');
            Route::get('hr/calendar', HrCalendarController::class)->name('hr.calendar');

            // 201 File correction requests. Staff cannot edit a declared file,
            // so HR works from this queue.
            Route::get('change-requests', [AdminEmployeeChangeRequestController::class, 'index'])->name('change-requests.index');
            Route::put('change-requests/{changeRequest}', [AdminEmployeeChangeRequestController::class, 'update'])->name('change-requests.update');
            Route::get('change-requests/{changeRequest}/attachment', [AdminEmployeeChangeRequestController::class, 'attachment'])->name('change-requests.attachment');
            Route::get('recruitment', RecruitmentDashboardController::class)->name('recruitment.dashboard');
            Route::get('inventory', InventoryDashboardController::class)->name('inventory.dashboard');
            Route::get('company', CompanyDashboardController::class)->name('company.dashboard');

            // The company handbook. Writing is a full page rather than a
            // dialog -- a policy is written over several sittings.
            Route::get('company-policies', [AdminCompanyPolicyController::class, 'index'])->name('company-policies.index');
            Route::put('company-policies/profile', [CompanyProfileController::class, 'update'])->name('company-policies.profile.update');
            Route::post('company-policies/reorder', [AdminCompanyPolicyController::class, 'reorder'])->name('company-policies.reorder');
            Route::get('company-policies/create', [AdminCompanyPolicyController::class, 'create'])->name('company-policies.create');
            Route::post('company-policies', [AdminCompanyPolicyController::class, 'store'])->name('company-policies.store');
            Route::get('company-policies/{companyPolicy}/edit', [AdminCompanyPolicyController::class, 'edit'])->name('company-policies.edit');
            Route::put('company-policies/{companyPolicy}', [AdminCompanyPolicyController::class, 'update'])->name('company-policies.update');
            Route::post('company-policies/{companyPolicy}/toggle', [AdminCompanyPolicyController::class, 'toggle'])->name('company-policies.toggle');
            Route::delete('company-policies/{companyPolicy}', [AdminCompanyPolicyController::class, 'destroy'])->name('company-policies.destroy');
            Route::post('company-policies/{companyPolicy}/attachments', [CompanyPolicyAttachmentController::class, 'store'])->name('company-policies.attachments.store');
            // Downloading is the publisher's, not the reader's -- it is how an
            // admin checks what was uploaded, including the file types that
            // have no inline view.
            Route::get('company-policies/{companyPolicy}/attachments/{attachment}', [CompanyPolicyAttachmentController::class, 'show'])->name('company-policies.attachments.show');
            Route::delete('company-policies/{companyPolicy}/attachments/{attachment}', [CompanyPolicyAttachmentController::class, 'destroy'])->name('company-policies.attachments.destroy');

            // Learning & Development. HR's library of training material --
            // text, files and links -- that every staff member can browse.
            Route::get('learning', [AdminLearningMaterialController::class, 'index'])->name('learning.index');
            Route::post('learning/reorder', [AdminLearningMaterialController::class, 'reorder'])->name('learning.reorder');
            Route::get('learning/create', [AdminLearningMaterialController::class, 'create'])->name('learning.create');
            Route::post('learning', [AdminLearningMaterialController::class, 'store'])->name('learning.store');
            Route::get('learning/{learningMaterial}/edit', [AdminLearningMaterialController::class, 'edit'])->name('learning.edit');
            Route::put('learning/{learningMaterial}', [AdminLearningMaterialController::class, 'update'])->name('learning.update');
            Route::post('learning/{learningMaterial}/toggle', [AdminLearningMaterialController::class, 'toggle'])->name('learning.toggle');
            Route::delete('learning/{learningMaterial}', [AdminLearningMaterialController::class, 'destroy'])->name('learning.destroy');
            Route::post('learning/{learningMaterial}/files', [AdminLearningMaterialAttachmentController::class, 'store'])->name('learning.files.store');
            Route::get('learning/{learningMaterial}/files/{attachment}', [AdminLearningMaterialAttachmentController::class, 'show'])->name('learning.files.show');
            Route::delete('learning/{learningMaterial}/files/{attachment}', [AdminLearningMaterialAttachmentController::class, 'destroy'])->name('learning.files.destroy');

            // The publishing gate for HR's awards: what reaches the public
            // Wall of Fame, and nothing about what an award says.
            Route::get('wall-of-fame', [AdminWallOfFameController::class, 'index'])->name('wall-of-fame.index');
            Route::post('wall-of-fame/{award}/publish', [AdminWallOfFameController::class, 'publish'])->name('wall-of-fame.publish');
            Route::post('wall-of-fame/{award}/unpublish', [AdminWallOfFameController::class, 'unpublish'])->name('wall-of-fame.unpublish');

            Route::get('testimonials', [TestimonialController::class, 'index'])->name('testimonials.index');
            Route::post('testimonials', [TestimonialController::class, 'store'])->name('testimonials.store');
            Route::delete('testimonials/{testimonial}', [TestimonialController::class, 'destroy'])->name('testimonials.destroy');
            Route::get('partner-logos', [PartnerLogoController::class, 'index'])->name('partner-logos.index');
            Route::post('partner-logos', [PartnerLogoController::class, 'store'])->name('partner-logos.store');
            Route::put('partner-logos/{partnerLogo}', [PartnerLogoController::class, 'update'])->name('partner-logos.update');
            Route::delete('partner-logos/{partnerLogo}', [PartnerLogoController::class, 'destroy'])->name('partner-logos.destroy');

            // Employee Spotlight: a title and a finished graphic, published
            // with one switch. Not an award -- see App\Models\Spotlight.
            Route::get('spotlights', [AdminSpotlightController::class, 'index'])->name('spotlights.index');
            Route::post('spotlights', [AdminSpotlightController::class, 'store'])->name('spotlights.store');
            Route::put('spotlights/{spotlight}', [AdminSpotlightController::class, 'update'])->name('spotlights.update');
            Route::delete('spotlights/{spotlight}', [AdminSpotlightController::class, 'destroy'])->name('spotlights.destroy');

            // The public Security, Reliability & Compliance page. The page's
            // own copy and the sections beneath it are edited together, so
            // both live behind one screen.
            // What the contact page's self-serve tools are being used for.
            Route::get('tool-usage', [AdminToolUsageController::class, 'index'])->name('tool-usage.index');

            Route::get('trust', [TrustController::class, 'index'])->name('trust.index');
            Route::put('trust', [TrustController::class, 'update'])->name('trust.update');
            Route::post('trust/restore-defaults', [TrustController::class, 'restoreDefaults'])->name('trust.restore-defaults');
            Route::post('trust/sections', [TrustSectionController::class, 'store'])->name('trust.sections.store');
            Route::post('trust/sections/reorder', [TrustSectionController::class, 'reorder'])->name('trust.sections.reorder');
            Route::put('trust/sections/{trustSection}', [TrustSectionController::class, 'update'])->name('trust.sections.update');
            Route::post('trust/sections/{trustSection}/toggle', [TrustSectionController::class, 'toggle'])->name('trust.sections.toggle');
            Route::delete('trust/sections/{trustSection}', [TrustSectionController::class, 'destroy'])->name('trust.sections.destroy');
            // Blog. Create and edit are full pages rather than dialogs -- an
            // article is written over several sittings, and a modal cannot
            // survive a page reload.
            Route::get('posts', [PostController::class, 'index'])->name('posts.index');
            Route::get('posts/create', [PostController::class, 'create'])->name('posts.create');
            Route::post('posts', [PostController::class, 'store'])->name('posts.store');
            Route::post('posts/images', [PostImageController::class, 'store'])->name('post-images.store');
            Route::get('posts/{post:id}/edit', [PostController::class, 'edit'])->name('posts.edit');
            Route::put('posts/{post:id}', [PostController::class, 'update'])->name('posts.update');
            Route::post('posts/{post:id}/toggle', [PostController::class, 'toggle'])->name('posts.toggle');
            Route::delete('posts/{post:id}', [PostController::class, 'destroy'])->name('posts.destroy');

            // Life at CorePath. The album is the page you work in, so photos
            // are managed there rather than through a list of their own.
            Route::get('gallery', [GalleryAlbumController::class, 'index'])->name('gallery.index');
            Route::post('gallery', [GalleryAlbumController::class, 'store'])->name('gallery.store');
            Route::get('gallery/{album:id}', [GalleryAlbumController::class, 'edit'])->name('gallery.edit');
            Route::put('gallery/{album:id}', [GalleryAlbumController::class, 'update'])->name('gallery.update');
            Route::delete('gallery/{album:id}', [GalleryAlbumController::class, 'destroy'])->name('gallery.destroy');
            Route::post('gallery/{album:id}/photos', [GalleryImageController::class, 'store'])->name('gallery.photos.store');
            Route::post('gallery/{album:id}/photos/reorder', [GalleryImageController::class, 'reorder'])->name('gallery.photos.reorder');
            Route::put('gallery/{album:id}/photos/{image:id}', [GalleryImageController::class, 'update'])->name('gallery.photos.update');
            Route::delete('gallery/{album:id}/photos/{image:id}', [GalleryImageController::class, 'destroy'])->name('gallery.photos.destroy');

            Route::get('post-categories', [PostCategoryController::class, 'index'])->name('post-categories.index');
            Route::post('post-categories', [PostCategoryController::class, 'store'])->name('post-categories.store');
            Route::put('post-categories/{postCategory:id}', [PostCategoryController::class, 'update'])->name('post-categories.update');
            Route::delete('post-categories/{postCategory:id}', [PostCategoryController::class, 'destroy'])->name('post-categories.destroy');

            Route::get('booking', [BookingSettingsController::class, 'index'])->name('booking.index');
            Route::put('booking/settings', [BookingSettingsController::class, 'updateSettings'])->name('booking.settings.update');
            Route::post('booking/hosts', [BookingSettingsController::class, 'storeHost'])->name('booking.hosts.store');
            Route::put('booking/hosts/{host}', [BookingSettingsController::class, 'updateHost'])->name('booking.hosts.update');
            Route::delete('booking/hosts/{host}', [BookingSettingsController::class, 'destroyHost'])->name('booking.hosts.destroy');
            Route::post('booking/hosts/{host}/overrides', [BookingSettingsController::class, 'storeOverride'])->name('booking.overrides.store');
            Route::delete('booking/hosts/{host}/overrides/{override}', [BookingSettingsController::class, 'destroyOverride'])->name('booking.overrides.destroy');

            Route::get('consultations', [ConsultationController::class, 'index'])->name('consultations.index');
            Route::get('consultations/{consultation}', [ConsultationController::class, 'show'])->name('consultations.show');
            Route::put('consultations/{consultation}', [ConsultationController::class, 'update'])->name('consultations.update');
            Route::get('consultations/{consultation}/activities/{activity}/email', [ConsultationController::class, 'activityEmail'])->name('consultations.activities.email');
            Route::post('consultations/{consultation}/notes', [ConsultationController::class, 'storeNote'])->name('consultations.notes.store');
            Route::delete('consultations/{consultation}', [ConsultationController::class, 'destroy'])->name('consultations.destroy');
            Route::get('users', [UserController::class, 'index'])->name('users.index');
            Route::post('users', [UserController::class, 'store'])->name('users.store');
            Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
            Route::delete('users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
            Route::get('careers', [CareerController::class, 'index'])->name('careers.index');
            Route::post('careers', [CareerController::class, 'store'])->name('careers.store');
            Route::get('careers/{jobPosting:id}', [CareerController::class, 'show'])->name('careers.show');
            Route::put('careers/{jobPosting:id}', [CareerController::class, 'update'])->name('careers.update');
            Route::delete('careers/{jobPosting:id}', [CareerController::class, 'destroy'])->name('careers.destroy');

            Route::get('applications', [JobApplicationController::class, 'index'])->name('applications.index');
            Route::get('applications/{jobApplication}', [JobApplicationController::class, 'show'])->name('applications.show');
            Route::get('applications/{jobApplication}/resume', [JobApplicationController::class, 'resume'])->name('applications.resume');
            Route::get('applications/{jobApplication}/documents/{document}', [JobApplicationController::class, 'document'])->name('applications.documents.show');
            Route::put('applications/{jobApplication}', [JobApplicationController::class, 'update'])->name('applications.update');
            Route::get('applications/{jobApplication}/activities/{activity}/email', [JobApplicationController::class, 'activityEmail'])->name('applications.activities.email');
            Route::post('applications/{jobApplication}/notes', [JobApplicationController::class, 'storeNote'])->name('applications.notes.store');
            Route::delete('applications/{jobApplication}', [JobApplicationController::class, 'destroy'])->name('applications.destroy');

            // HR management.
            Route::get('departments', [DepartmentController::class, 'index'])->name('departments.index');
            Route::post('departments', [DepartmentController::class, 'store'])->name('departments.store');
            Route::put('departments/{department}', [DepartmentController::class, 'update'])->name('departments.update');
            Route::delete('departments/{department}', [DepartmentController::class, 'destroy'])->name('departments.destroy');
            Route::get('documents', [DocumentController::class, 'index'])->name('documents.index');
            Route::get('document-types', [DocumentTypeController::class, 'index'])->name('document-types.index');
            Route::post('document-types', [DocumentTypeController::class, 'store'])->name('document-types.store');
            Route::put('document-types/{documentType}', [DocumentTypeController::class, 'update'])->name('document-types.update');
            Route::delete('document-types/{documentType}', [DocumentTypeController::class, 'destroy'])->name('document-types.destroy');

            // The schedules attendance is measured against. Without one, a
            // punch has no start time to be late against.
            Route::get('shifts', [WorkShiftController::class, 'index'])->name('shifts.index');
            Route::post('shifts', [WorkShiftController::class, 'store'])->name('shifts.store');
            Route::put('shifts/{workShift}', [WorkShiftController::class, 'update'])->name('shifts.update');
            Route::delete('shifts/{workShift}', [WorkShiftController::class, 'destroy'])->name('shifts.destroy');

            Route::get('positions', [PositionController::class, 'index'])->name('positions.index');
            Route::get('positions/{position}/job-description', [PositionController::class, 'editJobDescription'])->name('positions.job-description.edit');
            Route::put('positions/{position}/job-description', [PositionController::class, 'updateJobDescription'])->name('positions.job-description.update');
            Route::post('positions/{position}/job-description/files', [PositionController::class, 'uploadJobDescription'])->name('positions.job-description.files.store');
            Route::get('positions/{position}/job-description/files/{file}', [PositionController::class, 'downloadJobDescription'])->name('positions.job-description.files.download');
            Route::get('positions/{position}/job-description/files/{file}/preview', [PositionController::class, 'previewJobDescription'])->name('positions.job-description.files.preview');
            Route::delete('positions/{position}/job-description/files/{file}', [PositionController::class, 'destroyJobDescriptionFile'])->name('positions.job-description.files.destroy');
            // KPIs, defined against the position. Named under "positions" so
            // module access routes them to HR automatically -- an unmapped
            // admin route group fails open, and this one is already claimed.
            Route::get('positions/{position}/kpis', [KpiController::class, 'index'])->name('positions.kpis.index');
            Route::post('positions/{position}/kpis', [KpiController::class, 'store'])->name('positions.kpis.store');
            Route::put('positions/{position}/kpis/{kpi}', [KpiController::class, 'update'])->name('positions.kpis.update');
            Route::delete('positions/{position}/kpis/{kpi}', [KpiController::class, 'destroy'])->name('positions.kpis.destroy');
            Route::post('positions', [PositionController::class, 'store'])->name('positions.store');
            Route::put('positions/{position}', [PositionController::class, 'update'])->name('positions.update');
            Route::delete('positions/{position}', [PositionController::class, 'destroy'])->name('positions.destroy');

            // Monthly KPI reviews. "kpi-reviews" is registered in
            // Module::Hr->routeGroups(); without that an unmapped admin group
            // fails open and every admin reads everyone's performance.
            Route::get('kpi-reviews', [AdminKpiReviewController::class, 'index'])->name('kpi-reviews.index');
            Route::post('kpi-reviews/open', [AdminKpiReviewController::class, 'open'])->name('kpi-reviews.open');
            Route::get('kpi-reviews/{review}', [AdminKpiReviewController::class, 'show'])->name('kpi-reviews.show');
            Route::put('kpi-reviews/{review}', [AdminKpiReviewController::class, 'update'])->name('kpi-reviews.update');
            Route::post('kpi-reviews/{review}/release', [AdminKpiReviewController::class, 'release'])->name('kpi-reviews.release');
            Route::delete('kpi-reviews/{review}', [AdminKpiReviewController::class, 'destroy'])->name('kpi-reviews.destroy');

            // The company-wide list everyone is appraised on.
            Route::get('competencies', [CompetencyController::class, 'index'])->name('competencies.index');
            Route::post('competencies', [CompetencyController::class, 'store'])->name('competencies.store');
            Route::put('competencies/{competency}', [CompetencyController::class, 'update'])->name('competencies.update');
            Route::delete('competencies/{competency}', [CompetencyController::class, 'destroy'])->name('competencies.destroy');

            // Semi-annual appraisals. Like the KPI routes, "competencies" and
            // "performance-evaluations" are both registered in
            // Module::Hr->routeGroups(); an unmapped admin group fails open.
            Route::get('performance-evaluations', [AdminPerformanceEvaluationController::class, 'index'])->name('performance-evaluations.index');
            Route::post('performance-evaluations/open', [AdminPerformanceEvaluationController::class, 'open'])->name('performance-evaluations.open');
            Route::get('performance-evaluations/{evaluation}', [AdminPerformanceEvaluationController::class, 'show'])->name('performance-evaluations.show');
            Route::get('performance-evaluations/{evaluation}/pdf', [AdminPerformanceEvaluationController::class, 'pdf'])->name('performance-evaluations.pdf');
            Route::get('performance-evaluations/{evaluation}/excel', [AdminPerformanceEvaluationController::class, 'excel'])->name('performance-evaluations.excel');
            Route::put('performance-evaluations/{evaluation}', [AdminPerformanceEvaluationController::class, 'update'])->name('performance-evaluations.update');
            Route::post('performance-evaluations/{evaluation}/release', [AdminPerformanceEvaluationController::class, 'release'])->name('performance-evaluations.release');
            Route::delete('performance-evaluations/{evaluation}', [AdminPerformanceEvaluationController::class, 'destroy'])->name('performance-evaluations.destroy');

            Route::get('staff', [StaffController::class, 'index'])->name('staff.index');
            Route::get('staff/{employee}', [StaffController::class, 'show'])->name('staff.show');
            Route::get('staff/{employee}/pdf', [StaffController::class, 'pdf'])->name('staff.pdf');
            Route::get('staff/{employee}/201-pdf', [StaffController::class, 'pds201Pdf'])->name('staff.pds.pdf');
            Route::get('staff/{employee}/attendance-pdf', [StaffController::class, 'attendancePdf'])->name('staff.attendance-pdf');
            Route::post('staff', [StaffController::class, 'store'])->name('staff.store');
            Route::put('staff/{employee}', [StaffController::class, 'update'])->name('staff.update');
            Route::put('staff/{employee}/job-description', [StaffController::class, 'updateJobDescription'])->name('staff.job-description');
            Route::post('staff/{employee}/job-description/copy', [StaffController::class, 'copyJobDescriptionFromPosition'])->name('staff.job-description.copy');

            // Job descriptions get a screen of their own: HR writes them one
            // at a time and returns to them months later, which is a poor fit
            // for a tab inside somebody's 201 file.
            Route::get('job-descriptions', [EmployeeJobDescriptionController::class, 'index'])->name('job-descriptions.index');
            Route::get('job-descriptions/{employee}', [EmployeeJobDescriptionController::class, 'edit'])->name('job-descriptions.edit');
            Route::post('job-descriptions/{employee}/files', [EmployeeJobDescriptionController::class, 'upload'])->name('job-descriptions.files.store');
            Route::get('job-descriptions/{employee}/files/{file}', [EmployeeJobDescriptionController::class, 'download'])->name('job-descriptions.files.download');
            Route::get('job-descriptions/{employee}/files/{file}/preview', [EmployeeJobDescriptionController::class, 'preview'])->name('job-descriptions.files.preview');
            Route::delete('job-descriptions/{employee}/files/{file}', [EmployeeJobDescriptionController::class, 'destroyFile'])->name('job-descriptions.files.destroy');

            // Salary history. Gated by the hr module like the rest of the staff
            // record, so whoever manages a 201 File also sees pay.
            // Disciplinary records, filed on the staff record. Named under
            // "staff" so module access routes them to HR automatically.
            Route::post('staff/{employee}/disciplinary-records', [AdminDisciplinaryRecordController::class, 'store'])->name('staff.disciplinary-records.store');
            Route::put('staff/{employee}/disciplinary-records/{record}', [AdminDisciplinaryRecordController::class, 'update'])->name('staff.disciplinary-records.update');
            Route::delete('staff/{employee}/disciplinary-records/{record}', [AdminDisciplinaryRecordController::class, 'destroy'])->name('staff.disciplinary-records.destroy');
            Route::post('staff/{employee}/disciplinary-records/{record}/review', [AdminDisciplinaryRecordController::class, 'review'])->name('staff.disciplinary-records.review');
            Route::post('staff/{employee}/disciplinary-records/{record}/attachments', [DisciplinaryRecordAttachmentController::class, 'store'])->name('staff.disciplinary-records.attachments.store');
            // Replies waiting on HR, company-wide. "disciplinary-reviews" is
            // registered in Module::Hr->routeGroups(); an unmapped admin group
            // fails open.
            Route::get('disciplinary-reviews', [DisciplinaryReviewController::class, 'index'])->name('disciplinary-reviews.index');
            // Every case and where it stands in due process. Registered in
            // Module::Hr->routeGroups() for the same reason.
            Route::get('disciplinary-cases', [DisciplinaryCaseController::class, 'index'])->name('disciplinary-cases.index');
            Route::delete('staff/{employee}/disciplinary-records/{record}/attachments/{attachment}', [DisciplinaryRecordAttachmentController::class, 'destroy'])->name('staff.disciplinary-records.attachments.destroy');

            // A shift change is a new dated row, never an edit to the one
            // before it -- the old row is what days already worked were
            // judged against, so there is no update route here.
            Route::post('staff/{employee}/shifts', [EmployeeShiftController::class, 'store'])->name('staff.shifts.store');
            Route::delete('staff/{employee}/shifts/{assignment}', [EmployeeShiftController::class, 'destroy'])->name('staff.shifts.destroy');

            Route::post('staff/{employee}/salaries', [EmployeeSalaryController::class, 'store'])->name('staff.salaries.store');
            Route::put('staff/{employee}/salaries/{salary}', [EmployeeSalaryController::class, 'update'])->name('staff.salaries.update');
            Route::delete('staff/{employee}/salaries/{salary}', [EmployeeSalaryController::class, 'destroy'])->name('staff.salaries.destroy');
            Route::post('staff/{employee}/photo', [StaffController::class, 'updatePhoto'])->name('staff.photo.update');
            Route::delete('staff/{employee}/photo', [StaffController::class, 'destroyPhoto'])->name('staff.photo.destroy');
            // Drops the employee record and keeps the account, for someone who
            // was added as staff when they only ever needed a login.
            Route::delete('staff/{employee}/employment', [StaffController::class, 'destroyEmployment'])->name('staff.employment.destroy');

            // 201 file — admin management.
            Route::put('staff/{employee}/personal', [EmployeePdsController::class, 'update'])->name('staff.pds.update');
            Route::post('staff/{employee}/educations', [EmployeeEducationController::class, 'store'])->name('staff.educations.store');
            Route::put('staff/{employee}/educations/{education}', [EmployeeEducationController::class, 'update'])->name('staff.educations.update');
            Route::delete('staff/{employee}/educations/{education}', [EmployeeEducationController::class, 'destroy'])->name('staff.educations.destroy');
            Route::post('staff/{employee}/work-experiences', [EmployeeWorkExperienceController::class, 'store'])->name('staff.work-experiences.store');
            Route::put('staff/{employee}/work-experiences/{workExperience}', [EmployeeWorkExperienceController::class, 'update'])->name('staff.work-experiences.update');
            Route::delete('staff/{employee}/work-experiences/{workExperience}', [EmployeeWorkExperienceController::class, 'destroy'])->name('staff.work-experiences.destroy');
            Route::post('staff/{employee}/trainings', [EmployeeTrainingController::class, 'store'])->name('staff.trainings.store');
            Route::put('staff/{employee}/trainings/{training}', [EmployeeTrainingController::class, 'update'])->name('staff.trainings.update');
            Route::delete('staff/{employee}/trainings/{training}', [EmployeeTrainingController::class, 'destroy'])->name('staff.trainings.destroy');
            Route::post('staff/{employee}/trainings/{training}/certificates', [EmployeeTrainingCertificateController::class, 'store'])->name('staff.trainings.certificates.store');
            Route::get('staff/{employee}/trainings/{training}/certificates/{certificate}/download', [EmployeeTrainingCertificateController::class, 'download'])->name('staff.trainings.certificates.download');
            Route::get('staff/{employee}/trainings/{training}/certificates/{certificate}/preview', [EmployeeTrainingCertificateController::class, 'preview'])->name('staff.trainings.certificates.preview');
            Route::delete('staff/{employee}/trainings/{training}/certificates/{certificate}', [EmployeeTrainingCertificateController::class, 'destroy'])->name('staff.trainings.certificates.destroy');
            Route::post('staff/{employee}/eligibilities', [EmployeeEligibilityController::class, 'store'])->name('staff.eligibilities.store');
            Route::put('staff/{employee}/eligibilities/{eligibility}', [EmployeeEligibilityController::class, 'update'])->name('staff.eligibilities.update');
            Route::delete('staff/{employee}/eligibilities/{eligibility}', [EmployeeEligibilityController::class, 'destroy'])->name('staff.eligibilities.destroy');
            Route::post('staff/{employee}/voluntary-works', [EmployeeVoluntaryWorkController::class, 'store'])->name('staff.voluntary-works.store');
            Route::put('staff/{employee}/voluntary-works/{voluntaryWork}', [EmployeeVoluntaryWorkController::class, 'update'])->name('staff.voluntary-works.update');
            Route::delete('staff/{employee}/voluntary-works/{voluntaryWork}', [EmployeeVoluntaryWorkController::class, 'destroy'])->name('staff.voluntary-works.destroy');
            Route::post('staff/{employee}/children', [EmployeeChildController::class, 'store'])->name('staff.children.store');
            Route::put('staff/{employee}/children/{child}', [EmployeeChildController::class, 'update'])->name('staff.children.update');
            Route::delete('staff/{employee}/children/{child}', [EmployeeChildController::class, 'destroy'])->name('staff.children.destroy');
            Route::post('staff/{employee}/references', [EmployeeReferenceController::class, 'store'])->name('staff.references.store');
            Route::put('staff/{employee}/references/{reference}', [EmployeeReferenceController::class, 'update'])->name('staff.references.update');
            Route::delete('staff/{employee}/references/{reference}', [EmployeeReferenceController::class, 'destroy'])->name('staff.references.destroy');
            Route::post('staff/{employee}/skills', [EmployeeSkillController::class, 'store'])->name('staff.skills.store');
            Route::put('staff/{employee}/skills/{skill}', [EmployeeSkillController::class, 'update'])->name('staff.skills.update');
            Route::delete('staff/{employee}/skills/{skill}', [EmployeeSkillController::class, 'destroy'])->name('staff.skills.destroy');
            Route::post('staff/{employee}/documents', [EmployeeDocumentController::class, 'store'])->name('staff.documents.store');
            Route::get('staff/{employee}/documents/{document}/download', [EmployeeDocumentController::class, 'download'])->name('staff.documents.download');
            Route::get('staff/{employee}/documents/{document}/preview', [EmployeeDocumentController::class, 'preview'])->name('staff.documents.preview');
            Route::patch('staff/{employee}/documents/{document}', [EmployeeDocumentController::class, 'update'])->name('staff.documents.update');
            Route::delete('staff/{employee}/documents/{document}', [EmployeeDocumentController::class, 'destroy'])->name('staff.documents.destroy');

            // HR's word on a required document with no file behind it: the
            // paper original is in the folder, or it does not apply to them.
            Route::put('staff/{employee}/document-marks/{documentType}', [EmployeeDocumentMarkController::class, 'update'])->name('staff.document-marks.update');
            Route::delete('staff/{employee}/document-marks/{documentType}', [EmployeeDocumentMarkController::class, 'destroy'])->name('staff.document-marks.destroy');

            Route::get('leave-requests', [LeaveController::class, 'index'])->name('leave-requests.index');
            Route::post('leave-requests', [LeaveController::class, 'store'])->name('leave-requests.store');
            Route::post('leave-requests/{leaveRequest}/approve', [LeaveController::class, 'approve'])->name('leave-requests.approve');
            Route::post('leave-requests/{leaveRequest}/reject', [LeaveController::class, 'reject'])->name('leave-requests.reject');
            Route::get('leave-monetizations', [AdminLeaveMonetizationController::class, 'index'])->name('leave-monetizations.index');
            Route::post('leave-monetizations/{leaveMonetization}/approve', [AdminLeaveMonetizationController::class, 'approve'])->name('leave-monetizations.approve');
            Route::post('leave-monetizations/{leaveMonetization}/reject', [AdminLeaveMonetizationController::class, 'reject'])->name('leave-monetizations.reject');
            Route::get('leave-credits', [LeaveCreditController::class, 'index'])->name('leave-credits.index');
            Route::post('leave-credits/{employee}', [LeaveCreditController::class, 'store'])->name('leave-credits.store');

            Route::get('attendance', [AttendanceController::class, 'index'])->name('attendance.index');
            Route::get('attendance/report', [AttendanceController::class, 'report'])->name('attendance.report');
            Route::get('attendance/report/pdf', [AttendanceController::class, 'reportPdf'])->name('attendance.report.pdf');
            Route::put('attendance/{timeEntry}', [AttendanceController::class, 'update'])->name('attendance.update');
            Route::delete('attendance/{timeEntry}', [AttendanceController::class, 'destroy'])->name('attendance.destroy');

            // Corrections staff have asked for. Approving here writes the
            // punches onto the shift; declining leaves it as it stands.
            Route::get('attendance-requests', [AdminAttendanceChangeRequestController::class, 'index'])->name('attendance-requests.index');
            Route::put('attendance-requests/{attendanceChangeRequest}', [AdminAttendanceChangeRequestController::class, 'update'])->name('attendance-requests.update');

            // Overtime across the company: HR's override on anything a
            // supervisor has left sitting, and the payroll tick-off.
            Route::get('overtime-requests', [AdminOvertimeRequestController::class, 'index'])->name('overtime-requests.index');
            Route::post('overtime-requests/{overtimeRequest}/approve', [AdminOvertimeRequestController::class, 'approve'])->name('overtime-requests.approve');
            Route::post('overtime-requests/{overtimeRequest}/reject', [AdminOvertimeRequestController::class, 'reject'])->name('overtime-requests.reject');
            Route::post('overtime-requests/{overtimeRequest}/process', [AdminOvertimeRequestController::class, 'process'])->name('overtime-requests.process');

            // Wall of Fame. HR writes an award and says whether it is public;
            // the site managers can take one down under wall-of-fame below.
            Route::get('awards', [AwardController::class, 'index'])->name('awards.index');
            Route::post('awards', [AwardController::class, 'store'])->name('awards.store');
            Route::put('awards/{award}', [AwardController::class, 'update'])->name('awards.update');
            Route::delete('awards/{award}', [AwardController::class, 'destroy'])->name('awards.destroy');

            Route::get('announcements', [AdminAnnouncementController::class, 'index'])->name('announcements.index');
            Route::post('announcements', [AdminAnnouncementController::class, 'store'])->name('announcements.store');
            Route::put('announcements/{announcement}', [AdminAnnouncementController::class, 'update'])->name('announcements.update');
            Route::delete('announcements/{announcement}', [AdminAnnouncementController::class, 'destroy'])->name('announcements.destroy');

            // Inventory management.
            Route::get('assets', [AssetController::class, 'index'])->name('assets.index');
            Route::post('assets', [AssetController::class, 'store'])->name('assets.store');
            Route::put('assets/{asset}', [AssetController::class, 'update'])->name('assets.update');
            Route::delete('assets/{asset}', [AssetController::class, 'destroy'])->name('assets.destroy');

            Route::get('accounts', [AccountController::class, 'index'])->name('accounts.index');
            Route::post('accounts', [AccountController::class, 'store'])->name('accounts.store');
            Route::post('accounts/{account}/revoke', [AccountController::class, 'revoke'])->name('accounts.revoke');

            Route::get('issuances', [IssuanceController::class, 'index'])->name('issuances.index');
            Route::get('issuances/create', [IssuanceController::class, 'create'])->name('issuances.create');
            Route::post('issuances', [IssuanceController::class, 'store'])->name('issuances.store');
            Route::get('issuances/{issuance}', [IssuanceController::class, 'show'])->name('issuances.show');
            Route::get('issuances/{issuance}/agreement', [IssuanceController::class, 'agreement'])->name('issuances.agreement');
            Route::post('issuances/{issuance}/items/{item}/return', [IssuanceController::class, 'returnItem'])->name('issuances.items.return');
            Route::delete('issuances/{issuance}', [IssuanceController::class, 'destroy'])->name('issuances.destroy');

            Route::get('requests', [AdminAssetRequestController::class, 'index'])->name('requests.index');
            Route::post('requests/{assetRequest}/approve', [AdminAssetRequestController::class, 'approve'])->name('requests.approve');
            Route::post('requests/{assetRequest}/reject', [AdminAssetRequestController::class, 'reject'])->name('requests.reject');
        });
    });
});

require __DIR__.'/settings.php';
