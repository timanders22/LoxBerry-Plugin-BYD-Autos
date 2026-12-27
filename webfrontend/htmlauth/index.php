<?php
/**
 * BYD Autos - Bedienoberflaeche
 *
 * Reiter: Einstellungen | MQTT | Einbindung in Loxone | Test | Logdateien
 *
 * Diese Datei ist NUR Oberflaeche. Der Datenabruf laeuft im Dienst
 * (bin/byd.py), der Miniserver spricht mit webfrontend/html/index.php.
 * Ein Plugin, das den Abruf hier erledigt, ist falsch gebaut - auch wenn es
 * funktioniert.
 *
 * Praefix 'by_' an JEDER Variablen des Hauptteils, nicht nur an den Funktionen.
 * Grund, am Geraet gemessen: loxberry_system.php bindet im Variablenraum des
 * Aufrufers ein und setzt dort 31 Namen, darunter die kurzen $p, $cfg,
 * $format und $message. Ein Plugin, das seine Pfade in $p haelt, verliert sie
 * beim Einbinden - und die naechste Zeile sucht ab dem Wurzelverzeichnis. Am
 * Geraet endete das mit HTTP 500 und leerem Rumpf, waehrend die Pruefkette in
 * allen Reitern gruen war.
 * Kompatibel mit PHP 7.4 und PHP 8.x (LoxBerry 3.x/4.x).
 */

require_once __DIR__ . '/eingaben.php';
eingaben_pruefen(array('tts_ziel_art' => 1, 'tts_ziel_ein' => 1, 'tts_ziel_laut' => 1, 'tts_ziel_loeschen' => 1,
    'tts_ziel_sprache' => 1, 'tts_ziel_wo' => 1));
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);

/* Bibliothek einbinden. Sie liegt unter webfrontend/html/, weil der
 * Miniserver-Endpunkt sie ebenfalls braucht - installiert unter
 * .../html/plugins/<ordner>/, im entpackten Archiv unter ../html/. Eine feste
 * Zahl von ".." trifft nur einen der beiden Faelle. */
$by_gefunden = false;
foreach (array(
    dirname(dirname(__DIR__)) . '/html/plugins/' . basename(__DIR__) . '/by_lib.php',
    dirname(dirname(dirname(__DIR__))) . '/html/plugins/' . basename(__DIR__) . '/by_lib.php',
    dirname(__DIR__) . '/html/by_lib.php',
) as $by_kandidat) {
    if (is_file($by_kandidat)) {
        require_once $by_kandidat;
        $by_gefunden = true;
        break;
    }
}
if (!$by_gefunden) {
    /* Die EINZIGE Stelle dieser Datei mit fest verdrahtetem Text - und das
     * muss so sein: die Sprachdatei wird von by_lib.php geladen, und genau die
     * fehlt hier. Ein by_t() waere an dieser Stelle ein Aufruf ins Leere und
     * liesse die Seite mit einem Fatal Error enden statt mit einer Meldung,
     * die sagt, was zu tun ist. Deutsch und Englisch nebeneinander, weil auch
     * die Sprachwahl in der fehlenden Datei steht. */
    echo '<p><b>Fehler:</b> by_lib.php wurde nicht gefunden. Bitte das Plugin neu '
       . 'installieren.<br><b>Error:</b> by_lib.php was not found. Please '
       . 'reinstall the plugin.</p>';
    exit;
}
require_once __DIR__ . '/by_test.php';

/* Der Pfad wird VOR dem Einbinden gerettet und danach neu geholt - dann traegt
 * es auch, wenn eine kuenftige Bibliotheksfassung etwas anderes ueberschreibt.
 * Jede Kerndatei einzeln pruefen; der Kern ist optional, solange alle Aufrufe
 * hinter class_exists('LBWeb') stehen. */
$by_p = by_paths();
$by_home = (string) $by_p['home'];
if ($by_home !== '' && is_file($by_home . '/libs/phplib/loxberry_system.php')) {
    require_once $by_home . '/libs/phplib/loxberry_system.php';
    if (is_file($by_home . '/libs/phplib/loxberry_web.php')) {
        require_once $by_home . '/libs/phplib/loxberry_web.php';
    }
    $by_p = by_paths();
}

/* ================= Waehrend einer Aktualisierung: Hinweis, sonst nichts ====
 *
 * Diese Pruefung steht VOR allem anderen - vor der Reiterwahl, vor dem
 * Wachposten, vor jedem Handler und vor dem ersten by_config(). Der Grund
 * ist gemessen (WSL, 18.09.2026, Pruefung-BYD-Autos-0.9.15):
 *
 *   Fall A5: In der Luecke zwischen der neuen Cron-Datei und postinstall.sh
 *   sind config/plugins/<ordner>/ und data/plugins/<ordner>/ weg. Ein Druck
 *   auf "Speichern" im Reiter Einstellungen lief bis 0.9.14 durch: der
 *   Formtoken stimmte (by_config() heilte byd.json aus der Zweitschrift),
 *   und by_zugang_speichern() fand keine alte zugang.json vor. Das leere
 *   Passwortfeld, das die Seite absichtlich beibehaelt, hatte damit nichts
 *   zu behalten - geschrieben wurde
 *       {"benutzer":"...","passwort":"","pin":"","land":"DE"}
 *   und derselbe Stand in die Zweitschrift daneben.
 *   Fall A9: postinstall.sh holte diesen leeren Stand Sekunden spaeter
 *   zurueck und meldete "<OK> zugang.json aus der Sicherung
 *   wiederhergestellt". Passwort und Steuer-PIN des BYD-Kontos waren damit
 *   endgueltig fort - ohne eine einzige Zeile, die das gesagt haette.
 *
 * Gesperrt wird also nicht vorsorglich, sondern gegen einen gemessenen
 * Verlust. Die Startwege dagegen laufen in der Luecke ohnehin nicht an
 * (Faelle A1, A2, A6: je 0 Prozesse) - dort ist die Marke Vorsorge.
 *
 * Vorbild: Intercom 2.2.11 (sperrt, weil dort Stationen und Token
 * verlorengingen) gegen Sprachsteuerung 0.11.7 (sperrt nicht, weil dort
 * nichts verlorenging). Ob gesperrt wird, entscheidet die Messung, nicht
 * die Regel (Regeln/06).
 */
if (by_upgrade_laeuft()) {
    $by_rahmen_marke = class_exists('LBWeb', false);
    if ($by_rahmen_marke) {
        require_once __DIR__ . '/fassung.php';   // Fassung im Titel: gemeinsames Stueck fassung.php (21.11.2026)
        LBWeb::lbheader(plugin_kopftitel('BYD Autos', __DIR__), 'https://wiki.loxberry.de/', 'help.html');
    }
    echo '<div style="max-width:980px;margin:0 auto;'
       . 'font-family:-apple-system,Segoe UI,Roboto,sans-serif;color:#333">' . "\n"
       . '<h2 style="color:#6dac20">BYD Autos</h2>' . "\n"
       . '<div style="border-radius:8px;padding:10px 14px;margin:12px 0;'
       . 'background:#fdf3e3;border:1px solid #e0620d"><b>'
       . by_e(by_t('UPGRADE.T_TITEL')) . '</b> ' . by_e(by_t('UPGRADE.T_TEXT'))
       . '</div>' . "\n" . '</div>' . "\n";
    if ($by_rahmen_marke) {
        LBWeb::lbfooter();
    }
    exit;
}

by_zugang_heilen();

/**
 * Die Reiter - EINE Quelle fuer Positivliste, Leiste und Bereiche.
 *
 * Die Liste steht hier als Literal und die Leiste weiter unten
 * ausgeschrieben. Beides mit Absicht: hausstandard_pruefen.py sucht die Reiter
 * woertlich und kennt genau zwei Schreibweisen der Positivliste. Eine in einer
 * Schleife erzeugte Leiste findet es nicht und setzt die Spalte auf einen
 * Strich - was wie "trifft nicht zu" aussieht und "blind" heisst.
 *
 * Ausschreiben allein genuegt aber nicht. Dass die drei Stellen dieselben
 * Namen fuehren, misst der Reiter Test nach (by_reiter_lesen): fehlt ein Name
 * in der Liste, ist der Reiter sichtbar und anklickbar - und die Seite springt
 * nach jedem Absenden zurueck auf Einstellungen.
 */
function by_reiter_liste()
{
    return array('tab-settings', 'tab-schaubild', 'tab-mqtt', 'tab-loxone', 'tab-ladungen', 'tab-test',
                 'tab-log');
}

$by_tab = 'tab-settings';
if (isset($_POST['activetab']) && in_array((string) $_POST['activetab'],
        by_reiter_liste(), true)) {
    $by_tab = (string) $_POST['activetab'];
} elseif (isset($_GET['form'])
    && in_array('tab-' . (string) $_GET['form'], by_reiter_liste(), true)) {
    $by_tab = 'tab-' . (string) $_GET['form'];
}

$by_meldungen = array();   // Erfolgsmeldungen
$by_fehler = array();      // Beanstandungen - gesammelt, nicht ueberschrieben
/* U10 (Durchgang 29.09.2026): ein Knopf, der nichts speichert (Dienst, Test,
 * Protokoll), meldet sein Scheitern NICHT unter der Ueberschrift der
 * Beanstandungsliste ("Bitte diese Punkte berichtigen") - Regeln/04. */
$by_stoerungen = array();
$by_ausgabe = '';
// X-2 (Verbesserungsbau 30.09.2026): welches Formular, welche Felder
// beanstandet wurden - daraus reisen die Eingaben mit der Einmalmeldung.
$by_eingaben_form = '';
$by_beanstandet = array();
$by_post = (isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : '') === 'POST';
// U1: war es ein POST? Bleibt wahr, auch wenn das Formularmerkmal nicht passt.
$by_post_roh = $by_post;
$by_sb = require __DIR__ . '/schaubild_linie.php';
$by_sb_felder = '<input data-role="none" type="hidden" name="formular" value="schaubild"><input data-role="none" type="hidden" name="activetab" value="tab-schaubild"><input data-role="none" type="hidden" name="formtoken" value="' . by_e(by_formtoken()) . '">';
if (!$by_post) { schaubild_abruf($by_sb, $by_sb_felder); }
/* U1: die Einmalmeldung der vorigen Anfrage - NUR beim GET. Beim POST sind die
 * Listen die Sammler der Eingabepruefung. */
if (!$by_post) {
    $by_einmal = by_einmal_lesen();
    if ($by_einmal !== null) {
        $by_meldungen = $by_einmal['meldungen'];
        $by_fehler = $by_einmal['fehler'];
        $by_stoerungen = $by_einmal['stoerungen'];
        $by_ausgabe = $by_einmal['ausgabe'];
        // X-2: nach einer Beanstandung die eingetippten Werte zeigen.
        if (is_array($by_einmal['eingaben'])) {
            by_eingaben_setzen($by_einmal['eingaben']);
            if (by_eingaben_aktiv() !== '') {
                $by_meldungen[] = by_t('EINST.EINGABEN_ZURUECK');
            }
        }
    }
}

/* ================= Ein zentraler Schutz vor jedem Handler =================
 *
 * Der angemeldete Bereich ist durch die Anmeldung des LoxBerry geschuetzt -
 * gegen eine fremde Seite schuetzt das nicht: der Browser schickt die
 * hinterlegten Zugangsdaten bei einer Anfrage von aussen mit. Ein
 * untergeschobenes Formular koennte "Neues Token erzeugen" ausloesen; danach
 * beantwortet der Endpunkt jeden virtuellen Ausgang mit 403 - und ein
 * virtueller Ausgang wertet die Antwort nicht aus, der Ausfall bliebe still.
 *
 * EINE Pruefung, bevor irgendein Handler laeuft: einen Handler kann man
 * vergessen. Faellt sie durch, wird der POST zurueckgenommen UND gemeldet -
 * ein Formular, das wortlos nichts tut, schickt den Anwender auf die Suche
 * nach einem Fehler, den es nicht gibt.
 */
if ($by_post) {
    if (!by_formtoken_pruefen()) {
        $by_fehler[] = by_t('ALLG.FEHLER_FORMTOKEN');
        $by_post = false;
    }
}

/* Jedes Formular fuehrt ein verstecktes formular=<name>, und jeder Zweig fasst
 * nur seine eigenen Schluessel an. Fehlt die Angabe oder ist sie unbekannt,
 * wird ABGEWIESEN statt geraten: ein falsch geratenes Formular loescht genau
 * das, was der Benutzer behalten wollte. In einem Schwesterplugin trugen zwei
 * Formulare denselben Knopfnamen und liefen in denselben Zweig - ein Druck auf
 * Speichern im kleinen Reiter loeschte alle Messquellen, und die Seite meldete
 * "Die Einstellungen wurden gespeichert". */
$by_formular = ($by_post && isset($_POST['formular'])) ? (string) $_POST['formular'] : '';
/* ERGAENZT 03.09.2026: 'sichern' und 'zurueck'.
 *
 * Bis 0.9.5 fehlten beide - und mit ihnen fehlte das versteckte Feld in den
 * zwei Sicherungsformularen. Der Wachposten unten wies deshalb JEDEN Druck auf
 * "Einstellungen sichern" und "Zurueckspielen" ab: $by_formular blieb leer,
 * war nicht in dieser Liste, $by_post wurde false, und die beiden Handler
 * liefen nie an. Der Anwender bekam "Das Formular hat sich nicht zu erkennen
 * gegeben" - eine Meldung, die auf ein Sitzungsproblem zeigt, waehrend das
 * Formmerkmal in Ordnung war. Der Umzug auf einen zweiten LoxBerry, der
 * erklaerte Zweck der beiden Knoepfe, war damit unmoeglich.
 *
 * Warum das keine Pruefung gefunden hat: sicherung_wirkung.py misst die
 * LESEFUNKTION (nimmt sie Gueltiges an, lehnt sie Fremdes ab?) und
 * sicherung_verdrahtung.py die POST-Bedingung - beide waren richtig. Die
 * Positivliste sieht keines von beiden an. Die Zeile im Reiter Test, die es
 * findet, steht seit dieser Fassung dort. */
/* Nr. 36 b (seit 0.9.23): 'ansage' - der Knopf "Testansage" im Reiter Test. */
$by_formulare = array('einstellungen', 'mqtt', 'dienst', 'token', 'log', 'test',
                      'vorlage', 'selbsttest', 'sichern', 'zurueck', 'ladungen', 'ansage',
                      /* Gruppe 42 (0.9.29): Hausform, Bruecke/Endpunkt, Testmeldung an SignalBot */
                      'g42', 'g42mqtt', 'signaltest', 'schaubild');
if ($by_post && !in_array($by_formular, $by_formulare, true)) {
    $by_fehler[] = by_t('ALLG.FEHLER_FORMULAR');
    $by_post = false;
}

/* ==================================================================
 * DIE HANDLER STEHEN VOR lbheader() - DAS IST BAUVORSCHRIFT
 * ==================================================================
 *
 * Stand der Kopf davor, war er beim Aufruf von header() schon
 * geschrieben - "Cannot modify header information", und der Knopf
 * "Einstellungen sichern" lieferte eine Seite mit angehaengtem JSON
 * statt einer Datei.
 *
 * Am PHP-CLI ist das unsichtbar: header() ist dort wirkungslos und
 * headers_sent() immer falsch. Und wer OHNE gueltiges Formularmerkmal
 * misst, wird vom Wachposten abgewiesen, bevor der Handler anlaeuft.
 * Beides hat den Fehler lange verdeckt.
 *
 * Reihenfolge: Bibliothek, Konfiguration, Wachposten, Reiterwahl,
 * ALLE Handler samt Downloads, dann erst lbheader(), dann HTML.
 * ================================================================== */
/* ---------------- Vorlage herunterladen ----------------
 * Eigenes Formular, damit der Download nicht am Speichern haengt.
 *
 * Die drei Aktionsformulare (Vorlage, Token, Protokoll) fuehren ZUSAETZLICH zu
 * "formular" den in dieser Reihe ueblichen Marker - download, token_neu,
 * log_leeren. Zwei Gruende, und keiner davon ist Zierde:
 *
 *   1. Der Handler VERLANGT ihn. Ein Formular, das sich als "vorlage"
 *      ausgibt, aber keinen Marker mitbringt, wird abgewiesen statt geraten.
 *   2. Die Werkzeugkette erkennt daran, dass eine Aenderung ABSICHT ist.
 *      wirkungstest.py drueckt jeden Knopf und meldet jede Aenderung an der
 *      Konfiguration; ein Formular, dessen Zweck die Aenderung ist, waere
 *      damit bei jedem Lauf rot - und eine Warnung, die man bei jedem Lauf
 *      mitlesen muss, ist eine Regel in Prosa. Uebersprungen wird nur ein
 *      Formular ohne sichtbares Bedienelement, dessen Marker auf der Seite
 *      genau einmal vorkommt; deshalb heissen sie so und nicht anders.
 */
if ($by_post && $by_formular === 'vorlage') {
    if (!isset($_POST['download'])) {
        $by_fehler[] = by_t('ALLG.FEHLER_FORMULAR');
        $by_post = false;
    }
}
if ($by_post && $by_formular === 'vorlage') {
    $by_nr = (isset($_POST['nummer']) && preg_match('/^[0-9]{1,2}\z/', (string) $_POST['nummer']))
        ? (int) $_POST['nummer'] : 1;
    $by_art = (string) $_POST['download'];
    // Gruppe 42: download=befehle - die Vorlage der Befehlsbruecke (bb_vorlage(), CRLF).
    list($by_name, $by_inhalt) = ($by_art === 'befehle') ? by_vorlage_befehle()
        : (($by_art === 'vo') ? by_vorlage_vo($by_nr) : by_vorlage($by_nr));
    while (ob_get_level() > 0) { @ob_end_clean(); }
    header('Content-Type: application/x-download');
    // Die Anfuehrungszeichen um den Dateinamen sind Pflicht: ohne sie bricht
    // jeder Name, der ein Leerzeichen enthaelt.
    header('Content-Disposition: attachment; filename="' . $by_name . '"');
    echo $by_inhalt;
    exit;
}

/* ---------------- Ladevorgaenge herunterladen (CSV) ----------------
 * BYD-b1 (Verbesserungsbau 30.09.2026): die Hilfe versprach bis 0.9.18 einen
 * Download, den es nicht gab (U12). Eigenes Formular mit dem Marker
 * ladungen_csv am Knopf - wie die Vorlage verlangt der Handler ihn und weist
 * ein Formular ohne ihn ab. Aendert nichts; endet mit exit, also ohne
 * Umleitung. Ohne Ladevorgang: nur die Kopfzeile, HTTP 200. */
if ($by_post && $by_formular === 'ladungen' && !isset($_POST['ladungen_csv'])) {
    $by_fehler[] = by_t('ALLG.FEHLER_FORMULAR');
    $by_post = false;
}
if ($by_post && $by_formular === 'ladungen') {
    while (ob_get_level() > 0) { @ob_end_clean(); }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="byd_ladevorgaenge_'
           . date('Ymd_His') . '.csv"');
    echo by_ladungen_csv();
    exit;
}

