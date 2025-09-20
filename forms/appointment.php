<?php
declare(strict_types=1);
header('Content-Type: text/plain; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  echo 'METHOD_NOT_ALLOWED';
  exit;
}

require_once __DIR__ . '/../config/db.php';

function s(string $v): string {
  return trim((string)filter_var($v, FILTER_UNSAFE_RAW));
}

$name   = isset($_POST['name'])   ? s($_POST['name'])   : '';
$emailV = isset($_POST['email'])  ? filter_var($_POST['email'], FILTER_VALIDATE_EMAIL) : false;
$phone  = isset($_POST['phone'])  ? s($_POST['phone'])  : '';
$doctor = isset($_POST['doctor']) ? s($_POST['doctor']) : '';
$date   = isset($_POST['date'])   ? s($_POST['date'])   : '';
$time   = isset($_POST['time'])   ? strtoupper(s($_POST['time'])) : '';

if (!$name || !$emailV || !$phone || !$doctor || !$date || !$time) {
  http_response_code(400);
  echo 'INVALID_INPUT';
  exit;
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
  http_response_code(400);
  echo 'INVALID_DATE';
  exit;
}
if (!preg_match('/^(0?[1-9]|1[0-2]):[0-5][0-9]\s?(AM|PM)$/', $time)) {
  http_response_code(400);
  echo 'INVALID_TIME';
  exit;
}
if (!preg_match('/^[0-9+\-()\s]{7,20}$/', $phone)) {
  http_response_code(400);
  echo 'INVALID_PHONE';
  exit;
}

try {
  // Ensure table exists (idempotent)
  $pdo->exec('CREATE TABLE IF NOT EXISTS appointments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    doctor VARCHAR(255) NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time VARCHAR(20) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_doctor_slot (doctor, appointment_date, appointment_time)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

  // Prevent double-booking
  $chk = $pdo->prepare('SELECT id FROM appointments WHERE doctor=? AND appointment_date=? AND appointment_time=? LIMIT 1');
  $chk->execute([$doctor, $date, $time]);
  if ($chk->fetch()) {
    http_response_code(409);
    echo 'TIME_SLOT_TAKEN';
    exit;
  }

  // Insert
  $ins = $pdo->prepare('INSERT INTO appointments (patient_name, email, phone, doctor, appointment_date, appointment_time) VALUES (?, ?, ?, ?, ?, ?)');
  $ins->execute([$name, (string)$emailV, $phone, $doctor, $date, $time]);

  echo 'OK';
} catch (Throwable $e) {
  http_response_code(500);
  echo 'SERVER_ERROR';
}

