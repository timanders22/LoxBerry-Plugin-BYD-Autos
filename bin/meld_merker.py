#!/usr/bin/env python3
"""
Merker eines Dienstes ("schon gemeldet"): das Gegenstück zu meld_merker_*() in meldung.php, mit demselben Ersatzpfad.

Lässt sich der Merker im Datenordner nicht schreiben (Karte voll oder nur lesbar), führt ein Ersatz im Zwischenordner, bis
es wieder geht; sonst käme dieselbe Meldung bei jedem Durchlauf.

Stammfassung: Werkzeuge/gemeinsam/meld_merker.py. In jeder Linie bytegleich neben dem Dienst (gemeinsam_pruefen.py).
Kommandozeile: python3 meld_merker.py --selbsttest
"""
import hashlib
import json
import os
import sys
import tempfile
import threading
import time

try:
    import fcntl
except ImportError:     # Windows
    fcntl = None

MERKER_FASSUNG = "1.0.0"


def merker_ersatz(datei):
    datei = str(datei)
    ordner, name = os.path.split(datei)
    oben, letzter = os.path.split(ordner)
    if os.path.isdir(oben):     # /opt/loxberry kann ein Verweis sein; der Datenordner selbst darf fehlen
        datei = os.path.join(os.path.realpath(oben), letzter, name)
    kennung = hashlib.md5(datei.encode("utf-8")).hexdigest()[:10]
    return os.path.join(tempfile.gettempdir(), "meld_merker_%s_%s" % (kennung, os.path.basename(datei)))


def merker_ort(datei):
    """Wo eine Datei gerade geführt wird, zum Lesen: der Ersatz, solange es einen gibt (meld_ort() in meldung.php)."""
    ersatz = merker_ersatz(datei)
    return ersatz if os.path.isfile(ersatz) else str(datei)


def merker_wartet(ordner):
    """Was auf das Ende der Sperre oder auf den Broker wartet (Feld "o" von meld_nachholen()): Schlüssel => "<Wege>@<Zeit>"."""
    try:
        o = json.loads(_lesen(merker_ort(os.path.join(str(ordner), "meldung_stand.json"))) or "{}").get("o")
    except (ValueError, AttributeError):
        return {}
    return o if isinstance(o, dict) else {}


def _lesen(pfad):
    try:
        with open(pfad, "r", encoding="utf-8", errors="replace") as h:
            return h.read().strip()
    except OSError:
        return None


def _halten(ersatz):
    """Der Ersatz unter Sperre, solange einer ihn zurückführt; None = es gibt keinen, False = ein anderer hält ihn länger."""
    for _ in range(50):
        try:
            h = open(ersatz, "rb")
        except OSError:
            return None
        if not fcntl:
            h.close()     # Windows löscht keine offene Datei
            return h
        try:
            fcntl.flock(h, fcntl.LOCK_EX | fcntl.LOCK_NB)
            if os.fstat(h.fileno()).st_nlink:
                return h
        except OSError:
            pass
        h.close()
        time.sleep(0.02)
    return False


def merker_lesen(datei):
    """Inhalt des Merkers, '' ohne Merker."""
    ersatz = merker_ersatz(datei)
    h = _halten(ersatz)
    text = None if h is None else _lesen(ersatz)
    if text is None:
        return _lesen(str(datei)) or ""
    if h is False:
        return text
    try:
        rechte = os.stat(ersatz).st_mode & 0o777
    except OSError:
        rechte = 0o644
    merker_schreiben(datei, text, rechte, h)
    h.close()
    return text


def merker_schreiben(datei, text, rechte=0o644, _h=None):
    """Schreibt den Merker, '' löscht ihn. Rückgabe: wo er jetzt steht - 'daten', 'ersatz' oder '' (nirgends)."""
    text = str(text).strip()
    ersatz = merker_ersatz(datei)
    halt = _h or _halten(ersatz)     # bleibt bis zum Ende der Funktion gesperrt
    for wo, ziel in (("daten", str(datei)), ("ersatz", ersatz)):
        neu = "%s.%d.%d.neu" % (ziel, os.getpid(), threading.get_ident())
        try:
            if wo == "daten" and text == "":
                if os.path.lexists(ziel):
                    os.unlink(ziel)
            else:
                with open(neu, "w", encoding="utf-8", newline="") as h:
                    h.write(text)
                os.chmod(neu, rechte)
                os.replace(neu, ziel)
            if wo == "daten" and os.path.lexists(ersatz):
                os.unlink(ersatz)
            return wo
        except OSError:
            try:
                os.unlink(neu)
            except OSError:
                pass
    return ""


def _selbsttest():
    import shutil
    ordner = tempfile.mkdtemp(prefix="merker_st_")
    m = os.path.join(ordner, "daten", "gemeldet.json")
    e = merker_ersatz(m)
    ist = [merker_lesen(m), merker_schreiben(m, "a1"), os.path.isfile(e), merker_lesen(m)]
    ort = [merker_ort(m) == e]
    os.mkdir(os.path.dirname(m))
    ist += [merker_lesen(m), os.path.isfile(e), os.path.isfile(m), merker_schreiben(m, "ä2\n"), merker_lesen(m)]
    ist += [merker_schreiben(m, ""), os.path.isfile(m), len(os.listdir(os.path.dirname(m))), merker_lesen(m)]
    os.rmdir(os.path.dirname(m))
    ist += [merker_schreiben(m, ""), os.path.isfile(e)]
    for rechte in (0o600, 0o640):
        merker_schreiben(m, "a1", rechte)
        os.mkdir(os.path.dirname(m))
        merker_lesen(m)
        zurueck = os.stat(m).st_mode & 0o777
        merker_schreiben(m, "a1", rechte)
        ist.append(zurueck == os.stat(m).st_mode & 0o777)
        shutil.rmtree(os.path.dirname(m))
    ort.append(merker_ort(m) == m)
    ist += ort
    os.mkdir(os.path.dirname(m))
    stand = os.path.join(os.path.dirname(m), "meldung_stand.json")
    for text in ("", '{"z":{}}', '{"o":{"a|b":"m@5"}}', "kaputt"):
        merker_schreiben(stand, text)
        ist.append(merker_wartet(os.path.dirname(m)))
    merker_schreiben(stand, "")
    if fcntl:
        os.symlink(ordner, ordner + ".v")
        ist.append(merker_ersatz(os.path.join(ordner + ".v", "daten", "x")) == merker_ersatz(os.path.join(ordner, "daten", "x")))
        os.unlink(ordner + ".v")
    else:
        ist.append(True)
    shutil.rmtree(ordner)
    soll = ["", "ersatz", True, "a1", "a1", False, True, "daten", "ä2", "daten", False, 0, "", "daten", False, True, True, True, True, {}, {}, {"a|b": "m@5"}, {}, True]
    fehl = [(i, a, b) for i, (a, b) in enumerate(zip(ist, soll)) if a != b or type(a) is not type(b)]
    if len(ist) != len(soll):
        fehl.append(("Anzahl", len(ist), len(soll)))
    print("meld_merker.py %s: %d Faelle geprueft, %d Fehlschlaege" % (MERKER_FASSUNG, len(soll), len(fehl)))
    for f in fehl:
        print("  FEHL", f)
    return 1 if fehl else 0


if __name__ == "__main__" and sys.argv[1:] == ["--selbsttest"]:
    sys.exit(_selbsttest())