/* ---------------- Einstellungen speichern ---------------- */
if ($by_post && $by_formular === 'einstellungen') {
    $by_cfg = by_config();
    /* Der Stand VOR diesem Absenden. Er wird gebraucht, um einzelne Felder
     * zurueckzunehmen, ohne alles zu verwerfen - siehe den Block "Speichern"
     * am Ende dieses Handlers. */
    $by_cfg_alt = $by_cfg;

    /* Die Grenzen stehen seit 0.9.6 in by_grenzen() - eine Quelle fuer das
     * Formular, fuer das Zurueckspielen einer Sicherung und fuer den
     * Endpunkt. Zwei getrennt gepflegte Tabellen sind zwei Wahrheiten, und
     * das Zurueckspielen hatte bis dahin gar keine. */
    foreach (by_grenzen() as $by_feld => $by_grenzen) {
        /* Diese Felder stehen im Formular Hausform. Bis 0.9.30 verlangte sie auch dieses Formular: Es liess sich nie speichern. */
        if (in_array($by_feld, array('vorklima_kalt_unter', 'vorklima_heiss_ueber', 'kabel_soc', 'kabel_abfahrt_min', 'vorklima_min_soc'), true)) { continue; }
        $by_wert = isset($_POST[$by_feld]) ? trim((string) $_POST[$by_feld]) : '';
        if (!preg_match('/^[0-9]+$/', $by_wert)) {
            $by_fehler[] = sprintf(by_t('EINST.FEHLER_ZAHL'),
                by_t('EINST.L_' . strtoupper($by_feld)));
            $by_beanstandet[] = $by_feld;
            continue;
        }
        $by_zahl = (int) $by_wert;
        if ($by_zahl < $by_grenzen[0] || $by_zahl > $by_grenzen[1]) {
            $by_fehler[] = sprintf(by_t('EINST.FEHLER_BEREICH'),
                by_t('EINST.L_' . strtoupper($by_feld)), $by_grenzen[0], $by_grenzen[1]);
            $by_beanstandet[] = $by_feld;
            continue;
        }
        $by_cfg[$by_feld] = $by_zahl;
    }
    // Abweisen, nicht still tauschen: der Dienst kappt zwar auch, aber zwei
    // Verhaltensweisen fuer denselben Fall ergeben andere Grenzen als
    // angezeigt.
    if (isset($by_cfg['temp_min'], $by_cfg['temp_max'])
        && $by_cfg['temp_min'] > $by_cfg['temp_max']) {
        $by_fehler[] = by_t('EINST.FEHLER_TEMP_TAUSCH');
        $by_beanstandet[] = 'temp_min';
        $by_beanstandet[] = 'temp_max';
        // Beide Werte zurueck auf den bisherigen Stand. Einzeln sind sie
        // gueltig, zusammen ergeben sie ein Fenster, in das keine Temperatur
        // passt - dann wiese der Dienst jeden Klimabefehl ab, und der Anwender
        // saehe die Ursache nur hier. Der Rest des Formulars wird trotzdem
        // gespeichert.
        $by_cfg['temp_min'] = $by_cfg_alt['temp_min'];
        $by_cfg['temp_max'] = $by_cfg_alt['temp_max'];
    }

    $by_cfg['steuerung_ein'] = isset($_POST['steuerung_ein']) ? 1 : 0;
    // Welle Bild 17 (0.9.26, Hausherr 17.10.2026): zweiter Haken fuer die eingreifenden Befehle.
    $by_cfg['gefahr_ein'] = isset($_POST['gefahr_ein']) ? 1 : 0;
    $by_cfg['gps_ein'] = isset($_POST['gps_ein']) ? 1 : 0;
    $by_cfg['mqtt_bibliothek'] = isset($_POST['mqtt_bibliothek']) ? 1 : 0;
    $by_cfg['pybyd_neueste'] = isset($_POST['pybyd_neueste']) ? 1 : 0;   // 0.9.48
    $by_cfg['abfahrt_ein'] = isset($_POST['abfahrt_ein']) ? 1 : 0;
    $by_cfg['ladeempf_ein'] = isset($_POST['ladeempf_ein']) ? 1 : 0;
    $by_cfg['ladeempf_unter'] = isset($_POST['ladeempf_unter']) ? 1 : 0;
    /* Laden-1: Ladeempfehlung nach Strompreis. Die Quelle nur aus der Liste
     * der nachgelesenen Linien; beanstandet behaelt sie den bisherigen Wert. */
    $by_cfg['preisempf_ein'] = isset($_POST['preisempf_ein']) ? 1 : 0;
    $by_pq = (isset($_POST['preisempf_quelle']) && is_string($_POST['preisempf_quelle']))
        ? $_POST['preisempf_quelle'] : '';
    if (array_key_exists($by_pq, by_preis_quellen()) || $by_pq === 'haus') {   // Gruppe 42: haus/strompreis
        $by_cfg['preisempf_quelle'] = $by_pq;
    } else {
        $by_fehler[] = by_t('EINST.FEHLER_PREISEMPF_QUELLE');
        $by_beanstandet[] = 'preisempf_quelle';
    }

    /* Die Zieltemperatur der Vorklimatisierung muss in die Grenzen passen, die
     * fuer schreibende Befehle gelten. Sie wird ABGEWIESEN und nicht gekappt:
     * ein still veraenderter Sollwert fuehrt zu einem Fahrzeug, das etwas
     * anderes tut als angezeigt. */
    if (isset($by_cfg['abfahrt_temp'], $by_cfg['temp_min'], $by_cfg['temp_max'])
        && ($by_cfg['abfahrt_temp'] < $by_cfg['temp_min']
            || $by_cfg['abfahrt_temp'] > $by_cfg['temp_max'])) {
        $by_fehler[] = sprintf(by_t('EINST.FEHLER_ABFAHRT_TEMP'),
            (int) $by_cfg['abfahrt_temp'], (int) $by_cfg['temp_min'],
            (int) $by_cfg['temp_max']);
        $by_beanstandet[] = 'abfahrt_temp';
        // Nur dieses eine Feld zurueck, nicht das ganze Formular.
        $by_cfg['abfahrt_temp'] = $by_cfg_alt['abfahrt_temp'];
    }

    /* Themenpfade: dasselbe Muster wie beim eigenen Praefix. Wildcards sind
     * nicht erlaubt - ein Abo auf "#" liefert alles, was im Broker steht, und
     * die Ladeempfehlung rechnete dann mit dem erstbesten Wert. */
    foreach (array('abfahrt_praefix' => 'EINST.L_ABFAHRT_PRAEFIX',
                   'ladeempf_thema'  => 'EINST.L_LADEEMPF_THEMA',
                   'preisempf_praefix' => 'EINST.L_PREISEMPF_PRAEFIX') as $by_f => $by_bez) {
        /* Nr. 19 (B-Nachzug 01.10.2026): nichts mehr still entfernen. Bis
         * 0.9.22 fielen Steuer- und Anfuehrungszeichen hier wortlos weg (ein
         * Thema mit Anfuehrungszeichen wurde ohne gespeichert), ein Feld statt
         * Text wurde zu "Array" und als Thema gespeichert, und "/" wurde zu
         * "" - die Funktion stand still ohne Thema da. Jetzt wird das
         * beanstandet; still bleibt nur der Leerraum am Rand. */
        $by_roh = isset($_POST[$by_f]) ? $_POST[$by_f] : '';
        if (!is_string($by_roh)) {
            $by_fehler[] = sprintf(by_t('EINST.FEHLER_THEMA'), by_t($by_bez));
            $by_beanstandet[] = $by_f;
            continue;
        }
        $by_w = trim($by_roh);
        /* Nachbesserung 01.10.2026 (Koordinator, Nr. 19/21): auch ein
         * Schraegstrich am Anfang oder Ende wird beanstandet statt still
         * abgeschnitten - "/haus/byd" ist im Broker ein anderes Thema als
         * "haus/byd". Wie Midea2Lox 4.5.12 und wie das Zurueckspielen
         * (by_sicherung_regel 'thema'). Das deckt auch "/" allein. */
        if ($by_w !== '' && trim($by_w, '/') !== $by_w) {
            $by_fehler[] = sprintf(by_t('EINST.FEHLER_THEMA_RAND'), by_t($by_bez));
            $by_beanstandet[] = $by_f;
            continue;
        }
        if ($by_w === '') {
            // Leer ist erlaubt: die zugehoerige Funktion ist dann ohne Thema
            // und wird - sichtbar - nichts tun.
            $by_cfg[$by_f] = '';
            continue;
        }
        if (!preg_match('#^[A-Za-z0-9_/\-]{1,128}$#', $by_w)) {
            $by_fehler[] = sprintf(by_t('EINST.FEHLER_THEMA'), by_t($by_bez));
            $by_beanstandet[] = $by_f;
            continue;
        }
        // Bis 0.9.22 wurde hier ein Schraegstrich am Rand STILL abgeschnitten.
        // Seit der Nachbesserung vom 01.10.2026 ist er oben beanstandet; was
        // hier ankommt, wird gespeichert, wie es eingegeben wurde.
        $by_cfg[$by_f] = $by_w;
    }

    // 0.9.35: beide Zahlen aus der Karte zusammen ins Feld Breitengrad kopiert ("50.123, 8.456") - hier aufteilen,
    // wenn Laengengrad leer ist oder schon die zweite Zahl traegt. Eine Kommazahl allein ("51,3") bleibt eine Zahl.
    if (isset($_POST['heim_breite']) && is_string($_POST['heim_breite'])
        && !preg_match('/^\s*-?\d+,\d+\s*\z/', $_POST['heim_breite'])
        && preg_match('/^\s*(-?\d{1,3}(?:\.\d+)?)\s*[,;\/ ]\s*(-?\d{1,3}(?:\.\d+)?)\s*\z/', $_POST['heim_breite'], $by_pm)
        && (!isset($_POST['heim_laenge']) || !is_string($_POST['heim_laenge']) || trim($_POST['heim_laenge']) === ''
            || str_replace(',', '.', trim($_POST['heim_laenge'])) === $by_pm[2])) {
        $_POST['heim_breite'] = $by_pm[1]; $_POST['heim_laenge'] = $by_pm[2];
    }
    /* Dezimalzahlen: Grenze und Heimatposition. Ein Komma wird zum Punkt -
     * das ist keine stille Zurechtbiegung, sondern die deutsche Schreibweise
     * derselben Zahl. Alles andere wird abgewiesen. */
    foreach (array(
        'ladeempf_grenze' => array(-100000, 100000, 'EINST.L_LADEEMPF_GRENZE'),
        'heim_breite'     => array(-90, 90, 'EINST.L_HEIM_BREITE'),
        'heim_laenge'     => array(-180, 180, 'EINST.L_HEIM_LAENGE'),
    ) as $by_f => $by_g) {
        /* Nr. 19 (B-Nachzug 01.10.2026): ein leeres Feld der Grenze wurde
         * bis 0.9.22 still als 0 gespeichert (Vorgabe eingesetzt) - jetzt ist
         * es eine Beanstandung ("bitte eine Zahl eintragen"). Leer bleibt nur
         * bei der Heimatposition erlaubt: beide leer heisst "keine". Ein Feld
         * statt Text wird ohne PHP-Warnung beanstandet. */
        $by_roh = isset($_POST[$by_f]) ? $_POST[$by_f] : '';
        $by_w = is_string($by_roh) ? str_replace(',', '.', trim($by_roh)) : '#';
        if ($by_w === '' && $by_f !== 'ladeempf_grenze') {
            $by_cfg[$by_f] = '';
            continue;
        }
        if (!preg_match('/^-?[0-9]{1,6}(\.[0-9]{1,8})?$/', $by_w)) {
            $by_fehler[] = sprintf(by_t('EINST.FEHLER_DEZIMAL'), by_t($by_g[2]));
            $by_beanstandet[] = $by_f;
            continue;
        }
        if ((float) $by_w < $by_g[0] || (float) $by_w > $by_g[1]) {
            $by_fehler[] = sprintf(by_t('EINST.FEHLER_BEREICH'), by_t($by_g[2]),
                $by_g[0], $by_g[1]);
            $by_beanstandet[] = $by_f;
            continue;
        }
        $by_cfg[$by_f] = $by_w;
    }
    /* Eine halbe Heimatposition ist keine. Ohne beide Werte bleibt das Feld
     * ZUHAUSE leer - und dass es leer bleibt, soll man hier erfahren und nicht
     * erst in Loxone. */
    if (($by_cfg['heim_breite'] === '') !== ($by_cfg['heim_laenge'] === '')) {
        $by_fehler[] = by_t('EINST.FEHLER_HEIM_HALB');
        $by_beanstandet[] = 'heim_breite';
        $by_beanstandet[] = 'heim_laenge';
    }
    if (!empty($by_cfg['ladeempf_ein']) && $by_cfg['ladeempf_quelle'] !== 'haus'
        && trim((string) $by_cfg['ladeempf_thema']) === '') {
        $by_fehler[] = by_t('EINST.FEHLER_LADEEMPF_OHNE_THEMA');
        $by_beanstandet[] = 'ladeempf_thema';
    }

    /* Zugangsdaten: eigene Datei mit Rechten 0600. Ein leer zurueckgegebenes
     * Passwortfeld loescht nichts - sonst stuende irgendwann ein leeres
     * Passwort in der Datei, ohne dass es jemand merkt. */
    /* Gesaeubert wird weiter - aber nicht mehr STILL.
     *
     * Beide Zeilen entfernen Zeichen: aus dem Benutzernamen die Steuerzeichen
     * und die beiden Anfuehrungszeichen, aus dem Land alles, was kein
     * Buchstabe ist. Wer eine Kennung mit einem Apostroph fuehrt, bekam sie
     * ohne gespeichert - und danach eine Anmeldung, die scheitert, ohne dass
     * irgendwo steht, dass der eingegebene Name nicht der gespeicherte ist.
     * Ein stillschweigend veraenderter Anmeldename ist der unangenehmste Fall
     * dieser Art: er sieht im Feld richtig aus. */
    /* Nr. 19 (B-Nachzug 01.10.2026): kommt ein Zugangsfeld als Feld statt als
     * Text (benutzer[]=...), wurde daraus bis 0.9.22 "Array" - als
     * Anmeldename bzw. Passwort gespeichert, unter PHP 8 mit einer Warnung in
     * der Seite. Jetzt: Beanstandung, nichts gespeichert; der Wert wird
     * danach als leer behandelt, damit keine Warnung entsteht. */
    foreach (array('benutzer' => 'EINST.L_BENUTZER', 'passwort' => 'EINST.L_PASSWORT',
                   'pin' => 'EINST.L_PIN', 'land' => 'EINST.L_LAND') as $by_zf => $by_zb) {
        if (isset($_POST[$by_zf]) && !is_string($_POST[$by_zf])) {
            $by_fehler[] = sprintf(by_t('EINST.FEHLER_KEIN_TEXT'), by_t($by_zb));
            $by_beanstandet[] = $by_zf;
            $_POST[$by_zf] = '';
        }
    }
    $by_benutzer_roh = trim(isset($_POST['benutzer']) ? (string) $_POST['benutzer'] : '');
    $by_benutzer = trim(preg_replace('/[\x00-\x1F\x7F"\']/', '', $by_benutzer_roh));
    if ($by_benutzer !== $by_benutzer_roh) {
        $by_fehler[] = by_t('EINST.HINWEIS_BENUTZER_GESAEUBERT');
        $by_beanstandet[] = 'benutzer';
    }
    $by_pw = isset($_POST['passwort']) ? (string) $_POST['passwort'] : '';
    $by_pin = isset($_POST['pin']) ? trim((string) $_POST['pin']) : '';
    $by_land_roh = trim(isset($_POST['land']) ? (string) $_POST['land'] : '');
    $by_land = strtoupper(preg_replace('/[^A-Za-z]/', '', $by_land_roh));
    // Die reine Grossschreibung ist keine Aenderung, die jemanden ueberrascht -
    // gemeldet wird nur, wenn ZEICHEN entfallen sind.
    if ($by_land !== strtoupper($by_land_roh)) {
        $by_fehler[] = sprintf(by_t('EINST.HINWEIS_LAND_GESAEUBERT'),
            by_e($by_land_roh), by_e($by_land));
        $by_beanstandet[] = 'land';
    }

    /* NACHTRAG (Entscheidung 16, 30.09.2026): erst ALLES pruefen, dann -
     * nur ohne jede Beanstandung - schreiben. Bis dahin nahm eine beanstandete
     * PIN oder Laenderkennung nur sich zurueck (U6), und das Uebrige wurde
     * gespeichert. Jetzt bleibt bei einer Beanstandung alles, wie es war;
     * die Eingaben kommen ueber X-2 zurueck (Passwort und PIN nie).
     *
     * Ist die FORM eines Geheimnisses erkennbar falsch, wird abgewiesen, statt
     * den Benutzer in eine Fehlermeldung des Anbieters laufen zu lassen. */
    if (!isset($_POST['zugang_loeschen'])) {
        if ($by_pin !== '' && !preg_match('/^[0-9]{4,8}$/', $by_pin)) {
            $by_fehler[] = by_t('EINST.FEHLER_PIN');
            $by_beanstandet[] = 'pin';     // nur markiert - die PIN reist nie mit
        }
        if ($by_land !== '' && !preg_match('/^[A-Z]{2}$/', $by_land)) {
            $by_fehler[] = by_t('EINST.FEHLER_LAND');
            $by_beanstandet[] = 'land';
        }
        /* Passwort ohne Benutzername: VOR dem Schreiben gefragt, an dem Stand,
         * der entstuende (ein leeres Passwortfeld behaelt das gespeicherte). */
        $by_zg_alt = by_zugang();
        if ($by_benutzer === '' && ($by_pw !== '' || $by_zg_alt['laenge'] > 0)
            && !in_array('benutzer', $by_beanstandet, true)) {
            $by_fehler[] = by_t('EINST.WARN_PW_OHNE_KONTO');
            $by_beanstandet[] = 'benutzer';
        }
    }
    /* Nr. 36 b (Stufe 2, seit 0.9.23): Sprachausgabe und Anlaesse. Jede Beanstandung verhindert
     * das Speichern (Nr. 16); kein Sprechtoken steht in einer Meldung, ein leeres Tokenfeld heisst
     * "behalten", der Haken loescht, beides zugleich ist ein Widerspruch. */
    foreach (by_ansage_anlaesse() as $by_a) {
        $by_cfg[$by_a[0]] = isset($_POST[$by_a[0]]) ? 1 : 0;
    }
    $by_tmangel = array();
    $by_tbean = array();
    $by_thinw = array();     // Welle Mehrfach-Ziele (Sprachmodul 1.2.1): Hinweise des Moduls, die das Speichern nicht verhindern
    $by_cfg['tts'] = ansage_formular_lesen($_POST, by_tts(), $by_tmangel, $by_tbean,
        array('modi' => by_ansage_modi(), 'ziele' => by_mit_zielen(), 'token_vor_ort' => true, 'aus_gewinnt' => true), by_ansage_k(), $by_thinw);
    list($by_cfg['ansage_regeln']) = ansage_regeln_formular($_POST, by_ansage_regeln($by_cfg), array(), $by_tmangel, $by_tbean, by_ansage_k());     // S2: Wann gesprochen wird (Stamm)
    // 0.9.34: ein eingetipptes oder geloeschtes Sprechtoken ist nicht mehr vom Nachbarn; bis 0.9.33 ueberschrieb es der naechste Abgleich.
    $by_cfg['ansage_token_herkunft'] = ansage_token_herkunft_formular($_POST, isset($by_cfg['ansage_token_herkunft']) ? $by_cfg['ansage_token_herkunft'] : array());
    foreach ($by_tmangel as $by_tm) {
        $by_fehler[] = by_e($by_tm['text']);
    }
    foreach ($by_tbean as $by_tb) {
        $by_beanstandet[] = $by_tb;     // X-2
    }
    $by_nichts_speichern = (bool) $by_fehler;
    if ($by_nichts_speichern) {
        // Nichts - auch kein Loeschen der Zugangsdaten.
    } elseif (isset($_POST['zugang_loeschen'])) {
        // Ausdruecklich gewollt: alles weg. Was im selben Absenden in den
        // Feldern stand, wird verworfen - sonst waere unklar, ob Loeschen oder
        // Eintragen gewonnen hat.
        if (by_zugang_loeschen()) {
            $by_meldungen[] = by_t('EINST.ZUGANG_GELOESCHT');
        } else {
            $by_fehler[] = by_t('EINST.FEHLER_ZUGANG_LOESCHEN');
        }
    } elseif (!by_zugang_speichern($by_benutzer, $by_pw, $by_pin, $by_land)) {
        // Leer heisst in by_zugang_speichern(): bisherigen Wert behalten.
        $by_fehler[] = by_t('EINST.FEHLER_ZUGANG_SPEICHERN');
    } elseif ($by_pw !== '') {
        $by_auf = by_anmeldesperre_aufheben();
        if ($by_auf === 1) {
            $by_meldungen[] = by_t('EINST.SPERRE_AUFGEHOBEN');
        } elseif ($by_auf < 0) {
            $by_fehler[] = by_t('EINST.FEHLER_SPERRE_AUFHEBEN');
        }
    }
    $by_zg = by_zugang();
    // Schreibende Befehle ohne Steuer-PIN sind eine Beanstandung, aber kein
    // Grund, das Speichern zu verweigern: was sich zurechtruecken laesst, wird
    // gespeichert, und die Beanstandung erscheint daneben.
    if (!$by_nichts_speichern && !empty($by_cfg['steuerung_ein']) && $by_zg['pin_laenge'] === 0) {
        $by_meldungen[] = by_t('EINST.HINWEIS_PIN_FEHLT');
    }

    /* SPEICHERN - nur ohne Beanstandung (Nachtrag, Entscheidung 16).
     *
     * Von 0.9.6 bis zum Verbesserungsbau speicherte die Linie auch bei einer
     * Beanstandung alles Uebrige, weil ein verworfenes Formular die Eingaben
     * kostete ("wer das Abrufintervall aendert und sich dabei in der
     * Heimatposition vertippt, verliert auch das Intervall"). Seit X-2 kommen
     * die Eingaben nach der Umleitung zurueck - dieser Grund ist entfallen, und
     * ein halb gespeichertes Formular neben zurueckgegebenen Eingaben ist
     * schwerer zu lesen als ein ganz abgewiesenes. Hausregel (Regeln/04, X-2):
     * nach einem beanstandeten POST ist die Konfiguration unveraendert. */
    if ($by_nichts_speichern) {
        $by_meldungen[] = sprintf(by_t('EINST.NICHT_GESPEICHERT'), count($by_fehler));
    } elseif (by_config_speichern($by_cfg)) {
        $by_meldungen[] = by_t('EINST.GESPEICHERT');
        foreach ($by_thinw as $by_th) { $by_meldungen[] = $by_th['text']; }     // Welle Mehrfach-Ziele: erst nach dem Speichern
    } else {
        $by_fehler[] = sprintf(by_t('EINST.FEHLER_SPEICHERN'), $by_p['config']);
    }
    $by_tab = 'tab-settings';
    if ($by_beanstandet) {
        $by_eingaben_form = 'einstellungen';
    }

    /* mqtt_ein und mqtt_topic werden hier bewusst NICHT angefasst: sie wohnen
     * im Reiter MQTT und haben dort ein eigenes Formular. Stuende hier weiter
     * "isset($_POST['mqtt_ein']) ? 1 : 0", schaltete jedes Speichern der
     * Einstellungen MQTT stillschweigend ab. */
}

/* ---------------- MQTT (eigener Reiter, eigenes Formular) ---------------- */
if ($by_post && $by_formular === 'mqtt') {
    $by_mcfg = by_config();
    $by_malt = $by_mcfg;
    $by_mcfg['mqtt_ein'] = isset($_POST['mqtt_ein']) ? 1 : 0;
    $by_mcfg['haus_fahrzeug_ein'] = isset($_POST['haus_fahrzeug_ein']) ? 1 : 0;
    /* Nr. 19 (B-Nachzug 01.10.2026): bis 0.9.22 fielen Steuer- und
     * Anfuehrungszeichen hier still weg, und ein Feld statt Text wurde zu
     * "Array" - das die Pruefung bestand und gespeichert wurde. Jetzt
     * entscheidet die Pruefung darunter ueber die Eingabe, wie sie kam (nur
     * Leerraum am Rand faellt still). */
    $by_mroh = isset($_POST['mqtt_topic']) ? $_POST['mqtt_topic'] : '';
    $by_mtopic = is_string($by_mroh) ? trim($by_mroh) : '';
    if ($by_mtopic === '' || !preg_match('#^[A-Za-z0-9_/\-]{1,64}$#', $by_mtopic)) {
        $by_fehler[] = by_t('EINST.FEHLER_TOPIC');
        $by_beanstandet[] = 'mqtt_topic';
    } elseif (strpos($by_mtopic, '//') !== false || trim($by_mtopic, '/') === '') {
        /* M8 (Durchgang 29.09.2026): eine leere Ebene wird abgewiesen. Der
         * Dienst zieht "a//b" zu "a/b" zusammen; die Seite zeigte "a//b/#"
         * als Abo, und wer es abschrieb, abonnierte ein Thema, auf das nie
         * etwas kommt (gemessen, MQTT-Pruefer B8). */
        $by_fehler[] = by_t('EINST.FEHLER_TOPIC_EBENE');
        $by_beanstandet[] = 'mqtt_topic';
    } elseif (trim($by_mtopic, '/') !== $by_mtopic) {
        /* Nachbesserung 01.10.2026 (Nr. 19/21): ein Schraegstrich am Anfang
         * oder Ende wurde bis 0.9.22 still abgeschnitten - jetzt beanstandet,
         * wie beim Zurueckspielen (by_sicherung_regel 'praefix'). */
        $by_fehler[] = sprintf(by_t('EINST.FEHLER_THEMA_RAND'), by_t('EINST.L_MQTT_TOPIC'));
        $by_beanstandet[] = 'mqtt_topic';
    } elseif (hb_bereich($by_mtopic) !== '' && $by_mtopic !== (string) $by_mcfg['mqtt_topic']) {   // nur NEUE Eingaben: ein schon gespeichertes Praefix sperrt das Speichern
        // des Reiters nicht (Regeln/07; Bauart Einspeisebremse 0.9.25)
        /* 0.9.49 (Entscheidung des Hausherrn 23.11.2026 "Nur gemeinsame Bereiche", Regeln/07): kein Praefix auf einem
         * gemeinsamen Bereich unter haus/ - nur hier und beim Zurueckspielen, nicht in der Pruefung beim Lesen der
         * Konfiguration: ein schon gespeichertes bleibt in Betrieb, der Reiter Test meldet es. */
        $by_fehler[] = sprintf(by_t('HAUSBEREICH.FEHLER'), by_e($by_mtopic), by_e(hb_bereich($by_mtopic)));
        $by_beanstandet[] = 'mqtt_topic';
    } else {
        $by_mcfg['mqtt_topic'] = $by_mtopic;
    }
    /* Der Fehlerfall wurde bisher VERSCHWIEGEN: liess sich die Datei nicht
     * schreiben, war die Bedingung falsch, und es geschah nichts weiter - kein
     * Haken, kein Kreuz. Der Anwender klickte auf Speichern, die Seite lud neu,
     * und sein Haken bei MQTT war wieder fort. Ohne eine einzige Zeile
     * Erklaerung ist das nicht von "hat nicht geklickt" zu unterscheiden.
     *
     * NACHTRAG (Entscheidung 16): bei einem beanstandeten Themennamen wird
     * NICHTS gespeichert, auch nicht der Haken (bis dahin galt der Haken
     * allein). Ohne Speichern auch kein Nachfuehren der Abodatei und kein
     * Abraeumen. Die Eingaben kommen ueber X-2 zurueck. */
    if ($by_fehler) {
        $by_meldungen[] = sprintf(by_t('EINST.NICHT_GESPEICHERT'), count($by_fehler));
    } elseif (by_config_speichern($by_mcfg)) {
        $by_meldungen[] = by_t('EINST.GESPEICHERT');
        /* M5: die Abodatei folgt dem Praefix - nur wenn sie abweicht. */
        $by_abo = by_abodatei_nachfuehren($by_mcfg['mqtt_topic']);
        if ($by_abo === 'neu') {
            $by_meldungen[] = sprintf(by_t('MQTT.ABODATEI_NEU'),
                by_e($by_mcfg['mqtt_topic'] . '/#'));
        } elseif ($by_abo === 'fehler') {
            $by_stoerungen[] = by_t('MQTT.ABODATEI_FEHLER');
        }
        /* M9: nach einem Praefixwechsel und beim Abschalten die behaltenen
         * Themen unter dem ALTEN Praefix abraeumen - mit der Logik von
         * byd.py --mqtt-leeren, und das Ergebnis melden. Bis 0.9.19 blieben
         * sie stehen (MQTT-Pruefer B9). Nur, wenn MQTT vorher an war. */
        $by_alt_praefix = trim((string) $by_malt['mqtt_topic'], '/');
        if (!empty($by_malt['mqtt_ein']) && $by_alt_praefix !== ''
            && (empty($by_mcfg['mqtt_ein']) || $by_alt_praefix !== $by_mcfg['mqtt_topic'])) {
            list($by_arc, $by_atext) = by_mqtt_abraeumen($by_alt_praefix);
            $by_azeile = sprintf(by_t('MQTT.ABGERAEUMT'), by_e($by_alt_praefix)) . ' '
                       . by_e($by_atext);
            if ($by_arc === 0) {
                $by_meldungen[] = $by_azeile;
            } else {
                $by_stoerungen[] = $by_azeile;
            }
        }
    } else {
        $by_fehler[] = sprintf(by_t('EINST.FEHLER_SPEICHERN'), $by_p['config']);
    }
    $by_tab = 'tab-mqtt';
    if ($by_beanstandet) {
        $by_eingaben_form = 'mqtt';
    }
}

