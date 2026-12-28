<?php
/** Schaubild der Linie: was gezeigt und bedient wird. Zeichnen, Pruefen und Senden macht schaubild.php. */
if (!function_exists('by_config')) {
    $by_sb = basename(dirname(__DIR__)) === 'plugins' ? dirname(__DIR__, 3) . '/html/plugins/' . basename(__DIR__) : dirname(__DIR__) . '/html';
    require_once $by_sb . '/by_lib.php';
}
if (PHP_SAPI !== 'cli' && realpath((string) $_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) { http_response_code(403); exit; }

if (!function_exists('by_schaubild')) {

/** Eine gespeicherte Zahl oder null. */
function by_schaubild_zahl(array $f, $k)
{
    return isset($f[$k]) && is_numeric($f[$k]) && is_finite((float) $f[$k]) ? $f[$k] + 0 : null;
}

/** 1, 0 oder null (keine Angabe). */
function by_schaubild_ja(array $f, $k)
{
    $w = by_schaubild_zahl($f, $k);
    return $w === null || ($w != 0 && $w != 1) ? null : (int) $w;
}

function by_schaubild_mit($wert, $einheit, $stellen = 0)
{
    return schaubild_mit($wert, array('einheit' => $einheit, 'stellen' => $stellen), array('t' => 'by_t'));
}

function by_schaubild_uhr($ts)
{
    return date(date('Ymd', $ts) === date('Ymd') ? 'H:i' : 'd.m. H:i', $ts);
}
function by_schaubild_stand() { $l = by_loxone(); return isset($l['ts']) && is_numeric($l['ts']) && $l['ts'] > 0 ? (int) $l['ts'] : null; }

function by_schaubild_takt(array $c) { return is_numeric($c['intervall']) ? (int) $c['intervall'] : 300; }

/** Die Fahrzeuge des Abbilds in einheitlicher Form, Schluessel = feste Nummer. Tueren, Fenster und Schloesser meldet
 *  BYD nur als Kennzahl ohne Bedeutung; sie bleiben ohne Angabe. */
function by_schaubild_fahrzeuge(array $c)
{
    $aus = array();
    $leer = array('vl' => null, 'vr' => null, 'hl' => null, 'hr' => null, 'haube' => null, 'klappe' => null);
    $stand = by_schaubild_stand();
    foreach (by_fahrzeuge() as $nr => $f) {
        if (!is_array($f)) { continue; }
        $z = function ($k) use ($f) { return by_schaubild_zahl($f, $k); };
        $j = function ($k) use ($f) { return by_schaubild_ja($f, $k); };
        $modell = isset($f['modell']) && is_scalar($f['modell']) ? trim((string) $f['modell']) : '';
        $name = isset($f['name']) && is_scalar($f['name']) ? trim((string) $f['name']) : '';
        $rest = $z('RESTMIN');
        $mehr = array();
        if ($z('INNENTEMP') !== null) { $mehr[] = array(by_t('BILD.W_INNEN'), by_schaubild_mit($z('INNENTEMP'), '°C', 1)); }
        if ($z('VERBRBYD') !== null) { $mehr[] = array(by_t('BILD.W_VERBRAUCH'), by_schaubild_mit($z('VERBRBYD'), 'kWh/100 km', 1)); }
        $aus[(int) $nr] = array(
            'name' => $name !== '' ? $name : ($modell !== '' ? $modell : sprintf(by_t('BILD.FAHRZEUG'), (int) $nr)), 'modell' => $modell,
            'ok' => !isset($f['ok']) || (int) $f['ok'] === 1, 'erreichbar' => null,
            'soc' => $z('SOC'), 'tank' => null, 'grenze' => null, 'reichweite' => $z('REICHW'), 'reichweite_gesamt' => null,
            'laedt' => $j('LAEDT'), 'leistung' => null, 'fertig' => $rest !== null && $rest > 0 && $stand ? $stand + 60 * (int) $rest : null,
            'klima' => null, 'zieltemp' => null, 'aussen' => null, 'km' => $z('KM'),
            'fahrzeug' => by_schaubild_oben($leer, $leer, null, $j('KABEL'), $j('LAEDT')), 'weitere' => '', 'mehr' => $mehr);
    }
    ksort($aus);
    return $aus;
}

function by_schaubild_verlauf($nr)
{
    $p = array();
    for ($i = 6; $i >= 0; $i--) {
        foreach (by_verlauf_lesen($nr, date('Ymd', strtotime('today -' . $i . ' days'))) as $x) { $p[] = array($x[0], $x[1]); }
    }
    return $p;
}

function by_schaubild_hinweis(array $c) { return ''; }

/** Die Ladevorgaenge der letzten sieben Tage, dazu die Ladeempfehlung nach Strompreis, wenn sie eingeschaltet ist. */
function by_schaubild_weitere(array $alle, array $c)
{
    if (!$alle) { return array(); }
    $von = strtotime('today -6 days');
    $spuren = array();
    $alleladungen = by_ladungen_lesen(400);
    foreach ($alle as $nr => $x) {
        $s = array();
        $kwh = 0;
        foreach ($alleladungen as $l) {
            if ((string) $l['fahrzeug'] !== (string) $nr || $l['ende'] < $von) { continue; }
            $t = array();
            if ($l['soc_start'] !== null && $l['soc_ende'] !== null) { $t[] = sprintf(by_t('BILD.VON_BIS'), round($l['soc_start']), round($l['soc_ende'])); }
            if ($l['kwh'] !== null) { $t[] = by_schaubild_mit($l['kwh'], 'kWh', 1); $kwh += $l['kwh']; }
            if ($l['kosten'] !== null) { $t[] = by_schaubild_mit($l['kosten'], '€', 2); }
            $s[] = array('von' => $l['start'], 'bis' => $l['ende'], 'art' => $nr - 1, 'text' => implode(', ', $t));
        }
        if ($s) { $spuren[] = array('name' => $x['name'], 'unter' => $kwh > 0 ? by_schaubild_mit($kwh, 'kWh', 1) : '', 'strecken' => array_reverse($s)); }
    }
    $text = '';
    $e = empty($c['preisempf_ein']) ? array() : by_preisempfehlung_stand();
    if (isset($e['ts'], $e['wert']) && is_numeric($e['ts']) && time() - $e['ts'] < 1200) {
        $r = isset($e['rang'], $e['von']) && is_numeric($e['rang']) && is_numeric($e['von']) ? array((int) $e['rang'], (int) $e['von']) : array(0, 0);
        $text = $r[0] > 0 && in_array($e['wert'], array(0, 1), true) ? sprintf(by_t($e['wert'] === 1 ? 'BILD.PREIS_JA' : 'BILD.PREIS_NEIN'), $r[0], $r[1]) : by_t('BILD.PREIS_OHNE');
    }
    return array(array('art' => 'zeitleiste', 'id' => 'ladungen', 'titel' => by_t('BILD.T_LADUNGEN'), 'text' => $text, 'von' => $von, 'bis' => strtotime('tomorrow'), 'jetzt' => time(),
                       'spuren' => $spuren, 'legende' => array(), 'leer' => by_t('BILD.L_LADUNGEN')));
}

function by_schaubild_regler($nr, array $x, array $c)
{
    if ($nr < 1 || $nr > 9) { return array(); }
    $r = array();
    $still = array('rueckmeldung' => false);
    $r[] = by_schaubild_ein_regler($nr, 'klima_an', by_t('BILD.R_KLIMA_AN'), 'klima_start&temp={w}', $c, $still + array('einheit' => '°C', 'stellen' => 1, 'schritt' => 0.5,
        'min' => (float) $c['temp_min'], 'max' => (float) $c['temp_max'], 'anfang' => max((float) $c['temp_min'], min((float) $c['temp_max'], 21))));
    $r[] = by_schaubild_ein_regler($nr, 'klima_aus', by_t('BILD.R_KLIMA_AUS'), 'klima_stop', $c, $still);
    $r[] = by_schaubild_ein_regler($nr, 'sitzklima', by_t('BILD.R_SITZKLIMA'), 'sitzklima&stufe={w}', $c, $still + array('anfang' => 0));
    $r[] = by_schaubild_ein_regler($nr, 'batterieheizung', by_t('BILD.R_BATTHEIZ'), 'batterieheizung&stufe={w}', $c, $still + array('anfang' => 0));
    $r[] = by_schaubild_ein_regler($nr, 'fenster_zu', by_t('BILD.R_FENSTER'), 'fenster_zu', $c, $still);
    $r[] = by_schaubild_ein_regler($nr, 'verriegeln', by_t('BILD.R_ZU'), 'verriegeln', $c, $still + array('gefahr' => true, 'frage' => sprintf(by_t('BILD.F_ZU'), $x['name'])));
    $r[] = by_schaubild_ein_regler($nr, 'entriegeln', by_t('BILD.R_AUF'), 'entriegeln', $c, $still + array('gefahr' => true, 'frage' => sprintf(by_t('BILD.F_AUF'), $x['name'])));
    return $r;
}

/** Was den Befehl jetzt aufhielte, in der Reihenfolge von by_befehl_annehmen() und des Dienstes. */
function by_schaubild_sperre($befehl, $wert)
{
    $c = by_config(false);
    $b = preg_replace('#^.*/#', '', $befehl);
    $g = array();
    if ($b !== 'auffrischen') {
        if (empty($c['steuerung_ein'])) { $g[] = sprintf(by_t('BILD.S_HAKEN'), by_t('EINST.L_STEUERUNG_EIN')); }
        if (in_array($b, array('verriegeln', 'entriegeln'), true) && empty($c['gefahr_ein'])) { $g[] = sprintf(by_t('BILD.S_HAKEN'), by_t('EINST.L_GEFAHR_EIN')); }
        if (by_zugang()['pin_laenge'] === 0) { $g[] = by_t('BILD.S_PIN'); }
        $s = json_decode(meld_merker_lesen(by_paths()['datadir'] . '/befehlsbremse.json'), true);
        if (isset($s['pin_bis']) && is_numeric($s['pin_bis']) && $s['pin_bis'] > time()) { $g[] = sprintf(by_t('BILD.S_PINPAUSE'), date('H:i', (int) $s['pin_bis'])); }
    }
    if (by_dienst_pid() === 0) { $g[] = by_t('BILD.S_DIENST'); }
    return implode(' ', $g);
}


/** Das Feld 'fahrzeug' der Karte, oder null, wenn das Fahrzeug nichts davon meldet. */
function by_schaubild_oben(array $t, array $f, $verriegelt, $kabel, $laedt)
{
    $o = array('tueren' => array($t['vl'], $t['vr'], $t['hl'], $t['hr']), 'fenster' => array($f['vl'], $f['vr'], $f['hl'], $f['hr']),
               'haube' => $t['haube'], 'klappe' => $t['klappe'], 'stecker' => $laedt === 1 ? 2 : $kabel, 'verriegelt' => $verriegelt);
    $da = array_filter(array_merge($o['tueren'], $o['fenster'], array($o['haube'], $o['klappe'], $o['stecker'], $o['verriegelt'])), function ($x) { return $x !== null; });
    return $da ? $o : null;
}

function by_schaubild_offen(array $x)
{
    $o = $x['fahrzeug'];
    return $x['weitere'] !== '' || ($o !== null && in_array(1, array_merge($o['tueren'], $o['fenster'], array($o['haube'], $o['klappe'])), true));
}

function by_schaubild_karte(array $x, array $regler)
{
    $w = array();
    if ($x['laedt'] === 1 && $x['leistung'] !== null) { $w[] = array(by_t('BILD.W_LEISTUNG'), by_schaubild_mit($x['leistung'], 'kW', 1)); }
    if ($x['laedt'] === 1 && $x['fertig'] !== null && $x['fertig'] > time()) { $w[] = array(by_t('BILD.W_FERTIG'), by_schaubild_uhr($x['fertig'])); }
    if ($x['klima'] !== null) { $w[] = array(by_t('BILD.W_KLIMA'), by_t($x['klima'] === 1 ? 'SCHAUBILD.AN' : 'SCHAUBILD.AUS')); }
    if ($x['zieltemp'] !== null) { $w[] = array(by_t('BILD.W_ZIELTEMP'), by_schaubild_mit($x['zieltemp'], '°C', 1)); }
    if ($x['aussen'] !== null) { $w[] = array(by_t('BILD.W_AUSSEN'), by_schaubild_mit($x['aussen'], '°C', 1)); }
    if ($x['km'] !== null) { $w[] = array(by_t('BILD.W_KM'), by_schaubild_mit($x['km'], 'km')); }
    if (!empty($x['sammel']['T'])) { $w[] = array(by_t('BILD.W_TUEREN'), by_t('BILD.EINE_TUER')); }
    if (!empty($x['sammel']['F'])) { $w[] = array(by_t('BILD.W_FENSTER'), by_t('BILD.EIN_FENSTER')); }
    if ($x['weitere'] !== '') { $w[] = array(by_t('BILD.W_WEITERE'), $x['weitere']); }
    foreach ($x['mehr'] as $m) { $w[] = $m; }
    $lage = !$x['ok'] ? 'fehler' : ($x['erreichbar'] === 0 ? 'weg' : (by_schaubild_offen($x) ? 'warn' : ($x['laedt'] === 1 ? 'an' : 'aus')));
    $text = !$x['ok'] ? by_t('BILD.Z_AUSFALL') : ($x['erreichbar'] === 0 ? by_t('BILD.Z_WEG') : ($x['modell'] === $x['name'] ? '' : $x['modell']));
    $k = array('name' => $x['name'], 'text' => $text, 'lage' => $lage, 'werte' => $w, 'regler' => $regler);
    if ($x['fahrzeug'] !== null) { $k['fahrzeug'] = $x['fahrzeug']; }
    return $k;
}

function by_schaubild_ringe(array $x)
{
    $aus = array();
    if ($x['soc'] !== null) {
        $aus[] = array('name' => $x['name'], 'wert' => $x['soc'], 'einheit' => '%',
            'unter' => $x['reichweite'] === null ? '' : sprintf(by_t('BILD.REICHWEITE'), by_schaubild_mit($x['reichweite'], 'km')),
            'art' => $x['soc'] < 10 ? 'schlecht' : ($x['soc'] < 20 ? 'warn' : 'gut'),
            'marken' => $x['grenze'] === null ? array() : array(array('name' => by_t('BILD.GRENZE'), 'wert' => $x['grenze'])));
    }
    if ($x['tank'] !== null) {
        $aus[] = array('name' => sprintf(by_t('BILD.TANK'), $x['name']), 'wert' => $x['tank'], 'einheit' => '%',
            'unter' => $x['reichweite_gesamt'] === null ? '' : sprintf(by_t('BILD.REICHWEITE'), by_schaubild_mit($x['reichweite_gesamt'], 'km')),
            'art' => $x['tank'] < 10 ? 'warn' : 'gut');
    }
    return $aus;
}

function by_schaubild()
{
    $c = by_config(false);
    $L = array('karten' => array(), 'ringe' => array(), 'reihen' => array(), 'linien' => array(), 'regler' => array());
    $alle = by_schaubild_fahrzeuge($c);
    foreach ($alle as $nr => $x) {
        $r = by_schaubild_regler($nr, $x, $c);
        $ids = array_column($r, 'id');
        $L['karten'][] = by_schaubild_karte($x, $ids);
        $L['ringe'] = array_merge($L['ringe'], by_schaubild_ringe($x));
        $L['regler'] = array_merge($L['regler'], $r);
        $p = by_schaubild_verlauf($nr);
        if ($p) { $L['reihen'][] = array('name' => $x['soc'] === null && $x['tank'] !== null ? sprintf(by_t('BILD.TANK'), $x['name']) : $x['name'], 'punkte' => $p); }
        if ($p && $x['grenze'] !== null) {
            $g = array('name' => by_t('BILD.GRENZE') . (count($alle) > 1 ? ' ' . $x['name'] : ''), 'wert' => $x['grenze'], 'art' => 'plan');
            if (in_array('f' . $nr . '_keine', $ids, true)) { $g['regler'] = 'f' . $nr . '_keine'; }
            $L['linien'][] = $g;
        }
    }
    $teile = array(
        array('art' => 'karten', 'id' => 'fahrzeuge', 'titel' => by_t('BILD.T_KARTEN'), 'text' => $alle ? by_t('BILD.X_KARTEN') : '', 'karten' => $L['karten'], 'leer' => by_t('BILD.L_KARTEN')),
        array('art' => 'ring', 'id' => 'ladestand', 'titel' => by_t('BILD.T_RING'), 'ringe' => $L['ringe'], 'leer' => by_t('BILD.L_RING')),
        array('art' => 'verlauf', 'id' => 'verlauf', 'titel' => by_t('BILD.T_VERLAUF'), 'einheit' => '%', 'min' => 0, 'max' => 100, 'von' => strtotime('today -6 days'), 'bis' => time(),
              'luecke' => max(3600, 3 * by_schaubild_takt($c)), 'reihen' => $L['reihen'], 'linien' => $L['linien'], 'leer' => by_t('BILD.L_VERLAUF')),
    );
    if ($alle) {
        $L['regler'][] = array('id' => 'auffrischen', 'name' => by_t('BILD.R_ABRUF'), 'befehl' => 'auffrischen', 'rueckmeldung' => false, 'http' => by_schaubild_adresse('abruf', 0, $c));
    }
    return array('stand' => by_schaubild_stand(), 'alt_ab' => 3 * max(180, by_schaubild_takt($c)), 'hinweis' => by_schaubild_hinweis($c),
                 'teile' => array_merge($teile, by_schaubild_weitere($alle, $c)), 'regler' => $L['regler']);
}

/** Der offene Aufruf desselben Befehls; '' ohne Aktionstoken oder bei abgeschaltetem Endpunkt. */
function by_schaubild_adresse($aktion, $nr, array $c)
{
    if ($aktion === '' || empty($c['endpunkt_ein']) || (string) $c['aktionstoken'] === '') { return ''; }
    return 'http://' . by_host() . '/plugins/' . by_paths()['plugin'] . '/index.php?token=' . rawurlencode((string) $c['aktionstoken']) . '&aktion=' . $aktion . ($nr > 0 ? '&fahrzeug=' . $nr : '');
}

/** Ein Regler je Fahrzeug: Fahrzeug 1 unter <name>, die weiteren unter {nr}/<name>. */
function by_schaubild_ein_regler($nr, $befehl, $name, $aktion, array $c, array $mehr = array())
{
    return $mehr + array('id' => 'f' . $nr . '_' . $befehl, 'name' => $name, 'befehl' => ($nr === 1 ? '' : '{nr}/') . $befehl,
                         'teile' => $nr === 1 ? array() : array('nr' => $nr), 'http' => by_schaubild_adresse($aktion, $nr, $c));
}

function by_schaubild_speichern($block)
{
    $c = by_config(false);
    $c['schaubild'] = $block;
    return by_config_speichern($c) ? true : by_t('BILD.F_SPEICHERN');
}

/** Die Befehlstabelle der Bruecke, mit der Oberflaeche als Quelle: der Dienst antwortet, statt nur zu uebernehmen. */
function by_schaubild_befehle()
{
    foreach (array(by_paths()['bindir'] . '/befehle_zuordnung.php', dirname(__DIR__, 2) . '/bin/befehle_zuordnung.php') as $f) {
        if (!is_file($f)) { continue; }
        $z = require $f;
        foreach ($by_def as $n => $d) {
            $wie = end($d);
            foreach (array($n, '{nr}/' . $n) as $k) {
                if (!isset($z['befehle'][$k])) { continue; }
                $z['befehle'][$k]['tun'] = function ($w, $t) use ($wie) {
                    list($aktion, $param) = $wie((string) $w);
                    $e = by_befehl_annehmen($aktion, $param, isset($t['nr']) ? $t['nr'] : '1', 'web');
                    return (int) $e['ok'] >= 1 ? array(true, '') : array(false, isset($e['text']) && $e['text'] !== '' ? $e['text'] : $e['grund']);
                };
            }
        }
        return $z;
    }
    return array();
}

function by_schaubild_linie()
{
    return array('t' => 'by_t', 'titel' => 'BYD', 'bild' => 'by_schaubild', 'cfg' => function () { return by_config(false); },
                 'speichern' => 'by_schaubild_speichern', 'befehle' => 'by_schaubild_befehle', 'sperre' => 'by_schaubild_sperre');
}
}
return by_schaubild_linie();
