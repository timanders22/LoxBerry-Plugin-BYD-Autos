# LoxBerry-Plugin: BYD Autos

Version 0.9.59

Bindet **Fahrzeuge von BYD** über das BYD-Konto an Loxone an: Ladezustand,
Kilometerstand, Reichweite, Ladezustand des Steckers, Restladezeit,
Geschwindigkeit, Fahrzeugzustand, Erreichbarkeit, Zündung, die vier
Türschlösser, die vier Türen, Heckklappe, die vier Fenster und das
Schiebedach, Sitz- und Batterieheizung, Fahrstufe, Innenraumtemperatur, die
vier Reifendrücke, zwei Durchschnittsverbräuche des Fahrzeugs sowie den
Standort. Auf Wunsch lassen sich
Klimatisierung, Sitz- und Batterieheizung schalten und die Fenster schließen;
Verriegelung, Fahrzeug suchen und Blinken nur mit einem zweiten Haken (ab Werk
aus). Für Loxone gibt es vier fertige Seiten aus dem Musterprojekt. Dazu kommen fünf
**gerechnete** Felder, eine Liste der erkannten Ladevorgänge, eine
Vorklimatisierung am Abfahrtsassistenten und ein **Trockenlauf** für jeden
schreibenden Befehl.

> ## Fassung 0.9.x — ungeprüft, und das ist wörtlich gemeint
>
> **BYD veröffentlicht keine Beschreibung seiner Schnittstelle.** Das Plugin
> wurde ohne BYD-Konto und ohne Fahrzeug gebaut. Was es über Feldnamen und
> Befehle weiß, stammt aus zwei offenen Quellen (unten benannt).
>
> Seit 0.9.11 gilt das **für die Befehle allein**. Die **Feldnamen** sind
> gegen die vollständige Rohausgabe eines BYD Seal U Design gehalten, die ein
> Anwender beigesteuert hat (Issue #1, 14.09.2026): 33 von 33 Feldern der
> Tabelle haben dort einen Schlüssel getroffen. Das belegt die **Namen** — was
> die Kennzahlen dahinter *bedeuten*, belegt es nicht.
>
> Geprüft ist alles, was ohne Konto und ohne Auto prüfbar ist: PHP-Syntax gegen
> beide Fassungen, die Oberfläche unter 7.4 und 8.4 gerendert, der
> Aktualisierungsfall, der Formularschutz, die Sprachdateien in allen drei
> Lesemodi, die Installationslage mit getrennten Bäumen, die Zeilenenden. Dazu
> der **Trockenlauf**: gemessen ist, dass er ohne Verbindung antwortet, dass er
> mit `PROBE` beginnt und dass derselbe Befehl **ohne** den Haken abgewiesen
> wird. Was das alles nicht ersetzt, steht unten unter „Was offen ist".
>
> Deshalb 0.9.x und nicht 1.0.0, deshalb sind schreibende Befehle ab Werk
> gesperrt, und deshalb trägt die Feldtabelle im Reiter *Einbindung in Loxone*
> eine Spalte **Herkunft**. Ein Feld, das niemand gemessen hat, darf nicht
> aussehen wie eines, das jemand gemessen hat.

## Neu in 0.9.59

- **Ansagen und SignalBot:** Steht dieselbe Meldung mehrfach in der Warteliste, geht sie nur einmal hinaus. Was während einer laufenden Ansage dazukommt, geht gleich danach hinaus und bleibt nicht liegen. Tritt dieselbe Störung nach einer Entwarnung bald wieder ein und hält an, kommt die zweite Meldung, sobald die eingestellte Sperre („Dieselbe Meldung frühestens wieder nach“) vorbei ist; bisher blieb sie aus. Wird eine Meldung eingeschaltet, während die Störung schon besteht, kommt sie nach der üblichen Wartezeit einmal; bisher blieb sie aus. Wer die Ansage ausschaltet, während eine Meldung noch auf das Ende der Sperre wartet, bekommt sie über SignalBot, sofern das eingeschaltet ist.
- **„Kabel vergessen“ nach dem Wiedereinschalten:** War die Warnung einige Zeit abgeschaltet und das Auto inzwischen unterwegs, blieb nach dem Einschalten die erste Warnung aus. Jetzt beginnt die Standzeit mit dem Einschalten neu.
- **„Kabel vergessen“ bei voller oder schreibgeschützter Speicherkarte:** Auch dann kommt die Warnung nur einmal und nicht jede Stunde.
- **Anmeldesperre auch bei voller oder schreibgeschützter Speicherkarte:** Nach fünf abgewiesenen Anmeldungen innerhalb von 24 Stunden meldet sich das Plugin nicht mehr bei BYD an, bis Sie das Passwort neu speichern. Ließ sich der Datenordner nicht beschreiben, versuchte es das bisher jede Minute weiter und legte jedes Mal eine Meldung an; das kann zu einer Kontosperre führen. Dasselbe gilt für die Sperre nach drei abgewiesenen Steuer-PINs und die Obergrenze der Befehle je Stunde.
- **Ein Neustart verschluckt keine Meldung mehr und wiederholt keine:** Startete der Dienst während einer Störung neu, etwa nach einem Update oder einem Stromausfall, blieb eine Meldung aus, die noch bevorstand oder auf das Ende der Sperre wartete. Jetzt kommt sie, und was schon gemeldet war, kommt nicht noch einmal. Das gilt für ausbleibende Daten und das Ende einer Ladung. Wer den Dienst selbst anhält, setzt die Meldungen zurück.
- **Meldungen an SignalBot, wenn der MQTT-Broker gerade nicht erreichbar ist:** Bisher ging eine solche Meldung verloren. Jetzt kommt sie nach, sobald der Broker wieder da ist und die Störung noch besteht. Das gilt auch für „Kabel vergessen“. Ist der LoxBerry so ausgelastet, dass eine Ansage oder Meldung nicht rechtzeitig fertig wird, holt das Plugin sie ebenfalls nach.
- **Sperren bei beschädigter Merkdatei:** Ist die Datei der Anmeldesperre oder die der PIN-Sperre und der Befehle je Stunde leer oder nicht lesbar, gelten die Sperren. Bisher waren sie damit aufgehoben. Die Anmeldesperre endet wie immer, wenn Sie das Passwort neu speichern, die anderen nach einer Stunde.
- **Benachrichtigung über die Anmeldesperre:** Ließ sie sich nicht ablegen, blieb sie bisher ganz aus. Jetzt kommt sie nach.
- **Healthcheck bei voller oder gesperrter Speicherkarte:** Lassen sich Daten- oder Konfigurationsordner des Plugins nicht beschreiben, nennt der Healthcheck das jetzt als Warnung.
- **LoxBerry-Benachrichtigung geht nicht mehr verloren:** Nimmt der Webserver des LoxBerry sie gerade nicht an, etwa kurz nach einem Stromausfall, versucht es das Plugin später erneut.

## Neu in 0.9.58

- **Healthcheck in allen Plugins gleich:** Der Healthcheck läuft jetzt über ein gemeinsames Modul. Die Meldungen gibt es in Deutsch und Englisch, ein Fehler nennt den Namen des Plugins, und bricht die Selbstprüfung ab, steht das da statt eines Fragezeichens. Fehlende Haken im MQTT-Gateway V2 sind nur noch ein Hinweis, keine Warnung mehr.
- **Healthcheck erkennt mehr:** Beschädigte Einstellungen sind ein Fehler. Fehlt nur der Benutzername oder nur das Passwort, oder fehlt die Steuer-PIN bei eingeschalteter Steuerung, ist das eine Warnung.
- Fehlt in der `general.json` die Angabe, ob das MQTT-Gateway von selbst startet (LoxBerry 3.0), gilt es jetzt wie bei LoxBerry selbst als eingeschaltet. Bisher meldete das Plugin dort zu Unrecht, das Gateway sei aus.
- Lässt sich der Dienst nicht starten, meldet der Healthcheck das als Fehler und nicht als „angehalten“.
- Fehlende oder beschädigte Zugangsdaten holt die Seite des Plugins beim Öffnen aus der Zweitschrift zurück.
- War der Dienst vor einer Aktualisierung abgestürzt oder sein Start gescheitert, startet ihn die Aktualisierung wieder.
- Während einer Aktualisierung fassen „Starten“ und „Neu starten“ den Dienst nicht an und sagen es. Die Installation startet ihn am Ende selbst, wenn er vorher lief; „Anhalten“ wirkt weiterhin und gilt auch danach.
- Wird eine abgebrochene Aktualisierung wiederholt, etwa nach einem Stromausfall, kommen Einstellungen und Daten auf den Stand davor zurück. Ein inzwischen angehaltener Dienst bleibt dabei aus.
- Springt die Uhr des LoxBerry während einer Aktualisierung zurück, ruht der Hintergrundlauf trotzdem bis zu ihrem Ende. Bisher konnte er mitten in der Aktualisierung anlaufen.

## Neu in 0.9.57

- **LoxBerry-Healthcheck:** Gelingt die Anmeldung, das Konto führt aber kein Fahrzeug, und war noch nie eines bekannt, meldet das Plugin eine Warnung mit genau diesem Grund. Bisher stand dort „kein gelungener Abruf“, und frühestens nach einer Stunde wurde daraus ein Fehler samt LoxBerry-Benachrichtigung. In diesem Fall verlangt der Healthcheck auch keine Haken im MQTT-Gateway V2. War schon ein Fahrzeug bekannt, bleibt es beim Fehler, und die Meldung nennt den Grund.

## Neu in 0.9.56

- **Berichtigt:** Im Reiter *Test* war die Zeile „Trägt jedes Formular seine Marke …?“ rot, obwohl jedes Formular eine trägt. Die Zählung übersah Marken mit Ziffern.

## Neu in 0.9.55

- **Berichtigt – Aufträge aus der Warteschlange:** Lässt sich eine Auftragsdatei nicht aus der Warteschlange nehmen (etwa wegen falscher Dateirechte), wird der Auftrag nicht mehr ausgeführt, sondern im Protokoll gemeldet. Bisher wäre er bei jedem Durchgang erneut ausgeführt worden. Trägt ein Auftrag keinen Zeitstempel, zählt die Änderungszeit der Datei; zu alte werden verworfen.
- **Berichtigt – Entfernen eines anderen Plugins:** LoxBerry ruft beim Entfernen eines Plugins auch die Entfernungsskripte der Plugins auf, deren Name gleich beginnt. Dieses Plugin prüft jetzt, ob es selbst gemeint ist, und tut sonst nichts.
- Das Entfernungsskript und das Dienstskript erkennen das LoxBerry-Verzeichnis nur noch an, wenn darin `config/system/general.json` liegt.
- **Neu – Reiter Schaubild:** Er zeigt jedes Fahrzeug mit Ladekabel, Kilometerstand und Verbrauch, den Ladestand mit Reichweite, den Verlauf der letzten sieben Tage und die Ladevorgänge als Zeitleiste. Türen, Fenster und Schlösser meldet BYD nur als Kennzahl ohne Bedeutung; sie bleiben im Bild ohne Angabe. Schalten aus dem Schaubild ist ab Werk aus, die Haken für schreibende und eingreifende Befehle gelten weiter; der Probelauf zeigt, was gesendet würde. Darunter stehen die letzten 20 Befehle mit Quelle und Ergebnis.
- Beschriftungen sind mit ihrem Eingabefeld verbunden: Ein Klick auf den Text setzt den Cursor in das Feld, und ein Vorleseprogramm nennt es.
- Kommt ein Eingabewert als Liste statt als Text, antwortet das Plugin mit „400“ und einer Erklärung statt mit einer PHP-Meldung.
- Reiter *Test*: Ist ein Eintrag der Sprachausgabe ungültig, nennt die Prüfzeile ihn samt Grund. Bisher stand dort nur, dass die Ansage aus ist.

## Neu in 0.9.54

- **Behoben – Anmeldung scheitert mit `code=1033 message=Network busy` (Issue #4):** BYD weist seit Dezember 2026 Anmeldungen ab, die das Feld `appName` tragen. pybyd bis 0.0.96 sendet es. Installiert wird jetzt pybyd 0.0.98, das ohne dieses Feld anmeldet und auch die gleichzeitig geänderte Fahrzeugliste wieder liest. Gefunden und behoben im Projekt [pyBYD](https://github.com/jkaberg/pyBYD/pull/125). Die Aktualisierung des Plugins genügt.
- **Behoben – Anmeldesperre ließ sich nicht aufheben (Issue #4):** Die Sperre fiel nur, wenn sich die Zugangsdaten änderten. Wer wie verlangt dieselben Daten noch einmal eintrug, blieb gesperrt. Jetzt genügt es, das Passwort neu einzutragen und zu speichern; die Seite bestätigt das.
- **Berichtigt – `code=1033` und `code=1008` zählen nicht mehr für die Anmeldesperre:** BYD meldet damit „Netz belegt“ und urteilt nicht über die Zugangsdaten. Eine Sperre, die aus `code=1033` entstanden ist, hebt das Update auf.

## Neu in 0.9.53

- **Behoben – Reihenfolge der Befehle:** Warteten mehrere Befehle gleichzeitig, arbeitete der Dienst sie in zufälliger Reihenfolge ab; aus „aus“ und dann „ein“ konnte „aus“ als letzter Befehl werden. Jetzt gilt die Reihenfolge, in der sie kamen.

## Neu in 0.9.52

- Gemeinsames Sprachmodul 1.5.1 (Beitrag von Liver64, AWM-Abfuhr PR #4): Ist das Plugin Sonos4Lox auf demselben LoxBerry installiert und sind dort Zonen eingerichtet, wird die Sonos-Zone (Sprachausgabe und weitere Ausgabeziele) aus einer Liste gewählt statt von Hand eingetippt. Ohne Sonos4Lox bleibt das Eingabefeld. Ein gespeicherter Zonenname, den Sonos4Lox nicht mehr kennt, bleibt erhalten und wählbar.
- Interne Verweise in Kommentaren vereinheitlicht; am Verhalten ändert sich nichts.
- In der Oberfläche fehlte an einzelnen Stellen das Leerzeichen zwischen zwei Angaben, weil PHP den Zeilenumbruch hinter `?>` verschluckt (etwa „Zustandaus“ statt „Zustand aus“); berichtigt.

## Neu in 0.9.50

- **Hilfe berichtigt:** Der Abschnitt zur Anmeldung in der Hilfe sagte noch, es seien dieselben Zugangsdaten wie in der BYD-App. Er rät jetzt wie der Hinweis im Reiter *Einstellungen* (seit 0.9.49) zu einem eigenen BYD-Konto mit Zugriff auf das Fahrzeug, weil BYD sonst die App abmeldet (Issue #3). Am Verhalten des Plugins ändert sich nichts.

## Neu in 0.9.49

- **Themen-Präfix auf einem gemeinsamen Bereich (Entscheidung des Hausherrn 23.11.2026 „Nur gemeinsame Bereiche“):** Ein MQTT-Präfix, das einer der gemeinsamen Bereiche unter `haus/` ist oder darin beginnt (`haus/<bereich>` bzw. `haus/<bereich>/…` für abfahrt, abfuhr, alarm, ansage, anwesenheit, energie, fahrzeug, kalender, klima, pv, raumklima, sonne, speicher, strompreis, szene, tag, tuer, usv, wetter), weisen Speichern im Reiter *MQTT* und das Zurückspielen einer Sicherung jetzt mit Namen ab: Dort liefern die Plugins einander Zustände ohne eigenes Präfix. `haus` allein und andere Präfixe unter `haus/` (etwa `haus/fenster`) bleiben erlaubt; Groß und Klein zählen wie bei MQTT. Ist ein solches Präfix schon gespeichert, ändert sich am Betrieb nichts – das Plugin sendet weiter darunter, nennt es einmal im Protokoll, und der Reiter *Test* zeigt die Zeile „Liegt das Themen-Präfix außerhalb der gemeinsamen Bereiche unter haus/?“ rot. Liste und Texte kommen aus dem gemeinsamen Modul `haus_bereiche.php` bzw. `haus_bereiche.py` im Dienst.
- **Hinweis – eigenes BYD-Konto für das Plugin (Issue #3):** Meldet sich das Plugin mit demselben Konto an wie die BYD-App, meldet BYD die App ab. Nach Rückmeldung eines Anwenders hilft ein eigenes Konto nur für das Plugin, das Zugriff auf das Fahrzeug hat. Der Hinweis steht jetzt im Reiter Einstellungen am Abschnitt „BYD-Konto“.
- **Meldungen an SignalBot über das gemeinsame Modul (Entscheidung des Hausherrn 24.11.2026):** Die Haken unter *Meldungen an SignalBot* bleiben, wie sie gespeichert sind. Die Nachricht geht jetzt unter `haus/meldung/bydautos` an SignalBot (Dienst → Brücke `bin/by_ansage.php` → `meldung.php`) und nicht mehr über `<präfix>/befehl/plugin/bydautos`. Nötig ist SignalBot ab 0.9.44 mit „Meldungen unter haus/meldung annehmen“; nach einem Update schaltet SignalBot das selbst ein, wenn dort schon ein Plugin freigegeben ist. Das Feld *Präfix des SignalBot-Plugins* entfällt. Je Ereignis und Fahrzeug höchstens eine Meldung je Stunde, insgesamt höchstens 10 je Stunde, darüber eine Sammelzeile. Die Testmeldung läuft über das Modul.
- Gemeinsames Sicherungsmodul auf 1.3.0 nachgezogen (Einheitlichkeit, wie in der Welle Lade-Beanstandungen); am Verhalten von „Einstellungen sichern“ und „Einstellungen zurückspielen“ ändert sich nichts.

## Neu in 0.9.48

- **Geändert – pybyd 0.0.88 statt 0.0.73 (Issue #2):** Jede Installation und jedes Update installiert jetzt pybyd 0.0.88 (PyPI, 21.11.2026). Laut Meldung hat BYD seine Server geändert, und mit 0.0.73 kam danach außer dem Kilometerstand nichts mehr an; das ist nicht gemessen, es gibt hier kein BYD-Fahrzeug. Vorher wurde die Schnittstelle verglichen, die das Plugin nutzt, am Quelltext beider Fassungen von PyPI: die 17 Methoden des Clients, die das Plugin aufruft (Fahrzeugliste, Echtzeitwerte, Standort, Freischaltung und die zehn Befehle), haben dieselbe Signatur; die fünf Felder der Konfiguration, die das Plugin setzt (Benutzer, Passwort, Steuer-PIN, Land, MQTT), heißen gleich – neu ist nur `identifier_type` mit der Vorgabe `"0"`; alle 33 Felder des Plugins finden ihren Namen in beiden Fassungen unter demselben Kandidaten; die Ausnahmen `BydAuthenticationError`, `BydRemoteControlError` und `BydApiError` haben dieselbe Basis; die Abhängigkeiten und die Voraussetzung Python 3.11 sind gleich. Geändert hat sich unter anderem die App-Fassung, mit der sich die Bibliothek bei BYD meldet (3.2.2 → 3.6.0), und Zeitabweichungen bei der Anmeldung meldet sie jetzt als eigenen Fehler statt als abgewiesene Anmeldung. Neu sind Abrufe, die das Plugin nicht nutzt (etwa Standby-Pläne, Benachrichtigungen, Softwarestand).
- **Neu – Einstellung „Beim Update die neueste pybyd holen“, ab Werk aus:** Im Reiter *Einstellungen* unter dem Haken für den MQTT-Weg der Bibliothek. Mit dem Haken installiert die nächste Installation und jedes Update die neueste Fassung von pybyd; lässt sie sich nicht installieren, wird die festgelegte installiert. Ohne den Haken bleibt es bei der festgelegten Fassung. Der Haken wirkt erst bei der nächsten Installation oder dem nächsten Update, nicht beim Speichern. Eine neuere Fassung ist mit dem Plugin nicht geprüft. Das Installationsprotokoll sagt, welcher Weg gegangen wurde. Eine Sicherung aus 0.9.47 oder früher kennt die Einstellung nicht; beim Zurückspielen bleibt dann der geltende Wert.
- **Neu – Reiter Test vergleicht pybyd mit der festgelegten Fassung:** `postinstall.sh` legt die festgelegte Fassung in `bibliothek_soll.json` im Datenordner ab (wie bei VolkswagenID). Die neue Zeile *Entspricht pybyd der festgelegten Fassung?* zeigt einen Haken bei Gleichheit, einen gelben Punkt bei einer neueren Fassung (mit dem Haken gewollt, ohne ihn Ersatzweg der Installation oder von Hand installiert; beides ungeprüft) und ein Kreuz bei einer älteren; ohne die Datei sagt sie, dass nicht verglichen wurde.
- **Berichtigt – irreführende Meldung bei einer abgewiesenen Anmeldung:** Bis 0.9.47 hieß es „Anmeldung abgewiesen: Benutzername oder Passwort stimmen nicht“, sobald pybyd `BydAuthenticationError` meldete. pybyd wirft diesen Fehler aber für jeden Anmeldecode ungleich 0 und für unvollständige Antworten (nachgelesen im Quelltext, `_api/login.py`). Die Meldung sagt jetzt „Anmeldung bei BYD abgewiesen oder nicht abgeschlossen“, nennt Code und Meldung von BYD aus dem Text der Bibliothek (E-Mail-Adressen als `x@x`, Adressteile hinter `?` entfernt, höchstens 200 Zeichen) und führt ein falsches Passwort nur als einen möglichen Grund. Die Anmeldesperre nach wiederholten Abweisungen bleibt unverändert. Gemessen mit nachgebauten Ausnahmen, vier Stellen einzeln zurückgebaut, jede ergab mindestens einen roten Fall.
- Gemessen auf dem Arbeitsrechner: der Installationsblock aus `postinstall.sh` in WSL mit einer nachgebauten Umgebung, die jeden pip-Aufruf mitschreibt (zehn Fälle, darunter Haken an, aus, fehlend, unlesbar, neueste nicht installierbar, festgelegte nicht installierbar), die Prüfzeile, Vorgaben, Sicherungsregel und Formular unter PHP 7.4 und 8.4; jede der elf Stellen einzeln zurückgebaut, jede ergab mindestens einen roten Fall. **Nicht gemessen:** ob mit 0.0.88 wieder alle Werte ankommen – dafür fehlt ein BYD-Konto; am Gerät nicht gemessen.
- Gemeinsames Sprachmodul 1.5.0 (Entscheidung des Hausherrn 22.11.2026): Die Nachtruhe der Ansagen kann an Nicht-Schultagen (Samstag, Sonntag, Feiertage, Ferien) später enden. Neues Feld „Nachtruhe an Nicht-Schultagen bis“ bei „Wann gesprochen wird“, ab Werk leer: Dann gilt die Zeit, die im Plugin Ferien und Feiertage eingestellt ist (MQTT-Thema `haus/ansage/nachtruhe_frei_bis`); ohne sie endet die Nachtruhe wie an Schultagen. Ob heute ein Schultag ist, sagt `haus/kalender/heute/frei` (nur bei `haus/kalender/datum` = heute); ohne diese Aussage zählen nur Samstag und Sonntag. Dringende Ansagen übergehen die Nachtruhe wie bisher. Ohne Vorgabe und ohne eigene Zeit ändert sich nichts.
- Reiter Test: neue Zeile zum Ende der Nachtruhe an Nicht-Schultagen (Quelle der Zeit, Art des heutigen Tages).
- Die Warnung „Kabel vergessen“ am Morgen kommt an Nicht-Schultagen erst nach dem späteren Ende der Nachtruhe und wird bis dahin nicht verbraucht. Die Regeln für heute fragt das Plugin nur am Vormittag und nur, wenn es sonst warnen würde (über die Brücke bin/by_ansage.php und das Sprachmodul).
- Nach einer Beanstandung zeigt das Formular auch das neue Feld mit dem eingegebenen Wert wieder an.

## Neu in 0.9.47

- **Geändert – Fahrzeugname unter `haus/fahrzeug/` nach der gemeinsamen Namensregel (Entscheidung des Hausherrn 22.11.2026):** Der Name entsteht jetzt wie in allen Plugins: klein, Umlaute ausgeschrieben, jede Folge anderer Zeichen außer a–z, 0–9, `_` und `-` wird ein einziges `_`, ein `_` am Anfang und am Ende fällt weg, höchstens 40 Zeichen. Bisher wurde jedes Zeichen einzeln ersetzt. **Ein Fahrzeugname mit mehreren Leer- oder Sonderzeichen hintereinander oder mit solchen Zeichen am Anfang oder Ende ändert sich deshalb** (Beispiel: „Mein Auto (2)“ war `mein_auto__2_`, ist jetzt `mein_auto_2`); ein `-` bleibt wie bisher stehen. Nach dem Update leert das Plugin einmal die zurückbehaltenen Themen unter dem alten Namen (nicht, wenn dort der Zähler einer anderen Linie läuft). Wer den Namen in einem anderen Plugin (Abfahrts-Assistent, Marstek Venus, Dashboard) oder in Loxone eingetragen hat, trägt den neuen ein. Gemessen auf dem Arbeitsrechner; am Gerät nicht gemessen.

## Neu in 0.9.46

- Die Kopfzeile zeigt jetzt die installierte Fassung, einheitlich in allen Plugins.

## Neu in 0.9.45

- **Behoben – Takt lief während des Updates:** Während einer Aktualisierung ruht jetzt der Minutentakt, bevor irgendetwas angelegt wird. Bis 0.9.44 lief er in der Lücke zwischen dem Löschen der alten Fassung und `postinstall.sh` und legte im Datenordner `befehle/` neu an. Ist die Marke eine Stunde oder älter, liegt sie in der Zukunft oder enthält sie keine Unixzeit, gilt sie nicht, damit eine abgebrochene Aktualisierung den Takt nicht dauerhaft stilllegt. Alle Plugins dieser Reihe fragen die Marke mit demselben Block ab. Es wirkt schon beim Update auf diese Fassung, denn der Installer legt die Takte der neuen Fassung vor der Lücke an, und das `preupgrade.sh` der neuen Fassung legt die Marke an. Gemessen in einer Nachstellung des Update-Ablaufs auf dem Arbeitsrechner (WSL); am Gerät nicht gemessen.
- **Geändert – Befehlsbrücke 1.0.3:** Während einer Aktualisierung legen Wächter und Start der Befehlsbrücke nichts mehr an. Bis 1.0.2 entstanden in der Lücke `befehle/`, die Optionsdateien und die Sperrdatei, bevor die Marke den Start abwies. Gemessen in einer Nachstellung auf dem Arbeitsrechner (WSL); am Gerät nicht gemessen.
- **Geändert – Prüfung der Sprachausgabe über das gemeinsame Sprachmodul 1.4.4:** Das Lesen der Einstellungen und der Weg zur Laufzeit (Ansagen, Testansage, Prüfzeile) prüfen die Sprachausgabe jetzt gleich: unbekannte Einträge werden verworfen und genannt, eine ungültige Einstellung gilt in beiden Wegen als aus; bis 0.9.44 reichte der Weg zur Laufzeit sie ungeprüft weiter. Eine vorhandene, aber nicht als Feld gespeicherte Einstellung gilt jetzt auch zur Laufzeit als ungültig und damit als aus; bis 0.9.44 war die Sprachausgabe dort ab Werk an. Der Reiter „Test“ nennt die Lage mit den gemeinsamen Sätzen des Moduls, das Protokoll einmal je Änderung. Ein Sprachtext, den nur die frühere eigene Prüfung brauchte, ist entfallen. Gemessen mit Handproben auf dem Arbeitsrechner unter PHP 7.4 und 8.4 (gültiger Block, unbekannter Eintrag, ungültiger Wert, beides, ohne Block); am Gerät nicht gemessen.

## Neu in 0.9.44

- **Verhalten geändert – unbekannter Eintrag im Block der Sprachausgabe:** Steht in den gespeicherten Einstellungen im Block `tts` ein Eintrag, den diese Fassung nicht kennt (etwa aus einer Bearbeitung von Hand), wird nur dieser Eintrag verworfen und mit seinem Namen gemeldet (im Reiter „Test“ in der Zeile der Sprachausgabe), nie mit seinem Wert. Die übrigen Einstellungen der Sprachausgabe gelten weiter, und die hinterlegten Sprechtoken bleiben erhalten, auch beim Zurückspielen einer Sicherung. Bisher las die Einstellungsseite den Block in diesem Fall ohne Meldung als ausgeschaltet, und nach dem Zurückspielen waren die Sprechtoken leer. Beim nächsten Speichern fällt der unbekannte Eintrag aus der Datei weg. Ein ungültiger Wert eines bekannten Eintrags weist den Block weiterhin als Ganzes ab. Steht ein solcher Wert in einer Sicherungsdatei, wird die ganze Datei abgewiesen, die Einstellungen bleiben unverändert, und die Meldung nennt den Eintrag und den Grund – wie bisher. Gemessen auf dem Arbeitsrechner unter PHP 7.4 und 8.4 an einer nachgestellten Konfiguration und Sicherung; am Gerät nicht gemessen.
- **Einstellungen sichern und zurückspielen mit dem gemeinsamen Sicherungsmodul 1.2.11 statt 1.2.9:** Neu in 1.2.10 ist, dass ein leerer Wert auch in einem Teil der Sicherung, der nur aus einem einzelnen Wert besteht (etwa einem Zugangsschlüssel in einer eigenen Datei), einen gesetzten Wert nicht mehr überschreibt; er bleibt stehen und wird in der Meldung genannt. Dieses Plugin führt keinen solchen Teil; an seinem Verhalten ändert sich dadurch nichts. Gemessen mit dem Prüfstand auf dem Arbeitsrechner unter PHP 7.4 und 8.4 (3 Vorfassungen zurückgespielt). Am Gerät nicht gemessen.
- **Sicherungsmodul 1.2.11:** Wandelt ein Plugin beim Zurückspielen eine Sicherung aus einer Textdatei um, sagt die Meldung das jetzt mit einem gemeinsamen Satz, und Mängel darin werden in allen Plugins mit denselben Bezeichnungen genannt. Dieses Plugin wandelt keine Textdateien um; an seinem Verhalten ändert sich dadurch nichts. Gemessen mit dem Prüfstand auf dem Arbeitsrechner unter PHP 7.4 und 8.4. Am Gerät nicht gemessen.

## Neu in 0.9.43

- **Verhalten geändert – Einstellungen sichern und zurückspielen mit dem gemeinsamen Sicherungsmodul 1.2.9 statt 1.2.2:**
  - Eine Sicherungsdatei, die ein Editor mit einer unsichtbaren Markierung am Anfang (UTF-8-BOM) gespeichert hat, wird jetzt gelesen wie ohne sie. Bis 0.9.42 wurde sie als nicht lesbare Sicherung abgewiesen.
  - Einträge der geltenden Einstellungen, die diese Fassung nicht kennt (etwa aus einer Bearbeitung von Hand), fallen beim Zurückspielen weiter weg, werden jetzt aber mit ihrem Namen genannt, nie mit ihrem Wert. Bis 0.9.42 fielen sie still weg.
  - Jede unbekannte Einstellung wird in der Meldung genau einmal genannt.
  - Die übrigen Neuerungen der Modulfassungen bis 1.2.9 betreffen Fähigkeiten, die dieses Plugin nicht nutzt; an ihm ändert sich dadurch nichts.
- **Knopf „Dokumentation“:** `plugin.cfg` nennt jetzt `WEBSITE=` mit diesem Repository; LoxBerry übernimmt die Adresse bei der Installation und zeigt sie in der Plugin-Verwaltung als Knopf.
- Sicherungen der früheren Fassungen werden weiter angenommen wie bisher; gemessen mit dem Prüfstand auf dem Arbeitsrechner unter PHP 7.4 und 8.4, der über einen Webserver die echten Knöpfe drückt und 3 Vorfassungen zurückspielt. Am Gerät nicht gemessen.

## Neu in 0.9.42

- **Verhalten geändert – Einstellungen sichern und zurückspielen nach der gemeinsamen Vorlage:** Die Knöpfe im Reiter *Einstellungen* arbeiten jetzt mit demselben Sicherungsmodul wie die übrigen Plugins dieser Reihe. Für den Anwender ändert sich:
  - Die Sicherungsdatei trägt im Kopf neu das Kennzeichen des Plugins (`_plugin` = `LoxBerry-Plugin-BYD-Autos`) und die Fassung (`_fassung`). Eine Datei eines anderen Plugins und eine Datei ohne Kennzeichen werden als Ganzes abgewiesen; es ändert sich dann nichts. Bis 0.9.41 erkannte das Plugin eine fremde Datei nur an ihren unbekannten Einstellungen.
  - Sicherungen dieses Plugins von 0.9.21 bis 0.9.41 tragen noch kein Kennzeichen. Sie werden an ihrem Kopf `_hinweis` erkannt (deutsch und englisch) und weiter angenommen, und die Meldung sagt das. Sicherungen von 0.9.21 bis 0.9.25 kennen den zweiten Haken für eingreifende Befehle (seit 0.9.26) nicht; er behält beim Zurückspielen seinen bisherigen Wert (ab Werk aus), und die Meldung nennt ihn. Bis 0.9.41 wurden diese Sicherungen als unvollständig abgewiesen. Sicherungen von 0.9.3 bis 0.9.20 hatten gar keinen Kopf; sie lassen sich von einer fremden Datei nicht sicher unterscheiden und werden abgewiesen.
  - Eine Einstellung, die diese Fassung nicht kennt, wird nicht übernommen und mit ihrem Namen gemeldet, nie mit ihrem Wert – oben in der Datei und in den Blöcken Sprachausgabe (`tts`) und Regeln der Sprachausgabe (`ansage_regeln`). Die übrigen Einstellungen werden zurückgespielt. Bis 0.9.41 wies ein unbekannter Name die ganze Datei ab.
  - Ein leerer Wert in der Sicherung überschreibt keinen bestehenden; der bisherige Wert bleibt, und die Meldung nennt den Namen. Das gilt auch für die Zugangsdaten. Bisher behielten nur das Aktionstoken und die Zugangsdaten ihren Wert, ohne dass die Meldung es sagte; ein leeres MQTT-Präfix wies die Datei ab.
  - Nach dem Zurückspielen wird der Abrufdienst neu gestartet, wenn er läuft, damit er mit den zurückgespielten Werten arbeitet; die Meldung sagt, was mit ihm geschah. Die Abodatei des MQTT-Gateways folgt dem zurückgespielten Präfix wie beim Speichern im Reiter *MQTT*. Bis 0.9.41 lief der Dienst mit dem alten Stand weiter.
- Unverändert: Eine Datei mit einem unzulässigen Wert ändert gar nichts, und alle Beanstandungen werden genannt. Aktionstoken und Zugangsdaten (Benutzername, Passwort, Steuer-PIN, Land) gehören in die Datei, die Sprechtoken nicht; eine Datei, die ein Sprechtoken trägt, wird abgewiesen. Nach dem Zurückspielen zieht die Zweitschrift mit.
- **Einbindung über MQTT berichtigt:** Im Reiter *Einbindung in Loxone* und in der Hilfe stand, das MQTT-Gateway lege die Virtuellen Eingänge selbst an. Jetzt steht dort, dass man sie in Loxone Config mit genau dem Titel anlegt, den das Gateway vergibt; das Gateway ordnet nur über den Namen zu.
- **Verhalten geändert – Zurückspielen nur mit Haken:** Zwischen dem Feld für die Sicherungsdatei und dem Knopf „Einstellungen zurückspielen“ steht ein Haken „Ja, die geltenden Einstellungen durch die Sicherung ersetzen“, ab Werk aus. Ohne ihn wird die Datei nicht gelesen und nichts geändert, und die Meldung sagt es. Haken, Text und die Prüfung der hochgeladenen Datei (über das Formular gekommen, höchstens 256 KB) kommen aus dem gemeinsamen Sicherungsmodul 1.1.0 und sind in allen Plugins dieser Reihe gleich.
- **Gemeinsames Sicherungsmodul 1.2.0:** Das Modul kann jetzt, was einzelne Plugins dieser Reihe bisher selbst darum herum gebaut haben (Entscheidung „Einheitlichkeit“). Die Prüfung „die Datei trägt ein Sprechtoken“ liest den Block der Datei jetzt über das Modul statt über eine eigene Umgehung; am Verhalten ändert sich nichts. Die Zugangsdaten (`zugang_benutzer`, `zugang_passwort`, `zugang_pin`, `zugang_land`) liest das Modul als flachen Teil; die Sicherungsdatei sieht aus wie bisher.
- **Gemeinsames Sicherungsmodul 1.2.1:** Ein Vermerk, der nie aus einer Sicherungsdatei kommt (etwa, dass ein Sprechtoken aus einem Nachbar-Plugin übernommen wurde), behält beim Zurückspielen seinen geltenden Wert. An diesem Plugin ändert sich dadurch nichts; es setzte den Vermerk schon bisher selbst wieder ein.
- **Gemeinsames Sicherungsmodul 1.2.2:** Fehlt eine Einstellung in der Sicherung und setzt das Plugin ihren Wert nach einer eigenen Übergangsregel (etwa aus einer verwandten Einstellung derselben Sicherung), bleibt dieser Wert beim Zurückspielen, und die Meldung nennt ihn als nach einer Übergangsregel abgeleitet – nicht als Werkseinstellung und nicht als bisherigen Wert. An diesem Plugin ändert sich dadurch nichts.
- Gemessen mit einem Prüfstand auf dem Arbeitsrechner unter PHP 7.4 und 8.4, der über einen Webserver die echten Knöpfe drückt, mit den Sicherungen der Vorfassungen 0.9.6 bis 0.9.41; am Gerät nicht gemessen.

## Neu in 0.9.41

- **Vorprüfung der Sprachausgabe wie die Brücke:** Steht die Sprachausgabe in der Konfiguration als Liste (etwa `"tts": []`, so schrieb das Speichern ein leeres Objekt bis 0.9.39), nimmt die Vorprüfung im Dienst sie jetzt wie die Brücke als „aus“. Bisher hielt der Dienst sie für „an“ und rief die Brücke auf, die dann mit „aus“ ablehnte. Gesprochen wurde in beiden Fassungen nichts; es entfallen nur der vergebliche Aufruf und seine Protokollzeile. Gemessen im Prüfstand auf dem Arbeitsrechner unter PHP 7.4 und 8.4, am Gerät noch nicht.

## Neu in 0.9.40

- **Leere Objekte bleiben auch beim Speichern erhalten:** Bisher wurde ein leeres Objekt (`{}`) in `byd.json` bei jedem Speichern außerhalb des Vervollständigens zu einer leeren Liste (`[]`), etwa beim Erzeugen eines Tokens, beim Übernehmen des Sprechtokens, beim Speichern einzelner Reiter oder bei der Wiederherstellung aus der Zweitschrift. Hörbar war das nicht: Die Brücke `bin/by_ansage.php` liest `{}` und `[]` beide als „aus“. Nur die Vorprüfung im Dienst nahm `[]` als „an“ und rief die Brücke dann vergeblich auf (berichtigt 11.11.2026; bis dahin stand hier, die Ansage sei „an“ gewesen). Jetzt behält `by_config_speichern()` die leeren Objekte der bisherigen Datei bei, bei der Wiederherstellung die der Zweitschrift. Was dort schon `[]` ist, bleibt `[]`. Gemessen im Prüfstand auf dem Arbeitsrechner unter PHP 7.4 und 8.4, am Gerät noch nicht.

## Neu in 0.9.39

- **Konfiguration wird nach einem Update vervollständigt:** Fehlen in `byd.json` Einstellungen, die eine neuere Fassung mitbringt, werden sie jetzt einmal in die Datei eingetragen – beim Update durch `postupgrade.sh`, sobald die Marke der Aktualisierung entfernt ist, und bei jedem Start des Dienstes, bevor er die Konfiguration liest (neu: `bin/by_vervollstaendigen.php`, geschrieben wird über `by_lib.php`). Das Protokoll `byd.log` nennt die ergänzten Namen, keine Werte. Bisher ergänzten Oberfläche und Dienst fehlende Einstellungen nur beim Lesen; in die Datei kamen sie erst beim nächsten Speichern in der Oberfläche. Eingetragen wird jeweils die Vorgabe – genau der Wert, mit dem Oberfläche und Dienst bisher gearbeitet haben; am Verhalten ändert sich dadurch nichts. `endpunkt_ein` trägt wie bisher `postinstall.sh` beim Update ein; das Vervollständigen trägt es nicht ein, ein festgeschriebenes „aus“ könnte eine spätere Aktualisierung nicht mehr berichtigen.
- Geschrieben werden die Werte aus der Datei, wie sie dort stehen, plus die fehlenden Vorgaben; Schlüssel, die das Plugin nicht kennt, bleiben stehen, die Zweitschrift zieht mit. Nicht angefasst werden eine fehlende, leere oder unlesbare Datei, eine ohne gültiges Aktionstoken und jede Datei, solange eine Aktualisierung läuft. Gemessen im Prüfstand auf dem Arbeitsrechner unter PHP 7.4 und 8.4, dazu ein echter Lauf des Dienststarts (der Abruf bei BYD durch eine Attrappe ersetzt) und von `postupgrade.sh`; am Gerät ist es noch nicht gemessen.
- Leere Objekte (`{}`) in der Datei bleiben beim Vervollständigen erhalten, auch verschachtelte und solche unter unbekannten Schlüsseln; sie werden dabei nicht mehr zu leeren Listen (`[]`). Das übrige Speichern blieb in 0.9.39 noch, wie es war; seit 0.9.40 gilt es dort auch.

## Neu in 0.9.38

- Gemeinsames Sprachmodul 1.4.3: Als LoxBerry-Wurzel aus `LBHOMEDIR` gilt für die Sprachausgabe nur noch ein Ordner mit `config/plugins`, `data/plugins` und `config/system/general.json`; bis 1.4.2 genügte `config/system`, und ein Prüfstand oder Rest mit diesem Ordner wurde wie ein LoxBerry gelesen. Auf einem LoxBerry ändert sich nichts.

## Neu in 0.9.37

- Sprachdateien: Die Texte stehen jetzt in der Reihenfolge, in der der Spracherzeuger sie schreibt. Schlüssel und Texte sind unverändert; an der Oberfläche ändert sich nichts.

## Neu in 0.9.36

- Gemeinsames Sprachmodul 1.4.2: Wird eine Ansage bewusst nicht gesprochen (gerade eben schon gesagt, gesperrt oder Ruhezeit), steht das im Protokoll jetzt so – und nicht mehr als Fehler.

## Neu in 0.9.35

- Heimatposition: Unter dem Feld „Heimatposition: Breite“ steht ein Link zu einer Karte (mapatlas.eu). Dort die Adresse eingeben und die Zahlen unter „Dezimalgrad“ kopieren. Beide Zahlen dürfen auch zusammen ins Feld „Heimatposition: Breite“ kopiert werden („50.123, 8.456“, getrennt durch Komma, Semikolon, Schrägstrich oder Leerzeichen, Dezimalpunkt); das Plugin teilt sie beim Speichern auf, wenn das Feld Längengrad leer ist oder schon die zweite Zahl trägt. Eine einzelne Zahl mit Komma („51,3“) wird nicht aufgeteilt.

## Neu in 0.9.34

- **Update:** Scheitert die Sicherung oder die Marke, bricht das Update ab und die bisherige Fassung bleibt.
- **Sprechtoken:** Ein von Hand eingetragenes Alexa- oder Google-Token wird nicht mehr vom Token des Nachbar-Plugins überschrieben.
- **Formular:** Tafel- und HomePod-Felder gehören jetzt zu den Feldern, die eine Beanstandung im Formular mitführt und markiert. Ein beanstandeter Tafel- oder HomePod-Name bleibt zur Korrektur im Feld stehen.

## Neu in 0.9.33

- Vor einem Download wird jeder offene Ausgabepuffer geleert: PHP-Warnungen oder Reste landen nicht mehr in der heruntergeladenen Datei.

## Neu in 0.9.32

* **Ansagen auch auf den offenen Dashboard-Tafeln, ab Werk an.** Mit Dashboard ab 0.9.40 und einer offenen Tafel kommt jede Ansage dieses Plugins auch dort an: Gong, Sprache und der Text groß. Ohne Dashboard oder ohne offene Tafel wird das Ziel ohne Fehler übergangen. Ausschalten: Reiter *Einstellungen*, Haken „Auch auf offenen Dashboard-Tafeln ansagen“; ein gespeichertes Aus bleibt. Es gelten dieselben Regeln wie für die Lautsprecher.
* **Gemeinsame Sprachausgabe 1.4.0.** Einstellungen und ein gespeichertes Aus bleiben, wie sie sind; am Gerät ist nichts einzurichten.

## Neu in 0.9.31

**Ab dieser Fassung sind die Sprachansagen ab Werk an, auch nach einem Update, wenn Sie die Ausgabeart nie gespeichert haben.** Eine gespeicherte Einstellung bleibt, wie sie ist, auch „aus“. **Ausschalten:** Reiter *Einstellungen*, Abschnitt Sprachausgabe, Ausgabeart **„aus“** wählen und speichern; das bleibt auch nach jedem weiteren Update aus.

* **Was angesagt wird:** Ladung beendet, keine Daten mehr und Kabel vergessen, jeder Anlass mit eigenem Haken. Bisher galt „höchstens eine je Stunde“, jetzt einstellbar, ab Werk 30 Minuten.
* **Wohin:** ab Werk zugleich Loxone Music Server (braucht seine Adresse), Google-Lautsprecher über Chromecast4lox (braucht dort ein Standardgerät oder hier den Namen) und Amazon Echo über Alexa-NG. Ein Ziel, das nicht bereitsteht, wird ohne Fehler übergangen; der Reiter *Test* sagt, was ihm fehlt. Das Sprechtoken der beiden Plugins müssen Sie nicht abschreiben: Es wird übernommen, in der Konfiguration gespeichert und nachgezogen; ein von Hand eingetragenes bleibt.
* **Wann nicht:** Nachtruhe 22 bis 7 Uhr (einstellbar, wird nicht nachgeholt; Dringendes spricht trotzdem), dieselbe Ansage höchstens einmal in 30 Minuten (einstellbar) und solange Loxone das retained MQTT-Thema `haus/ansage/ruhe` auf 1 setzt (das gilt auch für Dringendes). Die Testansage im Reiter *Test* spricht immer.
* **Der Minutenlauf wartet nicht auf Lautsprecher:** Gesprochen wird in einem eigenen Vorgang.

Neu sind drei Dinge, keines davon braucht Loxone:

* **Sammelthemen, ab Werk an:** `haus/fahrzeug/<name>/soc`, `reichweite_km`, `kabel`, `laedt`, `zuhause` (retained, ohne Aussage `-`) und `zaehler` (je Minute, nie retained), damit andere Plugins und Loxone ein Fahrzeug lesen können, gleich welcher Marke. Kein Standort, keine Fahrgestellnummer. Ein Stand, der älter als 6 Stunden ist, gilt als „keine Aussage“. Ausschalten: Reiter *MQTT*; das räumt die Themen ab. Die Deinstallation räumt sie ebenfalls ab. Sendet unter demselben Namen noch eine andere Linie (fremder Zähler), warnt der Reiter *Test*, und die Themen dort bleiben stehen.
* **Kabel vergessen:** Steht das Auto zu Hause ohne Kabel und liegt der Akku unter 30 %, meldet es sich ab 20 Uhr, am Morgen nach der Nachtruhe oder vor einer Abfahrt über Ansage und (wenn eingeschaltet) SignalBot. In der Nachtruhe wartet es. Höchstens einmal je Standzeit und Tag. Unbekannte Werte warnen nie.
* **Vorklimatisierung mit Mindest-Akku:** Unter 20 % (einstellbar) unterbleibt sie, ohne einen Versuch zu verbrauchen; das Thema `vorklima` zeigt 5. Wahlweise nur mit gestecktem Kabel (ab Werk aus, Stand 6). Ist der Stand unbekannt, klimatisiert das Plugin wie bisher.

Geprüft ohne Fahrzeug und ohne Konto, mit einem Prüfbroker und der echten paho-Bibliothek; am Gerät nicht gemessen. `kabel` und `laedt` entstehen aus dem Ladezustand `LADEZUST`, dessen Kennzahlen nur aus einer fremden Rohausgabe belegt sind. Ob das Auto fährt, liest die Kabel-Warnung aus `TEMPO`.

* **Berichtigt:** Das große Formular im Reiter *Einstellungen* ließ sich seit 0.9.29 nie speichern (es verlangte die Felder der Hausform), und die Hausform verlor nach einer Beanstandung ihre Eingaben.

## Neu in 0.9.30

Bilder der Einbindung erneuert: Die Seitenbilder zeigen jetzt die Musterprojekt-Seiten in der Hausform (MQTT-Gateway V2 und Befehlsbrücke statt der früheren HTTP-Vorlagen). Sonst keine Änderung gegen 0.9.29.

## Neu in 0.9.29

Hausform (Gruppe 42) - alles Neue ist ab Werk aus; wer die HTTP-Vorlagen nutzt, aendert nichts.

- **MQTT-Gateway V2:** der Reiter MQTT zeigt die Datenpunkte, die im Gateway anzuhaken sind (Thema, Gateway-Name,
  Noncached), der Reiter Test prueft sie gegen die Subscriptions des Gateways. Neues Lebenszeichen
  `byd/zaehler` (0...999 je Durchgang, nie behalten) - die Ausfallerkennung in Loxone haengt daran.
  `byd/ok` und `byd/ts` bleiben. Neue Fahrzeugthemen `VORKLIMA`, `LADEKOSTEN`, `LADEPREIS` (nur MQTT/JSON).
  Kopfkachel MQTT mit Autostart und Gateway-Fassung.
- **Befehle aus Loxone ueber MQTT** (Befehlsbruecke 1.0.2): `publish byd/befehl/<name> <wert>` an den Ausgang
  "LoxBerry MQTT-Gateway", Quittung unter `.../quittung` ("uebergeben" = in der Warteschlange des Dienstes).
  Haken "Befehle ueber MQTT annehmen" (ab Werk und beim Update aus); Verriegeln, Entriegeln, Suchen und Blinken
  nur mit dem eigenen zweiten Haken UND "Eingreifende Befehle zulassen". PIN- und Stundenbremse gelten fuer alle
  Wege gemeinsam. Vorlage im Reiter MQTT.
- **HTTP-Endpunkt** haengt am Haken "HTTP-Endpunkt" (Reiter MQTT): beim Update bleibt er an, eine
  Neuinstallation hat ihn aus (403 `ENDPUNKT_AUS`; `?selftest=1` bleibt offen). Antworten sonst byte-gleich.
- **Vorklimatisierung** nach den Regeln des Hauses: Minuten bis zur Abfahrt wahlweise aus `haus/abfahrt`,
  ausgeloest nur bei 1 bis Vorlauf Minuten (bis 0.9.28 bis zu 5 min zu frueh und noch bei 0), hoechstens zwei
  "Klima ein" je Abfahrt, erledigt erst nach Annahme durch BYD (bis 0.9.28 nie wiederholt), Merker uebersteht
  einen Neustart; wahlweise nur bei Anwesenheit und nur bei Kaelte/Hitze (Aussentemperatur aus Loxone).
- **Behaltene MQTT-Werte** fremder Themen gelten nicht mehr als frisch (bis 0.9.28 frisch zum Empfangszeitpunkt).
- **Update ohne Verlust:** neben der Ladehistorie ueberstehen jetzt auch Fahrzeugnummern und Merker, die
  Anmeldesperre, die PIN-Bremse, eine laufende Ladung (Ladekosten), die Kosten der letzten Ladung und die
  Wiederholsperre der Ansagen ein Update (`config/plugins/bydautos.backup.daten.tar`, danach entfernt).
- **LoxBerry-Healthcheck** (`bin/healthcheck`): laeuft der Dienst, sind Herzschlag und letzter gelungener Abruf
  frisch, stehen MQTT-Gateway, Broker-Verbindung, Datenpunkte V2 und Befehlsbruecke; ohne Zugangsdaten
  "nicht eingerichtet" (Hinweis, kein Fehler). Keine Zugangsdaten, VIN oder Kennzeichen in der Ausgabe.
- **MQTT: Messwert ohne Aussage = -1** (wie die anderen Plugins; Innenraumtemperatur -999, Breite/Laenge weiter
  ohne Wert). Bis 0.9.28 ging er gar nicht hinaus. Die HTTP-Statuszeile ist unveraendert (Strich).
  Schaltsignale sind ausgenommen: die Ladeempfehlung `LADEEMPF` geht ohne Aussage als 0 hinaus (nie -1 - das
  hiesse in Loxone "laden").
- **Ladekosten je Ladung zu Hause** aus `haus/strompreis` (Spalten im Reiter Ladungen; -1, wenn der Preis fuer mehr
  als 10 % fehlt - nie geschaetzt), Ladeempfehlung und Laden-1 wahlweise aus `haus/strompreis`, Abruf bei
  Ankunft, Meldungen an SignalBot mit Testknopf. Sprachausgabe 1.2.1 (Sonos4Lox und SonoX waehlbar).
* **Mehrere Lautsprecher gleichzeitig (Sprachmodul 1.2.1):** Unter der Ausgabeart (jetzt „Ziel 1“) nimmt die Tabelle
  *Weitere Ausgabeziele (gleichzeitig)* bis zu fünf weitere Ziele auf – etwa Google-Lautsprecher (Chromecast 4 Lox NG)
  in einem Raum und Amazon Echo (Alexa-NG) in einem anderen neben dem Loxone Music Server. Die Ansage geht an alle
  eingeschalteten Ziele zugleich (eine Ansage dauert so lange wie das langsamste Ziel, höchstens 20 s);
  scheitert eines, sprechen die anderen. Protokoll und Reiter Test nennen jedes Ziel, im Reiter Test gibt es je Ziel
  eine Testansage. Die bestehende Einstellung ist unverändert Ziel 1; ohne weitere Ziele verhält sich alles wie in
  0.9.28. Antwort an Loxone, MQTT-Themen und Brückenbefehl `ansage` bleiben, wie sie sind.
* **Vor einem Zurückgehen** auf 0.9.28 oder älter die weiteren Ziele entfernen: ältere Fassungen kennen die Liste nicht
  und fielen beim Laden auf die Werkseinstellung der Sprachausgabe zurück.
- Herstellerseitig nur mit Attrappen geprueft (kein BYD-Konto im Haus) - BETA.

## Neu in 0.9.28

**Reifendrücke immer in bar.** Das Fahrzeug kann bar, psi oder kPa melden (`REIFENEH` 1/2/3), das Plugin rechnet um.
Anlass ist Issue #1: derselbe BYD Seal U meldete am 14.09. Kennung 1 und 2,7 bar, am 19.10. Kennung 3 und Drücke wie
277 – das ist kPa, stand aber als „277 bar“ in Loxone. `REIFENVL`, `REIFENVR`, `REIFENHL` und `REIFENHR` kommen jetzt über
MQTT, die HTTP-Zeile, `aktion=json` und in der Oberfläche immer in bar, auf zwei Nachkommastellen: Kennung 1 unverändert,
2 (psi) × 0,0689476, 3 (kPa) ÷ 100. Fehlt die Kennung oder ist sie unbekannt, wird nicht umgerechnet; ein Wert über 20
gilt dann als unplausibel und kommt als `-1`, ebenso ein negativer Wert. `REIFENEH` bleibt die Rohkennung.
Die Loxone-Vorlage erlaubt für die vier Drücke jetzt -1 bis 6 (bisher 0 bis 6); sie im Reiter *Einbindung in Loxone*
neu erzeugen, wer -1 sehen will. Die Seiten des Musterprojekts bleiben unverändert.

## Neu in 0.9.27

Textnachzug zum Musterprojekt, Reiter **Einbindung in Loxone**, Seite „BYD Autos Laden und Klima“: Spotpreis aWATTar liefert die
Werte jetzt über MQTT. Nr. 6 ist deshalb ein Virtueller Eingang `spot_awattar_rank` (bisher Virtueller HTTP-Eingang-Befehl
`SPOT_RANK` aus der Vorlage „Spotpreis aWATTar“): Virtuellen Eingang mit dem Namen aus der Namenstabelle im Reiter ‚Einbindung in Loxone‘ des Plugins Spotpreis aWATTar (ab 1.2.38) anlegen.
Kasten, Hinweise und Bild der Seite sind nachgezogen. Das Plugin selbst und seine Vorlagen sind unverändert.

## Neu in 0.9.26

Einbindung in Loxone in Vollausstattung: vier Seiten aus dem gemeinsamen Musterprojekt mit vier Bildern und
Schritt-für-Schritt-Anleitung, feste Vorlagentitel, ein eigener Befehl „Klima aus“ – und ein **zweiter Haken**
für die eingreifenden Befehle.

* **Zweiter Haken „Eingreifende Befehle zulassen“** (Reiter Einstellungen, ab Werk **aus**): Verriegeln und
  Entriegeln, Fahrzeug suchen (Hupe und Licht) und Blinken wirken auf ein Fahrzeug im öffentlichen Raum und hängen
  nicht mehr allein am Haken „Schreibende Befehle zulassen“. Ohne den zweiten Haken antwortet der Endpunkt mit
  HTTP 403 und `SET;OK=0;GRUND=EINGRIFF_GESPERRT`, der Dienst weist sie ebenso ab (auch aus dem Reiter Test; der
  Trockenlauf nennt die Sperre), und die Vorlage der Steuerbefehle enthält sie nicht. **Wer diese Befehle schon
  nutzt, setzt nach dem Update den zweiten Haken** – sonst wirken sie nicht mehr. Form wie AudiConnect und
  VolkswagenID; der Reiter Test zeigt den Stand in einer eigenen Zeile.
* **Reiter „Einbindung in Loxone“, Schritt 8:** Statt der bisherigen Liste mit 59 Zeilen stehen dort die vier
  Seiten des [LoxBerry-Plugins Musterprojekts](https://github.com/timanders22/LoxBerry-Plugins-Musterprojekt), je
  mit Kasten „So übernehmen Sie diese Seite“, Tabelle, Hinweisen und Bild: „BYD Autos“ (30 Zeilen: läuft es,
  Störung über `OK` und eine Analogwertvalidierung auf `ALTER`, Ladestand und Reichweite knapp, Ladung beendet),
  „BYD Autos Laden und Klima“ (35: Ladefreigabe für die eigene Wallbox aus Ladeempfehlung oder günstiger Stunde,
  Klima mit Zieltemperatur, Schaltuhr Mo–Fr 06:40–07:00 nur bei Anwesenheit, Sitz- und Batterieheizung,
  Sofortabruf), „BYD Autos Fahrzeug“ (28: Schlösser, Türen, Fenster, Meldung „offen“ nur abgestellt, Fenster
  schließen auch bei Regen) und „BYD Autos Werte“ (22: Reifendruck mit Warnung, Kilometer heute, Verbrauch).
* **Wer die alte Liste gebaut hat:** Der Klima-Ausgang hing dort an einem digitalen ODER und bekam `temp=1` – das
  Plugin wies ab, die Klimatisierung startete nie. Ein stehender LoxBerry meldete nie (OK und ALTER frieren ein);
  die neue Seite „BYD Autos“ nimmt dafür eine Analogwertvalidierung.
* **Vorlagen:** Titel fest `BYD_1_<FELD>` bzw. `BYD_1_<BEFEHL>` (wie Audi, Skoda, VW), der Kommentar trägt die
  übersetzte Bezeichnung – bis 0.9.25 war es umgekehrt. Kennzahl- und 0/1-Felder zeigen ganze Zahlen (`<v.0>`).
  Steuerbefehle: Klima mit `<v.1>` und **ohne** Ausbefehl, dazu der neue Befehl `BYD_1_KLIMA_AUS`; Sitz- und
  Batterieheizung mit `<v.0>` und dem Ausbefehl `stufe=0` (bisher leer – das ist die einzige Änderung am
  Verhalten der Vorlage). Suchtexte und Adressen bleiben; wer Klima aus oder Stufe 0 nutzen will, liest die
  Vorlage der Steuerbefehle neu ein. Knöpfe für die Vorlagen gibt es jetzt **je Fahrzeug**.
* **Texte berichtigt:** MQTT und HTTP gelten als gleichwertig (das Musterprojekt nimmt HTTP), Schritt 5 nennt
  `<v.1>`/`<v.0>` und „Klima aus“, Schritt 7 die Analogwertvalidierung auf `ALTER`.
* Gerendert unter PHP 7.4, 8.4 und 8.5, nicht am Gerät angesehen; an keinem Fahrzeug gemessen.

## Neu in 0.9.25

Baustein-Liste in der Schreibweise des Leitungswerkzeugs, gemeinsame Sprachausgabe 1.1.2.

* **Baustein-Liste (Reiter Einbindung in Loxone):** Die Spalte „Eingänge verbinden mit“ nennt die
  Quellen in fester Form: `#1` statt „I ← #1“, `I1 = #43, I2 = #44` statt „I1 ← #43, I2 ← #44“.
  Was aus der eigenen Anlage kommt (Anwesenheit, Visualisierung), bleibt in Worten; vor „Anwesenheit
  (invertiert)“ stand fälschlich ein „#“. Gleiche Bausteine, gleiche Verbindungen.
* **Sprachausgabe 1.1.2:** gemeinsames Modul und Abschnitt [ANSAGE] mit 157 Sätzen. Den Satz zu einem
  unbekannten Eintrag im Block der Sprachausgabe bringt jetzt das Modul mit; die eigene Umlenkung ist
  gestrichen (gleicher Wortlaut). Dazu aus dem Modul: Zeichenzahl bei kaputtem UTF-8 in Zeichen, die
  Meldung „Port abgewiesen“ nennt das Feld nicht mehr doppelt.
* Gerendert unter PHP 7.4, 8.4 und 8.5, nicht am Gerät angesehen.

## Neu in 0.9.24

Kopf wie alle Hausplugins: Statusübersicht über den Reitern, Zusammenfassung oben im ersten Reiter.

* **Zusammenfassung** des Plugins in einem grünen Kasten oben im Reiter Einstellungen; der gelbe Hinweis
  „ungeprüft“ steht unverändert darunter.
* Die Statuskacheln über den Reitern (Dienst, letzter Abruf, Fahrzeuge, Selbstprüfung) bleiben, wie sie sind.
* Nur Oberfläche; gerendert unter PHP 7.4, 8.4 und 8.5, nicht am Gerät angesehen.

## Neu in 0.9.23

Ansagen über die gemeinsame Sprachausgabe der Plugins dieses Hauses (Nr. 36). Gemessen unter PHP 7.4 und 8.5
gegen Attrappen (Music Server, Alexa-NG); nicht am Gerät, nicht an einem echten Lautsprecher.

* **Neu: das Plugin sagt einzelne Ereignisse an (ab Werk aus).** Reiter Einstellungen, Abschnitt
  „Sprachausgabe“: Loxone Music Server, MusicServer4Home, eine eigene Adressvorlage, Alexa-NG oder
  Google-Lautsprecher (Chromecast 4 Lox NG). Anlässe, jeder einzeln abwählbar: Ladung beendet (mit
  Ladestand) und keine Daten mehr. Angesagt wird nur ein Wechsel, derselbe Anlass je Fahrzeug höchstens
  einmal je Stunde; nach einem Neustart des Dienstes spricht die erste Abfrage nie. MQTT, Loxone und die
  Benachrichtigungen bleiben unverändert.
* Türen, Schloss, Licht und Klimatisierung werden nicht angesagt: BYD liefert Türen und Schloss nur als
  gerätespezifische Rohwerte, Licht und Klimatisierung gar nicht.
* Adresse des Music Servers und Adressvorlage müssen im Heimnetz liegen.
* Testansage per Knopf im Reiter Test; die Zeile „Sprachausgabe“ zeigt Ausgabeart, letzte Ansage und die
  eingeschalteten Anlässe.
* Die Sprechtoken für Alexa-NG und Chromecast 4 Lox NG stehen nie in der Seite, im Protokoll oder in einer
  Sicherung; eine Sicherungsdatei, die eines trägt, wird abgewiesen. Eine Sicherung von 0.9.22 lässt sich
  weiter zurückspielen.

## Neu in 0.9.22

Verbesserungen aus dem Durchgang (Verbesserungsliste
`Pruefung-Durchgang-2026-09-29/VERBESSERUNGEN_OFFEN.md`, Entscheidungen 16, 19 und 21).
Gemessen an einer pybyd-Attrappe unter PHP 7.4, 8.3 und 8.5; nicht am Fahrzeug.

* **Befehlsbremse:** Derselbe Sollwert je Fahrzeug (Klima an/aus samt Temperatur
  und Laufzeit, Klimaplan, Verriegeln, Sitzklima, Batterieheizung, Fenster
  schließen) geht innerhalb von 60 s nur einmal hinaus; sonst `UNVERAENDERT=1`.
  Abruf, Suchen und Blinken sind ausgenommen, ein 429 gibt es nicht, die
  Stundengrenze bleibt. Lässt sich der Merker nicht führen, antwortet der Endpunkt
  mit 503 und sendet nichts.
* Die Importdatei der Ausgänge trägt an jedem Befehl die Methode `GET`.
* **Nach einer Beanstandung wird nichts gespeichert:** Themen mit Anführungs- oder
  Steuerzeichen, mit Schrägstrich am Rand oder nur aus `/`, ein leerer Grenzwert
  und Felder, die nicht als Text ankommen, werden beanstandet statt still
  angepasst; die Eingaben kommen markiert zurück.

## Neu in 0.9.21

Verbesserungen aus dem Durchgang vom 30.09.2026 (Verbesserungsliste
`Pruefung-Durchgang-2026-09-29/VERBESSERUNGEN_OFFEN.md`). Gemessen an Attrappen
für pybyd, Broker und Spotpreis-Plugins unter PHP 7.4, 8.3 und 8.5, Dienst mit
paho 1.6.1; nicht am Gerät, ohne BYD-Konto.

* **Anmeldesperre meldet sich einmal** im Benachrichtigungsbereich des LoxBerry;
  neue Zugangsdaten beenden sie.
* Der Selbsttest prüft, ob pybyd die Ausnahmeklasse für eine gescheiterte
  Anmeldung führt; fehlt sie, steht dort eine WARNUNG.
* Neuer Knopf **„Ladevorgänge herunterladen (CSV)“**.
* **Neu, ab Werk aus: Ladeempfehlung aus Spotpreis aWATTar oder Tibber.** Aus
  dem Preisrang der Stunde entsteht `lade_empfehlung` (1 = günstig laden,
  0 = nicht, `-` = keine Aussage) mit `lade_empfehlung_grund`, beide flüchtig über
  MQTT. Schweigt die Quelle, geht `-` hinaus, und der Reiter Test zeigt gelb.
  Nach einem Dienststart dauert es bis zu 30 min (aWATTar) bzw. bis zur nächsten
  Stunde (Tibber). Am Auto wird nichts geschaltet.
* **Nach einer Beanstandung wird nichts gespeichert** – auch die übrigen Felder
  und Zugangsdaten nicht (bis 0.9.20 wurden sie übernommen). Die eingetippten
  Werte stehen wieder im Formular, das Feld ist rot; Passwort und PIN nie.
* Die Sicherung trägt einen lesbaren Kopf; „Einstellungen sichern“ warnt gelb
  und nennt in `_warnung` die Namen der Werte, die das Zurückspielen abweisen
  würde. Ältere Sicherungen lassen sich weiter zurückspielen.

## Neu in 0.9.20

Sammelnachzug vom 30.09.2026, sonst keine Änderung: `curl_close()` wird nur
noch unter PHP 7 aufgerufen. Ab PHP 8.0 wirkt der Aufruf nicht mehr, und
PHP 8.5 meldet ihn zur Laufzeit als veraltet. Bei eingeschalteter
Fehleranzeige konnte diese Meldung vor einer Antwort an Loxone landen. Am
LoxBerry mit PHP 7.4 ändert sich nichts.

## Neu in 0.9.19

Durchgang vom 29./30.09.2026 mit vier Prüfern (Code, Oberfläche, Installer,
MQTT). Alles an Attrappen gemessen; ein BYD-Konto gibt es hier nicht. Befunde
mit Datei:Zeile: `Pruefung-Durchgang-2026-09-29/BYD-Autos_BEFUNDE_UND_VERBESSERUNGEN.md`.

**Schutz des BYD-Kontos**

* **Anmeldesperre.** Abgewiesene Anmeldungen werden in einer Datei im
  Datenordner gezählt, die Wächter und Neustart überlebt. Nach 5 Abweisungen in
  24 Stunden meldet sich das Plugin nicht mehr an, bis im Reiter
  *Einstellungen* das Passwort neu eingetragen und gespeichert ist. Bis 0.9.18 löschte jeder
  Wächterlauf den Zähler: bei falschem Passwort bis zu etwa 1 440
  Fehlanmeldungen am Tag.
* **PIN-Bremse.** Nach 3 gescheiterten Freischaltungen sind schaltende Befehle
  60 Minuten gesperrt, dazu höchstens 30 schaltende Befehle je Stunde. Vorher
  gingen 12 falsche PINs in 8 Sekunden hinaus.
* Der Knopf *Feldzuordnung vorschlagen* meldet sich neben dem laufenden Dienst
  nicht mehr eigens an, sondern liest dessen Abbild.
* **Grenze:** Gezählt wird eine Ausnahme, deren Klasse auf
  `AuthenticationError` endet. Ob die echte Bibliothek bei falschem Passwort
  so wirft, ist ohne Konto nicht belegt.

**Dienst**

* Ein zweiter Start läuft gegen eine Sperre (`flock`); `stop` beendet alle
  eigenen Dienste und sagt nur, was geschah. Bis 0.9.18 liefen nach zwei
  gleichzeitigen Starts zwei Dienste mit zwei Anmeldungen.
* Ein unbekannter Schalter (etwa `--selftest`) endet mit Rückgabewert 2 und
  startet keinen Dienst mehr.

**Endpunkt**

* `OK=0`, sobald der letzte gelungene Abruf älter ist als das Dreifache des
  eingestellten Takts. Vorher meldete ein toter Dienst beliebig lange `OK=1`.
* Ohne Daten antwortet der Endpunkt mit HTTP 503 (vorher 200).
* Ein Token als Liste (`token[]=`) wird nicht mehr in „Array“ umgewandelt
  und damit immer abgewiesen.

**Sicherung**

* Die Sicherung enthält jetzt **Benutzer, Passwort, Steuer-PIN und Land**. So
  verspricht es der Text am Knopf, und erst damit taugt sie für einen Umzug.
  Behandeln Sie die Datei wie ein Passwort.
* Beim Zurückspielen wird jeder Wert mit denselben Regeln geprüft wie im
  Formular; eine halb gültige Datei ändert nichts. Bis 0.9.18 gab etwa
  `steuerung_ein: "nein"` die Fahrzeugsteuerung **frei**.

**MQTT**

* Ein Zustand, den ein gelungener Abruf nicht liefert, geht als `-` retained
  hinaus statt als stehengebliebener Altwert. Verschwindet ein Fahrzeug aus
  dem Konto, bekommen seine Zustände einmal `-` und `OK` wird 0.
* Scheitert die Anmeldung oder fehlen Zugangsdaten, gehen `ok 0` und
  `fahrzeugN/OK 0` (flüchtig) hinaus. Vorher kam gar nichts, und Loxone
  behielt `OK=1`.
* Das Plugin führt `config/plugins/<ordner>/mqtt_subscriptions.cfg` mit
  `<präfix>/#` selbst; Gateway V1 liest sie. Beim Präfixwechsel und beim
  Abschalten von MQTT werden die alten retained Themen abgeräumt.

**Oberfläche**

* Jedes Absenden endet mit einer Umleitung. F5 wiederholt nichts mehr, auch
  keinen Schaltbefehl im Reiter Test.
* Schon beim ersten Seitenaufruf tragen alle Formulare ihr Merkmal.
  Protokoll leeren nur mit Häkchen.
* Klimatisieren, Sitz- und Batterieheizung stehen in der Loxone-Vorlage als
  **analoge** Ausgänge, weil der Wert aus Loxone kommt. In Loxone Config nicht
  nachgemessen.

**Installation**

* Eine **Neuinstallation** spielt liegengebliebene Zweitschriften nicht mehr
  ein. Token, Zugangsdaten und Ladehistorie einer früheren Installation werden
  nach `.alt` gelegt (0600), mit einer Warnung im Protokoll (`preinstall.sh`).
  Eingespielt wird nur bei einem Update.
* Die Deinstallation räumt auch `.alt`- und `.neu`-Reste ab und zählt nach.

## Neu in 0.9.18

Die Aufforderung am Ende der Installation, die Zugangsdaten des BYD-Kontos
einzutragen, hängt nicht mehr daran, ob der Dienst vor dem Update lief, sondern
am Inhalt von `zugang.json` nach dem Zurückspielen (Benutzer und Passwort,
dieselbe Prüfung `by_inhalt` wie für die Zweitschrift): nach einem gelungenen
Update steht `<OK> Aktualisierung abgeschlossen, Einstellungen uebernommen.` –
bei angehaltenem Dienst mit dem Hinweis, dass er angehalten bleibt –, die
Anleitung nur bei der Erstinstallation oder gescheiterter Rückholung (gemessen
in WSL, `Pruefung-BYD-Autos-0.9.18/postinstall_hinweis.md`).

## Neu in 0.9.17

Nachlese vom 24.09.2026: was der Dienst über sich selbst meldet, geht nicht
mehr zurückbehalten hinaus, die Deinstallation räumt den Broker ab, und die
LoxBerry-Wurzel wird ohne jeden Rückfall bestimmt. Alles in WSL nachgestellt
und gemessen, nicht am Gerät (`Pruefung-BYD-Autos-0.9.17`, 82 Prüfzeilen).

### `FEHLFOLGE` geht nicht mehr zurückbehalten hinaus

`fahrzeugN/FEHLFOLGE` zählt die erfolglosen Abrufe in Folge. Das ist keine
Aussage über das Fahrzeug, sondern eine des Dienstes über sich selbst — und
nach der Hausregel vom 19.09.2026 geht so etwas nie retained hinaus. Von
0.9.9 bis 0.9.16 ging es retained, und zwar gerade im Störungszweig: starb
der Dienst nach einer Erholung, stand im Broker für immer „0 Fehler", und
nach einem Neustart von Broker oder Gateway las Loxone das von einem Dienst,
der nicht mehr lief.

Ab 0.9.17 geht `FEHLFOLGE` ohne `retain`. Der Altwert aus früheren Fassungen
wird **einmal am Broker** gelöscht (leere Nutzlast mit `retain`), und zwar im
selben Lauf unmittelbar vor dem gültigen Wert; danach wird **nachgelesen**,
und erst wenn nichts mehr behalten dasteht, merkt sich das Plugin, dass es
erledigt ist. Dafür meldet es sich mit Brokeruser und Brokerpass aus der
`general.json` am Broker an, wie der Horcher für Abfahrtsassistent und
Ladeempfehlung. Gelöscht wird nur, was dieses Plugin selbst sendet und was
wirklich behalten im Broker liegt.

Grenzen, die dazugehören:

* Fehlt das Python-Modul `paho-mqtt`, ist der Broker nicht erreichbar oder
  weist er die Anmeldung ab, wird nichts gelöscht — das Protokoll sagt es
  (gedrosselt), und der nächste Lauf versucht es erneut. Über den UDP-Eingang
  des Gateways wird im Betrieb bewusst **nicht** gelöscht: dort lässt sich
  nicht nachlesen, ob es gewirkt hat.
* Der Merker liegt im Datenordner, und den räumt der Installer bei jedem
  Update ab. Nach einem Update sieht das Plugin deshalb einmal nach, ob noch
  etwas behalten liegt.
* Nach einem Neustart von Broker oder Gateway fehlt `FEHLFOLGE` in Loxone,
  bis der nächste Abruf durch ist — derselbe Preis wie bei `OK` und `ts`.

`fahrzeugN/ONLINE` bleibt zurückbehalten: `online_state` kommt aus der Cloud
und ist ein Zustand des Fahrzeugs. Im Reiter MQTT steht `FEHLFOLGE` jetzt in
der Spalte *Zurückbehalten* auf „nein".

### Die Deinstallation räumt den Broker ab

Im Kopf von `uninstall/uninstall` stand bis 0.9.16, der Dienst sende nur mit
`publish`, im Broker bleibe nichts stehen. Das stimmte seit 0.9.9 nicht mehr:
gemessen blieben nach der Deinstallation 9 eigene Themen behalten stehen.
Jetzt meldet sich `byd.py --mqtt-leeren` am Broker an, löscht alle eigenen
behaltenen Themen und misst nach (`<OK> MQTT: … am Broker geloescht und
nachgemessen`). Geht das nicht (kein `paho-mqtt`, Broker fort), schickt es
die Löschbefehle über den UDP-Eingang des Gateways und sagt dazu, dass UDP
nichts bestätigt. Fremde Themen unter demselben Präfix bleiben stehen. Ein
Fehlschlag hier bricht die Deinstallation nicht ab.

Ebenfalls in `uninstall`: nach dem Anhalten des Dienstes wurde bis 0.9.16
nach zehn Sekunden mit `kill -9` nachgesetzt, sobald **irgendein** Prozess
die Nummer trug (`kill -0`). Jetzt wird vor jedem Signal argumentweise
nachgesehen, ob es noch der Dienst ist — gemessen an einem Prozess, der auf
das erste Signal hin eine fremde Befehlszeile annahm: bis 0.9.16 tot, jetzt
unberührt.

### Die LoxBerry-Wurzel: ohne Rückfall

In 0.9.16 stand hier: „Die installierte Lage … gilt weiter auch ohne
`general.json`." Das war ein fester Rückfall unter anderem Namen. In einem
fremden Baum, der `config/plugins` und `data/plugins` trug, aber kein
`general.json`, gemessen:

* `dienst.sh start` und der Wächter starteten dort den Dienst, `stop` hielt
  den Dienst dieses Baums an, `status` antwortete „gestoppt";
* `byd.py --selbsttest` legte dort `log/plugins/bydautos` an;
* die Oberfläche legte dort `byd.json` mit neuem Aktionstoken an.

Ab 0.9.17 gilt überall dieselbe Regel: zuerst `LBHOMEDIR`, wenn es
`config/plugins` und `data/plugins` trägt, sonst die Suche aufwärts nach
einem Verzeichnis **mit** `config/system/general.json`. Findet sich keines,
bricht `dienst.sh` bzw. `byd.py` mit `FEHLER: Es wurde kein
LoxBerry-Wurzelverzeichnis gefunden` ab, und die Oberfläche arbeitet im
Archivmodus in ihrem eigenen Ordner. Weggefallen sind dabei auch der feste
Pfad `/home/loxberry/loxberry` der Oberfläche und ein Pfad ab `/`, den die
Sprachdateisuche ohne Wurzel baute.

### Ein ausgepacktes Archiv wirkt nicht auf die Anlage

Liegt ein ausgepacktes Archiv **unter** einer echten LoxBerry-Wurzel, fand
die Suche diese Wurzel — und bis 0.9.16 arbeitete das Archiv dann mit ihr:
`byd.py --selbsttest` legte dort `log/plugins/<archivname>` an, ein
Dienstlauf `data/plugins/<archivname>`; hieß der Archivordner `bydautos`,
arbeitete er mit Daten- und Protokollordner der Installation. Die Oberfläche
aus dem Archiv nahm Konfiguration und Token der Anlage. Ab 0.9.17 gilt eine
Wurzel nur, wenn das Programm dort **installiert** liegt oder der Aufrufer
Wurzel **und** Ordner nennt (`LBHOMEDIR` und `LBPPLUGINDIR`). Aus einem
Archiv heraus legt `byd.py` nichts an, startet keinen Dienst und leert
keinen Broker.

### Kleinere Punkte

* **Die Uhr wird als Zahl geprüft,** bevor der Wächter mit ihr rechnet —
  bash wertet in `$(( ))` den Inhalt einer Variablen aus. Ohne lesbare Uhr
  urteilt der Wächter nicht über ein Hängen und startet in der Bremse nicht
  neu. Die Marke der laufenden Aktualisierung war schon so geprüft.
* **Ein Dienst ohne PID-Datei** — von Hand gestartet, oder die Datei ging
  verloren — lief bis 0.9.16 über ein Update hinweg mit dem alten Code
  weiter, und `postinstall.sh` startete einen zweiten daneben (gemessen: zwei
  Dienste). Jetzt beendet `postinstall.sh` während einer Aktualisierung jeden
  solchen Dienst (argumentweise erkannt; ein `--selbsttest` oder ein
  `tail -f` auf die Datei bleibt unberührt) und startet ihn mit der neuen
  Fassung wieder.
* Unverändert und nachgemessen: die Test-Knöpfe und der Endpunkt reihen ohne
  laufenden Dienst keinen Befehl ein.

Was nach dem Update zu tun ist: nichts. Wer `FEHLFOLGE` in Loxone
auswertet, beachtet, dass der Wert nach einem Neustart von Broker oder
Gateway bis zum nächsten Abruf fehlt.

## Neu in 0.9.16

Alle Änderungen dieser Fassung betreffen das Sichern und Zurückspielen und die
Frage, wo die LoxBerry-Wurzel liegt. Sie sind in WSL nachgestellt und
gemessen (18.09.2026), nicht am Gerät.

### Eine abgeschnittene Datei ist nicht leer

Ob eine Zweitschrift überschrieben oder zurückgespielt wird, entschied bis
0.9.15 die **Größe**: `[ -s ]` und der Vergleich mit `{}`. Eine
abgeschnittene `zugang.json` (Stromausfall, volle Karte) besteht beides.
Gemessen:

* `preupgrade.sh` kopierte eine abgeschnittene `zugang.json` oder `byd.json`
  über die heile Zweitschrift, ebenso eine `zugang.json` mit leerem Passwort.
  Passwort, Steuer-PIN bzw. Aktionstoken standen danach nirgends mehr.
* `postinstall.sh` hielt eine abgeschnittene `zugang.json` und eine mit
  leerem Passwort für brauchbar und spielte die heile Zweitschrift **nicht**
  zurück. Eine abgeschnittene Zweitschrift spielte es dagegen zurück und
  meldete `<OK> zugang.json aus der Sicherung wiederhergestellt`.
* `postupgrade.sh` meldete bei abgeschnittener `byd.json`
  `<OK> Die Konfiguration ist vorhanden.`
* Die Oberfläche zog beim Speichern jeden Stand in die Zweitschrift nach,
  auch einen ohne Passwort — etwa wenn `zugang.json` unlesbar war und das
  Passwortfeld leer blieb.

Ab 0.9.16 entscheidet der **Inhalt**: ein lesbares JSON-Objekt, und darin bei
`zugang.json` Benutzername **und** Passwort, bei `byd.json` das
Aktionstoken. Eine Zweitschrift mit Inhalt wird nie durch einen Stand ohne
Inhalt ersetzt. Wird zurückgespielt, bleibt der verdrängte Stand als
`<datei>.kaputt` (Rechte 0600) liegen. `postupgrade.sh` nennt jetzt auch, ob
Benutzername und Passwort hinterlegt sind.

### Die alte Sicherung fällt erst, wenn die neue steht

Bricht ein Update ab, nachdem der Installer die Plugin-Ordner geräumt hat,
und wird es erneut angestoßen, sind die Sicherungen neben dem Konfigordner
die einzige Abschrift. Bis 0.9.15 löschte `preupgrade.sh` beim zweiten
Anlauf

* die gesicherte **Ladehistorie** (`bydautos.backup.verlauf.tar`) — sie
  wurde vor allem anderen gelöscht, auch wenn gar keine neue entstehen
  konnte;
* den **Merker**, dass der Dienst vorher lief — danach startete ihn niemand
  wieder (gemessen: 0 statt 1 Dienst nach dem Update).

Und die beiden Zweitschriften wurden mit `cp -p` direkt überschrieben;
scheiterte das Schreiben (volle Karte), blieben sie mit **0 Byte** zurück.

Ab 0.9.16 entsteht jede neue Sicherung zuerst in einer Nebendatei, wird
geprüft (Zweitschriften byteweise, die Ladehistorie an der Zahl der Dateien)
und erst dann umbenannt. Der Merker wird in `preupgrade.sh` nur noch gesetzt,
nie gelöscht; eingelöst wird er wie bisher von `postinstall.sh`.

### Die LoxBerry-Wurzel wird gelesen, nicht geraten

* `bin/dienst.sh` rechnete die Wurzel bis 0.9.15 **immer** drei Ebenen über
  dem eigenen Ablageort und überschrieb dabei ein gesetztes `LBHOMEDIR`; den
  Ordnernamen nahm es aus dem Verzeichnisnamen, und bei **jedem** Aufruf —
  auch bei `status` — legte es die errechneten Ordner an. Aus einem
  Prüfarchiv unter `<LoxBerry-Wurzel>/pruefung/bydautos/bin` entstanden so
  `data/plugins/bin` und `log/plugins/bin` in der laufenden Installation.
  Ab 0.9.16 gilt zuerst `LBHOMEDIR` (und `LBPPLUGINDIR`), dann eine geprüfte
  Suche aufwärts; angelegt wird nur beim Start und vom Wächter, wenn der
  Dienst laufen soll. Ohne Wurzel bricht das Skript mit einer Meldung ab.
* Die Suche aufwärts in allen vier Hakenskripten, in der Oberfläche und in
  `bin/byd.py` verlangt jetzt zusätzlich `config/system/general.json`, wie
  jede LoxBerry-Wurzel sie trägt. Vorher genügte ein Verzeichnis mit
  `config/plugins` und `data/plugins` (bzw. `webfrontend`). Gemessen an einem
  solchen fremden Baum: `uninstall` löschte dort eine Zweitschrift,
  `preupgrade.sh` legte seine Marke an, `postinstall.sh` legte die
  Plugin-Ordner an, `postupgrade.sh` löschte eine fremde Marke, die
  Oberfläche legte `byd.json` samt Zweitschrift an und `byd.py --selbsttest`
  einen Protokollordner. Die installierte Lage
  `<Wurzel>/bin/plugins/<ordner>` bzw. `webfrontend/html/plugins/<ordner>`
  gilt weiter auch ohne `general.json`.

Was nach dem Update zu tun ist: nichts.

## Neu in 0.9.15

### Während einer Aktualisierung speichert die Oberfläche nichts mehr

Beim Aktualisieren räumt der LoxBerry-Installer `config/plugins/bydautos/` und
`data/plugins/bydautos/` ab, **bevor** `postinstall.sh` die Sicherungen
zurückholt. Zwischen der neu angelegten Cron-Datei und `postinstall.sh` liegt
am Gerät fast eine Minute. Wer die Plugin-Seite ausgerechnet in dieser Zeit
öffnet, sieht eine leere Einrichtung — und ein Druck auf **Speichern** im
Reiter Einstellungen hatte bis 0.9.14 diese Wirkung:

* `zugang.json` wurde mit **leerem Passwort und leerer Steuer-PIN** neu
  geschrieben. Das ist kein Fehler der Speicherfunktion: sie behält ein leer
  abgesendetes Passwortfeld absichtlich bei — nur gab es in diesem Augenblick
  nichts zu behalten.
* Derselbe leere Stand wurde in die Zweitschrift
  `config/plugins/bydautos.backup.zugang.json` nachgezogen.
* `postinstall.sh` holte Sekunden später genau diesen leeren Stand zurück und
  meldete `<OK> zugang.json aus der Sicherung wiederhergestellt`.

Benutzername, Passwort und Steuer-PIN des BYD-Kontos waren damit endgültig
fort, ohne dass irgendwo etwas davon gestanden hätte. In WSL nachgestellt und
gemessen am 18.09.2026.

Ab 0.9.15 legt `preupgrade.sh` als Erstes die Marke
`data/plugins/bydautos.upgrade_laeuft` mit der Unixzeit an — **neben** den
Datenordner, weil der Installer den Ordner selbst löscht. Solange sie gilt:

* zeigt die Plugin-Seite nur einen Hinweis und nimmt kein Formular an,
* startet `bin/dienst.sh` den Abrufdienst nicht.

Das letzte Hakenskript dieser Linie, `postupgrade.sh`, entfernt die Marke —
und zwar **nach** dem Wiederanlauf, den `postinstall.sh` erledigt. Andersherum
sähe ein Wächterlauf zwischen dem Entfernen und dem dastehenden Dienst weder
das eine noch das andere und startete einen zweiten. Der Wiederanlauf selbst
kommt mit `BY_START_TROTZ_MARKE=1` an der Marke vorbei.

Eine Marke, die älter als eine Stunde ist, aus der Zukunft stammt oder keine
Unixzeit enthält, **gilt nicht** — eine abgebrochene Installation darf das
Plugin nicht für immer stilllegen. Bricht `postinstall.sh` ab, räumt es sie
über seinen `EXIT`-Trap gleich selbst weg; `uninstall` räumt sie ebenfalls ab.
Lässt sich die Uhr nicht lesen, gilt die Marke — ein Schutz fällt geschlossen
aus.

Im Reiter **Test** steht dazu eine neue Zeile: *Liegt eine Marke
„Aktualisierung läuft“?* Sie meldet vor allem den Fall, dass eine solche Marke
nach einer abgebrochenen Installation liegengeblieben ist.

### Ein Selbsttest ist kein Dienst — `uninstall` beendete ihn mit

Beim Messen der Marke fiel eine zweite Stelle auf. Drei Stellen erkennen den
eigenen Dienst argumentweise über `/proc/<pid>/cmdline`: `bin/dienst.sh`,
`uninstall/uninstall` und die Oberfläche. Alle drei prüften, dass `argv[0]`
ein Python ist und `argv[1]` genau `bin/byd.py` — aber keine prüfte, dass es
**kein drittes Argument** gibt.

Gemessen am 18.09.2026 in WSL (Fall D1): neben dem laufenden Dienst standen
zwei Köder, die den Dienstpfad in ihrer Befehlszeile führen —
`tail -f <pfad>/byd.py` und der Selbsttest
`<venv>/bin/python3 <pfad>/byd.py --selbsttest`. `dienst.sh stop` ließ beide
stehen und beendete nur den Dienst; `uninstall` ließ `tail` stehen und
**beendete den Selbsttest mit**. Ein Einmallauf mit zusätzlichen Argumenten
ist kein Dienst.

Ab 0.9.15 verlangen alle drei Stellen genau zwei Argumente. Der Dienst selbst
startet immer mit genau zweien.

### Was die Marke hier NICHT abwendet

Die Startwege dieses Plugins laufen in der Lücke ohnehin nicht an, und das ist
gemessen, nicht angenommen: der minütliche Wächter steigt ohne seinen Merker
`data/plugins/bydautos/soll_laufen` aus (sechs Läufe, null Prozesse), und
`dienst.sh start` scheitert an der fehlenden `zugang.json`. Für den Dienststart
ist die Marke **Vorsorge** — sie deckt den Systemstart mitten im Update und
jeden künftigen Startweg ab. Der gemessene Schaden lag allein an der
Oberfläche.

## Neu in 0.9.12

### Der Melder wird nicht mehr namentlich genannt

Die Kommentare in `bin/byd.py` und `webfrontend/html/by_lib.php` nannten an
zehn Stellen den GitHub-Namen des Anwenders, der die Rohausgaben zu 0.9.10 und
0.9.11 beigesteuert hat. Sie verweisen jetzt nur noch auf **Issue #1**.

Das ist keine Änderung am Verhalten: betroffen sind ausschließlich
Kommentarzeilen, keine Zeile Code, keine Feldtabelle, keine Sprachdatei. Die
Herkunftsangabe bleibt nachvollziehbar, das Issue steht öffentlich im selben
Repositorium.

~~Die veröffentlichten Fassungen 0.9.10 und 0.9.11 bleiben unverändert.~~
**Berichtigt am 16.09.2026:** Auf Wunsch des Hausherrn ist der Name auch aus
der Geschichte des Repositoriums entfernt. Die Tags `v0.9.10` und `v0.9.11`
tragen ihn nicht mehr; geändert wurden nur die betroffenen Kommentarzeilen,
jeder andere Inhalt ist gleich. Weil der erste Commit eine Signatur trug, die
beim Umschreiben nicht erhalten bleibt, haben **alle** Commits und Tags neue
Prüfsummen. Tag-Namen und Download-Adressen bleiben gleich; eine Anlage, die
schon installiert hat, ist nicht betroffen.

## Neu in 0.9.11

Wieder **Issue #1**, und wieder derselbe Melder: diesmal hat er die
**vollständige** Rohausgabe seines BYD Seal U Design beigesteuert, alle drei
Abschnitte. Damit ließ sich das nachrechnen, was 0.9.10 noch offenlassen
musste — und dabei kam ein Fehler heraus, den man einem Auszug nicht ansieht.

### `TEMPO` war kein fehlendes Feld, sondern ein zerstörter Wert

Die Rohausgabe führt die Geschwindigkeit an zwei Stellen:

```
Abschnitt echtzeit:   "speed": 84
Abschnitt gps:        "speed": null
```

Das Plugin legt die drei Abschnitte übereinander, und zwar in dieser
Reihenfolge — Stammdaten, Echtzeit, GPS. Ein gewöhnliches `dict.update()`
setzt damit die **84 wieder auf `null`**. `TEMPO` konnte deshalb nie einen
Wert tragen, auch nicht während der Fahrt: nicht weil der Name fehlte,
sondern weil der gemessene Wert eine Zeile später gelöscht wurde.

Seit 0.9.11 löscht ein `null` keinen Wert mehr, der schon dasteht. Das kostet
nichts: die Feldsuche überspringt einen Kandidaten mit dem Wert `null`
ohnehin. Nachgezählt über alle drei Abschnitte war **genau ein** Schlüssel
betroffen — `speed`.

Gemessen mit `Pruefung-BYD-Autos-0.9.11/rohdaten_messen.py`, und zwar in
beide Richtungen: mit der alten Mischung *muss* `TEMPO` leer bleiben, mit der
neuen *muss* dort 84 stehen. Sonst misst das Werkzeug seinen eigenen Wunsch.

### Der Verbrauch der letzten 50 km — das Feld, das 0.9.10 draußen ließ

0.9.10 ließ `"energyConsumption": "33.3"` absichtlich weg: die Zahl war
lesbar, ihre Bedeutung nicht. Jetzt ist sie belegt, und gleich doppelt. Der
Melder hat sie in der BYD-App nachgesehen — *durchschnittlicher
Energieverbrauch der letzten 50 gefahrenen Kilometer* —, und die vollständige
Rohausgabe nennt denselben Zahlenwert beim Namen:

```
"energy_consumption":      "15.4"
"recent_50km_energy":      "15.4kW·h/100km"
"recent_50km_energy_ev":   15.4      "recent_50km_energy_ev_unit": "kWh/100km"
```

Das Feld heißt **`VERBR50`**, Einheit kWh/100 km. Damit stehen jetzt drei
Verbrauchszahlen nebeneinander, und das ist Absicht:

| Feld | Was es ist |
|---|---|
| `VERBR50` | Durchschnitt der **letzten 50 km**, vom Fahrzeug gerechnet |
| `VERBRBYD` | Durchschnitt über die **ganze Laufleistung**, vom Fahrzeug gerechnet |
| `VERBRAUCH` | Verbrauch der **letzten Fahrt**, vom **Plugin** aus Ladezustand und Kilometerstand gerechnet |

### Die Reifendrücke stehen in bar — bestätigt

Der Melder hat die Werte gegen die BYD-App gehalten: dort stehen sie in
**bar**. Die vier Felder tragen deshalb nicht mehr `doku`, sondern `bestand`.

Dazu kommt ein Fund aus der Rohausgabe: die Schnittstelle führt die Einheit
selbst, als `"tire_press_unit": 1`. Bei diesem Fahrzeug — dessen App bar
anzeigt — steht dort **1**. Das ist **ein** Fahrzeug und noch keine Tabelle,
deshalb wird nichts umgerechnet; die Kennung geht als `REIFENEH` über MQTT
hinaus, damit der nächste Melder sie mitschicken kann. In der Statuszeile
steht sie nicht.

### Zwölf weitere Werte, die in der Antwort standen und niemand las

Alle aus derselben Rohausgabe, alle mit einem Schlüssel getroffen:

| Feld | Quelle | Bei diesem Fahrzeug |
|---|---|---|
| `INNENTEMP` | `temp_in_car` | 23 °C |
| `FAHRSTUFE` | `power_gear` | 3 |
| `SCHLOSSVR`, `SCHLOSSHL`, `SCHLOSSHR` | `right_front_door_lock` usw. | je 2 |
| `TUERVL`, `TUERVR`, `TUERHL`, `TUERHR` | `left_front_door` usw. | je 0 |
| `KOFFER` | `trunk_lid` | 0 |
| `FENSTERVL`, `FENSTERVR`, `FENSTERHL`, `FENSTERHR` | `left_front_window` usw. | je 1 |
| `DACHFENSTER` | `skylight` | 1 |

Bis 0.9.10 kannte das Plugin **ein** Türschloss, das der Fahrertür. Jetzt
kennt es alle vier.

Was diese Zahlen **bedeuten**, ist damit nicht gesagt: ein Türschloss meldete
2, ein Fenster 1, die Fahrstufe 3 — eine Tabelle dazu nennt die Gegenstelle
nicht. Die Felder heißen in der Oberfläche deshalb ausdrücklich „als Kennzahl
der Schnittstelle", genau wie das bestehende `SCHLOSSVL`. Wer sie in Loxone
legt, hält sie einmal gegen sein Fahrzeug.

**Zurückbehalten** gehen die neuen Zustände (Türen, Schlösser, Fenster,
Heckklappe, Schiebedach, Fahrstufe, Einheitenkennung); `INNENTEMP` und
`VERBR50` nicht — Messwerte mit Zeitbezug.

### Was die Spalte *Herkunft* jetzt zeigt

Vor 0.9.10 trug jedes Feld vom Fahrzeug `doku`. Jetzt sind es von den 45
Feldern der Tabelle **37 mit `bestand`**, weil ihr Schlüsselname in einer
echten Antwort vorkam und einen Wert trug — gezählt, nicht geschätzt.

`doku` bleiben genau drei, und mit Grund: `LAEDT`, `KABEL` und `RESTMIN`
entstehen nicht aus einem Schlüssel, sondern aus der **Deutung** von
Kennzahlen (welcher Ladezustand heißt „lädt"?) beziehungsweise aus Feldern,
die bei diesem Fahrzeug leer standen, weil es nicht lud. Die übrigen fünf
rechnet das Plugin selbst und heißen deshalb `gerechnet`.

### Was Sie nach dem Update tun sollten

Die neuen Felder hängen **am Ende** der Statuszeile — keine vorhandene
Befehlserkennung verschiebt sich. Wer die neuen Werte im Miniserver haben
will, erzeugt die Loxone-Vorlage im Reiter *Einbindung in Loxone* **neu**.

## Neu in 0.9.10

Alles in dieser Fassung geht auf **Issue #1** zurück — die erste Rückmeldung
von einem fremden Fahrzeug, einem **BYD Seal U Design**. Der Melder hat die
Rohausgabe aus *Test → Rohdaten der Gegenstelle anzeigen* mitgeschickt, und
damit ließ sich etwas messen statt raten.

### Die Reichweite blieb leer — und das war ein Fehler, keine Lücke

Der Reiter *Test* meldete dort „21 von 23 Feldern aufgelöst — REICHW, TEMPO".
In denselben Rohdaten stand aber `"enduranceMileage": 232`. Die
Kandidatenliste für `REICHW` kannte fünf Schreibweisen — **diese nicht**.

`endurance_mileage` und `enduranceMileage` stehen jetzt **vorn** in der Liste,
`ev_endurance` dahinter. Die bisherigen fünf Namen bleiben stehen: sie sind für
andere Modelle belegt, und eine Kandidatenliste ist kein Entweder-oder.

**`TEMPO` bleibt offen.** Die Rohausgabe im Issue ist ein Auszug; ein Feld für
die Geschwindigkeit ist darin nicht zu sehen. Geraten wird hier nichts — wer
den Namen in seinen Rohdaten findet, möge ihn melden.

> Nachtrag 0.9.11: der Name stimmte die ganze Zeit. `speed` stand in der
> vollständigen Rohausgabe — und wurde vom GPS-Abschnitt wieder gelöscht.
> Siehe oben, *Neu in 0.9.11*.

### Vier Reifendrücke

`REIFENVL`, `REIFENVR`, `REIFENHL`, `REIFENHR` — vorne links, vorne rechts,
hinten links, hinten rechts. Die Namen der Gegenstelle stammen aus derselben
Rohausgabe, `"leftFrontTirepressure": 2.7`.

Die **Einheit ist nicht belegt**. Die Schnittstelle nennt keine; 2,7 ist als
bar plausibel und als psi unmöglich, deshalb steht „bar" da. Das Feld trägt
`quelle = doku` — wer es am Bordcomputer gegenhält und bestätigt, darf es auf
`bestand` setzen, vorher niemand.

> Nachtrag 0.9.11: genau das ist geschehen. Die BYD-App zeigt bar; die vier
> Felder tragen jetzt `bestand`.

### Durchschnittsverbrauch laut Fahrzeug

`VERBRBYD`, in kWh/100 km. Der Rohwert ist **keine Zahl**, sondern eine
Zeichenkette mit eingebauter Einheit: `"totalEnergy": "17.6kW·h/100km"`. Die
übliche Umwandlung gibt dafür nichts zurück — `float()` scheitert an der
Einheit —, das Feld wäre als gewöhnlicher Eintrag dauerhaft leer geblieben.
Herausgelöst wird jetzt die führende Zahl; steht dort keine, entsteht **kein**
Wert und keine 0.

`VERBRAUCH` daneben bleibt, was es war: der vom Plugin aus Ladezustand und
Kilometerstand **gerechnete** Wert der letzten Fahrt. Zwei Zahlen, zwei
Herkünfte — deshalb zwei Felder und kein Überschreiben. Wer beide in Loxone
legt, sieht, wie weit die Bordrechnung und die Rechnung aus dem Ladezustand
auseinanderliegen.

### Ein Feld, das absichtlich fehlt

In derselben Rohausgabe steht `"energyConsumption": "33.3"`. Die Zahl ist
lesbar, ihre **Bedeutung nicht**: 33,3 könnte eine geladene Energiemenge in
kWh sein, ein Verbrauch einer einzelnen Fahrt oder etwas Drittes. Ein Feld mit
geratener Bedeutung ist schlimmer als keins — es sieht in Loxone genauso
richtig aus wie ein belegtes. Es bleibt draußen, bis jemand sagt, was sein
Bordcomputer an dieser Stelle anzeigt.

> Nachtrag 0.9.11: jemand hat es gesagt. Es ist der Durchschnitt der letzten
> 50 km und heißt jetzt `VERBR50`.

### Was Sie nach dem Update tun sollten

Die fünf neuen Felder hängen **am Ende** der Statuszeile. Das verschiebt keine
vorhandene Befehlserkennung — aber die Loxone-Vorlage im Reiter *Einbindung in
Loxone* ist neu zu erzeugen, wenn Sie die neuen Werte im Miniserver haben
wollen.

## Neu in 0.9.9

Eine Messrunde am LoxBerry — ohne BYD-Konto, das es hier nicht gibt — und
drei Befunde daraus.

### Zustände gehen zurückbehalten hinaus

Bis 0.9.8 ging jedes Thema mit `publish` über den UDP-Eingang des
MQTT-Gateways. Gateway V1 legt so ein Thema **nicht** retained im Broker ab (am
Gerät belegt, 06.09.2026). Nach einem Neustart des Miniservers oder des
Gateways standen damit auch Schloss und Zündung leer, bis der nächste Abruf
kam.

Jetzt gilt der Hausstandard vom 03.09.2026. **Zustände** gehen mit `retain`
hinaus: Lade-, Fahr- und Onlinezustand, Zündung, Schloss, beide Heizungen,
`LAEDT`, `KABEL`, `ZUHAUSE`, `FEHLFOLGE` und die Zahl der Fahrzeuge.
**Messwerte mit Zeitbezug** gehen ohne: Ladezustand, Kilometerstand,
Reichweite, Tempo, Restzeit, Verbrauch, geladene Menge, Standort — und die
Ladeempfehlung, die an einem Preis der Stunde hängt. Das **Lebenszeichen**
(`ts`, `ok` und `OK` je Fahrzeug) geht nie zurückbehalten: retained zeigte es
nach dem Tod des Dienstes für immer „lebt". Die Themen-Tabelle im Reiter MQTT
hat dafür eine eigene Spalte.

Eine Folge, die man kennen muss: ein zurückbehaltener Zustand bleibt im Broker
stehen, auch wenn der Dienst ausfällt. Ob er frisch ist, sagen `ALTER` und
`OK` — so steht es im Abschnitt *Ausfallerkennung*, und daran ändert sich
nichts.

### Der Grund einer abgelehnten Broker-Anmeldung steht wieder im Klartext

paho 2.x — auf dem LoxBerry steckt 2.1.0 — liefert für eine abgelehnte
Anmeldung die Ursachencodes von MQTT 5 (134, 135) statt der von MQTT 3.1.1
(4, 5). 0.9.8 kannte nur die alten Nummern; am Gerät stand deshalb „Code 135"
ohne Bedeutung. Das Verhalten war richtig — der Horcher meldete nie
„verbunden" —, nur die Erklärung fehlte. Am echten Mosquitto gemessen:
falsches Kennwort **und** anonyme Anmeldung ergeben beide 135, „nicht
berechtigt".

Der Prüfstand, der das hätte finden sollen, verlangte nur *irgendeinen*
Fehlertext. Er verlangt jetzt die Bedeutung — und fällt gegen 0.9.8 nur unter
paho 2.1.0 durch, nicht unter paho 1.6.1 auf einem Arbeitsplatz. Ohne die
Messung am Gerät wäre der Befund unsichtbar geblieben.

### Kleinigkeit im Cron-Wächter

Der Kommentar in `cron/cron.01min` nannte den Platzhalter des Installers beim
Namen. Der Installer ersetzt ihn in der ganzen Datei — auf dem Gerät erklärte
der Kommentar danach den fertigen Pfad als „Platzhalter".

### Eine Meldung im Installationsprotokoll stimmte nicht

`preupgrade.sh` schrieb bei jedem Update „Laufender Dienst angehalten." ins
Protokoll — auch wenn gar kein Dienst lief. Die Antwort von `dienst.sh stop`
(„laeuft nicht") ging nach `/dev/null`, und die Meldung hing an nichts. Der
Merker, der weiß, ob der Dienst lief, steht zwei Zeilen darüber; an ihm hängt
die Meldung jetzt. Aufgefallen am Protokoll des ersten echten Upgrades am
Gerät.

### Am LoxBerry gemessen (11.09.2026)

LoxBerry 4.0.0.15, Python 3.13.5, pybyd 0.0.73, paho 2.1.0. Installiert war
0.9.8, byteweise gleich mit dem Ordner bis auf die Platzhalter, die der
Installer ersetzt.

* Der Horcher am **echten** Mosquitto: mit den Zugangsdaten aus der
  `general.json` verbindet er und hört fremde Themen mit — vier
  zurückbehaltene Werte des Abfahrtsassistenten kamen sofort an. Falsches
  Kennwort und anonym: abgewiesen, kein einziges Mal „verbunden".
* `abfahrt/ABFAHRT_IN` geht beim Abfahrtsassistenten **nicht** retained. Nach
  einem Neustart des BYD-Dienstes fehlt der Wert bis zum nächsten Vollversand
  des Assistenten, und die Vorklimatisierung löst bis dahin nicht aus — die
  gewollte Richtung des Fehlers.
* `byd.py --selbsttest`: alle zehn Befehlsmethoden sind in pybyd 0.0.73
  vorhanden. Ob sie am Fahrzeug wirken, ist damit nicht gesagt.
* Der Wächter entscheidet unter der Shell des Geräts (dash) richtig zwischen
  „arbeitet", „hängt" und „kein Urteil".
* Der Reiter Test, erstmals auf dem Gerät gerendert: 17 von 22 bestanden; alle
  fünf Kreuze folgen daraus, dass kein BYD-Konto hinterlegt ist.
* Der Endpunkt antwortet mit Token `SELFTEST;OK=1`, ohne und mit falschem
  Token `403`.
* Ohne Zugangsdaten verweigert `dienst.sh start` den Start und hinterlässt
  keine Spur.
* **Das erste echte Upgrade am Gerät, 0.9.8 → 0.9.9:** der Installer hat
  `verlauf/ladungen.csv` gelöscht (Protokoll: `removed …/verlauf/ladungen.csv`)
  und ebenso `byd.json` und `zugang.json`. `preupgrade.sh` hatte die
  Ladehistorie vorher gesichert, `postinstall.sh` hat sie zurückgespielt —
  byteweise gleich, mit derselben Zeitangabe —, und beide Konfigurationsdateien
  aus ihrer Zweitschrift. Das Token ist unverändert, die Sicherung neben dem
  Konfigordner danach wieder fort. Damit ist am Gerät belegt, was 0.9.5 falsch
  versprochen und 0.9.6 gebaut hat.

## Neu in 0.9.7

### Der Dienst konnte sein Protokoll verlieren, ohne dass es auffiel

`log/plugins` liegt auf einer Ramdisk (`/dev/zram0`). Wird sie geleert — beim
Neustart, durch LoxBerrys `log_maint`, oder von Hand —, ist die Datei fort. Ein
`RotatingFileHandler`, der sie beim Start **einmal** geöffnet hat, schreibt
danach bis zum nächsten Neustart in einen gelöschten Inode: keine
Fehlermeldung, keine Datei, kein Hinweis. Auch die Rotation greift dann nicht
mehr.

Diese Fassung benutzt deshalb `WachsameRotation` in `bin/byd.py` — einen
umlaufenden Handler, der vor jeder Zeile Gerätenummer und Inode vergleicht und
nötigenfalls neu öffnet. Die Standardbibliothek hat für den einen Fall den
`WatchedFileHandler` und für den anderen den `RotatingFileHandler`, aber
nichts, was beides kann; deshalb die eigene Klasse.

Auf dem LoxBerry geeicht, vier Prüfungen und in beide Richtungen: schreiben,
nach dem Löschen weiterschreiben, Umlauf bei Überlänge, nach dem Umlauf erneut
löschen. Mit dem alten Handler ist die Zeile nach dem Löschen verloren und
bleibt es, mit dem neuen steht sie in der wieder angelegten Datei. Auf einem
Windows-Arbeitsplatz lässt sich das nicht messen — dort kann eine offene Datei
gar nicht gelöscht werden.

Aufgefallen ist die Bauart am Heimkino-Plugin, dessen Dienst sieben Stunden
ohne Protokolldatei lief, und am laufenden Gerät belegt: der
Midea2Lox-Dienst hielt `midea2lox.log (deleted)` offen, während unter
demselben Namen längst eine neue Datei fortgeschrieben wurde — von außen sah
das Plugin gesund aus. Elf Linien tragen dieselbe Bauart; alle elf sind am
06.09.2026 nachgezogen worden.

**Die zweite Hälfte gehört dem Startskript.** `bin/dienst.sh` hängte die
Ausgabe des Dienstes mit `nohup … >> "$LOGDATEI"` an **dieselbe** Datei, die
der Handler führt. Damit hält die Shell einen zweiten, anhängenden Deskriptor
darauf — und der bleibt auf der gelöschten Datei stehen, gleich wie gut das
Programm nachfasst. Am Gerät gemessen (06.09.2026): sieben laufende Dienste
hielten so eine gelöschte Protokolldatei offen. Die Ausgabe geht jetzt in
`byd_start.log`, das bei jedem Start geleert wird; das Protokoll gehört
allein dem Handler. Übernommen von AnkerSolix, das es seit 0.9.6 so macht.

Im Sandkasten am Gerät geprüft, in beide Richtungen: mit dem alten Skript
steht die Dienstausgabe im Protokoll und es gibt keine Startdatei, mit dem
neuen ist es umgekehrt — Start, Startdatei, unberührtes Protokoll und Stopp
je sechs von sechs.


## Woher das Wissen über die Schnittstelle stammt

Zwei freie Arbeiten, beide öffentlich:

* **[pybyd](https://github.com/jkaberg/pyBYD)** — ein asynchroner Python-Client
  für die BYD-Fahrzeugschnittstelle, MIT-Lizenz. Dieses Plugin benutzt ihn als
  Bibliothek; installiert wird die Fassung **0.0.98** (seit 0.9.54, davor
  0.0.88 und bis 0.9.47 0.0.73; auf Wunsch die neueste, siehe „Neu in 0.9.48“). Der Autor kennzeichnet sie ausdrücklich als **Alpha**: „API
  may evolve before 1.0". Voraussetzung ist **Python 3.11 oder neuer**.
* **[ioBroker.byd](https://github.com/TA2k/ioBroker.byd)** — ein
  ioBroker-Adapter für dieselbe Schnittstelle. Aus seinem Quelltext stammen die
  Feldnamen, die Bedeutung von `chargeState` (0 nicht verbunden, 1 lädt, 15
  Stecker steckt) und der Hinweis, dass die Felder `chargingState` und
  `connectState` auf manchen Modellen dauerhaft `-1` liefern und deshalb
  **nicht** ausgewertet werden. Genau deshalb fragt dieses Plugin sie auch
  nicht ab. Von dort kommt auch die Vorgabe von 300 Sekunden für den Takt.

Beide bauen auf einer Untersuchung des Krypto-Wegs der BYD-App auf. Für das
Plugin heißt das: **die Anmeldung und die Verschlüsselung werden nicht
nachgebaut**, sondern der Bibliothek überlassen. Ein selbst nachgebautes
Protokoll ohne Prüfwerte aus dem Original wäre geraten, nicht gemessen.

## Warum die Feldzuordnung über Kandidatenlisten läuft

Einen einzelnen Feldnamen zu raten wäre hier derselbe Fehler wie eine geratene
Registeradresse. pybyd ist Alpha; die Schreibweise eines Feldes kann sich
ändern. Deshalb:

* Jedes Feld nennt **mehrere zulässige Schreibweisen**. Verglichen wird ohne
  Unterstriche und ohne Groß-/Kleinschreibung, damit `elecPercent`,
  `elec_percent` und `ELEC_PERCENT` dasselbe treffen.
* Welcher Kandidat wirklich getroffen hat, steht im Abbild und im Reiter *Test*.
* Ein Feld, das nichts getroffen hat, bleibt **leer**. Es wird keine 0
  erfunden: eine 0 sähe in Loxone aus wie ein Messwert.
* Die ganze Antwort der Bibliothek wird zusätzlich unverändert abgelegt. Der
  Knopf **„Feldzuordnung vorschlagen"** im Reiter Test listet daraus **jedes
  Blatt mit seinem Pfad** auf, samt der Angabe, welches Feld darauf getroffen
  hat. Damit beantwortet das Gerät die Frage nach den Namen.

Dasselbe gilt für die Bibliothek selbst: welche Konfigurationsfelder und welche
Befehlsmethoden die **installierte** Fassung anbietet, wird zur Laufzeit
erfragt und nicht angenommen. Was sie nicht anbietet, wird **abgewiesen** und
nicht heimlich übergangen — der Selbsttest listet es auf.

## Aufbau

Drei Aufgaben, drei Dateien — nie vermischt:

| Datei | Aufgabe | Aufrufer |
|---|---|---|
| `bin/byd.py` | Abrufdienst, Dauerlauf | Cron-Wächter, Oberfläche |
| `webfrontend/htmlauth/index.php` | **nur** Bedienoberfläche | der Mensch |
| `webfrontend/html/index.php` | Endpunkt | der Miniserver |

Der Endpunkt liest ausschließlich den Zwischenspeicher und antwortet dem
Miniserver damit in Millisekunden statt in Sekunden. Schreibende Befehle laufen
über eine Dateiwarteschlange: der Endpunkt legt eine Datei ab, der Dienst
arbeitet sie ab und legt die Antwort daneben. **Der Endpunkt spricht nie selbst
mit BYD.**

Derselbe **Sollwert** für dasselbe Fahrzeug geht innerhalb von 60 Sekunden nur
einmal in die Warteschlange: Klima an (samt Temperatur und Laufzeit) oder aus,
Klimaplan, Ver- oder Entriegeln, Sitzklima- und Batterieheizungsstufe, Fenster
schließen. Die Wiederholung beantwortet der Endpunkt mit HTTP 200 und
`SET;OK=1;AKTION=…;UNVERAENDERT=1;SEIT_S=…` und sendet nichts. Ein anderer Wert
geht sofort hinaus; ein zusätzliches 429 gibt es nicht. Abruf, Suchen und
Blinken sind Ereignisse und davon ausgenommen. Die Bremse des Dienstes
(höchstens 30 schaltende Befehle je Stunde, PIN-Sperre) bleibt daneben
bestehen. Lehnt der Dienst einen Befehl ab, gilt er nicht als gesendet; ein
Befehl aus dem Reiter *Test* hebt die Sperre seiner Gruppe auf. Lässt sich die
Merkerdatei im Datenordner nicht führen, antwortet der Endpunkt mit HTTP 503 und
`GRUND=BREMSE_MERKER`, statt ungebremst zu senden.

Die Importdatei der virtuellen Ausgänge trägt an jedem Befehl die Methode `GET`
(wie die Ausfuhren aus Loxone Config).

Die gemeinsame Bibliothek `by_lib.php` liegt unter `webfrontend/html/`, weil
der Endpunkt sie ebenso braucht wie die Oberfläche — eine Datei statt zweier
Kopien, die auseinanderlaufen. Installiert liegen `html/` und `htmlauth/` in
**getrennten Bäumen**; die Oberfläche sucht sie deshalb über eine
Kandidatenliste.

## Voraussetzungen

* **LoxBerry 3.0.1 oder neuer.** Nicht 3.0.0: das läuft auf Debian 11 und
  bringt Python 3.9 mit, und pybyd verlangt 3.11. Auf einem LoxBerry 3.0.0
  ließe sich das Plugin installieren und der Dienst könnte nie starten — eine
  benannte Absage ist besser als ein stillschweigend totes Plugin.
* **Internetverbindung bei der Installation.** pybyd kommt über pip in eine
  eigene virtuelle Umgebung unter `bin/plugins/<ordner>/venv`. Systemweites
  `pip3 install` wäre auf Debian 12 und 13 ohnehin abgewiesen (PEP 668).
* **Die Debian-Pakete `python3-venv` und `python3-pip`** stehen in `dpkg/apt`;
  LoxBerry spielt sie während der Installation als root ein.
* Ein **BYD-Konto** mit mindestens einem eingetragenen Fahrzeug. Für schreibende
  Befehle zusätzlich die **Steuer-PIN** des Kontos.

## Erste Einrichtung

1. Reiter *Einstellungen*: Benutzername und Passwort des BYD-Kontos eintragen —
   dieselben wie in der BYD-App. Für schreibende Befehle die Steuer-PIN dazu.
2. Dienst starten, einen Takt abwarten. Danach steht in der Tabelle *Erkannte
   Fahrzeuge*, was das Konto führt.
3. Reiter *Test*: die Selbstprüfung ansehen. Die **erste** Zeile beantwortet, ob
   der eigene Endpunkt über HTTP antwortet.
4. Reiter *Einbindung in Loxone*: MQTT einschalten (das Abo `<präfix>/#`
   trägt das Plugin selbst ein) oder die Importdatei für Loxone Config erzeugen.
5. Erst danach die Zusatzfunktionen: Vorklimatisierung und Ladeempfehlung sind
   ab Werk **aus**, und sie brauchen ein laufendes MQTT-Gateway. Der Reiter
   Test vergleicht dann, welche fremden Themen abonniert **sein sollten** und
   welche der Dienst wirklich abonniert hat.

## Der Takt

Jeder Abruf **weckt das Fahrzeug**: die Schnittstelle fordert das Auto zur
Meldung auf (`vehicleRealTimeRequest`), statt in einen Zwischenspeicher der
Wolke zu sehen. Ein zu dichter Takt kostet Ruhestrom und kann in eine Sperre
laufen.

* Vorgabe **300 s** — dieselbe Vorgabe wie im ioBroker-Adapter derselben
  Schnittstelle.
* Untergrenze **120 s**. Diese Zahl ist eine **eigene Wahl** und keine Angabe
  von BYD; sie steht als solche im Quelltext und in der Oberfläche.
* Nach drei Fehlversuchen in Folge streckt der Dienst den Takt selbst, bis zu
  einer Stunde.

## Ausfallerkennung

**Virtuelle Eingänge behalten ihren letzten Wert.** Fällt der Dienst aus, sieht
in der App alles normal aus. Deshalb:

* Bei einem fehlgeschlagenen Abruf bleiben die Werte stehen und der Zeitstempel
  wird **nicht** aufgefrischt. Der Zeitstempel gehört zur Messung, nicht zum
  Schreibvorgang.
* Über MQTT gehen bei **jedem** Durchlauf `ok` und `ts` hinaus, auch bei einer
  Störung. Über MQTT wird der Zeitstempel gesendet und nicht das Alter: beim
  Senden ist das Alter immer null.
* Der Endpunkt setzt `OK=0`, sobald der letzte gelungene Abruf älter ist als
  das Dreifache des Takts.
* In Loxone werden zwei Werte verdrahtet: `OK` und `ALTER`. Der Sonderfall
  `ALTER = -1` heißt „es hat noch nie einen erfolgreichen Abruf gegeben" und
  sieht frischer aus als jeder echte Wert — `OK` ist deshalb immer mit
  auszuwerten. Steht der LoxBerry selbst, frieren beide ein; das merkt nur eine
  Analogwertvalidierung auf `ALTER`. Die Seite „BYD Autos“ im Reiter *Einbindung in
  Loxone* macht beides so.

## Einbindung in Loxone

Der Reiter *Einbindung in Loxone* führt in neun Schritten durch die Einbindung, mit den Vorlagen je Fahrzeug
zum Einlesen und in Schritt 8 den **Baustein-Listen** der vier Seiten zum Nachbauen. Fertig verbunden stehen
die Bausteine auf den Seiten „BYD Autos“, „BYD Autos Laden und Klima“, „BYD Autos Fahrzeug“ und „BYD Autos
Werte“ im [LoxBerry-Plugins Musterprojekt](https://github.com/timanders22/LoxBerry-Plugins-Musterprojekt) – die
ganze Projektdatei mit allen Plugin-Seiten und Vorlagen. Eingreifende Befehle (Verriegeln, Suchen, Blinken)
nutzt das Musterprojekt nicht.

## Was zusätzlich mitgerechnet wird — und woran es hängt

Fünf Felder kommen **nicht** vom Fahrzeug. Sie stehen mit der Herkunft
`gerechnet` in der Feldtabelle, damit niemand sie für eine Messung hält:

| Feld | Woraus | Fehlt die Zutat |
|---|---|---|
| `FEHLFOLGE` | aufeinanderfolgende erfolglose Abrufe | entsteht immer |
| `ZUHAUSE` | Standort und eingetragene Heimatposition | bleibt leer |
| `VERBRAUCH` | abgeschlossene Fahrt ≥ 20 km und Kapazität | bleibt leer |
| `LADEEMPF` | fremdes MQTT-Thema mit Preis oder Überschuss | bleibt leer |
| `LADEKWH` | erkannter Ladevorgang und Kapazität | bleibt leer |

„Bleibt leer" heißt wörtlich leer und nicht 0: eine 0 sähe in Loxone aus wie
ein Messwert. **Eine Ausnahme, und sie ist bewusst:** ist die Ladeempfehlung
eingeschaltet und der Preiswert veraltet, wird `LADEEMPF = 0` gesendet und
nicht geschwiegen. Ein virtueller Eingang behält seinen letzten Wert — bliebe
das Feld leer, stünde in Loxone weiter die 1, und die Anlage lüde weiter, weil
niemand mehr widersprochen hat. Eine Empfehlung, die verstummt, muss 0 sagen.
Ist die Funktion ganz aus, ist das Feld leer: dann gibt es keine Aussage, und
das ist etwas anderes als „nein".

### Vorklimatisierung am Abfahrtsassistenten

Ist sie eingeschaltet, hört der Dienst zwei Themen des Abfahrtsassistenten im
Broker mit — die Minuten bis zur Abfahrt und einen Freigabewert — und setzt
zur eingestellten Vorlaufzeit den
Klimabefehl ab. Ein Zustandsautomat, keine Schwelle: der Assistent sendet im
Minutentakt, eine reine Schwelle setzte zwanzig Minuten lang zwanzig Befehle
ab. Ausgelöst wird **einmal je Abfahrt**.

Ab Werk **aus**, und sie ist die einzige Funktion, die von selbst schreibt.
Sind schreibende Befehle gesperrt, setzt sie nichts ab und **sagt das** im
Reiter Test — eine eingeschaltete Funktion, die nichts tut, fällt sonst
niemandem auf.

### Ladeempfehlung aus Spotpreis aWATTar oder Tibber

Eine eigene Einstellung im Reiter Einstellungen, **ab Werk aus**; sie ist
unabhängig von `LADEEMPF` oben (das rechnet aus einem beliebigen Thema mit
einer Schwelle). Eingeschaltet hört der Dienst beim Plugin **Spotpreis
aWATTar** oder **Spotpreis Tibber** den **Rang der laufenden Stunde** unter den
nächsten 24 Stunden mit (1 = günstigste) und sendet über MQTT:

| Thema | Wert | retained |
|---|---|---|
| `<präfix>/lade_empfehlung` | `1` = die Stunde gehört zu den eingestellten günstigsten Stunden (1–12, Vorgabe 4), `0` = nicht, `-` = keine Aussage | nein |
| `<präfix>/lade_empfehlung_grund` | `GUENSTIG`, `TEUER`, `QUELLE_SCHWEIGT`, `QUELLE_OHNE_PREISE`, `KEIN_RANG`, `HORCHER`, `AUS`, `DIENST_AUS` | nein |

* **Quelle:** gelesen werden nur die MQTT-Themen der anderen Linie —
  `<präfix>/rank`, `<präfix>/rankd` und ihr Lebenszeichen `status/ok`,
  `status/ts`, `status/zaehler` —, nie ihre Dateien. Präfix ab Werk
  `spot_awattar` bzw. `tibber`; wer ihn dort geändert hat, trägt ihn hier ein.
  Nachgelesen in Spotpreis aWATTar 1.2.30 und Tibber 0.9.24: `rank` ist bei
  beiden gleich gebildet, `rankd` nicht (aWATTar: umgekehrter Rang, Tibber:
  Länge der Rangfolge) — das Plugin rechnet die Länge je Quelle.
* **Rückfall:** Schweigt die Quelle länger als 5 Minuten, meldet sie
  `status/ok 0` oder fehlt ein Rang, geht `-` hinaus (ein Wert ohne Aussage
  ist `-`, nie leer), und der Reiter Test zeigt es
  **gelb**. Es gibt dann keine Empfehlung — wie ohne die Einstellung.
* **Anlauf:** Beide Spotpreis-Plugins senden den Rang flüchtig und nur bei
  Änderung (aWATTar dazu halbstündlich den vollen Satz, Tibber mit jeder
  Änderung, praktisch stündlich). Nach einem Start des Dienstes steht deshalb
  bis zu 30 Minuten (aWATTar) bzw. bis zur nächsten Stunde (Tibber)
  `KEIN_RANG` da.
* **Flüchtig**, weil die Empfehlung an der Stunde hängt: eine
  zurückbehaltene 1 wirkte nach einem Neustart weiter. Gesendet wird bei jeder
  Änderung und sonst alle 5 Minuten. Wird die Einstellung ausgeschaltet oder
  endet der Dienst, geht einmal `-` hinaus.
* Gerechnet wird **nur im laufenden Dienst**; am Auto wird **nichts**
  geschaltet. `aktion=json` am Endpunkt zeigt den letzten Stand unter
  `lade_empfehlung`.

### Reiter *Ladevorgänge*

Ein Ladevorgang wird am Wechsel des Feldes `LAEDT` erkannt; BYD meldet ihn
nicht. Die Liste liegt in `verlauf/ladungen.csv` im Datenordner.

Bis 0.9.5 stand hier, sie überlebe eine Aktualisierung, „der Installateur
kopiert über `data/`, er räumt es nicht aus (nachgelesen in
`sbin/plugininstall.pl`)". Das war falsch, und der Beleg machte es schlimmer:
`plugininstall.pl` ruft `purge_installation` an **zwei** Stellen auf — beim
Deinstallieren (`:233`) und im Upgrade-Zweig (`:886`) —, und `:1626` löscht
`data/plugins/<ordner>/` ohne jede Bedingung. Der Datenordner wird also bei
**jeder** Aktualisierung vollständig abgeräumt.

Seit 0.9.6 trägt das Plugin die Liste selbst hinüber: `preupgrade.sh` legt sie
als `config/plugins/<ordner>.backup.verlauf.tar` **neben** den
Konfigurationsordner, `postinstall.sh` holt sie zurück. Sie überlebt eine
Aktualisierung also, weil das Plugin sie trägt — nicht, weil der Ordner bliebe.
Eine **Deinstallation** überlebt sie nicht; `uninstall` entfernt auch diese
Zweitschrift.
Beginn und Ende sind die Zeitpunkte der *Abrufe*, an denen der Wechsel auffiel;
sie liegen bis zu einem Taktabstand neben der Wirklichkeit. Die kWh sind
gerechnet, nicht gemessen: Ladeverluste stecken nicht darin.

Der graue Knopf **Ladevorgänge herunterladen (CSV)** liefert alle Zeilen, die
älteste zuerst: `fahrzeug;start;ende;dauer_min;soc_start;soc_ende;km;kwh`,
Zeiten als `JJJJ-MM-TT hh:mm:ss` (Ortszeit), Dezimalpunkt, ein leeres Feld
heißt „nicht bekannt". Ohne Ladevorgang enthält die Datei nur die Kopfzeile.

### Trockenlauf

Jeder schreibende Befehl im Reiter Test lässt sich mit dem Haken *Trockenlauf*
absetzen. Er geht denselben Weg bis unmittelbar vor das Senden — die Wachen
greifen, Fahrzeug und Bibliotheksmethode werden gesucht, die Parameter werden
geprüft —, nur abgesetzt wird nichts. Der Bericht übernimmt **nicht** den
Wortlaut des Ernstfalls, sondern beginnt mit `PROBE`; was im Ernstfall greifen
würde, steht darin. Es ist ein Parameter derselben Funktion und keine zweite,
die den Vorgang beschreibt: zwei Stellen, die dasselbe erzeugen, laufen
auseinander, und dann zeigt die Vorschau etwas anderes an, als der Ernstfall
tut.

Damit ist der Trockenlauf der Weg, die offenen Punkte 3 und 4 unten an einem
echten Fahrzeug zu klären, **ohne es zu bewegen**.

## Was das Plugin nicht anbietet, und warum

* **Laden starten und anhalten.** pybyd nennt dafür keine Methode. Ein
  Bedienelement ohne Wirkung ist schlimmer als keines, und ein Loxone-Ausgang,
  der nur Absagen erntet, ist schlimmer als keiner.
* **`chargingState` und `connectState`.** Sie liefern auf manchen Modellen
  dauerhaft `-1`. Ein Feld, das immer dasselbe sagt, sagt nichts.

## Datenschutz

* Benutzername, Passwort und Steuer-PIN liegen in einer **eigenen Datei mit den
  Rechten 0600**, nicht in der Konfiguration, die die Oberfläche anzeigt. Sie
  werden nie angezeigt — nur ihre Länge.
* Ein leer gelassenes Passwortfeld löscht nichts. Zum Löschen gibt es ein
  eigenes Häkchen, und es räumt **auch die Zweitschrift** neben dem
  Konfigurationsordner ab. Ein Löschen, das nicht löscht, ist schlimmer als
  keines.
* Die Zweitschrift liegt **neben** dem Konfigurationsordner
  (`config/plugins/<ordner>.backup.<datei>`), nicht darin: LoxBerry entfernt
  beim Upgrade und beim Deinstallieren das Verzeichnis. Das
  Deinstallationsskript räumt sie ausdrücklich ab und überschreibt sie vorher.
* Der **Standort** ist eine eigene Abfrage und lässt sich abschalten. Dann
  verlässt die Position des Fahrzeugs den Wagen nicht.
* Die **Sicherungsdatei** enthält Benutzer, Passwort, Steuer-PIN und Land.
  Sie ist für den Umzug gedacht und wie ein Passwort zu behandeln. Ihr Kopf
  (`_hinweis`, `_stand`) sagt das auch in der Datei; das Zurückspielen
  übergeht ihn. Stünde ein gespeicherter Wert das eigene Zurückspielen nicht
  durch, warnt der Knopf gelb und die Datei nennt im Kopf `_warnung` die
  **Namen** der Werte — nie die Werte selbst.
* Nach einer **Beanstandung** im Reiter Einstellungen oder MQTT wird **nichts**
  gespeichert, auch nicht die übrigen Felder; die eingetippten Werte stehen
  danach wieder im Formular (das beanstandete Feld rot umrandet). Passwort und
  Steuer-PIN reisen dabei nie mit — ein eben eingetipptes Passwort ist also
  noch einmal einzugeben.
* Als Beanstandung gilt auch, was früher still angepasst wurde: ein Thema oder
  Themenpfad mit Anführungs- oder Steuerzeichen oder mit Schrägstrich am Anfang
  oder Ende (im Broker ist `/haus/byd` ein anderes Thema als `haus/byd`), ein
  leeres Feld *Grenzwert* der Ladeempfehlung (vorher still 0) und ein Feld, das
  nicht als einzelner Text ankommt. Still bleiben nur Leerraum am Rand, das
  Komma als Dezimalzeichen und die Großschreibung des Länderkürzels. Das
  Zurückspielen prüft die Themen nach derselben Regel; „Einstellungen sichern“
  warnt gelb, wenn ein gespeichertes Thema sie nicht erfüllt.
* Das Token des unangemeldeten Endpunkts steht in `byd.json`, und die Datei
  bekommt deshalb ebenfalls 0600: wer es lesen kann, kann über HTTP das
  Fahrzeug schalten.

## Was offen ist

Diese Punkte sind **nicht** geprüft und lassen sich ohne Konto und Fahrzeug
auch nicht prüfen. Sie stehen hier als Auftrag, nicht als Ergebnis:

1. Ob die **Anmeldung** an der BYD-Schnittstelle gelingt — und ob die echte
   pybyd eine abgewiesene Anmeldung als `…AuthenticationError` wirft. Nur daran
   erkennt die Anmeldesperre sie. Dass die installierte Fassung eine solche
   Klasse **führt**, prüft der *Selbsttest des Dienstes* (sonst `[WARN]`); ob
   sie bei falschem Passwort **fällt**, lässt sich ohne Konto nicht messen.
   Gilt die Sperre, steht sie einmal auch im Benachrichtigungsbereich des
   LoxBerry (über `bin/by_notify.php`).
2. Ob die **Feldnamen** dieser Feldtabelle bei **weiteren Modellen**
   zutreffen. An einem BYD Seal U Design sind sie gemessen (Issue #1,
   14.09.2026, alle 33 getroffen) — an einem Atto 3, Dolphin, Han oder Tang
   nicht. Der Knopf *Feldzuordnung vorschlagen* beantwortet das in einem
   Aufruf; was dabei herauskommt, gehört in die Kandidatenlisten in
   `bin/byd.py`.
3. Mit welchen **Parametern** die Befehlsmethoden aufzurufen sind. Dass es
   sie in pybyd 0.0.73 gibt, ist am Gerät gemessen (11.09.2026: alle zehn
   vorhanden) — ob BYD sie so annimmt, nicht.
4. Welche **Stufen** Sitz- und Batterieheizung kennen. Nicht dokumentiert.
5. Ob `left_front_door_lock` wirklich nur die **Fahrertür** meint. Das Feld
   heißt so; ob die Schnittstelle darin den Zustand des ganzen Fahrzeugs führt,
   ist offen. Deshalb heißt das Loxone-Feld `SCHLOSSVL` und nicht `VERRIEGELT` —
   ein Name, der Fahrertür und Fahrzeug verwischt, wäre eine stille
   Falschaussage.
6. Was die Kennzahlen von `vehicle_state`, `online_state`, `engine_status`,
   `battery_heat_state`, `main_seat_heat_state`, den Tür-, Schloss- und
   Fensterfeldern, `power_gear` und `tire_press_unit` im Einzelnen bedeuten.
   Sie gehen als **Rohwert** nach Loxone; erfunden wird keine Umrechnung.
   Gemessen ist nur, welche Zahl an einem Fahrzeug dastand — nicht, wofür sie
   steht.
7. Ob die **Vorklimatisierung** am Fahrzeug ankommt. Gemessen ist, welche
   Themen der Abfahrtsassistent führt (`ABFAHRT_IN` und `OK` unter seinem
   Präfix) und dass der Horcher sie am echten Broker empfängt (11.09.2026) —
   nicht, dass BYD den Klimabefehl annimmt. Der Trockenlauf beantwortet die
   zweite Hälfte, ohne das Auto zu bewegen.
8. Ob die **Erkennung der Ladevorgänge** am echten Fahrzeug trägt. Sie hängt
   ganz an `LAEDT`, und `LAEDT` ist selbst ein ungeprüftes Feld: liefert die
   Schnittstelle dort etwas anderes als erwartet, entsteht **keine** falsche
   Liste, sondern gar keine — das ist die gewollte Richtung des Fehlers.
9. Die **nutzbare Kapazität** kennt nur der Halter; BYD liefert sie nicht.
   Ohne sie bleiben `VERBRAUCH` und `LADEKWH` leer. Ein falsch eingetragener
   Wert verfälscht jede Zeile gleichmäßig — er wird nicht geraten.

## Selbstaktualisierung

`AUTOMATIC_UPDATES` steht auf **true**, und `release.cfg` wie `prerelease.cfg`
führen Fassung und Adressen des veröffentlichten Standes.

Dieser Abschnitt beschrieb bis 0.9.5 den Zustand vor der ersten
Veröffentlichung — „steht auf false", „die Adressen sind leer", „kein
Repository, kein Tag, kein Release". Zu dem Zeitpunkt war jedes der drei
bereits überholt: `plugin.cfg` trug `AUTOMATIC_UPDATES=true`, beide `.cfg`
trugen die Adressen, und Tag wie Release lagen vor. Ein Abschnitt, der den
eigenen Auslieferungszustand falsch beschreibt, ist schlimmer als keiner: er
wird geglaubt.

**Die Nummern in `release.cfg` und `prerelease.cfg` gehen der Fassung bewusst
hinterher.** Sie nennen, was auf GitHub als Tag wirklich liegt — nicht, was im
Arbeitsordner entsteht. Angehoben werden sie erst, wenn der neue Tag existiert
und sein Archiv gemessen ist (HTTP 200). Die Reihenfolge ist: Inhalt schieben,
taggen, Tag-Archiv messen, **danach** beide `.cfg` setzen — am besten mit
`Werkzeuge/fassung_setzen.py ORDNER <nummer> --auch-release`, das sich
weigert, solange der Tag fehlt.

## Werkzeuge im Arbeitsordner — nicht im Archiv

Der Abschnitt hieß bis 0.9.5 „Mitgelieferte Werkzeuge" und sagte im nächsten
Satz, dass sie nicht ins Archiv gehören. Beides zusammen ergibt keinen Sinn:
wer das Plugin installiert, bekommt sie nicht. Sie liegen im Arbeitsordner
unter `Werkzeuge/` und dienen dem Bauen, nicht dem Betrieb:

* `byd_sprache_erzeugen.py` — erzeugt beide Sprachdateien aus **einer** Quelle
  und weist ab, statt die Hälfte zu schreiben: fehlende Schlüssel, Auszeichnung
  in maskierten Werten, gerade Anführungszeichen, auseinanderlaufende
  Platzhalter. In vier Richtungen geeicht.
* `byd_symbol_erzeugen.py` — erzeugt `icon.svg` **und** die vier PNG aus
  derselben Geometrietabelle, damit Vektor und Bild nicht auseinanderlaufen.

## Fassung 0.9.6 — eine Durchsicht Zeile für Zeile

Diese Fassung ändert keine Funktion und keine Adresse. Sie behebt, was eine
Durchsicht des veröffentlichten Standes 0.9.5 gefunden hat. Jeder Punkt hat
einen Prüfstand in `Pruefung-BYD-Autos-0.9.6/`, und jeder ist **in beide
Richtungen** geeicht: gegen 0.9.6 grün, gegen 0.9.5 rot.

**Was falsch war und jetzt stimmt**

* **Der Horcher meldete „verbunden", wenn der Broker die Anmeldung ablehnte.**
  `on_connect` feuert auch bei einem abgelehnten CONNACK (Code 4, Code 5), und
  der Rückgabecode wurde nicht angesehen. Der Zustand meldete
  `horcher_verbunden=1`, der Reiter Test setzte einen grünen Haken, und es kam
  nie eine Nachricht an. Jetzt wird der Code ausgewertet und der Grund benannt.
  (`horcher_connack.py`)
* **Bei einer Störung gingen `FEHLFOLGE` und `LADEEMPF` nicht über MQTT
  hinaus.** Die Feldschleife hing hinter `if ok`. Loxone las bei einem Ausfall
  unverändert `FEHLFOLGE=0` — also genau dann nicht, wofür der Zähler da ist.
  (`abbild_mqtt.py`)
* **Ein Teilausfall ließ ein Fahrzeug frisch aussehen, das nichts geliefert
  hatte.** Antwortete ein Fahrzeug und ein zweites nicht, ersetzte der neue
  Stand den alten vollständig: die Messwerte des ausgefallenen waren fort, der
  Zeitstempel aber aufgefrischt. Jetzt wird zusammengeführt, und `fahrzeugN/OK`
  sagt je Fahrzeug, ob dieser Abruf etwas gebracht hat. (`teilausfall.py`)
* **Die Fahrzeugnummer rückte vor, wenn ein Auto aus dem Konto fiel.** Sie
  entstand aus einer Aufzählung; die Sortierung nach VIN machte die
  *Reihenfolge* stabil, nicht die *Nummern*. Der virtuelle Eingang in Loxone
  zeigte danach ohne Meldung auf ein anderes Auto. Die Zuordnung steht jetzt im
  `merker.json` und überlebt jeden Neustart; beim ersten Lauf vergibt sie
  genau die Nummern, die die alte Fassung vergeben hätte. (`fahrzeugnummer.py`)
* **Nur der Abruf hing an einer Zeitgrenze.** Anmeldung, Schreibbefehle und die
  Freischaltung der Steuer-PIN hatten keine — schwieg die Gegenstelle bei der
  Anmeldung, stand der Dienst schon vor dem ersten Abruf. Dazu war die Grenze
  ein Wecker (`signal.alarm`), der die Ausnahme irgendwo hineinwirft, statt die
  Aufgabe geordnet abzubrechen. Jetzt `asyncio.wait_for` und drei weitere
  Fristen. (`fristen.py`)
* **Die Befehlswarteschlange hatte weder Deckel noch Höchstalter.** Nach einem
  Stillstand ging jeder in dieser Zeit angeklickte Befehl nacheinander ans
  Fahrzeug — die Klimaanlage, die um sieben Uhr gewollt war, lief um acht. Und
  jeder Klick auf *Jetzt abrufen* umging den Mindesttakt, beliebig oft.
  (`warteschlange.py`)
* **Der Wächter im Cron fragte nur, ob der Prozess lebt.** Ein Dienst, der in
  einem Aufruf hängt, erfüllte das tadellos und lieferte nichts. Die
  Hauptschleife frischt jetzt alle 30 s ein Lebenszeichen auf, und der Wächter
  misst dessen Alter. (`waechter_herzschlag.py`)
* **Zwei Knöpfe im Reiter Einstellungen taten gar nichts.** *Sichern* und
  *Zurückspielen* trugen keine Formularmarke; der Wachposten wies den POST ab,
  und die Seite lud aus, als wäre nichts gewesen. Der Reiter Test prüft das
  jetzt (Prüfung 17) — gemessen: 0.9.5 führt 15 Formulare und 13 Marken.
  (`formularmarken.py`, `sicherung_knopf.py`)
* **Ein einziger Einwand verwarf das ganze Einstellungsformular.** Wer das
  Abrufintervall ändert und sich dabei in der Heimatposition vertippt, verlor
  auch das Intervall. Jetzt wird gespeichert, was gültig ist; die Beanstandung
  steht daneben, und die betroffenen Felder behalten ihren bisherigen Wert.
* **Der Reiter Test meldete ein Kreuz bei den Auswahlfeldern**, weil er den
  eigenen CSS-Kommentar mitzählte, der ein `<select>` als Beispiel enthält.
  Gemessen: 3 gezählte Felder, 2 Merkmale — bei zwei einwandfreien Feldern.
  (`auswahlfeld_zaehlung.py`)
* **Der Knopf *Felder zeigen* meldete immer Erfolg**, auch wenn die virtuelle
  Python-Umgebung ganz fehlte. Jetzt entscheidet der Rückgabecode.
* **Fünf Stellen versprachen, die Liste der Ladevorgänge überlebe eine
  Aktualisierung** — mit einem Beleg, der nicht trug. Sie überlebt jetzt
  wirklich, weil `preupgrade.sh` sie neben den Konfigurationsordner legt und
  `postinstall.sh` sie zurückholt. Siehe den Abschnitt *Reiter Ladevorgänge*.
* **Die Hilfe widersprach sich selbst:** K24 bestritt den Trockenlauf, den
  K31 und K32 zwei Zeilen darunter beschreiben.
* Kleineres: die Protokollbremse wirkte nie, wenn die Protokolldatei nie
  entstand; das Kappen der Ladeliste schrieb nicht über eine Nebendatei; der
  MQTT-Präfix wurde nicht gesäubert (ein Leerzeichen darin zerlegt die Zeile
  am UDP-Eingang); `flach()` hatte weder Tiefen- noch Größengrenze; der Knopf
  *Dienst starten* war grün, obwohl grün laut Legende „verändert nichts" heißt;
  ein Schreibfehler beim Speichern der MQTT-Einstellungen blieb unerwähnt.

**Was weiterhin nicht gemessen ist**

Unverändert alles, wofür ein BYD-Konto, ein Fahrzeug oder echte Hardware nötig
wäre: die Anmeldung bei BYD, die Feldnamen an einem echten Fahrzeug, die
Wirkung der Schaltbefehle, die Installation auf einem LoxBerry. Dazu am
laufenden MQTT-Gateway: das Mithören fremder Themen und das Verhalten von
`retain`. Der V2-Zweig in `by_abo_text()` ist ungemessen — hier läuft
Gateway **Version 1**. Die Zeitgrenzen (120/90/60 s) und die Grenzen der
Warteschlange (20 Befehle, 300 s) sind **gesetzt, nicht gemessen**; wie lange
die BYD-Gegenstelle wirklich braucht, weiß hier niemand.

Ein Punkt ist ausdrücklich **keine** Behebung: die Umwandlung von
Wahrheitswerten in 1/0 vor dem Senden ist eine Absicherung. Nachgemessen wurde,
dass heute kein einziges Feld einen Wahrheitswert führt.

## Fassung 0.9.4 — der Stat-Zwischenspeicher
Die Protokollkappung (512 000 Byte) stand in
`webfrontend/html/by_lib.php:335`. PHP merkt sich aber die Antworten von
`stat()`: innerhalb **eines** Prozesses sieht `filesize()` die erste Größe
und danach nie wieder eine neue — `file_put_contents(…, FILE_APPEND)` macht
den Eintrag nicht ungültig. Die Kappung fällt dann still aus.

Gemessen am 29.08.2026, 20 000 Zeilen im selben Prozess:

| | ohne `clearstatcache` | mit |
|---|---|---|
| PHP 7.4.33 | 1 220 000 Byte, **nicht gekappt** | 220 332 Byte, gekappt |
| PHP 8.4.24 | 220 332 Byte, gekappt | 220 332 Byte, gekappt |

Die beiden PHP-Fassungen verhalten sich also verschieden — und LoxBerry 3.x
fährt 7.4. Wer nur unter 8.4 misst, sieht den Fehler nie. Folgen hatte das
hier nicht: die Aufrufer sind kurzlebig, und ein **frischer** Prozess kappt
richtig. Eine Funktion darf aber nicht davon abhängen, wer sie wie oft ruft.

Abhilfe: `clearstatcache(true, …)` **vor** dem Tor; der zweite Parameter
beschränkt das Leeren auf diese eine Datei. Dasselbe Muster tragen Robonect,
Saugroboter, SignalBot, Octopus, Sprachsteuerung und WärmepumpeCloud schon
länger — es ist am 29.08.2026 im ganzen Bestand nachgezogen worden.

## Lizenz

MIT, siehe `LICENSE`. Die beiden genannten Vorarbeiten stehen ebenfalls unter
MIT; dieses Plugin enthält keinen ihrer Quelltexte, sondern benutzt pybyd als
Bibliothek.
