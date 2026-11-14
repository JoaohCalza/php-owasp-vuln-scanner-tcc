<?php

declare(strict_types=1);

use Clinica\Controller\AdminController;
use Clinica\Controller\AppointmentController;
use Clinica\Controller\BillingController;
use Clinica\Controller\ExamController;
use Clinica\Controller\ExportController;
use Clinica\Controller\LabController;
use Clinica\Controller\PatientController;
use Clinica\Controller\RecordController;
use Clinica\Controller\ReportController;
use Clinica\Infra\Cache;
use Clinica\Infra\Database\Connection;
use Clinica\Infra\Diagnostics;
use Clinica\Infra\Filesystem;
use Clinica\Infra\Http\Response;
use Clinica\Infra\Lab\LabClient;
use Clinica\Infra\Lab\ResultInbox;
use Clinica\Infra\Logger;
use Clinica\Infra\Mail\Mailer;
use Clinica\Infra\Pdf\PdfConverter;
use Clinica\Infra\Shell;
use Clinica\Infra\Storage\DocumentStorage;
use Clinica\Infra\View;
use Clinica\Repository\AppointmentRepository;
use Clinica\Repository\AuditRepository;
use Clinica\Repository\DoctorRepository;
use Clinica\Repository\ExamRepository;
use Clinica\Repository\InsuranceRepository;
use Clinica\Repository\InvoiceRepository;
use Clinica\Repository\PatientRepository;
use Clinica\Repository\RecordRepository;
use Clinica\Repository\ReportRepository;
use Clinica\Repository\UserRepository;
use Clinica\Service\AuditService;
use Clinica\Service\AuthService;
use Clinica\Service\BillingRuleService;
use Clinica\Service\BillingService;
use Clinica\Service\ExamService;
use Clinica\Service\ExportService;
use Clinica\Service\LabIntegrationService;
use Clinica\Service\MaintenanceService;
use Clinica\Service\NotificationService;
use Clinica\Service\PatientService;
use Clinica\Service\RecordService;
use Clinica\Service\ReportService;
use Clinica\Service\ReportTemplateService;
use Clinica\Service\ScheduleService;
use Clinica\Service\UserService;

function app_db(): Connection
{
    static $connection = null;

    if ($connection === null) {
        $connection = new Connection(require dirname(__DIR__) . '/config/database.php');
    }

    return $connection;
}

function app_logger(): Logger
{
    static $logger = null;

    return $logger ??= new Logger((string) config('paths.logs', '/tmp'));
}

function app_view(): View
{
    static $view = null;

    return $view ??= new View(dirname(__DIR__) . '/templates');
}

function app_cache(): Cache
{
    static $cache = null;

    return $cache ??= new Cache((string) config('paths.cache', '/tmp'));
}

function app_audit(): AuditService
{
    static $audit = null;

    return $audit ??= new AuditService(new AuditRepository(app_db()));
}

function app_patient_service(): PatientService
{
    return new PatientService(new PatientRepository(app_db()), app_audit(), app_cache());
}

function app_schedule_service(): ScheduleService
{
    return new ScheduleService(
        new AppointmentRepository(app_db()),
        new DoctorRepository(app_db()),
        new NotificationService(new Mailer((array) config('mail', [])), app_view(), app_logger()),
        (int) config('schedule.slot_minutes', 20)
    );
}

function app_exam_service(): ExamService
{
    return new ExamService(
        new ExamRepository(app_db()),
        new DocumentStorage((string) config('paths.documents')),
        new Filesystem()
    );
}

function app_lab_service(): LabIntegrationService
{
    return new LabIntegrationService(
        new LabClient((array) config('lab', [])),
        new ResultInbox((string) config('paths.lab_inbox')),
        new ExamRepository(app_db()),
        app_logger()
    );
}

function app_report_service(): ReportService
{
    return new ReportService(new ReportRepository(app_db()), app_cache());
}

function app_patient_controller(): PatientController
{
    return new PatientController(app_patient_service(), app_view());
}

function app_appointment_controller(): AppointmentController
{
    return new AppointmentController(app_schedule_service(), app_patient_service(), app_view());
}

function app_record_controller(): RecordController
{
    return new RecordController(
        new RecordService(new RecordRepository(app_db()), app_audit()),
        app_patient_service(),
        app_view()
    );
}

function app_exam_controller(): ExamController
{
    return new ExamController(app_exam_service(), app_view(), new Response());
}

function app_billing_controller(): BillingController
{
    return new BillingController(
        new BillingService(new InvoiceRepository(app_db()), new InsuranceRepository(app_db())),
        new BillingRuleService(new InsuranceRepository(app_db())),
        app_view()
    );
}

function app_report_controller(): ReportController
{
    return new ReportController(
        app_report_service(),
        new ReportTemplateService(app_view()),
        app_view()
    );
}

function app_export_controller(): ExportController
{
    $shell = new Shell(app_logger());

    return new ExportController(
        new ExportService(app_report_service(), new PdfConverter($shell, (string) config('paths.exports'))),
        new Response()
    );
}

function app_lab_controller(): LabController
{
    return new LabController(app_lab_service(), new Response());
}

function app_admin_controller(): AdminController
{
    return new AdminController(
        new UserService(new UserRepository(app_db()), app_audit()),
        new MaintenanceService(new Diagnostics(), new Shell(app_logger()), app_logger()),
        app_view()
    );
}

function app_auth(): AuthService
{
    return new AuthService(new UserRepository(app_db()), app_audit());
}
