###[DEF]###
[name		=Tageslichtberechnung V0.8]

[e#1		=Sonnenstand	]
[e#2		=Kelvin Temp bei Sonnenuntergang	#init=3000	]
[e#3		=max Kelvin	#init=6500]
[e#4		=min Kelvin	#init=2500]
[e#5		=Maximale Elevation in °	#init=65	]
[e#6		=Stopp	&ne;0 #init=0]
[e#7		=Manuelle Farbwahl	]

[a#1		=	Farbtemperatur			]
[a#2		=	0-255				]
[a#3		=	255-0				]
[a#4		=	150-500				]
[a#5		=	LBS Gesperrt			]

[v#1		=0						]

###[/DEF]###

###[HELP]###
E1 = Elevation
E2 = Gewünschte Kelvin Temp bei Sonnenuntergang
E3 = Kelvin Temp max
E4 = Kelvin Temp min
E5 = Maximale Elevation (Standortabhängig)
E6 = Alle Telegramme <> 0 stoppen die Berechnung in LBS (Baustein wird auch bei Manuelle Farbwahl automatisch gestoppt, bzw die Tageslichtberechnung wird ausgesetzt.)
E7 = Manuelle Farbwahl (Jede Telegramm am E7 Eingang stoppt die Berechnung in LBS, zum Starten muss auf E6 eine '0' geschrieben werden.)

	Alle Telegramme auf E7 werden auf Ausgang weitergeleitet (ganzzahlig gerundet).

A1 = Berechnete bzw. manuell vorgegebene Farbtemperatur
A2 = Wert 0-255 zwischen E4 und E3: 0 = Farbtemperatur von E4, 255 = Farbtemperatur von E3
A3 = Umgekehrt zu A2: 255 = Farbtemperatur von E3, 0 = Farbtemperatur von E4
A4 = Wert 150-500 zwischen E3 und E4: 150 = Farbtemperatur von E3, 500 = Farbtemperatur von E4
A5 = LBS Gesperrt (0 = Berechnung aktiv, 1 = gesperrt)

     A2, A3 und A4 beziehen sich immer auf den aktuell auf A1 ausgegebenen Wert.
     Alle Ausgänge werden begrenzt und auf ganze Zahlen gerundet (keine Nachkommastellen).
     A2 + A3 ergeben immer genau 255.

     Berechnung A1 (lineare Interpolation über die Elevation):
     A1 = (E3 - E2) / E5 * E1 + E2
     A1 wird auf den Bereich E4 (min) bis E3 (max) begrenzt.
     Ist E5 = 0 (keine maximale Elevation gesetzt), wird E2 ausgegeben.

Changelog:
==========
v0.1: Erste Version
v0.2: Erste veröffentlichte Version
v0.3: Hilfe überarbeitet
v0.4: Ausgänge A2 (0%-100%) und A3 (100%-0%) ergänzt (ganze Zahlen), "LBS Gesperrt" von A2 auf A4 verschoben
v0.5: A2/A3 geben statt Prozent nun 0-255 bzw. 255-0 aus
v0.6: Ausgang A4 (150-500) ergänzt, "LBS Gesperrt" von A4 auf A5 verschoben
v0.7: Alle Ausgänge werden auf ganze Zahlen gerundet (auch A1 und E7-Durchreichung)
v0.8: A1 wird auf E3 begrenzt (Obergrenze), Division durch 0 bei E5=0 abgefangen

###[/HELP]###


###[LBS]###
<?
function LB_LBSID($id) {
	if ($E=logic_getInputs($id)) {


			if ($E[6]['refresh'] == 1){
				if ($E[6]['value'] == 0){					
					logic_setVar($id,1,0);
					}else{					
					logic_setVar($id,1,1);
					}
			}

			$Ausgabe = null;

			if ($E[7]['refresh'] == 1){
				logic_setVar($id,1,1);
				$Ausgabe = $E[7]['value'];
			}

			if (logic_getVar($id,1)==0) {

				$Sonnenstand = $E[1]['value'];     // Eingang E1 / Sonnenstand

				$min= $E[2]['value'];     // Eingang E2 /  Kelvin bei Sonnenuntergang
				$max= $E[3]['value'];     // Eingang E3 / max Kelvim
				$minGrenze= $E[4]['value'];     // Eingang E4 / min Kelvin
				$maxElev= $E[5]['value'];     // 
				$manFarb= $E[7]['value'];     // 

				// E5 = 0 wuerde eine Division durch 0 ergeben -> E2 ausgeben
				if ($maxElev <= 0) {
					$Berechnung1= $min;
				}else{
					$Berechnung1= ($max-$min) / $maxElev * $Sonnenstand + $min;
				}

			
				if ($Berechnung1<1) {
					$Berechnung1=1;
				}

				// Begrenzung auf E4 (min) und E3 (max)
				if ($Berechnung1<$minGrenze) {
					$Berechnung1 = $minGrenze;
				}
				if ($Berechnung1>$max) {
					$Berechnung1 = $max;
				}

				$Ausgabe = $Berechnung1;
			}

			if ($Ausgabe !== null) {

				// A1: Farbtemperatur, ganzzahlig
				if (is_numeric($Ausgabe)) {
					$Ausgabe = round($Ausgabe);
				}
				logic_setOutput($id,1,$Ausgabe);

				// Skalierte Ausgänge, bezogen auf den aktuellen A1-Wert
				// A2 / A3: 0-255 bzw. 255-0 zwischen E4 (0) und E3 (255)
				// A4:      150-500 zwischen E3 (150) und E4 (500)
				$pMin = $E[4]['value'];     // 0 bzw. 500 entspricht der Farbtemperatur von E4
				$pMax = $E[3]['value'];     // 255 bzw. 150 entspricht der Farbtemperatur von E3
				$pBereich = $pMax - $pMin;

				if ($pBereich == 0) {
					$wert255 = 0;
					$wert500 = 500;
				}else{
					$wert255 = ($Ausgabe - $pMin) / $pBereich * 255;
					$wert500 = 500 + ($Ausgabe - $pMin) / $pBereich * (150 - 500);
				}

				if ($wert255 < 0)   { $wert255 = 0; }
				if ($wert255 > 255) { $wert255 = 255; }
				if ($wert500 < 150) { $wert500 = 150; }
				if ($wert500 > 500) { $wert500 = 500; }

				$wert255 = round($wert255);    // ganze Zahlen 0..255
				$wert500 = round($wert500);    // ganze Zahlen 150..500

				logic_setOutput($id,2,$wert255);           // 0-255
				logic_setOutput($id,3,255 - $wert255);     // 255-0
				logic_setOutput($id,4,$wert500);           // 150-500
			}

			logic_setOutput($id,5,logic_getVar($id,1));

		}
	}
?>
###[/LBS]###


###[EXEC]###
<?

?>
###[/EXEC]###
