<?php
/**
 * Abfahrts-Assistent - Admin-Oberflaeche
 * Reiter: Einstellungen | Schaubild | MQTT | Einbindung in Loxone | Test | Logdateien
 */

require_once __DIR__ . '/eingaben.php';
eingaben_pruefen(array('cal_idx' => 1, 'cal_loeschen' => 1, 'cal_name' => 1, 'cal_url' => 1, 'ob_adresse' => 1, 'ob_muster' => 1,
    'quiet_from' => 1, 'quiet_on' => 1, 'quiet_to' => 1, 'tts_ziel_art' => 1, 'tts_ziel_ein' => 1, 'tts_ziel_laut' => 1,
    'tts_ziel_loeschen' => 1, 'tts_ziel_sprache' => 1, 'tts_ziel_wo' => 1));
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
// display_errors bleibt aus. In einer ausgelieferten Fassung zeigt es dem
// Bediener Dateipfade und Meldungen, mit denen er nichts anfangen kann - unter
// PHP 8 stand so eine Warnung mitten in der Oberflaeche. Wer sucht, schaut in
// das Fehlerprotokoll des Webservers.
ini_set('display_errors', '0');

/* ==================================================================
 * DIE HANDLER STEHEN VOR lbheader() - DAS IST BAUVORSCHRIFT
 *
 * Stand der Kopf davor, war er beim Aufruf von header() schon geschrieben -
 * "Cannot modify header information", und weder ein Download noch die
 * Umleitung nach einem Absenden haetten funktioniert.
 *
 * Reihenfolge: Bibliothek, Konfiguration, Wachposten, Reiterwahl,
 * ALLE Handler samt Downloads und Umleitung, dann lbheader(), dann HTML.
 * ================================================================== */
/* Bibliothek einbinden - nach dem EIGENEN Ablageort, nicht ueber eine
 * Kandidatenliste. Installiert liegt diese Datei unter
 * <Wurzel>/webfrontend/htmlauth/plugins/<ordner>/, die Bibliothek unter
 * <Wurzel>/webfrontend/html/plugins/<ordner>/ (getrennte Baeume); im
 * entpackten Archiv liegen htmlauth/ und html/ nebeneinander. Bis 1.6.12
 * standen beide in einer Liste, der erste Eintrag mit dirname(__DIR__)
 * dreimal hinauf - aus einem Archiv unter / hiess das
 * //html/plugins/htmlauth/abfahrt_lib.php, und eine fremde Datei dort wurde
 * eingebunden (in WSL gemessen, Pruefung-Abfahrtsassistent-1.6.13, Fall C4).
 * Dazu trug diese Datei eine eigene Wurzelsuche ohne general.json (Fall H3).
 * Wurzel, Ordner und alle Pfade kommen jetzt aus abfahrt_paths(). Bauart
 * ZendureSolarFlow 0.9.26. FEHLT DIE BIBLIOTHEK, WIRD ABGEBROCHEN - mit dem
 * Satz, welche Datei wo erwartet wurde. */
if (basename(dirname(__DIR__)) === 'plugins') {
    $abf_kandidaten = [dirname(dirname(dirname(__DIR__))) . '/html/plugins/' . basename(__DIR__) . '/abfahrt_lib.php'];
} else {
    $abf_kandidaten = [dirname(__DIR__) . '/html/abfahrt_lib.php'];
}
$abf_geladen = false;
foreach ($abf_kandidaten as $abf_cand) {
    if (is_file($abf_cand)) { require_once $abf_cand; $abf_geladen = true; break; }
}
if (!$abf_geladen || !function_exists('abfahrt_config')) {
    header('Content-Type: text/html; charset=utf-8');
    echo '<h2>Abfahrts-Assistent</h2>';
    echo '<p>Die Programmbibliothek <code>abfahrt_lib.php</code> wurde an der '
       . 'erwarteten Stelle nicht gefunden. Bitte das Plugin neu '
       . 'installieren.</p><ul>';
    foreach ($abf_kandidaten as $abf_cand) {
        echo '<li><code>' . htmlspecialchars($abf_cand, ENT_QUOTES, 'UTF-8') . '</code></li>';
    }
    echo '</ul>';
    exit;
}
$abf_p = abfahrt_paths();
$lbhomedir = $abf_p['lbhome'];
$plugindir = $abf_p['plugin'];
if ($lbhomedir !== '') {
    $sdk_system = $lbhomedir . '/libs/phplib/loxberry_system.php';
    $sdk_web = $lbhomedir . '/libs/phplib/loxberry_web.php';
    if (file_exists($sdk_system)) {
        require_once $sdk_system;
        require_once $sdk_web;
    }
}
/* Datenordner und Protokoll aus der Bibliothek - im Archivmodus deren
 * Ersatzpfade im Temp-Ordner, nie die der Anlage (Fall B7). */
$data_dir = $abf_p['data'];
$log_file = abfahrt_logfile(false);
$config_file = $abf_p['config'];

function e($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }

/* ---------- Ergebnis eines Absendens: die Einmalmeldung ----------
 *
 * Jeder Handler endet seit 1.6.10 mit einer Umleitung (HTTP 303) auf die
 * Seite. Bis 1.6.9 wurde die Seite unmittelbar nach dem POST gerendert:
 * ein Neuladen wiederholte die Handlung - ein F5 nach "Merkwort neu
 * wuerfeln" wuerfelte ein zweites und machte die Adressen im Miniserver ein
 * zweites Mal ungueltig. (Regeln/04, "Jeder POST-Handler endet mit einer
 * Umleitung".)
 *
 * Das Ergebnis reist in einer Datei unter data/plugins/<ordner>/, Rechte
 * 0600, und wird NUR beim GET gelesen und dabei geloescht. Aelter als zwei
 * Minuten wird verworfen - sie erschiene sonst als Antwort auf eine
 * Handlung, die niemand ausgeloest hat. */