/* ---------------- Gruppe 42 (0.9.29): Hausform (Reiter Einstellungen) ----------------
 * Eigenes Formular (wie VW 0.9.33 save_g41): der Pruefweg des grossen Formulars traegt Zugangsdaten und
 * Sprachausgabe - ein Fehler dort blockierte sonst alles. Beanstandet: nichts gespeichert, Eingaben zurueck (X-2). */
if ($by_post && $by_formular === 'g42') {
    $by_g = by_config();
    foreach (array('haus_abfahrt_ein', 'vorklima_anwesend_ein', 'vorklima_wetter_ein', 'ankunft_ein',
                   'haus_strompreis_ein', 'signal_ein', 'signal_laden_fertig', 'signal_ausfall',
                   'signal_vorklima', 'signal_kabel', 'vorklima_nur_kabel') as $by_k) {
        $by_g[$by_k] = isset($_POST[$by_k]) ? 1 : 0;
    }
    $by_tx = function ($k) {
        return (isset($_POST[$k]) && is_string($_POST[$k])) ? trim($_POST[$k]) : '';
    };
    /* 0.9.31: Kabel-Warnung, Mindest-Akku. */
    foreach (array('kabel_soc' => 'L_KABEL_SOC', 'kabel_uhr' => 'L_KABEL_UHR', 'kabel_abfahrt_min' => 'L_KABEL_ABFAHRT_MIN', 'vorklima_min_soc' => 'L_VORKLIMA_MIN_SOC') as $by_k => $by_l) {
        $by_w = by_sammel_wert($by_k, $by_tx($by_k));
        if ($by_w === null) {
            $by_fehler[] = sprintf(by_t('G42.FEHLER_SAMMEL'), by_t('EINST.' . $by_l));
            $by_beanstandet[] = $by_k;
        } else {
            $by_g[$by_k] = $by_w;
        }
    }
    $by_ku = $by_tx('vorklima_kalt_unter');
    $by_hu = $by_tx('vorklima_heiss_ueber');
    if (!preg_match('/^-?[0-9]{1,2}$/', $by_ku) || !preg_match('/^-?[0-9]{1,2}$/', $by_hu)
        || (int) $by_ku < -30 || (int) $by_hu > 45 || (int) $by_ku >= (int) $by_hu) {
        $by_fehler[] = by_t('G42.FEHLER_KALT_HEISS');
        $by_beanstandet[] = 'vorklima_kalt_unter';
        $by_beanstandet[] = 'vorklima_heiss_ueber';
    } else {
        $by_g['vorklima_kalt_unter'] = (int) $by_ku;
        $by_g['vorklima_heiss_ueber'] = (int) $by_hu;
    }
    $by_aq = $by_tx('ankunft_quelle');
    if ($by_aq !== '' && (!preg_match('/^(tag|person):[A-Za-z0-9_-]{1,40}(,(tag|person):[A-Za-z0-9_-]{1,40}){0,3}$/', $by_aq)
            || preg_match('/(^|,)person:(jemand|zaehler)(,|$)/', $by_aq))) {
        $by_fehler[] = by_t('G42.FEHLER_ANKUNFT');
        $by_beanstandet[] = 'ankunft_quelle';
    } else {
        $by_g['ankunft_quelle'] = $by_aq;
    }
    $by_eq = $by_tx('ladeempf_quelle');
    $by_g['ladeempf_quelle'] = ($by_eq === 'haus') ? 'haus' : 'thema';
    // 0.9.49: kein Feld signal_praefix mehr - Meldungen gehen unter haus/meldung/<ordner>; der gespeicherte Wert bleibt
    if ($by_fehler) {
        $by_meldungen[] = sprintf(by_t('EINST.NICHT_GESPEICHERT'), count($by_fehler));
        $by_eingaben_form = 'g42';
    } elseif (by_config_speichern($by_g)) {
        $by_meldungen[] = by_t('EINST.GESPEICHERT');
    } else {
        $by_fehler[] = sprintf(by_t('EINST.FEHLER_SPEICHERN'), $by_p['config']);
    }
    $by_tab = 'tab-settings';
}

/* Gruppe 42 (G8-Zusatz): Testmeldung an SignalBot - ab Werk "aus" (sendet nichts). */
if ($by_post && $by_formular === 'signaltest') {
    list($by_se, $by_ss) = by_signal_test();
    if ($by_se === 'angenommen') {
        $by_meldungen[] = by_e($by_ss);
    } else {
        $by_stoerungen[] = by_e($by_ss);
    }
    $by_tab = 'tab-settings';
}

/* Gruppe 42 (G2/G3): Reiter MQTT - Befehle ueber MQTT, zweiter Haken, HTTP-Endpunkt. Danach die Bruecke
 * starten bzw. anhalten (der Waechter in cron.01min haelt sie danach). */
if ($by_post && $by_formular === 'g42mqtt') {
    $by_g = by_config();
    foreach (array('befehle_mqtt_ein', 'befehle_mqtt_steuern', 'endpunkt_ein') as $by_k) {
        $by_g[$by_k] = isset($_POST[$by_k]) ? 1 : 0;
    }
    if (by_config_speichern($by_g)) {
        $by_meldungen[] = by_t('EINST.GESPEICHERT');
        list($by_brc, $by_bwas, $by_baus) = by_bruecke_schalten($by_g);
        if ($by_brc !== null && (int) $by_brc !== 0) {
            $by_stoerungen[] = sprintf(by_t('BEFEHL.M_SCHALTEN_FEHL'), by_e($by_bwas), by_e(is_array($by_baus)
                ? implode(' ', $by_baus) : (string) $by_baus));
        }
    } else {
        $by_fehler[] = sprintf(by_t('EINST.FEHLER_SPEICHERN'), $by_p['config']);
    }
    $by_tab = 'tab-mqtt';
}

/* ---------------- Dienst starten, anhalten, neu starten ---------------- */
if ($by_post && $by_formular === 'dienst') {
    $by_befehl = isset($_POST['dienst']) ? (string) $_POST['dienst'] : '';
    list($by_ok, $by_text) = by_dienst($by_befehl);
    if ($by_ok) {
        $by_meldungen[] = by_t('EINST.DIENST_' . strtoupper($by_befehl)) . ' '
                        . by_e($by_text);
    } else {
        $by_stoerungen[] = by_e($by_text);
    }
    $by_tab = 'tab-settings';
}

/* ---------------- Neues Token ---------------- */
if ($by_post && $by_formular === 'token' && !isset($_POST['token_neu'])) {
    $by_fehler[] = by_t('ALLG.FEHLER_FORMULAR');
    $by_post = false;
}
if ($by_post && $by_formular === 'token') {
    $by_cfg = by_config();
    $by_cfg['aktionstoken'] = by_token_erzeugen();
    if (by_config_speichern($by_cfg)) {
        $by_meldungen[] = by_t('LOX.TOKEN_NEU');
        by_log('Ein neues Aktionstoken wurde erzeugt. Die bisherigen Adressen im '
             . 'Miniserver sind damit ungueltig.');
    } else {
        $by_fehler[] = sprintf(by_t('EINST.FEHLER_SPEICHERN'), $by_p['config']);
    }
    $by_tab = 'tab-loxone';
}

/* ---------------- Log leeren ---------------- */
if ($by_post && $by_formular === 'log' && !isset($_POST['log_leeren'])) {
    $by_fehler[] = by_t('ALLG.FEHLER_FORMULAR');
    $by_post = false;
}
if ($by_post && $by_formular === 'log') {
    /* U7 (Durchgang 29.09.2026): nur mit Bestaetigungshaken, und gemeldet wird
     * nach dem ERGEBNIS. Bis 0.9.19 hiess es "Das Protokoll wurde geleert."
     * auch dann, wenn nichts geschrieben wurde (gemessen, Oberflaechen-Pruefer
     * L1), und ein Klick genuegte (Regeln/04, loeschender Knopf). */
    if (!isset($_POST['log_bestaetigt'])) {
        $by_stoerungen[] = by_t('LOG.NICHT_BESTAETIGT');
    } else {
        @mkdir(dirname($by_p['log']), 0775, true);
        $by_lzeile = '[' . date('Y-m-d H:i:s') . '] ' . by_t('LOG.GELEERT') . "\n";
        if (@file_put_contents($by_p['log'], $by_lzeile) === strlen($by_lzeile)) {
            // Der Merker der Wiederholungsbremse gehoert mit weg: sonst
            // unterdrueckt sie ausgerechnet die erste Zeile in der leeren Datei.
            @unlink($by_p['log'] . '.wdh');
            $by_meldungen[] = by_t('LOG.GELEERT') . ' ' . by_t('LOG.BLEIBT');
        } else {
            $by_stoerungen[] = sprintf(by_t('LOG.NICHT_GELEERT'), by_e($by_p['log']));
        }
    }
    $by_tab = 'tab-log';
}

/* ---------------- Aktionen des Reiters Test ---------------- */
if ($by_post && $by_formular === 'test') {
    list($by_stand, $by_text) = by_test_aktion(isset($_POST['test'])
        ? (string) $_POST['test'] : '');
    if ($by_stand === 1) {
        $by_meldungen[] = by_e($by_text);
    } elseif ($by_stand === 2) {
        // Rueckgabe 2 heisst "Ergebnis unbekannt" - das ist weder ein Erfolg
        // noch eine Ablehnung, und es wird auch nicht als eines dargestellt.
        $by_meldungen[] = '<b>' . by_e(by_t('TEST.UNBEKANNT')) . '</b> ' . by_e($by_text);
    } else {
        $by_stoerungen[] = by_e($by_text);
    }
    if (strpos($by_text, "\n") !== false) {
        /* Mehrzeiliges gehoert in den Ausgabekasten und nicht in die
         * Meldungszeile - dort wuerde es zu einem Absatz zerlaufen.
         *
         * Entfernt wird aus DER Liste, in die eben geschrieben wurde. Vorher
         * stand hier unbedingt array_pop($by_meldungen), auch wenn der Text
         * als FEHLER abgelegt worden war: dann verschwand die letzte fremde
         * ERFOLGSmeldung aus der Anzeige, und der Fehler stand doppelt da -
         * einmal rot oben, einmal im Kasten. */
        $by_ausgabe = $by_text;
        if ($by_stand === 1 || $by_stand === 2) {
            array_pop($by_meldungen);
        } else {
            array_pop($by_stoerungen);
        }
    }
    $by_tab = 'tab-test';
}
/* ---------------- Testansage (Nr. 36 b, seit 0.9.23) ----------------
 * Spricht den Pruefsatz des Moduls ueber die eingestellte Ausgabeart - unabhaengig
 * von den Anlaessen. Ins Protokoll nur die Kurzform ohne Text und Token. F5 nach dem
 * Knopf spricht nicht erneut: der Block U1 unten leitet um (303). Wie die anderen
 * Aktionsformulare verlangt der Zweig zusaetzlich seinen Marker (ansage_test). */
if ($by_post && $by_formular === 'ansage' && !isset($_POST['ansage_test']) && !isset($_POST['ansage_test_ziel'])) {
    // Welle Mehrfach-Ziele (0.9.29): die Knoepfe "Testansage an Ziel n" tragen den Marker ansage_test_ziel.
    $by_fehler[] = by_t('ALLG.FEHLER_FORMULAR');
    $by_post = false;
}
/* Welle Mehrfach-Ziele (Sprachmodul 1.2.1): die Knoepfe "Testansage an Ziel n" schicken ansage_test_ziel=n - es spricht
 * nur dieses Ziel; der bisherige Knopf spricht an alle Ziele gleichzeitig. Eine unbrauchbare Nummer spricht nichts. */
if ($by_post && $by_formular === 'ansage' && (isset($_POST['ansage_test']) || isset($_POST['ansage_test_ziel']))) {
    $by_tk = by_ansage_k();
    $by_tnur = (isset($_POST['ansage_test_ziel']) && by_mit_zielen()) ? ansage_test_ziel($_POST) : 0;
    if (isset($_POST['ansage_test_ziel']) && $by_tnur === 0) {
        $by_tr = array('stand' => 0, 'kennung' => 'ZIEL_UNBEKANNT|-', 'art' => '-', 'http' => 0, 'zeile' => '', 'zeichen' => 0);
    } elseif ($by_tnur >= 1) {
        $by_tr = ansage_testansage(by_ansage_vor_ort(), $by_tk, $by_tnur);
    } else {
        $by_tr = ansage_testansage(by_ansage_vor_ort(), $by_tk);
    }
    by_log('Testansage' . ($by_tnur >= 1 ? ' an Ziel ' . $by_tnur : '') . ': ' . ansage_kurz($by_tr));
    if ($by_tr['stand'] === 1) {
        $by_meldungen[] = by_e(by_t('TEST.M_ANSAGE_TEST_OK'));
    } elseif ($by_tr['stand'] === -1) {
        $by_meldungen[] = by_e(sprintf(by_t('TEST.M_ANSAGE_TEST_NICHTS'),
                                       ansage_kennung_text($by_tr['kennung'], $by_tk)));
    } else {
        $by_stoerungen[] = by_e(sprintf(by_t('TEST.M_ANSAGE_TEST_FEHL'),
                                        ansage_kennung_text($by_tr['kennung'], $by_tk)));
    }
    $by_tab = 'tab-test';
}
if ($by_post && $by_formular === 'selbsttest') {
    $by_ausgabe = by_selbsttest();
    $by_tab = 'tab-test';
}

/* ---------------- Einstellungen sichern ----------------
 *
 * Ausgegeben wird die VOLLE Konfiguration - samt Aktionstoken. Ohne ihn
 * stuenden nach dem Zurueckspielen alle Felder richtig, und das Plugin
 * kaeme trotzdem nicht an die Anlage; die Datei waere wertlos. Damit
 * traegt sie ein Geheimnis, und der Hinweis am Knopf sagt das.
 *
 * C10 (Durchgang 29.09.2026): dazu Benutzername, Passwort, Steuer-PIN und
 * Land des BYD-Kontos (Hausstandard Hausregeln 9, Regeln/05). Bis 0.9.19
 * fehlten sie, obwohl der Text am Knopf "enthaelt Ihre Zugangsdaten" sagte.
 *
 * U4: dieser und der naechste Handler stehen seit dem Umbau VOR dem Laden -
 * nach dem Zurueckspielen zeigte die Seite bis 0.9.19 den alten Stand. */
if ($by_post && $by_formular === 'sichern' && isset($_POST['by_sichern'])) {
    /* BYD-b2: mit dem lesbaren Kopf (by_sicherung_bauen). Seit 0.9.42 baut ihn das gemeinsame
     * Sicherungsmodul: _hinweis, _plugin, _fassung, _stand - und X-3 (Verbesserungsbau 30.09.2026):
     * bestuende ein gespeicherter Wert das eigene Zurueckspielen nicht, sagt es _warnung, mit den NAMEN,
     * nie den Werten. Geliefert wird trotzdem, vollstaendig. */
    $by_sich = by_sicherung_bauen();
    $by_js = json_encode($by_sich,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($by_js !== false) {
        while (ob_get_level() > 0) { @ob_end_clean(); }
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="byd_einstellungen_'
               . date('Ymd_His') . '.json"');
        echo $by_js;
        exit;
    }
    $by_stoerungen[] = by_t('EINST.SICH_SCHREIBFEHLER');
}

/* ---------------- Einstellungen zurueckspielen ----------------
 *
 * is_uploaded_file() ZUERST: ohne diese Pruefung liesse sich jede Datei des
 * Servers unterschieben. Dann die Groessengrenze - eine Sicherung dieses
 * Plugins ist wenige Kilobyte gross; alles darueber wird gar nicht gelesen. */
if ($by_post && $by_formular === 'zurueck' && isset($_POST['by_zurueck'])) {
    /* 0.9.42: Haken, hochgeladene Datei und Groessengrenze prueft das gemeinsame Sicherungsmodul
     * (sicherung_eingang(), Modul 1.1.0, Entscheidung des Hausherrn 12.11.2026) - in jeder Linie gleich, und
     * vor is_uploaded_file() steht der Haken zurueck_ok: ohne ihn wird nichts gelesen und nichts geaendert. */
    list($by_roh, $by_ein_ab) = sicherung_eingang(by_sicherung_beschreibung(), $_POST, $_FILES, 'by_sicherung');
    if ($by_ein_ab !== null) {
        $by_ein_m = sicherung_meldungen(by_sicherung_beschreibung(), $by_ein_ab);
        foreach ($by_ein_m['fehler'] as $by_ein_x) { $by_fehler[] = $by_ein_x; }
    } else {
        /* 0.9.42: das gemeinsame Sicherungsmodul (sicherung_zurueckspielen()) liest, prueft, verwirft
         * Unbekanntes mit Namen (oben und in den Bloecken tts und ansage_regeln - bis 0.9.41 wies ein
         * unbekannter Name die ganze Datei ab), laesst einen leeren Wert den bisherigen stehen und aendert
         * bei einer Beanstandung GAR NICHTS (alle Beanstandungen, nicht nur die erste). Eine Datei mit
         * fremdem Kennzeichen _plugin oder ohne Kopf wird als Ganzes abgewiesen. Die Schritte dieser Linie
         * davor und danach stehen in den Rueckrufen: by_sicherung_vorbereiten() (Sprachausgabe,
         * Zugangsdaten), Speichern samt Zweitschrift (by_config_speichern()), by_sicherung_nachziehen()
         * (Zugangsdaten, Abodatei, Dienst). */
        $by_b = by_sicherung_beschreibung();
        $by_zug = array();
        $by_spaet = array();
        $by_b['vorbereiten'] = function ($neu, $jetzt, $r) use (&$by_zug, &$by_spaet) {
            return by_sicherung_vorbereiten($neu, $jetzt, $r, $by_zug, $by_spaet);
        };
        $by_b['speichern'] = function ($neu) { return by_config_speichern($neu); };
        $by_b['zweitschrift'] = function () { $p = by_paths(); return array($p['config'], $p['sicherung']); };
        $by_b['nachziehen'] = function ($neu, $jetzt, $r) use (&$by_zug, &$by_spaet, &$by_fehler, &$by_stoerungen) {
            return by_sicherung_nachziehen($neu, $r, $by_zug, $by_spaet, $by_fehler, $by_stoerungen);
        };
        $by_b['log'] = function ($z) { by_log($z, 'INFO', 0); };
        $by_r = sicherung_zurueckspielen($by_b, $by_roh);
        $by_m = sicherung_meldungen($by_b, $by_r);
        foreach ($by_m['fehler'] as $by_x) { $by_fehler[] = $by_x; }
        foreach ($by_m['hinweise'] as $by_x) { $by_meldungen[] = $by_x; }
    }
    $by_tab = 'tab-settings';
}

if ($by_post && $by_formular === 'schaubild') {
    list($by_sb_ok, $by_sb_satz) = schaubild_absenden($by_sb, $_POST);
    if ($by_sb_ok) { $by_meldungen[] = by_e($by_sb_satz); } else { $by_stoerungen[] = by_e($by_sb_satz); }
    $by_tab = 'tab-schaubild';
}

/* ---------------- U1: nach jedem POST umleiten ----------------
 * Regeln/04 (Klasse 4): jeder POST-Handler endet mit 303, das Ergebnis reist
 * als Einmalmeldung. Bis 0.9.19 renderten alle Zweige direkt (HTTP 200,
 * gemessen F4-F7) - F5 im Browser wiederholte Speichern, Dienstbefehle,
 * Zurueckspielen und die Schaltbefehle des Reiters Test. Die Downloads
 * (Vorlagen, Sicherung) liefern vorher selbst und enden mit exit. */
if ($by_post_roh && !($by_post && $by_formular === 'sichern' && isset($_POST['by_sichern']))) {
    if (by_einmal_schreiben(array('meldungen' => $by_meldungen, 'fehler' => $by_fehler,
            'stoerungen' => $by_stoerungen, 'ausgabe' => $by_ausgabe,
            'eingaben' => by_eingaben_sammeln($by_eingaben_form, $by_beanstandet)))) {
        header('Location: index.php?form=' . rawurlencode(substr($by_tab, 4)), true, 303);
        exit;
    }
}

/* ---------------- Laden ----------------
 * U5 (Durchgang 29.09.2026): erst das Token, dann die Konfiguration, dann das
 * Merkmal. Bis 0.9.19 kam das Merkmal aus der Konfiguration VOR dem Anlegen
 * des Tokens - beim ersten Aufruf trugen alle 15 Formulare ein leeres
 * Merkmal, und das erste Speichern wurde abgewiesen (gemessen F1/F2). */
