<?php
$EMPFAENGER   = 'kontakt@atlasbruecke.de';  // ← Ihre E-Mail: hierhin gehen die Anfragen
$ABSENDER     = 'kontakt@atlasbruecke.de';  // ← Absender: dieselbe Adresse (muss auf Ihrer Domain bei Hostinger existieren)
$BESTAETIGUNG = true;                        // ← true = Unternehmen erhält automatisch eine Eingangsbestätigung
/* ==========================================================================
   AtlasBrücke – Anfrage-Studio: Versand per E-Mail (Hostinger, PHP 8)
   Nur die drei Zeilen oben anpassen. Alles darunter unverändert lassen.
   Schutz: Honeypot · Zeitsperre · Limit pro IP · Feldprüfung · Whitelists ·
           Header-Injection-Schutz · Linkfilter · Dateiprüfung (Typ + Größe)
   ========================================================================== */

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function antwort(bool $ok, string $msg = '', int $code = 200, array $extra = []): void {
  http_response_code($code);
  echo json_encode(['ok' => $ok, 'message' => $msg] + $extra, JSON_UNESCAPED_UNICODE);
  exit;
}
function feld(string $k, int $max = 120): string {
  $v = (string)($_POST[$k] ?? '');
  $v = strip_tags($v);
  $v = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $v);
  return mb_substr(trim(preg_replace('/\s+/u', ' ', $v)), 0, $max);
}
function liste(string $k, array $erlaubt): string {
  $v = $_POST[$k] ?? [];
  if (!is_array($v)) return '';
  return implode(', ', array_values(array_intersect($erlaubt, array_map('strval', $v))));
}
function wahl(string $k, array $erlaubt, string $standard): string {
  $v = feld($k, 60);
  return in_array($v, $erlaubt, true) ? $v : $standard;
}

/* 1. Nur POST */
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') antwort(false, 'Ungültige Anfrage.', 405);

/* 2. Honeypot */
if (!empty($_POST['website'])) antwort(true, '', 200, ['ref' => 'AB-' . date('Y') . '-0000']);

/* 3. Zeitsperre: < 5 Sekunden oder älter als 24 Stunden */
$ts = (int)($_POST['ts'] ?? 0);
$alter = time() - $ts;
if ($ts <= 0 || $alter < 5 || $alter > 86400) antwort(false, 'Bitte laden Sie die Seite neu und senden Sie das Formular erneut.', 400);

/* 4. Höchstens 5 Anfragen pro Stunde je IP (nur als Hash gespeichert) */
$ipHash = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . __FILE__);
$rlDatei = sys_get_temp_dir() . '/ab_rl_' . substr($ipHash, 0, 32) . '.json';
$rl = is_file($rlDatei) ? (json_decode((string)@file_get_contents($rlDatei), true) ?: []) : [];
$rl = array_values(array_filter($rl, fn($t) => $t > time() - 3600));
if (count($rl) >= 5) antwort(false, 'Zu viele Anfragen in kurzer Zeit. Bitte versuchen Sie es später erneut.', 429);

/* 5. Felder */
$BRANCHEN = ['Handwerk','Bau','Gebäudeservice','Elektrotechnik','Kfz & Mechatronik','Industrie & Produktion','Pflege & Gesundheit',
             'Gastronomie & Hotellerie','Lebensmittel','Handel & Verkauf','Logistik & Transport','IT & Digitales','Büro & Verwaltung',
             'Landwirtschaft & Garten','Sonstige'];
$art     = feld('art', 30);
$branche = feld('branche', 40);
if (!in_array($art, ['Auszubildende','Fachkräfte','Mitarbeitende'], true)) antwort(false, 'Bitte wählen Sie die Art der Stelle.', 422);
if (!in_array($branche, $BRANCHEN, true)) antwort(false, 'Bitte wählen Sie eine Branche.', 422);
$anzahl = filter_var($_POST['anzahl'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 50]]);
if ($anzahl === false) antwort(false, 'Bitte geben Sie eine Anzahl zwischen 1 und 50 an.', 422);

