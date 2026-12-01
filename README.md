# EDOMI-LBS19000898 – Tageslichtberechnung HCL Stützpunkte

EDOMI Logikbaustein **19000898** – berechnet die Farbtemperatur (Kelvin) aus
**5 frei definierbaren Stützpunkten** über den Tagesverlauf, mit weicher
Kosinus-Überblendung zwischen den Punkten (Human Centric Lighting).

Stand: **V1.0**

## Funktionsprinzip

Der Baustein arbeitet **zeitbasiert** (nicht mehr sonnenstandsbasiert): Bei
jedem Telegramm auf E1 liest er die aktuelle Serverzeit und interpoliert
daraus die Farbtemperatur zwischen den Stützpunkten.

```
p = (t_now - t1) / (t2 - t1)
Kelvin = k1 + (k2 - k1) * (1 - cos(π * p)) / 2
```

- Die Stützpunkte dürfen in **beliebiger Reihenfolge** eingegeben werden – der
  Baustein sortiert sie automatisch chronologisch.
- Zwischen zwei Stützpunkten wird **weich (S-Kurve)** überblendet, es entstehen
  keine harten Knicke.
- **Vor** dem ersten Stützpunkt gilt dessen Kelvin-Wert, **nach** dem letzten
  Punkt dessen Wert (nachts also konstant).
- Bleibt ein Zeit-Eingang leer, wird dieser Stützpunkt ignoriert – es genügen
  also auch 2, 3 oder 4 Punkte.
- Zeitformat: `HH:MM`, `HH:MM:SS` oder Dezimalstunde (z. B. `6.5` für 06:30).
- Die Berechnung läuft nur, wenn der Baustein nicht gesperrt ist (V1 = 0).
- Ohne Telegramm auf E1 wird nichts neu berechnet – A1 behält den letzten Wert.
  Deshalb E1 z. B. auf den Minuten-Takt oder einen 5-Minuten-Timer legen.

## Eingänge

| Eingang | Name | Init | Beschreibung |
| ------- | ---- | ---- | ------------ |
| E1 | Trigger (Uhrzeit / Takt) | – | Beliebige Telegramme starten die Berechnung zur aktuellen Serverzeit |
| E2 | Stopp ≠ 0 | 0 | `0` = Berechnung freigeben, alles andere = sperren |
| E3 | Manuelle Farbwahl | – | Wert wird gerundet auf A1 ausgegeben und sperrt den Baustein |
| E4 | min Kelvin (Skala 0) | 2700 | Untere Grenze für die 0–255-Skalierung (A2 = 0, A3 = 255) |
| E5 | max Kelvin (Skala 255) | 6000 | Obere Grenze für die 0–255-Skalierung (A2 = 255, A3 = 0) |
| E6 | Stützpunkt 1 Zeit | 06:30 | Uhrzeit HH:MM oder Dezimalstunde |
| E7 | Stützpunkt 1 Kelvin | 2700 | Ziel-Farbtemperatur |
| E8 | Stützpunkt 2 Zeit | 09:30 | |
| E9 | Stützpunkt 2 Kelvin | 6000 | |
| E10 | Stützpunkt 3 Zeit | 15:00 | |
| E11 | Stützpunkt 3 Kelvin | 6000 | |
| E12 | Stützpunkt 4 Zeit | 18:30 | |
| E13 | Stützpunkt 4 Kelvin | 4000 | |
| E14 | Stützpunkt 5 Zeit | 21:00 | |
| E15 | Stützpunkt 5 Kelvin | 2700 | |

## Ausgänge

| Ausgang | Name | Beschreibung |
| ------- | ---- | ------------ |
| A1 | Farbtemperatur | Berechnete bzw. manuell vorgegebene Kelvin-Temperatur, ganzzahlig |
| A2 | 0-100% (0-255) | A1 skaliert zwischen E4 (0) und E5 (255) |
| A3 | 100-0% (255-0) | Umkehrung von A2: 255 bei E4, 0 bei E5 |
| A4 | Mired 153-555 | Mired-Wert zu A1 (1.000.000 / Kelvin) |
| A5 | LBS Gesperrt | 0 = Berechnung aktiv, 1 = gesperrt (durch E2 oder E3) |

### Skalierung A2 / A3

```
A2 = (A1 - E4) / (E5 - E4) * 255   → begrenzt auf 0 … 255
A3 = 255 - A2
```

- Ausgabe ganzzahlig; `A2 + A3` ergibt immer genau 255.
- Liegt A1 außerhalb von E4…E5, wird auf 0 bzw. 255 begrenzt.
- Ist `E4 = E5`, wird A2 = 0 ausgegeben (keine Division durch 0).
- Sinnvoll für 8-Bit-Dimmer, DALI-/KNX-Dimmwerte oder 0–100-%-Visu-Elemente.

