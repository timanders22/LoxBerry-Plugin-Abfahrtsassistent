# LoxBerry-Plugin: Abfahrts-Assistent

Version 1.6.53 · LoxBerry ab 3.0 · PHP 7.4 und 8.x

Sagt an, wann man losfahren muss: Das Plugin liest bis zu **10 iCal-Kalender**
(z. B. Google Kalender), sucht den nächsten Termin **mit Ortsangabe**, ermittelt
die aktuelle **Fahrzeit inkl. Verkehrslage** (TomTom, Google Maps oder HERE) und
berechnet daraus den Abfahrtszeitpunkt:

```
Abfahrt = Terminbeginn − Fahrzeit − Ankunftsreserve − Pufferzeit
```

Kompatibel mit LoxBerry 3.x und **LoxBerry 4.0**. Der Code läuft unter
PHP **7.4 und 8.x** &mdash; LoxBerry führt bis Debian 13 PHP 7.4 als
Standardfassung. Keine Zusatzpakete. Serientermine werden vollständig expandiert (täglich/wöchentlich/monatlich/
jährlich mit INTERVAL, BYDAY, UNTIL, COUNT; EXDATE; einzeln verschobene oder
gelöschte Instanzen via RECURRENCE-ID/STATUS:CANCELLED; DST-sicher). [v1.1.0]

**v1.1.1:** Konfiguration bleibt bei Updates erhalten (preupgrade/postupgrade);
Zonen-Feld akzeptiert einfache Zonenliste (`2,4,6`) &mdash; Lautstärke kommt dann aus
dem Lautstärke-Feld; `Zone~Lautstärke` je Zone weiterhin möglich.

## Neu in 1.6.53

- **Healthcheck bei voller oder gesperrter Speicherkarte:** Lassen sich Daten- oder Konfigurationsordner des Plugins nicht beschreiben, nennt der Healthcheck das jetzt als Warnung.

## Neu in 1.6.52

- **Neu – Zustand im Healthcheck des LoxBerry:** Das Plugin meldet dem LoxBerry selbst, ob es arbeitet. Geprüft wird: Lauf im Hintergrund, Abruf jedes Kalenders, Schlüssel des Kartendienstes, Abfahrtsadresse, MQTT-Gateway und Befehlsbrücke. Zu sehen ist das in LoxBerry unter *Healthcheck*.
- Fehlt in der `general.json` die Angabe, ob das MQTT-Gateway von selbst startet (LoxBerry 3.0), gilt es jetzt wie bei LoxBerry selbst als eingeschaltet. Bisher meldete das Plugin dort zu Unrecht, das Gateway sei aus.
- Wird eine abgebrochene Aktualisierung wiederholt, etwa nach einem Stromausfall, kommen Einstellungen und Daten auf den Stand davor zurück.
- Springt die Uhr des LoxBerry während einer Aktualisierung zurück, ruht der Hintergrundlauf trotzdem bis zu ihrem Ende. Bisher konnte er mitten in der Aktualisierung anlaufen.

## Neu in 1.6.51

- **Neu – Reiter Schaubild:** Er zeigt den nächsten Termin mit einem Zeitstrahl rückwärts vom Beginn (Ankunft vor dem Termin, Fahrt, Pufferzeit) samt Sperrzeiten, dazu die Freigabe von Ansage und Push-Nachricht, die Kalender und – mit eingeschalteter Reichweitenwarnung – die Reichweite der Fahrzeuge gegen den Bedarf. Pufferzeit, Ankunft vor dem Termin und Zeitfenster lassen sich dort einstellen. Die Ansage aus dem Schaubild ist ab Werk aus; der Probelauf zeigt, was gesendet würde. Darunter stehen die letzten 20 Befehle mit Quelle und Ergebnis.
- Beschriftungen sind mit ihrem Eingabefeld verbunden: Ein Klick auf den Text setzt den Cursor in das Feld, und ein Vorleseprogramm nennt es.
- Kommt ein Eingabewert als Liste statt als Text, antwortet das Plugin mit „400“ und einer Erklärung statt mit einer PHP-Meldung.
- Reiter *Test*: Ist ein Eintrag der Sprachausgabe ungültig, nennt die Prüfzeile ihn samt Grund. Bisher stand dort nur, dass die Ansage aus ist.

## Neu in 1.6.50