function abf_flash_datei($data_dir) {
    return rtrim($data_dir, '/') . '/einmalmeldung.json';
}
function abf_flash_schreiben($data_dir, array $inhalt) {
    if (!is_dir($data_dir)) { @mkdir($data_dir, 0775, true); }
    $inhalt['zeit'] = time();
    $js = json_encode($inhalt, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return $js !== false && abfahrt_datei_geheim_schreiben(abf_flash_datei($data_dir), $js);
}
function abf_flash_lesen($data_dir) {
    $f = abf_flash_datei($data_dir);
    if (!is_file($f)) { return array(); }
    $d = json_decode((string) @file_get_contents($f), true);
    @unlink($f);
    if (!is_array($d) || !isset($d['zeit']) || time() - (int) $d['zeit'] > 120) { return array(); }
    return $d;
}
function abf_umleiten($data_dir, $tab, array $inhalt) {
    $inhalt['tab'] = $tab;
    abf_flash_schreiben($data_dir, $inhalt);
    $form = preg_replace('/^tab-/', '', $tab);
    header('Location: index.php?form=' . rawurlencode($form), true, 303);
    exit;
}

/* ---------- X-2: Eingaben nach einer Beanstandung (Welle 2, 30.09.2026) ----------
 *
 * Regeln/04, "Nach einer Beanstandung stehen die eingetippten Werte wieder im
 * Formular". Seit der Umleitung nach jedem POST zeigte der GET nach einer
 * Beanstandung die GESPEICHERTEN Werte; wer drei Felder richtig und eines
 * falsch eingab, tippte alle vier neu.
 *
 * Mit der Einmalmeldung reisen unter 'eingaben' die Felder des EINEN
 * beanstandeten Formulars und die Namen der beanstandeten Felder. Nie mit
 * reisen: der Schluessel des Kartendienstes (api_key), die privaten
 * Kalenderadressen (cal_url[], seit U1 nie in der Seite), Merkwort,
 * Formularmerkmal und die Sprechtoken fuer Alexa-NG (tts_alexa_token,
 * Ansage-2) und Chromecast 4 Lox NG (tts_google_token, Ansage-3) - sie stehen
 * in keiner der beiden Listen unten; ein Sprechtoken kann markiert werden,
 * sein Wert reist nie mit. Ein Wert,
 * der kein gueltiges UTF-8 ist oder laenger als 2100 Byte, reist nicht mit;
 * sein Feld zeigt dann den gespeicherten Wert (und bleibt markiert). */
function abf_eingabe_felder($formular) {
    if ($formular === 'mqtt') {
        return array('mqtt_ein', 'befehle_mqtt_ein', 'mqtt_topic', 'mqtt_vollsend_min', 'haus_abfahrt_ein');     // + Gruppe 18
    }
    if ($formular === 'endpunkt') {     // Gruppe 18 (1.6.31): HTTP-Weg termin.php/termin_say.php
        return array('endpunkt_ein');
    }
    if ($formular === 'settings') {
        return array('cal_name', 'cal_loeschen', 'provider', 'api_key_loeschen', 'home_address',
                     'ignore_locations', 'arrival_min', 'buffer_min', 'lookahead_hours', 'route_departat',
                     'ob_muster', 'ob_adresse', 'ganztags_ein', 'ganztags_zeit', 'tts_mode', 'tts_ip',
                     'tts_port', 'tts_zones', 'tts_volume', 'tts_lang', 'tts_template',
                     'tts_alexa_geraet', 'tts_alexa_laut', 'tts_alexa_token_loeschen',
                     'tts_google_geraet', 'tts_google_laut', 'tts_google_token_loeschen',
                     'tts_sonos_zone', 'tts_sonos_laut', 'ansage_vorlage',     // Nr. 36 b: Felder des Formularblocks
                     'tts_sonox_raum', 'tts_sonox_laut', 'tts_sonox_sprache',     // Gruppe 18 (1.6.31): SonoX (Modul 1.1.4)
                     'tts_ziel_art', 'tts_ziel_wo', 'tts_ziel_laut', 'tts_ziel_sprache',     // 1.6.33: Tabelle der weiteren
                     'tts_ziel_ein', 'tts_ziel_loeschen',                                    // Ziele (Modul 1.2.0)
                     'ansage_tafel_ein', 'ansage_tafel_namen',                               // 1.6.38: die Tafel reist mit (Stamm 1.4.1)
                     'anwesenheit_ein', 'abfuhr_satz_ein',                        // Gruppe 18: Haus-Themen (Abnehmer)
                     'reichweite_ein', 'reichweite_fahrzeuge', 'reichweite_reserve', 'reichweite_ansage_ein',     // 1.6.45
                     'notify_audio', 'notify_push', 'quiet_push', 'quiet_on', 'quiet_from', 'quiet_to');
    }
    return array();
}
/* Ein einzelner Wert, der mitreisen darf: Zeichenkette, UTF-8, hoechstens 2100 Byte. */
function abf_eingabe_tauglich($w) {
    return is_string($w) && strlen($w) <= 2100 && preg_match('//u', $w) === 1;
}
/* Ein Feld beanstanden (Name, bei Tabellenzeilen mit Index); ohne Argument die Liste. */
function abf_bean($feld = null, $idx = null) {
    static $liste = array();
    if ($feld !== null) {
        $n = (string) $feld . ($idx !== null ? '[' . (int) $idx . ']' : '');
        if (!in_array($n, $liste, true)) { $liste[] = $n; }
    }
    return $liste;
}
/* Welche Formularfelder gehoeren zu einem abgewiesenen Wert? Die Gruppen tts
 * und quiet werden je Unterfeld mit DERSELBEN Pruefung (abfahrt_wert_pruefen)
 * nachgesehen; Kalender und Ortsbuch markiert der Handler zeilenweise. */
function abf_bean_aus_wert($schluessel, $wert) {
    $g = '';
    if ($schluessel === 'tts' && is_array($wert)) {
        foreach ($wert as $uk => $uw) {
            if (abfahrt_wert_pruefen('tts', array($uk => $uw), $g) === null) { abf_bean('tts_' . $uk); }
        }
        return;
    }
    if ($schluessel === 'quiet' && is_array($wert)) {
        foreach ($wert as $tag => $zeile) {
            foreach ((is_array($zeile) ? $zeile : array()) as $uk => $uw) {
                if (abfahrt_wert_pruefen('quiet', array($tag => array($uk => $uw)), $g) === null) {
                    abf_bean('quiet_' . $uk, $tag);
                }
            }
        }
        return;
    }
    if ($schluessel === 'calendars' || $schluessel === 'ortsbuch') { return; }
    abf_bean($schluessel);
}
/* Die Eingaben eines Formulars aus $_POST sammeln - nur die Felder der Liste. */
function abf_eingaben_sammeln($formular) {
    $werte = array();
    foreach (abf_eingabe_felder($formular) as $f) {
        if (!isset($_POST[$f])) { continue; }
        $w = $_POST[$f];
        if (is_array($w)) {
            $zeilen = array();
            foreach ($w as $k => $v) {
                if (count($zeilen) >= 12 || !preg_match('/^\d{1,2}\z/', (string) $k)) { continue; }
                if (abf_eingabe_tauglich($v)) { $zeilen[(string) (int) $k] = $v; }
            }
            $werte[$f] = $zeilen;
        } elseif (abf_eingabe_tauglich($w)) {
            $werte[$f] = $w;
        }
    }
    $erneut = abf_geheim_erneut();     // vor abf_bean(): markiert mit
    return array('formular' => $formular, 'werte' => $werte, 'falsch' => abf_bean(), 'erneut' => $erneut);
}
/* Geheime Felder, in die bei einer Beanstandung etwas eingetippt war. Ihr Wert
 * reist nie mit; bis 1.6.21 ging er still verloren - der Name eines neuen
 * Kalenders stand wieder da, die Adresse nicht, und das naechste Speichern
 * legte einen Kalender ohne Adresse an (Pruefung 02.10.2026, Nr. 27e). Jetzt
 * wird jedes solche Feld markiert und traegt "bitte erneut eintragen". */
function abf_geheim_erneut()
{
    $liste = array();
    $urls = isset($_POST['cal_url']) && is_array($_POST['cal_url']) ? $_POST['cal_url'] : array();
    foreach ($urls as $k => $v) {
        if (preg_match('/^\d{1,2}\z/', (string) $k) && (int) $k < 10 && is_string($v) && trim($v) !== '') {
            $liste[] = 'cal_url[' . (int) $k . ']';
        }
    }
    foreach (array('api_key', 'tts_alexa_token', 'tts_google_token') as $f) {
        if (isset($_POST[$f]) && is_string($_POST[$f]) && trim($_POST[$f]) !== '') { $liste[] = $f; }
    }
    foreach ($liste as $n) {
        if (preg_match('/^([a-z_]+)\[(\d+)\]\z/', $n, $m)) { abf_bean($m[1], (int) $m[2]); } else { abf_bean($n); }
    }
    return $liste;
}
/* Ist dieses geheime Feld nach der Beanstandung neu einzutragen? */
function abf_erneut($feld, $idx = null)
{
    $e = abf_eingaben();
    $n = (string) $feld . ($idx !== null ? '[' . (int) $idx . ']' : '');
    return $e !== null && isset($e['erneut']) && in_array($n, $e['erneut'], true);
}
/* Beim GET: die Eingaben aus der Einmalmeldung pruefen (Form, Felder der
 * Liste, nichts anderes) und fuer die Seite ablegen. */
function abf_eingaben($setzen = null) {
    static $e = null;
    if ($setzen !== null) {
        $e = null;
        if (is_array($setzen) && isset($setzen['formular'], $setzen['werte'], $setzen['falsch'])
            && is_string($setzen['formular']) && is_array($setzen['werte']) && is_array($setzen['falsch'])) {
            $erlaubt = abf_eingabe_felder($setzen['formular']);
            $werte = array();
            foreach ($setzen['werte'] as $f => $w) {
                if (!in_array((string) $f, $erlaubt, true)) { continue; }
                if (is_array($w)) {
                    $werte[$f] = array();
                    foreach ($w as $k => $v) { if (abf_eingabe_tauglich($v)) { $werte[$f][(string) $k] = $v; } }
                } elseif (abf_eingabe_tauglich($w)) {
                    $werte[$f] = $w;
                }
            }
            $falsch = array();
            foreach ($setzen['falsch'] as $n) {
                if (is_string($n) && preg_match('/^[a-z_]+(\[\d{1,2}\])?\z/', $n)) { $falsch[] = $n; }
            }
            $erneut = array();
            if (isset($setzen['erneut']) && is_array($setzen['erneut'])) {
                foreach ($setzen['erneut'] as $n) {
                    if (is_string($n) && preg_match('/^(cal_url\[\d\]|api_key|tts_alexa_token|tts_google_token)\z/', $n)) { $erneut[] = $n; }
                }
            }
            if ($erlaubt) { $e = array('formular' => $setzen['formular'], 'werte' => $werte, 'falsch' => $falsch, 'erneut' => $erneut); }
        }
    }
    return $e;
}
/* Gilt fuer dieses Feld eine Eingabe? Nur, wenn es zum beanstandeten Formular gehoert. */
function abf_eingabe_aktiv($feld) {
    $e = abf_eingaben();
    return $e !== null && in_array($feld, abf_eingabe_felder($e['formular']), true);
}
/* Wert eines Textfelds: die Eingabe, sonst der gespeicherte Wert. */
function abf_w($feld, $gespeichert, $idx = null) {
    if (abf_eingabe_aktiv($feld)) {
        $e = abf_eingaben();
        $w = isset($e['werte'][$feld]) ? $e['werte'][$feld] : null;
        if ($idx !== null) { $w = (is_array($w) && isset($w[(string) (int) $idx])) ? $w[(string) (int) $idx] : null; }
        if (is_string($w)) { return $w; }
    }
    return (string) $gespeichert;
}
/* Haken: nach einer Beanstandung so, wie er abgeschickt wurde. */
function abf_h($feld, $gespeichert, $idx = null) {
    if (!abf_eingabe_aktiv($feld)) { return (bool) $gespeichert; }
    $e = abf_eingaben();
    $w = isset($e['werte'][$feld]) ? $e['werte'][$feld] : null;
    if ($idx !== null) { return is_array($w) && isset($w[(string) (int) $idx]); }
    return $w !== null;
}
/* Markierung eines beanstandeten Felds (Attribute, schon maskiert). */
function abf_m($feld, $idx = null) {
    $e = abf_eingaben();
    $n = (string) $feld . ($idx !== null ? '[' . (int) $idx . ']' : '');
    return ($e !== null && in_array($n, $e['falsch'], true)) ? ' class="sm-beanstandet" aria-invalid="true"' : '';
}

/* ---------- Schutz gegen seitenfremd ausgeloeste Formulare ----------
 *
 * htmlauth schuetzt gegen den unangemeldeten Aufruf - nicht dagegen, dass der
 * Browser eines angemeldeten Bedieners ein Formular abschickt, das auf einer
 * fremden Seite steht.
 *
 * Bis 1.6.21 war das Merkmal ein HMAC ueber das Merkwort - fest, ohne Ablauf,
 * und das Merkwort steht im Loxone-Projekt, in jeder Sicherung, in jeder
 * termin_say.php?token=...-Adresse und in den Zugriffsprotokollen. Wer es
 * kannte, konnte das Merkmal ausrechnen, und weil der Browser die
 * Basic-Anmeldung auch bei seitenfremden Formularen mitschickt, konnte eine
 * fremde Seite speichern, zurueckspielen und das Merkwort neu wuerfeln
 * (Pruefung 02.10.2026, Nr. 4). Jetzt gilt ein eigenes Zufallsgeheimnis
 * (32 Byte) unter data/plugins/<ordner>/formgeheimnis, Rechte 0600 - nicht
 * in abfahrt.json, also weder in "Einstellungen sichern" noch in der
 * Zweitschrift. Ein Update raeumt data/ und damit das Geheimnis; ein danach
 * abgeschicktes, noch offenes Formular wird einmal abgewiesen. Laesst es sich
 * weder lesen noch anlegen, wird JEDES Formular abgewiesen (fail closed).
 * Dazu: steht Origin oder Referer im Aufruf, muss der Rechner zur Seite
 * passen. */
function abf_formgeheimnis()
{
    static $g = null;
    if ($g !== null) { return $g; }
    $p = abfahrt_paths();
    $datei = rtrim($p['data'], '/') . '/formgeheimnis';
    $lesen = function () use ($datei) {
        clearstatcache(true, $datei);
        if (!is_file($datei)) { return ''; }
        $w = trim((string) @file_get_contents($datei));
        if (!preg_match('/^[0-9a-f]{64}\z/', $w)) { return ''; }
        if ((@fileperms($datei) & 0077) !== 0) { @chmod($datei, 0600); }
        return $w;
    };
    $w = $lesen();
    if ($w === '' && function_exists('random_bytes')) {
        try { $neu = bin2hex(random_bytes(32)); } catch (Exception $ex) { $neu = ''; }
        if ($neu !== '') {
            /* Unteilbar und ohne Ueberschreiben: Nebendatei mit 0600, dann
             * link() - das scheitert, wenn ein zweiter Aufruf schneller war,
             * und es gilt dessen Geheimnis. Nur eine unbrauchbare Datei wird
             * ersetzt. */
            $verz = dirname($datei);
            if (!is_dir($verz)) { @mkdir($verz, 0775, true); }
            $neben = $datei . '.' . getmypid() . '.neu';
            if (@file_put_contents($neben, '') !== false) {
                @chmod($neben, 0600);
                if (@file_put_contents($neben, $neu) === strlen($neu)) {
                    if (!is_file($datei)) { @link($neben, $datei); }
                    $w = $lesen();
                    if ($w === '') {
                        @rename($neben, $datei);
                        $w = $lesen();
                    }
                }
                if (is_file($neben)) { @unlink($neben); }
            }
        }
    }
    $g = $w;
    return $g;
}
/* Der Parameter bleibt fuer die Aufrufer im HTML; das Merkwort geht nicht mehr ein. */
function abf_formtoken(array $cfg)
{
    $geheim = abf_formgeheimnis();
    if ($geheim === '') { return ''; }
    return hash_hmac('sha256', 'abfahrt-formular-v2', $geheim);
}
/* Rechner und, falls genannt, Port aus Origin/Referer bzw. Host. */
function abf_rechner_teile($wert, $mit_schema)
{
    $wert = trim((string) $wert);
    if ($mit_schema) {
        $u = @parse_url($wert);
        if (!is_array($u) || !isset($u['host'])) { return null; }
        return array(strtolower($u['host']), isset($u['port']) ? (int) $u['port'] : 0);
    }
    if (!preg_match('/^(\[[0-9a-fA-F:.]+\]|[^:\[\]]+)(?::(\d{1,5}))?\z/', $wert, $m)) { return null; }
    return array(strtolower($m[1]), isset($m[2]) ? (int) $m[2] : 0);
}
/* Steht Origin (sonst Referer) im Aufruf, muss der Rechner zu Host passen -
 * oder zu X-Forwarded-Host hinter einem Vorschaltrechner; den Kopf kann ein
 * seitenfremdes Formular nicht setzen. Ports zaehlen nur, wenn beide Seiten
 * einen nennen (ein TLS-Vorschaltrechner aendert sie). Fehlen beide Koepfe,
 * entscheidet das Merkmal allein. */
function abf_herkunft_ok()
{
    $quelle = '';
    if (isset($_SERVER['HTTP_ORIGIN']) && (string) $_SERVER['HTTP_ORIGIN'] !== '') {
        $quelle = (string) $_SERVER['HTTP_ORIGIN'];
    } elseif (isset($_SERVER['HTTP_REFERER']) && (string) $_SERVER['HTTP_REFERER'] !== '') {
        $quelle = (string) $_SERVER['HTTP_REFERER'];
    }
    if ($quelle === '') { return true; }
    $von = abf_rechner_teile($quelle, true);     // auch "null" landet hier und wird abgewiesen
    if ($von === null) { return false; }
    $ziele = array();
    if (isset($_SERVER['HTTP_HOST'])) { $ziele[] = (string) $_SERVER['HTTP_HOST']; }
    if (isset($_SERVER['HTTP_X_FORWARDED_HOST'])) {
        $ziele[] = trim(explode(',', (string) $_SERVER['HTTP_X_FORWARDED_HOST'])[0]);
    }
    foreach ($ziele as $ziel) {
        $an = abf_rechner_teile($ziel, false);
        if ($an === null || $an[0] !== $von[0]) { continue; }
        if ($an[1] > 0 && $von[1] > 0 && $an[1] !== $von[1]) { continue; }
        return true;
    }
    return false;
}
function abf_formtoken_ok(array $cfg)
{
    $soll = abf_formtoken($cfg);
    $ist = (isset($_POST['formtoken']) && is_string($_POST['formtoken'])) ? $_POST['formtoken'] : '';
    if ($ist === '' || $soll === '') { return false; }
    return hash_equals($soll, $ist) && abf_herkunft_ok();
}
/* Warum der Wachposten abwies - fuer die Meldung. */
function abf_formtoken_grund()
{
    if (abf_post_zu_gross()) { return abf_upload_grenze_text(); }
    if (abf_formgeheimnis() === '') { return abfahrt_t('MELDUNG.FORMGEHEIMNIS_FEHLT'); }
    if (!abf_herkunft_ok()) { return abfahrt_t('MELDUNG.FORM_FREMD'); }
    return abfahrt_t('MELDUNG.FORMTOKEN');
}
/* Ueberschreitet ein Absenden post_max_size, verwirft PHP $_POST UND $_FILES
 * ganz. Bis 1.6.21 hiess das "Einmalmerkmal fehlte" (Pruefung 02.10.2026,
 * Nr. 27f). */
function abf_post_zu_gross()
{
    return isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST'
        && isset($_SERVER['CONTENT_LENGTH']) && (int) $_SERVER['CONTENT_LENGTH'] > 0
        && empty($_POST) && empty($_FILES);
}
function abf_upload_grenze_text()
{
    return sprintf(abfahrt_t('TEXT.SICH_UPLOAD_GRENZE'), (string) ini_get('post_max_size'),
                   (string) ini_get('upload_max_filesize'));
}

/* Drei Stellen gehoeren immer zusammen: Reiterleiste, Bereich (sm-seite mit
   gleicher id) und diese Positivliste. */
$abf_muster = '/^tab-(settings|schaubild|mqtt|loxone|test|log)\z/';
$abf_methode = isset($_SERVER['REQUEST_METHOD']) ? (string) $_SERVER['REQUEST_METHOD'] : 'GET';
$abf_post = ($abf_methode === 'POST');
$active_tab = ($abf_post && isset($_POST['activetab']) && is_string($_POST['activetab'])
               && preg_match($abf_muster, $_POST['activetab']))
            ? $_POST['activetab'] : 'tab-settings';
if (isset($_GET['form']) && is_string($_GET['form'])
    && preg_match($abf_muster, 'tab-' . $_GET['form'])) {
    $active_tab = 'tab-' . $_GET['form'];
}

/* ---------- Konfiguration pruefen und heilen ----------
 *
 * Entscheidet nach INHALT (Merkwort vorhanden?), nicht nach Form - siehe
 * abfahrt_config_heilen() in der Bibliothek. Bis 1.6.9 stand hier "fehlt,
 * leer oder {}": eine halb geschriebene Datei fiel durch, und weiter unten
 * wurde ueber ihr die Werkseinstellung samt neuem Merkwort geschrieben -
 * gemessen am 06.09.2026, auch die Zweitschrift war danach ueberschrieben. */
$abf_heilmeldungen = abfahrt_config_heilen();

/* Merkwort fuer die beiden ausloesenden Aufrufe. Wird beim ersten Oeffnen der
 * Oberflaeche erzeugt und danach NIE wieder angefasst - sonst wuerden einmal
 * eingetragene Loxone-Adressen ungueltig.
 *
 * Entschieden wird an der ROHEN Datei (Hausstandard: array_key_exists statt
 * empty), nicht an der vervollstaendigten Konfiguration: dort steht das
 * Merkwort immer, notfalls leer aus den Vorgaben. Und nie ueber einer Datei,
 * die sich nicht lesen liess - die hat abfahrt_config_heilen() beiseite
 * gelegt; liess sie sich nicht verschieben, wird hier nichts geschrieben. */
list($abf_roh, $abf_rohzustand) = abfahrt_config_roh();
/* 1.6.48 (Lade-Beanstandungen, Regeln/05, Entscheidung des Hausherrn 24.11.2026 Punkt 1): ein neues Merkwort nur,
 * wenn der SCHLUESSEL fehlt; ein vorhandenes - auch leer oder kein Text - wird nie ersetzt (das Formularmerkmal haengt
 * hier am eigenen formgeheimnis, nicht am Merkwort). Bis hier entstand auch bei '' ein neues. */
$abf_hat_token = is_array($abf_roh) && array_key_exists('aktionstoken', $abf_roh);
if (!$abf_hat_token && $abf_rohzustand !== 'kaputt' && $abf_rohzustand !== 'unlesbar') {
    $abf_neu = abfahrt_config();
    $abf_neu['aktionstoken'] = abfahrt_token_erzeugen();
    if (abfahrt_config_speichern($abf_neu)) {
        abfahrt_log('Konfiguration: Merkwort neu angelegt (keines vorhanden).');
    }
}
$abfcfg = abfahrt_config();

/* ---------- Wachposten ---------- */
if ($abf_post && !abf_formtoken_ok($abfcfg)) {
    /* Doppelt gesichert: kein Handler darf mehr laufen, auch wenn die
     * Umleitung einmal nicht beendete. Die Zuweisung ist ausserdem die Form,
     * an der wachposten_pruefen.py die Wache erkennt. */
    $abf_post = false;
    abf_umleiten($data_dir, $active_tab, array('fehler' => abf_formtoken_grund()));
}

// ---------- Loxone-Vorlage herunterladen (Download: keine Umleitung) ----------
if ($abf_post && isset($_POST['download'])) {
    $host = isset($_SERVER['HTTP_HOST']) ? (string) $_SERVER['HTTP_HOST'] : '';
    $host = $host !== '' ? preg_replace('/[^A-Za-z0-9\.\-:]/', '', $host) : '';
    /* U7: download=xml_out ist die Vorlage der Steuerbefehle (Ansage mit
     * Merkwort), sonst die Eingangsvorlage wie bisher. Gruppe 2 / MQTT (1.6.30): download=xml_mqtt ist die Vorlage
     * der MQTT-Befehle (bb_vorlage(), eigener Ausgang an den UDP-Eingang des Gateways, kein Merkwort). */
    if (is_string($_POST['download']) && $_POST['download'] === 'xml_mqtt') {
        $v = abfahrt_befehle_vorlage($host);
        if ($v === null) {
            abf_umleiten($data_dir, 'tab-loxone', array('fehler' => abfahrt_t('LOX.S5_KEINE')));
        }
    } else {
        $v = (is_string($_POST['download']) && $_POST['download'] === 'xml_out')
           ? abfahrt_vorlage_ausgang($host) : abfahrt_vorlage($host);
    }
    while (ob_get_level() > 0) { @ob_end_clean(); }
    header('Content-Type: application/x-download');
    header('Content-Disposition: attachment; filename="' . $v[0] . '"');
    header('Content-Length: ' . strlen($v[1]));
    echo $v[1];
    exit;
}

/* ---------------- Einstellungen sichern (Download) ----------------
 * Ausgegeben wird die VOLLE Konfiguration - samt Aktionstoken, aber ohne die
 * Sprechtoken fuer Alexa-NG (Ansage-2) und Chromecast 4 Lox NG (Ansage-3,
 * abfahrt_sicherung_bauen()). Seit 1.6.41 baut das gemeinsame Sicherungsmodul
 * Kopf und Inhalt: _hinweis, _plugin, _fassung (aus der Plugin-Datenbank bzw.
 * der plugin.cfg), _stand und bei Bedarf _warnung. */
if ($abf_post && isset($_POST['abfahrt_sichern'])) {
    $abfahrt_js = abfahrt_sicherung_bauen(abfahrt_config());
    if ($abfahrt_js !== '') {
        while (ob_get_level() > 0) { @ob_end_clean(); }
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');     // Gruppe 18 (1.6.31, F4): die Datei traegt Merkwort und Kartendienst-Schluessel
        header('Content-Disposition: attachment; filename="abfahrtsassistent_einstellungen_'
               . date('Ymd_His') . '.json"');
        echo $abfahrt_js;
        exit;
    }
    abf_umleiten($data_dir, 'tab-settings', array('hinweise' => array(abfahrt_t('TEXT.SICH_SCHREIBFEHLER'))));
}

// ---------- Audio-Server suchen ----------
/* U3 (Durchgang 29.09.2026): Der Knopf sitzt im Einstellungsformular und
 * laeuft deshalb durch den Speichern-Zweig weiter unten - erst wird
 * gespeichert wie bei "Neu einlesen", dann gesucht. Bis 1.6.15 stand hier ein
 * eigener Zweig, der nur suchte und umleitete: alle ungespeicherten Eingaben
 * gingen still verloren (gemessen, Oberflaechen-Pruefer 3). */

// ---------- Selbsttest des Merkworts (loest nichts aus) ----------
/* Drei Ausgaenge (Regeln/04): die richtige Antwort, eine andere Antwort, gar
 * keine. "Konnte nicht messen" darf weder wie "in Ordnung" noch wie ein
 * Fehler aussehen. */
if ($abf_post && isset($_POST['selftest'])) {
    $abf_url = abfahrt_lokal_url('/plugins/' . $plugindir . '/termin.php?selftest=1&token='
                                 . rawurlencode((string) $abfcfg['aktionstoken']));
    $abf_grund = '';
    $abf_status = 0;
    $abf_antw = abfahrt_http_get($abf_url, 8, $abf_grund, $abf_status);
    if ($abf_antw !== false && strpos((string) $abf_antw, 'SELFTEST;OK=1') === 0) {
        $abf_st = array('stufe' => 1, 'text' => sprintf(abfahrt_t('MELDUNG.SELFTEST_OK'), trim((string) $abf_antw)));
    } elseif ($abf_status > 0) {
        $abf_st = array('stufe' => 0, 'text' => sprintf(abfahrt_t('MELDUNG.SELFTEST_FALSCH'), $abf_status,
                         trim((string) $abf_antw) !== '' ? trim((string) $abf_antw) : $abf_grund));
    } else {
        $abf_st = array('stufe' => -1, 'text' => sprintf(abfahrt_t('MELDUNG.SELFTEST_UNKLAR'),
                         $abf_grund !== '' ? $abf_grund : '?'));
    }
    abf_umleiten($data_dir, 'tab-test', array('selftest' => $abf_st));
}

// ---------- Testansage (Nr. 36 b, Stufe 2) ----------
/* Spricht einen festen Satz (ansage_testansage(), aus der Sprachdatei) ueber die
 * gespeicherte Ausgabeart - fuer jede Art, nicht mehr nur fuer Google - und zeigt das
 * Ergebnis (nie Token oder Text). Sperrzeiten und Haken gelten hier nicht (wie bisher
 * "Ansage jetzt ausloesen" mit force=1, das bis 1.6.22 ein Verweis mit dem Merkwort war:
 * F5 sprach erneut, Entwurf B6). Endet wie jeder Handler mit der Umleitung. */
/* Welle Mehrfach-Ziele (Sprachmodul 1.2.1): die Knoepfe "Testansage an Ziel n" schicken ansage_test_ziel=n - es spricht
 * nur dieses Ziel; der bisherige Knopf spricht an alle Ziele gleichzeitig. Eine unbrauchbare Nummer spricht nichts. */
/* 1.6.48: Testmeldung an SignalBot (Knopf unter den Ansage-Regeln). */
if ($abf_post && isset($_POST['meld_test'])) {
    list($meld_ok, $meld_satz) = abfahrt_meld_test();
    if ($meld_ok) { abf_umleiten($data_dir, 'tab-settings', array('meldung' => $meld_satz)); } else { abf_umleiten($data_dir, 'tab-settings', array('hinweise' => array($meld_satz))); }
}
if ($abf_post && (isset($_POST['ansage_test']) || isset($_POST['ansage_test_ziel']))) {
    $abf_tk = abfahrt_ansage_k();
    $abf_tnur = (isset($_POST['ansage_test_ziel']) && abfahrt_mit_zielen()) ? ansage_test_ziel($_POST) : 0;
    if (isset($_POST['ansage_test_ziel']) && $abf_tnur === 0) {
        $abf_tr = array('stand' => 0, 'kennung' => 'ZIEL_UNBEKANNT|-', 'art' => '-', 'http' => 0, 'zeile' => '', 'zeichen' => 0);
    } elseif ($abf_tnur >= 1) {
        $abf_tr = ansage_testansage(abfahrt_ansage_vor_ort($abfcfg), $abf_tk, $abf_tnur);
    } else {
        $abf_tr = ansage_testansage(abfahrt_ansage_vor_ort($abfcfg), $abf_tk);
    }
    abfahrt_log('Testansage' . ($abf_tnur >= 1 ? ' an Ziel ' . $abf_tnur : '') . ': ' . ansage_kurz($abf_tr));
    if ($abf_tr['stand'] === 1) {
        $abf_ate = array('stufe' => 1, 'text' => abfahrt_t('TTS.M_TEST_OK'));
    } elseif ($abf_tr['kennung'] === 'AUS') {
        $abf_ate = array('stufe' => 0, 'text' => abfahrt_t('TTS.M_TEST_AUS'));
    } else {
        $abf_ate = array('stufe' => 0, 'text' => sprintf(abfahrt_t('TTS.M_TEST_FEHL'),
                                                         ansage_kennung_text($abf_tr['kennung'], $abf_tk)));
    }
    abf_umleiten($data_dir, 'tab-test', array('ansage_test' => $abf_ate));
}

// ---------- Koordinaten verwerfen ----------
if ($abf_post && isset($_POST['geo_verwerfen'])) {
    abf_umleiten($data_dir, 'tab-test', array('meldung' =>
        sprintf(abfahrt_t('MELDUNG.GEO_VERWORFEN'), abfahrt_geo_verwerfen())));
}

// ---------- Merkwort neu wuerfeln ----------
if ($abf_post && isset($_POST['token_neu'])) {
    $abf_cfg0 = abfahrt_config();
    $abf_cfg0['aktionstoken'] = abfahrt_token_erzeugen();
    if (abfahrt_config_speichern($abf_cfg0)) {
        abfahrt_log('Konfiguration: Merkwort auf Wunsch neu gewuerfelt.');
        abf_umleiten($data_dir, 'tab-test', array('meldung' => abfahrt_t('MELDUNG.TOKEN_NEU')));
    }
    abf_umleiten($data_dir, 'tab-test', array('fehler' => sprintf(abfahrt_t('MELDUNG.SPEICHERN_FEHL'), $config_file)));
}

// ---------- Kalender durchsehen ----------
if ($abf_post && isset($_POST['kal_diagnose'])) {
    abf_umleiten($data_dir, 'tab-test', array('kaldiag' => abfahrt_kalender_diagnose($abfcfg)));
}

// ---------- Log leeren ----------
if ($abf_post && isset($_POST['clearlog'])) {
    $abf_ok = @file_put_contents($log_file, '[' . date('Y-m-d H:i:s') . "] Log geleert (Admin-Oberflaeche)\n") !== false;
    abf_umleiten($data_dir, 'tab-log', $abf_ok ? array() : array('fehler' => abfahrt_t('MELDUNG.LOG_FEHL')));
}

/* Einen Wert aus dem Formular pruefen - mit denselben Grenzen wie beim
 * Zurueckspielen und beim Lesen (abfahrt_wert_pruefen()). Ein abgewiesener
 * Wert wird GEMELDET, und es bleibt der bisherige stehen. Bis 1.6.9 klemmte
 * der Handler still (max/min) und trug eigene Rueckfallwerte, die mit der
 * Vorgabenliste der Bibliothek uebereinstimmen mussten, ohne dass etwas das
 * pruefte. */
function abf_feld(array &$ziel, array $alt, $schluessel, $wert, array &$hinweise) {
    $grund = '';
    $gut = abfahrt_wert_pruefen($schluessel, $wert, $grund);
    /* 1.6.48 (Entscheidung des Hausherrn 23.11.2026 "Nur gemeinsame Bereiche", Regeln/07): kein Praefix auf einem
     * gemeinsamen Bereich unter haus/ - nur hier und beim Zurueckspielen, nicht in der Pruefung beim Lesen der
     * Konfiguration: ein schon gespeichertes bleibt in Betrieb, der Reiter Test meldet es. */
    if ($gut !== null && $schluessel === 'mqtt_topic' && hb_bereich($gut) !== ''
        && $gut !== (string) $alt[$schluessel]) {   // nur NEUE Eingaben: ein schon gespeichertes Praefix sperrt das Speichern
        // des Reiters nicht (Regeln/07; Bauart Einspeisebremse 0.9.25)
        $hinweise[] = sprintf(abfahrt_t('HAUSBEREICH.FEHLER'), $gut, hb_bereich($gut));
        abf_bean_aus_wert($schluessel, $wert);     // X-2
        $ziel[$schluessel] = $alt[$schluessel];
        return false;
    }
    if ($gut === null) {
        $hinweise[] = sprintf(abfahrt_t('MELDUNG.FELD_ABGEWIESEN'), abfahrt_t('FELDNAME.' . strtoupper($schluessel)),
                              abfahrt_grund_text($grund));     // U5
        abf_bean_aus_wert($schluessel, $wert);     // X-2
        $ziel[$schluessel] = $alt[$schluessel];
        return false;
    }
    $ziel[$schluessel] = $gut;
    return true;
}

/* 1.6.45: Was nach dem Speichern des MQTT-Formulars und nach dem Zurueckspielen einer Sicherung gleich geschieht -
 * bis 1.6.44 stand der Block an beiden Stellen woertlich (Hinweis eines fremden Pruefers 21.11.2026, gemessen).
 *  - Wie beim MQTT-Formular (M1) unter dem BISHERIGEN Praefix raeumen, wenn das Praefix wechselt oder MQTT abschaltet.
 *  - M5: die Abo-Datei des Gateways auf das (neue) Praefix nachfuehren.
 *  - Gruppe 2 / MQTT (1.6.30; Entwurf aa 3, Bauart FerienFeiertage 1.2.27): die Befehlsbruecke sofort schalten -
 *    starten, wenn Haken und MQTT an sind, sonst anhalten. Der Waechter im Minutenlauf startet nach einem Start
 *    hoechstens alle 600 s neu; ohne den Direktstart liefe die Bruecke nach dem Einschalten bis zu 10 Minuten nicht.
 *    Eine laufende Bruecke liest Haken und Praefix spaetestens alle 30 s selbst.
 *  - Gruppe 18 (2.5): die Haus-Themen nachziehen.
 * $zusatz haengt an der Protokollzeile (' (Sicherung)' beim Zurueckspielen). */
function abf_mqtt_nachziehen(array $vorher, array $nach, array &$hw, $zusatz)
{
    $wechsel = ((string) $nach['mqtt_topic'] !== (string) $vorher['mqtt_topic']);
    $aus = (!empty($vorher['mqtt_ein']) && empty($nach['mqtt_ein']));
    if ($wechsel || $aus) {
        $x = abfahrt_mqtt_praefix_raeumen((string) $vorher['mqtt_topic'], $aus ? 'aus' : 'wechsel');
        if ($x !== '') { $hw[] = $x; }
    }
    abfahrt_abo_datei($nach['mqtt_topic'], true);
    if ((int) $nach['befehle_mqtt_ein'] !== (int) $vorher['befehle_mqtt_ein']) {
        abfahrt_log('Befehle ueber MQTT ' . ($nach['befehle_mqtt_ein'] ? 'eingeschaltet' : 'ausgeschaltet') . $zusatz . '.');
    }
    list($brc, $bart, $baus) = abfahrt_bruecke_schalten($nach);
    if ($bart === 'start' && $brc === 0) {
        $hw[] = abfahrt_t('BEFEHL.M_EIN');
    } elseif ($bart === 'start') {
        $hw[] = sprintf(abfahrt_t('BEFEHL.M_START_FEHL'), $baus);
    } elseif ($bart === 'stop' && $brc === 0) {
        $hw[] = abfahrt_t('BEFEHL.M_AUS');
    } elseif ($bart === 'stop') {
        $hw[] = sprintf(abfahrt_t('BEFEHL.M_STOP_FEHL'), $baus);
    } elseif (!empty($nach['befehle_mqtt_ein']) && empty($nach['mqtt_ein'])) {
        $hw[] = abfahrt_t('BEFEHL.P_MQTT_AUS');
    }
    abf_haus_nachziehen($vorher, $nach, $hw);
}

/* Gruppe 18 (1.6.31; Entwurf G18 2.5, F-E16): den Anbieter haus/abfahrt nachziehen, wenn sich Haken oder MQTT
 * aendern. Eingeschaltet: Merker weg, der naechste Lauf sendet vollstaendig. Ausgeschaltet (oder ein frueherer
 * Abraeumversuch blieb offen, Merker _haus_frueher): haus/abfahrt/in_min abraeumen und ruecklesen; bleibt es offen, steht
 * _haus_frueher = 1 in der Konfiguration (die Deinstallation raeumt dann noch einmal), sonst wird er entfernt. */
function abf_haus_nachziehen(array $alt, array $neu, array &$hw)
{
    $war = !empty($alt['haus_abfahrt_ein']) && !empty($alt['mqtt_ein']);
    $ist = !empty($neu['haus_abfahrt_ein']) && !empty($neu['mqtt_ein']);
    $tmp = abfahrt_tmpdir(false);
    if ($ist && !$war) {
        if (is_file($tmp . '/haus_letzte.json')) { @unlink($tmp . '/haus_letzte.json'); }
        abfahrt_log('Haus-Thema haus/abfahrt: eingeschaltet - der naechste Minutenlauf sendet vollstaendig.');
        return;
    }
    if ($ist || (!$war && empty($alt['_haus_frueher']) && empty($neu['_haus_frueher']))) { return; }
    foreach (array('haus_letzte.json', 'haus_anbieter.json') as $f) {
        if (is_file($tmp . '/' . $f)) { @unlink($tmp . '/' . $f); }
    }
    $z = abfahrt_haus_abraeumen();
    $hw[] = abfahrt_haus_abraeumen_text($z);
    abfahrt_log('Haus-Thema haus/abfahrt: ausgeschaltet, Abraeumen: ' . $z . '.');
    $frueher = !in_array($z, array('nichts', 'geleert'), true);
    $c = abfahrt_config();
    if (!empty($c['_haus_frueher']) !== $frueher) {
        if ($frueher) { $c['_haus_frueher'] = 1; } else { unset($c['_haus_frueher']); }
        abfahrt_config_speichern($c);
    }
}

// ---------- Speichern: HTTP-Weg (Gruppe 18, Entwurf G18 3.2) ----------
/* Eigenes kleines Formular im Reiter Einbindung, Abschnitt "Bestehende Anlagen": der Haken endpunkt_ein schaltet
 * termin.php und termin_say.php (403 ERR=ENDPUNKT_AUS bei 0). Handler wie save_mqtt (Formularmerkmal, X-2). */
if ($abf_post && isset($_POST['save_endpunkt'])) {
    $abf_alt = abfahrt_config();
    $abf_neu = $abf_alt;
    $abf_neu['endpunkt_ein'] = empty($_POST['endpunkt_ein']) ? 0 : 1;
    if (!abfahrt_config_speichern($abf_neu)) {
        abf_umleiten($data_dir, 'tab-loxone', array('fehler' => sprintf(abfahrt_t('MELDUNG.SPEICHERN_FEHL'), $config_file)));
    }
    if ((int) $abf_neu['endpunkt_ein'] !== (int) $abf_alt['endpunkt_ein']) {
        abfahrt_log('HTTP-Weg termin.php/termin_say.php ' . ($abf_neu['endpunkt_ein'] ? 'eingeschaltet' : 'ausgeschaltet') . '.');
    }
    abf_umleiten($data_dir, 'tab-loxone', array('gespeichert' => 1,
        'hinweise' => array(abfahrt_t($abf_neu['endpunkt_ein'] ? 'LOX.EP_M_EIN' : 'LOX.EP_M_AUS'))));
}

// ---------- Speichern: nur die MQTT-Werte ----------
// Bewusst ein eigener Zweig. Der grosse Speichervorgang unten baut die
// Konfiguration von Grund auf neu; wuerde das MQTT-Formular dieselbe Taste
// druecken, waeren Kalender, Zugangsdaten und Sperrzeiten anschliessend leer.
if ($abf_post && isset($_POST['save_mqtt'])) {
    $abf_alt = abfahrt_config();
    $abf_neu = $abf_alt;
    $abf_hw = array();
    $abf_neu['mqtt_ein'] = empty($_POST['mqtt_ein']) ? 0 : 1;
    /* Gruppe 2 / MQTT (1.6.30): "Befehle ueber MQTT annehmen" (ab Werk aus) - im MQTT-Formular, damit beide
     * Haken zusammen gespeichert werden; die Befehlsbruecke schaltet unten sofort (abfahrt_bruecke_schalten()). */
    $abf_neu['befehle_mqtt_ein'] = empty($_POST['befehle_mqtt_ein']) ? 0 : 1;
    $abf_neu['haus_abfahrt_ein'] = empty($_POST['haus_abfahrt_ein']) ? 0 : 1;     // Gruppe 18 (V1): ab Werk aus
    abf_feld($abf_neu, $abf_alt, 'mqtt_vollsend_min', isset($_POST['mqtt_vollsend_min']) ? trim((string) $_POST['mqtt_vollsend_min']) : '', $abf_hw);
    $abf_t = isset($_POST['mqtt_topic']) && is_string($_POST['mqtt_topic']) ? trim($_POST['mqtt_topic']) : '';
    if ($abf_t === '') {
        $abf_hw[] = abfahrt_t('MQTT.FEHLER_TOPIC');
        abf_bean('mqtt_topic');     // X-2
    } else {
        abf_feld($abf_neu, $abf_alt, 'mqtt_topic', $abf_t, $abf_hw);
    }
    /* X-2: Bei einer Beanstandung wird nichts gespeichert und nichts geraeumt;
     * die Eingaben reisen mit der Einmalmeldung zurueck ins Formular. */
    if ($abf_hw) {
        array_unshift($abf_hw, abfahrt_t('MELDUNG.EINGABEN_ZURUECK'));
        abf_umleiten($data_dir, 'tab-mqtt', array('hinweise' => $abf_hw, 'eingaben' => abf_eingaben_sammeln('mqtt')));
    }
    if (!abfahrt_config_speichern($abf_neu)) {
        abf_umleiten($data_dir, 'tab-mqtt', array('fehler' => sprintf(abfahrt_t('MELDUNG.SPEICHERN_FEHL'), $config_file)));
    }
    /* M1 (Durchgang 29.09.2026): Wechseln Praefix oder Schalter, sendet der
     * naechste Lauf alles (Merker und Zeitmarke des Vollversands weg; so macht
     * es das Zurueckspielen schon). Bis 1.6.15 gingen nach einem
     * Praefixwechsel nur die drei Lebenszeichen unter dem neuen Praefix
     * hinaus, 0 von 8 Feldern (gemessen, MQTT-Pruefer M1). Beim Abschalten
     * und beim Praefixwechsel wird unter dem BISHERIGEN Praefix geraeumt,
     * falls dort etwas zurueckbehalten stehen kann. */
    $abf_wechsel = ((string) $abf_neu['mqtt_topic'] !== (string) $abf_alt['mqtt_topic']);
    $abf_aus = (!empty($abf_alt['mqtt_ein']) && empty($abf_neu['mqtt_ein']));
    if ($abf_wechsel || (int) $abf_neu['mqtt_ein'] !== (int) $abf_alt['mqtt_ein']) {
        $abf_tmp = abfahrt_tmpdir(false);
        foreach (array('mqtt_letzte.json', 'mqtt_voll.stamp') as $abf_f) {
            if (is_file($abf_tmp . '/' . $abf_f)) { @unlink($abf_tmp . '/' . $abf_f); }
        }
    }
    /* 1.6.45: Raeumen, Abo-Datei, Befehlsbruecke und Haus-Themen in abf_mqtt_nachziehen() - eine Stelle fuer das
     * MQTT-Formular und das Zurueckspielen (bis 1.6.44 stand derselbe Block zweimal). $abf_wechsel/$abf_aus oben
     * gelten weiter fuer die Merker des Vollversands. */
    abf_mqtt_nachziehen($abf_alt, $abf_neu, $abf_hw, '');
    abf_umleiten($data_dir, 'tab-mqtt', array('gespeichert' => 1, 'hinweise' => $abf_hw));
}

// ---------- Speichern (auch bei "Kalender neu einlesen") ----------
if ($abf_post && (isset($_POST['save']) || isset($_POST['refresh']))) {
    /* ACHTUNG: hier wird die Konfiguration aus dem Formular neu aufgebaut.
     * Grundlage ist der ALTE Stand - was nicht in diesem Formular steht
     * (MQTT-Werte, Merkwort), bleibt damit unberuehrt. Bis 1.5.7 fehlte das
     * Merkwort hier, und jedes Speichern erzeugte ein neues. */
    $abf_alt = abfahrt_config();
    $abfneu = $abf_alt;
    $abf_hw = array();
    $abf_kal_pos = array();     // U1: Zeile im Formular -> Stelle in der neuen Liste

    /* Kalender. Kommt eine der beiden Listen nicht als Feld an, bleibt die
     * bestehende Kalenderliste unangetastet und es wird gemeldet. */
    $abf_cal_name = isset($_POST['cal_name']) && is_array($_POST['cal_name']) ? $_POST['cal_name'] : null;
    $abf_cal_url  = isset($_POST['cal_url'])  && is_array($_POST['cal_url'])  ? $_POST['cal_url']  : null;
    if ($abf_cal_name === null || $abf_cal_url === null) {
        if (isset($_POST['cal_name']) || isset($_POST['cal_url'])) {
            $abf_hw[] = abfahrt_t('MELDUNG.KAL_FORM');
        }
    } else {
        /* U1 (Durchgang 29.09.2026): Die Adresse steht nicht mehr in der
         * Seite. Ein leer abgeschicktes Adressfeld heisst "behalten";
         * gefunden wird der bisherige Wert ueber das versteckte Feld cal_idx[]
         * mit dem urspruenglichen Index, nicht ueber die Zeilennummer.
         * Geloescht wird ein Kalender ueber seinen Haken cal_loeschen[<zeile>]. */
        $abf_idx = isset($_POST['cal_idx']) && is_array($_POST['cal_idx']) ? $_POST['cal_idx'] : array();
        $abf_weg = isset($_POST['cal_loeschen']) && is_array($_POST['cal_loeschen']) ? $_POST['cal_loeschen'] : array();
        $abf_liste = array();
        for ($i = 0; $i < 10; $i++) {
            $name = trim((string) (isset($abf_cal_name[$i]) && is_string($abf_cal_name[$i]) ? $abf_cal_name[$i] : ''));
            $url  = trim((string) (isset($abf_cal_url[$i])  && is_string($abf_cal_url[$i])  ? $abf_cal_url[$i]  : ''));
            $abf_ix = (isset($abf_idx[$i]) && is_string($abf_idx[$i]) && preg_match('/^\d{1,2}\z/', $abf_idx[$i]))
                    ? (int) $abf_idx[$i] : -1;
            $abf_alt_url = ($abf_ix >= 0 && isset($abf_alt['calendars'][$abf_ix]['url']))
                         ? trim((string) $abf_alt['calendars'][$abf_ix]['url']) : '';
            if (!empty($abf_weg[$i])) {
                if ($url === '') { continue; }     // Zeile samt Name geloescht
                $abf_hw[] = sprintf(abfahrt_t('MELDUNG.KAL_LOESCHEN_WIDERSPRUCH'), $i + 1);
                abf_bean('cal_url', $i);     // X-2
                abf_bean('cal_loeschen', $i);
                $url = $abf_alt_url;
            } elseif ($url === '') {
                $url = $abf_alt_url;               // leer abgeschickt: behalten
            } elseif (!preg_match('#^https?://#i', $url)) {
                $abf_hw[] = sprintf(abfahrt_t('MELDUNG.KAL_URL'), $i + 1);
                abf_bean('cal_url', $i);     // X-2
                $url = $abf_alt_url;               // alten Wert behalten
            }
            if ($name === '' && $url === '') { continue; }
            $abf_kal_pos[$i] = count($abf_liste);
            $abf_liste[] = array('name' => $name, 'url' => $url);
        }
        if (!abf_feld($abfneu, $abf_alt, 'calendars', $abf_liste, $abf_hw)) {
            /* X-2: die Zeile finden, die die Pruefung nicht besteht - erst
             * der Name allein, dann Name und Adresse. */
            foreach ($abf_kal_pos as $abf_z => $abf_p) {
                $abf_g = '';
                $abf_zl = $abf_liste[$abf_p];
                if (abfahrt_wert_pruefen('calendars', array(array('name' => $abf_zl['name'], 'url' => '')), $abf_g) === null) {
                    abf_bean('cal_name', $abf_z);
                } elseif (abfahrt_wert_pruefen('calendars', array($abf_zl), $abf_g) === null) {
                    abf_bean('cal_url', $abf_z);
                }
            }
        }
    }

    $abf_post_text = function ($k) {
        return (isset($_POST[$k]) && is_string($_POST[$k])) ? trim($_POST[$k]) : '';
    };
    foreach (array('provider', 'home_address', 'buffer_min', 'arrival_min',
                   'lookahead_hours', 'ignore_locations', 'ansage_vorlage', 'ganztags_zeit',
                   'reichweite_fahrzeuge', 'reichweite_reserve') as $abf_k) {     // + 1.6.45 Reichweitenwarnung
        abf_feld($abfneu, $abf_alt, $abf_k, $abf_post_text($abf_k), $abf_hw);
    }
    /* U1: Der Schluessel des Kartendienstes steht nicht mehr in der Seite.
     * Leer abgeschickt heisst behalten, geloescht wird ueber den Haken
     * api_key_loeschen; beides zugleich wird abgewiesen (Bauform Renault-NG
     * 2.1.13, U6). Bis 1.6.15 stand der Schluessel als value im Formular. */
    $abf_key = $abf_post_text('api_key');
    if (!empty($_POST['api_key_loeschen'])) {
        if ($abf_key !== '') {
            $abf_hw[] = sprintf(abfahrt_t('MELDUNG.LOESCHEN_WIDERSPRUCH'), abfahrt_t('FELDNAME.API_KEY'));
            abf_bean('api_key');     // X-2 (der Wert reist nie mit)
            abf_bean('api_key_loeschen');
        } else {
            $abfneu['api_key'] = '';
        }
    } elseif ($abf_key !== '') {
        abf_feld($abfneu, $abf_alt, 'api_key', $abf_key, $abf_hw);
    }
    foreach (array('route_departat', 'quiet_push', 'ganztags_ein', 'anwesenheit_ein', 'abfuhr_satz_ein',
                   'reichweite_ein', 'reichweite_ansage_ein') as $abf_k) {     // + Gruppe 18, + 1.6.45
        $abfneu[$abf_k] = isset($_POST[$abf_k]) ? 1 : 0;
    }
    $abfneu['notify'] = array(
        'audio' => isset($_POST['notify_audio']) ? 1 : 0,
        'push'  => isset($_POST['notify_push']) ? 1 : 0,
    );
    /* Nr. 36 b, Stufe 2: die Sprachausgabe liest das Modul (ansage_formular_lesen()):
     * Ausgabeart aus abfahrt_ansage_modi(), Adresse und Vorlage im Heimnetz, Zonen,
     * Lautstaerke 1-100, Sprache zwei Buchstaben, Sprechtoken (leer = behalten, Haken =
     * loeschen, beides zugleich ist ein Widerspruch; ein Feld statt eines Textes ist eine
     * Beanstandung). Jede Beanstandung kommt in die Liste dieses Formulars, das Feld wird
     * markiert, die Eingabe reist zurueck (X-2), gespeichert wird nichts (Nr. 16). Ohne
     * Beanstandung prueft abf_feld() den Block noch einmal mit der Pruefung der Linie. */
    $abf_tmangel = array();
    $abf_tbean = array();
    $abf_thinw = array();     // Welle Mehrfach-Ziele (Sprachmodul 1.2.1): Hinweise des Moduls, die das Speichern nicht verhindern
    $abf_tts_neu = ansage_formular_lesen($_POST, $abf_alt['tts'], $abf_tmangel, $abf_tbean,
        array('modi' => abfahrt_ansage_modi(), 'ziele' => abfahrt_mit_zielen(), 'token_vor_ort' => true, 'aus_gewinnt' => true), abfahrt_ansage_k(), $abf_thinw);
    foreach ($abf_tmangel as $abf_tm) { $abf_hw[] = $abf_tm['text']; }
    foreach ($abf_tbean as $abf_tb) { abf_bean($abf_tb); }
    if (!$abf_tmangel) {
        abf_feld($abfneu, $abf_alt, 'tts', $abf_tts_neu, $abf_hw);
    }
    /* Die Tafel: Der Stamm liest Haken und Namen. Fehlt das Merkmal ansage_tafel_da, bleibt der alte Wert; die uebrigen Regeln gelten hier nicht. */
    $abf_tm2 = array();
    $abf_tb2 = array();
    list($abf_tr) = ansage_regeln_formular($_POST, abfahrt_ansage_regeln($abf_alt), array(), $abf_tm2, $abf_tb2, abfahrt_ansage_k());
    foreach ($abf_tm2 as $abf_tm) { $abf_hw[] = $abf_tm['text']; }
    foreach ($abf_tb2 as $abf_tb) { abf_bean($abf_tb); }
    $abfneu['ansage_tafel_ein'] = (int) $abf_tr['tafel'];
    $abfneu['ansage_tafel_namen'] = (string) $abf_tr['tafel_namen'];
    // 1.6.48: der Block 'Meldungen an SignalBot' (eine Beanstandung haelt das Speichern an, wie die Ansage)
    $abf_mm = array();
    $abf_mb = array();
    $abfneu['meldung'] = meld_formular_lesen($_POST, isset($abf_alt['meldung']) ? $abf_alt['meldung'] : null, abfahrt_meld_anlaesse(), $abf_mm, $abf_mb, abfahrt_meld_k(), abfahrt_meld_haken_vorgabe());
    foreach ($abf_mm as $abf_mx) { $abf_hw[] = $abf_mx['text']; }
    foreach ($abf_mb as $abf_my) { abf_bean($abf_my); }
    // 1.6.38: ein eingetipptes oder geloeschtes Sprechtoken ist nicht mehr vom Nachbarn; bis 1.6.37 ueberschrieb es der naechste Abgleich.
    $abfneu['ansage_token_herkunft'] = ansage_token_herkunft_formular($_POST, isset($abf_alt['ansage_token_herkunft']) ? $abf_alt['ansage_token_herkunft'] : array());

    /* Ortsbuch. Eine Zeile zaehlt nur, wenn BEIDE Felder gefuellt sind; eine
     * halbe wird gemeldet statt weggelassen. */
    $abf_ob = array();
    $abf_ob_pos = array();     // X-2: Zeile im Formular -> Stelle in der Liste
    $abf_obm = isset($_POST['ob_muster']) && is_array($_POST['ob_muster']) ? $_POST['ob_muster'] : array();
    $abf_oba = isset($_POST['ob_adresse']) && is_array($_POST['ob_adresse']) ? $_POST['ob_adresse'] : array();
    for ($i = 0; $i < 10; $i++) {
        $m = trim((string) (isset($abf_obm[$i]) && is_string($abf_obm[$i]) ? $abf_obm[$i] : ''));
        $a = trim((string) (isset($abf_oba[$i]) && is_string($abf_oba[$i]) ? $abf_oba[$i] : ''));
        if ($m === '' && $a === '') { continue; }
        if ($m === '' || $a === '') {
            $abf_hw[] = sprintf(abfahrt_t('MELDUNG.ORTSBUCH_HALB'), $i + 1);
            if ($m === '') { abf_bean('ob_muster', $i); }     // X-2: das leere Feld
            if ($a === '') { abf_bean('ob_adresse', $i); }
            continue;
        }
        $abf_ob_pos[$i] = count($abf_ob);
        $abf_ob[] = array('muster' => $m, 'adresse' => $a);
    }
    if (!abf_feld($abfneu, $abf_alt, 'ortsbuch', $abf_ob, $abf_hw)) {
        foreach ($abf_ob_pos as $abf_z => $abf_p) {     // X-2: zeilenweise nachsehen
            $abf_g = '';
            if (abfahrt_wert_pruefen('ortsbuch', array($abf_ob[$abf_p]), $abf_g) === null) {
                abf_bean('ob_muster', $abf_z);
                abf_bean('ob_adresse', $abf_z);
            }
        }
    }

    // Ein geleertes Zeitfeld schickt der Browser als leere Zeichenkette. Es
    // behaelt den bisherigen Wert dieses Tages - sonst wuerde ein einziges
    // leeres Feld die ganze Tabelle abweisen (1.6.9 nahm hier die Vorgabe).
    $abf_q = array();
    foreach (abfahrt_quiet_keys() as $d) {
        $abf_q[$d] = array('on' => isset($_POST['quiet_on'][$d]) ? 1 : 0);
        foreach (array('from' => 'quiet_from', 'to' => 'quiet_to') as $abf_k => $abf_f) {
            $abf_v = (isset($_POST[$abf_f][$d]) && is_string($_POST[$abf_f][$d])) ? trim($_POST[$abf_f][$d]) : '';
            $abf_q[$d][$abf_k] = $abf_v !== '' ? $abf_v : $abf_alt['quiet'][$d][$abf_k];
        }
    }
    abf_feld($abfneu, $abf_alt, 'quiet', $abf_q, $abf_hw);

    /* X-2 (Welle 2, 30.09.2026): Bei einer Beanstandung wird NICHTS
     * gespeichert - auch die uebrigen, richtigen Felder nicht (Regeln/04: "die
     * Konfiguration ist unveraendert"; so entschieden fuer Heimkino,
     * Entscheidung 15). Bis 1.6.18 wurde der Rest gespeichert und das
     * beanstandete Feld behielt seinen alten Wert; der GET zeigte danach
     * gespeicherte Werte, die Eingabe war weg. Jetzt stehen alle Eingaben
     * wieder im Formular, das beanstandete Feld markiert. Ein mitgedrueckter
     * Knopf ("Neu einlesen", "Audio-Server suchen") laeuft dann nicht. */
    if ($abf_hw) {
        array_unshift($abf_hw, abfahrt_t('MELDUNG.EINGABEN_ZURUECK'));
        $abf_ein = abf_eingaben_sammeln('settings');
        if ($abf_ein['erneut']) { $abf_hw[] = abfahrt_t('MELDUNG.GEHEIM_ERNEUT'); }     // Nr. 27e
        abf_umleiten($data_dir, 'tab-settings', array('hinweise' => $abf_hw, 'eingaben' => $abf_ein));
    }
    if (!abfahrt_config_speichern($abfneu)) {
        abf_umleiten($data_dir, 'tab-settings', array('fehler' => sprintf(abfahrt_t('MELDUNG.SPEICHERN_FEHL'), $config_file), 'hinweise' => $abf_hw));
    }
    foreach ($abf_thinw as $abf_th) { $abf_hw[] = $abf_th['text']; }     // Welle Mehrfach-Ziele: erst nach dem Speichern
    $abf_erg = array('gespeichert' => 1, 'hinweise' => $abf_hw);
    /* Gruppe 18 (Entwurf G18 2.3): ein abgeschalteter Abnehmer-Haken loescht nur haus_quellen.json - nie ein Thema. */
    if ((!empty($abf_alt['anwesenheit_ein']) && empty($abfneu['anwesenheit_ein']))
        || (!empty($abf_alt['abfuhr_satz_ein']) && empty($abfneu['abfuhr_satz_ein']))
        || (!empty($abf_alt['reichweite_ein']) && empty($abfneu['reichweite_ein']))) {     // 1.6.45
        if (is_file(abfahrt_haus_quellen_datei())) { @unlink(abfahrt_haus_quellen_datei()); }
    }

    // ---------- Kalender neu einlesen ----------
    if (isset($_POST['refresh']) && is_string($_POST['refresh'])) {
        /* U1: die Zeile des Knopfs auf die Stelle in der neuen Liste abbilden -
         * wird im selben Absenden eine Zeile davor geloescht, verschiebt sich
         * die Liste. */
        $abf_rz = (int) $_POST['refresh'];
        $ri = isset($abf_kal_pos[$abf_rz]) ? $abf_kal_pos[$abf_rz] : -1;
        $abfcfg2 = abfahrt_config();
        $rurl = trim((string) ($abfcfg2['calendars'][$ri]['url'] ?? ''));
        $rname = trim((string) ($abfcfg2['calendars'][$ri]['name'] ?? '')) ?: ('#' . ($abf_rz + 1));
        if ($rurl !== '') {
            @unlink(abfahrt_tmpdir() . '/ics_' . md5($rurl));
            $abf_g = '';
            $abf_ics = abfahrt_fetch_ics($rurl, $abf_g);
            $abf_erg['meldung'] = ($abf_ics !== false)
                ? sprintf(abfahrt_t('MELDUNG.KAL_NEU'), $rname)
                : sprintf(abfahrt_t('MELDUNG.KAL_NEU_FEHL'), $rname, $abf_g !== '' ? $abf_g : '?');
        } else {
            $abf_erg['meldung'] = sprintf(abfahrt_t('MELDUNG.KAL_LEER'), $abf_rz + 1);
        }
    }
    // U3: "Audio-Server suchen" - gespeichert ist oben, jetzt suchen.
    if (isset($_POST['ms4h_suchen'])) {
        $abf_erg['ms4h'] = abfahrt_ms4h_suchen();
    }
    abf_umleiten($data_dir, 'tab-settings', $abf_erg);
}

/* ---------------- Einstellungen zurueckspielen ----------------
 *
 * 1.6.41: den Eingang prueft das gemeinsame Sicherungsmodul (sicherung_eingang(), Modul 1.1.0, Entscheidung
 * des Hausherrn 12.11.2026) - in jeder Linie gleich: zuerst der Haken zurueck_ok (ohne ihn wird nichts
 * gelesen und nichts geaendert), dann is_uploaded_file() (sonst liesse sich jede Datei des Servers
 * unterschieben) und die Groessengrenze des Moduls (256 KB; bis 1.6.40 hier 64 KB); erst danach wird die
 * Datei gelesen. Eine mit UTF-8-BOM gespeicherte Datei entfernte diese Linie bis 1.6.40 selbst (Nr. 27f);
 * das Modul kennt das nicht, und eine Umgehung um das Modul gibt es nicht (Einheitlichkeit, Regeln/05
 * Entscheidung 7) - die Datei wird dann als "keine lesbare Sicherung" abgewiesen. */
if ($abf_post && isset($_POST['abfahrt_zurueck'])) {
    $abf_hw = array();
    $abf_erg = array();
    /* Die Meldungen maskiert diese Seite erst bei der Ausgabe (e()); das Modul gibt sie deshalb als Klartext
     * (Regeln/05, "Meldungen als Klartext"). Die Haken-Zeile im Formular bekommt die unveraenderte Beschreibung. */
    $abf_b = array('e' => function ($s) { return $s; }) + abfahrt_sicherung_beschreibung();
    list($abf_roh, $abf_ab) = sicherung_eingang($abf_b, $_POST, $_FILES, 'abfahrt_sicherung');
    if ($abf_ab !== null) {
        $abf_sm = sicherung_meldungen($abf_b, $abf_ab);
        foreach ($abf_sm['fehler'] as $abf_x) { $abf_hw[] = $abf_x; }
        /* Nr. 27f: ueber upload_max_filesize (oder MAX_FILE_SIZE) kommt keine Datei an - das Modul sagt "keine
         * Datei", diese Linie nennt dazu die Grenzen des Webservers (ein Hinweis, keine zweite Pruefung). */
        $abf_ufehler = isset($_FILES['abfahrt_sicherung']['error']) ? (int) $_FILES['abfahrt_sicherung']['error'] : 0;
        if (isset($abf_ab['abbruch']) && $abf_ab['abbruch'] === 'datei'
            && ($abf_ufehler === UPLOAD_ERR_INI_SIZE || $abf_ufehler === UPLOAD_ERR_FORM_SIZE)) {
            $abf_hw[] = abf_upload_grenze_text();
        }
    } else {
        /* 1.6.41: das gemeinsame Sicherungsmodul (sicherung_zurueckspielen(), Beschreibung
         * abfahrt_sicherung_beschreibung()) liest, prueft, verwirft Unbekanntes mit Namen, laesst leere Werte
         * den bisherigen stehen (auch das Merkwort) und aendert bei einer Beanstandung GAR NICHTS - alle
         * Beanstandungen, nicht nur die erste. abfahrt_config_speichern() schreibt Konfiguration und
         * Zweitschrift (0600); das Modul misst danach, ob sie inhaltsgleich sind. */
        // 1.6.48: die Werte einer Sicherung sind ausdruecklich - kein "Dateiwert behalten" (Regeln/05)
        $abf_b['speichern'] = function ($neu) { return abfahrt_config_speichern($neu, false); };
        $abf_b['zweitschrift'] = function () { $p = abfahrt_paths(); return array($p['config'], $p['backup']); };
        $abf_b['nachziehen'] = 'abf_sicherung_nachziehen';
        $abf_b['log'] = function ($z) { abfahrt_log($z); };
        $abf_r = sicherung_zurueckspielen($abf_b, $abf_roh);
        $abf_sm = sicherung_meldungen($abf_b, $abf_r);
        foreach ($abf_sm['fehler'] as $abf_x) { $abf_hw[] = $abf_x; }
        if (!empty($abf_r['gespeichert']) && $abf_sm['hinweise']) {
            /* Der erste Satz ("Einstellungen zurueckgespielt: n Werte uebernommen") steht wie bisher im
             * gruenen Kasten, die uebrigen bei den Hinweisen. */
            $abf_erg['meldung'] = array_shift($abf_sm['hinweise']);
        }
        foreach ($abf_sm['hinweise'] as $abf_x) { $abf_hw[] = $abf_x; }
    }
    $abf_erg['hinweise'] = $abf_hw;
    abf_umleiten($data_dir, 'tab-settings', $abf_erg);
}

/**
 * 1.6.41: Nach dem Zurueckspielen (Rueckruf 'nachziehen' des Sicherungsmoduls) - dieselben Schritte wie bis
 * 1.6.40, und die Saetze sagen, was geschah. $vorher ist der Stand VOR dem Zurueckspielen (Nr. 27d).
 *  - Ein leeres Merkwort in der Datei behaelt das geltende (Regel 3 des Moduls); die Seite sagt, was das fuer
 *    die Adressen in Loxone Config heisst.
 *  - DEN DIENST NACHZIEHEN (Hausstandard): Zwischenstand, MQTT-Merker und Kalenderkopien gehoeren zur alten
 *    Konfiguration; sie werden verworfen, damit der Dienst beim naechsten Minutentakt neu rechnet und alle
 *    Werte neu sendet. Bis 1.6.9 lieferte der Miniserver bis zu fuenf Minuten lang Werte der alten
 *    Konfiguration.
 *  - Wie beim MQTT-Formular (M1) unter dem BISHERIGEN Praefix raeumen, wenn die Sicherung es wechselt oder MQTT
 *    abschaltet; die Abo-Datei folgt; die Befehlsbruecke wird sofort geschaltet (Gruppe 18, F5); die
 *    Haus-Themen werden nachgezogen (Gruppe 18, 2.5).
 */
function abf_sicherung_nachziehen($neu, $vorher, $r)
{
    $hw = array();
    if (in_array('aktionstoken', $r['leer_behalten'], true)) {
        $hw[] = abfahrt_t('TEXT.SICH_TOKEN_BEHALTEN');
    }
    $tmp = abfahrt_tmpdir(false);
    $weg = 0;
    foreach (array_merge(array($tmp . '/stand.json', $tmp . '/mqtt_letzte.json',
                               $tmp . '/mqtt_voll.stamp', $tmp . '/titel.json'),
                         glob($tmp . '/ics_*') ?: array()) as $f) {
        if (is_file($f) && @unlink($f)) { $weg++; }
    }
    abfahrt_log('Konfiguration: nach dem Zurueckspielen ' . $weg . ' Zwischenstaende verworfen.');
    $hw[] = sprintf(abfahrt_t('MELDUNG.DIENST_NACHGEZOGEN'), $weg);
    $nach = abfahrt_config();
    abf_mqtt_nachziehen($vorher, $nach, $hw, ' (Sicherung)');     // 1.6.45: dieselbe Stelle wie das MQTT-Formular
    return $hw;
}

/* 1.6.48: Lade-Beanstandungen - angezeigte Werte uebernehmen, nur mit Haken (Entscheidung des Hausherrn 24.11.2026,
 * "Haken im gelben Kasten"); ohne ihn bleibt die Datei byte-gleich. Geschrieben ohne "Dateiwert behalten". Die Seite
 * maskiert die Meldungen bei der Ausgabe (e()). */
if ($abf_post && sicherung_lade_eingang($_POST) !== '') {
    $abf_ladeb = abfahrt_lade_b(false);
    if (sicherung_lade_eingang($_POST) !== 'ja') {
        abf_umleiten($data_dir, $active_tab, array('fehler' => sicherung_t('K_LADE_HAKEN_FEHLT', $abf_ladeb)));
    }
    $abf_ld = abfahrt_lade_roh();
    $abf_lv = abfahrt_config();
    $abf_un = array();
    if ($abf_ld !== null) {
        list($abf_lneu, $abf_un) = sicherung_lade_uebernehmen_stand($abf_ld, $abf_lv, sicherung_lade_beanstandungen($abf_ladeb, $abf_ld, $abf_lv));
        if ($abf_un && !abfahrt_config_speichern($abf_lneu, false)) {
            abf_umleiten($data_dir, $active_tab, array('fehler' => sprintf(abfahrt_t('MELDUNG.SPEICHERN_FEHL'), $config_file)));
        }
    }
    if ($abf_un) {
        abfahrt_log('Lade-Beanstandungen: angezeigte Werte uebernommen: ' . implode(', ', array_map('sicherung_name', $abf_un)));
        abf_umleiten($data_dir, $active_tab, array('meldung' => sprintf(sicherung_t('K_LADE_UEBERNOMMEN', $abf_ladeb), implode(', ', $abf_un))));
    }
    abf_umleiten($data_dir, $active_tab, array());
}

$abf_sb = require __DIR__ . '/schaubild_linie.php';
$abf_sb_felder = '<input data-role="none" type="hidden" name="formtoken" value="' . e(abf_formtoken($abfcfg)) . '"><input data-role="none" type="hidden" name="activetab" value="tab-schaubild">';
if ($abf_post && isset($_POST['action']) && $_POST['action'] === 'schaubild') {
    list($abf_sb_ok, $abf_sb_satz) = schaubild_absenden($abf_sb, $_POST);
    abf_umleiten($data_dir, 'tab-schaubild', array($abf_sb_ok ? 'meldung' : 'fehler' => $abf_sb_satz));
}

/* Ein POST, den kein Handler kannte (Knopf ohne Namen): trotzdem umleiten,
 * damit der Browser nichts erneut sendet. */
if ($abf_post) {
    abf_umleiten($data_dir, $active_tab, array());
}

schaubild_abruf($abf_sb, $abf_sb_felder);
/* ---------- GET: das Ergebnis des vorigen Absendens ---------- */
$abf_flash = abf_flash_lesen($data_dir);
if (!empty($abf_flash['tab']) && is_string($abf_flash['tab']) && preg_match($abf_muster, $abf_flash['tab'])
    && !isset($_GET['form'])) {
    $active_tab = $abf_flash['tab'];
}
$saved         = !empty($abf_flash['gespeichert']);
$save_error    = isset($abf_flash['fehler']) ? (string) $abf_flash['fehler'] : '';
$refreshed_msg = isset($abf_flash['meldung']) ? (string) $abf_flash['meldung'] : '';
$abf_hinweise  = isset($abf_flash['hinweise']) && is_array($abf_flash['hinweise']) ? $abf_flash['hinweise'] : array();
$abf_ms4h      = isset($abf_flash['ms4h']) && is_array($abf_flash['ms4h']) ? $abf_flash['ms4h'] : null;
$abf_selftest  = isset($abf_flash['selftest']) && is_array($abf_flash['selftest']) ? $abf_flash['selftest'] : null;
$abf_kaldiag   = isset($abf_flash['kaldiag']) && is_array($abf_flash['kaldiag']) ? $abf_flash['kaldiag'] : null;
$abf_atest     = isset($abf_flash['ansage_test']) && is_array($abf_flash['ansage_test']) ? $abf_flash['ansage_test'] : null;     // Nr. 36 b
abf_eingaben(isset($abf_flash['eingaben']) ? $abf_flash['eingaben'] : array());     // X-2
foreach ($abf_heilmeldungen as $abf_m) { $abf_hinweise[] = $abf_m; }
/* Nr. 4: ohne Formulargeheimnis wird jedes Absenden abgewiesen - das steht
 * schon vor dem ersten Versuch da, nicht erst als Antwort darauf. */
if (abf_formgeheimnis() === '' && $save_error !== abfahrt_t('MELDUNG.FORMGEHEIMNIS_FEHLT')) {
    $abf_hinweise[] = abfahrt_t('MELDUNG.FORMGEHEIMNIS_FEHLT');
}

$abfcfg = abfahrt_config();
$abf_kal_echt = count($abfcfg['calendars']);     // U1: so viele Zeilen tragen einen Kalender
while (count($abfcfg['calendars']) < 10) {
    $abfcfg['calendars'][] = ['name' => '', 'url' => ''];
}
$abf_token = (string) $abfcfg['aktionstoken'];

/* is_file() davor: titel.json fehlt, solange der Dienst noch nicht gerechnet
 * hat - das ist der Normalfall nach der Installation und kein Fehler. */
$abf_titeldatei = abfahrt_tmpdir(false) . '/titel.json';
$status = is_file($abf_titeldatei)
        ? (@json_decode((string) @file_get_contents($abf_titeldatei), true) ?: [])
        : [];
$log_lines = [];
if (is_file($log_file)) {
    $log_lines = array_slice(array_reverse(file($log_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: []), 0, 300);
}

/**
 * Ein Alter in Sekunden lesbar machen.
 */
function abf_alter_text($sek) {
    $sek = max(0, (int) $sek);
    if ($sek < 90)    { return $sek . ' s'; }
    if ($sek < 5400)  { return (int) round($sek / 60) . ' min'; }
    if ($sek < 172800) { return (int) round($sek / 3600) . ' h'; }
    return (int) round($sek / 86400) . ' d';
}

$use_frame = class_exists('LBWeb', false);
$host = e($_SERVER['HTTP_HOST'] ?? '<loxberry-ip>');
$abf_mz = abfahrt_mqtt_zustand();
/* Die Farbe des Abo-Hinweises folgt der Gateway-Fassung: nur unter V1 ist
 * ein fehlender Eintrag ein Fehler. Bis 1.6.9 stand auch der V2-Satz
 * "einzutragen ist hier nichts" in einem roten Kasten. */
/* M5: unter V1 ist das Abo nur dann ein Fehler, wenn die Abo-Datei des
 * Plugins das Praefix nicht traegt. */
list(, $abf_abo_da) = abfahrt_abo_datei($abfcfg['mqtt_topic']);
$abf_abo_klasse = ((int) ($abf_mz['fassung'] ?? 0) === 1) ? ($abf_abo_da ? 'sm-hinweis' : 'sm-alert sm-err')
                : (((int) ($abf_mz['fassung'] ?? 0) >= 2) ? 'sm-hinweis' : 'sm-warnung');

if ($use_frame) {
    require_once __DIR__ . '/fassung.php';   // Fassung im Titel: gemeinsames Stueck fassung.php (21.11.2026)
    LBWeb::lbheader(plugin_kopftitel('Abfahrts-Assistent', __DIR__), 'https://wiki.loxberry.de/plugins/abfahrtsassistent/start', 'help.html');     // Gruppe 18 (E13)
}

?>
<style>
/* Hausstandard: eigener Behaelter, kein Schattenwurf, Reiter im Fluss */
.sm-wrap { max-width: 980px; margin: 0 auto; font-family: -apple-system, 'Segoe UI', Roboto, sans-serif; color: #333; }
.sm-wrap, .sm-wrap *, .sm-tabs, .sm-tabs * { text-shadow: none !important; }
.sm-wrap h2 { color: #6dac20; margin: 24px 0 10px; font-size: 1.15em; border-bottom: 2px solid #e0e0e0; padding-bottom: 6px; }
.sm-wrap h3 { color: #4f7d17; font-size: 1.0em; font-weight: 700; margin: 16px 0 2px; }
.sm-tabs { display: flex; gap: 4px; margin: 14px 0 0; border-bottom: 2px solid #6dac20; flex-wrap: wrap; }
.sm-tab { background: #eee; border: 1px solid #ccc; border-bottom: 0; border-radius: 8px 8px 0 0;
          padding: 9px 18px; font-size: 0.95em; color: #444 !important; text-decoration: none; display: inline-block; }
.sm-tab.sm-active { background: #6dac20; color: #fff !important; border-color: #6dac20; font-weight: 600; }
.sm-feld { margin: 14px 0; }
.sm-feld > label { display: block; font-weight: 600; font-size: 0.9em; color: #555; margin: 0 0 4px; }
/* Bedienelemente werden von jQuery Mobile umgebaut und bekommen einen eigenen
   Behaelter. Begrenzt man das Feld selbst, bleibt der Behaelter breit - man
   sieht ein schmales Feld in einem breiten weissen Kasten. Und beim
   Auswahlfeld liegt das unsichtbare <select> ueber dem Knopf und faengt die
   Klicks ab; wer es gestaltet, schiebt es weg. Deshalb wird ausschliesslich
   der Behaelter begrenzt. */
.sm-feld .ui-input-text, .sm-feld .ui-select, .sm-feld .ui-textinput { max-width: 520px; }
.sm-feld .ui-input-text input, .sm-feld .ui-input-text textarea { font-size: 0.95em; }
.sm-hilfe { font-size: 0.85em; color: #555; margin: 4px 0 0; max-width: 640px; }
.sm-step { border: 1px solid #ddd; border-left: 4px solid #6dac20; background: #fafafa;
    border-radius: 6px; padding: 12px 14px; margin: 12px 0; font-size: 0.92em; line-height: 1.5; }
.sm-tbl { border-collapse: collapse; width: 100%; margin: 8px 0; font-size: 0.9em; }
.sm-tbl th, .sm-tbl td { border: 1px solid #ccc; padding: 5px 7px; text-align: left; vertical-align: top; }
.sm-tbl th { background: #eef3e6; font-weight: 600; }
.sm-mono { font-family: Consolas, "Courier New", monospace; background: #f0f0f0;
    padding: 1px 4px; border-radius: 3px; font-size: 0.94em; word-break: break-all; }
.sm-pre { background: #f4f4f4; border: 1px solid #ccc; padding: 10px; font-size: 0.85em;
    overflow: auto; margin: 8px 0; }
.sm-knopfreihe { display: flex; flex-wrap: wrap; gap: 10px; margin: 10px 0 4px; align-items: stretch; }
.sm-knopfreihe form { margin: 0; display: flex; flex-wrap: wrap; gap: 10px; max-width: 100%; }
.sm-knopfreihe form > label, .sm-knopfreihe form > input { align-self: center; }
@media (max-width: 640px) {
    .sm-wrap .sm-knopfreihe .sm-btn, .sm-wrap a.sm-btn, .sm-wrap button.sm-btn { min-width: 0; max-width: 100%; box-sizing: border-box; white-space: normal; flex-shrink: 1; }
    .sm-wrap select[data-role], .sm-wrap textarea[data-role], .sm-wrap input[data-role] { max-width: 100%; box-sizing: border-box; }
    .sm-wrap label { white-space: normal; }
    .sm-wrap code, .sm-wrap .sm-mono { overflow-wrap: anywhere; }
}
/* LoxBerry bringt jQuery Mobile mit. Das formatiert JEDES <button> mit eigenem
   Hintergrund UND eigenen Hover-Regeln. Ohne !important steht weisse Schrift
   auf hellgrauem Grund - und beim Ueberfahren weiss auf weiss. Die
   Hover-Farben unten sind kein Feinschliff, sondern Pflicht: fehlen sie, kommt
   der Hover-Zustand vom Rahmen und ist unlesbar. */
.sm-wrap .sm-knopfreihe .sm-btn, .sm-wrap a.sm-btn, .sm-wrap button.sm-btn {
    flex: 0 0 auto; min-width: 250px; text-align: center; display: inline-flex;
    align-items: center; justify-content: center; line-height: 1.25;
    padding: 10px 14px !important; border-radius: 6px !important;
    color: #fff !important; text-decoration: none !important; font-size: 0.92em;
    border: 0 !important; cursor: pointer; font-weight: 600 !important;
    text-shadow: none !important; box-shadow: none !important;
    opacity: 1 !important; margin: 0 !important; width: auto !important; }
/* Statuskacheln - bewusst ein anderer Name als sm-knopfreihe.
   Beide zu verwechseln hat am 26.07.2026 die Statusanzeige zerlegt. */
.sm-kacheln { display: flex; flex-wrap: wrap; gap: 10px; margin: 10px 0; }
.sm-kachel { border: 1px solid #ddd; border-radius: 10px; padding: 10px 14px; min-width: 130px; }
.sm-kachel b { display: block; font-size: 1.35em; color: #33691e; }

.sm-legende { display: flex; flex-wrap: wrap; gap: 14px; margin: 10px 0 2px; font-size: 0.86em; color: #555; }
.sm-legende span { display: inline-flex; align-items: center; gap: 6px; }
.sm-punkt { width: 13px; height: 13px; border-radius: 3px; display: inline-block; }
.sm-wrap .sm-btn.sm-b-lesen   { background: #6dac20 !important; }
.sm-wrap .sm-btn.sm-b-technik { background: #546e7a !important; }
.sm-wrap .sm-btn.sm-b-aktion  { background: #e0620d !important; }
/* Eigene Hover- und Fokusfarben je Gruppe - sonst uebernimmt der Rahmen. */
.sm-wrap .sm-btn.sm-b-lesen:hover,   .sm-wrap .sm-btn.sm-b-lesen:focus   { background: #5c9219 !important; color: #fff !important; }
.sm-wrap .sm-btn.sm-b-technik:hover, .sm-wrap .sm-btn.sm-b-technik:focus { background: #435962 !important; color: #fff !important; }
.sm-wrap .sm-btn.sm-b-aktion:hover,  .sm-wrap .sm-btn.sm-b-aktion:focus  { background: #b84f0a !important; color: #fff !important; }
.sm-punkt.sm-b-lesen   { background: #6dac20; }
.sm-punkt.sm-b-technik { background: #546e7a; }
.sm-punkt.sm-b-aktion  { background: #e0620d; }
/* Reiterinhalte: nur der aktive ist sichtbar.
   Ohne diese zwei Zeilen stehen alle fuenf Reiter untereinander.
   MIT ihnen und OHNE serverseitiges sm-active ist die Seite dagegen
   vollstaendig leer, sobald das Skript nicht laeuft - genau das war bis
   07.08.2026 der Fall. Die Klasse gehoert deshalb schon ins ausgelieferte
   HTML, siehe die Reiterleiste weiter unten. */
.sm-seite { display: none; padding-top: 4px; }
.sm-seite.sm-active { display: block; }
.sm-hinweis { border: 1px solid #cfe3b0; background: #f2f8ea; border-radius: 6px;
    padding: 10px 12px; margin: 12px 0; font-size: 0.9em; }
.sm-warnung { border: 1px solid #f0c9a0; background: #fdf4ec; border-radius: 6px;
    padding: 10px 12px; margin: 12px 0; font-size: 0.9em; }
.sm-an  { color: #1a7f1a; font-weight: 700; }
.sm-aus { color: #b00000; font-weight: 700; }
/* Jede Tabelle mit mehr als sechs Spalten oder mit Eingabefeldern kommt in
   sm-breit (Hausvorlage). */
.sm-breit { overflow-x: auto; -webkit-overflow-scrolling: touch; margin: 10px 0; }
.sm-breit .sm-tbl { margin: 0; min-width: 760px; }
/* Ein Auswahlfeld muss man als Auswahlfeld erkennen (Hausvorlage).
   Die Raute im SVG wird als %23 geschrieben: eine rohe Raute beendet in
   einer CSS-Adresse den Wert. */
.sm-wrap select {
    appearance: none; -webkit-appearance: none; -moz-appearance: none;
    background-image: url("data:image/svg+xml;charset=UTF-8,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='9' viewBox='0 0 14 9'%3E%3Cpath d='M1 1l6 6 6-6' fill='none' stroke='%234f7d17' stroke-width='2'/%3E%3C/svg%3E");
    background-repeat: no-repeat; background-position: right 10px center;
    padding-right: 32px; cursor: pointer; }
.sm-tbl select { padding-right: 28px; background-position: right 7px center; }

/* ---- Ab hier Ergaenzungen dieses Plugins, nicht Teil der Hausvorlage ---- */
.sm-wrap label { display: block; font-weight: 600; font-size: 0.88em; color: #555; margin: 10px 0 4px; }
.sm-wrap input[type=text], .sm-wrap input[type=password], .sm-wrap input[type=number], .sm-wrap select, .sm-wrap textarea {
  width: 100%; padding: 8px 10px; border: 1px solid #ccc; border-radius: 6px; font-size: 0.95em; box-sizing: border-box; }
.sm-wrap input[type=time] { width: 92px !important; min-width: 92px; padding: 4px 6px !important; border: 1px solid #ccc; border-radius: 6px; font-size: 0.95em; display: inline-block; box-sizing: border-box; }
.sm-wrap input[type=checkbox] { width: 17px; height: 17px; margin: 0; vertical-align: middle; }
.sm-row { display: flex; gap: 12px; }
.sm-row > div { flex: 1; }
.sm-cal { display: flex; gap: 8px; margin-bottom: 6px; align-items: center; }
.sm-cal input:first-child { flex: 0 0 170px !important; width: 170px !important; }
.sm-cal input:nth-child(2) { flex: 1 1 auto !important; width: auto !important; min-width: 200px; }
/* "Neu einlesen" speichert das Formular und laedt neu - er loest also etwas
   aus und traegt die Aktionsfarbe. Bis 1.6.9 stand er in einer vierten Farbe
   (#607d8b), die keine Legende nannte. */
.sm-wrap .sm-cal .sm-rfbtn { flex: 0 0 auto !important; width: auto !important; background: #e0620d !important;
    color: #fff !important; border: 0 !important; border-radius: 6px !important; padding: 7px 10px !important;
    font-size: 0.82em; cursor: pointer; white-space: nowrap; box-shadow: none !important; margin: 0 !important; }
.sm-wrap .sm-cal .sm-rfbtn:hover, .sm-wrap .sm-cal .sm-rfbtn:focus { background: #b84f0a !important; color: #fff !important; }
.sm-wrap .sm-speichern { margin-top: 18px !important; }
.sm-alert { border-radius: 8px; padding: 10px 14px; margin: 12px 0; }
.sm-ok { background: #e8f5e9; border: 1px solid #a5d6a7; }
.sm-err { background: #ffebee; border: 1px solid #ef9a9a; }
.sm-info { background: #e3f2fd; border: 1px solid #90caf9; font-size: 0.9em; }
.sm-warn { background: #fdf3e3; border: 1px solid #e0620d; }
.sm-small { font-size: 0.82em; color: #666; margin-top: 3px; }
.sm-qt { border-collapse: collapse; }
.sm-qt td { vertical-align: middle; padding: 3px 0; }
.sm-log { background: #1e1e1e; color: #d4d4d4; font-family: ui-monospace, monospace; font-size: 0.82em; padding: 12px; border-radius: 8px; max-height: 480px; overflow: auto; white-space: pre-wrap; }
.sm-h3 { color: #4f7d17; font-size: 1.0em; font-weight: 700; margin: 16px 0 2px; }
/* X-2 (Welle 2): ein beanstandetes Feld nach der Umleitung - eigene Zutat, nicht Teil der Hausvorlage. */
.sm-wrap .sm-beanstandet { border: 2px solid #c62828 !important; background: #fff5f5 !important; }
.sm-wrap input[type=checkbox].sm-beanstandet { outline: 2px solid #c62828; outline-offset: 2px; }
/* Welle Bild (Entscheidung 45): Bild der Bausteine aus dem gemeinsamen Musterprojekt. */
.sm-bild { margin: 12px 0; }
.sm-bild img { max-width: 100%; height: auto; border: 1px solid #ccc; border-radius: 4px; background: #fff; }
.sm-bild figcaption { font-size: .9em; color: #555; margin-top: 4px; }
/* Welle Bild 13 (1.6.27): Abschnitt, Schritte und Hinweise der Baustein-Liste (wie Fensterbilanz 0.12.16). */
.sm-wrap h4.sm-h4 { color: #4f7d17; font-size: 0.98em; font-weight: 700; margin: 22px 0 4px;
    padding-top: 10px; border-top: 1px solid #e0e0e0; }
.sm-schritte { margin: 6px 0 0 18px; padding: 0; }
.sm-schritte li { margin: 3px 0; }
/* Gruppe 2 / MQTT (1.6.30): Kopierknopf in der Namenstabelle (Reiter Einbindung, Schritt 3). */
.sm-kopie { font-size: 0.8em; padding: 1px 6px; margin-left: 6px; cursor: pointer; border: 1px solid #bbb;
    border-radius: 3px; background: #f4f4f4; }
</style>
<div class="sm-wrap">

<?php if ($saved) { ?><div class="sm-alert sm-ok"><b><?= e(abfahrt_t('SEITE.GESPEICHERT')) ?></b></div><?php } ?>
<?php if ($refreshed_msg !== '') { ?><div class="sm-alert sm-ok"><b><?= e($refreshed_msg) ?></b></div><?php } ?>
<?php if ($save_error !== '') { ?><div class="sm-alert sm-err"><b><?= e(abfahrt_t('SEITE.FEHLER')) ?></b> <?= e($save_error) ?></div><?php } ?>
<?php if ($abf_hinweise) { ?><div class="sm-alert sm-warn"><?php
    foreach ($abf_hinweise as $abf_h) { echo e($abf_h) . '<br>'; } ?></div><?php } ?>
<?php /* 1.6.48: Lade-Beanstandungen (Regeln/05) - gelber Kasten; einmal je Aenderung ins Protokoll. */
$abf_lade = abfahrt_lade_beanstandungen();
abfahrt_lade_melden($abf_lade); ?>

<?= sicherung_lade_kasten(abfahrt_lade_b(true), isset($abf_lade) ? $abf_lade : abfahrt_lade_beanstandungen(),
        '<input data-role="none" type="hidden" name="formtoken" value="' . e(abf_formtoken($abfcfg)) . '">'
        . '<input data-role="none" type="hidden" name="activetab" value="' . e($active_tab) . '">') ?>
<?php if (!empty($status['titel'])) { ?>
<div class="sm-alert sm-info"><?= sprintf(abfahrt_t('SEITE.LETZTER_TERMIN'),
    e($status['titel']), e($status['kalender'] ?? ''), e($status['beginn'] ?? ''), e($status['ort'] ?? ''),
    isset($status['fahrt']) ? (int) ceil((float) $status['fahrt']) : 0,
    isset($status['abfahrt_in']) ? (int) $status['abfahrt_in'] : 0) ?></div>
<?php } ?>

<?php
/* Kopf (Entscheidung Nr. 43, seit 1.6.24): Statusuebersicht ueber den
 * Reitern, immer sichtbar. Nur, was die Seite schon liest: stand.json ueber
 * abfahrt_stand() (auch der Reiter MQTT liest es) und die Konfiguration.
 * Keine Anfrage an Kalender oder Kartendienst. Einen Dauerdienst gibt es
 * nicht - der Cron weckt den Hintergrunddienst jede Minute; die Grenze von
 * 600 s ist dieselbe wie in der Pruefzeile TEST.F_DIENST. */
$abf_k_st = abfahrt_stand();
$abf_k_alter = (int) $abf_k_st['zeit'] > 0 ? time() - (int) $abf_k_st['zeit'] : -1;
$abf_k_ok = abfahrt_ok_wirksam($abf_k_st);
?>
<table class="sm-tbl" style="max-width:620px">
<tr><th><?= e(abfahrt_t('SEITE.KOPF_EIGENSCHAFT')) ?></th><th><?= e(abfahrt_t('SEITE.KOPF_WERT')) ?></th></tr>
<tr><td><?= e(abfahrt_t('SEITE.KOPF_DIENST')) ?></td>
    <td><?= $abf_k_alter < 0 ? '<span class="sm-aus">' . e(abfahrt_t('SEITE.KOPF_DIENST_NIE')) . '</span>'
        : ($abf_k_alter <= 600 ? '<span class="sm-an">' . e(sprintf(abfahrt_t('SEITE.KOPF_DIENST_OK'), abf_alter_text($abf_k_alter))) . '</span>'
                               : '<span class="sm-aus">' . e(sprintf(abfahrt_t('SEITE.KOPF_DIENST_ALT'), abf_alter_text($abf_k_alter))) . '</span>') ?></td></tr>
<tr><td><?= e(abfahrt_t('SEITE.KOPF_ERGEBNIS')) ?></td>
    <td><?= $abf_k_alter < 0 ? '&ndash;'
        : ($abf_k_ok === 1 ? '<span class="sm-an">' . e(abfahrt_t('SEITE.KOPF_OK')) . '</span>'
                           : '<span class="sm-aus">' . e(sprintf(abfahrt_t('TEST.A_ERGEBNIS_FEHLER'),
                                 abfahrt_fehler_wirksam($abf_k_st), abfahrt_grund_wirksam($abf_k_st))) . '</span>') ?></td></tr>
<tr><td><?= e(abfahrt_t('SEITE.KOPF_ABFAHRT')) ?></td>
    <td><?= ($abf_k_ok === 1 && (int) $abf_k_st['abfahrt_in'] !== 9999)
        ? e(sprintf(abfahrt_t('SEITE.KOPF_MIN'), (int) $abf_k_st['abfahrt_in'])) : '&ndash;' ?></td></tr>
<tr><td><?= e(abfahrt_t('SEITE.KOPF_KALENDER')) ?></td>
    <td><?= (int) $abf_kal_echt ?></td></tr>
<?php if (!empty($abfcfg['reichweite_ein'])) {     /* 1.6.45 Reichweitenwarnung: aus stand.json und haus_quellen.json, keine Anfrage */
    $abf_rw = abfahrt_reichweite_lage($abfcfg, $abf_k_st); ?>
<tr><td><?= e(abfahrt_t('SEITE.KOPF_STRECKE')) ?></td>
    <td><?= $abf_rw['strecke_km'] >= 0 ? e(sprintf(abfahrt_t('SEITE.KOPF_STRECKE_WERT'), $abf_rw['strecke_km'], $abf_rw['bedarf_km'], $abf_rw['reserve'])) : '&ndash;' ?></td></tr>
<tr><td><?= e(abfahrt_t('SEITE.KOPF_LADEWARNUNG')) ?></td>
    <td><?= $abf_rw['ladewarnung'] === 1 ? '<span class="sm-aus">' . e(abfahrt_t('SEITE.KOPF_LW_JA')) . '</span>'
        : ($abf_rw['ladewarnung'] === 0 ? '<span class="sm-an">' . e(abfahrt_t('SEITE.KOPF_LW_NEIN')) . '</span>' : e(abfahrt_t('SEITE.KOPF_LW_OHNE'))) ?></td></tr>
<?php foreach ($abf_rw['fahrzeuge'] as $abf_rn => $abf_re) { ?>
<tr><td><?= e(sprintf(abfahrt_t('SEITE.KOPF_FAHRZEUG'), $abf_rn)) ?></td>
    <td><?= e(abfahrt_reichweite_fahrzeug_text($abf_re)) ?></td></tr>
<?php } } ?>
</table>

<?php /* Welcher Reiter offen ist, entscheidet der SERVER: sm-active steht schon
         im ausgelieferten HTML, an der Leiste UND am Bereich. Die fuenf Zeilen
         stehen bewusst ausgeschrieben da - die Pruefwerkzeuge lesen den
         QUELLTEXT. */ ?>
<div class="sm-tabs">
    <a class="sm-tab<?= $active_tab === 'tab-settings' ? ' sm-active' : '' ?>" data-ziel="tab-settings" href="index.php?form=settings"><?= e(abfahrt_t('REITER.EINSTELLUNGEN')) ?></a>
    <a class="sm-tab<?= $active_tab === 'tab-schaubild' ? ' sm-active' : '' ?>" data-ziel="tab-schaubild" href="index.php?form=schaubild"><?= e(abfahrt_t('SCHAUBILD.REITER')) ?></a>
    <a class="sm-tab<?= $active_tab === 'tab-mqtt' ? ' sm-active' : '' ?>" data-ziel="tab-mqtt" href="index.php?form=mqtt">MQTT</a>
    <a class="sm-tab<?= $active_tab === 'tab-loxone' ? ' sm-active' : '' ?>" data-ziel="tab-loxone" href="index.php?form=loxone"><?= e(abfahrt_t('REITER.LOXONE')) ?></a>
    <a class="sm-tab<?= $active_tab === 'tab-test' ? ' sm-active' : '' ?>" data-ziel="tab-test" href="index.php?form=test"><?= e(abfahrt_t('REITER.TEST')) ?></a>
    <a class="sm-tab<?= $active_tab === 'tab-log' ? ' sm-active' : '' ?>" data-ziel="tab-log" href="index.php?form=log"><?= e(abfahrt_t('REITER.LOG')) ?></a>
</div>

<!-- ================= Reiter: Einstellungen ================= -->
<div class="sm-seite<?= $active_tab === 'tab-settings' ? ' sm-active' : '' ?>" id="tab-settings">
<div class="sm-hinweis"><?= abfahrt_t('SEITE.WAS_IST_DAS') ?></div>
<?php /* Eine Legende oben im Reiter, mit genau den Farben, die hier als Knopf
         vorkommen (Regeln/04). Bis 1.6.9 standen zwei Legenden mitten im
         Reiter, und keine nannte alle Farben. */ ?>
<div class="sm-legende">
<span><i class="sm-punkt sm-b-lesen"></i> <?= e(abfahrt_t('LEGENDE.LESEN')) ?></span>
<span><i class="sm-punkt sm-b-aktion"></i> <?= e(abfahrt_t('LEGENDE.AKTION')) ?></span>
</div>
<form action="index.php" method="post" autocomplete="off">
<input data-role="none" type="hidden" name="save" value="1">
<input data-role="none" type="hidden" name="activetab" value="tab-settings">
<input data-role="none" type="hidden" name="formtoken" value="<?= e(abf_formtoken($abfcfg)) ?>">
<?php /* Dieser Knopf ist der ERSTE Absendeknopf des Formulars und deshalb
         derjenige, den die Eingabetaste ausloest. */ ?>
<button data-role="none" type="submit" name="save" value="1" tabindex="-1"
        aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;"></button>

<h2><?= e(abfahrt_t('SEITE.H_KALENDER')) ?></h2>
<p class="sm-small"><?= abfahrt_t('SEITE.KALENDER_HINWEIS') ?></p>
<p class="sm-small"><?= e(abfahrt_t('SEITE.GEHEIM_HINWEIS')) ?></p>
<?php /* U1: Die Adresse steht nie mit Wert in der Seite - nur Rechner und
         Anfang daneben. Das versteckte Feld cal_idx[] steht als LETZTES Kind,
         damit die Breitenregeln (:first-child, :nth-child(2)) bleiben. */
for ($i = 0; $i < 10; $i++) { $cal = $abfcfg['calendars'][$i];
    $abf_kal_da = ($i < $abf_kal_echt && trim((string) $cal['url']) !== ''); ?>
<div class="sm-cal">
    <input data-role="none" type="text" name="cal_name[]" value="<?= e(abf_w('cal_name', $cal['name'], $i)) ?>"<?= abf_m('cal_name', $i) ?> placeholder="<?= e(abfahrt_t('SEITE.P_KAL_NAME')) ?>">
    <input data-role="none" type="text" name="cal_url[]" value="" autocomplete="off"<?= abf_m('cal_url', $i) ?> placeholder="<?= e(abf_erneut('cal_url', $i) ? abfahrt_t('SEITE.P_ERNEUT') : ($abf_kal_da ? abfahrt_t('SEITE.P_KAL_BEHALTEN') : 'https://calendar.google.com/calendar/ical/.../basic.ics')) ?>">
    <button data-role="none" class="sm-rfbtn" type="submit" name="refresh" value="<?= $i ?>" formnovalidate title="<?= e(abfahrt_t('SEITE.T_NEU_EINLESEN')) ?>"><?= e(abfahrt_t('SEITE.K_NEU_EINLESEN')) ?></button>
    <input data-role="none" type="hidden" name="cal_idx[]" value="<?= $i < $abf_kal_echt ? $i : '' ?>">
</div>
<?php if ($abf_kal_da) { ?>
<div class="sm-small" style="margin:-2px 0 8px;"><?= e(sprintf(abfahrt_t('SEITE.KAL_HINTERLEGT'), abfahrt_adresse_kurz($cal['url']))) ?>
    <label style="display:inline-flex;align-items:center;gap:6px;margin:0 0 0 14px;font-weight:normal;"><input data-role="none" type="checkbox" name="cal_loeschen[<?= $i ?>]" value="1"<?= abf_h('cal_loeschen', false, $i) ? ' checked' : '' ?><?= abf_m('cal_loeschen', $i) ?>> <?= e(abfahrt_t('SEITE.L_KAL_LOESCHEN')) ?></label></div>
<?php } ?>
<?php } ?>

<h2><?= e(abfahrt_t('SEITE.H_KARTENDIENST')) ?></h2>
<div class="sm-row">
    <div>
        <label><?= e(abfahrt_t('SEITE.L_DIENST')) ?></label>
<?php $abf_prov = abf_w('provider', $abfcfg['provider']); ?>
        <select data-role="none" name="provider" id="provider"<?= abf_m('provider') ?>>
            <option value="tomtom"<?= $abf_prov === 'tomtom' ? ' selected' : '' ?>><?= e(abfahrt_t('SEITE.O_TOMTOM')) ?></option>
            <option value="google"<?= $abf_prov === 'google' ? ' selected' : '' ?>>Google Maps (Directions API)</option>
            <option value="here"<?= $abf_prov === 'here' ? ' selected' : '' ?>>HERE (Routing v8)</option>
        </select>
        <div class="sm-small"><?= e(abfahrt_t('SEITE.SCHLUESSEL_BEI')) ?>
            <a href="https://developer.tomtom.com" target="_blank" rel="noopener noreferrer">developer.tomtom.com</a> |
            <a href="https://console.cloud.google.com" target="_blank" rel="noopener noreferrer">Google Cloud Console</a> |
            <a href="https://platform.here.com" target="_blank" rel="noopener noreferrer">platform.here.com</a></div>
    </div>
    <div>
        <label><?= e(abfahrt_t('SEITE.L_API_KEY')) ?></label>
<?php /* U1: nie mit Wert in der Seite; leer abgeschickt heisst behalten. */
$abf_key_laenge = strlen((string) $abfcfg['api_key']); ?>
        <input data-role="none" type="password" name="api_key" value="" autocomplete="new-password"<?= abf_m('api_key') ?> placeholder="<?= e(abf_erneut('api_key') ? abfahrt_t('SEITE.P_ERNEUT') : ($abf_key_laenge > 0 ? sprintf(abfahrt_t('SEITE.P_API_KEY_HINTERLEGT'), $abf_key_laenge) : abfahrt_t('SEITE.P_API_KEY'))) ?>">
<?php if ($abf_key_laenge > 0) { ?>
        <div class="sm-small"><?= e(sprintf(abfahrt_t('SEITE.KEY_HINTERLEGT'), $abf_key_laenge)) ?>
            <label style="display:inline-flex;align-items:center;gap:6px;margin:0 0 0 14px;font-weight:normal;"><input data-role="none" type="checkbox" name="api_key_loeschen" value="1"<?= abf_h('api_key_loeschen', false) ? ' checked' : '' ?><?= abf_m('api_key_loeschen') ?>> <?= e(abfahrt_t('SEITE.L_KEY_LOESCHEN')) ?></label></div>
<?php } ?>
    </div>
</div>

<label><?= e(abfahrt_t('SEITE.L_ADRESSE')) ?></label>
<input data-role="none" type="text" name="home_address" value="<?= e(abf_w('home_address', $abfcfg['home_address'])) ?>"<?= abf_m('home_address') ?> placeholder="<?= e(abfahrt_t('SEITE.P_ADRESSE')) ?>">

<label><?= e(abfahrt_t('SEITE.L_IGNORIERT')) ?></label>
<input data-role="none" type="text" name="ignore_locations" value="<?= e(abf_w('ignore_locations', $abfcfg['ignore_locations'])) ?>"<?= abf_m('ignore_locations') ?> placeholder="online, teams, zoom, ...">
<div class="sm-small"><?= abfahrt_t('SEITE.IGNORIERT_HINWEIS') ?></div>

<h2><?= e(abfahrt_t('SEITE.H_ZEITEN')) ?></h2>
<div class="sm-row">
    <div>
        <label><?= e(abfahrt_t('SEITE.L_ANKUNFT')) ?></label>
        <input data-role="none" type="number" name="arrival_min" value="<?= e(abf_w('arrival_min', $abfcfg['arrival_min'])) ?>"<?= abf_m('arrival_min') ?> min="0" max="120">
        <div class="sm-small"><?= e(abfahrt_t('SEITE.ANKUNFT_HINWEIS')) ?></div>
    </div>
    <div>
        <label><?= e(abfahrt_t('SEITE.L_PUFFER')) ?></label>
        <input data-role="none" type="number" name="buffer_min" value="<?= e(abf_w('buffer_min', $abfcfg['buffer_min'])) ?>"<?= abf_m('buffer_min') ?> min="0" max="120">
        <div class="sm-small"><?= e(abfahrt_t('SEITE.PUFFER_HINWEIS')) ?></div>
    </div>
    <div>
        <label><?= e(abfahrt_t('SEITE.L_ZEITFENSTER')) ?></label>
        <input data-role="none" type="number" name="lookahead_hours" value="<?= e(abf_w('lookahead_hours', $abfcfg['lookahead_hours'])) ?>"<?= abf_m('lookahead_hours') ?> min="1" max="48">
        <div class="sm-small"><?= e(abfahrt_t('SEITE.ZEITFENSTER_HINWEIS')) ?></div>
    </div>
</div>

<h2><?= e(abfahrt_t('TEXT.H_FAHRZEIT')) ?></h2>
<label style="display:inline-flex;align-items:center;gap:6px;">
    <input data-role="none" type="checkbox" name="route_departat" <?= abf_h('route_departat', !empty($abfcfg['route_departat'])) ? 'checked' : '' ?><?= abf_m('route_departat') ?>> <?= abfahrt_t('TEXT.L_DEPARTAT') ?>
</label>
<div class="sm-small"><?= abfahrt_t('TEXT.DEPARTAT_HINWEIS') ?></div>

<h2><?= e(abfahrt_t('TEXT.H_ORTSBUCH')) ?></h2>
<div class="sm-small" style="margin-bottom:6px;"><?= abfahrt_t('TEXT.ORTSBUCH_HINWEIS') ?></div>
<div class="sm-breit">
<table class="sm-tbl">
<tr><th style="width:34%"><?= e(abfahrt_t('TEXT.TH_ORTSANGABE')) ?></th><th><?= e(abfahrt_t('TEXT.TH_ADRESSE')) ?></th></tr>
<?php for ($abf_o = 0; $abf_o < 10; $abf_o++) {
    $abf_e = isset($abfcfg['ortsbuch'][$abf_o]) && is_array($abfcfg['ortsbuch'][$abf_o])
           ? $abfcfg['ortsbuch'][$abf_o] : ['muster' => '', 'adresse' => '']; ?>
<tr><td><input data-role="none" type="text" name="ob_muster[]" value="<?= e(abf_w('ob_muster', $abf_e['muster'] ?? '', $abf_o)) ?>"<?= abf_m('ob_muster', $abf_o) ?>></td>
    <td><input data-role="none" type="text" name="ob_adresse[]" value="<?= e(abf_w('ob_adresse', $abf_e['adresse'] ?? '', $abf_o)) ?>"<?= abf_m('ob_adresse', $abf_o) ?>></td></tr>
<?php } ?>
</table>
</div>

<h2><?= e(abfahrt_t('TEXT.H_GANZTAGS')) ?></h2>
<label style="display:inline-flex;align-items:center;gap:6px;margin-right:18px;">
    <input data-role="none" type="checkbox" name="ganztags_ein" <?= abf_h('ganztags_ein', !empty($abfcfg['ganztags_ein'])) ? 'checked' : '' ?><?= abf_m('ganztags_ein') ?>> <?= e(abfahrt_t('TEXT.L_GANZTAGS')) ?>
</label>
<label style="display:inline-flex;align-items:center;gap:6px;">
    <?= e(abfahrt_t('TEXT.L_GANZTAGS_ZEIT')) ?>
    <input data-role="none" type="time" name="ganztags_zeit" value="<?= e(abf_w('ganztags_zeit', $abfcfg['ganztags_zeit'])) ?>"<?= abf_m('ganztags_zeit') ?>>
</label>
<div class="sm-small"><?= abfahrt_t('TEXT.GANZTAGS_HINWEIS') ?></div>

<h2><?= e(abfahrt_t('SEITE.H_SPRACHAUSGABE')) ?></h2>
<?php /* Nr. 36 b, Stufe 2: der Formularblock der gemeinsamen Sprachausgabe
   (ansage_formular_html(), Klassen sm-feld/sm-hilfe/sm-hinweis aus der Vorlage). X-2
   ueber die Helfer der Linie. Die Sprechtoken reisen nie in die Seite (Kennwortfeld, der
   Platzhalter nennt nur die Laenge). */
echo ansage_formular_html($abfcfg['tts'], array(
    'w' => function ($n, $g) { return abf_w($n, $g); },
    'm' => function ($n) { return abf_m($n); },
    'c' => function ($n, $g) { return abf_h($n, $g); },
    'modi' => abfahrt_ansage_modi(),
    /* Welle Mehrfach-Ziele (Sprachmodul 1.2.1): Tabelle der weiteren Ausgabeziele; nach einer Beanstandung traegt sie das Eingetippte. */
    'ziele' => abfahrt_mit_zielen(),
    'ziele_post' => abf_eingabe_aktiv('tts_ziel_art') ? abf_eingaben()['werte'] : null), abfahrt_ansage_k());
echo abfahrt_ansage_tafel_html($abfcfg, function ($n) { return abf_m($n); }, function ($n, $g) { return abf_w($n, $g); }, function ($n, $g) { return abf_h($n, $g); }); ?>
<?= abfahrt_meld_form_html($abfcfg) ?>
<div class="sm-hilfe"><?= e(abfahrt_t('TTS.H_TESTANSAGE')) ?></div>
<div class="sm-feld">
<?php if ($abf_ms4h !== null) { ?>
  <?php if (!empty($abf_ms4h['gefunden'])) { ?>
    <div class="sm-alert sm-info"><?= sprintf(abfahrt_t('MS4H.GEFUNDEN'), (int) $abf_ms4h['port'], e($abf_ms4h['quelle'])) ?></div>
  <?php } else { ?>
    <div class="sm-warnung"><?= abfahrt_t('MS4H.NICHTS') ?></div>
  <?php } ?>
<?php } ?>
<div class="sm-knopfreihe">
<?php /* Der Suchknopf traegt seinen Namen selbst und sitzt im
         Einstellungsformular (ein zweites darin verwirft der Browser). Seit
         1.6.16 speichert er vorher wie "Neu einlesen" (U3) und traegt
         deshalb die Aktionsfarbe. */ ?>
    <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="ms4h_suchen" value="1" title="<?= e(abfahrt_t('MS4H.T_SUCHEN')) ?>"><?= e(abfahrt_t('MS4H.K_SUCHEN')) ?></button>
</div>
<div class="sm-small"><?= abfahrt_t('MS4H.HINWEIS') ?></div>
</div>

<label><?= e(abfahrt_t('TEXT.L_ANSAGE_VORLAGE')) ?></label>
<input data-role="none" type="text" name="ansage_vorlage" value="<?= e(abf_w('ansage_vorlage', $abfcfg['ansage_vorlage'])) ?>"<?= abf_m('ansage_vorlage') ?>>
<div class="sm-small"><?= abfahrt_t('TEXT.ANSAGE_HINWEIS') ?></div>
<?php /* Gruppe 18 (1.6.31; Entscheidung ab 3/4, Entwurf G18 2.6): Abnehmer der Haus-Themen, beide ab Werk aus. */ ?>
<h3 class="sm-h3"><?= e(abfahrt_t('HAUS.H_ABNEHMER')) ?></h3>
<label style="display:inline-flex;align-items:center;gap:6px;">
    <input data-role="none" type="checkbox" name="anwesenheit_ein" value="1"<?= abf_h('anwesenheit_ein', !empty($abfcfg['anwesenheit_ein'])) ? ' checked' : '' ?><?= abf_m('anwesenheit_ein') ?>> <?= e(abfahrt_t('HAUS.L_ANWESENHEIT')) ?>
</label>
<label style="display:inline-flex;align-items:center;gap:6px;">
    <input data-role="none" type="checkbox" name="abfuhr_satz_ein" value="1"<?= abf_h('abfuhr_satz_ein', !empty($abfcfg['abfuhr_satz_ein'])) ? ' checked' : '' ?><?= abf_m('abfuhr_satz_ein') ?>> <?= e(abfahrt_t('HAUS.L_ABFUHR')) ?>
</label>
<div class="sm-small"><?= abfahrt_t('HAUS.HINWEIS_ABNEHMER') ?></div>
<?php /* 1.6.45 (Entscheidung des Hausherrn 21.11.2026): Reichweitenwarnung, ab Werk aus - Abnehmer von haus/fahrzeug. */ ?>
<h3 class="sm-h3"><?= e(abfahrt_t('HAUS.H_REICHWEITE')) ?></h3>
<label style="display:inline-flex;align-items:center;gap:6px;">
    <input data-role="none" type="checkbox" name="reichweite_ein" value="1"<?= abf_h('reichweite_ein', !empty($abfcfg['reichweite_ein'])) ? ' checked' : '' ?><?= abf_m('reichweite_ein') ?>> <?= e(abfahrt_t('HAUS.L_REICHWEITE')) ?>
</label>
<div class="sm-row">
    <div>
        <label><?= e(abfahrt_t('HAUS.L_REICHWEITE_FAHRZEUGE')) ?></label>
        <input data-role="none" type="text" name="reichweite_fahrzeuge" value="<?= e(abf_w('reichweite_fahrzeuge', $abfcfg['reichweite_fahrzeuge'])) ?>"<?= abf_m('reichweite_fahrzeuge') ?>>
        <div class="sm-small"><?= abfahrt_t('HAUS.REICHWEITE_FAHRZEUGE_HINWEIS') ?></div>
    </div>
    <div>
        <label><?= e(abfahrt_t('HAUS.L_REICHWEITE_RESERVE')) ?></label>
        <input data-role="none" type="number" name="reichweite_reserve" value="<?= e(abf_w('reichweite_reserve', $abfcfg['reichweite_reserve'])) ?>"<?= abf_m('reichweite_reserve') ?> min="0" max="100">
        <div class="sm-small"><?= abfahrt_t('HAUS.REICHWEITE_RESERVE_HINWEIS') ?></div>
    </div>
</div>
<label style="display:inline-flex;align-items:center;gap:6px;">
    <input data-role="none" type="checkbox" name="reichweite_ansage_ein" value="1"<?= abf_h('reichweite_ansage_ein', !empty($abfcfg['reichweite_ansage_ein'])) ? ' checked' : '' ?><?= abf_m('reichweite_ansage_ein') ?>> <?= e(abfahrt_t('HAUS.L_REICHWEITE_ANSAGE')) ?>
</label>
<div class="sm-small"><?= abfahrt_t('HAUS.REICHWEITE_HINWEIS') ?></div>

<h2><?= e(abfahrt_t('SEITE.H_BENACHRICHTIGUNGEN')) ?></h2>
<div style="margin-bottom:10px;">
    <label style="display:inline-flex;align-items:center;gap:6px;margin-right:24px;">
        <input data-role="none" type="checkbox" name="notify_audio" <?= abf_h('notify_audio', !empty($abfcfg['notify']['audio'])) ? 'checked' : '' ?><?= abf_m('notify_audio') ?>> <?= e(abfahrt_t('SEITE.L_AUDIO_AKTIV')) ?>
    </label>
    <label style="display:inline-flex;align-items:center;gap:6px;">
        <input data-role="none" type="checkbox" name="notify_push" <?= abf_h('notify_push', !empty($abfcfg['notify']['push'])) ? 'checked' : '' ?><?= abf_m('notify_push') ?>> <?= e(abfahrt_t('SEITE.L_PUSH_AKTIV')) ?>
    </label>
    <div class="sm-small"><?= abfahrt_t('SEITE.BENACHRICHTIGUNG_HINWEIS') ?></div>
</div>

<h2><?= e(abfahrt_t('SEITE.H_SPERRZEITEN')) ?></h2>
<div class="sm-small" style="margin-bottom:6px;"><?= abfahrt_t('SEITE.SPERRZEITEN_HINWEIS') ?></div>
<div style="margin-bottom:8px;">
    <label style="display:inline-flex;align-items:center;gap:6px;">
        <input data-role="none" type="checkbox" name="quiet_push" <?= abf_h('quiet_push', !empty($abfcfg['quiet_push'])) ? 'checked' : '' ?><?= abf_m('quiet_push') ?>> <?= e(abfahrt_t('TEXT.L_QUIET_PUSH')) ?>
    </label>
</div>
<div class="sm-breit">
<table class="sm-qt">
<?php $days = abfahrt_quiet_labels();
foreach ($days as $d => $dayname) { ?>
<tr<?= $d === 8 ? ' style="height:34px;vertical-align:bottom;"' : '' ?>>
    <td style="width:28px;"><input data-role="none" type="checkbox" name="quiet_on[<?= $d ?>]" <?= abf_h('quiet_on', !empty($abfcfg['quiet'][$d]['on']), $d) ? 'checked' : '' ?><?= abf_m('quiet_on', $d) ?>></td>
    <td style="width:105px;"><?= $d >= 8 ? '<b>' . e($dayname) . '</b>' : e($dayname) ?></td>
    <td style="width:100px;"><?= e(abfahrt_t('SEITE.SPERRZEIT_VON')) ?></td>
    <td style="width:100px;"><input data-role="none" type="time" name="quiet_from[<?= $d ?>]" value="<?= e(abf_w('quiet_from', $abfcfg['quiet'][$d]['from'], $d)) ?>"<?= abf_m('quiet_from', $d) ?>></td>
    <td style="width:34px;text-align:center;"><?= e(abfahrt_t('SEITE.SPERRZEIT_BIS')) ?></td>
    <td style="width:100px;"><input data-role="none" type="time" name="quiet_to[<?= $d ?>]" value="<?= e(abf_w('quiet_to', $abfcfg['quiet'][$d]['to'], $d)) ?>"<?= abf_m('quiet_to', $d) ?>></td>
    <td><?= e(abfahrt_t('SEITE.SPERRZEIT_UHR')) ?></td>
</tr>
<?php } ?>
</table>
</div>
<?php $abf_tag = abfahrt_daytype();
$abf_regel = abfahrt_quiet_rule($abfcfg); ?>
<div class="sm-small" style="margin-top:6px;">
<?= abfahrt_t('SEITE.SONDERTAGE_HINWEIS') ?><br>
<?php if ($abf_tag['quelle'] === 'keine') {
    echo e(abfahrt_t('SEITE.STATUS_KEIN_FERIENPLUGIN'));
} else {
    $abf_namen = abfahrt_quiet_labels();
    $liste = [];
    if (!empty($abf_tag['urlaub'])) { $liste[] = $abf_namen[10]; }
    if (!empty($abf_tag['feiertag'])) { $liste[] = $abf_namen[8]; }
    if (!empty($abf_tag['ferien'])) { $liste[] = $abf_namen[9]; }
    $abf_heute = $liste ? implode(' + ', $liste) . ((($abf_tag['name'] ?? '') !== '') ? ' (' . $abf_tag['name'] . ')' : '')
                        : abfahrt_t('SEITE.STATUS_NORMALTAG');
    echo sprintf(e(abfahrt_t('SEITE.STATUS_HEUTE')), '<b>' . e($abf_heute) . '</b>',
                 '<b>' . e($abf_regel[0] ? $abf_regel[1] : abfahrt_t('SEITE.STATUS_KEINE_ZEILE')) . '</b>');
} ?>
</div>

<div class="sm-knopfreihe">
<button data-role="none" class="sm-btn sm-b-aktion sm-speichern" type="submit"><?= e(abfahrt_t('SEITE.K_SPEICHERN')) ?></button>
</div>
</form>

<?php /* Sichern und Zurueckspielen: HINTER dem Ende des Einstellungsformulars,
         mit zwei eigenen Formularen (der Download ruft exit, das Zurueckspielen
         braucht multipart). */ ?>
<h2><?= e(abfahrt_t('TEXT.H_SICHERUNG')) ?></h2>
<div class="sm-hinweis"><?= abfahrt_t('TEXT.SICH_ERKLAERUNG') ?></div>
<div class="sm-warnung"><?= abfahrt_t('TEXT.SICH_WARNUNG') ?></div>
<?php /* X-3 (Welle 2): Wuerde das Zurueckspielen die eigene Sicherung abweisen,
         steht es hier - gelb, nur Namen. Frisch gelesen: $abfcfg ist oben auf
         zehn Kalenderzeilen aufgefuellt. */
$abf_sich_warn = abfahrt_rueckspiel_altwerte(abfahrt_config());
if ($abf_sich_warn) { ?>
<div class="sm-warnung"><?= e(sprintf(abfahrt_t('TEXT.SICH_WARN_KNOPF'), implode(', ', $abf_sich_warn))) ?></div>
<?php } ?>
<div class="sm-knopfreihe">
  <form action="index.php" method="post">
    <input data-role="none" type="hidden" name="activetab" value="tab-settings">
    <input data-role="none" type="hidden" name="formtoken" value="<?= e(abf_formtoken($abfcfg)) ?>">
    <button data-role="none" class="sm-btn sm-b-lesen" type="submit" name="abfahrt_sichern" value="1"><?= e(abfahrt_t('TEXT.K_SICHERN')) ?></button>
  </form>
  <form action="index.php" method="post" enctype="multipart/form-data">
    <input data-role="none" type="hidden" name="activetab" value="tab-settings">
    <input data-role="none" type="hidden" name="formtoken" value="<?= e(abf_formtoken($abfcfg)) ?>">
    <input data-role="none" type="file" name="abfahrt_sicherung" accept=".json">
    <?= sicherung_haken_zeile(abfahrt_sicherung_beschreibung()) ?>
    <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="abfahrt_zurueck" value="1"><?= e(abfahrt_t('TEXT.K_ZURUECK')) ?></button>
  </form>
</div>
</div>

<!-- ================= Reiter: Schaubild ================= -->
<div class="sm-seite<?= $active_tab === 'tab-schaubild' ? ' sm-active' : '' ?>" id="tab-schaubild">
<h2><?= e(abfahrt_t('SCHAUBILD.REITER')) ?></h2>
<?= schaubild_reiter_html($abf_sb, $abf_sb_felder) ?>
</div>

<!-- ================= Reiter: MQTT ================= -->
<div class="sm-seite<?= $active_tab === 'tab-mqtt' ? ' sm-active' : '' ?>" id="tab-mqtt">
<h2>MQTT</h2>
<?php if (!$abf_mz['gefunden']) { ?>
<div class="sm-alert sm-err"><?= abfahrt_t('MQTT.KEIN_ABSCHNITT') ?></div>
<?php } elseif (!$abf_mz['autostart']) { ?>
<div class="sm-alert sm-err"><?= abfahrt_t('MQTT.KEIN_AUTOSTART') ?></div>
<?php } else { ?>
<div class="sm-alert sm-info"><?= sprintf(abfahrt_t('MQTT.OK'), (int) $abf_mz['udpport']) ?></div>
<?php } ?>

<div class="sm-step"><?= abfahrt_t('MQTT.WARUM') ?></div>

<h3 class="sm-h3"><?= e(abfahrt_t('MQTT.H_ABO')) ?></h3>
<div class="sm-small"><?= e(abfahrt_t('MQTT.ABO_TEXT')) ?></div>
<div class="sm-mono" style="display:block;padding:8px;margin:6px 0;"><?= e($abfcfg['mqtt_topic']) ?>/#</div>
<div class="<?= $abf_abo_klasse ?>"><?= abfahrt_abo_text() ?></div>

<h3 class="sm-h3"><?= e(abfahrt_t('MQTT.H_THEMEN')) ?></h3>
<?php $abf_w = abfahrt_werte(abfahrt_stand(), $abfcfg); ?>
<table class="sm-tbl">
<tr><th><?= e(abfahrt_t('MQTT.T_THEMA')) ?></th><th><?= e(abfahrt_t('MQTT.T_BEDEUTUNG')) ?></th><th><?= e(abfahrt_t('MQTT.T_RETAIN')) ?></th><th><?= e(abfahrt_t('MQTT.T_WERT')) ?></th></tr>
<?php foreach (abfahrt_felder() as $abf_n => $abf_d) { if (empty($abf_d[5])) { continue; } ?>
<tr><td><span class="sm-mono"><?= e($abfcfg['mqtt_topic']) ?>/<?= e($abf_n) ?></span></td>
    <td><?= e(abfahrt_t($abf_d[3])) ?></td>
    <td><?= e(abfahrt_t(!empty($abf_d[4]) ? 'MQTT.RETAIN_JA' : 'MQTT.RETAIN_NEIN')) ?></td>
    <td><?= isset($abf_w[$abf_n]) ? e($abf_w[$abf_n]) : '&mdash;' ?></td></tr>
<?php } ?>
<?php /* M6: die Lebenszeichen-Themen aus abfahrt_lebenszeichen_themen(). */
foreach (abfahrt_lebenszeichen_themen() as $abf_lz => $abf_lz_text) { ?>
<tr><td><span class="sm-mono"><?= e($abfcfg['mqtt_topic']) ?>/<?= e($abf_lz) ?></span></td>
    <td><?= e(abfahrt_t($abf_lz_text)) ?></td>
    <td><?= e(abfahrt_t('MQTT.RETAIN_NIE')) ?></td>
    <td>&mdash;</td></tr>
<?php } ?>
</table>
<div class="sm-small"><?= abfahrt_t('MQTT.RETAIN_ERKLAERUNG') ?></div>
<div class="sm-small"><?= abfahrt_t('MQTT.LZ_ERKLAERUNG') ?></div>

<form action="index.php" method="post">
<input data-role="none" type="hidden" name="save_mqtt" value="1">
<input data-role="none" type="hidden" name="formtoken" value="<?= e(abf_formtoken($abfcfg)) ?>">
<input data-role="none" type="hidden" name="activetab" value="tab-mqtt">
<div class="sm-row"><label><input data-role="none" type="checkbox" name="mqtt_ein" value="1"<?= abf_h('mqtt_ein', !empty($abfcfg['mqtt_ein'])) ? ' checked' : '' ?><?= abf_m('mqtt_ein') ?>> <?= e(abfahrt_t('MQTT.L_EIN')) ?></label></div>
<div class="sm-row"><label><?= e(abfahrt_t('MQTT.L_TOPIC')) ?></label>
<input data-role="none" type="text" name="mqtt_topic" value="<?= e(abf_w('mqtt_topic', $abfcfg['mqtt_topic'])) ?>"<?= abf_m('mqtt_topic') ?> size="24"></div>
<?php /* Gruppe 2 / MQTT (1.6.30; Entwurf gemeinsam 2.11): Haken der Befehlsbruecke, ab Werk aus. */ ?>
<div class="sm-row"><label><input data-role="none" type="checkbox" name="befehle_mqtt_ein" value="1"<?= abf_h('befehle_mqtt_ein', !empty($abfcfg['befehle_mqtt_ein'])) ? ' checked' : '' ?><?= abf_m('befehle_mqtt_ein') ?>> <?= e(abfahrt_t('BEFEHL.L_ANNEHMEN')) ?></label></div>
<div class="sm-small"><?= abfahrt_t('BEFEHL.H_ANNEHMEN') ?></div>
<div class="sm-small"><?= sprintf(abfahrt_t('BEFEHL.H_THEMEN'), e($abfcfg['mqtt_topic'])) ?></div>
<?php /* Gruppe 18 (1.6.31; V1, Entwurf G18 2.5): Anbieter haus/abfahrt/in_min, ab Werk aus. */ ?>
<div class="sm-row"><label><input data-role="none" type="checkbox" name="haus_abfahrt_ein" value="1"<?= abf_h('haus_abfahrt_ein', !empty($abfcfg['haus_abfahrt_ein'])) ? ' checked' : '' ?><?= abf_m('haus_abfahrt_ein') ?>> <?= e(abfahrt_t('HAUS.L_ANBIETER')) ?></label></div>
<div class="sm-small"><?= abfahrt_t('HAUS.HINWEIS_ANBIETER') ?></div>
<div class="sm-row"><label><?= e(abfahrt_t('TEXT.L_MQTT_VOLLSEND')) ?></label>
<input data-role="none" type="number" name="mqtt_vollsend_min" value="<?= e(abf_w('mqtt_vollsend_min', $abfcfg['mqtt_vollsend_min'])) ?>"<?= abf_m('mqtt_vollsend_min') ?> min="0" max="1440"></div>
<div class="sm-small"><?= abfahrt_t('TEXT.MQTT_VOLLSEND_HINWEIS') ?></div>
<?php if ((int) ($abf_mz['fassung'] ?? 0) >= 2) {     /* Gruppe 18 (E3): unter V2 nur geaenderte Werte */ ?>
<div class="sm-small"><?= abfahrt_t('MQTT.VOLLSEND_V2') ?></div>
<?php } ?>
<div class="sm-legende"><span><i class="sm-punkt sm-b-aktion"></i> <?= e(abfahrt_t('LEGENDE.AKTION')) ?></span></div>
<div class="sm-knopfreihe">
<button data-role="none" class="sm-btn sm-b-aktion" type="submit"><?= e(abfahrt_t('SEITE.K_SPEICHERN')) ?></button>
</div>
</form>
</div>

<!-- ================= Reiter: Einbindung in Loxone ================= -->
<div class="sm-seite<?= $active_tab === 'tab-loxone' ? ' sm-active' : '' ?>" id="tab-loxone">
<h2><?= e(abfahrt_t('SEITE.H_EINBINDUNG')) ?></h2>
<p><?= abfahrt_t('SEITE.EINBINDUNG_TEXT') ?></p>

<?php /* Gruppe 2 / MQTT (1.6.30; Entwurf aa 2.5, Entwurf gemeinsam 2.11; Gliederung wie FerienFeiertage 1.2.27 und
   Abfuhrkalender 1.4.25): MQTT ist der Weg des Musterprojekts. Schritt 1 MQTT einschalten (Zustand), Schritt 2 das
   Gateway nach seiner Fassung (V1: das Plugin bringt sein Abo selbst mit; V2 und "nicht feststellbar": Hakenliste aus
   abfahrt_mqtt_hakenliste(), aufgeklappt), Schritt 3 die Namenstabelle (keine Importvorlage fuer Werte, Hausherr
   19.10.2026), Schritt 4 Ausfallerkennung, Schritt 5 der Befehl aus der Befehlsbruecke (bb_liste(), EINE Quelle mit
   der Vorlage), Schritt 6 die Baustein-Liste, Schritt 7 Gegenprobe. Der Weg ueber HTTP (bis 1.6.29 der Hauptteil
   dieses Reiters) steht unten zugeklappt, Tabellen und Vorlagen unveraendert. Alle Namen aus
   abfahrt_mqtt_gateway_name() / abfahrt_mqtt_namen(). */
$abf_gwf = (int) ($abf_mz['fassung'] ?? 0);
$abf_praefix = (string) $abfcfg['mqtt_topic'];
$abf_haken = abfahrt_mqtt_hakenliste($abf_praefix);
$abf_namen = abfahrt_mqtt_namen($abf_praefix);
$abf_bliste = abfahrt_befehle_liste(); ?>
<div class="sm-step"><b><?= e(abfahrt_t('LOX.S1_T')) ?></b><br><br>
<?= abfahrt_t('LOX.S1') ?>
<?php if (!empty($abfcfg['mqtt_ein'])) { ?>
<div class="sm-hinweis"><?= sprintf(abfahrt_t('LOX.S1_EIN'), e($abf_praefix)) ?></div>
<?php } else { ?>
<div class="sm-alert sm-err"><?= abfahrt_t('LOX.S1_AUS') ?></div>
<?php } ?>
</div>

<div class="sm-step"><b><?= e(abfahrt_t('LOX.S2_T')) ?></b><br><br>
<?= e(abfahrt_t('LOX.S2')) ?>
<div class="sm-mono" style="display:block;padding:8px;margin:6px 0;"><?= e($abf_praefix) ?>/#</div>
<div class="<?= $abf_abo_klasse ?>"><?= abfahrt_abo_text() ?></div>
<?php if ($abf_gwf !== 1) { ?>
<details open><summary><?= e(sprintf(abfahrt_t('LOX.HAKEN_AUF'), count($abf_haken))) ?></summary>
<div class="sm-small"><?= sprintf(abfahrt_t('LOX.HAKEN_VOR'), e($abf_praefix)) ?></div>
<div class="sm-breit"><table class="sm-tbl">
<tr><th style="width:34px;">#</th><th><?= e(abfahrt_t('LOX.T_HTHEMA')) ?></th><th><?= e(abfahrt_t('LOX.T_HNAME')) ?></th><th><?= e(abfahrt_t('MQTT.T_BEDEUTUNG')) ?></th><th><?= e(abfahrt_t('LOX.T_HART')) ?></th><th><?= e(abfahrt_t('LOX.T_HNONCACHED')) ?></th></tr>
<?php foreach ($abf_haken as $abf_hi => $abf_hz) { ?>
<tr><td><?= (int) $abf_hi + 1 ?></td><td><span class="sm-mono"><?= e($abf_hz[0]) ?></span></td><td><span class="sm-mono"><?= e($abf_hz[1]) ?></span></td><td><?= e($abf_hz[2]) ?></td><td><?= e(abfahrt_t('LOX.ART_ZAHL')) ?></td><td><?= $abf_hz[4] === 'N' ? '&#10004;' : '' ?></td></tr>
<?php } ?>
</table></div>
<div class="sm-small"><?= abfahrt_t('LOX.HAKEN_NONCACHED') ?></div>
<div class="sm-small"><?= sprintf(abfahrt_t('LOX.HAKEN_NACH'), e($abf_praefix)) ?></div>
</details>
<?php } ?>
<div class="sm-small"><?= abfahrt_t('LOX.S2_THEMEN') ?></div>
<div class="sm-small"><?= abfahrt_t('LOX.S2_NEUSTART') ?></div>
</div>

<div class="sm-step"><b><?= e(abfahrt_t('LOX.S3_T')) ?></b><br><br>
<?= abfahrt_t('LOX.S3_TEXT') ?>
<div class="sm-breit"><table class="sm-tbl">
<tr><th style="width:34px;">#</th><th><?= e(abfahrt_t('LOX.T_KOPIEREN')) ?></th><th><?= e(abfahrt_t('MQTT.T_BEDEUTUNG')) ?></th><th><?= e(abfahrt_t('LOX.T_BEREICH')) ?></th><th><?= e(abfahrt_t('LOX.T_HART')) ?></th></tr>
<?php foreach ($abf_namen as $abf_ni => $abf_nz) { ?>
<tr><td><?= (int) $abf_ni + 1 ?></td><td><span class="sm-mono"><?= e($abf_nz[1]) ?></span> <button data-role="none" type="button" class="sm-kopie" data-kopie="<?= e($abf_nz[1]) ?>"><?= e(abfahrt_t('LOX.KOPIEREN')) ?></button></td><td><?= e($abf_nz[2]) ?></td><td><?= e($abf_nz[4] . ' … ' . $abf_nz[5] . ($abf_nz[6] !== '' ? ' ' . $abf_nz[6] : '')) ?></td><td><?= e(abfahrt_t('LOX.ART_ZAHL')) ?></td></tr>
<?php } ?>
</table></div>
<div class="sm-small"><?= abfahrt_t('LOX.S3_DIGITAL') ?></div>
<?php /* 1.6.45: die drei Werte der Reichweitenwarnung - eigene Tabelle (abfahrt_mqtt_namen_reichweite()), damit die
   Nummern der Baustein-Liste und die Hakenliste gleich bleiben. */ ?>
<h4 class="sm-h4"><?= e(abfahrt_t('LOX.H_REICHWEITE')) ?></h4>
<div class="sm-small"><?= sprintf(abfahrt_t('LOX.REICHWEITE_TEXT'), e($abf_praefix)) ?></div>
<div class="sm-breit"><table class="sm-tbl">
<tr><th><?= e(abfahrt_t('LOX.T_HTHEMA')) ?></th><th><?= e(abfahrt_t('LOX.T_KOPIEREN')) ?></th><th><?= e(abfahrt_t('MQTT.T_BEDEUTUNG')) ?></th><th><?= e(abfahrt_t('LOX.T_BEREICH')) ?></th><th><?= e(abfahrt_t('SEITE.T_BEFEHLSERKENNUNG')) ?></th></tr>
<?php foreach (abfahrt_mqtt_namen_reichweite($abf_praefix) as $abf_rz) { ?>
<tr><td><span class="sm-mono"><?= e($abf_praefix . '/' . $abf_rz[0]) ?></span></td><td><span class="sm-mono"><?= e($abf_rz[1]) ?></span> <button data-role="none" type="button" class="sm-kopie" data-kopie="<?= e($abf_rz[1]) ?>"><?= e(abfahrt_t('LOX.KOPIEREN')) ?></button></td><td><?= e($abf_rz[2]) ?></td><td><?= e($abf_rz[4] . ' … ' . $abf_rz[5] . ($abf_rz[6] !== '' ? ' ' . $abf_rz[6] : '')) ?></td><td><span class="sm-mono"><?= e(abfahrt_suchtext($abf_rz[0])) ?></span></td></tr>
<?php } ?>
</table></div>
<div class="sm-small"><?= empty($abfcfg['reichweite_ein']) ? abfahrt_t('LOX.REICHWEITE_AUS') : abfahrt_t('LOX.REICHWEITE_EIN') ?></div>
<div class="sm-small"><?= abfahrt_t('LOX.S3_RECHTE') ?></div>
<div class="sm-small"><?= abfahrt_t('LOX.S3_MUSTER') ?></div>
<div class="sm-alert sm-info"><?= abfahrt_t('SEITE.FEHLER_CODES') ?></div>
<div class="sm-alert sm-info"><?= abfahrt_t('TEXT.FEHLER_ERLAEUTERUNG') ?></div>
<script>
(function () {
    document.querySelectorAll('.sm-kopie').forEach(function (k) {
        k.addEventListener('click', function () {
            var n = k.getAttribute('data-kopie');
            var fertig = function () { k.textContent = <?= json_encode(abfahrt_t('LOX.KOPIERT'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>; };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(n).then(fertig);
            } else {
                var f = document.createElement('textarea');
                f.value = n; document.body.appendChild(f); f.select();
                try { document.execCommand('copy'); fertig(); } catch (x) {}
                document.body.removeChild(f);
            }
        });
    });
})();
</script>
</div>

<div class="sm-step"><b><?= e(abfahrt_t('LOX.S4_T')) ?></b><br><br>
<?= sprintf(abfahrt_tn('LOX.S4_TEXT'), e(abfahrt_mqtt_gateway_name('status/zaehler', $abf_praefix)),
            e(abfahrt_mqtt_gateway_name('status/ok', $abf_praefix))) ?>
</div>

<div class="sm-step"><b><?= e(abfahrt_t('LOX.S5_T')) ?></b><br><br>
<?= abfahrt_tn('LOX.S5_TEXT') ?>
<?php if ($abf_bliste === null) { ?>
<div class="sm-alert sm-err"><?= e(abfahrt_t('LOX.S5_KEINE')) ?></div>
<?php } else { ?>
<div class="sm-breit"><table class="sm-tbl">
<tr><th><?= e(abfahrt_t('BEFEHL.T_BEDEUTUNG')) ?></th><th><?= e(abfahrt_t('BEFEHL.T_TITEL')) ?></th><th><?= e(abfahrt_t('BEFEHL.T_THEMA')) ?></th><th><?= e(abfahrt_t('BEFEHL.T_LOXONE')) ?></th><th><?= e(abfahrt_t('BEFEHL.T_SPERRE')) ?></th><th><?= e(abfahrt_t('BEFEHL.T_QUITTUNG')) ?></th></tr>
<?php foreach ($abf_bliste['befehle'] as $abf_bb) { ?>
<tr><td><?= e(abfahrt_t($abf_bb['kachel'])) ?></td><td><?= e($abf_bb['titel']) ?></td><td><span class="sm-mono"><?= e($abf_bb['thema']) ?></span></td><td><span class="sm-mono"><?= e(isset($abf_bb['loxone']['ein']) ? $abf_bb['loxone']['ein'] : '') ?></span></td><td><?= (int) $abf_bb['sperre_s'] ?> s</td><td><?= e(abfahrt_t($abf_bb['quittung'] === 'uebergeben' ? 'BEFEHL.Q_UEBERGEBEN' : 'BEFEHL.Q_AUSGEFUEHRT')) ?></td></tr>
<?php } ?>
</table></div>
<?php } ?>
<div class="sm-small"><?= abfahrt_t('LOX.VORLAGE_MQTT_TEXT') ?></div>
<div class="sm-legende">
<span><i class="sm-punkt sm-b-technik"></i> <?= e(abfahrt_t('LEGENDE.TECHNIK')) ?></span>
</div>
<div class="sm-knopfreihe">
<form action="index.php" method="post" style="margin:0;">
    <input data-role="none" type="hidden" name="download" value="xml_mqtt">
    <input data-role="none" type="hidden" name="formtoken" value="<?= e(abf_formtoken($abfcfg)) ?>">
    <input data-role="none" type="hidden" name="activetab" value="tab-loxone">
    <button data-role="none" class="sm-btn sm-b-technik" type="submit"><?= e(abfahrt_t('LOX.K_VORLAGE_MQTT')) ?></button>
</form>
</div>
<?php /* Nachzug Welle 13 (1.6.28): der Text nennt Anwesenheit und Bestaetigung mit Nummern {B..}/{F:..}. */ ?>
<?= abfahrt_tn('SEITE.LOGIK_TEXT') ?>
</div>

<div class="sm-step"><b><?= e(abfahrt_t('SEITE.H_STATUS')) ?></b><br><br>
<?= abfahrt_tn('SEITE.STATUS_TEXT') ?>
</div>

<div class="sm-step"><b><?= e(abfahrt_t('SEITE.H_AUDIO')) ?></b><br><br>
<?= abfahrt_tn('SEITE.AUDIO_TEXT') ?>
</div>

<div class="sm-step"><b><?= e(abfahrt_t('LOX.H_BAUSTEINE')) ?></b><br><br>
<?php /* Welle Bild 13 (1.6.27; Hausherr 11.10.2026: Vollausstattung, ein absoluter Laie soll das Maximum
         leicht uebernehmen koennen): die Seite "Abfahrtsassistent" aus dem LoxBerry-Plugins Musterprojekt
         (Musterprojekt/baustein_listen.txt, wortgleich). Gruppe 2 / MQTT (1.6.30; Entwurf aa Abschnitte 4-7 und 9):
         44 Nummern. 1-9 die Virtuellen Eingaenge aus abfahrt_mqtt_namen() (Name, wie ihn das Gateway vergibt; #6 ist
         das Lebenszeichen statt ALTER), 10-44 = BAUSTEIN.B1 ... B35 (#27 = B18 ist abfahrt_status_ok, #40-#44 =
         B31-B35 Test-Push und Startfenster neu); #14, #19 und #20 (B5, B10, B11) entfallen und bleiben als Zeile
         stehen, damit die Nummern zum Musterprojekt passen. Verweise ueber {B..}/{F:..}/{N:..}/{P}
         (abfahrt_nummern()). Bis 1.6.29: 39 Zeilen fuer den HTTP-Weg (Befehle der Importdatei ABFAHRT_<FELD>). */
$abf_bausteine = 35;
$abf_schritte = array('LOX.SEITE1_S1', 'LOX.SEITE1_S2', 'LOX.SEITE1_S3', 'LOX.SEITE1_S4', 'LOX.SEITE1_S5', 'LOX.SEITE1_S6', 'LOX.SEITE1_S7', 'LOX.SEITE1_S8');
$abf_hinweise = array('LOX.SEITE1_N1', 'LOX.SEITE1_N2', 'LOX.SEITE1_N3', 'LOX.SEITE1_N4', 'LOX.SEITE1_N5', 'LOX.SEITE1_N6', 'LOX.SEITE1_N7', 'LOX.SEITE1_N8'); ?>
<?= abfahrt_tn('LOX.BAUSTEINE_TEXT') ?>
<h4 class="sm-h4"><?= e(abfahrt_t('LOX.SEITE1_H')) ?></h4>
<div class="sm-hinweis"><b><?= e(abfahrt_t('LOX.SCHRITTE_TITEL')) ?></b>
<ol class="sm-schritte">
<?php foreach ($abf_schritte as $abf_x) { ?>
<li><?= abfahrt_tn($abf_x) ?></li>
<?php } ?>
</ol></div>
<div class="sm-breit">
<table class="sm-tbl">
<tr><th>#</th><th><?= e(abfahrt_t('LOX.T_BAUSTEIN')) ?></th><th><?= e(abfahrt_t('LOX.T_NAME')) ?></th>
    <th><?= e(abfahrt_t('LOX.T_PARAMETER')) ?></th><th><?= e(abfahrt_t('LOX.T_VERBINDEN')) ?></th></tr>
<?php
$abf_i = 0;
foreach ($abf_namen as $abf_nz) {
    if ($abf_nz[7] === 'STATUS_OK') { continue; }     // #27 steht bei den Bausteinen (B18)
    $abf_i++; ?>
<tr><td><?= $abf_i ?></td><td><?= abfahrt_tn('BAUSTEIN.FELD_TYP') ?></td>
    <td><span class="sm-mono"><?= e($abf_nz[1]) ?></span></td>
    <td><?= abfahrt_tn('BAUSTEIN.F_' . $abf_nz[7]) ?></td>
    <td>&mdash;</td></tr>
<?php } ?>
<?php for ($abf_b = 1; $abf_b <= $abf_bausteine; $abf_b++) { $abf_i++; ?>
<tr><td><?= $abf_i ?></td><td><?= abfahrt_tn('BAUSTEIN.B' . $abf_b . '_TYP') ?></td>
    <td><span class="sm-mono"><?= abfahrt_tn('BAUSTEIN.B' . $abf_b . '_NAME') ?></span></td>
    <td><?= abfahrt_tn('BAUSTEIN.B' . $abf_b . '_PARAM') ?></td>
    <td><?= abfahrt_tn('BAUSTEIN.B' . $abf_b . '_VERB') ?></td></tr>
<?php } ?>
</table>
</div>
<div class="sm-warnung"><b><?= e(abfahrt_t('LOX.HINWEISE_TITEL')) ?></b>
<ul class="sm-schritte">
<?php foreach ($abf_hinweise as $abf_x) { ?>
<li><?= abfahrt_tn($abf_x) ?></li>
<?php } ?>
</ul></div>
<div class="sm-alert sm-info"><?= abfahrt_tn('LOX.BAUSTEINE_ERLAEUTERUNG') ?></div>
<figure class="sm-bild">
<img src="einbindung_loxone.png" alt="<?= e(abfahrt_t('LOX.BILD_ALT')) ?>" loading="lazy">
<figcaption><?= e(abfahrt_t('LOX.BILD_UNTERSCHRIFT')) ?></figcaption>
</figure>
<div class="sm-small"><?= abfahrt_t('LOX.MUSTERPROJEKT') ?></div>
</div>

<div class="sm-step"><b><?= e(abfahrt_t('LOX.H_GEGENPROBE')) ?></b><br><br>
<?= sprintf(abfahrt_t('LOX.GEGENPROBE'), '<span class="sm-mono">' . e(abfahrt_mqtt_gateway_name('status/zaehler', $abf_praefix)) . '</span>',
            '<span class="sm-mono">' . e(abfahrt_mqtt_gateway_name('ABFAHRT_IN', $abf_praefix)) . '</span>') ?></div>

<?php /* Gruppe 2 / MQTT (1.6.30): der Weg ueber HTTP fuer bestehende Anlagen - bis 1.6.29 der Hauptteil dieses
   Reiters, Tabellen, Importdatei und Vorlage der Steuerbefehle unveraendert. Zugeklappt; alles bleibt im Text der
   Seite (Suche, Druck). */ ?>
<details class="sm-step"><summary><b><?= e(abfahrt_t('LOX.H_ALTERNATIVE')) ?></b></summary>
<div class="sm-small"><?= abfahrt_t('LOX.ALTERNATIVE_TEXT') ?></div>
<?php /* Gruppe 18 (1.6.31; Entscheidung ab 2, Entwurf G18 3.2): Haken endpunkt_ein mit eigenem Formular (Speichern
   orange); Adressen, Tabellen und Vorlagen erscheinen nur bei 1. */ ?>
<form action="index.php" method="post">
<input data-role="none" type="hidden" name="save_endpunkt" value="1">
<input data-role="none" type="hidden" name="formtoken" value="<?= e(abf_formtoken($abfcfg)) ?>">
<input data-role="none" type="hidden" name="activetab" value="tab-loxone">
<div class="sm-row"><label><input data-role="none" type="checkbox" name="endpunkt_ein" value="1"<?= abf_h('endpunkt_ein', !empty($abfcfg['endpunkt_ein'])) ? ' checked' : '' ?><?= abf_m('endpunkt_ein') ?>> <?= e(abfahrt_t('LOX.EP_L')) ?></label></div>
<div class="sm-small"><?= abfahrt_t('LOX.EP_HINWEIS') ?></div>
<div class="sm-legende"><span><i class="sm-punkt sm-b-aktion"></i> <?= e(abfahrt_t('LEGENDE.AKTION')) ?></span></div>
<div class="sm-knopfreihe">
<button data-role="none" class="sm-btn sm-b-aktion" type="submit"><?= e(abfahrt_t('SEITE.K_SPEICHERN')) ?></button>
</div>
</form>
<?php if ((int) $abfcfg['endpunkt_ein'] === 1) { ?>

<?php $abf_http_adresse = 'http://' . $host . '/plugins/' . e($plugindir) . '/termin.php'; ?>
<div class="sm-step"><b><?= e(abfahrt_t('SEITE.H_HTTP1')) ?></b><br><br>
<?= abfahrt_t('SEITE.HTTP1_TEXT') ?>
<table class="sm-tbl">
<tr><th><?= e(abfahrt_t('SEITE.T_EIGENSCHAFT')) ?></th><th><?= e(abfahrt_t('SEITE.T_WERT')) ?></th></tr>
<tr><td>URL</td><td><span class="sm-mono"><?= $abf_http_adresse ?></span></td></tr>
<tr><td><?= e(abfahrt_t('SEITE.T_ABFRAGEZYKLUS')) ?></td><td><?= e(abfahrt_t('SEITE.ABFRAGEZYKLUS_WERT')) ?></td></tr>
</table>
<?= e(abfahrt_t('SEITE.HTTP1_ANTWORT')) ?><br>
<span class="sm-mono">TERMIN;OK=1;MINSTART=55;FAHRT=43.7;ABFAHRT_IN=-4;FEHLER=0;ALTER=23;AUDIO=1;PUSH=1;ANKUNFT=754;STRECKE_KM=38;BEDARF_KM=92;LADEWARNUNG=0</span>
</div>

<div class="sm-step"><b><?= e(abfahrt_t('SEITE.H_HTTP2')) ?></b><br><br>
<?= sprintf(abfahrt_t('SEITE.HTTP2_TEXT'), '<span class="sm-mono">' . e(abfahrt_suchtext('ABFAHRT_IN')) . '</span>',
            '<span class="sm-mono">;ABFAHRT_IN=</span>') ?>
<?php /* Aus abfahrt_felder() und abfahrt_suchtext() - derselben Quelle, aus der
         auch die Importvorlage entsteht. */ ?>
<table class="sm-tbl">
<tr><th><?= e(abfahrt_t('SEITE.T_BEFEHLSERKENNUNG')) ?></th><th><?= e(abfahrt_t('MQTT.T_BEDEUTUNG')) ?></th></tr>
<?php foreach (abfahrt_felder() as $abf_n => $abf_d) { ?>
<tr><td><span class="sm-mono"><?= e(abfahrt_suchtext($abf_n)) ?></span></td><td><?= e(abfahrt_t($abf_d[3])) ?></td></tr>
<?php } ?>
</table>

<h3 class="sm-h3"><?= e(abfahrt_t('LOX.H_VORLAGE')) ?></h3>
<div class="sm-small"><?= abfahrt_t('LOX.VORLAGE_TEXT') ?></div>
<div class="sm-small"><?= abfahrt_t('LOX.VORLAGE_AUS_TEXT') ?></div>
<div class="sm-legende">
<span><i class="sm-punkt sm-b-technik"></i> <?= e(abfahrt_t('LEGENDE.TECHNIK')) ?></span>
</div>
<div class="sm-knopfreihe">
<form action="index.php" method="post" style="margin:0;">
    <input data-role="none" type="hidden" name="download" value="xml_in">
    <input data-role="none" type="hidden" name="formtoken" value="<?= e(abf_formtoken($abfcfg)) ?>">
    <input data-role="none" type="hidden" name="activetab" value="tab-loxone">
    <button data-role="none" class="sm-btn sm-b-technik" type="submit"><?= e(abfahrt_t('LOX.K_VORLAGE')) ?></button>
</form>
<form action="index.php" method="post" style="margin:0;">
    <input data-role="none" type="hidden" name="download" value="xml_out">
    <input data-role="none" type="hidden" name="formtoken" value="<?= e(abf_formtoken($abfcfg)) ?>">
    <input data-role="none" type="hidden" name="activetab" value="tab-loxone">
    <button data-role="none" class="sm-btn sm-b-technik" type="submit"><?= e(abfahrt_t('LOX.K_VORLAGE_AUS')) ?></button>
</form>
</div>
</div>

<div class="sm-step"><b><?= e(abfahrt_t('SEITE.H_AUSGANG')) ?></b><br><br>
<?= abfahrt_t('SEITE.AUSGANG_TEXT') ?>
<table class="sm-tbl">
<tr><th><?= e(abfahrt_t('SEITE.T_EIGENSCHAFT')) ?></th><th><?= e(abfahrt_t('SEITE.T_WERT')) ?></th></tr>
<tr><td><?= e(abfahrt_t('SEITE.T_ADRESSE_AUSGANG')) ?></td><td><span class="sm-mono">http://<?= $host ?></span></td></tr>
<tr><td><?= e(abfahrt_t('SEITE.T_BEFEHL_EIN')) ?></td><td><span class="sm-mono">/plugins/<?= e($plugindir) ?>/termin_say.php?token=<?= e($abf_token) ?></span></td></tr>
<tr><td><?= e(abfahrt_t('SEITE.T_MERKWORT')) ?></td><td><span class="sm-mono"><?= e($abf_token) ?></span></td></tr>
</table>
<div class="sm-alert sm-warn"><?= abfahrt_t('TEXT.MERKWORT_HINWEIS') ?></div>
<div class="sm-small"><?= abfahrt_t('LOX.HTTP_N4') ?></div>
<div class="sm-small"><?= abfahrt_t('LOX.HTTP_GEGENPROBE') ?></div>
</div>
<?php } else { ?>
<div class="sm-hinweis"><?= e(abfahrt_t('LOX.EP_ERST')) ?></div>
<?php } ?>
</details>

</div>

<!-- ================= Reiter: Test ================= -->
<div class="sm-seite<?= $active_tab === 'tab-test' ? ' sm-active' : '' ?>" id="tab-test">
<h2><?= e(abfahrt_t('REITER.TEST')) ?></h2>

<h3 class="sm-h3"><?= e(abfahrt_t('TEST.H_SELBSTTEST')) ?></h3>
<div class="sm-small"><?= abfahrt_t('TEST.SELBSTTEST_TEXT') ?></div>
<?php
$abf_pr = abfahrt_pruefungen($abfcfg, array('quelle' => (string) @file_get_contents(__FILE__),
                                            'muster' => $abf_muster,     // U6
                                            'test_offen' => ($active_tab === 'tab-test')));     // Ansage-2
list($abf_sb_ok, $abf_sb_satz) = schaubild_pruefzeile($abf_sb);
$abf_pr[] = array($abf_sb_ok ? 1 : 0, abfahrt_t('SCHAUBILD.PRUEFUNG'), e($abf_sb_satz));
$abf_zahl = array(1 => 0, 0 => 0, -1 => 0);
foreach ($abf_pr as $abf_z) { $abf_zahl[$abf_z[0] === 1 ? 1 : ($abf_z[0] === 0 ? 0 : -1)]++; }
/* Drei Zahlen, und die Farbe folgt dem schlechtesten Punkt. Bis 1.6.9 zaehlte
 * "nicht feststellbar" als bestanden: bis zu fuenf Zeilen mit "i", und oben
 * stand in Blau "12 von 12 Pruefungen bestanden". */
$abf_klasse = $abf_zahl[0] ? 'sm-alert sm-err' : ($abf_zahl[-1] ? 'sm-alert sm-warn' : 'sm-alert sm-ok');
?>
<div class="<?= $abf_klasse ?>">
<?= sprintf(e(abfahrt_t('TEST.SELBSTTEST_ZAHLEN')), $abf_zahl[1], $abf_zahl[0], $abf_zahl[-1], count($abf_pr)) ?>
</div>
<table class="sm-tbl">
<tr><th style="width:34px;"></th><th style="width:34%;"><?= e(abfahrt_t('TEST.T_FRAGE')) ?></th><th><?= e(abfahrt_t('TEST.T_ANTWORT')) ?></th></tr>
<?php foreach ($abf_pr as $abf_z) { ?>
<tr><td style="text-align:center;"><?= $abf_z[0] === 1 ? '<span class="sm-an">&#10004;</span>'
        : ($abf_z[0] === 0 ? '<span class="sm-aus">&#10008;</span>' : '<b>i</b>') ?></td>
    <td><?= $abf_z[1] ?></td><td><?= $abf_z[2] ?></td></tr>
<?php } ?>
</table>

<?php /* Die Legende fuehrt genau die Farben, die im Reiter vorkommen. */ ?>
<div class="sm-legende">
<span><i class="sm-punkt sm-b-lesen"></i> <?= e(abfahrt_t('LEGENDE.LESEN')) ?></span>
<?php if ((int) $abfcfg['endpunkt_ein'] === 1) { ?><span><i class="sm-punkt sm-b-technik"></i> <?= e(abfahrt_t('LEGENDE.TECHNIK')) ?></span><?php } ?>
<span><i class="sm-punkt sm-b-aktion"></i> <?= e(abfahrt_t('LEGENDE.AKTION')) ?></span>
</div>

<?php if ($abf_selftest !== null) {
    $abf_sk = ((int) $abf_selftest['stufe'] === 1) ? 'sm-alert sm-ok'
            : (((int) $abf_selftest['stufe'] === 0) ? 'sm-alert sm-err' : 'sm-alert sm-warn'); ?>
<div class="<?= $abf_sk ?>"><?= e($abf_selftest['text']) ?></div>
<?php } ?>

<?php /* Gruppe 2 / MQTT (1.6.30; Entwurf gemeinsam 2.11): Lage der Befehlsbruecke (Erzeugnis wie der Waechter)
   und - nur bei offenem Reiter Test - die Einrichtungspruefung befehlsbruecke.php --pruefen. */
list($abf_bs, $abf_bt) = abfahrt_pruef_bruecke(); ?>
<h3 class="sm-h3"><?= e(abfahrt_t('BEFEHL.H_TEST')) ?></h3>
<div class="<?= $abf_bs === 'ok' ? 'sm-alert sm-ok' : ($abf_bs === 'fehl' ? 'sm-alert sm-err' : 'sm-alert sm-info') ?>"><?= e($abf_bt) ?></div>
<?php if ($active_tab === 'tab-test') { $abf_bbz = abfahrt_bruecke_pruefzeilen(); ?>
<div class="sm-small"><?= e(abfahrt_t('BEFEHL.H_PRUEFEN')) ?></div>
<div class="sm-pre"><?= $abf_bbz ? implode('<br>', array_map('e', $abf_bbz)) : e(abfahrt_t('BEFEHL.P_FEHLT')) ?></div>
<?php } else { ?>
<div class="sm-small"><?= e(abfahrt_t('BEFEHL.PRUEFEN_ZU')) ?></div>
<?php } ?>

<h3 class="sm-h3"><?= e(abfahrt_t('TEST.H_GEO')) ?></h3>
<div class="sm-small"><?= e(abfahrt_t('TEST.GEO_TEXT')) ?></div>
<?php $abf_geo = abfahrt_geo_stand($abfcfg); ?>
<table class="sm-tbl">
<tr><th style="width:34px;"></th><th style="width:34%;"><?= e(abfahrt_t('TEST.F_GEO')) ?></th><th><?= e(abfahrt_t('TEST.T_ANTWORT')) ?></th></tr>
<tr><td style="text-align:center;"><?= $abf_geo['da'] ? '<span class="sm-an">&#10004;</span>' : '<b>i</b>' ?></td>
    <td><?= e($abf_geo['adresse']) ?></td>
    <td><?php if ($abf_geo['da']) {
            printf(e(abfahrt_t('TEST.A_GEO_OK')), '<span class="sm-mono">' . e($abf_geo['koordinaten']) . '</span>',
                   e(abf_alter_text((int) $abf_geo['alter'])));
            echo ' &mdash; <a href="' . e($abf_geo['karte']) . '" target="_blank" rel="noopener noreferrer">'
               . e(abfahrt_t('TEST.AUF_KARTE')) . '</a>';
        } else {
            echo e(abfahrt_t('TEST.A_GEO_FEHLT'));
        } ?></td></tr>
</table>

<h3 class="sm-h3"><?= e(abfahrt_t('TEST.H_KALENDER')) ?></h3>
<div class="sm-small"><?= abfahrt_t('TEST.KALENDER_TEXT') ?></div>
<?php if (is_array($abf_kaldiag)) {     /* Nr. 27c: bis 1.6.21 ohne den Grund ("nicht ladbar" allein) */ ?>
<div class="sm-breit">
<table class="sm-tbl">
<tr><th><?= e(abfahrt_t('TEST.T_KAL_NAME')) ?></th><th><?= e(abfahrt_t('TEST.T_KAL_QUELLE')) ?></th>
    <th><?= e(abfahrt_t('TEST.T_KAL_ALTER')) ?></th><th><?= e(abfahrt_t('TEST.T_KAL_TERMINE')) ?></th>
    <th><?= e(abfahrt_t('TEST.T_KAL_MITORT')) ?></th><th><?= e(abfahrt_t('TEST.T_KAL_NAECHSTER')) ?></th></tr>
<?php foreach ($abf_kaldiag as $abf_kd) { if (!is_array($abf_kd)) { continue; } ?>
<tr><td><?= e(($abf_kd['name'] ?? '') !== '' ? $abf_kd['name'] : '#' . (int) ($abf_kd['nr'] ?? 0)) ?></td>
    <td><span class="sm-mono"><?= e($abf_kd['gastgeber'] ?? '') ?></span></td>
    <td><?= !isset($abf_kd['alter']) ? '&mdash;' : ((int) round($abf_kd['alter'] / 60) . ' min') ?></td>
    <td><?= ($abf_kd['grund'] ?? '') !== '' ? '<span class="sm-aus">' . e(abfahrt_t('TEST.KAL_NICHT_LADBAR')) . '</span>: ' . e($abf_kd['grund']) : (int) ($abf_kd['vevents'] ?? 0) ?></td>
    <td><?= (int) ($abf_kd['mit_ort'] ?? 0) ?></td>
    <td><?php if (!empty($abf_kd['naechste'][0])) {
            $abf_n1 = $abf_kd['naechste'][0];
            echo e($abf_n1['zeit'] ?? '') . ' &mdash; ' . e($abf_n1['titel'] ?? '') . ' (' . e($abf_n1['ort'] ?? '') . ')';
        } else { echo e(abfahrt_t('TEST.KAL_KEIN_TREFFER')); } ?></td></tr>
<?php } ?>
</table>
</div>
<?php } ?>

<h3 class="sm-h3"><?= e(abfahrt_t('SEITE.H_TECHNIK')) ?></h3>
<?php if ((int) $abfcfg['endpunkt_ein'] !== 1) { ?>
<div class="sm-small" style="color:#546e7a;"><?= e(abfahrt_t('LOX.EP_TEST_AUS')) ?></div>
<?php } ?>
<div class="sm-knopfreihe">
<?php /* Gruppe 18 (1.6.31; Entwurf G18 3.2): Debug-Verweis und Selbsttest rufen termin.php - nur mit endpunkt_ein = 1. */
if ((int) $abfcfg['endpunkt_ein'] === 1) { ?>
<a class="sm-btn sm-b-technik" href="/plugins/<?= e($plugindir) ?>/termin.php?debug=1&amp;token=<?= e($abf_token) ?>" target="_blank" rel="noopener noreferrer"><?= e(abfahrt_t('SEITE.K_DEBUG')) ?></a>
<form action="index.php" method="post" style="margin:0;">
    <input data-role="none" type="hidden" name="activetab" value="tab-test">
    <input data-role="none" type="hidden" name="formtoken" value="<?= e(abf_formtoken($abfcfg)) ?>">
    <button data-role="none" class="sm-btn sm-b-lesen" type="submit" name="selftest" value="1"><?= e(abfahrt_t('TEST.K_SELFTEST')) ?></button>
</form>
<?php } ?>
<form action="index.php" method="post" style="margin:0;">
    <input data-role="none" type="hidden" name="activetab" value="tab-test">
    <input data-role="none" type="hidden" name="formtoken" value="<?= e(abf_formtoken($abfcfg)) ?>">
    <button data-role="none" class="sm-btn sm-b-lesen" type="submit" name="kal_diagnose" value="1"><?= e(abfahrt_t('TEST.K_KALENDER')) ?></button>
</form>
</div>

<h3 class="sm-h3"><?= e(abfahrt_t('SEITE.H_LOEST_AUS')) ?></h3>
<?php if ($abf_atest !== null) {     // Nr. 36 b: Ergebnis der Testansage (einmal, nach der Umleitung)
    $abf_ak = ((int) $abf_atest['stufe'] === 1) ? 'sm-alert sm-ok' : 'sm-alert sm-err'; ?>
<div class="<?= $abf_ak ?>"><?= e($abf_atest['text']) ?></div>
<?php } ?>
<div class="sm-knopfreihe">
<?php /* Nr. 36 b, Stufe 2: Testansage per POST mit Formularmerkmal (ein fester Satz mit den
   gespeicherten Einstellungen, jede Ausgabeart). Bis 1.6.22 ein Verweis auf
   termin_say.php?force=1 mit dem Merkwort (F5 sprach erneut) und ein Knopf nur fuer Google. */ ?>
<form action="index.php" method="post" style="margin:0;">
    <input data-role="none" type="hidden" name="activetab" value="tab-test">
    <input data-role="none" type="hidden" name="formtoken" value="<?= e(abf_formtoken($abfcfg)) ?>">
    <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="ansage_test" value="1"><?= e(abfahrt_t('TTS.K_TESTANSAGE')) ?></button>
<?php /* Welle Mehrfach-Ziele (Sprachmodul 1.2.1): je weiteres Ziel ein Knopf "Testansage an Ziel n (Geraet (Plugin))";
   ohne weitere Ziele nichts. */
if (abfahrt_mit_zielen()) { echo ansage_testknoepfe_html($abfcfg['tts'], abfahrt_ansage_k(), array('klasse' => 'sm-btn sm-b-aktion')); } ?>
</form>
<?= abfahrt_ansage_lage_html() ?>
<?php /* Gruppe 18 (1.6.31; E17/N9, Regeln/04 "Loeschen ... orange"): "Koordinaten verwerfen" loescht die
   Koordinaten-Zwischenspeicher und kostet beim naechsten Lauf neue Abfragen beim Kartendienst - bis 1.6.30 grau in der
   technischen Reihe. */ ?>
<form action="index.php" method="post" style="margin:0;">
    <input data-role="none" type="hidden" name="activetab" value="tab-test">
    <input data-role="none" type="hidden" name="formtoken" value="<?= e(abf_formtoken($abfcfg)) ?>">
    <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="geo_verwerfen" value="1"><?= e(abfahrt_t('TEST.K_GEO_VERWERFEN')) ?></button>
</form>
<?php /* Nr. 27b: der Text als JSON-Zeichenkette. Bis 1.6.21 in einfachen
         Anfuehrungszeichen - ein Apostroph in der Uebersetzung zerbrach den
         Handler, und das Merkwort wurde ohne Rueckfrage neu gewuerfelt. */ ?>
<form action="index.php" method="post" style="margin:0;"
      onsubmit="return confirm(<?= e(json_encode(html_entity_decode(strip_tags(abfahrt_t('TEST.TOKEN_NEU_WARNUNG')), ENT_QUOTES, 'UTF-8'), JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE)) ?>);">
    <input data-role="none" type="hidden" name="activetab" value="tab-test">
    <input data-role="none" type="hidden" name="formtoken" value="<?= e(abf_formtoken($abfcfg)) ?>">
    <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="token_neu" value="1"><?= e(abfahrt_t('TEST.K_TOKEN_NEU')) ?></button>
</form>
</div>
<div class="sm-alert sm-warn"><?= abfahrt_t('TEST.TOKEN_NEU_WARNUNG') ?></div>
<div class="sm-small"><?= abfahrt_t('SEITE.TEST_KNOEPFE_HINWEIS') ?></div>
</div>

<!-- ================= Reiter: Logdateien ================= -->
<div class="sm-seite<?= $active_tab === 'tab-log' ? ' sm-active' : '' ?>" id="tab-log">
<h2><?= e(abfahrt_t('REITER.LOG')) ?></h2>
<div class="sm-small" style="margin-bottom:8px;"><?= e(abfahrt_t('SEITE.LOG_TEXT')) ?><br><?= e(abfahrt_t('SEITE.LOG_DATEI')) ?> <span class="sm-mono"><?= e($log_file) ?></span></div>
<?php if ($log_lines) { ?>
<div class="sm-log"><?= e(implode("\n", $log_lines)) ?></div>
<?php } else { ?>
<div class="sm-alert sm-info"><?= e(abfahrt_t('SEITE.LOG_LEER')) ?></div>
<?php } ?>
<div class="sm-legende">
<span><i class="sm-punkt sm-b-aktion"></i> <?= e(abfahrt_t('LEGENDE.AKTION')) ?></span>
</div>
<div class="sm-knopfreihe">
<form action="index.php" method="post" style="margin:0;">
    <input data-role="none" type="hidden" name="clearlog" value="1">
    <input data-role="none" type="hidden" name="formtoken" value="<?= e(abf_formtoken($abfcfg)) ?>">
    <input data-role="none" type="hidden" name="activetab" value="tab-log">
    <button data-role="none" class="sm-btn sm-b-aktion" type="submit"><?= e(abfahrt_t('SEITE.K_LOG_LEEREN')) ?></button>
</form>
</div>
<?php if (class_exists('LBWeb', false) && method_exists('LBWeb', 'loglist_html')) { echo LBWeb::loglist_html(); } ?>
</div>
</div>
<script>
/* Nr. 27a: Ein ungueltiges Feld in einem ausgeblendeten Teil des Formularblocks (etwa eine
 * Lautstaerke 150 fuer Alexa-NG, danach Ausgabeart gewechselt) hielte das Absenden still an
 * - "not focusable". Der Teil wird eingeblendet und das Feld markiert, der Browser zeigt
 * seinen Hinweis daran. Seit 1.6.23 sind es die Teile des Moduls (ansage_klassisch,
 * ansage_vorlage, ansage_alexa, ansage_google, ansage_sonos); das Umschalten nach der
 * Ausgabeart macht ansageUmschalten() des Moduls. */
document.getElementById('ansage_mode').form.addEventListener('invalid', function (ereignis) {
    var f = ereignis.target, z = f;
    while (z && z !== this) {
        if (z.id && z.id.indexOf('ansage_') === 0 && z.style && z.style.display === 'none') {
            z.style.display = '';
            f.classList.add('sm-beanstandet');
        }
        z = z.parentNode;
    }
}, true);
(function () {
    var tabs = document.querySelectorAll('.sm-tab');
    function activate(id) {
        tabs.forEach(function (t) { t.classList.toggle('sm-active', t.getAttribute('data-ziel') === id); });
        document.querySelectorAll('.sm-seite').forEach(function (p) { p.classList.toggle('sm-active', p.id === id); });
    }
    // preventDefault: ohne es folgt der Browser dem href, laedt die Seite neu
    // und wirft alle noch nicht gespeicherten Eingaben weg. Die Adresse in der
    // Leiste wird trotzdem nachgezogen, damit der Reiter verlinkbar bleibt.
    tabs.forEach(function (t) {
        t.addEventListener('click', function (ereignis) {
            ereignis.preventDefault();
            activate(t.getAttribute('data-ziel'));
            if (window.history && window.history.replaceState) {
                window.history.replaceState(null, '', t.getAttribute('href'));
            }
        });
    });
    activate(<?= json_encode($active_tab) ?>);
})();
</script>
<script src="beschriftung.js?v=<?= (int) @filemtime(__DIR__ . '/beschriftung.js') ?>" defer></script>
<?php
if ($use_frame) {
    LBWeb::lbfooter();
}
