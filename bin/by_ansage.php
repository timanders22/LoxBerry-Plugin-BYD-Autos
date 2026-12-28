<?php
/**
 * BYD Autos - Ansage auf Zuruf des Abrufdienstes (Nr. 36 b, Stufe 2, seit 0.9.23)
 *
 * Aufruf:  php by_ansage.php <Pluginordner>      (Auftrag als JSON auf der Standardeingabe)
 *
 * Der Dienst bin/byd.py ist in Python geschrieben; die gemeinsame Sprachausgabe
 * der Plugins dieses Hauses (sprachausgabe.php neben by_lib.php) gibt es nur in
 * PHP. Diese Bruecke nimmt einen Anlass entgegen, baut den Satz aus der
 * Sprachdatei (Abschnitt BY_ANSAGE) und spricht ihn mit ansage_cli() ueber die
 * eingestellte Ausgabeart (Block tts der Konfiguration, ab Werk aus).
 *
 * Der Auftrag kommt auf der STANDARDEINGABE, nie auf der Kommandozeile - die
 * sieht jeder in der Prozessliste:
 *   {"anlass": "laden_fertig", "nr": 1, "name": "Seal", "soc": 80, "grenze": 80}
 * Angenommen werden nur die Anlaesse aus by_ansage_anlaesse(); der Satz entsteht
 * hier, der Dienst schickt keinen freien Text.
 *
 * Antwort: EINE Zeile ohne Text und ohne Token, z. B.
 *   ANSAGE;STAND=1;ART=musicserver;KENNUNG=-;HTTP=200;ZEICHEN=39
 * Mit weiteren Ausgabezielen (seit 0.9.29, Stamm 1.2.1, Welle Mehrfach-Ziele) sprechen alle gleichzeitig, jedes
 * hoechstens 'frist' = 20 s (by_ansage_k()); die Zeile traegt dann zusaetzlich ;ZIELE=x/y - der Dienst liest nur
 * die Felder, die er kennt (B8).
 * Rueckgabewert wie ansage_cli(): 0 gesendet, 1 gescheitert, 3 nichts gesendet
 * ohne Fehler (Ausgabe aus), 2 Aufruf falsch. 1 auch, wenn die Bibliothek fehlt.
 *
 * Der Pluginordner wird mitgegeben wie bei den *_notify.php-Stuecken anderer
 * Linien: dem Dienst koennen die LoxBerry-Umgebungsvariablen fehlen, und bei
 * einer Zweitinstallation heisst der Ordner bydautos_01.
 */

error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "ANSAGE;OK=0;GRUND=KEIN_ENDPUNKT\n";
    exit;
}

/* Den LoxBerry-Wurzelordner ohne festen Systempfad bestimmen - dieselbe Regel
 * wie by_lib.php. DIESER BLOCK STEHT VOR SEINEM AUFRUF: PHP zieht Funktionen in
 * einem if-Block nicht vor. */
if (!function_exists('lb_wurzel_ermitteln')) {
    function lb_wurzel_ermitteln()
    {
        $d = __DIR__;
        for ($i = 0; $i < 8; $i++) {
            if (is_dir($d . '/config/plugins') && is_dir($d . '/data/plugins')
                && is_file($d . '/config/system/general.json')) {
                return $d;
            }
            $eltern = dirname($d);
            if ($eltern === $d) { break; }
            $d = $eltern;
        }
        return '';
    }
}

$by_home = getenv('LBHOMEDIR');
if (!$by_home || !is_dir($by_home . '/config/plugins') || !is_dir($by_home . '/data/plugins')) {
    $by_home = lb_wurzel_ermitteln();
}
$by_paket = isset($argv[1]) ? preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $argv[1]) : '';
if ($by_paket === '') {
    $by_paket = preg_replace('/[^A-Za-z0-9_\-]/', '', basename(rtrim((string) getenv('LBPPLUGINDIR'), '/')));
}
if ($by_paket === '') {
    $by_paket = 'bydautos';
}

/* Die Bibliothek: installiert unter <home>/webfrontend/html/plugins/<ordner>/,
 * im Archiv unter ../webfrontend/html/. */
$by_lib = '';
foreach (array(
    $by_home ? $by_home . '/webfrontend/html/plugins/' . $by_paket . '/by_lib.php' : '',
    dirname(__DIR__) . '/webfrontend/html/by_lib.php',
) as $by_kandidat) {
    if ($by_kandidat !== '' && is_file($by_kandidat)) {
        $by_lib = $by_kandidat;
        break;
    }
}
if ($by_lib === '') {
    fwrite(STDERR, "by_lib.php nicht gefunden - es wurde nichts angesagt.\n");
    echo "ANSAGE;STAND=0;KENNUNG=BIBLIOTHEK\n";
    exit(1);
}
/* Die Sprache des LoxBerry (Base.Lang) kennt erst LBSystem. */
if ($by_home && is_file($by_home . '/libs/phplib/loxberry_system.php')) {
    require_once $by_home . '/libs/phplib/loxberry_system.php';
}
require_once $by_lib;

