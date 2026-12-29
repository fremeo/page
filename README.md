# Page

## Mehrsprachige Seiten

In der Seitenbearbeitung stehen die im aktiven Frontend-Template freigegebenen
Sprachen zur Auswahl. Titel, Text, Aktivierung und SEO-URL werden je Sprache
bearbeitet; die Sprachnamen erscheinen in der Backend-Sprache. Ein Wechsel
der Auswahl blendet die Felder ohne Seitenneuladen um.
Geaenderte Felder aller Sprachen werden gemeinsam gespeichert.
In der Quelltextansicht bleiben HTML und Smarty-Ausdruecke beim Kopieren
zwischen Sprachen unveraendert; erst die visuelle Bearbeitung bearbeitet HTML
ueber die Browseransicht.

Eine sprachgebundene SEO-URL bestimmt die Seitensprache. Beim Sprachwechsel
wird die SEO-URL derselben Seite in der Zielsprache verwendet; fehlt diese,
antwortet die Seite mit HTTP 404 ohne Weiterleitung auf eine andere URL.
Fehlende oder inaktive Uebersetzungen fallen auf den aktiven englischen Inhalt
zurueck, sofern eine aktive URL der gewaehlten Sprache vorhanden ist; dabei
bleiben URL und gewaehlte Sprache unveraendert. Ist der englische Inhalt nicht
aktiv oder nicht vorhanden, antwortet die Seite mit HTTP 404. Auch eine nicht
freigegebene Frontend-Sprache liefert HTTP 404 ohne Weiterleitung.
Deaktivierte Seiten werden nicht ausgegeben.

Der Modul-Dienst `LanguageLink` loest lokale Page-SEO- und Parameter-URLs fuer
gemeinsame Menues anhand der Seiten-ID und aktiven Uebersetzungen auf. Auch
SEO-Eintraege aus dem frueheren Modul `papp/page` werden erkannt. Ohne aktive
URL der gewaehlten Sprache ist das Menueziel nicht verfuegbar.
Der Sprachumschalter und der Dienst verwenden dieselbe URL-Erzeugung.
