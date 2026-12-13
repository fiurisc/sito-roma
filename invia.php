<?php
/**
 * Riceve il form "Richiedi un preventivo" e lo inoltra via email.
 * Risponde in JSON: {"ok": true} oppure {"ok": false, "error": "..."}.
 */

const DESTINATARI = 'arep@arepsrl.it, prontointervento@arepsrl.it';
// Il mittente deve essere una casella del dominio, altrimenti il messaggio
// rischia di essere rifiutato o di finire nello spam.
const MITTENTE = 'arep@arepsrl.it';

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

$oggetto = '=?UTF-8?B?' . base64_encode('Richiesta preventivo dal sito') . '?=';

$intestazioni = implode("\r\n", array(
    'From: Sito AREP <' . MITTENTE . '>',
    'Reply-To: ' . $email,
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'Content-Transfer-Encoding: base64',
));

if (!mail(DESTINATARI, $oggetto, chunk_split(base64_encode($corpo)), $intestazioni, '-f' . MITTENTE)) {
    rispondi(500, 'Invio non riuscito');
}

rispondi(200);