$beginn = wahl('beginn', ['So bald wie möglich','Bestimmter Monat','Flexibel'], 'Flexibel');
$start  = feld('start', 7);
if ($beginn === 'Bestimmter Monat') $beginn = preg_match('/^\d{4}-\d{2}$/', $start) ? 'ab ' . substr($start, 5, 2) . '/' . substr($start, 0, 4) : 'Bestimmter Monat (nicht angegeben)';

$d = [
  'Art der Stelle'     => $art,
  'Branche'            => $branche,
  'Beruf / Tätigkeit'  => feld('beruf', 120),
  'Anzahl Personen'    => (string)$anzahl,
  'Deutschniveau'      => str_replace('Beratung', 'Beratung gewünscht', wahl('niveau', ['A2','B1','B2','C1','Beratung'], 'Beratung')),
  'Anforderungen'      => liste('anforderungen', ['Abgeschlossene Ausbildung','Berufserfahrung','Führerschein Klasse B','Schichtbereitschaft','Englischkenntnisse','Handwerkliche Vorkenntnisse']),
  'Unterstützung'      => liste('unterstuetzung', ['Visum-Unterlagen','Anerkennung','Wohnungssuche','Ankommen & Integration']),
  'Einsatzort'         => feld('ort', 80),
  'Beginn'             => $beginn,
  'Gespräche'          => wahl('gespraech', ['Video','Vor Ort','Flexibel'], 'Flexibel'),
  'Bevorzugte Tage'    => liste('tage', ['Mo','Di','Mi','Do','Fr']),
  'Tageszeit'          => liste('zeiten', ['Vormittag','Nachmittag']),
  'Unternehmen'        => feld('firma', 120),
  'Ansprechpartner/in' => feld('name', 100),
  'Position'           => feld('position', 80),
  'E-Mail'             => feld('email', 160),
  'Telefon'            => feld('telefon', 40),
  'Kontaktweg'         => wahl('kontaktweg', ['E-Mail','Telefon','Video-Call'], 'E-Mail'),
];
$nachricht = mb_substr(trim(strip_tags((string)($_POST['nachricht'] ?? ''))), 0, 2000);

foreach (['Beruf / Tätigkeit','Einsatzort','Unternehmen','Ansprechpartner/in','E-Mail'] as $p) {
  if (mb_strlen($d[$p]) < 2) antwort(false, 'Bitte füllen Sie alle Pflichtfelder aus.', 422);
}
if (!filter_var($d['E-Mail'], FILTER_VALIDATE_EMAIL)) antwort(false, 'Bitte geben Sie eine gültige E-Mail-Adresse an.', 422);
if ($d['Telefon'] !== '' && !preg_match('/^[0-9+()\/\-\s]{5,40}$/', $d['Telefon'])) antwort(false, 'Bitte prüfen Sie die Telefonnummer.', 422);
if (empty($_POST['dsgvo'])) antwort(false, 'Bitte bestätigen Sie die Datenschutzhinweise.', 422);
if (preg_match_all('~(https?://|www\.)~i', implode(' ', $d) . ' ' . $nachricht) > 2) antwort(false, 'Bitte entfernen Sie Links aus Ihrer Nachricht.', 422);

