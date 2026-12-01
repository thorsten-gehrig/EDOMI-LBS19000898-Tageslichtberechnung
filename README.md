# EDOMI-LBS19000898 – Tageslichtberechnung

EDOMI Logikbaustein **19000898** – berechnet aus dem Sonnenstand (Elevation) eine
Farbtemperatur in Kelvin, z. B. für tunesische/adaptive White-Lighting-Lampen
(Human Centric Lighting).

Stand: **V0.9**

## Funktion

Der Baustein bildet die aktuelle Sonnen-Elevation linear auf einen
Kelvin-Bereich ab:

```
Kelvin = (E3 - E2) / E5 * Elevation + E2
```

- Der Wert wird auf den Bereich **E4 (min) … E3 (max)** begrenzt – auch nach
  oben, falls die Elevation über E5 hinausgeht.
- Werte < 1 werden auf 1 gesetzt (verhindert 0/negative Ausgaben).
- Bei Sonnenuntergang (Elevation = 0) entspricht die Ausgabe E2; bei negativer
  Elevation sinkt sie weiter bis zur Untergrenze E4.
- Ist E5 = 0 (nicht gesetzt), wird E2 ausgegeben (keine Division durch 0).
- Über E7 kann jederzeit manuell eine Farbtemperatur vorgegeben werden; die
  Berechnung wird dann automatisch gesperrt und erst durch eine `0` auf E6
  wieder freigegeben.
- Zusätzlich gibt der Baustein den aktuellen Wert skaliert aus – als 0–255-Wert
  aufsteigend (A2, 0 = E4 … 255 = E3), absteigend (A3) sowie als echten
  Mired-Wert (A4, 1.000.000 / Kelvin, begrenzt auf 153–555).

### Beispielkurve (E2 = 3000, E3 = 6500, E4 = 2500, E5 = 65)

| Elevation E1 | A1 |
| --- | --- |
| −10° | 2500 (Untergrenze E4) |
| 0° | 3000 (E2) |
| 10° | 3538 |
| 30° | 4615 |
| 45° | 5423 |
| 60° | 6231 |
| 65° | 6500 (E3) |
| 70° | 6500 (Obergrenze E3) |

## Eingänge

| Eingang | Name | Init | Beschreibung |
| ------- | ---- | ---- | ------------ |
| E1 | Sonnenstand | – | Aktuelle Elevation in Grad (z. B. Wetterarchiv/Wunderground, Astro-LBS) |
| E2 | Kelvin Temp bei Sonnenuntergang | 3000 | Farbtemperatur bei Elevation 0 |
| E3 | max Kelvin | 6500 | Farbtemperatur bei maximaler Elevation |
| E4 | min Kelvin | 2500 | Untergrenze der Farbtemperatur |
| E5 | Maximale Elevation in ° | 65 | Standortabhängiger Maximalwert (Sommer-Mittagssonne) |
| E6 | Stopp | 0 | Alles ≠ 0 stoppt die Berechnung und sperrt den Baustein |
| E7 | Manuelle Farbwahl | – | Telegramm wird 1:1 auf A1 durchgereicht und sperrt die Berechnung |

## Ausgänge

| Ausgang | Name | Beschreibung |
| ------- | ---- | ------------ |
| A1 | Farbtemperatur | Berechnete bzw. manuell vorgegebene Kelvin-Temperatur |
| A2 | 0-255 | Wert des A1-Werts im Bereich E4 → E3 (0 = E4, 255 = E3) |
| A3 | 255-0 | Umgekehrt: 255 = E3, 0 = E4 |
| A4 | Mired 153-555 | Mired-Wert zu A1 (1.000.000 / Kelvin), begrenzt auf 153–555 |
| A5 | LBS Gesperrt | 0 = Berechnung aktiv, 1 = gesperrt (durch E6 oder E7) |

### Skalierte Ausgänge A2/A3 und Mired A4

Bezugswert ist immer der aktuell auf A1 ausgegebene Wert (auch ein über E7
manuell vorgegebener):

```
A2 = (A1 - E4) / (E3 - E4) * 255   → begrenzt auf 0 … 255
A3 = 255 - A2
A4 = 1.000.000 / A1                → begrenzt auf 153 … 555
```

Beispiele mit E4 = 2500 K, E3 = 6500 K:

| A1 | A2 | A3 | A4 (Mired) |
| -- | -- | -- | -- |
| 2500 K (E4) | 0 | 255 | 400 |
| 4500 K (Mitte) | 128 | 127 | 222 |
| 6500 K (E3) | 255 | 0 | 154 |

- Ausgabe als ganze Zahl (`round(...)`); es gibt auf **allen** Ausgängen keine
  Nachkommastellen (auch A1 und die E7-Durchreichung werden gerundet).
- `A2 + A3` ergibt immer genau 255 (A3 wird aus dem gerundeten A2 berechnet).
- Ist `E3 = E4`, wird A2 = 0 ausgegeben (keine Division durch 0).
- A4 ist der physikalisch echte Mired-Wert (nicht linear skaliert) und wird auf
  153 (≈ 6.536 K) bis 555 (≈ 1.802 K) begrenzt.
- Sinnvoll z. B. für 8-Bit-Dimmer, DALI-/KNX-Dimmwerte oder Farbtemperatur-
  Aktoren, die Mired erwarten.

### Mired-Bereiche und typische Verwendung

| Lichtfarbe | Mired-Bereich | Kelvin-Bereich | Typische Verwendung |
| --- | --- | --- | --- |
| Kaltweiß / Tageslicht | 153 – 200 | 5.000 – 6.500 K | Arbeitszimmer, Konzentration |
| Neutralweiß | 250 – 300 | 3.300 – 4.000 K | Küche, Bad, Flur |
| Warmweiß | 330 – 370 | 2.700 – 3.000 K | Wohnzimmer, Schlafzimmer (Standard-Glühbirne) |
| Extra Warmweiß / Kerzenlicht | 450 – 500+ | 1.800 – 2.200 K | Gemütliche Abendbeleuchtung |

## Variablen

| Variable | Beschreibung |
| -------- | ------------ |
| V1 | Sperrstatus (0 = aktiv, 1 = gesperrt) |

## Verhalten im Detail

1. **E6 (Stopp):** `0` → V1 = 0 (Berechnung läuft wieder an), alles andere → V1 = 1.
2. **E7 (manuelle Farbwahl):** setzt V1 = 1 und schreibt den Wert direkt auf A1.
   Ein erneutes Freigeben ist nur über E6 = 0 möglich.
3. **Berechnung** läuft nur, wenn V1 = 0 ist; A5 gibt den Sperrstatus aus.
4. **A2/A3/A4** werden in jedem Zyklus mitberechnet, in dem A1 einen neuen Wert
   bekommt (Berechnung oder E7).

## Beispiel: Sonnenstand-LBS → E1

Als Quelle für E1 eignet sich z. B. ein Astro-/Wetter-LBS, das die aktuelle
Sonnen-Elevation in Grad liefert. E5 sollte auf die maximale Elevation des
eigenen Standorts gesetzt werden (Deutschland ca. 60–65°).

## Installation

1. Datei `19000898_lbs.php` herunterladen.
2. EDOMI → Logikbausteine → Import → Datei auswählen.
3. Baustein in eine Logikseite ziehen, Eingänge/Ausgänge verknüpfen.

## Changelog

| Version | Änderung |
| ------- | -------- |
| v0.1 | Erste Version |
| v0.2 | Erste veröffentlichte Version |
| v0.3 | Hilfe überarbeitet |
| v0.4 | Ausgänge A2 (0%-100%) und A3 (100%-0%) ergänzt (ganze Zahlen), „LBS Gesperrt" von A2 auf A4 verschoben |
| v0.5 | A2/A3 geben statt Prozent nun 0-255 bzw. 255-0 aus |
| v0.6 | Ausgang A4 (150-500) ergänzt, „LBS Gesperrt" von A4 auf A5 verschoben |
| v0.7 | Alle Ausgänge werden auf ganze Zahlen gerundet (auch A1 und E7-Durchreichung) |
| v0.8 | A1 wird nach oben auf E3 begrenzt, Division durch 0 bei E5 = 0 abgefangen |
| v0.9 | A4 gibt nun echte Mired (1.000.000 / Kelvin, begrenzt 153–555) statt linearer Skalierung 150–500 aus; Mired-Tabelle in der Anleitung |

## Lizenz

Frei verwendbar im Rahmen der EDOMI-Community.