$by_token = by_token();
$by_cfg = by_config();
$by_ftoken = by_formtoken($by_cfg);
$by_zg = by_zugang();
$by_fahrzeuge = by_fahrzeuge();
$by_zustand = by_zustand();
$by_alter = by_alter();
$by_pid = by_dienst_pid();
$by_mqtt = by_mqtt_zustand();
$by_libv = by_bibliothek_fassung();
$by_host = by_host();
/* EINE Quelle fuer den Pfad des Endpunkts. Er stand zweimal im Quelltext -
 * hier mit Host davor und weiter unten in der Befehlstabelle noch einmal von
 * Hand zusammengesetzt. Zwei Stellen, die dieselbe Adresse bilden, laufen beim
 * naechsten Umbau auseinander, und der Anwender uebertraegt dann eine Adresse
 * in den Miniserver, die es nicht gibt. */
$by_pfad = '/plugins/' . $by_p['plugin'] . '/index.php';
$by_basis = 'http://' . $by_host . $by_pfad;
$by_logzeilen = is_file($by_p['log']) ? by_log_ende($by_p['log'], 400) : array();
$by_pruefungen = by_pruefungen();
$by_bilanz = by_pruefbilanz($by_pruefungen);

$by_rahmen = class_exists('LBWeb', false);

if ($by_rahmen) {
    require_once __DIR__ . '/fassung.php';   // Fassung im Titel: gemeinsames Stueck fassung.php (21.11.2026)
    LBWeb::lbheader(plugin_kopftitel('BYD Autos', __DIR__), 'https://wiki.loxberry.de/', 'help.html');
}
/* U5: die Seite wird gepuffert, damit die Pruefzeile "Traegt jedes Formular
 * ein Merkmal mit Wert?" am GERENDERTEN HTML zaehlen kann; by_merkmal_einsetzen()
 * setzt sie und die Bilanz am Ende ein. */
ob_start();

?>
<style>
/* Hausstandard, wortgetreu aus VORLAGE_hausstandard.css.html uebernommen.
   Nicht neu erfinden: der Knopf-Fehler vom 30.07.2026 steckte in sieben
   Plugins gleichzeitig, weil jedes seine eigene Kopie hatte. */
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
    overflow: auto; margin: 8px 0; white-space: pre-wrap; }
.sm-knopfreihe { display: flex; flex-wrap: wrap; gap: 10px; margin: 10px 0 4px; align-items: stretch; }
.sm-knopfreihe form { margin: 0; display: flex; flex-wrap: wrap; gap: 10px; max-width: 100%; }
.sm-knopfreihe form > label, .sm-knopfreihe form > input { align-self: center; }
@media (max-width: 640px) {
    .sm-wrap .sm-knopfreihe .sm-btn, .sm-wrap a.sm-btn, .sm-wrap button.sm-btn { min-width: 0; max-width: 100%; box-sizing: border-box; white-space: normal; flex-shrink: 1; }
    .sm-wrap select[data-role], .sm-wrap textarea[data-role], .sm-wrap input[data-role] { max-width: 100%; box-sizing: border-box; }
    .sm-wrap label { white-space: normal; }
    .sm-wrap code, .sm-wrap .sm-mono { overflow-wrap: anywhere; }
}
.sm-wrap .sm-knopfreihe .sm-btn, .sm-wrap a.sm-btn, .sm-wrap button.sm-btn {
    flex: 0 0 auto; min-width: 250px; text-align: center; display: inline-flex;
    align-items: center; justify-content: center; line-height: 1.25;
    padding: 10px 14px !important; border-radius: 6px !important;
    color: #fff !important; text-decoration: none !important; font-size: 0.92em;
    border: 0 !important; cursor: pointer; font-weight: 600 !important;
    text-shadow: none !important; box-shadow: none !important;
    opacity: 1 !important; margin: 0 !important; width: auto !important; }