/* 6. Anhang (optional): PDF, DOC, DOCX bis 5 MB – Typ wird am Inhalt geprüft */
$anhang = null;
if (!empty($_FILES['datei']) && ($_FILES['datei']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
  $f = $_FILES['datei'];
  if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 5 * 1024 * 1024) antwort(false, 'Die Datei ist zu groß oder konnte nicht hochgeladen werden (max. 5 MB).', 422);
  $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
  $typen = ['pdf' => ['application/pdf'],
            'doc' => ['application/msword', 'application/x-ole-storage', 'application/CDFV2', 'application/vnd.ms-office'],
            'docx'=> ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream']];
  $mime = function_exists('finfo_open') ? (finfo_file(finfo_open(FILEINFO_MIME_TYPE), $f['tmp_name']) ?: '') : '';
  if (!isset($typen[$ext]) || ($mime !== '' && !in_array($mime, $typen[$ext], true))) antwort(false, 'Bitte laden Sie nur PDF-, DOC- oder DOCX-Dateien hoch.', 422);
  $name = preg_replace('/[^A-Za-z0-9._-]+/', '_', pathinfo($f['name'], PATHINFO_FILENAME));
  $anhang = ['name' => mb_substr($name, 0, 60) . '.' . $ext, 'mime' => $typen[$ext][0], 'data' => file_get_contents($f['tmp_name'])];
}

/* 7. Vorgangsnummer */
$ref = 'AB-' . date('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));

/* 8. E-Mail an Sie */
$text  = "Neue Personalanfrage über die Website – Kandidaten aus Marokko\n";
$text .= "Vorgangsnummer: $ref\n" . str_repeat('─', 52) . "\n\n";
foreach ($d as $k => $v) $text .= str_pad($k . ':', 22) . ($v !== '' ? $v : '–') . "\n";
$text .= "\nWeitere Hinweise:\n" . ($nachricht !== '' ? $nachricht : '–') . "\n";
$text .= "\nAnhang: " . ($anhang ? $anhang['name'] : '–') . "\n";
$text .= "\n— Eingegangen am " . date('d.m.Y \u\m H:i') . " Uhr\n";

$enc = fn(string $s) => '=?UTF-8?B?' . base64_encode($s) . '?=';
$betreff = $enc("[$ref] Anfrage: {$d['Unternehmen']} – {$d['Beruf / Tätigkeit']} ($anzahl)");
$kopf = "From: " . $enc('AtlasBrücke Website') . " <$ABSENDER>\r\nReply-To: {$d['E-Mail']}\r\nMIME-Version: 1.0\r\n";

if ($anhang) {
  $grenze = 'ab_' . bin2hex(random_bytes(8));
  $kopf .= "Content-Type: multipart/mixed; boundary=\"$grenze\"\r\n";
  $body  = "--$grenze\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($text));
  $body .= "--$grenze\r\nContent-Type: {$anhang['mime']}; name=\"{$anhang['name']}\"\r\nContent-Transfer-Encoding: base64\r\nContent-Disposition: attachment; filename=\"{$anhang['name']}\"\r\n\r\n" . chunk_split(base64_encode($anhang['data']));
  $body .= "--$grenze--";
} else {
  $kopf .= "Content-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n";
  $body  = chunk_split(base64_encode($text));
}

if (!mail($EMPFAENGER, $betreff, $body, $kopf, '-f' . $ABSENDER)) antwort(false, 'Der Versand ist fehlgeschlagen. Bitte schreiben Sie uns direkt eine E-Mail.', 500);

$rl[] = time();
@file_put_contents($rlDatei, json_encode($rl), LOCK_EX);

/* 9. Eingangsbestätigung an das Unternehmen (fester Text, keine Nutzereingaben außer Name) */
if ($BESTAETIGUNG) {
  $b  = "Guten Tag " . $d['Ansprechpartner/in'] . ",\n\n";
  $b .= "vielen Dank für Ihre Anfrage bei AtlasBrücke. Wir haben sie unter der Vorgangsnummer $ref erhalten.\n\n";
  $b .= "Ihre Angaben im Überblick:\n";
  foreach (['Art der Stelle','Branche','Beruf / Tätigkeit','Anzahl Personen','Einsatzort','Beginn'] as $k) $b .= "  · " . str_pad($k . ':', 20) . $d[$k] . "\n";
  $b .= "\nWir prüfen Ihren Bedarf und melden uns in der Regel innerhalb von zwei Werktagen bei Ihnen.\n";
  $b .= "Unser Service ist für Unternehmen kostenfrei und unverbindlich.\n\n";
  $b .= "Mit freundlichen Grüßen\nIhr Team von AtlasBrücke\n$EMPFAENGER\n";
  $k2  = "From: " . $enc('AtlasBrücke') . " <$ABSENDER>\r\nReply-To: $EMPFAENGER\r\nMIME-Version: 1.0\r\n";
  $k2 .= "Content-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\nAuto-Submitted: auto-replied\r\n";
  @mail($d['E-Mail'], $enc("Ihre Anfrage bei AtlasBrücke – $ref"), chunk_split(base64_encode($b)), $k2, '-f' . $ABSENDER);
}

antwort(true, '', 200, ['ref' => $ref]);
