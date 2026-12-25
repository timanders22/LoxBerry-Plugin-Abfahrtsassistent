<?php
/** Schaubild der Linie: was gezeigt und bedient wird. Zeichnen, Pruefen und Senden macht schaubild.php. */
if (!function_exists('abfahrt_config')) {
    $abf_sb_ort = basename(dirname(__DIR__)) === 'plugins' ? dirname(__DIR__, 3) . '/html/plugins/' . basename(__DIR__) : dirname(__DIR__) . '/html';
    require_once $abf_sb_ort . '/abfahrt_lib.php';
}
if (PHP_SAPI !== 'cli' && realpath((string) $_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) { http_response_code(403); exit; }

if (!function_exists('abfahrt_schaubild')) {

function abfahrt_schaubild_mit($wert, $einheit)
{
    return schaubild_mit($wert, array('einheit' => $einheit, 'stellen' => 0), array('t' => 'abfahrt_t'));
}

function abfahrt_schaubild_dauer($s)
{
    return schaubild_dauer($s, array('t' => 'abfahrt_t'));
}

function abfahrt_schaubild_uhr($ts)
{
    return date('Ymd', $ts) === date('Ymd') ? date('H:i', $ts) : schaubild_wochentag($ts, array('t' => 'abfahrt_t')) . ' ' . date('H:i', $ts);
}

function abfahrt_schaubild_beginn(array $st)
{
    $d = DateTime::createFromFormat('!d.m.Y H:i', (string) $st['beginn']);
    return $d === false ? null : $d->getTimestamp();
}

/** Die Zeitpunkte des Wegs mit den jetzt eingestellten Minuten, oder null ohne gerechnete Fahrzeit. */
function abfahrt_schaubild_weg(array $c, array $st)
{
    $beginn = abfahrt_schaubild_beginn($st);
    if ((int) $st['ok'] !== 1 || $beginn === null || !is_numeric($st['fahrt'])) { return null; }
    $da = $beginn - 60 * (int) $c['arrival_min'];
    $los = $da - (int) round(60 * $st['fahrt']);
    return array('ab' => $los - 60 * (int) $c['buffer_min'], 'los' => $los, 'da' => $da, 'beginn' => $beginn,
                 'neu' => abs($st['minstart'] - $st['abfahrt_in'] - $st['fahrt'] - (int) $c['arrival_min'] - (int) $c['buffer_min']) >= 1);
}

/** Die Sperrzeiten zwischen zwei Zeitpunkten nach denselben Regeln wie abfahrt_in_quiet(): Liste aus array(von, bis). */
function abfahrt_schaubild_sperrzeiten(array $c, $von, $bis)
{
    $f = abfahrt_tmpdir(false) . '/daytype.json';
    $t = is_file($f) ? json_decode((string) @file_get_contents($f), true) : null;
    $sonder = 0;
    if (is_array($t) && isset($t['datum']) && $t['datum'] === date('Y-m-d')) {
        foreach (array(10 => 'urlaub', 8 => 'feiertag', 9 => 'ferien') as $n => $k) { if ($sonder === 0 && !empty($t[$k]) && !empty($c['quiet'][$n]['on'])) { $sonder = $n; } }
    }
    $um = function ($tag, $hm) { return strtotime(date('Y-m-d', $tag) . ' ' . $hm); };
    $heute = strtotime('today');
    $aus = array();
    for ($tag = strtotime('-1 day', strtotime(date('Y-m-d', $von))); $tag <= $bis; $tag = $morgen) {
        $morgen = strtotime('+1 day', $tag);
        $q = $c['quiet'][$tag === $heute && $sonder ? $sonder : (int) date('N', $tag)];
        if (empty($q['on'])) { continue; }
        $a = $um($tag, $q['from']);
        $b = $um($tag, $q['to']);
        $aus[] = $a === $b ? array($tag, $morgen) : array($a, $b > $a ? $b : $um($morgen, $q['to']));
    }
    if ($sonder && $um($heute, $c['quiet'][$sonder]['from']) > $um($heute, $c['quiet'][$sonder]['to'])) { $aus[] = array($heute, $um($heute, $c['quiet'][$sonder]['to'])); }
    $aus = array_values(array_filter($aus, function ($x) use ($von, $bis) { return $x[1] > $von && $x[0] < $bis; }));
    sort($aus);
    return $aus;
}

/** Ende der Sperrzeit, die zu diesem Zeitpunkt gilt, oder null. */
function abfahrt_schaubild_gesperrt(array $c, $ts)
{
    foreach (abfahrt_schaubild_sperrzeiten($c, $ts, $ts + 1) as $x) { if ($x[0] <= $ts && $ts < $x[1]) { return $x[1]; } }
    return null;
}

function abfahrt_schaubild_termin(array $c, array $st, $weg)
{
    if ($st['titel'] === '' && $st['ort'] === '') { return array(); }
    $w = array();
    $beginn = abfahrt_schaubild_beginn($st);
    if ($beginn !== null) { $w[] = array(abfahrt_t('BILD.W_BEGINN'), abfahrt_schaubild_uhr($beginn)); }
    if ($st['ort'] !== '') { $w[] = array(abfahrt_t('BILD.W_ORT'), (string) $st['ort']); }
    if ($st['kalender'] !== '') { $w[] = array(abfahrt_t('BILD.W_KALENDER'), (string) $st['kalender']); }
    $text = abfahrt_grund_wirksam($st);
    $lage = 'fehler';
    if ($weg !== null) {
        $w[] = array(abfahrt_t('BILD.FAHRT'), abfahrt_schaubild_mit($st['fahrt'], 'min'));
        if ((int) $st['strecke_km'] >= 0) { $w[] = array(abfahrt_t('BILD.W_STRECKE'), abfahrt_schaubild_mit((int) $st['strecke_km'], 'km')); }
        if ((int) $st['ankunft'] < 1440) { $w[] = array(abfahrt_t('BILD.W_ANKUNFT'), sprintf('%02d:%02d', intdiv((int) $st['ankunft'], 60), $st['ankunft'] % 60)); }
        $rest = $weg['ab'] - time();
        $lage = $rest > 0 ? 'an' : 'warn';
        $text = sprintf(abfahrt_t($rest > 0 ? 'BILD.IN' : 'BILD.SEIT'), abfahrt_schaubild_uhr($weg['ab']), abfahrt_schaubild_dauer(abs($rest)));
    }
    return array(array('name' => $st['titel'] !== '' ? (string) $st['titel'] : (string) $st['ort'], 'text' => $text, 'lage' => $lage, 'werte' => $w, 'regler' => array('buffer_min', 'arrival_min')));
}

function abfahrt_schaubild_zeitstrahl(array $c, $weg)
{
    $t = array('art' => 'zeitleiste', 'id' => 'weg', 'titel' => abfahrt_t('BILD.T_WEG'), 'von' => 0, 'bis' => 0, 'spuren' => array(), 'leer' => abfahrt_t('BILD.L_WEG'));
    if ($weg === null) { return $t; }
    $jetzt = time();
    $von = $weg['ab'] - max(1800, (int) (($weg['beginn'] - $weg['ab']) / 2));
    if ($jetzt < $von && $von - $jetzt < 7200) { $von = $jetzt - 600; }
    $bis = $weg['beginn'] + 900;
    foreach (array(array('BILD.PUFFER', 'ab', 'los'), array('BILD.FAHRT', 'los', 'da'), array('BILD.RESERVE', 'da', 'beginn')) as $i => $x) {
        $a = $weg[$x[1]];
        $b = $weg[$x[2]];
        if ($b > $a) { $t['spuren'][] = array('name' => abfahrt_t($x[0]), 'unter' => abfahrt_schaubild_mit(round(($b - $a) / 60), 'min'), 'strecken' => array(array('von' => $a, 'bis' => $b, 'art' => $i))); }
    }
    $s = array();
    foreach (abfahrt_schaubild_sperrzeiten($c, $von, $bis) as $x) { $s[] = array('von' => $x[0], 'bis' => $x[1], 'art' => 'grau'); }
    if ($s) { $t['spuren'][] = array('name' => abfahrt_t('BILD.SPERRZEIT'), 'strecken' => $s); }
    return array('von' => $von, 'bis' => $bis, 'jetzt' => $jetzt, 'text' => sprintf(abfahrt_t('BILD.X_WEG'), abfahrt_schaubild_uhr($weg['ab']), abfahrt_schaubild_uhr($weg['beginn'])) . ($weg['neu'] ? ' ' . abfahrt_t('BILD.X_NEU') : '')) + $t;
}

/** Warum das Plugin jetzt nicht ansagen darf; '' = es darf. */
function abfahrt_schaubild_stumm(array $c)
{
    if (empty($c['notify']['audio'])) { return sprintf(abfahrt_t('BILD.S_HAKEN'), abfahrt_t('SEITE.L_AUDIO_AKTIV')); }
    $bis = abfahrt_schaubild_gesperrt($c, time());
    if ($bis !== null) { return sprintf(abfahrt_t('BILD.S_ZEIT'), abfahrt_schaubild_uhr($bis)); }
    return abfahrt_anwesenheit_lage($c) === 'weg' ? abfahrt_t('BILD.S_WEG') : '';
}

function abfahrt_schaubild_meldungen(array $c, $weg)
{
    $s = abfahrt_schaubild_sperrzeiten($c, time(), time() + 172800);
    $naechste = $s ? array(array(abfahrt_t('BILD.W_SPERRZEIT'), abfahrt_schaubild_uhr($s[0][0]) . '–' . date('H:i', $s[0][1]))) : array();
    $karte = function ($name, $frei, $text, $regler, array $w) use ($c, $weg, $naechste) {
        $sperre = $frei && $weg !== null && $weg['ab'] > time() && $naechste && abfahrt_schaubild_gesperrt($c, $weg['ab']) !== null;
        if ($sperre) { $w[] = array(abfahrt_t('BILD.W_ZUR_ABFAHRT'), abfahrt_t('BILD.DANN_STUMM')); }
        return array('name' => $name, 'text' => $text !== '' ? $text : abfahrt_t('BILD.ERLAUBT'), 'lage' => $text !== '' ? 'aus' : ($sperre ? 'warn' : 'an'), 'werte' => $w, 'regler' => $regler);
    };
    $w = $naechste;
    $da = abfahrt_anwesenheit_lage($c);
    if ($da !== 'aus') { $w[] = array(abfahrt_t('BILD.W_JEMAND'), abfahrt_t($da === 'da' ? 'BILD.JA' : ($da === 'weg' ? 'BILD.NEIN' : 'BILD.OHNE'))); }
    $push = empty($c['notify']['push']) ? sprintf(abfahrt_t('BILD.S_HAKEN'), abfahrt_t('SEITE.L_PUSH_AKTIV')) : '';
    if ($push === '' && !empty($c['quiet_push']) && ($bis = abfahrt_schaubild_gesperrt($c, time())) !== null) { $push = sprintf(abfahrt_t('BILD.S_ZEIT'), abfahrt_schaubild_uhr($bis)); }
    return array($karte(abfahrt_t('BILD.ANSAGE'), !empty($c['notify']['audio']), abfahrt_schaubild_stumm($c), array('ansage', 'notify_audio'), $w),
                 $karte(abfahrt_t('BILD.PUSH'), !empty($c['notify']['push']) && !empty($c['quiet_push']), $push, array('notify_push', 'quiet_push'), empty($c['quiet_push']) ? array() : $naechste));
}

function abfahrt_schaubild_kalender(array $c)
{
    $k = array();
    foreach ($c['calendars'] as $i => $x) {
        $url = isset($x['url']) && is_string($x['url']) ? trim($x['url']) : '';
        if ($url === '') { continue; }
        $f = abfahrt_tmpdir(false) . '/ics_' . md5($url);
        $zeit = is_file($f) ? (int) filemtime($f) : 0;
        $aus = is_file($f . '.fehl') && filemtime($f . '.fehl') >= $zeit;
        $alt = $zeit === 0 || time() - $zeit > ABFAHRT_ICS_GNADE;
        $name = isset($x['name']) && is_string($x['name']) ? trim($x['name']) : '';
        $k[] = array('name' => $name !== '' ? $name : sprintf(abfahrt_t('BILD.KALENDER_NR'), $i + 1), 'lage' => $alt ? ($aus ? 'fehler' : 'weg') : ($aus ? 'warn' : 'an'),
                     'text' => trim(($aus ? abfahrt_t('BILD.GESCHEITERT') . ' ' : '') . ($zeit > 0 ? sprintf(abfahrt_t('BILD.GELESEN'), abfahrt_schaubild_dauer(time() - $zeit)) : abfahrt_t('BILD.UNGELESEN'))));
    }
    return $k;
}

function abfahrt_schaubild_reichweite(array $c, array $st)
{
    $r = abfahrt_reichweite_lage($c, $st);
    $b = array();
    foreach ($r['fahrzeuge'] as $n => $x) { $b[] = array('name' => $n, 'wert' => $x['reichweite_km'] >= 0 ? $x['reichweite_km'] : null, 'art' => $x['urteil'] === 1 ? 'gut' : ($x['urteil'] === 0 ? 'schlecht' : 'grau')); }
    return array('art' => 'balken', 'id' => 'reichweite', 'titel' => abfahrt_t('BILD.T_REICHWEITE'), 'text' => abfahrt_t($r['ladewarnung'] === 1 ? 'BILD.RW_NEIN' : ($r['ladewarnung'] === 0 ? 'BILD.RW_JA' : 'BILD.RW_OHNE')),
                 'einheit' => 'km', 'stellen' => 0, 'balken' => $b, 'linien' => $r['bedarf_km'] > 0 ? array(array('name' => abfahrt_t('BILD.BEDARF'), 'wert' => $r['bedarf_km'], 'art' => 'warn')) : array(), 'leer' => abfahrt_t('BILD.L_REICHWEITE'));
}

function abfahrt_schaubild()
{
    $c = abfahrt_config();
    $st = abfahrt_stand();
    $weg = abfahrt_schaubild_weg($c, $st);
    $f = abfahrt_fehler_wirksam($st);
    $grund = abfahrt_grund_wirksam($st);
    $teile = array(
        array('art' => 'karten', 'id' => 'termin', 'titel' => abfahrt_t('BILD.T_TERMIN'), 'karten' => abfahrt_schaubild_termin($c, $st, $weg), 'leer' => $grund !== '' ? $grund : abfahrt_t('BILD.L_WEG')),
        abfahrt_schaubild_zeitstrahl($c, $weg),
        array('art' => 'karten', 'id' => 'meldungen', 'titel' => abfahrt_t('BILD.T_MELDUNGEN'), 'karten' => abfahrt_schaubild_meldungen($c, $weg)),
    );
    if (!empty($c['reichweite_ein'])) { $teile[] = abfahrt_schaubild_reichweite($c, $st); }
    $teile[] = array('art' => 'karten', 'id' => 'kalender', 'titel' => abfahrt_t('BILD.T_KALENDER'), 'karten' => abfahrt_schaubild_kalender($c), 'leer' => abfahrt_t('BILD.L_KALENDER'));
    return array('stand' => (int) $st['zeit'] > 0 ? (int) $st['zeit'] : null, 'alt_ab' => 3 * abfahrt_rechentakt($st), 'hinweis' => $f !== 0 && $f !== 4 && !abfahrt_stand_veraltet($st) ? $grund : '',
                 'teile' => $teile, 'regler' => abfahrt_schaubild_regler($c));
}

function abfahrt_schaubild_regler(array $c)
{
    $e = array('einstellung' => true);
    $min = $e + array('einheit' => 'min', 'min' => 0, 'max' => 120, 'schritt' => 1, 'hilfe' => abfahrt_t('BILD.H_TAKT'));
    $r = array(
        $min + array('id' => 'buffer_min', 'name' => abfahrt_t('BILD.PUFFER'), 'wert' => (int) $c['buffer_min']),
        $min + array('id' => 'arrival_min', 'name' => abfahrt_t('BILD.RESERVE'), 'wert' => (int) $c['arrival_min']),
        array('id' => 'ansage', 'name' => abfahrt_t('BILD.R_ANSAGE'), 'befehl' => 'ansage', 'rueckmeldung' => false, 'gefahr' => true, 'frage' => abfahrt_t('BILD.F_ANSAGE'), 'http' => abfahrt_schaubild_adresse($c)),
        $e + array('id' => 'notify_audio', 'name' => abfahrt_t('SEITE.L_AUDIO_AKTIV'), 'art' => 'schalter', 'wert' => empty($c['notify']['audio']) ? 0 : 1),
        $e + array('id' => 'notify_push', 'name' => abfahrt_t('SEITE.L_PUSH_AKTIV'), 'art' => 'schalter', 'wert' => empty($c['notify']['push']) ? 0 : 1),
        $e + array('id' => 'quiet_push', 'name' => abfahrt_t('TEXT.L_QUIET_PUSH'), 'art' => 'schalter', 'wert' => empty($c['quiet_push']) ? 0 : 1),
        $e + array('id' => 'lookahead_hours', 'name' => abfahrt_t('BILD.R_FENSTER'), 'wert' => (int) $c['lookahead_hours'], 'einheit' => 'h', 'min' => 1, 'max' => 48, 'hilfe' => abfahrt_t('BILD.H_TAKT')),
    );
    if (!empty($c['reichweite_ein'])) { $r[] = $e + array('id' => 'reichweite_reserve', 'name' => abfahrt_t('BILD.R_RW_RESERVE'), 'wert' => (int) $c['reichweite_reserve'], 'einheit' => '%', 'min' => 0, 'max' => 100, 'schritt' => 5); }
    return $r;
}

/** Der offene Aufruf derselben Ansage; '' ohne HTTP-Weg oder Merkwort. */
function abfahrt_schaubild_adresse(array $c)
{
    if ((int) $c['endpunkt_ein'] !== 1 || !is_string($c['aktionstoken']) || $c['aktionstoken'] === '') { return ''; }
    $host = isset($_SERVER['HTTP_HOST']) && is_string($_SERVER['HTTP_HOST']) ? preg_replace('/[^A-Za-z0-9.:-]/', '', $_SERVER['HTTP_HOST']) : '';
    return 'http://' . ($host !== '' ? $host : (gethostname() ?: 'loxberry')) . '/plugins/' . abfahrt_paths()['plugin'] . '/termin_say.php?token=' . rawurlencode($c['aktionstoken']);
}

function abfahrt_schaubild_befehle()
{
    $f = abfahrt_bruecke_datei();
    if ($f === '') { return array(); }
    $z = require dirname($f) . '/befehle_zuordnung.php';
    $z['befehle']['ansage']['tun'] = function ($w, $t) {
        $r = abfahrt_ansage_ausfuehren('web');
        return array($r['ok'], $r['ok'] ? '' : trim((string) strtok($r['antwort'], "\n")));
    };
    return $z;
}

function abfahrt_schaubild_sperre($befehl, $wert)
{
    $c = abfahrt_config();
    $art = isset($c['tts']['mode']) ? $c['tts']['mode'] : 'aus';
    if ($art === 'aus') { return abfahrt_t('BILD.S_AUS'); }
    if ($art === 'audioserver') { return abfahrt_t('BILD.S_AUDIOSERVER'); }
    $s = abfahrt_schaubild_stumm($c);
    if ($s !== '') { return $s; }
    $st = abfahrt_stand();
    if (abfahrt_ok_wirksam($st) !== 1) { return abfahrt_grund_wirksam($st); }
    return ansage_ziele_bereit(abfahrt_ansage_vor_ort($c), abfahrt_ansage_k())[0] === null ? abfahrt_t('BILD.S_ZIEL') : '';
}

function abfahrt_schaubild_einstellen($id, $wert)
{
    $c = abfahrt_config();
    if ($id === 'notify_audio' || $id === 'notify_push') { $c['notify'][substr($id, 7)] = (int) $wert; }
    else {
        $g = '';
        $w = in_array($id, array('buffer_min', 'arrival_min', 'lookahead_hours', 'quiet_push', 'reichweite_reserve'), true) ? abfahrt_wert_pruefen($id, $wert, $g) : null;
        if ($w === null) { return $g !== '' ? abfahrt_grund_text($g) : abfahrt_t('BILD.F_WERT'); }
        $c[$id] = $w;
    }
    return abfahrt_config_speichern($c) ? true : abfahrt_t('BILD.F_SPEICHERN');
}

function abfahrt_schaubild_speichern($block)
{
    $c = abfahrt_config();
    $c['schaubild'] = $block;
    return abfahrt_config_speichern($c) ? true : abfahrt_t('BILD.F_SPEICHERN');
}

function abfahrt_schaubild_linie()
{
    return array('t' => 'abfahrt_t', 'titel' => 'Abfahrts-Assistent', 'bild' => 'abfahrt_schaubild', 'cfg' => 'abfahrt_config', 'speichern' => 'abfahrt_schaubild_speichern',
                 'einstellen' => 'abfahrt_schaubild_einstellen', 'befehle' => 'abfahrt_schaubild_befehle', 'sperre' => 'abfahrt_schaubild_sperre');
}
}
return abfahrt_schaubild_linie();
