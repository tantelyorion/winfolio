<?php
// send_mail.php
header('Content-Type: application/json; charset=utf-8');
// Autoriser XHR même si page embarquée ailleurs (optionnel)
// header('Access-Control-Allow-Origin: *');

try {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);

    if (!$data) throw new Exception('JSON invalide');

    // Honeypot côté serveur (si jamais on soumet le champ)
    if (!empty($data['website'])) {
        echo json_encode(['success' => true]); // on fait semblant de réussir
        exit;
    }

    // Nettoyage/validation
    $name    = trim($data['name'] ?? '');
    $email   = trim($data['email'] ?? '');
    $subject = trim($data['subject'] ?? '');
    $message = trim($data['message'] ?? '');

    if ($name === '' || $email === '' || $subject === '' || $message === '') {
        throw new Exception('Champs requis manquants');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Email invalide');
    }

    // Destinataire : mets ici ton email
    $to = 'tantelyorion.dev@proton.me';

    // Sujet : encode proprement en UTF-8
    $encSubject = 'Contact: ' . $subject . ' — ' . $name;

    // Construire le message (texte)
    $ip  = $_SERVER['REMOTE_ADDR'] ?? 'N/A';
    $ua  = $_SERVER['HTTP_USER_AGENT'] ?? 'N/A';
    $now = date('Y-m-d H:i:s');

    $body  = "Nouveau message depuis Contact.exe\n\n";
    $body .= "Nom:    {$name}\n";
    $body .= "Email:  {$email}\n";
    $body .= "Sujet:  {$subject}\n";
    $body .= "Date:   {$now}\n";
    $body .= "IP:     {$ip}\n";
    $body .= "Agent:  {$ua}\n";
    $body .= "-----------------------------\n";
    $body .= "{$message}\n";

    // En-têtes
    $headers   = [];
    $headers[] = 'MIME-Version: 1.0';
    $headers[] = 'Content-Type: text/plain; charset=UTF-8';
    // "From" custom : certains hébergeurs n’acceptent que des adresses du même domaine
    $headers[] = 'From: Contact.exe <no-reply@'.($_SERVER['SERVER_NAME'] ?? 'example.com').'>';
    $headers[] = 'Reply-To: '.$name.' <'.$email.'>';
    $headers[] = 'X-Mailer: PHP/'.phpversion();

    $ok = @mail($to, '=?UTF-8?B?'.base64_encode($encSubject).'?=', $body, implode("\r\n", $headers));

    if (!$ok) {
        throw new Exception('La fonction mail() a échoué (hébergeur ?).');
    }

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
