<?php
$EMPFAENGER = 'info@atlasbruecke.de';      // PLATZHALTER [P5] Hierhin werden die Anfragen gesendet
$ABSENDER   = 'noreply@atlasbruecke.de';   // PLATZHALTER [P13] Absender – muss zu Ihrer eigenen Domain gehören
/* ==========================================================================
   AtlasBrücke – Versand des Anfrageformulars per E-Mail
   Nur die zwei Zeilen oben anpassen. Alles darunter bitte unverändert lassen.
   Schutz: Honeypot, Zeitsperre, Begrenzung pro IP, Prüfung aller Felder,
   Schutz vor Header-Injection, Linkfilter.
   ========================================================================== */

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function antwort(bool $ok, string $msg = '', int $code = 200): void {
  http_response_code($code);
  echo json_encode(['ok' => $ok, 'message' => $msg], JSON_UNESCAPED_UNICODE);
  exit;
}
/* Einzeiliges Feld: Tags, Zeilenumbrüche und Steuerzeichen entfernen, Länge begrenzen */
function feld(string $k, int $max = 120): string {
  $v = (string)($_POST[$k] ?? '');
  $v = strip_tags($v);
  $v = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $v);
  return mb_substr(trim(preg_replace('/\s+/u', ' ', $v)), 0, $max);
}

/* 1. Nur POST */
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') antwort(false, 'Ungültige Anfrage.', 405);

/* 2. Honeypot: Bots füllen das unsichtbare Feld aus → still verwerfen */
if (!empty($_POST['website'])) antwort(true);

/* 3. Zeitsperre: weniger als 4 Sekunden oder älter als 24 Stunden → verwerfen */
$ts = (int)($_POST['ts'] ?? 0);
$alter = time() - $ts;
if ($ts <= 0 || $alter < 4 || $alter > 86400) antwort(false, 'Bitte laden Sie die Seite neu und senden Sie das Formular erneut.', 400);

/* 4. Begrenzung: höchstens 5 Anfragen pro Stunde je IP (IP wird nur als Hash gespeichert) */
$ipHash = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . __FILE__);
$datei  = sys_get_temp_dir() . '/ab_rl_' . substr($ipHash, 0, 32) . '.json';
$liste  = is_file($datei) ? (json_decode((string)@file_get_contents($datei), true) ?: []) : [];
$liste  = array_values(array_filter($liste, fn($t) => $t > time() - 3600));
if (count($liste) >= 5) antwort(false, 'Zu viele Anfragen. Bitte versuchen Sie es später erneut.', 429);

/* 5. Felder lesen und prüfen */
$erlaubtArt     = ['Auszubildende', 'Fachkräfte', 'Mitarbeitende'];
$erlaubtBranche = ['Handwerk','Bau','Gebäudeservice','Elektrotechnik','Kfz & Mechatronik','Industrie & Produktion',
                   'Pflege & Gesundheit','Gastronomie & Hotellerie','Lebensmittel','Handel & Verkauf',
                   'Logistik & Transport','IT & Digitales','Büro & Verwaltung','Landwirtschaft & Garten','Sonstige'];
$erlaubtNiveau  = ['Nach Absprache','A2','B1','B2','C1'];
$erlaubtGespr   = ['Online (Video)','Vor Ort','Egal'];

$d = [
  'Art der Stelle'     => feld('art', 30),
  'Branche'            => feld('branche', 40),
  'Beruf / Tätigkeit'  => feld('beruf', 120),
  'Anzahl Personen'    => feld('anzahl', 3),
  'Deutschniveau'      => feld('niveau', 20),
  'Einsatzort'         => feld('ort', 80),
  'Gewünschter Beginn' => feld('start', 7),
  'Gespräche'          => feld('gespraech', 20),
  'Zeitraum Gespräche' => feld('termin', 160),
  'Unternehmen'        => feld('firma', 120),
  'Ansprechpartner/in' => feld('name', 100),
  'E-Mail'             => feld('email', 160),
  'Telefon'            => feld('telefon', 40),
];
$nachricht = mb_substr(trim(strip_tags((string)($_POST['nachricht'] ?? ''))), 0, 2000);

foreach (['Beruf / Tätigkeit','Einsatzort','Unternehmen','Ansprechpartner/in','E-Mail'] as $p) {
  if ($d[$p] === '') antwort(false, 'Bitte füllen Sie alle Pflichtfelder aus.', 422);
}
if (!in_array($d['Art der Stelle'], $erlaubtArt, true))    antwort(false, 'Bitte wählen Sie die Art der Stelle.', 422);
if (!in_array($d['Branche'], $erlaubtBranche, true))       antwort(false, 'Bitte wählen Sie eine Branche.', 422);
if (!in_array($d['Deutschniveau'], $erlaubtNiveau, true))  $d['Deutschniveau'] = 'Nach Absprache';
if (!in_array($d['Gespräche'], $erlaubtGespr, true))       $d['Gespräche'] = 'Egal';
$anz = filter_var($d['Anzahl Personen'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 50]]);
if ($anz === false) antwort(false, 'Bitte geben Sie eine Anzahl zwischen 1 und 50 an.', 422);
if (!filter_var($d['E-Mail'], FILTER_VALIDATE_EMAIL)) antwort(false, 'Bitte geben Sie eine gültige E-Mail-Adresse an.', 422);
if ($d['Telefon'] !== '' && !preg_match('/^[0-9+()\/\-\s]{5,40}$/', $d['Telefon'])) antwort(false, 'Bitte prüfen Sie die Telefonnummer.', 422);
if ($d['Gewünschter Beginn'] !== '' && !preg_match('/^\d{4}-\d{2}$/', $d['Gewünschter Beginn'])) $d['Gewünschter Beginn'] = '';
if (empty($_POST['dsgvo'])) antwort(false, 'Bitte bestätigen Sie die Datenschutzhinweise.', 422);

/* 6. Linkfilter: mehr als 2 Links im Text → typisch für Spam */
$alles = implode(' ', $d) . ' ' . $nachricht;
if (preg_match_all('~(https?://|www\.)~i', $alles) > 2) antwort(false, 'Bitte entfernen Sie Links aus Ihrer Nachricht.', 422);

/* 7. E-Mail zusammenstellen und senden */
$text = "Neue Anfrage über die Website (Kandidaten aus Marokko)\n\n";
foreach ($d as $k => $v) $text .= str_pad($k . ':', 22) . ($v !== '' ? $v : '–') . "\n";
$text .= "\nWeitere Anforderungen:\n" . ($nachricht !== '' ? $nachricht : '–') . "\n";
$text .= "\n— Gesendet am " . date('d.m.Y H:i') . " Uhr\n";

$betreff = 'Neue Anfrage: ' . $d['Unternehmen'] . ' – ' . $d['Beruf / Tätigkeit'] . ' (' . $anz . ')';
$betreff = '=?UTF-8?B?' . base64_encode($betreff) . '?=';
$kopf  = "From: AtlasBruecke Website <$ABSENDER>\r\n";
$kopf .= "Reply-To: " . $d['E-Mail'] . "\r\n";
$kopf .= "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n";

if (mail($EMPFAENGER, $betreff, $text, $kopf, '-f' . $ABSENDER)) {
  $liste[] = time();
  @file_put_contents($datei, json_encode($liste), LOCK_EX);
  antwort(true);
}
antwort(false, 'Versand fehlgeschlagen. Bitte schreiben Sie uns direkt eine E-Mail.', 500);
