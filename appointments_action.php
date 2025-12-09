<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/connect.php';

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in.']);
    exit;
}

try {
    $pdo = get_pdo();
    if (!$pdo) {
        throw new Exception('PDO connection returned null');
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB Error: ' . $e->getMessage()]);
    error_log('appointments_action.php Error: ' . $e->getMessage());
    exit;
}

$user_id = $_SESSION['user_id'];

// Handle GET list request
if (isset($_GET['action']) && $_GET['action'] === 'list') {
    try {
        $stmt = $pdo->prepare("
            SELECT id, user_id, respondent, email, phone, official, purpose, date, time, status, created_at, updated_at
            FROM appointments
            WHERE user_id = ?
            ORDER BY date DESC, time DESC
        ");
        $stmt->execute([$user_id]);
        $appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['success' => true, 'appointments' => $appointments]);
        exit;
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Query error: ' . $e->getMessage()]);
        error_log('appointments_action.php Query Error: ' . $e->getMessage());
        exit;
    }
}

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? '';

    if ($action === 'submit') {
        $official   = trim($input['official'] ?? '');
        $purpose    = trim($input['purpose'] ?? '');
        $date       = $input['date'] ?? '';
        $time       = $input['time'] ?? '';
        $respondent = trim($input['name'] ?? '');
        $email      = trim($input['email'] ?? '');
        $phone      = trim($input['phone'] ?? '');

        if (!$official || !$purpose || !$date || !$time || !$respondent || !$email || !$phone) {
            echo json_encode(['success' => false, 'message' => 'All fields are required.']);
            exit;
        }

        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE date = ? AND time = ?");
            $stmt->execute([$date, $time]);
            if ($stmt->fetchColumn() > 0) {
                echo json_encode(['success' => false, 'message' => 'This date and time is already booked.']);
                exit;
            }

            $stmt = $pdo->prepare("
                INSERT INTO appointments 
                (user_id, respondent, email, phone, official, purpose, date, time, status, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Pending', NOW(), NOW())
            ");
            $stmt->execute([$user_id, $respondent, $email, $phone, $official, $purpose, $date, $time]);

            echo json_encode(['success' => true, 'message' => 'Appointment scheduled successfully.']);
            exit;
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Query error: ' . $e->getMessage()]);
            error_log('appointments_action.php Submit Error: ' . $e->getMessage());
            exit;
        }
    }

    if ($action === 'cancel') {
        $appointment_id = $input['appointment_id'] ?? '';

        if (!$appointment_id) {
            echo json_encode(['success' => false, 'message' => 'Missing appointment ID.']);
            exit;
        }

        try {
            $stmt = $pdo->prepare("
                UPDATE appointments 
                SET status = 'Cancelled', updated_at = NOW()
                WHERE id = ? AND user_id = ?
            ");
            $stmt->execute([$appointment_id, $user_id]);

            echo json_encode(['success' => true, 'message' => 'Appointment cancelled.']);
            exit;
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Query error: ' . $e->getMessage()]);
            error_log('appointments_action.php Cancel Error: ' . $e->getMessage());
            exit;
        }
    }

    echo json_encode(['success' => false, 'message' => 'Unknown action.']);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid request.']);
exit;