$by_roh = stream_get_contents(STDIN);
$by_d = is_string($by_roh) && strlen($by_roh) <= 4096 ? json_decode($by_roh, true) : null;
/* 0.9.48 (Entscheidung des Hausherrn 22.11.2026, Sprachmodul 1.5.0): die Frage des Dienstes nach der Nachtruhe fuer heute (Kabelwarnung) - der
 * gemeinsame Weg ueber diese Bruecke und das Sprachmodul, kein Nachbau in Python. Antwort EINE Zeile
 * REGELN;AN=0|1;VON=HH:MM;BIS=HH:MM;NACHT=0|1 (an Nicht-Schultagen mit dem spaeteren Ende), Rueckgabe 0. */
if (is_array($by_d) && isset($by_d['frage']) && $by_d['frage'] === 'regeln_heute') {
    $by_rg = by_ansage_regeln(by_config(false));
    if (function_exists('ansage_regeln_heute_lesen')) { list($by_rg) = ansage_regeln_heute_lesen($by_rg, by_ansage_k()); }
    echo 'REGELN;AN=' . (empty($by_rg['nachtruhe']) ? 0 : 1) . ';VON=' . $by_rg['von'] . ';BIS=' . $by_rg['bis']
        . ';NACHT=' . (ansage_nachtruhe($by_rg, time()) ? 1 : 0) . "\n";
    exit(0);
}
/* Die Frage des Dienstes, ob eine Ansage ueberhaupt jemand hoeren kann: Antwort EINE Zeile HOERBAR;AN=0|1, Rueckgabe 0. */
if (is_array($by_d) && isset($by_d['frage']) && $by_d['frage'] === 'hoerbar') {
    $by_kf = by_config(false);
    echo 'HOERBAR;AN=' . (ansage_hoerbar(by_tts_von($by_kf), by_ansage_regeln($by_kf), by_ansage_k()) ? 1 : 0) . "\n";
    exit(0);
}
/* "seit": der erste Versuch eines Auftrags. Blieb die Antwort aus, kommt er noch einmal; ging er schon hinaus oder wartet er im Modul,
 * bleibt es dabei (Kennung SCHON). */
$by_seit = is_array($by_d) && isset($by_d['seit']) && is_int($by_d['seit']) ? $by_d['seit'] : 0;
/* Die Frage des Dienstes nach by_meld_nachholen(): nachholen 2 = die Stoerung wird gerade gelegt, 1 = sie haelt an, 0 = vorbei.
 * Antwort EINE Zeile NACHHOLEN;WEG=<a, m, ma oder leer>;OFFEN=0|1 (1: eine Sperre haelt sie zurueck), Rueckgabe 0. */
if (is_array($by_d) && isset($by_d['nachholen'], $by_d['anlass'], $by_d['nr']) && is_int($by_d['nachholen']) && is_int($by_d['nr'])
    && is_string($by_d['anlass']) && (isset(by_ansage_anlaesse()[$by_d['anlass']]) || array_key_exists($by_d['anlass'], by_meld_anlaesse()))) {
    $by_ns = $by_d['anlass'] . '|' . $by_d['nr'];
    $by_nw = by_meld_nachholen($by_ns, $by_d['nachholen'], $by_seit > 0 ? $by_seit : time());
    $by_no = json_decode((string) @file_get_contents(meld_ort(by_paths()['datadir'] . '/meldung_stand.json')), true);
    echo 'NACHHOLEN;WEG=' . $by_nw . ';OFFEN=' . (isset($by_no['o'][$by_ns]) ? 1 : 0) . "\n";
    exit(0);
}
/* 0.9.49 (Entscheidung des Hausherrn 24.11.2026, F1 "Abloesen"): eine Meldung an SignalBot ueber das gemeinsame Modul -
 * der Dienst gibt Anlass, Fahrzeugnummer und Text; Haken, Sperre (60 min je Anlass und Fahrzeug), Bremse und Versand
 * stehen im Modul. Antwort EINE Zeile MELDUNG;REGEL=<r>;LAGE=<l>, Rueckgabe 0 (2 bei einem unbrauchbaren Auftrag). */
