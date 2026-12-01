###[DEF]###
[name		=Tageslichtberechnung V0.9]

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
[a#4		=	Mired 153-555			]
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

A1 = Berechnete bzw. manuell vorgegebene Farbtemperatur in Kelvin
A2 = Wert 0-255 zwischen E4 und E3: 0 = Farbtemperatur von E4, 255 = Farbtemperatur von E3
A3 = Umgekehrt zu A2: 255 = Farbtemperatur von E3, 0 = Farbtemperatur von E4
A4 = Mired-Wert zu A1 (Mired = 1.000.000 / Kelvin), begrenzt auf 153-555
A5 = LBS Gesperrt (0 = Berechnung aktiv, 1 = gesperrt)

     A2, A3 und A4 beziehen sich immer auf den aktuell auf A1 ausgegebenen Wert.
     Alle Ausgänge werden begrenzt und auf ganze Zahlen gerundet (keine Nachkommastellen).
     A2 + A3 ergeben immer genau 255.

     Berechnung A1 (lineare Interpolation über die Elevation):
     A1 = (E3 - E2) / E5 * E1 + E2
     A1 wird auf den Bereich E4 (min) bis E3 (max) begrenzt.
     Ist E5 = 0 (keine maximale Elevation gesetzt), wird E2 ausgegeben.

     Mired-Bereiche (A4):
     Kaltweiss / Tageslicht      153-200   (5.000-6.500 K)  Arbeitszimmer, Konzentration
     Neutralweiss                250-300   (3.300-4.000 K)  Kueche, Bad, Flur
     Warmweiss                   330-370   (2.700-3.000 K)  Wohnzimmer, Schlafzimmer
     Extra Warmweiss / Kerze     450-500+  (1.800-2.200 K)  Gepflegte Abendbeleuchtung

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
v0.9: A4 gibt nun Mired (153-555) statt linearer Skalierung 150-500 aus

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
				$pMin = $E[4]['value'];     // 0 entspricht der Farbtemperatur von E4
				$pMax = $E[3]['value'];     // 255 entspricht der Farbtemperatur von E3
				$pBereich = $pMax - $pMin;

				if ($pBereich == 0) {
					$wert255 = 0;
				}else{
					$wert255 = ($Ausgabe - $pMin) / $pBereich * 255;
				}

				if ($wert255 < 0)   { $wert255 = 0; }
				if ($wert255 > 255) { $wert255 = 255; }

				$wert255 = round($wert255);    // ganze Zahlen 0..255

				logic_setOutput($id,2,$wert255);           // 0-255
				logic_setOutput($id,3,255 - $wert255);     // 255-0

				// A4: Mired = 1.000.000 / Kelvin, begrenzt auf 153..555
				if (!is_numeric($Ausgabe) || $Ausgabe <= 0) {
					$mired = 555;
				}else{
					$mired = 1000000 / $Ausgabe;
				}

				if ($mired < 153) { $mired = 153; }
				if ($mired > 555) { $mired = 555; }

				$mired = round($mired);    // ganze Zahlen 153..555

				logic_setOutput($id,4,$mired);             // Mired 153-555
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