### Mired A4

```
A4 = 1.000.000 / A1   → begrenzt auf 153 … 555
```

- 153 Mired ≈ 6.536 K, 555 Mired ≈ 1.802 K.
- Bei ungültigem oder 0-Wert auf A1 (z. B. E3 = 0) wird 555 ausgegeben.
- Ausgabe ganzzahlig.

## Beispielkurve mit den Default-Stützpunkten

| Zeit | Zeit | Kelvin | Hinweis |
| --- | --- | --- | --- |
| 06:30 | E6 | 2700 | Stützpunkt 1, ab hier konstant 2700 |
| 08:00 | – | 4350 | weiche Überblendung (50 % der Strecke) |
| 09:30 | E8 | 6000 | Stützpunkt 2 |
| 12:15 | – | 6000 | konstant, beide Nachbarpunkte 6000 |
| 15:00 | E10 | 6000 | Stützpunkt 3 |
| 16:45 | – | 5000 | weiche Überblendung Richtung 4000 |
| 18:30 | E12 | 4000 | Stützpunkt 4 |
| 21:00 | E14 | 2700 | Stützpunkt 5 |
| 23:00 | – | 2700 | nach dem letzten Punkt konstant |

## Verhalten im Detail

1. **E2 (Stopp):** `0` → V1 = 0 (Berechnung läuft wieder an), alles andere → V1 = 1.
2. **E3 (manuelle Farbwahl):** setzt V1 = 1 und gibt den Wert (gerundet) auf A1
   aus. Fortsetzen nur über E2 = 0.
3. **Trigger:** Die Berechnung erfolgt ausschließlich beim Eintreffen eines
   Telegramms – kein Telegramm, kein Update (A1/A2/A3/A4 bleiben stehen).
4. **A5** gibt in jedem Durchlauf den Sperrstatus aus.
5. **A1** wird nach unten auf 1 begrenzt (verhindert 0/negative Werte); eine
   Obergrenze gibt es nicht – Werte über E5 sind also möglich und werden auf
   A2/A3 auf 255 begrenzt.

## Mired-Bereiche und typische Verwendung

| Lichtfarbe | Mired-Bereich | Kelvin-Bereich | Typische Verwendung |
| --- | --- | --- | --- |
| Kaltweiß / Tageslicht | 153 – 200 | 5.000 – 6.500 K | Arbeitszimmer, Konzentration |
| Neutralweiß | 250 – 300 | 3.300 – 4.000 K | Küche, Bad, Flur |
| Warmweiß | 330 – 370 | 2.700 – 3.000 K | Wohnzimmer, Schlafzimmer (Standard-Glühbirne) |
| Extra Warmweiß / Kerzenlicht | 450 – 500+ | 1.800 – 2.200 K | Gemütliche Abendbeleuchtung |

## Beispiel-Verknüpfung

- **E1:** EDOMI-System-KO „Minute" oder ein zyklischer Timer (z. B. alle 5 min)
- **E6–E15:** Zeit- und Kelvin-Stützpunkte nach eigenem Tagesrhythmus
- **E4/E5:** Kelvin-Bereich des Leuchtmittels (z. B. 2700 / 6000)
- **A1:** direkt an einen Farbtemperatur-Aktor (Kelvin) oder
- **A2/A3:** an einen Dimmer-/Prozent-Eingang, **A4** an einen Mired-Aktor

## Installation

1. Datei `19000898_lbs.php` herunterladen.
2. EDOMI → Logikbausteine → Import → Datei auswählen.
3. Baustein in eine Logikseite ziehen, Eingänge/Ausgänge verknüpfen.

## Changelog

| Version | Änderung |
| ------- | -------- |
| v0.1 | Erste Version (sonnenstandsbasiert) |
| v0.2 | Erste veröffentlichte Version |
| v0.3 | Hilfe überarbeitet |
| v0.4 | Ausgänge A2 (0%-100%) und A3 (100%-0%) ergänzt, „LBS Gesperrt" auf A4 |
| v0.5 | A2/A3 geben 0-255 bzw. 255-0 aus |
| v0.6 | Ausgang A4 (150-500) ergänzt, „LBS Gesperrt" auf A5 |
| v0.7 | Alle Ausgänge ganzzahlig gerundet |
| v0.8 | A1 nach oben auf E3 begrenzt, Division durch 0 bei E5 = 0 abgefangen |
| v0.9 | A4 gibt Mired (153–555) aus |
| v1.0 | Umbau auf zeitbasierte Stützpunkt-Interpolation: 5 Punkte (E6–E15), weiche Kosinus-Überblendung, Trigger über E1 |

## Lizenz

Frei verwendbar im Rahmen der EDOMI-Community.
