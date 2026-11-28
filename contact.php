<?php
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Método no permitido.']);
    exit;
}

if (!empty($_POST['website'])) {
    echo json_encode(['ok' => true]);
    exit;
}

$name    = trim(strip_tags($_POST['name'] ?? ''));
$email   = trim($_POST['email'] ?? '');
$message = trim(strip_tags($_POST['message'] ?? ''));

$errors = [];
if ($name === '')    $errors['name'] = 'El campo nombre es obligatorio.';
if ($email === '')   $errors['email'] = 'El campo correo es obligatorio.';
elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Escribe un correo válido.';
if ($message === '') $errors['message'] = 'El campo mensaje es obligatorio.';

if ($errors) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'errors' => $errors]);
    exit;
}

$to      = 'adaeljachopinto@gmail.com';
$subject = 'Nuevo mensaje del portafolio — ' . preg_replace('/[\r\n]+/', ' ', $name);
$body    = "Nombre: $name\nCorreo: $email\n\n$message\n";
$headers = "From: Portafolio <no-reply@" . ($_SERVER['SERVER_NAME'] ?? 'localhost') . ">\r\n"
         . "Reply-To: " . preg_replace('/[\r\n]+/', '', $email) . "\r\n"
         . "Content-Type: text/plain; charset=UTF-8\r\n";

$logged = @file_put_contents(
    __DIR__ . '/mensajes.log',
    date('c') . " | $name <$email>\n$message\n---\n",
    FILE_APPEND | LOCK_EX
) !== false;

$mailed = @mail($to, $subject, $body, $headers);

if ($mailed || $logged) {
    echo json_encode(['ok' => true]);
} else {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'No se pudo enviar. Inténtalo de nuevo.']);
}
