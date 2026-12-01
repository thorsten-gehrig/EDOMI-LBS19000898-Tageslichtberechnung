###[DEF]###
[name		=Tageslichtberechnung HCL Stuetzpunkte V1.0]

[e#1		=Trigger (Uhrzeit / Takt)	]
[e#2		=Stopp &ne;0 #init=0]
[e#3		=Manuelle Farbwahl	]
[e#4		=min Kelvin (Skala 0)	#init=2700]
[e#5		=max Kelvin (Skala 255)	#init=6000]
[e#6		=Stuetzpunkt 1 Zeit (HH:MM)	#init=06:30]
[e#7		=Stuetzpunkt 1 Kelvin	#init=2700]
[e#8		=Stuetzpunkt 2 Zeit (HH:MM)	#init=09:30]
[e#9		=Stuetzpunkt 2 Kelvin	#init=6000]
[e#10		=Stuetzpunkt 3 Zeit (HH:MM)	#init=15:00]
[e#11		=Stuetzpunkt 3 Kelvin	#init=6000]
[e#12		=Stuetzpunkt 4 Zeit (HH:MM)	#init=18:30]
[e#13		=Stuetzpunkt 4 Kelvin	#init=4000]
[e#14		=Stuetzpunkt 5 Zeit (HH:MM)	#init=21:00]
[e#15		=Stuetzpunkt 5 Kelvin	#init=2700]

[a#1		=	Farbtemperatur			]
[a#2		=	0-100% (0-255)			]
[a#3		=	100-0% (255-0)			]
[a#4		=	Mired 153-555			]
[a#5		=	LBS Gesperrt			]

[v#1		=0						]

###[/DEF]###

###[HELP]###
Dieser Baustein berechnet die Farbtemperatur (Kelvin) anhand von 5 frei definierbaren Stuetzpunkten im Tagesverlauf mittels weicher Kosinus-Interpolation (S-Kurve zwischen den Punkten).

E1 = Trigger (beliebiges Telegramm, z.B. System-Uhrzeit Minute oder zyklischer Timer, startet die Berechnung zur aktuellen Serverzeit)
E2 = Alle Telegramme <> 0 stoppen die Berechnung in LBS (Baustein wird auch bei Manueller Farbwahl automatisch gestoppt)
E3 = Manuelle Farbwahl (Jedes Telegramm auf E3 stoppt die Berechnung in LBS und wird gerundet auf A1 ausgegeben. Zum Fortsetzen E2 = 0 senden)
E4 = Untere Kelvin-Grenze fuer die 0-255 Skalierung auf A2/A3 (entspricht 0 bzw. 255)
E5 = Obere Kelvin-Grenze fuer die 0-255 Skalierung auf A2/A3 (entspricht 255 bzw. 0)
E6 / E7   = Stuetzpunkt 1: Uhrzeit (Format HH:MM oder Dezimalstunde z.B. 6.5) und Ziel-Kelvin
E8 / E9   = Stuetzpunkt 2: Uhrzeit und Ziel-Kelvin
E10 / E11 = Stuetzpunkt 3: Uhrzeit und Ziel-Kelvin
E12 / E13 = Stuetzpunkt 4: Uhrzeit und Ziel-Kelvin
E14 / E15 = Stuetzpunkt 5: Uhrzeit und Ziel-Kelvin

Hinweise zu den Stuetzpunkten:
- Die Stuetzpunkte koennen in beliebiger Reihenfolge eingetragen werden, der Baustein sortiert sie automatisch chronologisch.
- Bleibt ein Zeit-Eingang leer, wird dieser Stuetzpunkt ignoriert (es koennen also auch nur 2, 3 oder 4 Punkte genutzt werden).
- Vor dem ersten Stuetzpunkt gilt dessen Kelvin-Wert; nach dem letzten Stuetzpunkt gilt dessen Kelvin-Wert.

A1 = Berechnete bzw. manuell vorgegebene Farbtemperatur in Kelvin (ganzzahlig)
A2 = Wert 0-255 zwischen E4 (0) und E5 (255)
A3 = Umgekehrt zu A2: 255-0 zwischen E4 (255) und E5 (0)
A4 = Mired-Wert zu A1 (Mired = 1.000.000 / Kelvin), begrenzt auf 153-555
A5 = LBS Gesperrt (0 = Berechnung aktiv, 1 = gesperrt)

Changelog:
==========
v0.1 - v0.9: Siehe Originalbaustein (Sonnenstands-Interpolation)
v1.0: Umbau auf zeitbasierte Stuetzpunkt-Interpolation (5 Punkte mit HH:MM Eingabe und weicher Kosinus-Ueberblendung)
###[/HELP]###


###[LBS]###
<?
function LB_LBSID($id) {
	if ($E=logic_getInputs($id)) {

		// Hilfsfunktion: Wandelt "HH:MM" oder Dezimalzahl in Dezimalstunden um
		$parseTime = function($val) {
			$val = trim((string)$val);
			if ($val === '') {
				return null;
			}
			if (strpos($val, ':') !== false) {
				$parts = explode(':', $val);
				$h = (int)$parts[0];
				$m = isset($parts[1]) ? (int)$parts[1] : 0;
				$s = isset($parts[2]) ? (int)$parts[2] : 0;
				return $h + ($m / 60) + ($s / 3600);
			}
			if (is_numeric($val)) {
				return (float)$val;
			}
			return null;
		};

		// E2: Stopp / Sperren
		if ($E[2]['refresh'] == 1) {
			if ($E[2]['value'] == 0) {
				logic_setVar($id, 1, 0);
			} else {
				logic_setVar($id, 1, 1);
			}
		}

		$Ausgabe = null;

		// E3: Manuelle Farbwahl
		if ($E[3]['refresh'] == 1) {
			logic_setVar($id, 1, 1);
			$Ausgabe = $E[3]['value'];
		}

		// Berechnung nur ausfuehren, wenn nicht gesperrt (v#1 == 0)
		if (logic_getVar($id, 1) == 0) {

			// Stuetzpunkte aus E6..E15 einsammeln
			$stuetzpunkte = array();
			$paare = array(
				array(6, 7),
				array(8, 9),
				array(10, 11),
				array(12, 13),
				array(14, 15)
			);

			foreach ($paare as $p) {
				$t = $parseTime($E[$p[0]]['value']);
				$k = $E[$p[1]]['value'];
				if ($t !== null && is_numeric($k)) {
					// Key als String nutzen, damit Floats bei ksort sauber bleiben
					$stuetzpunkte[(string)$t] = (float)$k;
				}
			}

			if (count($stuetzpunkte) > 0) {
				// Chronologisch nach Zeit sortieren
				uksort($stuetzpunkte, function($a, $b) {
					return ((float)$a <=> (float)$b);
				});

				$zeiten = array_map('floatval', array_keys($stuetzpunkte));
				$werte  = array_values($stuetzpunkte);
				$anzahl = count($zeiten);

				// Aktuelle Uhrzeit in Dezimalstunden
				$t_now = (int)date('G') + ((int)date('i') / 60) + ((int)date('s') / 3600);

				if ($t_now <= $zeiten[0]) {
					// Vor dem ersten Stuetzpunkt
					$Berechnung1 = $werte[0];
				} elseif ($t_now >= $zeiten[$anzahl - 1]) {
					// Nach dem letzten Stuetzpunkt
					$Berechnung1 = $werte[$anzahl - 1];
				} else {
					// Zwischen zwei Stuetzpunkten weich interpolieren
					$Berechnung1 = $werte[0];
					for ($i = 0; $i < $anzahl - 1; $i++) {
						if ($t_now >= $zeiten[$i] && $t_now <= $zeiten[$i + 1]) {
							$t1 = $zeiten[$i];
							$t2 = $zeiten[$i + 1];
							$k1 = $werte[$i];
							$k2 = $werte[$i + 1];

							if ($t2 == $t1) {
								$Berechnung1 = $k2;
							} else {
								$progress = ($t_now - $t1) / ($t2 - $t1);
								// Weiche Kosinus-Ueberblendung (verhindert harte Knicke)
								$factor = (1 - cos(M_PI * $progress)) / 2;
								$Berechnung1 = $k1 + ($k2 - $k1) * $factor;
							}
							break;
						}
					}
				}

				if ($Berechnung1 < 1) {
					$Berechnung1 = 1;
				}

				$Ausgabe = $Berechnung1;
			}
		}

		if ($Ausgabe !== null) {

			// A1: Farbtemperatur, ganzzahlig
			if (is_numeric($Ausgabe)) {
				$Ausgabe = round($Ausgabe);
			}
			logic_setOutput($id, 1, $Ausgabe);

			// A2 / A3: 0-255 bzw. 255-0 zwischen E4 (0) und E5 (255)
			$pMin = (float)$E[4]['value'];
			$pMax = (float)$E[5]['value'];
			$pBereich = $pMax - $pMin;

			if ($pBereich == 0) {
				$wert255 = 0;
			} else {
				$wert255 = ($Ausgabe - $pMin) / $pBereich * 255;
			}

			if ($wert255 < 0)   { $wert255 = 0; }
			if ($wert255 > 255) { $wert255 = 255; }

			$wert255 = round($wert255);

			logic_setOutput($id, 2, $wert255);       // 0-255
			logic_setOutput($id, 3, 255 - $wert255); // 255-0

			// A4: Mired = 1.000.000 / Kelvin, begrenzt auf 153..555
			if (!is_numeric($Ausgabe) || $Ausgabe <= 0) {
				$mired = 555;
			} else {
				$mired = 1000000 / $Ausgabe;
			}

			if ($mired < 153) { $mired = 153; }
			if ($mired > 555) { $mired = 555; }

			$mired = round($mired);

			logic_setOutput($id, 4, $mired);         // Mired 153-555
		}

		logic_setOutput($id, 5, logic_getVar($id, 1));
	}
}
?>
###[/LBS]###


###[EXEC]###
<?

?>
###[/EXEC]###