.sm-kacheln { display: flex; flex-wrap: wrap; gap: 10px; margin: 10px 0; }
.sm-kachel { border: 1px solid #ddd; border-radius: 10px; padding: 10px 14px; min-width: 130px; }
.sm-kachel b { display: block; font-size: 1.35em; color: #33691e; }
.sm-legende { display: flex; flex-wrap: wrap; gap: 14px; margin: 10px 0 2px; font-size: 0.86em; color: #555; }
.sm-legende span { display: inline-flex; align-items: center; gap: 6px; }
.sm-punkt { width: 13px; height: 13px; border-radius: 3px; display: inline-block; }
.sm-wrap .sm-btn.sm-b-lesen   { background: #6dac20 !important; }
.sm-wrap .sm-btn.sm-b-technik { background: #546e7a !important; }
.sm-wrap .sm-btn.sm-b-aktion  { background: #e0620d !important; }
.sm-wrap .sm-btn.sm-b-lesen:hover,   .sm-wrap .sm-btn.sm-b-lesen:focus   { background: #5c9219 !important; color: #fff !important; }
.sm-wrap .sm-btn.sm-b-technik:hover, .sm-wrap .sm-btn.sm-b-technik:focus { background: #435962 !important; color: #fff !important; }
.sm-wrap .sm-btn.sm-b-aktion:hover,  .sm-wrap .sm-btn.sm-b-aktion:focus  { background: #b84f0a !important; color: #fff !important; }
.sm-punkt.sm-b-lesen   { background: #6dac20; }
.sm-punkt.sm-b-technik { background: #546e7a; }
.sm-punkt.sm-b-aktion  { background: #e0620d; }
.sm-seite { display: none; padding-top: 4px; }
.sm-seite.sm-active { display: block; }
.sm-hinweis { border: 1px solid #cfe3b0; background: #f2f8ea; border-radius: 6px;
    padding: 10px 12px; margin: 12px 0; font-size: 0.9em; }
.sm-warnung { border: 1px solid #f0c9a0; background: #fdf4ec; border-radius: 6px;
    padding: 10px 12px; margin: 12px 0; font-size: 0.9em; }
.sm-fehler { border: 1px solid #ef9a9a; background: #ffebee; border-radius: 6px;
    padding: 10px 12px; margin: 12px 0; font-size: 0.9em; }
.sm-an  { color: #1a7f1a; font-weight: 700; }
.sm-aus { color: #b00000; font-weight: 700; }
.sm-log { background: #1e1e1e; color: #d4d4d4; font-family: Consolas, "Courier New", monospace;
    font-size: 0.82em; padding: 12px; border-radius: 8px; max-height: 480px; overflow: auto;
    white-space: pre-wrap; }
/* Rollbehaelter fuer breite Tabellen. Ohne ihn steht die letzte Spalte auf
   einem schmalen Bildschirm AUSSERHALB und ist nicht erreichbar, nicht bloss
   unbequem: .sm-tbl hat width:100%, und .sm-wrap hat max-width ohne Ueberlauf.
   Jede Tabelle mit mehr als sechs Spalten oder mit Eingabefeldern kommt
   hinein. */
.sm-breit { overflow-x: auto; -webkit-overflow-scrolling: touch; margin: 10px 0; }
.sm-breit .sm-tbl { margin: 0; min-width: 760px; }
/* Ein Auswahlfeld muss man als Auswahlfeld erkennen. Die Rahmen-CSS des
   LoxBerry setzt appearance:none, und damit verschwindet der Pfeil, den sonst
   der Browser zeichnet - das Feld sieht aus wie ein Textfeld, und wer nicht
   hineinklickt, erfaehrt nie, dass etwas dahintersteht. Der Pfeil wird deshalb
   selbst gezeichnet. Die Raute in der SVG-Adresse steht als %23: eine rohe
   Raute beendet den CSS-Wert. */
.sm-wrap select {
    appearance: none; -webkit-appearance: none; -moz-appearance: none;
    background-image: url("data:image/svg+xml;charset=UTF-8,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='9' viewBox='0 0 14 9'%3E%3Cpath d='M1 1l6 6 6-6' fill='none' stroke='%234f7d17' stroke-width='2'/%3E%3C/svg%3E");
    background-repeat: no-repeat; background-position: right 10px center;
    padding-right: 32px; cursor: pointer; }
.sm-tbl select { padding-right: 28px; background-position: right 7px center; }
/* sm-auswahl ist das Merkmal im Quelltext, an dem sich pruefen laesst, dass
   ein Auswahlfeld als solches gebaut wurde - ob es auf dem Bildschirm auch so
   AUSSIEHT, sieht kein Werkzeug dieser Kette.
   Die Klasse traegt dabei eine eigene Aufgabe und ist keine leere Marke: ein
   <select data-role="none"> bekommt von jQuery Mobile KEINEN Behaelter, und
   die Breitenbegrenzung der Hausvorlage greift nur am Behaelter
   (.sm-feld .ui-select). Ohne diese Zeile laeuft das Feld ueber die ganze
   Breite des Kastens. */
.sm-wrap .sm-auswahl { max-width: 520px; }
/* Ergaenzung (Verbesserungsbau 30.09.2026, X-2), nicht aus der Vorlage: das
   nach einer Beanstandung rot umrandete Feld. */
.sm-wrap input.sm-beanstandet, .sm-wrap select.sm-beanstandet {
    border: 2px solid #c62828 !important; background-color: #fff5f5; }
/* Welle Bild 17 (0.9.26): vier Seiten aus dem Musterprojekt in Schritt 8 - Bild, Ueberschrift, Schritte und
   Hinweise je Seite (wie Weissware 0.9.42). */
.sm-bild { margin: 12px 0; }
.sm-bild img { max-width: 100%; height: auto; border: 1px solid #ccc; border-radius: 4px; background: #fff; }
.sm-bild figcaption { font-size: .9em; color: #555; margin-top: 4px; }
.sm-wrap h4.sm-h4 { color: #4f7d17; font-size: 0.98em; font-weight: 700; margin: 22px 0 4px;
    padding-top: 10px; border-top: 1px solid #e0e0e0; }
.sm-schritte { margin: 6px 0 0 18px; padding: 0; }
.sm-schritte li { margin: 3px 0; }
</style>
<div class="sm-wrap">

<?php foreach ($by_meldungen as $by_m) { ?>
<div class="sm-hinweis"><?= $by_m ?></div>
<?php } ?>
<?php if ($by_fehler) { ?>
<div class="sm-fehler"><b><?= by_e(by_t('ALLG.BEANSTANDUNG')) ?></b>
<ul style="margin:6px 0 0 18px;padding:0;">
<?php foreach ($by_fehler as $by_f) { ?><li><?= $by_f ?></li><?php } ?>
</ul></div>
<?php } ?>
<?php if ($by_stoerungen) { ?>
<div class="sm-fehler"><b><?= by_e(by_t('ALLG.VORGANG_GESCHEITERT')) ?></b>
<ul style="margin:6px 0 0 18px;padding:0;">
<?php foreach ($by_stoerungen as $by_f) { ?><li><?= $by_f ?></li><?php } ?>
</ul></div>
<?php } ?>
<?php $by_asperre = by_anmeldesperre(); if ($by_asperre['gesperrt']) { ?>
<div class="sm-fehler"><?= sprintf(by_e(by_t('ALLG.ANMELDESPERRE')), (int) $by_asperre['anzahl']) ?></div>
<?php } ?>

<!-- ================= Statuskacheln ================= -->
<div class="sm-kacheln">
  <div class="sm-kachel"><?= by_e(by_t('ALLG.DIENST')) ?>
    <b class="<?= $by_pid ? 'sm-an' : 'sm-aus' ?>"><?= $by_pid ? by_e(by_t('ALLG.LAEUFT')) : by_e(by_t('ALLG.GESTOPPT')) ?></b>
    <span class="sm-hilfe"><?= $by_pid ? 'PID ' . (int) $by_pid : by_e(by_t('ALLG.KEINE_PID')) ?></span>
  </div>
  <div class="sm-kachel"><?= by_e(by_t('ALLG.LETZTER_ABRUF')) ?>
    <b><?= $by_alter < 0 ? '&ndash;' : (int) $by_alter . ' s' ?></b>
    <span class="sm-hilfe"><?= $by_alter < 0 ? by_e(by_t('ALLG.NIE')) : by_e(date('d.m.Y H:i:s', time() - $by_alter)) ?></span>
  </div>
  <div class="sm-kachel"><?= by_e(by_t('ALLG.FAHRZEUGE')) ?>
    <b><?= count($by_fahrzeuge) ?></b>
    <span class="sm-hilfe"><?= $by_libv !== '' ? 'pybyd ' . by_e($by_libv) : by_e(by_t('ALLG.LIB_FEHLT')) ?></span>
  </div>
  <?php /* Gruppe 42 (E12): Kopf-Kachel MQTT in Hausform - gross mqtt_ein, klein Autostart und Gateway-Fassung. */ ?>
  <div class="sm-kachel">MQTT
    <b class="<?= !empty($by_cfg['mqtt_ein']) ? 'sm-an' : 'sm-aus' ?>"><?= by_e(by_t(!empty($by_cfg['mqtt_ein']) ? 'ALLG.EIN' : 'ALLG.AUS')) ?></b>
    <span class="sm-hilfe"><?= by_e(sprintf(by_t('ALLG.KACHEL_MQTT_HILFE'),
        !$by_mqtt['gefunden'] ? by_t('ALLG.NICHT_FESTSTELLBAR') : by_t($by_mqtt['autostart'] ? 'ALLG.EIN' : 'ALLG.AUS'),
        !empty($by_mqtt['fassung']) ? 'V' . (int) $by_mqtt['fassung'] : by_t('ALLG.NICHT_FESTSTELLBAR'))) ?></span>
  </div>
  <div class="sm-kachel"><?= by_e(by_t('ALLG.SELBSTPRUEFUNG')) ?>
    <b class="@@BY_BILANZ_KLASSE@@">@@BY_BILANZ_KACHEL@@</b>
    <span class="sm-hilfe">@@BY_BILANZ_HINWEISE@@</span>
  </div>
</div>

<?php if (!empty($by_zustand['fehler'])) { ?>
<div class="sm-warnung"><b><?= by_e(by_t('ALLG.LETZTE_STOERUNG')) ?></b> <?= by_e($by_zustand['fehler']) ?></div>
<?php } ?>

<?php foreach ($by_fahrzeuge as $by_nr => $by_fz) { ?>
<div class="sm-hinweis">
<b><?= by_e(trim(($by_fz['marke'] !== '' ? $by_fz['marke'] . ' ' : '') . $by_fz['modell'])) !== ''
    ? by_e(trim($by_fz['marke'] . ' ' . $by_fz['modell'])) : by_e(by_t('ALLG.OHNE_NAMEN')) ?></b>
(<?= by_e(by_t('ALLG.FAHRZEUG')) ?> <?= by_e($by_nr) ?><?= !empty($by_fz['kennzeichen']) ? ', ' . by_e($by_fz['kennzeichen']) : '' ?>)
&middot; <?= by_e(by_t('ALLG.SOC')) ?> <b><?= !isset($by_fz['SOC']) || $by_fz['SOC'] === null ? '&ndash;' : by_e($by_fz['SOC']) . ' %' ?></b>
&middot; <?= by_e(by_t('ALLG.REICHWEITE')) ?> <?= !isset($by_fz['REICHW']) || $by_fz['REICHW'] === null ? '&ndash;' : by_e($by_fz['REICHW']) . ' km' ?>&#32;
&middot; <?= by_e(by_t('ALLG.KM')) ?> <?= !isset($by_fz['KM']) || $by_fz['KM'] === null ? '&ndash;' : by_e($by_fz['KM']) . ' km' ?>
<div style="margin-top:8px;"><?= by_soc_svg(by_verlauf_lesen((int) $by_nr)) ?></div>
<div class="sm-hilfe"><?= by_t('ALLG.VERLAUF_HINWEIS') ?></div>
<?php if (!empty($by_fz['offen']) && is_array($by_fz['offen'])) { ?>
<div class="sm-hilfe"><b><?= by_e(by_t('ALLG.OHNE_TREFFER')) ?></b>
<span class="sm-mono"><?= by_e(implode(', ', $by_fz['offen'])) ?></span><br>
<?= by_t('ALLG.OHNE_TREFFER_HINWEIS') ?>
</div>
<?php } ?>
<?php if (!empty($by_fz['ausfaelle']) && is_array($by_fz['ausfaelle'])) { ?>
<div class="sm-hilfe"><b><?= by_e(by_t('ALLG.AUSFAELLE')) ?></b>
<?php foreach ($by_fz['ausfaelle'] as $by_a) { ?><br><?= by_e($by_a) ?><?php } ?>
</div>
<?php } ?>
</div>
<?php } ?>

<!-- Reiterleiste: echte Links, ein Skript faengt den Klick ab. So bleibt jeder
     Reiter verlinkbar, Eingaben in anderen Reitern gehen nicht verloren, und
     die Zuruecktaste tut das Erwartete.

     WELCHER REITER OFFEN IST, ENTSCHEIDET DER SERVER. Die Klasse sm-active
     steht schon im ausgelieferten HTML - an der Leiste UND am Bereich. Ohne
     das ist die Seite ohne JavaScript vollstaendig leer, denn .sm-seite steht
     auf display:none.

     Ausgeschrieben, nicht in einer Schleife erzeugt: das Pruefwerkzeug sucht
     die Reiter woertlich. Die Uebereinstimmung mit der Liste und den Bereichen
     misst der Reiter Test nach. -->
<div class="sm-tabs">
	<a class="sm-tab<?= $by_tab === 'tab-settings' ? ' sm-active' : '' ?>" data-ziel="tab-settings" href="index.php?form=settings"><?= by_e(by_t('REITER.EINSTELLUNGEN')) ?></a>
	<a class="sm-tab<?= $by_tab === 'tab-schaubild' ? ' sm-active' : '' ?>" data-ziel="tab-schaubild" href="index.php?form=schaubild"><?= by_e(by_t('SCHAUBILD.REITER')) ?></a>
	<a class="sm-tab<?= $by_tab === 'tab-mqtt' ? ' sm-active' : '' ?>" data-ziel="tab-mqtt" href="index.php?form=mqtt">MQTT</a>
	<a class="sm-tab<?= $by_tab === 'tab-loxone' ? ' sm-active' : '' ?>" data-ziel="tab-loxone" href="index.php?form=loxone"><?= by_e(by_t('REITER.LOXONE')) ?></a>
	<a class="sm-tab<?= $by_tab === 'tab-ladungen' ? ' sm-active' : '' ?>" data-ziel="tab-ladungen" href="index.php?form=ladungen"><?= by_e(by_t('REITER.LADUNGEN')) ?></a>
	<a class="sm-tab<?= $by_tab === 'tab-test' ? ' sm-active' : '' ?>" data-ziel="tab-test" href="index.php?form=test"><?= by_e(by_t('REITER.TEST')) ?></a>
	<a class="sm-tab<?= $by_tab === 'tab-log' ? ' sm-active' : '' ?>" data-ziel="tab-log" href="index.php?form=log"><?= by_e(by_t('REITER.LOG')) ?></a>
</div>

<!-- ================= Reiter: Einstellungen ================= -->
<div class="sm-seite<?= $by_tab === 'tab-settings' ? ' sm-active' : '' ?>" id="tab-settings">
<div class="sm-hinweis"><?= by_t('EINST.WAS_IST_DAS') ?></div>

<div class="sm-warnung"><?= by_t('EINST.UNGEPRUEFT') ?></div>

<!-- EINE gesammelte Legende fuer den ganzen Reiter - so verlangt es
     REGELN_2, Abschnitt "Farblegende der Knoepfe": nicht je Knopfreihe
     eine eigene, weil dieselbe Zeile mehrfach untereinander mehr Unruhe
     stiftet als Nutzen. Bis 0.9.5 standen hier VIER Legenden.
     Genannt werden genau die zwei Farben, die in diesem Reiter
     vorkommen; grau kommt nicht vor und bleibt deshalb weg. -->
<div class="sm-legende">
<span><i class="sm-punkt sm-b-lesen"></i> <?= by_t('LEGENDE.LESEN') ?></span>
<span><i class="sm-punkt sm-b-aktion"></i> <?= by_t('LEGENDE.AKTION') ?></span>
</div>

<h2><?= by_e(by_t('EINST.H_DIENST')) ?></h2>
<p class="sm-hilfe"><?= by_t('EINST.DIENST_ERKLAERUNG') ?></p>
<!-- Die Knopfklassen stehen AUSGESCHRIEBEN, nicht aus einer Schleife
     zusammengesetzt. Eine Klasse, die zur Laufzeit entsteht, kann kein
     Pruefwerkzeug sehen: hausstandard_pruefen.py fand daraufhin keinen gruenen
     Knopf und meldete die Legende als falsch - ein Befund, der keiner war, und
     ein blinder Fleck an der Stelle, an der die Farbe die Wirkung ankuendigt.
     Der erste Entwurf dieser Reihe hatte genau das. -->
<div class="sm-knopfreihe">
  <form action="index.php" method="post">
    <input data-role="none" type="hidden" name="formular" value="dienst">
    <input data-role="none" type="hidden" name="formtoken" value="<?= by_e($by_ftoken) ?>">
    <input data-role="none" type="hidden" name="activetab" value="tab-settings">
    <!-- GRUEN, und das ist so richtig. REGELN_2, Abschnitt "Farblegende der
         Knoepfe": gruen heisst "liest nur / STARTET", und die Trennlinie
         zwischen Gruen und Orange ist nicht "hat eine Wirkung", sondern
         "kann den Betrieb stoeren". Ein Dienststart ist umkehrbar und
         harmlos; Anhalten und Neustarten greifen in den laufenden
         Betrieb ein und sind orange. -->
    <button data-role="none" class="sm-btn sm-b-lesen" type="submit" name="dienst" value="start"><?= by_e(by_t('EINST.K_START')) ?></button>
  </form>
  <form action="index.php" method="post">
    <input data-role="none" type="hidden" name="formular" value="dienst">
    <input data-role="none" type="hidden" name="formtoken" value="<?= by_e($by_ftoken) ?>">
    <input data-role="none" type="hidden" name="activetab" value="tab-settings">
    <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="dienst" value="restart"><?= by_e(by_t('EINST.K_RESTART')) ?></button>
  </form>
  <form action="index.php" method="post">
    <input data-role="none" type="hidden" name="formular" value="dienst">
    <input data-role="none" type="hidden" name="formtoken" value="<?= by_e($by_ftoken) ?>">
    <input data-role="none" type="hidden" name="activetab" value="tab-settings">
    <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="dienst" value="stop"><?= by_e(by_t('EINST.K_STOP')) ?></button>
  </form>
</div>

<form action="index.php" method="post" autocomplete="off">
<input data-role="none" type="hidden" name="formular" value="einstellungen">
<input data-role="none" type="hidden" name="formtoken" value="<?= by_e($by_ftoken) ?>">
<input data-role="none" type="hidden" name="activetab" value="tab-settings">

<h2><?= by_e(by_t('EINST.H_KONTO')) ?></h2>
<div class="sm-warnung"><?= by_t('EINST.KONTO_ERKLAERUNG') ?></div>
<div class="sm-feld">
  <label for="benutzer"><?= by_e(by_t('EINST.L_BENUTZER')) ?></label>
  <input data-role="none" type="text" id="benutzer" name="benutzer" value="<?= by_e(by_eingabe('einstellungen', 'benutzer', $by_zg['benutzer'])) ?>"<?= by_markierung('benutzer') ?>>
  <div class="sm-hilfe"><?= by_t('EINST.H_BENUTZER') ?></div>
</div>
<div class="sm-feld">
  <label for="passwort"><?= by_e(by_t('EINST.L_PASSWORT')) ?></label>
  <input data-role="none" type="password" id="passwort" name="passwort" value="" placeholder="<?= $by_zg['laenge'] > 0 ? by_e(sprintf(by_t('EINST.PW_GESETZT'), $by_zg['laenge'])) : by_e(by_t('EINST.PW_LEER')) ?>"<?= by_markierung('passwort') ?>>
  <div class="sm-hilfe"><?= by_t('EINST.H_PASSWORT') ?></div>
</div>
<div class="sm-feld">
  <label for="pin"><?= by_e(by_t('EINST.L_PIN')) ?></label>
  <input data-role="none" type="password" id="pin" name="pin" value="" maxlength="8" placeholder="<?= $by_zg['pin_laenge'] > 0 ? by_e(by_t('EINST.PIN_GESETZT')) : by_e(by_t('EINST.PIN_LEER')) ?>"<?= by_markierung('pin') ?>>
  <div class="sm-hilfe"><?= by_t('EINST.H_PIN') ?></div>
</div>
<div class="sm-feld">
  <label for="land"><?= by_e(by_t('EINST.L_LAND')) ?></label>
  <input data-role="none" type="text" id="land" name="land" value="<?= by_e(by_eingabe('einstellungen', 'land', $by_zg['land'])) ?>"<?= by_markierung('land') ?> maxlength="2" placeholder="DE">
  <div class="sm-hilfe"><?= by_t('EINST.H_LAND') ?></div>
</div>
<?php if ($by_zg['benutzer'] !== '' || $by_zg['laenge'] > 0 || $by_zg['pin_laenge'] > 0) { ?>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="zugang_loeschen" value="1">
    <?= by_e(by_t('EINST.L_ZUGANG_LOESCHEN')) ?>
  </label>
  <div class="sm-hilfe"><?= by_t('EINST.H_ZUGANG_LOESCHEN') ?></div>
</div>
<?php } ?>

<h2><?= by_e(by_t('EINST.H_TAKT')) ?></h2>
<div class="sm-warnung"><?= by_t('EINST.TAKT_WARNUNG') ?></div>
<div class="sm-feld">
  <label for="intervall"><?= by_e(by_t('EINST.L_INTERVALL')) ?></label>
  <input data-role="none" type="number" id="intervall" name="intervall" value="<?= by_e(by_eingabe('einstellungen', 'intervall', (int) $by_cfg['intervall'])) ?>"<?= by_markierung('intervall') ?> min="120" max="3600">
  <div class="sm-hilfe"><?= by_t('EINST.H_INTERVALL') ?></div>
</div>
<div class="sm-feld">
  <label for="verlauf_tage"><?= by_e(by_t('EINST.L_VERLAUF_TAGE')) ?></label>
  <input data-role="none" type="number" id="verlauf_tage" name="verlauf_tage" value="<?= by_e(by_eingabe('einstellungen', 'verlauf_tage', (int) $by_cfg['verlauf_tage'])) ?>"<?= by_markierung('verlauf_tage') ?> min="1" max="90">
  <div class="sm-hilfe"><?= by_t('EINST.H_VERLAUF_TAGE') ?></div>
</div>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="gps_ein" value="1" <?= by_eingabe_an('einstellungen', 'gps_ein', !empty($by_cfg['gps_ein'])) ? 'checked' : '' ?>>
    <?= by_e(by_t('EINST.L_GPS_EIN')) ?>
  </label>
  <div class="sm-hilfe"><?= by_t('EINST.H_GPS_EIN') ?></div>
</div>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="mqtt_bibliothek" value="1" <?= by_eingabe_an('einstellungen', 'mqtt_bibliothek', !empty($by_cfg['mqtt_bibliothek'])) ? 'checked' : '' ?>>
    <?= by_e(by_t('EINST.L_MQTT_BIBLIOTHEK')) ?>
  </label>
  <div class="sm-hilfe"><?= by_t('EINST.H_MQTT_BIBLIOTHEK') ?></div>
</div>
<?php /* 0.9.48 (Issue #2): beim Update die neueste pybyd holen - ab Werk aus. */ ?>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="pybyd_neueste" value="1" <?= by_eingabe_an('einstellungen', 'pybyd_neueste', !empty($by_cfg['pybyd_neueste'])) ? 'checked' : '' ?>>
    <?= by_e(by_t('EINST.L_PYBYD_NEUESTE')) ?>
  </label>
  <div class="sm-hilfe"><?= by_t('EINST.H_PYBYD_NEUESTE') ?></div>
</div>

<h2><?= by_e(by_t('EINST.H_STEUERUNG')) ?></h2>
<div class="sm-warnung"><?= by_t('EINST.STEUERUNG_ERKLAERUNG') ?></div>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="steuerung_ein" value="1" <?= by_eingabe_an('einstellungen', 'steuerung_ein', !empty($by_cfg['steuerung_ein'])) ? 'checked' : '' ?>>
    <?= by_e(by_t('EINST.L_STEUERUNG_EIN')) ?>
  </label>
</div>
<?php /* Welle Bild 17 (0.9.26, Hausherr 17.10.2026): der ZWEITE Haken (Form wie AudiConnect gefahr_ein). */ ?>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="gefahr_ein" value="1" <?= by_eingabe_an('einstellungen', 'gefahr_ein', !empty($by_cfg['gefahr_ein'])) ? 'checked' : '' ?>>
    <?= by_e(by_t('EINST.L_GEFAHR_EIN')) ?>
  </label>
  <div class="sm-hilfe"><?= by_t('EINST.H_GEFAHR_EIN') ?></div>
</div>
<div class="sm-feld">
  <label for="temp_min"><?= by_e(by_t('EINST.L_TEMP_MIN')) ?></label>
  <input data-role="none" type="number" id="temp_min" name="temp_min" value="<?= by_e(by_eingabe('einstellungen', 'temp_min', (int) $by_cfg['temp_min'])) ?>"<?= by_markierung('temp_min') ?> min="10" max="32">
</div>
<div class="sm-feld">
  <label for="temp_max"><?= by_e(by_t('EINST.L_TEMP_MAX')) ?></label>
  <input data-role="none" type="number" id="temp_max" name="temp_max" value="<?= by_e(by_eingabe('einstellungen', 'temp_max', (int) $by_cfg['temp_max'])) ?>"<?= by_markierung('temp_max') ?> min="10" max="32">
  <div class="sm-hilfe"><?= by_t('EINST.H_TEMP') ?></div>
</div>
<div class="sm-feld">
  <label for="wartezeit"><?= by_e(by_t('EINST.L_WARTEZEIT')) ?></label>
  <input data-role="none" type="number" id="wartezeit" name="wartezeit" value="<?= by_e(by_eingabe('einstellungen', 'wartezeit', (int) $by_cfg['wartezeit'])) ?>"<?= by_markierung('wartezeit') ?> min="0" max="30">
  <div class="sm-hilfe"><?= by_t('EINST.H_WARTEZEIT') ?></div>
</div>

<h2><?= by_e(by_t('EINST.H_ABFAHRT')) ?></h2>
<div class="sm-warnung"><?= by_t('EINST.ABFAHRT_ERKLAERUNG') ?></div>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="abfahrt_ein" value="1" <?= by_eingabe_an('einstellungen', 'abfahrt_ein', !empty($by_cfg['abfahrt_ein'])) ? 'checked' : '' ?>>
    <?= by_e(by_t('EINST.L_ABFAHRT_EIN')) ?>
  </label>
</div>
<div class="sm-feld">
  <label for="abfahrt_praefix"><?= by_e(by_t('EINST.L_ABFAHRT_PRAEFIX')) ?></label>
  <input data-role="none" type="text" id="abfahrt_praefix" name="abfahrt_praefix" value="<?= by_e(by_eingabe('einstellungen', 'abfahrt_praefix', $by_cfg['abfahrt_praefix'])) ?>"<?= by_markierung('abfahrt_praefix') ?> placeholder="abfahrt">
  <div class="sm-hilfe"><?= by_t('EINST.H_ABFAHRT_PRAEFIX') ?></div>
</div>
<div class="sm-feld">
  <label for="abfahrt_vorlauf"><?= by_e(by_t('EINST.L_ABFAHRT_VORLAUF')) ?></label>
  <input data-role="none" type="number" id="abfahrt_vorlauf" name="abfahrt_vorlauf" value="<?= by_e(by_eingabe('einstellungen', 'abfahrt_vorlauf', (int) $by_cfg['abfahrt_vorlauf'])) ?>"<?= by_markierung('abfahrt_vorlauf') ?> min="1" max="120">
  <div class="sm-hilfe"><?= by_t('EINST.H_ABFAHRT_VORLAUF') ?></div>
</div>
<div class="sm-feld">
  <label for="abfahrt_temp"><?= by_e(by_t('EINST.L_ABFAHRT_TEMP')) ?></label>
  <input data-role="none" type="number" id="abfahrt_temp" name="abfahrt_temp" value="<?= by_e(by_eingabe('einstellungen', 'abfahrt_temp', (int) $by_cfg['abfahrt_temp'])) ?>"<?= by_markierung('abfahrt_temp') ?> min="10" max="32">
</div>
<div class="sm-feld">
  <label for="abfahrt_fahrzeug"><?= by_e(by_t('EINST.L_ABFAHRT_FAHRZEUG')) ?></label>
  <input data-role="none" type="number" id="abfahrt_fahrzeug" name="abfahrt_fahrzeug" value="<?= by_e(by_eingabe('einstellungen', 'abfahrt_fahrzeug', (int) $by_cfg['abfahrt_fahrzeug'])) ?>"<?= by_markierung('abfahrt_fahrzeug') ?> min="1" max="99">
  <div class="sm-hilfe"><?= by_t('EINST.H_ABFAHRT_FAHRZEUG') ?></div>
</div>
<div class="sm-feld">
  <label for="abfahrt_alter"><?= by_e(by_t('EINST.L_ABFAHRT_ALTER')) ?></label>
  <input data-role="none" type="number" id="abfahrt_alter" name="abfahrt_alter" value="<?= by_e(by_eingabe('einstellungen', 'abfahrt_alter', (int) $by_cfg['abfahrt_alter'])) ?>"<?= by_markierung('abfahrt_alter') ?> min="60" max="3600">
  <div class="sm-hilfe"><?= by_t('EINST.H_ABFAHRT_ALTER') ?></div>
</div>

<h2><?= by_e(by_t('EINST.H_LADEEMPF')) ?></h2>
<div class="sm-hinweis"><?= by_t('EINST.LADEEMPF_ERKLAERUNG') ?></div>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="ladeempf_ein" value="1" <?= by_eingabe_an('einstellungen', 'ladeempf_ein', !empty($by_cfg['ladeempf_ein'])) ? 'checked' : '' ?>>
    <?= by_e(by_t('EINST.L_LADEEMPF_EIN')) ?>
  </label>
</div>
<div class="sm-feld">
  <label for="ladeempf_thema"><?= by_e(by_t('EINST.L_LADEEMPF_THEMA')) ?></label>
  <input data-role="none" type="text" id="ladeempf_thema" name="ladeempf_thema" value="<?= by_e(by_eingabe('einstellungen', 'ladeempf_thema', $by_cfg['ladeempf_thema'])) ?>"<?= by_markierung('ladeempf_thema') ?> placeholder="awattar/preis_ct">
  <div class="sm-hilfe"><?= by_t('EINST.H_LADEEMPF_THEMA') ?></div>
</div>
<div class="sm-feld">
  <label for="ladeempf_grenze"><?= by_e(by_t('EINST.L_LADEEMPF_GRENZE')) ?></label>
  <input data-role="none" type="text" id="ladeempf_grenze" name="ladeempf_grenze" value="<?= by_e(by_eingabe('einstellungen', 'ladeempf_grenze', $by_cfg['ladeempf_grenze'])) ?>"<?= by_markierung('ladeempf_grenze') ?>>
  <div class="sm-hilfe"><?= by_t('EINST.H_LADEEMPF_GRENZE') ?></div>
</div>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="ladeempf_unter" value="1" <?= by_eingabe_an('einstellungen', 'ladeempf_unter', !empty($by_cfg['ladeempf_unter'])) ? 'checked' : '' ?>>
    <?= by_e(by_t('EINST.L_LADEEMPF_UNTER')) ?>
  </label>
  <div class="sm-hilfe"><?= by_t('EINST.H_LADEEMPF_UNTER') ?></div>
</div>
<div class="sm-feld">
  <label for="ladeempf_alter"><?= by_e(by_t('EINST.L_LADEEMPF_ALTER')) ?></label>
  <input data-role="none" type="number" id="ladeempf_alter" name="ladeempf_alter" value="<?= by_e(by_eingabe('einstellungen', 'ladeempf_alter', (int) $by_cfg['ladeempf_alter'])) ?>"<?= by_markierung('ladeempf_alter') ?> min="60" max="86400">
  <div class="sm-hilfe"><?= by_t('EINST.H_LADEEMPF_ALTER') ?></div>
</div>

<!-- Laden-1 (Verbesserungsbau 30.09.2026): Ladeempfehlung nach Strompreis
     aus Spotpreis aWATTar oder Tibber, ab Werk aus. -->
<h2><?= by_e(by_t('EINST.H_PREISEMPF')) ?></h2>
<div class="sm-hinweis"><?= by_t('EINST.PREISEMPF_ERKLAERUNG') ?></div>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="preisempf_ein" value="1" <?= by_eingabe_an('einstellungen', 'preisempf_ein', !empty($by_cfg['preisempf_ein'])) ? 'checked' : '' ?>>
    <?= by_e(by_t('EINST.L_PREISEMPF_EIN')) ?>
  </label>
</div>
<div class="sm-feld">
  <label for="preisempf_quelle"><?= by_e(by_t('EINST.L_PREISEMPF_QUELLE')) ?></label>
  <select data-role="none" class="sm-auswahl" id="preisempf_quelle" name="preisempf_quelle"<?= by_markierung('preisempf_quelle') ?>>
<?php $by_pq_ist = by_eingabe('einstellungen', 'preisempf_quelle',
          is_string($by_cfg['preisempf_quelle']) ? $by_cfg['preisempf_quelle'] : '');
      foreach (array('awattar' => 'EINST.O_PREISEMPF_AWATTAR', 'tibber' => 'EINST.O_PREISEMPF_TIBBER',
                     'haus' => 'EINST.O_PREISEMPF_HAUS') as $by_pk => $by_pt) { ?>
    <option value="<?= by_e($by_pk) ?>"<?= $by_pq_ist === $by_pk ? ' selected' : '' ?>><?= by_e(by_t($by_pt)) ?></option>
<?php } ?>
  </select>
  <div class="sm-hilfe"><?= by_t('EINST.H_PREISEMPF_QUELLE') ?></div>
</div>
<div class="sm-feld">
  <label for="preisempf_praefix"><?= by_e(by_t('EINST.L_PREISEMPF_PRAEFIX')) ?></label>
  <input data-role="none" type="text" id="preisempf_praefix" name="preisempf_praefix" value="<?= by_e(by_eingabe('einstellungen', 'preisempf_praefix', $by_cfg['preisempf_praefix'])) ?>"<?= by_markierung('preisempf_praefix') ?> placeholder="<?= by_e(by_preis_praefix(array('preisempf_quelle' => $by_pq_ist))) ?>">
  <div class="sm-hilfe"><?= by_t('EINST.H_PREISEMPF_PRAEFIX') ?></div>
</div>
<div class="sm-feld">
  <label for="preisempf_stunden"><?= by_e(by_t('EINST.L_PREISEMPF_STUNDEN')) ?></label>
  <input data-role="none" type="number" id="preisempf_stunden" name="preisempf_stunden" value="<?= by_e(by_eingabe('einstellungen', 'preisempf_stunden', (int) $by_cfg['preisempf_stunden'])) ?>"<?= by_markierung('preisempf_stunden') ?> min="1" max="12">
  <div class="sm-hilfe"><?= by_t('EINST.H_PREISEMPF_STUNDEN') ?></div>
</div>

<h2><?= by_e(by_t('EINST.H_GERECHNET')) ?></h2>
<div class="sm-hinweis"><?= by_t('EINST.GERECHNET_ERKLAERUNG') ?></div>
<div class="sm-feld">
  <label for="kapazitaet"><?= by_e(by_t('EINST.L_KAPAZITAET')) ?></label>
  <input data-role="none" type="number" id="kapazitaet" name="kapazitaet" value="<?= by_e(by_eingabe('einstellungen', 'kapazitaet', (int) $by_cfg['kapazitaet'])) ?>"<?= by_markierung('kapazitaet') ?> min="0" max="500">
  <div class="sm-hilfe"><?= by_t('EINST.H_KAPAZITAET') ?></div>
</div>
<div class="sm-feld">
  <label for="heim_breite"><?= by_e(by_t('EINST.L_HEIM_BREITE')) ?></label>
  <input data-role="none" type="text" id="heim_breite" name="heim_breite" value="<?= by_e(by_eingabe('einstellungen', 'heim_breite', $by_cfg['heim_breite'])) ?>"<?= by_markierung('heim_breite') ?> placeholder="51.318">
  <div class="sm-hilfe"><a href="<?= by_e('https://mapatlas.eu/' . (by_sprache() === 'de' ? 'de' : 'en') . '/tools/coordinates') ?>" target="_blank" rel="noopener"><?= by_e(by_t('EINST.KARTE')) ?></a>. <?= by_e(by_t('EINST.KARTE_ZUSAMMEN')) ?></div>
</div>
<div class="sm-feld">
  <label for="heim_laenge"><?= by_e(by_t('EINST.L_HEIM_LAENGE')) ?></label>
  <input data-role="none" type="text" id="heim_laenge" name="heim_laenge" value="<?= by_e(by_eingabe('einstellungen', 'heim_laenge', $by_cfg['heim_laenge'])) ?>"<?= by_markierung('heim_laenge') ?> placeholder="9.490">
  <div class="sm-hilfe"><?= by_t('EINST.H_HEIM') ?></div>
</div>
<div class="sm-feld">
  <label for="heim_radius"><?= by_e(by_t('EINST.L_HEIM_RADIUS')) ?></label>
  <input data-role="none" type="number" id="heim_radius" name="heim_radius" value="<?= by_e(by_eingabe('einstellungen', 'heim_radius', (int) $by_cfg['heim_radius'])) ?>"<?= by_markierung('heim_radius') ?> min="20" max="5000">
  <div class="sm-hilfe"><?= by_t('EINST.H_HEIM_RADIUS') ?></div>
</div>

<h2><?= by_e(by_t('EINST.H_ANSAGE')) ?></h2>
<div class="sm-hinweis"><?= by_t('EINST.ANSAGE_ERKLAERUNG') ?></div>
<?= ansage_formular_html(by_tts(), array(
    'w' => function ($n, $g) { return by_eingabe('einstellungen', $n, $g); },
    'm' => function ($n) { return by_markierung($n); },
    'c' => function ($n, $g) { return by_eingabe_an('einstellungen', $n, $g); },
    'modi' => by_ansage_modi(),
/* Welle Mehrfach-Ziele (Sprachmodul 1.2.1): Tabelle der weiteren Ausgabeziele; nach einer Beanstandung traegt sie das Eingetippte. */
'ziele' => by_mit_zielen(),
'ziele_post' => by_eingaben_aktiv() === 'einstellungen' ? by_ziele_x2_post(by_eingaben_setzen()['werte']) : null), by_ansage_k()); ?>
<?= ansage_regeln_html(by_ansage_regeln($by_cfg), array(), array(), array(
    'w' => function ($n, $g) { return by_eingabe('einstellungen', $n, $g); },
    'm' => function ($n) { return by_markierung($n); },
    'c' => function ($n, $g) { return by_eingabe_an('einstellungen', $n, $g); },
    'token_vor_ort' => true), by_ansage_k()) ?>
<h3><?= by_e(by_t('EINST.H_ANSAGE_ANLAESSE')) ?></h3>
<?php foreach (by_ansage_anlaesse() as $by_a) { ?>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="<?= by_e($by_a[0]) ?>" value="1" <?= by_eingabe_an('einstellungen', $by_a[0], !empty($by_cfg[$by_a[0]])) ? 'checked' : '' ?><?= by_markierung($by_a[0]) ?>>
    <?= by_e(by_t($by_a[1])) ?>
  </label>
</div>
<?php } ?>
<div class="sm-hilfe"><?= by_t('EINST.H_ANSAGE_ANLAESSE_HILFE') ?></div>

<div class="sm-knopfreihe">
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit"><?= by_e(by_t('ALLG.SPEICHERN')) ?></button>
</div>
</form>

<h2><?= by_e(by_t('EINST.H_ERKANNT')) ?></h2>
<?php if (!$by_fahrzeuge) { ?>
<div class="sm-warnung"><?= by_t('EINST.KEINE_FAHRZEUGE') ?></div>
<?php } else { ?>
<div class="sm-breit">
<table class="sm-tbl">
<tr><th><?= by_e(by_t('EINST.T_NR')) ?></th><th><?= by_e(by_t('EINST.T_MARKE')) ?></th>
    <th><?= by_e(by_t('EINST.T_MODELL')) ?></th><th><?= by_e(by_t('EINST.T_NAME')) ?></th>
    <th><?= by_e(by_t('EINST.T_KENNZEICHEN')) ?></th><th><?= by_e(by_t('EINST.T_VIN')) ?></th>
    <th><?= by_e(by_t('EINST.T_ANTRIEB')) ?></th><th><?= by_e(by_t('EINST.T_TBOX')) ?></th></tr>
<?php foreach ($by_fahrzeuge as $by_nr => $by_fz) { ?>
<tr><td><?= by_e($by_nr) ?></td><td><?= by_e($by_fz['marke']) ?></td>
    <td><?= by_e($by_fz['modell']) ?></td><td><?= by_e($by_fz['name']) ?></td>
    <td><?= by_e($by_fz['kennzeichen']) ?></td>
    <td><span class="sm-mono"><?= by_e($by_fz['vin']) ?></span></td>
    <td><?= by_e($by_fz['antriebsart']) ?></td><td><?= by_e($by_fz['tbox']) ?></td></tr>
<?php } ?>
</table>
</div>
<p class="sm-hilfe"><?= by_t('EINST.VIN_HINWEIS') ?></p>
<?php } ?>

<?php /* ================= Gruppe 42 (0.9.29): Hausform ================= */
$by_gw = function ($k) use ($by_cfg) { return by_eingabe('g42', $k, $by_cfg[$k]); };
$by_gh = function ($k) use ($by_cfg) { return by_eingabe_an('g42', $k, !empty($by_cfg[$k])) ? 'checked' : ''; }; ?>
<h2><?= by_e(by_t('G42.H_TITEL')) ?></h2>
<p class="sm-hilfe"><?= by_t('G42.H_TEXT') ?></p>
<form action="index.php" method="post">
<input data-role="none" type="hidden" name="activetab" value="tab-settings">
<input data-role="none" type="hidden" name="formular" value="g42">
<?php foreach (array('haus_abfahrt_ein' => 'G42.L_HAUS_ABFAHRT', 'vorklima_anwesend_ein' => 'G42.L_ANWESEND',
                     'vorklima_wetter_ein' => 'G42.L_WETTER') as $by_k => $by_l) { ?>
<div class="sm-feld"><label style="display:inline-flex;align-items:center;gap:8px;">
  <input data-role="none" type="checkbox" name="<?= $by_k ?>" value="1" <?= $by_gh($by_k) ?>> <?= by_e(by_t($by_l)) ?></label></div>
<?php } ?>
<div class="sm-hilfe"><?= by_t('G42.H_VORKLIMA') ?></div>
<div class="sm-feld"><label for="vorklima_kalt_unter"><?= by_e(by_t('G42.L_KALT')) ?></label>
  <input data-role="none" type="text" id="vorklima_kalt_unter" name="vorklima_kalt_unter" value="<?= by_e($by_gw('vorklima_kalt_unter')) ?>"<?= by_markierung('vorklima_kalt_unter') ?>></div>
<div class="sm-feld"><label for="vorklima_heiss_ueber"><?= by_e(by_t('G42.L_HEISS')) ?></label>
  <input data-role="none" type="text" id="vorklima_heiss_ueber" name="vorklima_heiss_ueber" value="<?= by_e($by_gw('vorklima_heiss_ueber')) ?>"<?= by_markierung('vorklima_heiss_ueber') ?>></div>
<div class="sm-feld">
  <label for="vorklima_min_soc"><?= by_e(by_t('EINST.L_VORKLIMA_MIN_SOC')) ?></label>
  <input data-role="none" type="number" id="vorklima_min_soc" name="vorklima_min_soc" value="<?= by_e($by_gw('vorklima_min_soc')) ?>"<?= by_markierung('vorklima_min_soc') ?> min="0" max="100">
  <div class="sm-hilfe"><?= by_t('EINST.H_VORKLIMA_MIN_SOC') ?></div>
</div>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="vorklima_nur_kabel" value="1" <?= $by_gh('vorklima_nur_kabel') ?><?= by_markierung('vorklima_nur_kabel') ?>>
    <?= by_e(by_t('EINST.L_VORKLIMA_NUR_KABEL')) ?>
  </label>
  <div class="sm-hilfe"><?= by_t('EINST.H_VORKLIMA_NUR_KABEL') ?></div>
</div>
<div class="sm-feld"><label style="display:inline-flex;align-items:center;gap:8px;">
  <input data-role="none" type="checkbox" name="ankunft_ein" value="1" <?= $by_gh('ankunft_ein') ?>> <?= by_e(by_t('G42.L_ANKUNFT')) ?></label></div>
<div class="sm-feld"><label for="ankunft_quelle"><?= by_e(by_t('G42.L_ANKUNFT_QUELLE')) ?></label>
  <input data-role="none" type="text" id="ankunft_quelle" name="ankunft_quelle" value="<?= by_e($by_gw('ankunft_quelle')) ?>"<?= by_markierung('ankunft_quelle') ?> placeholder="tag:auto,person:anna">
  <div class="sm-hilfe"><?= by_t('G42.H_ANKUNFT') ?></div></div>
<div class="sm-feld"><label style="display:inline-flex;align-items:center;gap:8px;">
  <input data-role="none" type="checkbox" name="haus_strompreis_ein" value="1" <?= $by_gh('haus_strompreis_ein') ?>> <?= by_e(by_t('G42.L_STROMPREIS')) ?></label>
  <div class="sm-hilfe"><?= by_t('G42.H_STROMPREIS') ?></div></div>
<div class="sm-feld"><label for="ladeempf_quelle"><?= by_e(by_t('G42.L_EMPF_QUELLE')) ?></label>
  <select data-role="none" class="sm-auswahl" id="ladeempf_quelle" name="ladeempf_quelle">
<?php foreach (array('thema' => 'G42.O_THEMA', 'haus' => 'G42.O_HAUS') as $by_ok => $by_ot) { ?>
    <option value="<?= $by_ok ?>"<?= $by_gw('ladeempf_quelle') === $by_ok ? ' selected' : '' ?>><?= by_e(by_t($by_ot)) ?></option>
<?php } ?>
  </select></div>
<h3><?= by_e(by_t('EINST.H_SAMMEL_KABEL')) ?></h3>
<p class="sm-hilfe"><?= by_t('EINST.SAMMEL_KABEL_HILFE') ?></p>
<div class="sm-feld">
  <label for="kabel_soc"><?= by_e(by_t('EINST.L_KABEL_SOC')) ?></label>
  <input data-role="none" type="number" id="kabel_soc" name="kabel_soc" value="<?= by_e($by_gw('kabel_soc')) ?>"<?= by_markierung('kabel_soc') ?> min="1" max="100">
</div>
<div class="sm-feld">
  <label for="kabel_uhr"><?= by_e(by_t('EINST.L_KABEL_UHR')) ?></label>
  <input data-role="none" type="time" id="kabel_uhr" name="kabel_uhr" value="<?= by_e($by_gw('kabel_uhr')) ?>"<?= by_markierung('kabel_uhr') ?>>
</div>
<div class="sm-feld">
  <label for="kabel_abfahrt_min"><?= by_e(by_t('EINST.L_KABEL_ABFAHRT_MIN')) ?></label>
  <input data-role="none" type="number" id="kabel_abfahrt_min" name="kabel_abfahrt_min" value="<?= by_e($by_gw('kabel_abfahrt_min')) ?>"<?= by_markierung('kabel_abfahrt_min') ?> min="0" max="720">
  <div class="sm-hilfe"><?= by_t('EINST.H_KABEL_ABFAHRT_MIN') ?></div>
</div>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="signal_kabel" value="1" <?= $by_gh('signal_kabel') ?><?= by_markierung('signal_kabel') ?>>
    <?= by_e(by_t('EINST.L_SIGNAL_KABEL')) ?>
  </label>
</div>
<h3><?= by_e(by_t('G42.H_SIGNAL')) ?></h3>
<p class="sm-hilfe"><?= by_t('G42.H_SIGNAL_TEXT') ?></p>
<?php foreach (array('signal_ein' => 'G42.L_SIGNAL', 'signal_laden_fertig' => 'G42.L_SIG_FERTIG',
                     'signal_ausfall' => 'G42.L_SIG_AUSFALL', 'signal_vorklima' => 'G42.L_SIG_VORKLIMA') as $by_k => $by_l) { ?>
<div class="sm-feld"><label style="display:inline-flex;align-items:center;gap:8px;">
  <input data-role="none" type="checkbox" name="<?= $by_k ?>" value="1" <?= $by_gh($by_k) ?>> <?= by_e(by_t($by_l)) ?></label></div>
<?php } ?>
<?php /* 0.9.49: das Feld Praefix entfaellt - Meldungen gehen unter haus/meldung/<ordner> (gemeinsames Modul) */ ?>
<div class="sm-knopfreihe">
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit"><?= by_e(by_t('ALLG.SPEICHERN')) ?></button>
</div>
<input data-role="none" type="hidden" name="formtoken" value="<?= by_e($by_ftoken) ?>">
</form>
<h3><?= by_e(by_t('SIGNAL.H_TEST')) ?></h3>
<p class="sm-hilfe"><?= by_t('SIGNAL.H_TEST_TEXT') ?></p>
<form action="index.php" method="post">
<input data-role="none" type="hidden" name="activetab" value="tab-settings">
<input data-role="none" type="hidden" name="formular" value="signaltest">
<div class="sm-knopfreihe">
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit"><?= by_e(by_t('SIGNAL.K_TEST')) ?></button>
</div>
<input data-role="none" type="hidden" name="formtoken" value="<?= by_e($by_ftoken) ?>">
</form>

<h2><?= by_t('EINST.H_SICHERUNG') ?></h2>
<div class="sm-hinweis"><?= by_t('EINST.SICH_ERKLAERUNG') ?></div>
<div class="sm-warnung"><?= by_t('EINST.SICH_WARNUNG') ?></div>
<div class="sm-hinweis"><?= by_t('EINST.SICH_OHNE_SPRECHTOKEN') ?></div>
<?php $by_altwerte = by_rueckspiel_altwerte(); if ($by_altwerte) { ?>
<div class="sm-warnung"><?= sprintf(by_t('EINST.SICH_ALTWERT'), by_e(implode(', ', $by_altwerte))) ?></div>
<?php } ?>
<!-- ZWEI GETRENNTE Formulare, und ab 0.9.6 auch zwei getrennte Knopfreihen.
     Getrennte Formulare, weil das Sichern einen Download schickt und mit exit
     endet, das Zurueckspielen aber enctype="multipart/form-data" braucht - wer
     beides in ein Formular legt, bekommt entweder keinen Upload oder einen
     Download, der das Speichern verschluckt.
     Getrennte REIHEN, weil der Hausstandard lesende und schaltende Knoepfe
     nicht in dieselbe Reihe laesst: der eine laedt nur herunter, der andere
     ueberschreibt die Einstellungen. Bis 0.9.5 standen sie nebeneinander unter
     gar keiner Legende. -->
<div class="sm-knopfreihe">
  <form action="index.php" method="post">
    <input data-role="none" type="hidden" name="activetab" value="tab-settings">
    <input data-role="none" type="hidden" name="formtoken" value="<?= by_e($by_ftoken) ?>">
    <!-- Ohne dieses Feld weist der Wachposten den POST ab und der Knopf tut
         nichts - genau das war bis 0.9.5 der Fall. -->
    <input data-role="none" type="hidden" name="formular" value="sichern">
    <button data-role="none" class="sm-btn sm-b-lesen" type="submit" name="by_sichern" value="1"><?= by_t('EINST.K_SICHERN') ?></button>
  </form>
</div>

<h3><?= by_e(by_t('EINST.H_ZURUECK')) ?></h3>
<p class="sm-hilfe"><?= by_t('EINST.H_ZURUECK_TEXT') ?></p>
<div class="sm-knopfreihe">
  <form action="index.php" method="post" enctype="multipart/form-data">
    <input data-role="none" type="hidden" name="activetab" value="tab-settings">
    <input data-role="none" type="hidden" name="formtoken" value="<?= by_e($by_ftoken) ?>">
    <input data-role="none" type="hidden" name="formular" value="zurueck">
    <input data-role="none" type="file" name="by_sicherung" accept=".json">
    <?= sicherung_haken_zeile(by_sicherung_beschreibung()) ?>
    <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="by_zurueck" value="1"><?= by_t('EINST.K_ZURUECK') ?></button>
  </form>
</div>
</div>

<!-- ================= Reiter: Schaubild ================= -->
<div class="sm-seite<?= $by_tab === 'tab-schaubild' ? ' sm-active' : '' ?>" id="tab-schaubild">
<h2><?= by_e(by_t('SCHAUBILD.REITER')) ?></h2>
<?= schaubild_reiter_html($by_sb, $by_sb_felder) ?>
</div>

<!-- ================= Reiter: MQTT ================= -->
<div class="sm-seite<?= $by_tab === 'tab-mqtt' ? ' sm-active' : '' ?>" id="tab-mqtt">

<h2>MQTT</h2>
<p class="sm-hilfe"><?= by_t('MQTT.GATEWAY_ERKLAERUNG') ?></p>
<form action="index.php" method="post">
<input data-role="none" type="hidden" name="formular" value="mqtt">
<input data-role="none" type="hidden" name="formtoken" value="<?= by_e($by_ftoken) ?>">
<input data-role="none" type="hidden" name="activetab" value="tab-mqtt">
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="mqtt_ein" value="1" <?= by_eingabe_an('mqtt', 'mqtt_ein', !empty($by_cfg['mqtt_ein'])) ? 'checked' : '' ?>>
    <?= by_e(by_t('EINST.L_MQTT_EIN')) ?>
  </label>
</div>
<div class="sm-feld">
  <label for="mqtt_topic"><?= by_e(by_t('EINST.L_MQTT_TOPIC')) ?></label>
  <input data-role="none" type="text" id="mqtt_topic" name="mqtt_topic" value="<?= by_e(by_eingabe('mqtt', 'mqtt_topic', $by_cfg['mqtt_topic'])) ?>"<?= by_markierung('mqtt_topic') ?> placeholder="byd">
  <div class="sm-hilfe"><?= by_t('EINST.H_MQTT_TOPIC') ?></div>
</div>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="haus_fahrzeug_ein" value="1" <?= by_eingabe_an('mqtt', 'haus_fahrzeug_ein', !empty($by_cfg['haus_fahrzeug_ein'])) ? 'checked' : '' ?>>
    <?= by_e(by_t('EINST.L_HAUS_FAHRZEUG_EIN')) ?>
  </label>
  <div class="sm-hilfe"><?= by_t('EINST.H_HAUS_FAHRZEUG_EIN') ?></div>
</div>
<div class="sm-legende"><span><i class="sm-punkt sm-b-aktion"></i> <?= by_t('LEGENDE.AKTION') ?></span></div>
<div class="sm-knopfreihe">
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit"><?= by_e(by_t('ALLG.SPEICHERN')) ?></button>
</div>
</form>

<h2><?= by_e(by_t('MQTT.H_ZUSTAND')) ?></h2>
<?php if (!$by_mqtt['gefunden']) { ?>
<div class="sm-fehler"><?= by_t('MQTT.NICHT_GEFUNDEN') ?></div>
<?php } elseif (!$by_mqtt['autostart']) { ?>
<div class="sm-fehler"><?= by_t('MQTT.AUTOSTART_AUS') ?></div>
<?php } else { ?>
<div class="sm-hinweis"><?= by_t('MQTT.AUTOSTART_EIN') ?></div>
<?php } ?>

<table class="sm-tbl">
<tr><th><?= by_e(by_t('ALLG.EIGENSCHAFT')) ?></th><th><?= by_e(by_t('ALLG.WERT')) ?></th></tr>
<tr><td><?= by_e(by_t('MQTT.T_AUTOSTART')) ?></td><td class="<?= $by_mqtt['autostart'] ? 'sm-an' : 'sm-aus' ?>"><?= $by_mqtt['autostart'] ? by_e(by_t('ALLG.EIN')) : by_e(by_t('ALLG.AUS')) ?></td></tr>
<tr><td><?= by_e(by_t('MQTT.T_BROKER')) ?></td><td><span class="sm-mono"><?= by_e($by_mqtt['broker']) ?>:<?= by_e($by_mqtt['brokerport']) ?></span></td></tr>
<tr><td><?= by_e(by_t('MQTT.T_UDP')) ?></td><td><span class="sm-mono"><?= (int) $by_mqtt['udpport'] ?></span></td></tr>
<tr><td><?= by_e(by_t('MQTT.T_PLUGIN')) ?></td><td class="<?= !empty($by_cfg['mqtt_ein']) ? 'sm-an' : 'sm-aus' ?>"><?= !empty($by_cfg['mqtt_ein']) ? by_e(by_t('ALLG.EIN')) : by_e(by_t('ALLG.AUS')) ?></td></tr>
</table>

<h2><?= by_e(by_t('MQTT.H_ABO')) ?></h2>
<div class="sm-warnung"><?= by_abo_text() ?></div>
<div class="sm-step">
<?= by_t('MQTT.ABO_SCHRITTE') ?>
<p><span class="sm-mono"><?= by_e($by_cfg['mqtt_topic']) ?>/#</span></p>
</div>

<h2><?= by_e(by_t('MQTT.H_THEMEN')) ?></h2>
<p class="sm-hilfe"><?= by_t('MQTT.THEMEN_ERKLAERUNG') ?></p>
<table class="sm-tbl">
<tr><th><?= by_e(by_t('MQTT.T_THEMA')) ?></th><th><?= by_e(by_t('MQTT.T_BEDEUTUNG')) ?></th><th><?= by_e(by_t('MQTT.T_RETAIN')) ?></th></tr>
<?php $by_retain = by_mqtt_retain();
      foreach (by_mqtt_themen() as $by_thema => $by_schluessel) { ?>
<tr><td><span class="sm-mono"><?= by_e($by_cfg['mqtt_topic'] . '/' . $by_thema) ?></span></td>
    <td><?= by_t($by_schluessel) ?></td>
    <td><?= by_e(by_t(in_array($by_thema, $by_retain, true) ? 'ALLG.JA' : 'ALLG.NEIN')) ?></td></tr>
<?php } ?>
</table>
<p class="sm-hilfe"><?= by_t('MQTT.RETAIN_ERKLAERUNG') ?></p>
<p class="sm-hilfe"><?= by_t('MQTT.PLATZHALTER') ?></p>
<?php /* ================= Gruppe 42 (0.9.29): Gateway V2, Befehlsbruecke, HTTP-Endpunkt ================= */ ?>
<h2><?= by_e(by_t('G42.H_V2')) ?></h2>
<?php if ((int) $by_mqtt['fassung'] === 1) { ?>
<p class="sm-hilfe"><?= by_t('G42.V2_NUR_V1') ?></p>
<?php } else { $by_v2 = by_v2_haken($by_cfg); ?>
<p class="sm-hilfe"><?= by_t('G42.V2_TEXT') ?></p>
<?php if (!$by_v2) { ?><div class="sm-warnung"><?= by_e(by_t('PRUEF.V2_LEER')) ?></div><?php } else { ?>
<div class="sm-breit"><table class="sm-tbl">
<tr><th><?= by_e(by_t('MQTT.T_THEMA')) ?></th><th><?= by_e(by_t('G42.T_NAME')) ?></th><th>Noncached</th><th><?= by_e(by_t('MQTT.T_BEDEUTUNG')) ?></th></tr>
<?php foreach ($by_v2 as $by_h) { ?>
<tr><td><span class="sm-mono"><?= by_e($by_h['thema']) ?></span></td><td><span class="sm-mono"><?= by_e($by_h['name']) ?></span></td>
    <td><?= by_e(by_t($by_h['noncached'] ? 'ALLG.JA' : 'ALLG.NEIN')) ?></td><td><?= $by_h['bez'] !== '' ? by_t($by_h['bez']) : '' ?></td></tr>
<?php } ?>
</table></div>
<?php } } ?>

<h2><?= by_e(by_t('BEFEHL.H_TITEL')) ?></h2>
<div class="sm-warnung"><?= by_t('BEFEHL.UDP_HINWEIS') ?></div>
<form action="index.php" method="post">
<input data-role="none" type="hidden" name="activetab" value="tab-mqtt">
<input data-role="none" type="hidden" name="formular" value="g42mqtt">
<div class="sm-feld"><label style="display:inline-flex;align-items:center;gap:8px;">
  <input data-role="none" type="checkbox" name="befehle_mqtt_ein" value="1" <?= !empty($by_cfg['befehle_mqtt_ein']) ? 'checked' : '' ?>>
  <?= by_e(by_t('BEFEHL.L_ANNEHMEN')) ?></label><div class="sm-hilfe"><?= by_t('BEFEHL.H_ANNEHMEN') ?></div></div>
<div class="sm-feld"><label style="display:inline-flex;align-items:center;gap:8px;">
  <input data-role="none" type="checkbox" name="befehle_mqtt_steuern" value="1" <?= !empty($by_cfg['befehle_mqtt_steuern']) ? 'checked' : '' ?>>
  <?= by_e(by_t('BEFEHL.L_STEUERN')) ?></label><div class="sm-hilfe"><?= by_t('BEFEHL.H_STEUERN') ?></div></div>
<div class="sm-feld"><label style="display:inline-flex;align-items:center;gap:8px;">
  <input data-role="none" type="checkbox" name="endpunkt_ein" value="1" <?= !empty($by_cfg['endpunkt_ein']) ? 'checked' : '' ?>>
  <?= by_e(by_t('BEFEHL.L_ENDPUNKT')) ?></label><div class="sm-hilfe"><?= by_t('BEFEHL.H_ENDPUNKT') ?></div></div>
<div class="sm-knopfreihe">
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit"><?= by_e(by_t('ALLG.SPEICHERN')) ?></button>
</div>
<input data-role="none" type="hidden" name="formtoken" value="<?= by_e($by_ftoken) ?>">
</form>
<?php list($by_bl, $by_blf) = by_bruecke_liste(); if ($by_bl === null) { ?>
<div class="sm-warnung"><?= by_e($by_blf) ?></div>
<?php } else { ?>
<div class="sm-breit"><table class="sm-tbl">
<tr><th><?= by_e(by_t('MQTT.T_THEMA')) ?></th><th><?= by_e(by_t('BEFEHL.T_ART')) ?></th><th><?= by_e(by_t('BEFEHL.T_TITEL')) ?></th></tr>
<?php foreach ((isset($by_bl['befehle']) && is_array($by_bl['befehle']) ? $by_bl['befehle'] : array()) as $by_be) { ?>
<tr><td><span class="sm-mono"><?= by_e(isset($by_be['thema']) ? $by_be['thema'] : '') ?></span></td>
    <td><?= by_e(isset($by_be['art']) ? $by_be['art'] : '') ?></td><td><?= by_e(isset($by_be['titel']) ? $by_be['titel'] : '') ?></td></tr>
<?php } ?>
</table></div>
<form action="index.php" method="post">
<input data-role="none" type="hidden" name="activetab" value="tab-mqtt">
<input data-role="none" type="hidden" name="formular" value="vorlage">
<div class="sm-knopfreihe">
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="download" value="befehle"><?= by_e(by_t('BEFEHL.K_VORLAGE')) ?></button>
</div>
<input data-role="none" type="hidden" name="formtoken" value="<?= by_e($by_ftoken) ?>">
</form>
<?php } ?>
<div class="sm-hinweis"><?= by_t('MQTT.UMBENENNUNG') ?></div>
</div>

<!-- ================= Reiter: Einbindung in Loxone ================= -->
<div class="sm-seite<?= $by_tab === 'tab-loxone' ? ' sm-active' : '' ?>" id="tab-loxone">
<?php /* Gruppe 42 (G3): die HTTP-Vorlagen sind der bisherige Weg. */ ?>
<div class="sm-hinweis"><?= by_t('G42.LOX_BISHER') ?><?= empty($by_cfg['endpunkt_ein']) ? ' ' . by_t('G42.LOX_AUS') : '' ?></div>

<!-- EINE gesammelte Legende fuer den ganzen Reiter (REGELN_2,
     "Farblegende der Knoepfe"). Bis 0.9.5 standen hier zwei, jede ueber
     ihrer eigenen Knopfreihe. Genannt sind die zwei Farben, die in
     diesem Reiter vorkommen; gruen kommt nicht vor und bleibt weg.
     Bei Orange steht der Token-Text: hier verfaellt kein Betrieb,
     sondern es werden Adressen ungueltig. -->
<div class="sm-legende">
<span><i class="sm-punkt sm-b-technik"></i> <?= by_t('LEGENDE.TECHNIK') ?></span>
<span><i class="sm-punkt sm-b-aktion"></i> <?= by_t('LEGENDE.AKTION_TOKEN') ?></span>
</div>
<h2><?= by_e(by_t('LOX.H_TITEL')) ?></h2>
<p><?= by_t('LOX.EINLEITUNG') ?></p>

<div class="sm-step"><b><?= by_e(by_t('LOX.S1_TITEL')) ?></b><br>
<?= by_t('LOX.S1_TEXT') ?>
</div>

<div class="sm-step"><b><?= by_e(by_t('LOX.S2_TITEL')) ?></b><br>
<?= by_t('LOX.S2_TEXT') ?>
<p><span class="sm-mono"><?= by_e($by_cfg['mqtt_topic']) ?>/#</span></p>
<div class="sm-warnung"><?= by_abo_text() ?></div>
</div>

<div class="sm-step"><b><?= by_e(by_t('LOX.S3_TITEL')) ?></b><br>
<?= by_t('LOX.S3_TEXT') ?>
<table class="sm-tbl">
<tr><th><?= by_e(by_t('ALLG.EIGENSCHAFT')) ?></th><th><?= by_e(by_t('ALLG.WERT')) ?></th></tr>
<tr><td><?= by_e(by_t('LOX.T_ADRESSE')) ?></td>
    <td><span class="sm-mono"><?= by_e($by_basis) ?>?token=<?= by_e($by_token) ?>&amp;aktion=status&amp;fahrzeug=1</span></td></tr>
<tr><td><?= by_e(by_t('LOX.T_ZYKLUS')) ?></td><td>300 <?= by_e(by_t('ALLG.SEKUNDEN')) ?></td></tr>
</table>
<?= by_t('LOX.S3_BEFEHLE') ?>
<div class="sm-breit">
<table class="sm-tbl">
<tr><th><?= by_e(by_t('LOX.T_TITEL')) ?></th><th><?= by_e(by_t('LOX.T_BEFEHL')) ?></th>
    <th><?= by_e(by_t('LOX.T_EINHEIT')) ?></th><th><?= by_e(by_t('LOX.T_BEDEUTUNG')) ?></th>
    <th><?= by_e(by_t('LOX.T_HERKUNFT')) ?></th></tr>
<?php foreach (by_felder_zeile() as $by_feld => $by_info) { ?>
<?php /* Welle Bild 17 (0.9.26, E3): Titel fest wie die Vorlage (BYD_1_<FELD>). */ ?>
<tr><td><span class="sm-mono">BYD_1_<?= by_e($by_feld) ?></span></td>
    <td><span class="sm-mono"><?= by_e(by_check($by_feld)) ?></span></td>
    <td><?= $by_info['einheit'] ?></td><td><?= by_t($by_info['bez']) ?></td>
    <td><?= by_e(by_herkunft_text($by_info['quelle'])) ?></td></tr>
<?php } ?>
</table>
</div>
<div class="sm-warnung"><?= by_t('LOX.S3_STRICH') ?></div>
<div class="sm-hinweis"><?= sprintf(by_t('LOX.S3_OK'), 3 * max(120, min(3600, (int) $by_cfg['intervall']))) ?></div>
<div class="sm-hinweis"><?= by_t('LOX.S3_HERKUNFT') ?></div>
<?php if (count($by_fahrzeuge) > 1) { ?>
<p><b><?= by_e(by_t('LOX.MEHRERE_FAHRZEUGE')) ?></b></p>
<table class="sm-tbl">
<tr><th><?= by_e(by_t('ALLG.FAHRZEUG')) ?></th><th><?= by_e(by_t('EINST.T_MODELL')) ?></th><th><?= by_e(by_t('LOX.T_ADRESSE')) ?></th></tr>
<?php foreach ($by_fahrzeuge as $by_nr => $by_fz) { ?>
<tr><td><?= by_e($by_nr) ?></td><td><?= by_e($by_fz['modell']) ?></td>
    <td><span class="sm-mono"><?= by_e($by_basis) ?>?token=<?= by_e($by_token) ?>&amp;aktion=status&amp;fahrzeug=<?= by_e($by_nr) ?></span></td></tr>
<?php } ?>
</table>
<?php } ?>
<h3><?= by_e(by_t('LOX.H_ALLES')) ?></h3>
<p><?= by_t('LOX.ALLES_TEXT') ?></p>
<?php
/* Welle Bild 17 (0.9.26, Entwurf Welle 17 by, B8): je Fahrzeug eine Knopfreihe. Bis 0.9.25 sendeten beide
   Knoepfe fest nummer=1 - fuer Fahrzeug 2 gab es im Reiter keine Vorlage, obwohl der Download-Zweig die Nummer
   annimmt. Vor dem ersten Abruf kennt das Plugin kein Fahrzeug: dann eine Reihe fuer Fahrzeug 1 (die Vorlage
   traegt dann alle Felder). */
$by_vorlage_nr = $by_fahrzeuge ? array_keys($by_fahrzeuge) : array('1');
foreach ($by_vorlage_nr as $by_vnr) { ?>
<p><b><?= by_e(sprintf(by_t('LOX.VORLAGEN_FAHRZEUG'), (int) $by_vnr)) ?></b></p>
<div class="sm-knopfreihe">
  <form action="index.php" method="post">
    <input data-role="none" type="hidden" name="formular" value="vorlage">
    <input data-role="none" type="hidden" name="formtoken" value="<?= by_e($by_ftoken) ?>">
    <input data-role="none" type="hidden" name="activetab" value="tab-loxone">
    <input data-role="none" type="hidden" name="download" value="vi">
    <input data-role="none" type="hidden" name="nummer" value="<?= (int) $by_vnr ?>">
    <button data-role="none" class="sm-btn sm-b-technik" type="submit"><?= by_e(by_t('LOX.K_VORLAGE')) ?></button>
  </form>
  <form action="index.php" method="post">
    <input data-role="none" type="hidden" name="formular" value="vorlage">
    <input data-role="none" type="hidden" name="formtoken" value="<?= by_e($by_ftoken) ?>">
    <input data-role="none" type="hidden" name="activetab" value="tab-loxone">
    <input data-role="none" type="hidden" name="download" value="vo">
    <input data-role="none" type="hidden" name="nummer" value="<?= (int) $by_vnr ?>">
    <button data-role="none" class="sm-btn sm-b-technik" type="submit"><?= by_e(by_t('LOX.K_VORLAGE_VO')) ?></button>
  </form>
</div>
<?php } ?>
<p class="sm-hilfe"><?= by_e(by_t('LOX.VORLAGE_VO_EINGRIFF')) ?></p>
<div class="sm-warnung"><?= by_t('LOX.VORLAGE_ZWEIMAL') ?></div>
</div>

<div class="sm-step"><b><?= by_e(by_t('LOX.S4_TITEL')) ?></b><br>
<?= by_t('LOX.S4_TEXT') ?>
<table class="sm-tbl">
<tr><td><span class="sm-mono"><?= by_e($by_basis) ?>?token=<?= by_e($by_token) ?>&amp;aktion=position&amp;fahrzeug=1</span></td>
    <td><span class="sm-mono"><?= by_e(by_check('BREITE')) ?></span> /
        <span class="sm-mono"><?= by_e(by_check('LAENGE')) ?></span></td></tr>
</table>
</div>

<div class="sm-step"><b><?= by_e(by_t('LOX.S5_TITEL')) ?></b><br>
<?= by_t('LOX.S5_TEXT') ?>
<div class="sm-breit">
<table class="sm-tbl">
<tr><th><?= by_e(by_t('LOX.T_BEFEHL')) ?></th><th><?= by_e(by_t('LOX.T_ADRESSE')) ?></th></tr>
<?php foreach (by_befehle() as $by_aktion => $by_eig) { ?>
<tr><td><?= by_t($by_eig['bez']) ?><?= !empty($by_eig['eingreifend']) ? ' <b>(' . by_e(by_t('LOX.EINGRIFF')) . ')</b>' : '' ?></td>
    <td><span class="sm-mono"><?= by_e($by_pfad) ?>?token=<?= by_e($by_token) ?>&amp;aktion=<?= by_e($by_aktion) ?><?= $by_aktion === 'abruf' ? '' : '&amp;fahrzeug=1' ?><?php
    if ($by_eig['zusatz'] === 'temp') { echo '&amp;temp=&lt;v.1&gt;'; }
    elseif ($by_eig['zusatz'] === 'stufe') { echo '&amp;stufe=&lt;v.0&gt;'; } ?></span></td></tr>
<?php } ?>
</table>
</div>
<div class="sm-warnung"><?= by_t('LOX.S5_WARNUNG') ?></div>
<div class="sm-hinweis"><?= by_t('LOX.S5_KEIN_LADEN') ?></div>
</div>

<div class="sm-step"><b><?= by_e(by_t('LOX.S6_TITEL')) ?></b><br>
<?= by_t('LOX.S6_TEXT') ?>
<table class="sm-tbl">
<tr><th><?= by_e(by_t('ALLG.EIGENSCHAFT')) ?></th><th><?= by_e(by_t('ALLG.WERT')) ?></th></tr>
<tr><td><?= by_e(by_t('LOX.T_TOKEN')) ?></td><td><span class="sm-mono"><?= by_e($by_token) ?></span></td></tr>
<tr><td><?= by_e(by_t('LOX.T_SELBSTTEST')) ?></td>
    <td><span class="sm-mono"><?= by_e($by_basis) ?>?selftest=1&amp;token=<?= by_e($by_token) ?></span></td></tr>
</table>
<div class="sm-knopfreihe">
  <form action="index.php" method="post">
    <input data-role="none" type="hidden" name="formular" value="token">
    <input data-role="none" type="hidden" name="token_neu" value="1">
    <input data-role="none" type="hidden" name="formtoken" value="<?= by_e($by_ftoken) ?>">
    <input data-role="none" type="hidden" name="activetab" value="tab-loxone">
    <button data-role="none" class="sm-btn sm-b-aktion" type="submit"><?= by_e(by_t('LOX.K_TOKEN_NEU')) ?></button>
  </form>
</div>
</div>

<div class="sm-step"><b><?= by_e(by_t('LOX.S7_TITEL')) ?></b><br>
<?= by_t('LOX.S7_TEXT') ?>
</div>

<?php
/**
 * Die Baustein-Listen fuer Schritt 8 (Welle Bild 17, 0.9.26; Hausherr 11.10.2026: Vollausstattung, ein
 * absoluter Laie soll das Maximum leicht uebernehmen koennen; Entwurf Welle 17 by, E1/E13, gemeinsame Form der
 * fuenf Autos). Vier Seiten aus dem LoxBerry-Plugins Musterprojekt, dort in Loxone Config gebaut und verbunden
 * (Musterprojekt/baustein_listen.txt, Abschnitte "BYD Autos" 30, "BYD Autos Laden und Klima" 35, "BYD Autos
 * Fahrzeug" 28 und "BYD Autos Werte" 22 Zeilen, wortgleich). Je Tabellenzeile EIN Sprachschluessel
 * BAUSTEIN.Z<seite>_<nn> = "Typ | Name | Parameter | Eingaenge" ohne Auszeichnung; jede Zelle und jeder Satz wird
 * maskiert ausgegeben. Die Namen gelten fuer Fahrzeug 1, so wie die Vorlagen sie anlegen (BYD_1_<FELD>, fest).
 * Die Verweise (#n) gelten je Seite; die Feldzeilen werden nicht mehr aus by_felder() gerechnet - die Liste ist
 * massgeblich, und jede Seite nennt nur die Felder, die sie verbindet.
 *
 * Bis 0.9.25 stand hier by_bausteine() mit 59 Zeilen: der Klima-Ausgang hing an einem digitalen ODER und
 * bekam temp=1 (abgewiesen, B1), ein stehender LoxBerry meldete nie (B5), "erst am Fahrzeug ablesen" (B3).
 *
 * Rueckgabe: je Seite 'kopf' (Name der Musterseite), 'bild', 'schritte' und 'hinweise' (Saetze), 'zeilen'
 * (je ein Text mit vier Zellen) - alles reiner Text.
 */
function by_bausteinseiten()
{
    return array(
        array('kopf' => 'BYD Autos', 'bild' => 'einbindung_loxone.png',
              'schritte' => array(
                  sprintf(by_t('BAUSTEIN.S1_SCHRITT1'), by_t('REITER.EINSTELLUNGEN'), by_t('EINST.K_START'), by_t('REITER.TEST'), by_t('TEST.K_STATUS')),
                  sprintf(by_t('BAUSTEIN.S1_SCHRITT2'), by_t('REITER.LOXONE'), by_t('LOX.K_VORLAGE'), by_t('LOX.K_VORLAGE_VO')),
                  by_t('BAUSTEIN.S1_SCHRITT3'),
                  by_t('BAUSTEIN.S1_SCHRITT4'),
                  by_t('BAUSTEIN.S1_SCHRITT5'),
                  by_t('BAUSTEIN.S1_SCHRITT6')),
              'zeilen' => array(
                  by_t('BAUSTEIN.Z1_01'),
                  by_t('BAUSTEIN.Z1_02'),
                  by_t('BAUSTEIN.Z1_03'),
                  by_t('BAUSTEIN.Z1_04'),
                  by_t('BAUSTEIN.Z1_05'),
                  sprintf(by_t('BAUSTEIN.Z1_06')),
                  by_t('BAUSTEIN.Z1_07'),
                  by_t('BAUSTEIN.Z1_08'),
                  by_t('BAUSTEIN.Z1_09'),
                  by_t('BAUSTEIN.Z1_10'),
                  by_t('BAUSTEIN.Z1_11'),
                  by_t('BAUSTEIN.Z1_12'),
                  by_t('BAUSTEIN.Z1_13'),
                  by_t('BAUSTEIN.Z1_14'),
                  by_t('BAUSTEIN.Z1_15'),
                  by_t('BAUSTEIN.Z1_16'),
                  by_t('BAUSTEIN.Z1_17'),
                  by_t('BAUSTEIN.Z1_18'),
                  by_t('BAUSTEIN.Z1_19'),
                  sprintf(by_t('BAUSTEIN.Z1_20')),
                  by_t('BAUSTEIN.Z1_21'),
                  by_t('BAUSTEIN.Z1_22'),
                  by_t('BAUSTEIN.Z1_23'),
                  by_t('BAUSTEIN.Z1_24'),
                  by_t('BAUSTEIN.Z1_25'),
                  sprintf(by_t('BAUSTEIN.Z1_26')),
                  sprintf(by_t('BAUSTEIN.Z1_27')),
                  by_t('BAUSTEIN.Z1_28'),
                  by_t('BAUSTEIN.Z1_29'),
                  by_t('BAUSTEIN.Z1_30')),
              'hinweise' => array(
                  by_t('BAUSTEIN.S1_H1'),
                  by_t('BAUSTEIN.S1_H2'),
                  by_t('BAUSTEIN.S1_H3'),
                  by_t('BAUSTEIN.S1_H4'),
                  by_t('BAUSTEIN.S1_H5'),
                  by_t('BAUSTEIN.S1_H6'),
                  by_t('BAUSTEIN.S1_H7'))),
        array('kopf' => 'BYD Autos Laden und Klima', 'bild' => 'einbindung_loxone_laden_klima.png',
              'schritte' => array(
                  sprintf(by_t('BAUSTEIN.S2_SCHRITT1'), by_t('REITER.EINSTELLUNGEN'), by_t('EINST.L_STEUERUNG_EIN'), by_t('EINST.L_LADEEMPF_EIN')),
                  by_t('BAUSTEIN.S2_SCHRITT2'),
                  by_t('BAUSTEIN.S2_SCHRITT3'),
                  by_t('BAUSTEIN.S2_SCHRITT4'),
                  sprintf(by_t('BAUSTEIN.S2_SCHRITT5'), by_t('REITER.LOG'))),
              'zeilen' => array(
                  by_t('BAUSTEIN.Z2_01'),
                  by_t('BAUSTEIN.Z2_02'),
                  by_t('BAUSTEIN.Z2_03'),
                  by_t('BAUSTEIN.Z2_04'),
                  by_t('BAUSTEIN.Z2_05'),
                  by_t('BAUSTEIN.Z2_06'),
                  by_t('BAUSTEIN.Z2_07'),
                  by_t('BAUSTEIN.Z2_08'),
                  by_t('BAUSTEIN.Z2_09'),
                  by_t('BAUSTEIN.Z2_10'),
                  by_t('BAUSTEIN.Z2_11'),
                  by_t('BAUSTEIN.Z2_12'),
                  by_t('BAUSTEIN.Z2_13'),
                  by_t('BAUSTEIN.Z2_14'),
                  by_t('BAUSTEIN.Z2_15'),
                  by_t('BAUSTEIN.Z2_16'),
                  by_t('BAUSTEIN.Z2_17'),
                  by_t('BAUSTEIN.Z2_18'),
                  by_t('BAUSTEIN.Z2_19'),
                  by_t('BAUSTEIN.Z2_20'),
                  by_t('BAUSTEIN.Z2_21'),
                  by_t('BAUSTEIN.Z2_22'),
                  by_t('BAUSTEIN.Z2_23'),
                  by_t('BAUSTEIN.Z2_24'),
                  by_t('BAUSTEIN.Z2_25'),
                  by_t('BAUSTEIN.Z2_26'),
                  by_t('BAUSTEIN.Z2_27'),
                  by_t('BAUSTEIN.Z2_28'),
                  by_t('BAUSTEIN.Z2_29'),
                  by_t('BAUSTEIN.Z2_30'),
                  by_t('BAUSTEIN.Z2_31'),
                  by_t('BAUSTEIN.Z2_32'),
                  by_t('BAUSTEIN.Z2_33'),
                  by_t('BAUSTEIN.Z2_34'),
                  by_t('BAUSTEIN.Z2_35')),
              'hinweise' => array(
                  by_t('BAUSTEIN.S2_H1'),
                  by_t('BAUSTEIN.S2_H2'),
                  by_t('BAUSTEIN.S2_H3'),
                  by_t('BAUSTEIN.S2_H4'),
                  by_t('BAUSTEIN.S2_H5'),
                  by_t('BAUSTEIN.S2_H6'),
                  by_t('BAUSTEIN.S2_H7'))),
        array('kopf' => 'BYD Autos Fahrzeug', 'bild' => 'einbindung_loxone_fahrzeug.png',
              'schritte' => array(
                  by_t('BAUSTEIN.S3_SCHRITT1'),
                  by_t('BAUSTEIN.S3_SCHRITT2'),
                  by_t('BAUSTEIN.S3_SCHRITT3'),
                  by_t('BAUSTEIN.S3_SCHRITT4'),
                  sprintf(by_t('BAUSTEIN.S3_SCHRITT5'), by_t('REITER.LOG'))),
              'zeilen' => array(
                  by_t('BAUSTEIN.Z3_01'),
                  by_t('BAUSTEIN.Z3_02'),
                  by_t('BAUSTEIN.Z3_03'),
                  by_t('BAUSTEIN.Z3_04'),
                  by_t('BAUSTEIN.Z3_05'),
                  by_t('BAUSTEIN.Z3_06'),
                  by_t('BAUSTEIN.Z3_07'),
                  by_t('BAUSTEIN.Z3_08'),
                  by_t('BAUSTEIN.Z3_09'),
                  by_t('BAUSTEIN.Z3_10'),
                  by_t('BAUSTEIN.Z3_11'),
                  by_t('BAUSTEIN.Z3_12'),
                  by_t('BAUSTEIN.Z3_13'),
                  by_t('BAUSTEIN.Z3_14'),
                  by_t('BAUSTEIN.Z3_15'),
                  by_t('BAUSTEIN.Z3_16'),
                  by_t('BAUSTEIN.Z3_17'),
                  by_t('BAUSTEIN.Z3_18'),
                  by_t('BAUSTEIN.Z3_19'),
                  by_t('BAUSTEIN.Z3_20'),
                  by_t('BAUSTEIN.Z3_21'),
                  by_t('BAUSTEIN.Z3_22'),
                  by_t('BAUSTEIN.Z3_23'),
                  by_t('BAUSTEIN.Z3_24'),
                  by_t('BAUSTEIN.Z3_25'),
                  by_t('BAUSTEIN.Z3_26'),
                  by_t('BAUSTEIN.Z3_27'),
                  by_t('BAUSTEIN.Z3_28')),
              'hinweise' => array(
                  by_t('BAUSTEIN.S3_H1'),
                  by_t('BAUSTEIN.S3_H2'),
                  by_t('BAUSTEIN.S3_H3'),
                  sprintf(by_t('BAUSTEIN.S3_H4'), by_t('EINST.L_GEFAHR_EIN')))),
        array('kopf' => 'BYD Autos Werte', 'bild' => 'einbindung_loxone_werte.png',
              'schritte' => array(
                  by_t('BAUSTEIN.S4_SCHRITT1'),
                  by_t('BAUSTEIN.S4_SCHRITT2'),
                  by_t('BAUSTEIN.S4_SCHRITT3')),
              'zeilen' => array(
                  by_t('BAUSTEIN.Z4_01'),
                  by_t('BAUSTEIN.Z4_02'),
                  by_t('BAUSTEIN.Z4_03'),
                  by_t('BAUSTEIN.Z4_04'),
                  by_t('BAUSTEIN.Z4_05'),
                  by_t('BAUSTEIN.Z4_06'),
                  by_t('BAUSTEIN.Z4_07'),
                  by_t('BAUSTEIN.Z4_08'),
                  by_t('BAUSTEIN.Z4_09'),
                  by_t('BAUSTEIN.Z4_10'),
                  by_t('BAUSTEIN.Z4_11'),
                  by_t('BAUSTEIN.Z4_12'),
                  by_t('BAUSTEIN.Z4_13'),
                  by_t('BAUSTEIN.Z4_14'),
                  by_t('BAUSTEIN.Z4_15'),
                  by_t('BAUSTEIN.Z4_16'),
                  by_t('BAUSTEIN.Z4_17'),
                  by_t('BAUSTEIN.Z4_18'),
                  by_t('BAUSTEIN.Z4_19'),
                  by_t('BAUSTEIN.Z4_20'),
                  by_t('BAUSTEIN.Z4_21'),
                  by_t('BAUSTEIN.Z4_22')),
              'hinweise' => array(
                  by_t('BAUSTEIN.S4_H1'),
                  by_t('BAUSTEIN.S4_H2'),
                  by_t('BAUSTEIN.S4_H3'),
                  by_t('BAUSTEIN.S4_H4'))),
    );
}
?>

<div class="sm-step"><b><?= by_e(by_t('LOX.S8_TITEL')) ?></b><br>
<?= by_t('LOX.S8_TEXT') ?>
<?php foreach (by_bausteinseiten() as $by_bs) { ?>
<h4 class="sm-h4"><?= by_e($by_bs['kopf']) ?></h4>
<div class="sm-hinweis"><b><?= by_e(by_t('BAUSTEIN.SCHRITTE_TITEL')) ?></b>
<ol class="sm-schritte">
<?php foreach ($by_bs['schritte'] as $by_bx) { ?>
<li><?= by_e($by_bx) ?></li>
<?php } ?>
</ol></div>
<div class="sm-breit">
<table class="sm-tbl">
<tr><th>#</th><th><?= by_e(by_t('LOX.T_BAUSTEIN')) ?></th><th><?= by_e(by_t('LOX.T_NAMENSVORSCHLAG')) ?></th>
    <th><?= by_e(by_t('LOX.T_PARAMETER')) ?></th><th><?= by_e(by_t('LOX.T_EINGAENGE')) ?></th></tr>
<?php foreach ($by_bs['zeilen'] as $by_i => $by_bz) {
    $by_c = array_pad(explode(' | ', $by_bz, 4), 4, ''); ?>
<tr><td><?= (int) $by_i + 1 ?></td><td><?= by_e($by_c[0]) ?></td><td><?= by_e($by_c[1]) ?></td>
    <td><?= by_e($by_c[2]) ?></td><td><?= by_e($by_c[3]) ?></td></tr>
<?php } ?>
</table>
</div>
<div class="sm-warnung"><b><?= by_e(by_t('BAUSTEIN.HINWEISE_TITEL')) ?></b>
<ul class="sm-schritte">
<?php foreach ($by_bs['hinweise'] as $by_bx) { ?>
<li><?= by_e($by_bx) ?></li>
<?php } ?>
</ul></div>
<figure class="sm-bild">
<img src="<?= by_e($by_bs['bild']) ?>" alt="<?= by_e(by_t('LOX.BILD_ALT')) ?>" loading="lazy">
<figcaption><?= by_e(sprintf(by_t('LOX.BILD_UNTERSCHRIFT'), $by_bs['kopf'])) ?></figcaption>
</figure>
<div class="sm-hilfe"><?= by_t('LOX.MUSTERPROJEKT') ?></div>
<?php } ?>
</div>

<div class="sm-step"><b><?= by_e(by_t('LOX.S9_TITEL')) ?></b><br>
<?= by_t('LOX.S9_TEXT') ?>
<div class="sm-breit">
<table class="sm-tbl">
<tr><th><?= by_e(by_t('LOX.T_PRUEFUNG')) ?></th><th><?= by_e(by_t('LOX.T_ERWARTUNG')) ?></th></tr>
<tr><td><span class="sm-mono"><?= by_e($by_basis) ?>?token=<?= by_e($by_token) ?>&amp;aktion=status</span></td>
    <td><span class="sm-mono">BYD;OK=1;SOC=...</span></td></tr>
<tr><td><span class="sm-mono"><?= by_e($by_basis) ?>?selftest=1&amp;token=<?= by_e($by_token) ?></span></td>
    <td><span class="sm-mono">SELFTEST;OK=1;TOKEN=OK</span></td></tr>
<tr><td><span class="sm-mono"><?= by_e($by_basis) ?>?aktion=status</span></td>
    <td><span class="sm-mono">BYD;OK=0;GRUND=TOKEN</span> (HTTP 403)</td></tr>
<tr><td><span class="sm-mono"><?= by_e($by_basis) ?>?token=<?= by_e($by_token) ?>&amp;aktion=quatsch</span></td>
    <td><span class="sm-mono">BYD;OK=0;GRUND=UNBEKANNTE_AKTION</span> (HTTP 400)</td></tr>
</table>
</div>
</div>
</div>

<!-- ================= Reiter: Ladevorgänge ================= -->
<div class="sm-seite<?= $by_tab === 'tab-ladungen' ? ' sm-active' : '' ?>" id="tab-ladungen">
<h2><?= by_e(by_t('LADUNG.H_TITEL')) ?></h2>
<p class="sm-hilfe"><?= by_t('LADUNG.ERKLAERUNG') ?></p>
<!-- BYD-b1: grau wie die Vorlage-Knoepfe - ein Download, der nichts
     veraendert. Eine Legende fuer den Reiter, sie nennt genau diese Farbe. -->
<div class="sm-legende">
<span><i class="sm-punkt sm-b-technik"></i> <?= by_t('LEGENDE.TECHNIK') ?></span>
</div>
<div class="sm-knopfreihe">
  <form action="index.php" method="post">
    <input data-role="none" type="hidden" name="formular" value="ladungen">
    <input data-role="none" type="hidden" name="formtoken" value="<?= by_e($by_ftoken) ?>">
    <input data-role="none" type="hidden" name="activetab" value="tab-ladungen">
    <button data-role="none" class="sm-btn sm-b-technik" type="submit" name="ladungen_csv" value="1"><?= by_e(by_t('LADUNG.K_CSV')) ?></button>
  </form>
</div>
<p class="sm-hilfe"><?= by_t('LADUNG.H_CSV') ?></p>
<?php
$by_ladungen = by_ladungen_lesen(200);
if (!$by_ladungen) { ?>
<div class="sm-hinweis"><?= by_t('LADUNG.LEER') ?></div>
<?php } else { ?>
<div class="sm-kacheln">
<?php
/* Die Zusammenfassung urteilt ueber eine Menge - also wird zuerst geprueft,
   ob die Menge leer ist. Und gerechnet wird nur ueber die Zeilen, die die
   Zutat wirklich tragen: eine Summe ueber Ladevorgaenge ohne kWh waere eine
   Zahl, die aussieht wie eine Messung. Wie viele Zeilen eingegangen sind,
   steht daneben. */
$by_mit_kwh = array_values(array_filter($by_ladungen, function ($x) {
    return $x['kwh'] !== null;
}));
$by_summe = 0.0;
foreach ($by_mit_kwh as $by_x) { $by_summe += $by_x['kwh']; }
?>
  <div class="sm-kachel"><?= by_e(by_t('LADUNG.K_ANZAHL')) ?>
    <b><?= count($by_ladungen) ?></b>
    <span class="sm-hilfe"><?= by_e(by_t('LADUNG.K_ANZAHL_H')) ?></span>
  </div>
  <div class="sm-kachel"><?= by_e(by_t('LADUNG.K_SUMME')) ?>
    <b><?= count($by_mit_kwh) ? by_e(number_format($by_summe, 1, ',', '.')) . ' kWh' : '&ndash;' ?></b>
    <span class="sm-hilfe"><?= sprintf(by_e(by_t('LADUNG.K_SUMME_H')), count($by_mit_kwh), count($by_ladungen)) ?></span>
  </div>
</div>
<div class="sm-breit">
<table class="sm-tbl">
<tr><th><?= by_e(by_t('ALLG.FAHRZEUG')) ?></th><th><?= by_e(by_t('LADUNG.T_START')) ?></th>
    <th><?= by_e(by_t('LADUNG.T_ENDE')) ?></th><th><?= by_e(by_t('LADUNG.T_DAUER')) ?></th>
    <th><?= by_e(by_t('LADUNG.T_SOC')) ?></th><th><?= by_e(by_t('LADUNG.T_KWH')) ?></th>
    <th><?= by_e(by_t('LADUNG.T_KM')) ?></th>
    <th><?= by_e(by_t('LADUNG.T_KOSTEN')) ?></th><th><?= by_e(by_t('LADUNG.T_PREIS')) ?></th></tr>
<?php foreach ($by_ladungen as $by_l) { ?>
<tr><td><?= by_e($by_l['fahrzeug']) ?></td>
    <td><?= by_e(date('d.m.Y H:i', $by_l['start'])) ?></td>
    <td><?= by_e(date('H:i', $by_l['ende'])) ?></td>
    <td><?= $by_l['dauer'] === null ? '&ndash;' : (int) $by_l['dauer'] . ' min' ?></td>
    <td><?= $by_l['soc_start'] === null ? '&ndash;'
        : by_e(rtrim(rtrim(number_format($by_l['soc_start'], 1, ',', ''), '0'), ',')) . ' &rarr; '
        . by_e(rtrim(rtrim(number_format($by_l['soc_ende'], 1, ',', ''), '0'), ',')) . ' %' ?></td>
    <td><?= $by_l['kwh'] === null ? '&ndash;' : by_e(number_format($by_l['kwh'], 2, ',', '')) ?></td>
    <td><?= $by_l['km'] === null ? '&ndash;' : by_e(number_format($by_l['km'], 0, ',', '.')) ?></td>
    <td><?= $by_l['kosten'] === null ? '&ndash;' : by_e(number_format($by_l['kosten'], 2, ',', '')) . ' &euro;' ?></td>
    <td><?= $by_l['preis'] === null ? '&ndash;' : by_e(number_format($by_l['preis'], 1, ',', '')) . ' ct' ?></td></tr>
<?php } ?>
</table>
</div>
<p class="sm-hilfe"><?= by_t('LADUNG.GENAUIGKEIT') ?></p>
<?php } ?>
</div>

<!-- ================= Reiter: Test ================= -->
<div class="sm-seite<?= $by_tab === 'tab-test' ? ' sm-active' : '' ?>" id="tab-test">
<h2><?= by_e(by_t('TEST.H_SELBSTPRUEFUNG')) ?></h2>
<p class="sm-hilfe"><?= by_t('TEST.EINLEITUNG') ?></p>
<p><b>@@BY_BILANZ_SATZ@@</b></p>
<table class="sm-tbl">
<tr><th style="width:36px;">&nbsp;</th><th><?= by_e(by_t('TEST.T_FRAGE')) ?></th><th><?= by_e(by_t('TEST.T_BEFUND')) ?></th></tr>
<?php foreach ($by_pruefungen as $by_z) { echo by_pruefzeile_html($by_z) . "\n"; } ?>
@@BY_MERKMAL_ZEILE@@
</table>
<p class="sm-hilfe"><?= by_t('TEST.LEGENDE_PUNKT') ?></p>

<div class="sm-legende">
<span><i class="sm-punkt sm-b-lesen"></i> <?= by_t('LEGENDE.LESEN') ?></span>
<span><i class="sm-punkt sm-b-technik"></i> <?= by_t('LEGENDE.TECHNIK') ?></span>
<span><i class="sm-punkt sm-b-aktion"></i> <?= by_t('LEGENDE.AKTION') ?></span>
</div>

<h3><?= by_e(by_t('TEST.H_LESEN')) ?></h3>
<div class="sm-knopfreihe">
  <a data-role="none" class="sm-btn sm-b-lesen" href="<?= by_e($by_basis) ?>?token=<?= by_e($by_token) ?>&amp;aktion=status&amp;fahrzeug=1" target="_blank"><?= by_e(by_t('TEST.K_STATUS')) ?></a>
  <a data-role="none" class="sm-btn sm-b-lesen" href="<?= by_e($by_basis) ?>?token=<?= by_e($by_token) ?>&amp;aktion=position&amp;fahrzeug=1" target="_blank"><?= by_e(by_t('TEST.K_POSITION')) ?></a>
  <a data-role="none" class="sm-btn sm-b-lesen" href="<?= by_e($by_basis) ?>?token=<?= by_e($by_token) ?>&amp;aktion=fahrzeuge" target="_blank"><?= by_e(by_t('TEST.K_FAHRZEUGE')) ?></a>
  <a data-role="none" class="sm-btn sm-b-lesen" href="<?= by_e($by_basis) ?>?selftest=1&amp;token=<?= by_e($by_token) ?>" target="_blank"><?= by_e(by_t('TEST.K_SELFTEST')) ?></a>
</div>

<h3><?= by_e(by_t('TEST.H_TECHNIK')) ?></h3>
<div class="sm-knopfreihe">
  <form action="index.php" method="post">
    <input data-role="none" type="hidden" name="formular" value="selbsttest">
    <input data-role="none" type="hidden" name="formtoken" value="<?= by_e($by_ftoken) ?>">
    <input data-role="none" type="hidden" name="activetab" value="tab-test">
    <button data-role="none" class="sm-btn sm-b-technik" type="submit"><?= by_e(by_t('TEST.K_SELBSTTEST')) ?></button>
  </form>
  <form action="index.php" method="post">
    <input data-role="none" type="hidden" name="formular" value="test">
    <input data-role="none" type="hidden" name="formtoken" value="<?= by_e($by_ftoken) ?>">
    <input data-role="none" type="hidden" name="activetab" value="tab-test">
    <button data-role="none" class="sm-btn sm-b-technik" type="submit" name="test" value="endpunkt"><?= by_e(by_t('TEST.K_ENDPUNKT')) ?></button>
  </form>
  <form action="index.php" method="post">
    <input data-role="none" type="hidden" name="formular" value="test">
    <input data-role="none" type="hidden" name="formtoken" value="<?= by_e($by_ftoken) ?>">
    <input data-role="none" type="hidden" name="activetab" value="tab-test">
    <button data-role="none" class="sm-btn sm-b-technik" type="submit" name="test" value="felder"><?= by_e(by_t('TEST.K_FELDER')) ?></button>
  </form>
  <a data-role="none" class="sm-btn sm-b-technik" href="<?= by_e($by_basis) ?>?token=<?= by_e($by_token) ?>&amp;aktion=json" target="_blank"><?= by_e(by_t('TEST.K_JSON')) ?></a>
  <a data-role="none" class="sm-btn sm-b-technik" href="index.php?form=test&amp;rohdaten=1"><?= by_e(by_t('TEST.K_ROH')) ?></a>
</div>
<p class="sm-hilfe"><?= by_t('TEST.H_FELDER_ERKLAERUNG') ?></p>
<?php if ($by_ausgabe !== '') { ?>
<div class="sm-pre"><?= by_e($by_ausgabe) ?></div>
<?php } ?>

<?php
/* Die Rohdaten der Gegenstelle - mit den ECHTEN Feldnamen.
 *
 * Bis 0.9.0 versprach der Knopf "Rohdaten als JSON ansehen" genau das und
 * zeigte aktion=json, also das bereits umgesetzte Abbild mit den Namen
 * dieses Plugins. by_rohdaten() gab es, aufgerufen hat sie niemand.
 * Gefunden mit Werkzeuge/tote_helfer.py am 20.08.2026.
 *
 * Die Anzeige gibt es NUR hier im angemeldeten Bereich: bin/byd.py legt
 * rohdaten.json mit Rechten 0600 ab, weil Fahrzeugkennung und Standort
 * darin stehen. Ueber den tokengeschuetzten Endpunkt, der im
 * unangemeldeten Bereich liegt, geht sie deshalb nicht hinaus. */
if (isset($_GET['rohdaten'])) {
    $by_roh = by_rohdaten();
    echo '<h3>' . by_e(by_t('TEST.H_ROHDATEN')) . '</h3>';
    echo '<div class="sm-warnung">' . by_t('TEST.ROHDATEN_WARNUNG') . '</div>';
    if (!$by_roh) {
        echo '<div class="sm-hinweis">' . by_t('TEST.ROHDATEN_LEER') . '</div>';
    } else {
        echo '<p class="sm-hilfe">' . sprintf(by_t('TEST.ROHDATEN_STAND'),
            by_e(date('d.m.Y H:i:s', (int) (isset($by_roh['ts']) ? $by_roh['ts'] : 0)))) . '</p>';
        echo '<div class="sm-pre" style="max-height:520px;">'
           . by_e(json_encode(isset($by_roh['roh']) ? $by_roh['roh'] : $by_roh,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))
           . '</div>';
    }
}
?>

<h3><?= by_e(by_t('TEST.H_ANSAGE')) ?></h3>
<p class="sm-hilfe"><?= by_e(by_t('TEST.ANSAGE_TEST_TEXT')) ?></p>
<div class="sm-knopfreihe">
  <form action="index.php" method="post">
    <input data-role="none" type="hidden" name="formular" value="ansage">
    <input data-role="none" type="hidden" name="formtoken" value="<?= by_e($by_ftoken) ?>">
    <input data-role="none" type="hidden" name="activetab" value="tab-test">
    <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="ansage_test" value="1"><?= by_e(by_t('TEST.K_ANSAGE_TEST')) ?></button>
<?php /* Welle Mehrfach-Ziele (Sprachmodul 1.2.1): je weiteres Ziel ein Knopf "Testansage an Ziel n (Geraet (Plugin))";
   ohne weitere Ziele nichts. */
if (by_mit_zielen()) { echo ansage_testknoepfe_html(by_tts(), by_ansage_k(), array('klasse' => 'sm-btn sm-b-aktion')); } ?>
  </form>
<?= by_ansage_lage_html() ?>
</div>

<h3><?= by_e(by_t('TEST.H_SCHALTEN')) ?></h3>
<div class="sm-warnung"><?= by_t('TEST.SCHALTEN_WARNUNG') ?></div>
<?php if (empty($by_cfg['steuerung_ein'])) { ?>
<div class="sm-hinweis"><?= by_t('TEST.SCHALTEN_GESPERRT') ?></div>
<?php } ?>
<?php if (empty($by_cfg['gefahr_ein'])) { /* Welle Bild 17 (0.9.26): zweiter Haken */ ?>
<div class="sm-hinweis"><?= by_e(by_t('TEST.SCHALTEN_EINGRIFF_GESPERRT')) ?></div>
<?php } ?>
<form action="index.php" method="post">
<input data-role="none" type="hidden" name="formular" value="test">
<input data-role="none" type="hidden" name="formtoken" value="<?= by_e($by_ftoken) ?>">
<input data-role="none" type="hidden" name="activetab" value="tab-test">
<div class="sm-feld">
  <label for="test_fahrzeug"><?= by_e(by_t('TEST.L_FAHRZEUG')) ?></label>
  <select data-role="none" class="sm-auswahl" id="test_fahrzeug" name="test_fahrzeug">
<?php if (!$by_fahrzeuge) { ?>
    <option value="1">1</option>
<?php } else { foreach ($by_fahrzeuge as $by_nr => $by_fz) { ?>
    <option value="<?= by_e($by_nr) ?>"><?= by_e($by_nr . ' - ' . trim($by_fz['marke'] . ' ' . $by_fz['modell'])) ?></option>
<?php } } ?>
  </select>
  <div class="sm-hilfe"><?= by_t('TEST.H_FAHRZEUG') ?></div>
</div>
<div class="sm-feld">
  <label for="test_temp"><?= by_e(by_t('TEST.L_TEMP')) ?></label>
  <input data-role="none" type="text" id="test_temp" name="test_temp" value="<?= (int) $by_cfg['temp_min'] ?>">
  <div class="sm-hilfe"><?= by_t('TEST.H_TEMP') ?></div>
</div>
<div class="sm-feld">
  <label for="test_minuten"><?= by_e(by_t('TEST.L_MINUTEN')) ?></label>
  <input data-role="none" type="number" id="test_minuten" name="test_minuten" value="" min="1" max="60">
  <div class="sm-hilfe"><?= by_t('TEST.H_MINUTEN') ?></div>
</div>
<div class="sm-feld">
  <label for="test_stufe"><?= by_e(by_t('TEST.L_STUFE')) ?></label>
  <select data-role="none" class="sm-auswahl" id="test_stufe" name="test_stufe">
    <option value="0">0 &ndash; <?= by_e(by_t('ALLG.AUS')) ?></option>
    <option value="1">1</option>
    <option value="2">2</option>
    <option value="3">3</option>
  </select>
  <div class="sm-hilfe"><?= by_t('TEST.H_STUFE') ?></div>
</div>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="test_probe" value="1">
    <?= by_e(by_t('TEST.L_PROBE')) ?>
  </label>
  <div class="sm-hilfe"><?= by_t('TEST.H_PROBE') ?></div>
</div>
<div class="sm-knopfreihe">
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="test" value="abruf"><?= by_e(by_t('TEST.K_ABRUF')) ?></button>
<?php foreach (by_befehle() as $by_aktion => $by_eig) { if ($by_aktion === 'abruf') { continue; } ?>
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="test" value="<?= by_e($by_aktion) ?>"><?= by_e(by_klartext(by_t($by_eig['bez']))) ?></button>
<?php } ?>
</div>
</form>

<div class="sm-warnung"><b><?= by_e(by_t('TEST.H_UNGEPRUEFT')) ?></b><br><?= by_t('TEST.UNGEPRUEFT') ?></div>
</div>

<!-- ================= Reiter: Logdateien ================= -->
<div class="sm-seite<?= $by_tab === 'tab-log' ? ' sm-active' : '' ?>" id="tab-log">
<?php /* Gruppe 42: Protokoll der Befehlsbruecke und Fehlerausgabe des Waechters (je die letzten 40 Zeilen). */
foreach (array('befehle_start.log' => 'G42.LOG_BRUECKE', 'cron.err' => 'G42.LOG_CRONERR') as $by_lf => $by_lt) {
    $by_lp = $by_p['logdir'] . '/' . $by_lf;
    if (is_file($by_lp) && filesize($by_lp) > 0) { ?>
<h3><?= by_e(by_t($by_lt)) ?></h3>
<pre class="sm-mono"><?= by_e(implode("\n", by_log_ende($by_lp, 40))) ?></pre>
<?php } } ?>
<h2><?= by_e(by_t('LOG.H_TITEL')) ?></h2>
<?php
if (class_exists('LBWeb', false) && method_exists('LBWeb', 'loglist_html')) {
    echo LBWeb::loglist_html();
}
?>
<p class="sm-hilfe"><?= by_t('LOG.ERKLAERUNG') ?><br>
<span class="sm-mono"><?= by_e($by_p['log']) ?></span></p>
<?php if ($by_logzeilen) { ?>
<div class="sm-log"><?= by_e(implode("\n", $by_logzeilen)) ?></div>
<?php } else { ?>
<div class="sm-hinweis"><?= by_t('LOG.LEER') ?></div>
<?php } ?>
<div class="sm-legende">
<span><i class="sm-punkt sm-b-aktion"></i> <?= by_t('LEGENDE.AKTION_LOG') ?></span>
</div>
<div class="sm-knopfreihe">
  <form action="index.php" method="post">
    <input data-role="none" type="hidden" name="formular" value="log">
    <input data-role="none" type="hidden" name="log_leeren" value="1">
    <input data-role="none" type="hidden" name="formtoken" value="<?= by_e($by_ftoken) ?>">
    <input data-role="none" type="hidden" name="activetab" value="tab-log">
    <label style="display:inline-flex;align-items:center;gap:8px;margin-right:10px;">
      <input data-role="none" type="checkbox" name="log_bestaetigt" value="1">
      <?= by_e(by_t('LOG.L_BESTAETIGEN')) ?>
    </label>
    <button data-role="none" class="sm-btn sm-b-aktion" type="submit"><?= by_e(by_t('LOG.K_LEEREN')) ?></button>
  </form>
</div>
<p class="sm-hilfe"><?= by_t('LOG.H_BESTAETIGEN') ?></p>
</div>

</div><!-- /sm-wrap -->

<script>
(function () {
	var reiter = document.querySelectorAll('.sm-tab');
	function zeige(id) {
		reiter.forEach(function (r) { r.classList.toggle('sm-active', r.dataset.ziel === id); });
		document.querySelectorAll('.sm-seite').forEach(function (s) { s.classList.toggle('sm-active', s.id === id); });
		document.querySelectorAll('input[name="activetab"]').forEach(function (f) { f.value = id; });
		if (history.replaceState) { history.replaceState(null, '', 'index.php?form=' + id.replace('tab-', '')); }
	}
	reiter.forEach(function (r) {
		r.addEventListener('click', function (e) { e.preventDefault(); zeige(r.dataset.ziel); });
	});
	// Der Server hat sm-active bereits gesetzt; dieser Aufruf richtet nur die
	// versteckten activetab-Felder aus und ist ansonsten wirkungslos.
	zeige(<?= json_encode($by_tab) ?>);
})();
</script>
<script src="beschriftung.js?v=<?= (int) @filemtime(__DIR__ . '/beschriftung.js') ?>" defer></script>
<?php
echo by_merkmal_einsetzen((string) ob_get_clean(), $by_pruefungen);
if ($by_rahmen) {
    LBWeb::lbfooter();
}
