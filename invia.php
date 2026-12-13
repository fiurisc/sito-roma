<?php
/**
 * Riceve il form "Richiedi un preventivo" e lo inoltra via email (SMTP).
 * I parametri della casella sono in config.php (vedi config.example.php).
 * Risponde in JSON: {"ok": true} oppure {"ok": false, "error": "..."}.
 */

use PHPMailer\PHPMailer\PHPMailer;

require __DIR__ . '/lib/PHPMailer/Exception.php';
require __DIR__ . '/lib/PHPMailer/PHPMailer.php';
require __DIR__ . '/lib/PHPMailer/SMTP.php';

const DESTINATARI = array('arep@arepsrl.it', 'prontointervento@arepsrl.it');

header('Content-Type: application/json; charset=utf-8');

function rispondi($codice, $errore = null)
{
    http_response_code($codice);
    echo json_encode($errore === null ? array('ok' => true) : array('ok' => false, 'error' => $errore));
    exit;
}

// Legge un campo; gli "a capo" restano solo dove previsti (evita header injection)
function campo($nome, $max, $multiriga = false)
{
    $v = isset($_POST[$nome]) && is_string($_POST[$nome]) ? trim($_POST[$nome]) : '';
    if (strlen($v) > $max) {
        rispondi(422, 'Campo troppo lungo: ' . $nome);
    }
    return $multiriga ? str_replace("\0", '', $v) : preg_replace('/[\r\n\0]+/', ' ', $v);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    rispondi(405, 'Metodo non consentito');
}

// Campo trappola: le persone non lo vedono, i bot lo compilano
if (!empty($_POST['website'])) {
    rispondi(200);
}

$nome      = campo('name', 200);
$email     = campo('email', 200);
$telefono  = campo('phone', 60);
$tipologia = campo('who', 100);
$intervento = campo('type', 150);
$messaggio = campo('message', 10000, true);

if ($nome === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($messaggio) < 2) {
    rispondi(422, 'Dati mancanti o non validi');
}

$corpo = implode("\n", array(
    'Nome: ' . $nome,
    'Email: ' . $email,
    'Telefono: ' . $telefono,
    'Tipologia: ' . $tipologia,
    'Intervento: ' . $intervento,
    '',
    $messaggio,
));
$corpo = preg_replace('/\r\n?/', "\n", $corpo);

$config = is_file(__DIR__ . '/config.php') ? require __DIR__ . '/config.php' : null;
if (empty($config['password'])) {
    error_log('invia.php: config.php mancante o senza password');
    rispondi(500, 'Invio non configurato');
}

$mail = new PHPMailer(true);
try {
    $mail->isSMTP();
    $mail->Host       = $config['host'];
    $mail->Port       = $config['porta'];
    $mail->SMTPSecure = $config['sicurezza'];
    $mail->SMTPAuth   = true;
    $mail->Username   = $config['utente'];
    $mail->Password   = $config['password'];
    $mail->Timeout    = 15;
    $mail->CharSet    = PHPMailer::CHARSET_UTF8;

    // il mittente coincide con la casella autenticata
    $mail->setFrom($config['utente'], 'Sito AREP');
    foreach (DESTINATARI as $destinatario) {
        $mail->addAddress($destinatario);
    }
    $mail->addReplyTo($email);
    $mail->Subject = 'Richiesta preventivo dal sito';
    $mail->Body    = $corpo;
    $mail->send();
} catch (\PHPMailer\PHPMailer\Exception $e) {
    // il dettaglio resta nel log del server, non viene mostrato al visitatore
    error_log('invia.php: ' . $mail->ErrorInfo);
    rispondi(500, 'Invio non riuscito');
}

rispondi(200);