if (is_array($by_d) && isset($by_d['meldung']) && is_string($by_d['meldung'])) {
    $by_ma = (isset($by_d['anlass']) && is_string($by_d['anlass'])) ? $by_d['anlass'] : '';
    $by_mn = (isset($by_d['nr']) && is_int($by_d['nr'])) ? $by_d['nr'] : 0;
    if (!array_key_exists($by_ma, by_meld_anlaesse()) || trim($by_d['meldung']) === '' || strlen($by_d['meldung']) > 2000) {
        echo "MELDUNG;REGEL=AUFRUF;LAGE=-\n";
        exit(2);
    }
    if (strpos(meld_seither($by_ma . '|' . $by_mn, $by_seit, by_paths()['datadir']), 'm') !== false) {
        echo "MELDUNG;REGEL=SCHON;LAGE=-\n";
        exit(0);
    }
    $by_mr = by_meld_senden(array(array('schluessel' => $by_ma . '|' . $by_mn, 'anlass' => $by_ma, 'text' => $by_d['meldung'])), by_config(false));
    $by_ml = (is_array($by_mr) && is_array($by_mr['q']) && isset($by_mr['q']['lage'])) ? (string) $by_mr['q']['lage'] : '-';
    echo 'MELDUNG;REGEL=' . (is_array($by_mr) ? ($by_mr['regel'] !== '' ? $by_mr['regel'] : 'GESENDET') : 'AUS')
        . ';LAGE=' . preg_replace('/[^a-z_-]/', '', $by_ml) . "\n";
    exit(0);
}
$by_anlaesse = by_ansage_anlaesse();
$by_zahl = function ($w) {
    if ($w === null) { return null; }
    if (!is_int($w) && !is_float($w)) { return false; }
    $i = (int) round((float) $w);
    return ($i >= 0 && $i <= 100) ? $i : false;
};
$by_ok = is_array($by_d)
    && isset($by_d['anlass']) && is_string($by_d['anlass']) && isset($by_anlaesse[$by_d['anlass']])
    && isset($by_d['nr']) && is_int($by_d['nr']) && $by_d['nr'] >= 0 && $by_d['nr'] <= 99
    && (!isset($by_d['name']) || is_string($by_d['name']));
$by_soc = $by_ok ? $by_zahl(isset($by_d['soc']) ? $by_d['soc'] : null) : false;
$by_grenze = $by_ok ? $by_zahl(isset($by_d['grenze']) ? $by_d['grenze'] : null) : false;
if (!$by_ok || $by_soc === false || $by_grenze === false) {
    fwrite(STDERR, "Auftrag fehlt, ist kein JSON oder nennt einen unbekannten Anlass.\n");
    echo "ANSAGE;STAND=0;KENNUNG=AUFRUF\n";
    exit(2);
}
/* Der Fahrzeugname kommt aus dem Konto; nur Steuerzeichen fallen weg, und er
 * wird auf 60 Zeichen begrenzt - er wird gesprochen, nicht gespeichert. */
$by_name = isset($by_d['name']) ? trim((string) preg_replace('/[\x00-\x1F\x7F]/u', ' ', $by_d['name'])) : '';
if (preg_match('//u', $by_name) !== 1) {
    $by_name = '';
}
if (function_exists('mb_substr')) {
    $by_name = mb_substr($by_name, 0, 60, 'UTF-8');
} elseif (strlen($by_name) > 60) {
    $by_name = '';
}

$by_text = by_ansage_satz($by_d['anlass'], $by_d['nr'], $by_name, $by_soc, $by_grenze);
/* Stamm 1.3.2 (Welle S4): Sperre, Nachtruhe und Schalter "Ansagen aus" stehen im Stamm. Die Bruecke legt nur hin, gesprochen wird in einem eigenen
 * Vorgang: Der Dienst wartet nicht auf Lautsprecher. Die Antwortzeile bleibt in der Form: STAND=1 heisst hier hingelegt. Rueckgabe 0 hingelegt, 3 Ausgabe aus. */
$by_kf = by_config(false);
$by_ausgabe = by_tts_von($by_kf);
if ((string) $by_ausgabe['mode'] === 'aus') {
    echo "ANSAGE;STAND=-1;ART=aus;KENNUNG=AUS;HTTP=0;ZEICHEN=0\n";
    exit(3);
}
if (strpos(meld_seither(($by_d['anlass'] === 'kabel_vergessen' ? 'kabel' : $by_d['anlass']) . '|' . $by_d['nr'], $by_seit, by_paths()['datadir']), 'a') !== false) {
    echo "ANSAGE;STAND=1;ART=gelegt;KENNUNG=SCHON;HTTP=0;ZEICHEN=0\n";
    exit(0);
}
by_ansage_token_pflegen($by_kf);
by_ansage_legen(array(array('schluessel' => ($by_d['anlass'] === 'kabel_vergessen' ? 'kabel' : $by_d['anlass']) . '|' . $by_d['nr'], 'text' => $by_text)));
echo 'ANSAGE;STAND=1;ART=gelegt;KENNUNG=GELEGT;HTTP=0;ZEICHEN=' . strlen((string) $by_text) . "\n";
exit(0);