- Gemeinsames Sprachmodul 1.5.1 (Beitrag von Liver64, AWM-Abfuhr PR #4): Ist das Plugin Sonos4Lox auf demselben LoxBerry installiert und sind dort Zonen eingerichtet, wird die Sonos-Zone (Sprachausgabe und weitere Ausgabeziele) aus einer Liste gewählt statt von Hand eingetippt. Ohne Sonos4Lox bleibt das Eingabefeld. Ein gespeicherter Zonenname, den Sonos4Lox nicht mehr kennt, bleibt erhalten und wählbar.

## Neu in 1.6.48

- **Themen-Präfix auf einem gemeinsamen Bereich (Entscheidung des Hausherrn 23.11.2026 „Nur gemeinsame Bereiche“):** Ein MQTT-Präfix, das einer der gemeinsamen Bereiche unter `haus/` ist oder darin beginnt (`haus/<bereich>` bzw. `haus/<bereich>/…` für abfahrt, abfuhr, alarm, ansage, anwesenheit, energie, fahrzeug, kalender, klima, pv, raumklima, sonne, speicher, strompreis, szene, tag, tuer, usv, wetter), weisen Speichern im Reiter *MQTT* und das Zurückspielen einer Sicherung jetzt mit Namen ab: Dort liefern die Plugins einander Zustände ohne eigenes Präfix. `haus` allein und andere Präfixe unter `haus/` (etwa `haus/fenster`) bleiben erlaubt; Groß und Klein zählen wie bei MQTT. Ist ein solches Präfix schon gespeichert, ändert sich am Betrieb nichts – das Plugin sendet weiter darunter, nennt es einmal im Protokoll, und der Reiter *Test* zeigt die Zeile „Liegt das Themen-Präfix außerhalb der gemeinsamen Bereiche unter haus/?“ rot. Liste und Texte kommen aus dem gemeinsamen Modul `haus_bereiche.php`.
- **Gespeicherte Einstellungen, die beim Laden nicht gelten (Entscheidung des Hausherrn 23./24.11.2026, Regeln/05 „Lade-Beanstandungen“):** Ungültige Werte der Konfigurationsdatei wurden schon bisher abgewiesen und gemeldet. Ein gelber Kasten über den Reitern nennt jetzt jedes Feld mit gespeichertem und verwendetem Wert, die Selbstprüfung im Reiter *Test* zeigt die Zeile „Gelten die gespeicherten Einstellungen beim Laden so, wie sie gespeichert sind?“ rot, und das Protokoll nennt die Namen einmal je Änderung. Bis 1.6.47 ersetzte das Plugin ein leeres MQTT-Thema still, und ein leeres Aktionstoken oder eines, das kein Text ist, wurde neu erzeugt – dabei wurde die bereinigte Konfiguration in die Datei geschrieben. Ein vorhandenes Aktionstoken bleibt jetzt, wie es ist (gemeldet, wenn seine Form nicht stimmt). Speichern behält bei einem genannten Feld, das Sie nicht ändern, den gespeicherten Wert, und die angezeigten Werte übernimmt nur der Knopf „Angezeigte Werte übernehmen“ mit gesetztem Haken. Token und Zugangsdaten erscheinen in keiner Meldung mit ihrem Wert, das Protokoll nennt keinen Wert. Gemeinsames Sicherungsmodul 1.3.0.
- **Antwort ohne Merkwort (Entscheidung des Hausherrn 24.11.2026):** Ist kein Merkwort eingerichtet, sagt die Abweisung jetzt, dass im Reiter *Test* mit „Merkwort neu würfeln“ eines erzeugt wird. Bis 1.6.47 hieß es, das Öffnen der Oberfläche erzeuge eines – das stimmt seit dieser Fassung nur noch bei einer Neuinstallation. Ein Merkwort „0“ gilt dabei als eingerichtet.
- **Statusmeldungen an SignalBot (Auftrag des Hausherrn 23.11.2026):** Im Reiter *Einstellungen* steht unter den Sprachansagen der neue Block „Meldungen an SignalBot“, ab Werk aus. Eingeschaltet schickt das Plugin dieselben Anlässe, die es ansagen kann – je Anlass eigener Haken, auch ohne eingerichtete Ansage – als Nachricht über MQTT an das Plugin SignalBot (Thema `haus/meldung/<ordner>`, nie retained; SignalBot ab 0.9.44 mit „Meldungen unter haus/meldung annehmen“ und diesem Ordner unter „Meldungen anderer Plugins annehmen von“). Dieselbe Meldung frühestens wieder nach der eingestellten Sperre (Vorgabe 60 Minuten), „wieder da“ nur nach einer gemeldeten Störung, höchstens 10 Nachrichten je Stunde, darüber eine Sammelzeile; die Nachtruhe stellt SignalBot. Ein Text, der wie ein Zugangsdatum aussieht, geht nicht hinaus. Der Knopf „Testmeldung senden“ prüft den Weg mit Quittung, die Zeile darunter nennt die letzte. Gemeinsames Modul `meldung.php`, Texte im Abschnitt `[SIGNALMELDUNG]`.

## Neu in 1.6.47

- Gemeinsames Sprachmodul auf 1.5.0 nachgezogen (Einheitlichkeit aller Linien, Entscheidung des Hausherrn 22.11.2026: Nachtruhe an Nicht-Schultagen). Die Linie rechnet mit ihrer eigenen Ruhezeit je Wochentag; die Nachtruhe des Moduls gilt hier nicht. An ihrem Verhalten ändert sich deshalb nichts.

## Neu in 1.6.46

- Die Kopfzeile zeigt jetzt die installierte Fassung, einheitlich in allen Plugins.

## Neu in 1.6.45

- **Neu – Reichweitenwarnung (ab Werk aus):** Das Plugin sagt, ob eines der eingetragenen Elektroautos für Hin- und Rückfahrt zum nächsten Termin reicht. Einrichten im Reiter *Einstellungen*, Abschnitt „Reichweitenwarnung“: Haken setzen, bis zu vier Fahrzeuge mit dem Namen eintragen, unter dem das Fahrzeug-Plugin sie unter `haus/fahrzeug/<name>/…` meldet (der Name steht dort im Reiter *MQTT*), dazu die Reserve in Prozent (Vorgabe 20). Die Strecke kommt aus derselben Antwort des Kartendienstes wie die Fahrzeit (Google, TomTom, HERE); es gibt keine zusätzliche Abfrage. Bedarf = 2 × Strecke × (1 + Reserve/100), aufgerundet auf ganze Kilometer. Ein Fahrzeug zählt nur, solange sein Zähler `haus/fahrzeug/<name>/zaehler` sich binnen 120 Sekunden ändert, es eine Reichweite als Zahl meldet und nicht als „nicht zu Hause“ gemeldet ist. `LADEWARNUNG` ist 1, wenn mindestens ein Fahrzeug eine Aussage hat und keines reicht, 0, wenn eines reicht, sonst −1. Neue Werte für Loxone: `STRECKE_KM`, `BEDARF_KM`, `LADEWARNUNG` (über MQTT nur mit eingeschalteter Funktion, in der Antwort von `termin.php` immer; Reiter *Einbindung in Loxone*). Mit „Minuten bis zur Abfahrt an andere Plugins geben“ zusätzlich retained `haus/abfahrt/strecke_km`, `haus/abfahrt/bedarf_km`, `haus/abfahrt/ladewarnung` und `haus/abfahrt/fahrzeuge`. Wahlweise hängt die Ansage einen Satz an; eine eigene Ansagevorlage setzt ihn mit `{reichweite}` ein. Im Quelltext der Fahrzeug-Plugins MGiSmart, Renault NG, VolkswagenID, AudiConnect, Skoda-Connect-NG und BYD-Autos steht der Anbieter von `haus/fahrzeug/<name>/reichweite_km`; an einem Gerät gemessen ist das Zusammenspiel noch nicht.
- **Geändert – gescheiterter Start des Haus-Lesers wird gemeldet:** Liest das Plugin `haus/anwesenheit` oder `haus/abfuhr`, startet der Minutentakt dafür einen Leser im Hintergrund. Ließ der sich nicht starten, blieb das bis 1.6.44 ohne jede Zeile; die Haus-Werte blieben still auf dem letzten Stand. Jetzt steht im Protokoll eine Zeile, höchstens einmal je Stunde. Erkannt werden zwei Fälle: die Sperrdatei des Lesers lässt sich nicht öffnen, oder die Schale, die den Leser startet, scheitert selbst. Fehlt dagegen `bash`, startet kein Leser, und es entsteht keine Zeile – gemessen in der Prüfung dieser Fassung.
- **Intern – eine Stelle nach dem Speichern von MQTT und nach dem Zurückspielen:** Was danach geschieht (unter dem bisherigen Präfix räumen, Abo-Datei nachführen, Befehlsbrücke schalten, Haus-Themen nachziehen), stand bis 1.6.44 an zwei Stellen wortgleich. Jetzt steht es in einer Funktion. Am Verhalten ändert sich nichts.

## Neu in 1.6.44

- **Geändert – Takt ruht während des Updates schon in der Schale:** Der Minutentakt endet bei laufender Aktualisierung jetzt, bevor ein Programm startet. Bis 1.6.43 hielt erst das aufgerufene Skript an; Daten gingen dabei nicht verloren. Ist die Marke eine Stunde oder älter, liegt sie in der Zukunft oder enthält sie keine Unixzeit, gilt sie nicht, damit eine abgebrochene Aktualisierung den Takt nicht dauerhaft stilllegt. Alle Plugins dieser Reihe fragen die Marke mit demselben Block ab. Es wirkt schon beim Update auf diese Fassung, denn der Installer legt die Takte der neuen Fassung vor der Lücke an, und das `preupgrade.sh` der neuen Fassung legt die Marke an. Gemessen in einer Nachstellung des Update-Ablaufs auf dem Arbeitsrechner (WSL); am Gerät nicht gemessen.
- **Geändert – Befehlsbrücke 1.0.3:** Während einer Aktualisierung legen Wächter und Start der Befehlsbrücke nichts mehr an. Bis 1.0.2 entstanden in der Lücke `befehle/`, die Optionsdateien und die Sperrdatei, bevor die Marke den Start abwies. Gemessen in einer Nachstellung auf dem Arbeitsrechner (WSL); am Gerät nicht gemessen.
- **Geändert – Prüfung der Sprachausgabe über das gemeinsame Sprachmodul 1.4.4:** Die Einstellungen der Sprachausgabe in der Konfiguration prüft jetzt das gemeinsame Modul. Unbekannte Einträge werden wie bisher verworfen und genannt. Ist die Einstellung der Sprachausgabe ungültig, bleibt die Sprachausgabe jetzt aus; bis 1.6.43 galt dann die Vorgabe. Der Hinweis oben auf der Seite und das Protokoll nennen verworfene und jeden ungültigen Eintrag mit den gemeinsamen Sätzen des Moduls; der Satz, dass bis zur Berichtigung die Vorgabe gilt, entfällt für die Sprachausgabe. Ein Sprachtext, den nur die frühere eigene Prüfung brauchte, ist entfallen. Gemessen mit Handproben auf dem Arbeitsrechner unter PHP 7.4 und 8.4 (gültiger Block, unbekannter Eintrag, ungültiger Wert, beides, ohne Block); am Gerät nicht gemessen.

## Neu in 1.6.43

- **Verhalten geändert – unbekannter Eintrag im Block der Sprachausgabe:** Steht in den gespeicherten Einstellungen im Block `tts` ein Eintrag, den diese Fassung nicht kennt (etwa aus einer Bearbeitung von Hand), wird nur dieser Eintrag verworfen und mit seinem Namen gemeldet, nie mit seinem Wert. Die übrigen Einstellungen der Sprachausgabe gelten weiter, und die hinterlegten Sprechtoken für Alexa-NG und Chromecast 4 Lox NG bleiben erhalten, auch beim Zurückspielen einer Sicherung. Bis 1.6.42 wurde in diesem Fall der ganze Block abgewiesen: Es galt die Werkseinstellung der Sprachausgabe, und nach dem Zurückspielen waren die Sprechtoken leer. Beim nächsten Speichern fällt der unbekannte Eintrag aus der Datei weg.
- Ein ungültiger Wert eines bekannten Eintrags weist den Block weiterhin als Ganzes ab, wie bisher.
- Die Prüfung auf unbekannte Einträge im Block `tts` steht seit dieser Fassung in einer Funktion, die in sieben Plugins des Hauses wortgleich ist; am Verhalten ändert sich dadurch nichts. Steht in einer Sicherungsdatei im Block `tts` ein bekannter Eintrag mit ungültigem Wert, wird die ganze Datei abgewiesen, die Einstellungen bleiben unverändert, und die Meldung nennt den Eintrag und den Grund – wie bisher. Gemessen auf dem Arbeitsrechner unter PHP 7.4 und 8.4 an einer nachgestellten Konfiguration und Sicherung; am Gerät nicht gemessen.
- Gemessen auf dem Arbeitsrechner unter PHP 7.4 und 8.4 an einer nachgestellten Konfiguration; am Gerät nicht gemessen.
- **Einstellungen sichern und zurückspielen mit dem gemeinsamen Sicherungsmodul 1.2.11 statt 1.2.9:** Neu in 1.2.10 ist, dass ein leerer Wert auch in einem Teil der Sicherung, der nur aus einem einzelnen Wert besteht (etwa einem Zugangsschlüssel in einer eigenen Datei), einen gesetzten Wert nicht mehr überschreibt; er bleibt stehen und wird in der Meldung genannt. Dieses Plugin führt keinen solchen Teil; an seinem Verhalten ändert sich dadurch nichts. Gemessen mit dem Prüfstand auf dem Arbeitsrechner unter PHP 7.4 und 8.4 (3 Vorfassungen zurückgespielt). Am Gerät nicht gemessen.
- **Sicherungsmodul 1.2.11:** Wandelt ein Plugin beim Zurückspielen eine Sicherung aus einer Textdatei um, sagt die Meldung das jetzt mit einem gemeinsamen Satz, und Mängel darin werden in allen Plugins mit denselben Bezeichnungen genannt. Dieses Plugin wandelt keine Textdateien um; an seinem Verhalten ändert sich dadurch nichts. Gemessen mit dem Prüfstand auf dem Arbeitsrechner unter PHP 7.4 und 8.4. Am Gerät nicht gemessen.

## Neu in 1.6.42

- **Verhalten geändert – Einstellungen sichern und zurückspielen mit dem gemeinsamen Sicherungsmodul 1.2.9 statt 1.2.2:**
  - Eine Sicherungsdatei, die ein Editor mit einer unsichtbaren Markierung am Anfang (UTF-8-BOM) gespeichert hat, wird jetzt gelesen wie ohne sie. Bis 1.6.41 wurde sie als nicht lesbare Sicherung abgewiesen.
  - Einträge der geltenden Einstellungen, die diese Fassung nicht kennt (etwa aus einer Bearbeitung von Hand), fallen beim Zurückspielen weiter weg, werden jetzt aber mit ihrem Namen genannt, nie mit ihrem Wert. Bis 1.6.41 fielen sie still weg.
  - Jede unbekannte Einstellung wird in der Meldung genau einmal genannt.
  - Die übrigen Neuerungen der Modulfassungen bis 1.2.9 betreffen Fähigkeiten, die dieses Plugin nicht nutzt; an ihm ändert sich dadurch nichts.
- **Knopf „Dokumentation“:** `plugin.cfg` nennt jetzt `WEBSITE=` mit diesem Repository; LoxBerry übernimmt die Adresse bei der Installation und zeigt sie in der Plugin-Verwaltung als Knopf.
- Sicherungen der früheren Fassungen werden weiter angenommen wie bisher; gemessen mit dem Prüfstand auf dem Arbeitsrechner unter PHP 7.4 und 8.4, der über einen Webserver die echten Knöpfe drückt und 3 Vorfassungen zurückspielt. Am Gerät nicht gemessen.

## Neu in 1.6.41

- **Verhalten geändert – Einstellungen sichern und zurückspielen nach der gemeinsamen Vorlage:** Die Knöpfe „Einstellungen sichern“ und „Einstellungen zurückspielen“ arbeiten jetzt mit demselben Sicherungsmodul (1.2.2) wie die übrigen Plugins dieser Reihe.
  - Das Kennzeichen `abfahrtsassistent` steht seit 1.6.7 im Kopf jeder Sicherung, wurde aber bis 1.6.40 nicht gelesen. Jetzt wird eine Datei eines anderen Plugins und eine Datei ohne Kennzeichen als Ganzes abgewiesen. Der Kopf trägt dazu die Fassung (`_fassung`). Sicherungen von 1.6.4 bis 1.6.6 hatten keinen Kopf und werden abgewiesen (bis 1.6.40 angenommen).
  - Eine Einstellung, die diese Fassung nicht kennt, wird nicht übernommen und mit ihrem Namen gemeldet, nie mit ihrem Wert – oben in der Datei, in den Blöcken (Sprachausgabe, Benachrichtigung, Sperrzeiten) und in den Listen (Kalender, Ortsbuch). Die übrigen Einstellungen werden zurückgespielt. Bisher wies ein unbekannter Name oben oder in einem Block die ganze Datei ab, und einer in einer Kalenderzeile fiel still weg.
  - Ein leerer Wert in der Sicherung überschreibt keinen bestehenden; der bisherige Wert bleibt, und die Meldung nennt den Namen. Bisher galt das nur für das Merkwort.
  - Der Vermerk, welche Sprechtoken vom Nachbar-Plugin übernommen sind, bleibt beim Zurückspielen erhalten. Bis 1.6.40 ging er verloren, und übernommene Sprechtoken galten danach als von Hand eingetragen.
  - Die Sicherungsdatei darf jetzt bis zu 256 KB groß sein (bisher 64 KB), wie in allen Plugins dieser Reihe.
  - Eine Sicherung, die ein Editor mit vorangestellter UTF-8-Kennung (BOM) gespeichert hat, wird jetzt als „keine lesbare Sicherung“ abgewiesen; bis 1.6.40 entfernte dieses Plugin die Kennung selbst. Abhilfe: die Datei ohne BOM speichern.
- **Verhalten geändert – Zurückspielen nur mit Haken:** Zwischen dem Feld für die Sicherungsdatei und dem Knopf „Einstellungen zurückspielen“ steht ein Haken „Ja, die geltenden Einstellungen durch die Sicherung ersetzen“, ab Werk aus. Ohne ihn wird die Datei nicht gelesen und nichts geändert, und die Meldung sagt es. Haken, Text und die Prüfung der hochgeladenen Datei (über das Formular gekommen, höchstens 256 KB) kommen aus dem gemeinsamen Sicherungsmodul und sind in allen Plugins dieser Reihe gleich.
- Unverändert: Eine Datei mit einem unzulässigen Wert ändert gar nichts, alle Beanstandungen werden genannt. Fehlt einer Sicherung eine Einstellung, behält sie ihren geltenden Wert, und die Meldung nennt sie. Merkwort, Schlüssel des Kartendienstes und Kalenderadressen gehören in die Datei, die Sprechtoken nicht; eine Datei mit Sprechtoken wird abgewiesen. Die Zweitschrift zieht mit; danach werden die Zwischenstände verworfen, der Dienst rechnet beim nächsten Minutentakt neu, Abo-Datei, MQTT-Präfix, Befehlsbrücke und Haus-Themen werden nachgezogen, und die Meldung sagt es.
- Am Gerät nicht gemessen. Gemessen wurde mit einem Prüfstand unter PHP 7.4 und 8.4 auf dem Arbeitsrechner, der über einen Webserver die echten Knöpfe drückt, mit den Sicherungen aller 37 Vorfassungen von 1.6.4 bis 1.6.40 (34 mit Kopf angenommen, 3 ohne Kopf abgewiesen).

## Neu in 1.6.40

- Gemeinsames Sprachmodul 1.4.3: Als LoxBerry-Wurzel aus `LBHOMEDIR` gilt für die Sprachausgabe nur noch ein Ordner mit `config/plugins`, `data/plugins` und `config/system/general.json`; bis 1.4.2 genügte `config/system`, und ein Prüfstand oder Rest mit diesem Ordner wurde wie ein LoxBerry gelesen. Auf einem LoxBerry ändert sich nichts.

## Neu in 1.6.39

- Gemeinsames Sprachmodul 1.4.2: Wird eine Ansage bewusst nicht gesprochen (gerade eben schon gesagt, gesperrt oder Ruhezeit), steht das im Protokoll jetzt so – und nicht mehr als Fehler.

## Neu in 1.6.38

- **Update:** Scheitert die Sicherung oder die Marke, bricht das Update ab und die bisherige Fassung bleibt.
- **Sprechtoken:** Ein von Hand eingetragenes Alexa- oder Google-Token wird nicht mehr vom Token des Nachbar-Plugins überschrieben.
- **Serientermine:** Monats- und Jahresserien am Monatsersten vor 12 Uhr werden auch bei kurzem Zeitfenster gefunden.
- **Formular:** Ein beanstandeter Tafelname bleibt zur Korrektur im Feld stehen.

## Neu in 1.6.37

- Vor einem Download wird jeder offene Ausgabepuffer geleert: PHP-Warnungen oder Reste landen nicht mehr in der heruntergeladenen Datei.

## Neu in 1.6.36

* **Ansagen auch auf den offenen Dashboard-Tafeln, ab Werk an.** Mit Dashboard ab 0.9.40 und einer offenen Tafel kommt jede Ansage dieses Plugins auch dort an: Gong, Sprache und der Text groß. Ohne Dashboard oder ohne offene Tafel wird das Ziel ohne Fehler übergangen. **Eigener Haken im Abschnitt Sprachausgabe:** „Auch auf offenen Dashboard-Tafeln ansagen“, dazu „Nur diese Tafeln“ (leer: alle offenen). Nie gesetzt heißt an, ein bewusstes Aus bleibt auch nach jedem Update. Es gelten dieselben Regeln wie für die Lautsprecher.
* **Gemeinsame Sprachausgabe 1.4.0.** Einstellungen und ein gespeichertes Aus bleiben, wie sie sind; am Gerät ist nichts einzurichten.

## Neu in 1.6.35

**Ab dieser Fassung sind die Sprachansagen ab Werk an, auch nach einem Update, wenn Sie die Ausgabeart nie gespeichert haben.** Eine gespeicherte Einstellung bleibt, wie sie ist, auch „aus“. **Ausschalten:** Reiter *Einstellungen*, Abschnitt Sprachausgabe, Ausgabeart **„aus“** wählen und speichern; das bleibt auch nach jedem weiteren Update aus.

* **Was angesagt wird:** die Abfahrtsansage. Ihre Ruhezeiten je Wochentag bleiben, wie sie sind; dazu gilt der Schalter „Ansagen aus“.
* **Wohin:** ab Werk zugleich Loxone Music Server (braucht seine Adresse), Google-Lautsprecher über Chromecast4lox (braucht dort ein Standardgerät oder hier den Namen) und Amazon Echo über Alexa-NG. Ein Ziel, das nicht bereitsteht, wird ohne Fehler übergangen; der Reiter *Test* sagt, was ihm fehlt. Das Sprechtoken der beiden Plugins müssen Sie nicht abschreiben: Es wird übernommen, in der Konfiguration gespeichert und nachgezogen; ein von Hand eingetragenes bleibt.
* **Wann nicht:** zu den Ruhezeiten je Wochentag im Reiter *Einstellungen* und solange Loxone das retained MQTT-Thema `haus/ansage/ruhe` auf 1 setzt (das gilt immer). Die Testansage im Reiter *Test* spricht immer.
* **Berichtigt:** Der Leser der Haus-Themen hat jetzt auch beim Lesen eines Pakets eine feste Frist.


## Neu in 1.6.34

Pflegefassung der Nachtwelle (29.10.2026), ohne neue Funktion und ohne Änderung an Rechnung, MQTT-Werten oder Ansagen:

* **Befehlsbrücke 1.0.2** (gemeinsame Stammfassung): Die Vorlage „Abfahrts-Assistent MQTT-Befehle“
  (`VQ_abfahrtsassistent_mqtt.xml`, Reiter Einbindung in Loxone) kommt jetzt mit Windows-Zeilenenden (CRLF) wie die
  Ausfuhren der Loxone Config. Titel, Adresse und Befehle sind unverändert, ein Neuimport ist nicht nötig.
* **Selbstprüfung „MQTT-Gateway V2: Datenpunkte angehakt?“** (Reiter Test): Läuft das Gateway in Fassung 2, sieht das
  Plugin in `config/system/subscriptions.json` nach, ob alle Datenpunkte der Hakenliste (Reiter Einbindung in Loxone,
  Schritt 2) angehakt sind und `status/ok` „Noncached“ trägt; was fehlt, steht mit Namen da. Unter Fassung 1 trifft
  die Zeile nicht zu.
* Die Sprachausgabe trug schon die Stammfassung 1.2.0 (seit 1.6.33, mehrere Lautsprecher gleichzeitig) – unverändert.
* **Sprachmodul 1.2.1** (gemeinsame Stammfassung, Welle Mehrfach-Ziele): Eine Frist, die ein Plugin für seine Ansagen
  setzt, gilt jetzt in jedem Sprechweg; dieses Plugin setzt keine, seine Ansagen bleiben, wie sie sind. Die Tabelle der
  weiteren Ausgabeziele (seit 1.6.33) ist unverändert. Abfahrts-Assistent 1.6.34, Abfuhrkalender 1.4.27 und Ferien und
  Feiertage 1.2.29 laden einander in denselben Prozess (Ferien-Bibliothek) und gehen deshalb zusammen auf 1.2.1 –
  bitte alle drei einspielen.

## Neu in 1.6.33

* **Mehrere Lautsprecher gleichzeitig (Sprachmodul 1.2.0):** Unter der Ausgabeart (jetzt „Ziel 1“) nimmt die Tabelle
  *Weitere Ausgabeziele (gleichzeitig)* bis zu fünf weitere Ziele auf – etwa Google-Lautsprecher (Chromecast 4 Lox NG)
  in einem Raum und Amazon Echo (Alexa-NG) in einem anderen neben dem Loxone Music Server. Die Ansage geht an alle
  eingeschalteten Ziele zugleich (eine Ansage dauert so lange wie das langsamste Ziel, höchstens 10 s, mit Sonos 30 s);
  scheitert eines, sprechen die anderen. Protokoll und Reiter Test nennen jedes Ziel, im Reiter Test gibt es je Ziel
  eine Testansage. Die bestehende Einstellung ist unverändert Ziel 1; ohne weitere Ziele verhält sich alles wie in
  1.6.32. Antwort an Loxone, MQTT-Themen und Brückenbefehl `ansage` bleiben, wie sie sind.
* **Vor einem Zurückgehen** auf 1.6.32 oder älter die weiteren Ziele entfernen: ältere Fassungen kennen die Liste nicht
  und fielen beim Laden auf die Werkseinstellung der Sprachausgabe zurück.

## Neu in 1.6.32

* **Haus-Themen zuverlässig gelesen:** Am Gerät kam `haus/abfuhr/zaehler` fest in Sekunde 2–3 jeder Minute, die
  kurze Lesesitzung des Minutenlaufs (etwa Sekunde 3 bis 35) sah ihn deshalb fast nie – nach zwei Minuten galt der
  Abfuhrkalender als „schweigt“, und der Satz am Abholtag fehlte. Jetzt startet der Minutenlauf höchstens einen
  abgekoppelten Leser (eigene Sperre, bis 65 s am Broker, bis jeder Zähler einmal live kam) und wartet nie auf ihn.
  Gilt für `haus/abfuhr` und `haus/anwesenheit`; die Frist von 120 s bleibt. Der Reiter Test zeigt die letzte Lesung.

## Neu in 1.6.31

**Hausform der Pflegewelle 22 und Haus-Themen – nichts ändert sich ohne eigenes Zutun.** Bestehende Anlagen laufen
nach dem Update unverändert weiter; alle neuen Haken stehen ab Werk aus, der HTTP-Weg bleibt bei bestehenden Anlagen an.

* **Haus-Themen (Regeln Nr. 15, ab Werk aus):** „Nur ansagen, wenn jemand zu Hause ist“ (Quelle
  `haus/anwesenheit/jemand`, BLE-Scanner NG) sperrt die Ansage, nie die Push-Nachricht; „Am Abholtag den Satz des
  Abfuhrkalenders anhängen“ (Quelle `haus/abfuhr/*`, Abfuhrkalender ab 1.4.26, Platzhalter `{abfuhr}`); Anbieter
  `haus/abfahrt/in_min` + `haus/abfahrt/zaehler` (Minuten bis zur Abfahrt, ohne Termintitel). Schweigt eine Quelle
  länger als 120 s, gilt das bisherige Verhalten; der Reiter Test sagt es. Gelesen und gesendet wird im Minutentakt
  mit einer kurzen Sitzung am Broker, ohne Dauerdienst.
* **HTTP-Weg hinter einem Haken:** `termin.php` und `termin_say.php` antworten nur mit „HTTP-Weg für Loxone annehmen“
  (Reiter Einbindung, „Bestehende Anlagen“) – nach dem Update an, bei einer Neuinstallation aus (403 `ERR=ENDPUNKT_AUS`).
* **Sprachmodul 1.1.4 und Befehlsbrücke 1.0.1:** Sonos4Lox und SonoX wählbar (ungemessen; SonoX schickt den
  Ansagetext an Google); Brücke prüft die LoxBerry-Wurzel.
* **Gateway V2:** `status/ok` mit „Noncached“ in der Hakenliste; der Vollversand wirkt unter V2 nur für geänderte Werte.
* **Berichtigt:** `cron.err` wird über 256 kB gekappt und der Dienst läuft auch, wenn sich die Datei nicht anlegen
  lässt; Zurückspielen einer Sicherung schaltet die Befehlsbrücke sofort; die Sicherung trägt `Cache-Control: no-store`;
  während eines Updates rechnet der Minutenlauf nicht; „Koordinaten verwerfen“ ist orange; englische Hilfe zu den
  Abfragegrenzen; Hilfelink auf die eigene Wiki-Seite; mosquitto-clients in `dpkg/apt`.

## Neu in 1.6.30

**Werte und Befehle über MQTT – der Weg des Musterprojekts.** Bestehende Anlagen mit dem HTTP-Weg (Importdatei,
Ausgang mit Merkwort) laufen unverändert weiter; nichts muss neu importiert werden. Wer auf MQTT umstellt, legt die
Virtuellen Eingänge nach der Namenstabelle an und übernimmt die Seite neu aus dem Musterprojekt.

* **Ansage über MQTT:** neuer Haken „Befehle über MQTT annehmen“ im Reiter MQTT (ab Werk aus). Loxone schickt
  `publish abfahrt/befehl/ansage 1` an den UDP-Eingang des MQTT-Gateways; die gemeinsame Befehlsbrücke
  (`bin/befehlsbruecke.php`) nimmt den Befehl an, prüft ihn (nur „1“, höchstens einmal je Minute, nie
  zurückbehalten) und ruft dieselbe Funktion wie `termin_say.php` – Sperrzeiten, Haken und Termin werden wie
  bisher geprüft. Quittung unter `abfahrt/befehl/ansage/quittung`, Lebenszeichen der Brücke
  `abfahrt/status/befehle`. Über MQTT gibt es weder `force` noch einen eigenen Text. Der HTTP-Endpunkt antwortet
  unverändert.
* **Reiter „Einbindung in Loxone“ neu gegliedert:** MQTT einschalten – Gateway (V2: Hakenliste mit zehn
  Datenpunkten) – Virtuelle Eingänge nach der **Namenstabelle** mit Kopierknopf (keine Importdatei für Werte) –
  Ausfallerkennung über `abfahrt_status_zaehler` – Befehl mit neuer „Vorlage: MQTT-Befehle“ – Baustein-Liste –
  Gegenprobe. Der Weg über HTTP steht zugeklappt unter „Bestehende Anlagen“.
* **Baustein-Liste der Seite „Abfahrtsassistent“ auf MQTT umgestellt (44 statt 39 Zeilen)**, wortgleich mit dem
  Musterprojekt: zehn Virtuelle Eingänge `abfahrt_…`; Ausfallerkennung über das Lebenszeichen (#28 „Lebenszeichen
  fehlt“, Tmc 900 s; #15 „Daten veraltet“ an `abfahrt_status_ok`) statt über das Alter; Befehl
  „Abfahrts-Assistent: Ansage jetzt sprechen“ am Ausgang „LoxBerry MQTT-Gateway“; neu Taste und Benachrichtigung
  für einen Test-Push (#40, #41) und ein Startfenster von 5 Minuten nach einem Neustart des Miniservers (#42–#44),
  in dem die Push-Nachricht zurückgehalten und danach gesendet wird, wenn die Abfahrt noch fällig ist.
* **Textberichtigungen:** Loxone legt die Eingänge für Gateway-Werte nicht selbst an – man legt sie an (Schritt 3).
  Die Formel „Loxone-Zeit + 1230768000 − status_ts“ ist gestrichen (die Zeit des Miniservers ist Ortszeit, das
  Alter wäre um eine bis zwei Stunden falsch); den Ausfall erkennt eine Analogwertvalidierung an
  `abfahrt_status_zaehler`.
* **Aktualisierung und Deinstallation:** die Befehlsbrücke wird vor dem Update angehalten und danach wieder
  gestartet (nur mit Haken); die Deinstallation hält sie an und entfernt ihre Zugangsdaten. Ein fremdes Plugin,
  dessen Name mit „abfahrtsassistent“ beginnt, löst die Deinstallation dieses Plugins nicht mehr aus.
* Werte, Themen, HTTP-Zeile und Vorlagen des HTTP-Wegs unverändert. Neu im Reiter Test: die Selbstprüfung
  „Passt die Namenstabelle zum Sendecode?“ und die Zeile „Befehlsbrücke“.

## Neu in 1.6.29

* **Einbindung in Loxone: Eingang En der Analogwertvalidierung nicht negieren (Hinweis und Bild);** ohne diese Korrektur löste die Ausfallmeldung nie aus. Config legt den Eingang En negiert an – die Konstante 1 kam dann als 0 an, und „Abruf steht“ (#28) prüfte die Zeit Tmc nicht. Wer die Seite schon gebaut hat: Haken bei ‚En‘ entfernen (Eigenschaftsfenster, Parameter). Das Bild zeigt den Eingang jetzt ohne Negation. Plugin-Verhalten unverändert.

## Neu in 1.6.28

Textberichtigungen im Reiter „Einbindung in Loxone“ und in der Hilfe. Plugin-Verhalten, Bild und Vorlagen
unverändert – kein neuer Import nötig.

* **Komplette Baustein-Liste, Textberichtigungen der Einbindungstabelle:** die entfallenen Zeilen #14, #19 und #20
  heißen wie im Musterprojekt nur noch „(entfällt)“ mit „nicht mehr nötig – OK geht direkt an #17“ (AUDIO an
  #21, PUSH an #22). Bisher stand dort „(entfällt, Entscheidung 4)“ und „Baustein löschen“ – Begriffe aus dem
  Umbau des Musterprojekts, die ein neuer Anwender nicht einordnen kann.
* **Logik auf der Programmierseite:** der Text nennt jetzt wie die Liste die Anwesenheit (#36, UND #37) und die
  Bestätigung nach 5 s (#38); ist niemand zu Hause, kommen weder Ansage noch Push.
* **Gegenprobe:** beschreibt beide Wege – Importdatei (HTTP: `ABFAHRT_ALTER`, `ABFAHRT_ABFAHRT_IN`) und MQTT;
  bisher nur die MQTT-Eingänge.
* **Hilfe und Reiter MQTT:** der Virtuelle HTTP-Eingang der Importdatei fragt alle 60 s ab (Abfragezeit), nicht „alle
  5 min“; ebenso im Text „MQTT ist der bevorzugte Weg“.
* Gerendert unter PHP 7.4, 8.4 und 8.5, nicht am Gerät angesehen.

## Neu in 1.6.27

Vollausstattung aus dem [LoxBerry-Plugins Musterprojekt](https://github.com/timanders22/LoxBerry-Plugins-Musterprojekt) mit einem Bild und
Schritt-für-Schritt-Anleitung.

* **Reiter Einbindung in Loxone, „Komplette Baustein-Liste“:** die Seite „Abfahrtsassistent“ aus dem
  Musterprojekt mit 39 Nummern statt 23 – neu Fahrzeit und Ankunft (`ABFAHRT_FAHRT` mit Statistik,
  `ABFAHRT_ANKUNFT`), die Vorwarnung als Schieberegler in der App, Ansage und Push nur, wenn jemand zu
  Hause ist und die Meldung 5 s ansteht, die Störungsmeldung „Abfahrtsassistent gestört“ (Abruf steht,
  Plugin rechnet nicht, Fehlergrund), Verspätung und Ankunftszeit als Formeln, der Status
  „Abfahrts-Assistent“ mit 14 Zeilen und der Status „Abfahrt Meldewege“. Darüber der Kasten „So
  übernehmen Sie diese Seite“, darunter Hinweise, die Erläuterungen „Zu #…“ und das neue Bild der Seite.
* **Drei Schwellwertschalter entfallen** (#14 „Daten gültig“, #19 „Ansage erlaubt“, #20 „Push erlaubt“):
  hinter einem abgefragten digitalen Eingang gibt ein Schwellwertschalter bei jeder Abfrage einen kurzen
  Impuls – nach der alten Liste drohte, sobald die Abfahrt fällig war, alle 60 s eine Push-Nachricht.
  `ABFAHRT_OK`, `ABFAHRT_AUDIO` und `ABFAHRT_PUSH` gehen jetzt direkt an die UND, davor sitzt „Abfahrt
  bestätigt“ (#38, 5 s). Wer die alte Liste nachgebaut hat, baut die drei Schwellwertschalter ab.
* **Namen der Eingänge:** die Liste nennt die Befehle der Importdatei (`ABFAHRT_OK` …) wie das Bild; der
  Name des MQTT-Eingangs (`abfahrt_OK` …) steht daneben in der Spalte Parameter. Die Seite ist für den
  HTTP-Weg gebaut – über MQTT gibt es kein Alter.
* **Vorlagen unverändert:** Importdatei und Steuerbefehle bleiben, wie sie sind – kein neuer Import nötig.
  Neu im eigenen Projekt sind nur Bausteine, darunter von Hand der Virtuelle Eingang „Abfahrt Vorwarnung
  (min)“ und die Benachrichtigung „Abfahrtsassistent gestört“ (Kasten, Schritte 4 und 5).
* **Textberichtigungen:** die Liste verweist für die Adresse des Ausgangsbefehls nicht mehr auf einen
  „Schritt 3“, den es im Reiter nicht gab; „Optional: Statusbaustein für die App“ und die Liste beschreiben
  denselben Status (#23, bisher zwei verschiedene Belegungen); der Absatz „Systemstart-Impuls →
  Ausschaltverzögerung 300 s vor die ODER-Zusammenführung“ ist gestrichen (die Liste hat kein solches ODER,
  und auf dem HTTP-Weg steht bis zur ersten Abfrage der Fehlwert 9999, danach kommt eine neue Flanke); die
  Erläuterung zu den unterschiedlichen Schwellen nennt die Nummern der verbliebenen Schwellwertschalter.
* Plugin-Verhalten unverändert. Gerendert unter PHP 7.4, 8.4 und 8.5, nicht am Gerät angesehen.

## Neu in 1.6.26

Reiter „Einbindung in Loxone“ zeigt ein Bild der Bausteine aus dem gemeinsamen Musterprojekt und
verlinkt die Projektdatei.

* Unter der Baustein-Liste steht das Bild der Seite „Abfahrtsassistent“ aus dem
  [LoxBerry-Plugins Musterprojekt](https://github.com/timanders22/LoxBerry-Plugins-Musterprojekt); das Bild liegt im Plugin,
  nachgeladen wird nichts. Config kürzt lange Bausteinnamen, die vollen Namen stehen in der Tabelle.
* Baustein-Liste unverändert.
* Gerendert unter PHP 7.4, 8.4 und 8.5, nicht am Gerät angesehen.

## Neu in 1.6.25

Gemeinsame Sprachausgabe 1.1.2.

* **Sprachausgabe 1.1.2:** gemeinsames Modul und Abschnitt [ANSAGE] mit 157 Sätzen. Das Modul weiß
  jetzt, dass hier ab Werk der Loxone Music Server eingestellt ist: Die Auswahl nennt ihn
  „(ab Werk)“, „aus“ heißt schlicht „aus“, und der Hinweis darunter kommt aus dem Modul (gleicher
  Inhalt wie der bisherige eigene Satz, der gestrichen ist). Dazu aus dem Modul: eigene Sätze zu
  einem unbekannten Eintrag im Block der Sprachausgabe, Zeichenzahl bei kaputtem UTF-8 in Zeichen,
  die Meldung „Port abgewiesen“ nennt das Feld nicht mehr doppelt.
* Abfahrts-Assistent, Abfuhrkalender und Ferien und Feiertage teilen sich das Modul in einem Aufruf
  (Sondertage über das Ferien-Plugin); alle drei kommen mit 1.1.2.
* Baustein-Liste unverändert – bis auf die Bedienung in der App (#10) und den MQTT-Weg von #15
  (Lebenszeichen, siehe Erläuterung) ist sie schon in der Schreibweise des Leitungswerkzeugs.
* Gerendert unter PHP 7.4, 8.4 und 8.5, nicht am Gerät angesehen.

## Neu in 1.6.24

Kopf wie alle Hausplugins: Statusübersicht über den Reitern, Zusammenfassung oben im ersten Reiter.

* **Statusübersicht über den Reitern:** wann der Hintergrunddienst zuletzt gerechnet hat, das Ergebnis der
  letzten Berechnung, „Abfahrt in“ und die Zahl der eingetragenen Kalender – aus dem Zwischenstand, den die
  Seite schon liest, ohne Anfrage an Kalender oder Kartendienst.
* **Zusammenfassung** des Plugins in einem grünen Kasten oben im Reiter Einstellungen.
* Nur Oberfläche; gerendert unter PHP 7.4, 8.4 und 8.5, nicht am Gerät angesehen.

## Neu in 1.6.23

Sprachausgabe in Hausform über die gemeinsame Sprachausgabe 1.1.1 (Entscheidung 40, Stufe 2).
Gemessen unter PHP 7.4 und 8.5 gegen Attrappen (Music Server, Alexa-NG, Chromecast); nicht am Gerät, nicht an
einem echten Lautsprecher.

* **Einstellungen, Abschnitt „Sprachausgabe“:** das Formular der gemeinsamen Sprachausgabe (wie Intercom und
  Raumklima); die Suche nach MusicServer4Home steht darunter. Neu in der Auswahl ist „aus“. Ab Werk bleibt es
  beim Loxone Music Server ohne Adresse; gespeicherte Einstellungen bleiben, wie sie sind.
* `termin_say.php` spricht über die gemeinsame Sprachausgabe; Sperrzeiten, `force=1`, eigener Text und die
  Antwort an Loxone (`OK: TEXTLAENGE=…` bzw. `FEHLER …`) bleiben. Der Music Server bekommt jetzt 10 s statt 8 s.
  Mit `debug=1` nennt eine gescheiterte Ansage weiterhin nur Schema, Rechner und Port, nie den Text.
* Strenger beim Speichern: Lautstärke für Alexa-NG und Google 1 bis 100 (0 war stumm und galt trotzdem als
  gesendet), Zonen je wahlweise mit `~Lautstärke` 1 bis 100. Ein gespeicherter Wert, der das verletzt, wird beim
  nächsten Speichern beanstandet (dann wird nichts gespeichert); geladen wird er weiter.
* **Testansage als Knopf im Reiter Test** (ein fester Satz mit den gespeicherten Einstellungen, für jede
  Ausgabeart; Neuladen spricht nicht erneut). Der bisherige Verweis „Ansage jetzt auslösen“ mit dem Merkwort
  entfällt dort; `termin_say.php` selbst bleibt für Loxone.
* Reiter Test: eine Zeile „Ist die Audioausgabe eingerichtet?“ für alle Ausgabearten, mit der letzten Ansage.
  Alexa-NG und Chromecast werden mit `selftest=1` gefragt (dort wird nichts gesprochen).
* Protokoll: eine Zeile je Ansage, „Ansage: art=… stand=… zeichen=… http=…“ – nie Text oder Token.

**In Loxone:** nichts zu tun.

## Neu in 1.6.22

Fehlerbehebungen aus der Prüfung vom 02.10.2026. Gemessen an Attrappen unter PHP 8.3 (Kalender gegen
`python-dateutil`, Endpunkte gegen eine lokale Gegenstelle, Dienst und Deinstallation in einem nachgebauten
LoxBerry-Baum); nicht am Gerät, nicht unter PHP 7.4.

* **Sperrzeiten:** Eine ganztägige Sperre (gleiche Anfangs- und Endzeit) sperrte auch den ganzen Folgetag. Und an einem
  Sondertag mit eingeschalteter Zeile ersetzte diese die Nachtsperre des Vortags – um 01:50 wurde dann angesagt.
* **Neuer Code `FEHLER=9`:** kein frischer Stand. Der Dienst hat noch nicht gerechnet, rechnet nicht mehr (Stand älter als
  das Dreifache des Takts, oder die Uhr ist zurückgesprungen) oder konnte den Stand nicht ablegen; `OK` ist dann 0. Bis 1.6.21
  stand dort `OK=0;FEHLER=0`. **In Loxone:** die 9 am Statusbaustein belegen.
* **Countdown:** `ABFAHRT_IN` übersprang in der letzten Stunde regelmäßig eine Minute (fällig wurde nach Sekunden statt
  nach Cron-Minuten gerechnet). Der Minutentakt setzt jetzt schon ab 65 Minuten ein.
* **Fahrzeit:** Die Gnadenfrist bei einem Ausfall des Kartendienstes griff bei Terminen mehr als drei Stunden entfernt nie
  (sofort `FEHLER=6` statt `FEHLER=7`). Die TomTom-Geokodierung war fest auf DE, AT und CH beschränkt; jetzt gilt sie
  weltweit, mit der Abfahrtsadresse als Bezugspunkt (bei HERE ebenso). Die Koordinaten werden dadurch einmal neu bestimmt.
* **Serientermine:** BYDAY zusammen mit BYMONTHDAY (z. B. „Freitag, der 13.“) ergab jeden Freitag; BYMONTH und BYMONTHDAY
  wirkten bei täglichen und wöchentlichen Serien nicht; WKST wurde übergangen. Neu: RDATE. Eine Serie mit einem nicht
  unterstützten Regelteil (BYWEEKNO, BYYEARDAY, stündlich …) entfällt jetzt mit einer Zeile in der Diagnose, statt falsche
  Termine zu liefern. Dazu: `BEGIN:VEVENT` in Kleinschreibung, maskierte Backslashes im Text, nach vorn verschobene
  Serienteile (RANGE=THISANDFUTURE) am Fensterrand.
* **Kalenderabruf:** Ein Kalender, dessen Abruf scheiterte, wird fünf Minuten nicht neu gefragt (es gilt die Kopie), und je
  Lauf stehen höchstens 30 s Abrufzeit zur Verfügung. Bisher konnten zehn tote Kalender einen Lauf über eine Minute ziehen.
* **Zeitzone:** kommt aus den LoxBerry-Einstellungen bzw. vom System statt fest `Europe/Berlin`.
* **Sprachausgabe:** Die Heimnetz-Prüfung von IP und Adressvorlage ließ sich umgehen (Zugangsdaten vor dem Rechner, IP als
  eine Zahl, führende Nullen) – der Termintitel konnte so an einen fremden Rechner gehen. Geprüft wird jetzt auch die fertige
  Adresse unmittelbar vor dem Senden. Zonen nur noch als `2,4,6` bzw. `2~30,4`, ohne Steuerzeichen. Eine abgewiesene
  Einstellung meldet `termin_say.php` als solche.
* **`termin_say.php`:** Transportfehler heißen wieder, was sie sind (z. B. „Netzfehler 52: Empty reply from server“ statt
  „kein curl vorhanden“). Ein leerer Ansagetext wird nicht mehr gesendet (`SKIP: leerer Ansagetext`). Im Google-Modus
  beginnt die Antwort jetzt ebenfalls mit `OK: TEXTLAENGE=…`. `debug=1` nennt nur noch Schema, Rechner und Port.
* **Protokoll:** Der Termintitel steht nicht mehr darin (Zeilen „Ergebnis:“ und „Dienst:“).
* **Oberfläche:** Das Formularmerkmal hing am Merkwort, das im Loxone-Projekt und in jeder Sicherung steht – eine fremde Seite
  konnte so beim angemeldeten Bediener speichern. Jetzt gilt ein eigenes Zufallsgeheimnis (`data/plugins/<ordner>/formgeheimnis`,
  nicht in Sicherungen), dazu wird Origin/Referer geprüft. Weiter: Uhrzeiten wie „8:00“ blockierten jedes Speichern (jetzt
  „08:00“); beanstandete Felder in ausgeblendeten Zeilen werden gezeigt; neu eingetippte Geheimwerte werden nach einer
  Beanstandung zum erneuten Eintragen markiert; Kalenderdiagnose mit Grund; Sicherungen mit UTF-8-BOM werden angenommen,
  zu große Dateien klar gemeldet; das Zurückspielen räumt ein altes MQTT-Präfix.
* **Konfiguration:** Eine gültige, aber nicht lesbare `abfahrt.json` (etwa nach einem Aufruf als root) wurde als „kaputt“
  beiseitegelegt, und die Oberfläche würfelte ein neues Merkwort. Jetzt bleibt alles stehen, die Meldung nennt Eigentümer und
  Rechte, und der Dienst rechnet nicht. Abhilfe: `chown loxberry:loxberry` und `chmod 600`.
* **MQTT:** Ein Präfix mit `/` am Rand oder `//` wird abgewiesen bzw. beim Lesen geglättet (das Abo passte sonst nicht).
  Ein im Broker stehender Altwert wird höchstens dreimal am Tag geräumt.
* **Dienst und Deinstallation:** `/tmp/<ordner>` ist nur noch für den Eigentümer lesbar (Ersatz `data/plugins/<ordner>/tmp`,
  falls der Ordner fremd oder ein Verweis ist). `termin.php?debug=1` nimmt die Sperre des Dienstes. Unbekannte Aufrufe des
  Dienstes enden mit Rückgabe 2. Die Deinstallation wartet bis zu 90 s auf einen laufenden Lauf.
* Die gemeinsame `sprachausgabe.php` steht auf Fassung 1.0.3.

## Neu in 1.6.21

Gemeinsame Sprachausgabe, Ansagetext nicht mehr im Protokoll (Entscheidung 40, Stufe 1).
Gemessen am Windows-Prüfstand gegen Attrappen (Alexa-NG, Chromecast 4 Lox NG, Music Server),
PHP 7.4 und 8.5; nicht am Gerät, nicht an einem echten Lautsprecher.

* **Der Ansagetext steht nicht mehr im Protokoll und nicht mehr in der Antwort von `termin_say.php`**, sondern nur seine
  Länge: Protokoll „Ansage gesprochen (19 Zeichen)“ bzw. „Ansage gesprochen (Alexa-NG, 19 Zeichen)“, Antwort
  `OK: TEXTLAENGE=19` statt `OK: <Text>`. Fehlerzeilen bleiben, wie sie waren. Ausnahme: Ausgabeart Original-Audioserver –
  dort ist der Text die Antwort für Loxone Config und steht weiter als `TEXT=…` da.
* Die Sprachausgabe läuft jetzt über die gemeinsame Sprachausgabe der Plugins dieses Hauses (Datei `sprachausgabe.php`,
  dieselbe in allen Plugins mit Ansage). Einstellungen, Felder, Testansage, Reiter Test, Sicherungen und Verhalten bleiben
  gleich.
* Der Abruf beim Music Server und bei einer eigenen Adressvorlage folgt keiner Weiterleitung mehr und gilt nur bei
  HTTP 2xx als gesendet.

**In Loxone:** Wer aus der Antwort den Ansagetext gelesen hat, bekommt jetzt `TEXTLAENGE=` (außer beim Original-Audioserver).

## Neu in 1.6.20

Ansage-3: Ausgabe über Google-Lautsprecher. Gemessen an Attrappen unter PHP 7.4 und 8.5 sowie gegen den echten Sprech-Endpunkt von Chromecast 4 Lox NG 1.3.15 (Dienst-Attrappe); die Ausgabe über Alexa NG misst vorher = nachher gleich. Nicht am Gerät, nicht an echten Lautsprechern.

* **Neue Ausgabeart „Google-Lautsprecher (Chromecast 4 Lox NG)“** für Ansagen über Google- und Chromecast-Lautsprecher, ab Werk nicht gewählt. Voraussetzung ist das Plugin Chromecast 4 Lox NG ab Fassung 1.3.15 auf demselben LoxBerry; dort im Reiter Einstellungen, Abschnitt „Sprachausgabe für andere Plugins“, die Sprachausgabe einschalten und ein Sprechtoken festlegen.
* Eingetragen werden Lautsprecher (leer = Standardgerät von Chromecast 4 Lox NG; Name, MQTT-Thema, Kommaliste, `gruppe:Name` oder `alle`), Lautstärke (leer = Ansagelautstärke dort) und ein **eigenes Sprechtoken** – getrennt vom Token für Alexa-NG.
* Aufruf per POST an `http://127.0.0.1:<Port des Webservers>/plugins/chromecast-4lox-ng/index.php`, dieselbe Schnittstelle wie bei Alexa-NG. Als gesendet gilt nur `HTTP 200` mit `SPRECHEN;OK=1` (der Dienst dort hat die Ansage eingereiht; derselbe Text binnen 30 s wird nicht wiederholt).
* Das Sprechtoken wird wie ein Kennwort behandelt: nie angezeigt, nicht in „Einstellungen sichern“, nie in einer Adresse oder im Protokoll; leer lassen behält es, ein Haken löscht es; eine Sicherungsdatei mit Token wird abgewiesen. Vom Ansagetext nennen Protokoll und Antwort nur die Zeichenzahl.
* Fällt das Plugin aus (keine Antwort nach 10 s, 404 ohne `GRUND` = nicht installiert oder älter als 1.3.15, 403, 409, 429, 503), entfällt die Ansage – ohne Wechsel auf einen anderen Lautsprecher und ohne Wiederholung. Protokoll, Antwort von `termin_say.php` und eine eigene Zeile im Reiter Test nennen HTTP-Code und `GRUND` samt Erklärung.
* Neuer Knopf **„Testansage über Google-Lautsprecher“** im Reiter Test: spricht einen festen Satz und zeigt die Antwortzeile; ein Neuladen der Seite löst nichts erneut aus.
* Intern: Aufruf, Bewertung, letzte Ansage und Prüfzeile teilen sich Alexa-NG und Google (Adresse als Parameter); die Ausgabe über Alexa-NG ist unverändert.

## Neu in 1.6.19

Ansage-2 aus der Verbesserungsliste (`Pruefung-Durchgang-2026-09-29/VERBESSERUNGEN_OFFEN.md`).
Gemessen an Attrappen unter PHP 7.4, 8.3 und 8.5; nicht am Gerät.

* **Neue Ausgabeart „Alexa-NG“** für Ansagen über Amazon-Echo-Geräte, ab Werk
  nicht gewählt. Voraussetzung ist das Plugin
  [Alexa-NG](https://github.com/timanders22/LoxBerry-Plugin-Alexa-NG). Eingetragen
  werden Gerät (leer = Standardgerät), Lautstärke (leer = bleibt) und das
  Sprechtoken. Bisher ging das nur über eine eigene URL-Vorlage mit dem Token in
  der Adresse; das bleibt möglich.
* Das Sprechtoken wird wie ein Kennwort behandelt: nie angezeigt, nie in Adresse
  oder Protokoll, nicht in „Einstellungen sichern“. Eine Sicherung mit Token wird
  beim Zurückspielen abgewiesen.
* Bei einem Ausfall (keine Antwort nach 10 s, Alexa-NG nicht installiert, 403, 503,
  `OK=0`) entfällt die Ansage; Protokoll, Antwort und Reiter Test nennen HTTP-Code
  und Grund. Der Reiter Test hat eine eigene Zeile für Alexa-NG.
* Ungültige Eingaben (Token zu kurz, Lautstärke außerhalb 0–100, Alexa-NG ohne
  Token) werden beanstandet; es wird dann nichts gespeichert.

## Neu in 1.6.18

Verbesserungen aus dem Durchgang vom 30.09.2026 (Verbesserungsliste
`Pruefung-Durchgang-2026-09-29/VERBESSERUNGEN_OFFEN.md`). Gemessen an Attrappen
für die Kartendienste unter PHP 7.4, 8.3 und 8.5; nicht am Gerät.

* **Gründe und Diagnose in der Sprache des LoxBerry:** die Gründe bei
  `FEHLER=6` (Geokodierung, Routing, mit Kennung wie `HTTP_ZEIT`), die Zeilen
  von `?debug=1` und das Protokoll des Dienstes. Der Minutentakt liest die
  Sprache aus den LoxBerry-Einstellungen; bis 1.6.17 war er fest deutsch. Der
  Reiter Test zeigt den Grund in der Sprache der Oberfläche.
* Umlaute statt Umschrift: wer im Protokoll nach „fuer“ oder „ - “ sucht, findet
  jetzt „für“ bzw. „ – “. FEHLER-, OK- und Fahrzeitwerte sind unverändert.
* **Nach einer Beanstandung wird nichts gespeichert** – auch die übrigen Felder
  nicht, und mitgedrückte Knöpfe („Neu einlesen“, „Audio-Server suchen“) laufen
  nicht. Bis 1.6.17 wurde der Rest gespeichert; ein halb richtiges MQTT-Formular
  schaltete dabei MQTT ab. Die eingetippten Werte stehen wieder im Formular, das
  beanstandete Feld ist rot umrandet; Schlüssel und Kalenderadressen kommen nie
  zurück.
* „Einstellungen sichern“ warnt gelb, wenn das Zurückspielen die Datei abweisen
  würde; die Datei kommt trotzdem und trägt dann `_warnung` mit den Namen.

## Neu in 1.6.17

Sammelnachzug vom 30.09.2026, sonst keine Änderung: `curl_close()` wird nur
noch unter PHP 7 aufgerufen. Ab PHP 8.0 wirkt der Aufruf nicht mehr, und
PHP 8.5 meldet ihn zur Laufzeit als veraltet. Bei eingeschalteter
Fehleranzeige konnte diese Meldung vor einer Antwort an Loxone landen. Am
LoxBerry mit PHP 7.4 ändert sich nichts.

## Neu in 1.6.16

Die Durchsicht vom 29.09.2026 hatte vier Prüfer (Code, Oberfläche, Installer, MQTT). Jeder Punkt ist gemessen. Zu
jedem gibt es eine Gegenprobe, die an 1.6.15 rot und an 1.6.16 grün ist. Gemessen wurde mit Attrappen für Kalender,
Routendienst und Broker, ohne Netz.

**Geheimnisse bleiben aus der Seite.** Der Schlüssel des Kartendienstes und die privaten Kalenderadressen standen im
Klartext im Seitenquelltext. Jetzt zeigt die Seite nur „hinterlegt“ bzw. eine gekürzte Adresse:
- Ein leeres Feld heißt „behalten“.
- Gelöscht wird über einen Haken.

**Termine.**
- Serien mit Beginn in UTC (`…Z`) lagen nach jeder Zeitumstellung eine Stunde falsch, und gestrichene Einzeltermine
  kamen trotzdem. Das ist behoben.
- Ein Termin verschwand, wenn in der Datei eine Zeitzonen-Angabe hinter ihm stand. Er wird jetzt gefunden.
- Ein Titel in einem anderen Zeichensatz ließ HTTP und Ansage beim alten Termin stehen, während MQTT den neuen
  meldete. Jetzt zeigen alle drei denselben Termin.
- An den Tagen der Zeitumstellung lag ANKUNFT eine Stunde daneben.

**Ausfall wird erkannt.** Der Endpunkt meldet `OK=0`, sobald der Stand älter ist als der dreifache geltende Takt,
also 900 s, in der letzten Stunde vor der Abfahrt 180 s. Die Ansage schweigt dann.

**Loxone.**
- Die Vorlage zeigte bei einer zweiten Installation auf die erste. Das ist behoben.
- Neu: eine Vorlage für den virtuellen Ausgang der Ansage.

**MQTT.**
- AUDIO und PUSH folgen der Sperrzeit binnen einer Minute; bisher dauerte es bis zu fünf Minuten.
- Nach einem Wechsel des Themenpräfixes geht sofort der volle Satz hinaus.
- `mqtt_subscriptions.cfg` kommt mit, und das MQTT-Gateway liest sie.
- Das Lebenszeichen geht ein paar Sekunden nach der Cron-Spitze hinaus, wenn weniger Plugins gleichzeitig senden.
- Die Prüfzeile „Lebenszeichen“ zeigt nur noch einen Haken, wenn wirklich gesendet wurde.

**Oberfläche.**
- „Audio-Server suchen“ verwirft keine ungespeicherten Eingaben mehr.
- „Ist die Konfiguration heil?“ nennt den Zustand vor der Selbstheilung.
- Begründungen erscheinen in beiden Sprachen.
- Neue Prüfzeilen für Formularmerkmal und Reiterleiste.

**Installation.**
- Neu ist `preinstall.sh`. Es legt bei einer Neuinstallation die Einstellungen einer früheren Installation als `.alt`
  beiseite, noch bevor der erste Minutentakt sie einspielen kann. Bisher kamen altes Token, Kartendienst-Schlüssel und
  Kalender zurück.
- Ein Update spielt keine Sicherung aus einem früheren Vorgang mehr ein.
- Ein Update überschreibt keine geheilte Konfiguration mehr mit einer kaputten Sicherung.
- Die Deinstallation lässt keine Reste mehr liegen.

## Neu in 1.6.15

- **Bereit für PHP 8.5.** Der Abrufweg ohne php-curl liest die Kopfzeilen
  einer Antwort jetzt aus dem Datenstrom (`fopen` und
  `stream_get_meta_data`). PHP 8.5 meldete für 1.6.14 schon beim Laden der
  Bibliothek eine Missbilligung, weil der alte Rückfallweg im Code stand.
  Statuscode und Fehlergrund sind unter PHP 7.4, 8.4 und 8.5 dieselben wie
  vorher; einzige Ausnahme ohne php-curl unter PHP vor 8.4: eine Weiterleitung
  auf ein Ziel, das nicht antwortet, heißt jetzt „Abruf gescheitert“ statt
  „Weiterleitung, der nicht gefolgt wurde“.
- **Die Deinstallation hängt nicht mehr am Leeren der MQTT-Themen.** Antwortet
  dieser Schritt nach 120 Sekunden nicht auf die Aufforderung zu enden, wird er
  nach weiteren 5 Sekunden hart beendet, und die Ausgabe des Installers sagt
  es. Bisher konnte die Deinstallation dort beliebig lange stehen, und die
  Zweitschrift der Einstellungen (mit Schlüssel und Merkwort) blieb so lange
  liegen; ein Abbruch erschien nirgends.

## Neu in 1.6.14

- **Ein hängender Lauf fällt auf.** Findet der Minutentakt die Sperre von
  einem Lauf belegt, der schon länger als 10 Minuten rechnet, steht das
  einmal je Stunde im Protokoll, mit dessen Prozessnummer. Bisher endeten alle
  weiteren Läufe wortlos, und solange der eine hing, wurde nichts mehr
  gerechnet. Der hängende Lauf wird nicht beendet.
- Vorbereitung auf PHP 8.5: im Abrufweg ohne php-curl kommen die Kopfzeilen
  einer Antwort, wo vorhanden, aus `http_get_last_response_headers()`.

## Neu in 1.6.13

- **Kein MQTT-Thema geht mehr zurückbehalten (retained) hinaus.** `OK` und
  `FEHLER` sagen, ob der Dienst gerechnet hat und woran es scheiterte; `AUDIO`
  und `PUSH` hängen an den Sperrzeiten. Zurückbehalten stand nach einem Ausfall
  des Dienstes weiter „in Ordnung“ bzw. „Ansage erlaubt“ im Broker, und nach
  jedem Neustart von Broker oder Gateway bekam der Miniserver diese Werte von
  einem Dienst, der nicht mehr rechnet. Nach einem Neustart des Miniservers
  fehlen die Werte jetzt bis zum nächsten Vollversand (ab Werk spätestens nach
  15 Minuten; wer den Vollversand abgeschaltet hat, bis sich ein Wert ändert).
- **Die Altwerte aus 1.6.8 bis 1.6.12 räumt das Plugin selbst ab.** Der Dienst
  fragt den Broker (Zugang aus der LoxBerry-Einstellung), welche der vier
  Themen er noch hält, und schickt vor deren nächstem Wert eine leere
  Nachricht, die sie löscht. Erst wenn der Broker bestätigt, dass keines mehr
  dasteht, merkt es sich das; ist der Broker nicht zu fragen, wird in jedem
  Lauf gelöscht. Die Deinstallation leert die Themen ebenso. Grenze: Themen
  unter einem früher eingestellten Präfix bleiben stehen
  (`mosquitto_pub -r -n -t <thema>`).
- **Ein ausgepacktes Archiv wirkt nicht mehr auf die Anlage.** Der Dienst aus
  einem Archiv unter dem LoxBerry schrieb bisher in dessen Protokoll und
  sendete an dessen MQTT-Gateway, die Oberfläche legte eine Konfiguration an.
  Die Pfade der Anlage gelten jetzt nur für das installierte Plugin (oder mit
  ausdrücklich gesetztem `LBHOMEDIR` und `LBPPLUGINDIR`); sonst meldet der
  Dienst den Grund und rechnet nicht.
- **Der LoxBerry-Ordner wird nur noch an `config/system/general.json`
  erkannt**, in Bibliothek, Oberfläche und Installationsskripten. Ein fester
  Rückfall auf das Heimverzeichnis des Benutzers `loxberry` und Pfade ab der
  Laufwerkswurzel
  (Sprachdateien, Ferien-Plugin, Bibliothekssuche) sind entfernt.
- **Installation:** eine abgeschnittene Zweitschrift oder Update-Sicherung
  gilt nicht mehr als „eingerichtet“ (entschieden wird am lesbaren Inhalt mit
  Merkwort); eine Update-Sicherung ohne Inhalt bleibt liegen, und das
  Protokoll wird nach einem Update nicht mehr durch seine Kopie aus der
  Sicherung ersetzt — Zeilen aus dem Update selbst bleiben erhalten.

## Neu in 1.6.12

- **Nach einem Update sagt das Installationsprotokoll nur noch „Einstellungen
  übernommen", wenn sie wirklich übernommen sind.** Bis 1.6.11 endete
  `postupgrade.sh` immer mit „Aktualisierung abgeschlossen" — auch wenn die
  Sicherung leer war oder sich nicht zurückspielen ließ, und dann stand
  nirgends eine Anleitung. Jetzt entscheidet das Aktionstoken in
  `abfahrt.json` nach dem Zurückspielen; fehlt es, erscheint eine Warnung und
  „Bitte die Plugin-Oberflaeche oeffnen und konfigurieren".

## Neu in 1.6.10

Eine Durchsicht mit Messungen am Gerät (LoxBerry 4.0.0.15, 06. und 16.09.2026).
Wichtig für bestehende Anlagen stehen oben.

- **Eine beschädigte Konfigurationsdatei kostet keine Einstellungen mehr.**
  Bis 1.6.9 las die Oberfläche eine halb geschriebene `abfahrt.json` als leer,
  würfelte ein neues Merkwort und schrieb die Werkseinstellung über die Datei
  **und** über die Zweitschrift. Schlüssel des Kartendienstes, Kalender und
  alle in Loxone Config eingetragenen Adressen waren danach weg, ohne eine
  Zeile im Protokoll (am Prüfstand unter PHP 7.4 und 8.4 vorgeführt). Jetzt
  wird die Datei als `abfahrt.json.kaputt-<Zeit>` beiseitegelegt und aus der
  Zweitschrift wiederhergestellt; entschieden wird nach Inhalt (steht ein
  Merkwort darin?), nicht nach Form. Jeder Schritt steht im Protokoll.
  Konfiguration und Zweitschrift werden unteilbar geschrieben, mit Rechten
  0600 vor dem Inhalt. Fehlen in der Datei Einstellungen aus neueren
  Fassungen, werden sie einmal mit ihrer Vorgabe eingetragen.
- **Jeder Wert der Konfiguration wird geprüft**, auch beim Lesen und beim
  Speichern im Formular, nicht nur beim Zurückspielen – und jetzt auch die
  Sprachausgabe, die Sperrzeiten, das Ortsbuch und die Benachrichtigungen.
  Eine Sicherungsdatei mit der Sperrzeit „XX bis YY“ sperrte bisher die
  Ansage auf Dauer; eine Adressvorlage, die auf einen fremden Rechner zeigte,
  schickte den Titel des nächsten Termins aus dem Haus. Beides wird jetzt
  abgewiesen und gemeldet. Ein ungültiger Wert wird nicht still
  zurechtgebogen: im Formular bleibt der bisherige stehen, beim Lesen gilt die
  Vorgabe, und in beiden Fällen steht eine Meldung da.
- **`ALTER` geht nicht mehr über MQTT.** Der Dienst rechnete den Wert
  unmittelbar nach der Berechnung, über MQTT war er deshalb immer 0 (am Gerät
  gemessen). Ausfallerkennung über MQTT ist jetzt das **Lebenszeichen**
  `abfahrt/status/ts`, `abfahrt/status/zaehler` und `abfahrt/status/ok`, das
  bei jedem Minutentakt hinausgeht und nie zurückbehalten wird. Über den
  HTTP-Weg bleibt `ALTER` unverändert. Wer in Loxone `abfahrt_ALTER`
  verdrahtet hat, stellt auf `abfahrt_status_zaehler` oder `abfahrt_status_ts`
  um.
- **Keine Ansage ohne gültigen Termin.** `termin_say.php` spricht nur noch,
  wenn das Plugin einen gültigen Termin kennt (`OK=1`) – außer mit `force=1`
  oder eigenem Text. Anlass: hängt die Weiterleitung des MQTT-Gateways, rechnet
  der Miniserver mit alten Werten weiter (am 16.09.2026 zeigte er „Abfahrt in
  734 Min“, während das Plugin seit Stunden keinen Termin meldete).
- **`FEHLER=8`** heißt jetzt „kein einziger Kalender ließ sich lesen“. Bis 1.6.9
  trug dieser Fall dieselbe 5 wie „Kalender nicht erreichbar, der letzte Stand
  gilt weiter“.
- **Die Antwort auf ein falsches Merkwort trägt zusätzlich `ERR=`**
  (Hausstandard); `GRUND=` bleibt unverändert stehen. Jede Abweisung wird mit
  der Adresse des Anfragenden protokolliert, nie mit dem übergebenen Merkwort.
- **Nach jedem Absenden leitet die Oberfläche um.** Ein Neuladen wiederholt
  nichts mehr; bisher würfelte ein F5 nach „Merkwort neu würfeln“ ein zweites.
- **Einbindung in Loxone:** die Tabelle der Befehlserkennungen führt alle neun
  Felder (bisher sieben, `ALTER` und `ANKUNFT` fehlten) und kommt aus derselben
  Quelle wie die Importdatei. Die Namen der MQTT-Eingänge stehen so da, wie das
  Gateway sie vergibt (`abfahrt_ABFAHRT_IN`, nicht „Abfahrt ABFAHRT_IN“).
- **Importdatei:** Einheiten (`min`, `s`), kurze Kachelnamen (höchstens 40
  Zeichen, bisher bis 100), Fehlwerte als Vorgabe, Kopf nach der Ausfuhr von
  Loxone Config.
- **Kalender:** unmögliche Daten (30. Februar, Monat 13) werden verworfen statt
  umgerechnet; `FREQ=MONTHLY;BYMONTH=…` gilt nur noch in den genannten Monaten.
- **Der unangemeldete Endpunkt legt nichts mehr an** und fragt das
  Ferien-Plugin nicht mehr; er liest, was der Dienst hinterlegt hat.
- **MQTT:** zwischen zwei Datagrammen liegen 50 ms. Der UDP-Eingang des
  Gateways verwirft unter Last stumm (am Gerät gemessen: 15 % aller
  Datagramme). Der Vollversand hat eine eigene Zeitmarke und wird nach einem
  gescheiterten Versand nicht mehr als geleistet vermerkt.
- **`cron.err` wird bei jedem Lauf angefasst**, wie der Kommentar es schon
  seit 1.6.8 zusagte (gemessen: die Datei blieb sechs Tage unverändert).
- **Installer:** `preupgrade.sh` erkennt einen LoxBerry, bevor es sichert;
  zurückgespielt wird an genau einer Stelle; jede Kopie wird mit `cmp`
  nachgeprüft; `uninstall` meldet je Datei, was geschah, und räumt auch den
  Zwischenordner ab.
- **Oberfläche:** CSS-Block und Reiterleiste nach der Hausvorlage, alle Texte
  als ganze Sätze, „Speichern“ in der Aktionsfarbe, die Selbstprüfung zählt
  „nicht feststellbar“ getrennt und prüft zusätzlich Konfiguration,
  Minutentakt und Lebenszeichen.
- Der Zwischenordner trägt den Ordnernamen des Plugins; für die übliche
  Installation bleibt er `/tmp/abfahrtsassistent`.

**1.6.9** brachte nur die Sprach- und Hilfedateien mit direkten Zeichen statt
HTML-Entitäten.

## Neu in 1.6.8

- **Die vier Zustände gehen jetzt zurückbehalten (retained) hinaus.**
  `OK`, `FEHLER`, `AUDIO` und `PUSH` sind Zustände; der Broker hebt sie auf und
  gibt sie einem neu gestarteten Miniserver sofort. Die fünf Zahlen mit
  Zeitbezug (`MINSTART`, `FAHRT`, `ABFAHRT_IN`, `ALTER`, `ANKUNFT`) bleiben
  bewusst ohne Retain — `ALTER` ist die Ausfallerkennung und würde
  zurückbehalten für immer behaupten, gerade gerechnet worden zu sein. Bis
  1.6.7 ging alles ohne Retain hinaus; am 06.09.2026 am Gerät gemessen, und
  zwischen zwei Vollversänden (ab Werk alle 15 Minuten) standen die Eingänge
  eines neu gestarteten Miniservers leer. Der Reiter *Einbindung in Loxone*
  führt die Spalte jetzt mit.
- **Der Cron schreibt seine Fehlerausgabe ins Protokoll** statt nach
  `/dev/null` (`cron.err`, Hausstandard). `>/dev/null 2>&1` verschluckte auch
  „Bibliothek nicht gefunden" — genau das hat diese Linie von 1.5.0 bis 1.5.7
  blind gemacht.
- **Der Kommentar im Cron ist berichtigt.** Am 06.09.2026 am Gerät gemessen:
  der Cron läuft als `loxberry`, nicht als root. Der Abstieg über `su`, der
  bis 1.6.7 als offene Frage im Kommentar stand, entfällt damit begründet.
- **Das Auswahlfeld zeichnet seinen Pfeil selbst.** Bis 1.6.7 kam er von der
  Oberfläche des LoxBerry. Am 05.09.2026 am Gerät gemessen (LoxBerry 4.0.0.15,
  `system/css/components.css`): deren Regel `.lb-content select`
  gibt es erst seit der neuen Oberfläche, und jede eigene Feldregel mit der
  Kurzform `background:` löscht sie wieder. Darauf soll sich eine
  Plugin-Oberfläche nicht verlassen (`Regeln/04`). Sonst ist an dieser
  Fassung nichts geändert.

## Neu in 1.6.7

Eine Durchsicht, keine neue Funktion. Alles, was hier steht, war vorher falsch
oder irreführend.

**Das Zurückspielen einer Sicherung löscht nichts mehr.** Bisher wurde eine
unvollständige Datei angenommen — sie meldete „1 Werte übernommen" und setzte
alles Übrige auf Werkseinstellung zurück. Kalender, Schlüssel des
Kartendienstes und Merkwort waren danach weg, und weil beim nächsten Öffnen der
Oberfläche ein neues Merkwort entstand, war **jede in Loxone Config eingetragene
Adresse stumm ungültig**. Jetzt gilt: ein Schlüssel, der in der Datei fehlt,
behält seinen bisherigen Wert; jeder Wert wird geprüft (ein `provider` außerhalb
der drei Kartendienste oder ein `arrival_min` von −999 kommt nicht mehr durch);
ein leeres Merkwort in der Datei löscht das vorhandene nicht; und die Datei
trägt jetzt einen lesbaren Kopf (`_plugin`, `_fassung`, `_stand`, `_hinweis`),
den die Leseseite übergeht statt beanstandet.

**Eine abgelaufene Serie liefert keinen Phantomtermin mehr.** Beim Vorspulen
langer Wochenserien wurden die Wochentage der Ankunftswoche vor dem Starttag
nicht mitgezählt. Eine Serie mit `COUNT`, die zu Ende war, gab dadurch noch
einen Termin aus — mit Abfahrtswarnung, Ansage und Push für einen Termin, den
es nicht gab.

**Ein toter Kalender fällt jetzt auf.** Ließ sich ein Kalender nicht mehr laden,
rechnete das Plugin unbegrenzt lange mit der letzten heruntergeladenen Fassung
weiter, und zwar mit `OK=1;FEHLER=0`. Jetzt gilt die alte Fassung höchstens
sechs Stunden, danach meldet die Statuszeile `FEHLER=5`. Lässt sich gar kein
Kalender lesen, stand ebenfalls `FEHLER=5` statt `FEHLER=4` („kein Termin"; seit 1.6.10 `FEHLER=8`) —
ein toter Kalender sah in Loxone bisher aus wie ein freier Tag.

**Zeitzonen aus Outlook und Exchange.** `TZID:Eastern Standard Time` ist kein
IANA-Name; die Zeitzone fiel still auf Europe/Berlin zurück, ein Termin in New
York lag damit sechs Stunden falsch. Die verbreiteten Windows-Namen werden
jetzt zugeordnet, und was sich nicht zuordnen lässt, steht in der Diagnose.

**Der Hintergrunddienst schreibt jetzt ins Protokoll**, wenn sich `OK` oder
`FEHLER` ändert — bisher hinterließ er keine einzige Zeile. Und er meldet einen
terminfreien Tag nicht mehr als Fehlschlag: der Rückgabewert sagt jetzt, ob der
Lauf durchgekommen ist, nicht, ob es einen Termin gibt.

**Kleineres, das dennoch wirkte:** `?debug=0` heißt jetzt aus (bisher schaltete
jeder Wert ein, auch die 0 — und `?force=0` umging die Sperrzeiten); der
unangemeldete Endpunkt legt keine Verzeichnisse mehr an; das Feld `ANKUNFT`
wandert nicht mehr in jede Protokollzeile (das Protokoll lief im Minutentakt
voll); die Importdatei trägt den Port des Webservers; die Sicherungsknöpfe
stehen im Reiter *Einstellungen* statt unter jedem Reiter; die beiden Kästen
darüber haben wieder einen Rahmen; nach dem Zurückspielen zeigt die Oberfläche
den neuen Stand statt des alten; `postupgrade.sh` löscht die Sicherung erst,
wenn das Zurückspielen nachweislich geklappt hat.

**Berichtigte Zusagen:** die Importdatei trägt **neun** Eingänge, nicht acht;
die Beispielzeile zeigt `ANKUNFT`; die Hilfe nennt die Endpunkt-Adressen mit
`?token=` (ohne den antwortet der Endpunkt mit HTTP 403); `postinstall.sh` und
`postupgrade.sh` behaupten nicht mehr, die Zweitschrift überstehe eine
Deinstallation — sie wird dabei absichtlich gelöscht.

## Neu in 1.6.0

Zehn Erweiterungen. **Acht davon stehen ab Werk aus** &mdash; wer aktualisiert,
bekommt dort genau das Verhalten von 1.5.8.

> ### Zwei Dinge ändern sich beim Update von selbst
>
> **1. Die Fahrzeit wird für den Abfahrtszeitpunkt berechnet, nicht für jetzt.**
> Das ist die Berichtigung eines schiefen Ergebnisses und deshalb ab Werk an —
> aber es **verdoppelt die Abfragen beim Kartendienst**. Bei TomTom sind das
> statt rund 50 nun rund 100 Abfragen am Tag gegen ein Kontingent von 2500;
> bei Google steht dahinter eine Rechnung. Wer das nicht will, nimmt in den
> *Einstellungen* unter „Fahrzeitberechnung" den Haken heraus.
>
> **2. Alle MQTT-Werte werden alle 15 Minuten erneut gesendet**, auch
> unverändert. Damit steht ein neu gestarteter Miniserver nicht mit leeren
> Eingängen da. Abschalten mit `0` im Reiter *MQTT*.
>
> Alles Übrige — Ortsbuch, Ganztagestermine, Sperrzeit für Push, eigener
> Ansagetext — bleibt aus, bis Sie es einschalten.

### Genauere Fahrzeit: für den Abfahrtszeitpunkt statt für jetzt

Bisher fragte das Plugin den Kartendienst immer nach der Verkehrslage von
*jetzt*. Für einen Termin in acht Stunden sagt die nichts &mdash; gerade der
Berufsverkehr wird dadurch verlässlich falsch geschätzt.

Mit dem neuen Haken **Fahrzeit für den Abfahrtszeitpunkt berechnen** wird
zweimal gefragt: einmal grob, dann noch einmal für den daraus ermittelten
Abfahrtszeitpunkt. Die Parameter stehen so in der Dokumentation der Anbieter:

| Dienst | Parameter | Format |
|---|---|---|
| Google Directions | `departure_time` | Unix-Sekunden |
| TomTom Routing | `departAt` | ISO 8601 ohne Versatz (TomTom nimmt die Zeitzone des Startpunkts) |
| HERE Routing v8 | `departureTime` | ISO 8601 **mit** Zeitzonen-Versatz |

**Das verdoppelt die Abfragen** (TomTom: Tageskontingent, Google: Rechnung).
Es greift nur, wenn die Abfahrt mehr als 20 Minuten entfernt ist &mdash; näher
dran sind „jetzt" und „der Abfahrtszeitpunkt" dasselbe. Der Routen-Zwischen&shy;speicher
unterscheidet die beiden Fälle. **Ab Werk eingeschaltet**, siehe den Kasten oben.

### Ortsbuch: „Büro" ist keine Adresse

Im Kalenderfeld `LOCATION` steht selten eine Adresse, sondern „Büro",
„Besprechungsraum 3" oder „Zahnarzt". Der Kartendienst kann damit
nichts anfangen, und die Berechnung endete mit `FEHLER=6`.

Die neue Tabelle im Reiter *Einstellungen* übersetzt das. Verglichen wird
zuerst wortgleich, dann als **eigenständiges Wort** innerhalb der Ortsangabe:

```
Büro                 -> Hauptstr. 5, Berlin      (Treffer)
büro                 -> Hauptstr. 5, Berlin      (Treffer, Schreibung egal)
Im Büro, 2. Stock    -> Hauptstr. 5, Berlin      (Treffer)
Büroklammer          -> Büroklammer              (KEIN Treffer - kein Teilwort)
```

### Diagnose je Kalender

Der Knopf **Kalender jetzt durchsehen** im Reiter *Test* beantwortet, was
`FEHLER=4` offenlässt: hat das Plugin im Kalender nachgesehen und nichts
gefunden &mdash; oder hat es gar nicht hingesehen? Je Kalender: Gegenstelle,
Alter des Zwischenspeichers, Zahl der Termine, davon mit Ort im Zeitfenster,
und der nächste Treffer.

### Merkwort prüfen und neu würfeln

Der Reiter *Test* hat jetzt **Merkwort prüfen (ohne Ansage)** &mdash; grün, es
löst nichts aus &mdash; und daneben **Merkwort neu würfeln** in Orange, mit
Rückfrage. Bis 1.5.7 geschah das Zweite ungewollt bei jedem Speichern.

### Geokodierung sichtbar

Ein Tippfehler in der Abfahrtsadresse führt zu einer Fahrzeit, die plausibel
aussieht und von der falschen Stelle aus gerechnet ist. Der Reiter *Test* zeigt
jetzt die Koordinaten samt Kartenlink und hat einen Knopf, sie zu verwerfen.

### Sperrzeit auch für die Push-Nachricht

Die Sperrzeiten-Tabelle wirkte nur auf die Ansage. Ein Haken schaltet sie
zusätzlich auf `PUSH`.

### Eigener Ansagetext

Ein Feld mit den Platzhaltern `{titel} {ort} {fahrt} {abfahrt_in} {beginn}`.
Leer bleibt es beim mitgelieferten Text &mdash; der ist seit 1.5.8 zweisprachig.

### Neues Feld `ANKUNFT`

Die voraussichtliche Ankunft in **Minuten seit Mitternacht**, wenn man jetzt
losführe (1440 = unbekannt). Damit beantwortet die Anlage die Frage, die
`ABFAHRT_IN` nicht beantwortet: bin ich schon zu spät, und um wie viel.

Das Feld steht **am Ende** der Liste, damit alle bisherigen Befehlserkennungen
unverändert gültig bleiben. Wer die Importdatei neu einliest, bekommt es
mit; wer den virtuellen Eingang von Hand anlegt, braucht
`\i;ANKUNFT=\i\v`.

> **Nebenbei behoben:** Die Verweise in der Baustein-Liste („Ausgang von #10")
> waren als Zahlen in die Sprachdatei getippt. Ein neuntes Feld hätte jeden
> davon um eins verschoben &mdash; lautlos, denn eine Zahl sieht immer richtig
> aus. Sie werden jetzt aus der Feldtabelle berechnet.

### MQTT: alle Werte im Takt erneut senden

Gesendet wird nur, was sich geändert hat. Startet der **Miniserver** neu, ohne
dass der LoxBerry neu startet, bleiben seine virtuellen Eingänge deshalb leer,
bis sich zufällig ein Wert bewegt. Im Reiter *MQTT* lässt sich ein Abstand
einstellen, in dem alles erneut gesendet wird. **Vorgabe 15 Minuten**, `0` = aus.

### Ganztagestermine

Ein Ganztagestermin nennt keine Uhrzeit &mdash; ohne Angabe lässt sich nicht
sagen, wann man losfahren soll, und er wird verworfen. Mit dem neuen Haken gilt
eine einstellbare Uhrzeit dieses Tages als Terminbeginn.

## Neu in 1.5.8

Fehlerbehebungen aus einer Zeile-für-Zeile-Prüfung. **Drei davon betreffen
bestehende Anlagen unmittelbar:**

* **Der Hintergrunddienst konnte nie starten &mdash; seit 1.5.0.**
  `bin/abfahrt_dienst.php` suchte seine Programmbibliothek über
  `dirname(__DIR__) . '/webfrontend/html/abfahrt_lib.php'`. Im entpackten
  Archiv liegen `bin/` und `webfrontend/` nebeneinander, dort geht das auf; auf
  dem installierten LoxBerry liegen sie in **getrennten Bäumen**, und der
  Aufruf endete bei jedem Cron-Lauf mit
  `Failed opening required '<LoxBerry-Wurzel>/bin/plugins/webfrontend/html/abfahrt_lib.php'`.
  Damit wurde seit 1.5.0 nie gerechnet: kein `stand.json`, nichts über MQTT,
  und `termin.php` lieferte an Loxone dauerhaft `OK=0;MINSTART=9999`. Bemerkt
  hat es niemand, weil der Cron nach `/dev/null` schreibt und `OK=0` in Loxone
  aussieht wie &bdquo;kein Termin gefunden&ldquo; statt wie ein Defekt.
  Die Bibliothek wird jetzt über eine Kandidatensuche gefunden, und wenn
  keiner der Pfade passt, sagt der Dienst auf der Fehlerausgabe, **welche
  Datei er wo gesucht hat**.

* **Das Merkwort überlebt jetzt das Speichern.** Bisher löschte jedes
  Speichern der Einstellungen das Merkwort aus der Konfiguration; beim
  nächsten Seitenaufbau entstand ein neues. Der Virtuelle Ausgang im
  Miniserver trug weiter das alte und bekam ab da HTTP 403 &mdash; die Ansage
  verstummte, ohne dass irgendwo etwas zu sehen war. **Nach dem Update einmal
  die Oberfläche öffnen und das im Reiter *Einbindung in Loxone* angezeigte
  Merkwort mit dem in Loxone Config vergleichen.**
* **Die Baustein-Liste nennt das Merkwort in der Ausgangsadresse.** Wer sie
  bis 1.5.7 eins zu eins nachgebaut hat, hat einen Ausgang gebaut, der nie
  funktionieren konnte.

Im Kalender behoben (alle nachgerechnet):

| Fall | bisher | jetzt |
|---|---|---|
| `FREQ=MONTHLY`, DTSTART 31.01., `INTERVAL=2` | 01.10.2026 | 31.01.2027 |
| `FREQ=YEARLY`, DTSTART 29.02.2024 | 01.03.2027 | 29.02.2028 |
| `FREQ=MONTHLY;BYDAY=3TH` (jeder dritte Donnerstag) | So 16.08. | Do 20.08. |
| `FREQ=MONTHLY;BYDAY=-1FR` (letzter Freitag) | Mo 31.08. | Fr 28.08. |
| `FREQ=DAILY;BYDAY=MO,TU,WE,TH,FR` | löst auch am Wochenende aus | nur werktags |
| `LOCATION;LANGUAGE=de-DE:` (Outlook/Exchange) | Termin wird nicht gefunden | gefunden |
| `DTSTART;TZID=...;VALUE=DATE-TIME:` | Termin wird nicht gefunden | gefunden |
| `EXDATE;VALUE=DATE-TIME:` | gelöschte Instanz erscheint weiter | entfällt |
| `TZID="America/New_York"` (in Anführungszeichen) | als Berliner Zeit gerechnet | richtig |
| `RECURRENCE-ID;RANGE=THISANDFUTURE` | wurde nicht ausgewertet | verschiebt bzw. beendet die Serie |
| `LOCATION:` im Beschreibungstext | wurde als Ortsangabe genommen | nur echte Eigenschaftszeilen |

Weiter behoben:

* **Sperrzeit über Mitternacht** gilt jetzt der Nacht, in der sie *beginnt*.
  Wer nur den Samstag sperrte, wurde bisher am Sonntag um 01:13 doch
  angesprochen. Gleiche Anfangs- und Endzeit bedeutet jetzt ganztägig statt
  nie.
* **Die Befehlserkennungen im Reiter *Einbindung in Loxone*** tragen das
  führende Semikolon (`\i;FAHRT=\i\v`) &mdash; wie die Importdatei und wie
  seit 1.5.0 angekündigt.
* **Die Vorgabelautstärke wirkt wieder.** Die Zonenvorgabe lautete `1~25`,
  und eine Zonenangabe mit Lautstärke hat Vorrang: ab Werk sprach die Anlage
  mit 25 %, obwohl überall 8 % stand.
* **&bdquo;Ansage gesprochen&ldquo; steht nur noch im Protokoll, wenn sie
  gesprochen wurde.** Bisher galt auch die Fehlerseite eines Music Servers als
  Erfolg. Meldungen sagen jetzt, wer geantwortet hat (abgewiesen, Zeitablauf,
  Name unbekannt, HTTP-Code).
* **Eine leere oder abgebrochene Zwischenspeicherdatei** ergab eine Fahrzeit
  von null Minuten &mdash; mit `OK=1` und `FEHLER=0`. Inhalte werden geprüft,
  geschrieben wird unteilbar. Koordinaten verfallen nach 90 Tagen.
* **Nach einem Fehler stehen keine alten Termindaten mehr da** &mdash; Anzeige
  und Ansage nannten sonst einen längst vergangenen Termin.
* **Die Oberfläche ist ohne JavaScript bedienbar** (der offene Reiter steht
  jetzt im ausgelieferten HTML), ein Reiterwechsel wirft keine Eingaben mehr
  weg, und alle vier Formulare tragen ein Einmalmerkmal gegen seitenfremd
  ausgelöste Absendungen.
* **Zweisprachigkeit vervollständigt:** Wochentage, Sperrzeiten-Beschriftung,
  Meldungen, Platzhalter und der **Ansagetext** kamen bisher auch bei
  englischer Oberfläche auf Deutsch.
* `termin.php` beantwortet jetzt ebenfalls `?selftest=1&token=...`.
* Ohne gesetztes `LBHOMEDIR` endete die Oberfläche mit einem fatalen Fehler;
  fehlte die Programmbibliothek, ebenso &mdash; jetzt gibt es eine Meldung,
  die sagt, welche Datei wo erwartet wurde.

## Neu in 1.5.7
**Token prüfbar, ohne dass das Haus spricht.** Bisher ließ sich das Merkwort
nur prüfen, indem man den Ansage-Endpunkt aufrief — und dann redete die Anlage.
Mit `?force=1` sogar an den Ruhezeiten vorbei.

Neu: `?selftest=1&token=…` durchläuft dieselbe Token-Prüfung und endet dann
sofort mit `SELFTEST;OK=1;TOKEN=OK`. Keine Ansage, kein Aufruf des
Audio-Servers, keine Freigabeprüfung. Ein falsches Token bekommt unverändert
dieselbe Abweisung wie zuvor.

## Konfiguration (Plugin-Oberfläche)

- Bis zu 10 Kalender (Name + private iCal-URL)
- Kartendienst: **TomTom** / **Google Maps** / **HERE** + eigener API-Key
- Abfahrtsadresse (Zuhause)
- **Ankunft X Minuten vor Termin** und **Pufferzeit**
- Sprachausgabe:
  - **Loxone Music Server** (klassisch): direkte TTS-Ansage über Port 7091
  - **Audioserver4Home / MusicServer4Home**: URL-Vorlage (anpassbar)
  - **Original Loxone Audioserver**: hat keine HTTP-TTS-Schnittstelle — das
    Plugin liefert den Ansagetext, die Ausgabe erfolgt in Loxone Config über
    Textgenerator → TTS-Eingang des Audioplayer-Bausteins
  - **Eigene URL-Vorlage** mit Platzhaltern `{ip} {port} {zones} {vol} {lang} {text}`
  - **Alexa-NG** (ab Werk nicht gewählt): Ansage auf Amazon-Echo-Geräten über
    das Plugin [Alexa-NG](https://github.com/timanders22/LoxBerry-Plugin-Alexa-NG),
    das auf demselben LoxBerry läuft. Eingetragen werden Gerät (leer =
    Standardgerät von Alexa-NG), Lautstärke (leer = bleibt) und das
    Sprechtoken. Der Aufruf geht per POST an
    `http://127.0.0.1:<Port des Webservers>/plugins/alexang/index.php`
    (`aktion=sprechen`). Bisher ging das nur über eine eigene URL-Vorlage mit
    dem Token in der Adresse; das bleibt möglich, empfohlen ist die
    Ausgabeart Alexa-NG.
    - Das Sprechtoken wird wie ein Kennwort behandelt: nie angezeigt, nicht in
      „Einstellungen sichern“, nie in einer Adresse oder im Protokoll. Leer
      lassen behält es, ein Haken löscht es. Eine Sicherungsdatei mit Token
      wird abgewiesen; beim Zurückspielen bleibt das geltende.
    - Antwortet Alexa-NG nicht (Zeitüberschreitung nach 10 s, nicht
      installiert) oder weist es ab (403, 503, 200 mit `OK=0`), entfällt die
      Ansage, ohne Wechsel auf einen anderen Lautsprecher. Protokoll, Antwort
      von `termin_say.php` und eine eigene Zeile im Reiter Test nennen
      HTTP-Code und `GRUND`.
  - **Google-Lautsprecher (Chromecast 4 Lox NG)** (ab Werk nicht gewählt):
    Ansage auf Google- und Chromecast-Lautsprechern über das Plugin
    Chromecast 4 Lox NG ab Fassung 1.3.15, das auf demselben LoxBerry läuft.
    Dort im Reiter Einstellungen, Abschnitt „Sprachausgabe für andere
    Plugins“, die Sprachausgabe einschalten und ein Sprechtoken festlegen.
    Hier eingetragen werden Lautsprecher (leer = Standardgerät dort),
    Lautstärke (leer = Ansagelautstärke dort) und dieses Sprechtoken – ein
    anderes als das von Alexa-NG. Der Aufruf geht per POST an
    `http://127.0.0.1:<Port des Webservers>/plugins/chromecast-4lox-ng/index.php`
    (`aktion=sprechen`, dieselbe Schnittstelle wie bei Alexa-NG).
    - Als gesendet gilt nur `HTTP 200` mit `SPRECHEN;OK=1`: Der Dienst dort
      hat die Ansage bei jedem verbundenen Lautsprecher eingereiht.
    - Das Sprechtoken wird wie das von Alexa-NG behandelt: nie angezeigt,
      nicht in „Einstellungen sichern“, nie in einer Adresse oder im
      Protokoll; vom Ansagetext nennen Protokoll und Antwort nur die
      Zeichenzahl.
    - Fällt das Plugin aus (keine Antwort nach 10 s, 404 ohne `GRUND` =
      nicht installiert oder älter als 1.3.15, 403, 409, 429, 503),
      entfällt die Ansage, ohne Wechsel auf einen anderen Lautsprecher und
      ohne Wiederholung. Protokoll, Antwort von `termin_say.php` und eine
      eigene Zeile im Reiter Test nennen HTTP-Code und `GRUND`; der Knopf
      „Testansage über Google-Lautsprecher“ im Reiter Test zeigt die
      Antwortzeile.

Es sind **keine persönlichen Daten** im Plugin enthalten — Kalender-URLs,
API-Key und Adressen werden ausschließlich in der lokalen Konfiguration
(`config/plugins/<plugin>/abfahrt.json`) gespeichert.

## Endpunkte (für Loxone)

| Endpunkt | Zweck |
|---|---|
| `/plugins/abfahrtsassistent/termin.php` | Flat-Text: `TERMIN;OK=1;MINSTART=..;FAHRT=..;ABFAHRT_IN=..;FEHLER=..;ALTER=..;AUDIO=..;PUSH=..;ANKUNFT=..` |
| `/plugins/abfahrtsassistent/termin.php?debug=1&token=…` | Diagnose — **rechnet neu**, alle anderen Aufrufe lesen nur ab |
| `/plugins/abfahrtsassistent/termin_say.php?token=…` | Ansage auslösen; Antwort `OK: TEXTLAENGE=…` (die Länge, nicht der Text) bzw. die Fehlerzeile, im Audioserver-Modus `TEXT=...` |
| `…/termin.php?selftest=1&token=…` bzw. `…/termin_say.php?selftest=1&token=…` | Merkwort prüfen, **ohne** dass etwas ausgelöst wird — Antwort `SELFTEST;OK=1;TOKEN=OK` |
| MQTT `abfahrt/befehl/ansage` mit Wert `1` (seit 1.6.30) | Ansage auslösen über die Befehlsbrücke – nur mit dem Haken „Befehle über MQTT annehmen“; ohne `force` und ohne eigenen Text; Quittung `abfahrt/befehl/ansage/quittung` |

**Die beiden auslösenden Aufrufe verlangen ein Merkwort.** Sie liegen im
unangemeldeten Bereich, damit Loxone sie ohne Zugangsdaten erreicht — ohne
Prüfung könnte jeder im Netz beliebigen Text ansagen lassen, mit `&force=1`
auch nachts, denn *force* umgeht die Sperrzeiten. `?debug=1` rechnet neu und
fragt dabei den Kartendienst, kostet also Kontingent. Verglichen wird mit
`hash_equals`, fail-closed: ohne gesetztes Merkwort wird nichts durchgelassen.
Der zyklische Leseaufruf von `termin.php` ohne Parameter bleibt frei — er gibt
nur den Zwischenstand aus. Das Merkwort steht im Reiter *Einbindung in Loxone*,
die dort angezeigten Adressen tragen es bereits.

**`OK` hat eine Altersgrenze.** `OK` wird 0, sobald die letzte Berechnung
älter ist als das Dreifache des Rechentakts: 900 s, in der letzten Stunde vor
der Abfahrt 180 s. `ALTER` steht unverändert daneben. `termin_say.php` spricht
mit derselben Grenze. Steht der Dienst, bleibt ein Countdown in Loxone so
nicht mehr mit `OK=1` auf einem alten Stand stehen.

**MQTT ist ab 1.5.0 der bevorzugte Weg.** Das Plugin rechnet im Hintergrund
(`cron.01min`) und schiebt jede Änderung selbst zum Miniserver. Gesendet wird
nur, was sich geändert hat, und zwar in jedem Minutenlauf, auch ohne neue
Rechnung: `AUDIO` und `PUSH` folgen der Sperrzeit binnen einer Minute. Das Abo
bringt das Plugin selbst mit: `config/mqtt_subscriptions.cfg` trägt
`abfahrt/#` und wird beim Speichern und im Minutentakt auf das eingestellte
Präfix nachgeführt. Das MQTT-Gateway (Fassung 1) liest die Datei selbst, in
seiner Abo-Liste erscheint sie nicht. Ab Fassung 2 erscheint die Themengruppe
von selbst.

**Virtueller HTTP-Eingang** bleibt daneben bestehen. Befehlserkennung mit
**führendem Semikolon**: `\i;ABFAHRT_IN=\i\v`. Der Reiter *Einbindung in
Loxone* erzeugt auf Knopfdruck eine fertige Importdatei mit allen neun
Eingängen. Ein zweiter Knopf, *Vorlage der Steuerbefehle erzeugen*, legt den
virtuellen Ausgang für die Ansage an; diese Datei trägt das Merkwort.

**Musterprojekt:** Die Bausteine der Baustein-Liste stehen fertig verbunden auf der Seite
„Abfahrtsassistent“ im [LoxBerry-Plugins Musterprojekt](https://github.com/timanders22/LoxBerry-Plugins-Musterprojekt),
einer gemeinsamen Projektdatei mit allen Plugin-Seiten und Vorlagen (44 Nummern, seit 1.6.30 gebaut für
den MQTT-Weg mit Virtuellen Eingängen; der Reiter *Einbindung in Loxone* führt Schritt für Schritt durch den
Nachbau).

`FEHLER` ist eine Zahl für den Statusbaustein: 0 in Ordnung, 1 kein Kalender,
2 kein API-Key, 3 keine Abfahrtsadresse, 4 kein Termin, 5 Kalender zu lange
nicht ladbar, 6 Kartendienst tot,
**7 Kartendienst tot, letzte bekannte Fahrzeit gilt weiter** (OK bleibt 1),
8 kein einziger Kalender lesbar, **9 kein frischer Stand** (Dienst rechnet
nicht; seit 1.6.22).

## Hinweise

- Termine ohne Ortsangabe (LOCATION) werden ignoriert — nur für Termine mit
  Ziel lässt sich eine Fahrzeit berechnen.
- Ganztagestermine werden ab Werk übergangen; sie lassen sich in den
  Einstellungen mit einer festen Uhrzeit einschalten (siehe oben).
- Abfragelimits: ICS-Zwischenspeicher 10 min; ein Kalender, der sich nicht
  mehr laden lässt, gilt höchstens 6 Stunden weiter (dann `FEHLER=5`).
  Koordinaten verfallen nach 90 Tagen. Der **Routen-Cache
  skaliert** mit der Nähe zum Termin: über 3 h stündlich, 1–3 h
  viertelstündlich, letzte Stunde alle 5 min. Über zwölf Stunden gerechnet
  sind das 51 statt 144 Abfragen.
- Fällt der Kartendienst aus, gilt die letzte bekannte Fahrzeit **bis zu eine
  Stunde** über ihre Haltbarkeit hinaus weiter (`FEHLER=7`) statt die Berechnung abzubrechen. Ohne das fiel
  der Schwellwertschalter in Loxone ab und löste beim nächsten gelungenen
  Abruf ein zweites Mal aus — derselbe Termin sagte zweimal Bescheid.
- Der API-Key liegt mit Rechten `0600` in der Konfiguration, ebenso die
  Sicherung daneben.


**v1.2.0:** Getrennte Aktivierung von Audioausgabe und Push-Nachricht;
Sperrzeiten für die Audioausgabe je Wochentag (auch über Mitternacht);
Flags `AUDIO=`/`PUSH=` in der termin.php-Ausgabe für Loxone;
Umlaute in der Ansage korrekt („Nächster“); Test-Button umgeht Sperren (`?force=1`).

**v1.3.0:** Admin-Oberfläche mit Reitern (Einstellungen / Einbindung in Loxone mit
Laien-Anleitung / Test / Logdateien); Button „Kalender neu einlesen“ je Kalender;
Logging (Ergebnis-Änderungen, Ansagen, Fehler); Konfig-Sicherung zusätzlich außerhalb
des Plugin-Ordners (übersteht auch Neuinstallation); leere Kalendernamen bleiben leer
(Platzhalter); Sperrzeit-Defaults 20:00–07:00; kompaktes Sperrzeiten-Layout.

**v1.3.1:** Layout-Korrekturen: LoxBerry-eigene jQuery-Mobile-Styles neutralisiert
(`data-role="none"` + CSS) — Kalenderfelder wieder voll breit, „Neu einlesen“ kompakt,
Reiter/Buttons ohne Schatten, weiße Schrift auf farbigen Buttons.

**v1.3.2:** Loxone-Anleitung um Statusbaustein (Schritt 4) und Audio-System-Verkabelung
(Schritt 5: Music Server/MS4H = keine Loxone-Verknüpfung nötig; Original-Audioserver =
Textgenerator→TTS-Eingang) ergänzt; Log-Kasten ohne Schatten; Status-Zeile in vollen
Minuten (aufgerundet); Standard-Lautstärke 8 %; Zonen: Leerzeichen nach Komma erlaubt;
Logdatei übersteht Updates.

**v1.3.3:** Loxone-Anleitung: Schritt 6 mit kompletter Baustein-Liste zum 1:1-Nachbau
(inkl. Vorwarnung, invertierter Schwellwertschalter, UND-Gatter, Audio/Push-Gates,
Neustart-Nachholung; Erklärung, warum kein Ankunftsreserve-Baustein nötig ist).

**v1.3.4:** Oberfläche im LoxBerry-Grün (#6dac20).

**v1.3.5:** Anleitung: Ankunftsreserve-Absatz entfernt; Praxis-Hinweise zum
Benachrichtigungs-Baustein ergänzt (Flankenverhalten, keine Mehrfachquellen am
Push-Eingang, eigener Test-Baustein).

**v1.3.6:** Online-Termin-Filter: Ortsangaben wie „ONLINE“, „Teams“, „Zoom“ (konfigurierbare
Liste) sowie Meeting-Links (http/https) werden ignoriert — keine Fahrzeitberechnung für
Videokonferenzen.

**v1.3.7:** Standard-Lautstärke der Ansagen von 20 % auf 8 % gesenkt; Ansagen
beginnen jetzt mit „Hallo!" statt „Ding Dong!". Beides betrifft nur die
Voreinstellung neuer Installationen — bestehende Einstellungen bleiben erhalten.
Neu bei den Sperrzeiten: drei zusätzliche Zeilen **Feiertag, Ferien und Urlaub**,
die dem Wochentag vorgehen (Prüfreihenfolge Urlaub → Feiertag → Ferien →
Wochentag). Damit lässt sich die Ansage an freien Tagen später freigeben.
Die Sondertage kommen aus dem optionalen LoxBerry-Plugin „Ferien und Feiertage"
(Urlaub = eigener Termin der Art „Urlaub (abwesend)"); ist es nicht installiert,
bleiben die drei Zeilen wirkungslos und es gilt allein die Wochentagstabelle.
Für die Veröffentlichung anonymisiert (Autorenangabe, MIT-Lizenz, Datenschutz-
Hinweis) — Hinweis: durch die geänderte Autorenangabe kann LoxBerry das Plugin
als „neu" ansehen; die Konfiguration überlebt das dank der Sicherung außerhalb
des Plugin-Ordners.

## Datenschutz

Es sind **keine persönlichen Daten** im Plugin enthalten. Kalender-URLs, API-Key,
Adressen und Zonen liegen ausschließlich in der lokalen Konfiguration
(`config/plugins/abfahrtsassistent/abfahrt.json`) und werden nie mitgeliefert.
Externe Verbindungen bestehen nur zu den vom Nutzer selbst eingetragenen
Kalendern und zum gewählten Kartendienst (TomTom, Google Maps oder HERE).

## Fassung 1.6.5 — der Stat-Zwischenspeicher
Die Protokollkappung (512 000 Byte) stand in
`webfrontend/html/abfahrt_lib.php:666`. PHP merkt sich aber die Antworten
von `stat()`: innerhalb **eines** Prozesses sieht `filesize()` die erste
Größe und danach nie wieder eine neue — `file_put_contents(…, FILE_APPEND)`
macht den Eintrag nicht ungültig. Die Kappung fällt dann still aus.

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

MIT — siehe [LICENSE](LICENSE).

**v1.5.0:** MQTT-Push über das LoxBerry-Gateway samt eigenem Reiter (nur
Änderungen werden gesendet); Rechnen in den Hintergrunddienst
`bin/abfahrt_dienst.php` verlagert — `termin.php` liest nur noch ab, damit die
Zahl der Anfragen an den Kartendienst nicht mehr daran hängt, wie oft Loxone
fragt; Importdatei für Loxone Config auf Knopfdruck; Selbstprüfung im Reiter
*Test*; Feld `FEHLER` mit Zahlencode; Fahrzeit-Gnadenfrist gegen doppelte
Ansagen; Routen-Cache skaliert mit der Nähe zum Termin; Serientermine werden
vorgespult statt Tag für Tag ab DTSTART durchlaufen; Audio-Server-Suche;
Webserver-Port aus der `general.json` statt hart 80; Konfiguration auf `0600`;
`prerelease.cfg` ergänzt.

**Zweiter Bruch gegenüber 1.4.0:** Der Virtuelle Ausgang, der die Ansage
auslöst, braucht jetzt `?token=…`. Ohne das antwortet `termin_say.php` mit
HTTP 403 und sagt nichts mehr an. Das Merkwort wird beim ersten Öffnen der
Oberfläche erzeugt und steht im Reiter *Einbindung in Loxone*, zusammen mit der
fertigen Adresse zum Übernehmen.

**Bruch gegenüber 1.4.0:** Die Befehlserkennungen im Miniserver brauchen ein
**führendes Semikolon** vor dem Feldnamen: `\i;ABFAHRT_IN=\i\v`.
Grund: Loxone sucht wörtlich und nimmt den ersten Treffer; ohne Semikolon fände
`FAHRT=` auch die Stelle in `ABFAHRT_IN=`, sobald sich die Feldreihenfolge
einmal ändert. Die alten Muster funktionieren weiter, solange die Reihenfolge
bleibt — wer auf Nummer sicher gehen will, lädt die neue Importdatei.
