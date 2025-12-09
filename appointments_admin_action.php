<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/connect.php';

try {
    $pdo = get_pdo();
    if (!$pdo) throw new Exception('Database connection failed');
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB Error: ' . $e->getMessage()]);
    exit;
}

// ✅ Check session
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in.']);
    exit;
}

// ✅ Verify usertype and status from DB
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT usertype, Status FROM user WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || $user['usertype'] !== 'admin' || $user['Status'] !== 'Active') {
    echo json_encode(['success' => false, 'message' => 'Not authorized.']);
    exit;
}

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? '';
    $appointment_id = $input['appointment_id'] ?? '';

    if (!$action || !$appointment_id) {
        echo json_encode(['success' => false, 'message' => 'Invalid request.']);
        exit;
    }

    try {
        switch ($action) {
            case 'approve':
                $stmt = $pdo->prepare("UPDATE appointments SET status = 'Approved', updated_at = NOW() WHERE id = ?");
                $stmt->execute([$appointment_id]);
                echo json_encode(['success' => true, 'message' => 'Appointment approved.']);
                exit;

            case 'disapprove':
                $stmt = $pdo->prepare("UPDATE appointments SET status = 'Disapproved', updated_at = NOW() WHERE id = ?");
                $stmt->execute([$appointment_id]);
                echo json_encode(['success' => true, 'message' => 'Appointment disapproved.']);
                exit;

            case 'cancel':
                $stmt = $pdo->prepare("UPDATE appointments SET status = 'Cancelled', updated_at = NOW() WHERE id = ?");
                $stmt->execute([$appointment_id]);
                echo json_encode(['success' => true, 'message' => 'Appointment cancelled.']);
                exit;

            default:
                echo json_encode(['success' => false, 'message' => 'Unknown action.']);
                exit;
        }
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Query error: ' . $e->getMessage()]);
        exit;
    }
}

// Handle GET list request
if (isset($_GET['action']) && $_GET['action'] === 'list') {
    try {
        $stmt = $pdo->query("
            SELECT id, user_id, respondent, email, phone, official, purpose, date, time,
                   TRIM(status) AS status, created_at, updated_at
            FROM appointments
            ORDER BY date DESC, time DESC
        ");
        $appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'appointments' => $appointments]);
        exit;
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Query error: ' . $e->getMessage()]);
        exit;
    }
}

echo json_encode(['success' => false, 'message' => 'Invalid request.']);
exit;