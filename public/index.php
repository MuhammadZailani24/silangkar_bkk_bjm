<?php
// File: public/index.php
/** @var mixed $pdo */

require_once __DIR__ . '/../config/config.php'; // Sesi sudah dimulai di sini
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/Controllers/AuthController.php';
require_once __DIR__ . '/../src/Controllers/ProfileController.php';
require_once __DIR__ . '/../src/Controllers/ReportController.php';
require_once __DIR__ . '/../src/Controllers/AdminController.php';
require_once __DIR__ . '/../src/Controllers/PegawaiController.php';
Report::ensureActivityTable($pdo);

$url = isset($_GET['url']) ? rtrim($_GET['url'], '/') : 'home';
$url = filter_var($url, FILTER_SANITIZE_URL);
$url_parts = explode('/', $url);
$route = $url_parts[0];

// All mutations must be intentional POST requests with a valid session-bound token.
$writeRoutes = ['process-register','process-login','logout','process-profile','admin-delete-report','admin-delete-file',
    'admin-upload-document','admin-delete-document','admin-backup','admin-update-user','admin-delete-user',
    'admin-create-draft','process-upload','delete-report-pegawai','delete-file-pegawai','add-file-pegawai'];
if (in_array($route, $writeRoutes, true) || ($route === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST')) require_csrf();

switch ($route) {
    case 'report-file':
        ReportController::download($pdo);
        break;
    case 'home':
    case '':
        require_once __DIR__ . '/../views/landing.php';
        break;

    case 'login':
        if (isset($_SESSION['role'])) {
            $redirect = (strtolower($_SESSION['role']) == 'admin') ? '/dashboard-admin' : '/dashboard-pegawai';
            header("Location: " . BASE_URL . $redirect);
            exit;
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            AuthController::login($pdo);
        } else {
            require_once __DIR__ . '/../views/auth/login.php';
        }
        break;
        
    case 'register':
        require_once __DIR__ . '/../views/auth/register.php';
        break;
        
    case 'process-register':
        AuthController::register($pdo);
        break;
        
    case 'process-login':
        AuthController::login($pdo);
        break;
        
    case 'logout':
        AuthController::logout($pdo);
        break;

    case 'profile':
        ProfileController::index($pdo);
        break;

    case 'process-profile':
        ProfileController::update($pdo);
        break;
        
    // --- RUTE ADMIN ---
    case 'dashboard-admin':
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        AdminController::dashboard($pdo);
        break;

    case 'admin-office':
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        AdminController::officeInfo($pdo);
        break;

    case 'admin-dokumen-operasional':
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        AdminController::dokumenOperasional($pdo);
        break;

    case 'admin-category':
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        AdminController::categoryReports($pdo);
        break;

    case 'admin-export':
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        AdminController::exportReports($pdo);
        break;

    case 'search-reports-api':
        AdminController::searchReportsApi($pdo);
        break;

    case 'admin-detail-report':
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        AdminController::detailReport($pdo);
        break;

    case 'admin-download-file':
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        AdminController::downloadFile($pdo);
        break;

    case 'admin-delete-report':
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        AdminController::deleteReport($pdo);
        break;

    case 'admin-delete-file':
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        AdminController::deleteReportFile($pdo);
        break;

    case 'admin-documents':
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        AdminController::documentsPage($pdo);
        break;

    case 'admin-upload-document':
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        AdminController::storeDocument($pdo);
        break;

    case 'admin-delete-document':
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        AdminController::deleteDocument($pdo);
        break;

    case 'admin-download-document':
        AdminController::downloadAdminDocument($pdo);
        break;

    case 'admin-backup':
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        AdminController::manualBackup($pdo);
        break;

    case 'admin-users':
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        AdminController::manageUsers($pdo);
        break;

    case 'admin-edit-user':
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        AdminController::editUser($pdo);
        break;

    case 'admin-update-user':
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        AdminController::updateUser($pdo);
        break;

    case 'admin-delete-user':
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        AdminController::deleteUser($pdo);
        break;

    // RUTE BARU: ADMIN BUAT DRAFT PENUGASAN (Sudah Diperbaiki Posisinya)
    case 'admin-create-draft':
        AdminController::createDraftTask($pdo);
        break;
        
    // --- RUTE PEGAWAI ---
    case 'dashboard-pegawai':
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'pegawai') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        PegawaiController::home($pdo);
        break;

    case 'pegawai-draft':
        PegawaiController::drafts($pdo);
        break;

    case 'pegawai-draft-activity':
        PegawaiController::draftActivity($pdo);
        break;

    case 'pegawai-input':
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'pegawai') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        PegawaiController::inputMenu($pdo);
        break;

    case 'pegawai-history':
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'pegawai') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        PegawaiController::history($pdo);
        break;

    case 'pegawai-search-api':
        PegawaiController::searchReportsApi($pdo);
        break;

    case 'pegawai-jadwal':
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'pegawai') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        PegawaiController::jadwalPosPelayanan($pdo);
        break;

    case 'pegawai-download-jadwal':
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'pegawai') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        PegawaiController::downloadJadwal($pdo);
        break;

    case 'form-input':
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'pegawai') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        require_once __DIR__ . '/../views/reports/form_input.php';
        break;

    case 'process-upload':
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'pegawai') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        ReportController::store($pdo);
        break;

    case 'detail-report':
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'pegawai') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        ReportController::detail($pdo);
        break;

    case 'delete-report-pegawai':
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'pegawai') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        ReportController::destroyPegawai($pdo);
        break;

    case 'delete-file-pegawai':
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'pegawai') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        ReportController::deleteFilePegawai($pdo);
        break;

    case 'add-file-pegawai':
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'pegawai') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        ReportController::addFilePegawai($pdo);
        break;

    case 'public-documents':
        require_once __DIR__ . '/../views/public_documents.php';
        break;

    case 'admin-all-drafts':
        AdminController::allDrafts($pdo);
        break;
        
        
    // DEFAULT 404 (Harus selalu diletakkan paling bawah)
    default:
        http_response_code(404);
        echo "<h1 style='text-align:center; font-family:sans-serif; margin-top:50px;'>404 - Halaman Tidak Ditemukan</h1>";
        break;
}
?>