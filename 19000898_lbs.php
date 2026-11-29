###[DEF]###
[name		=Tageslichtberechnung V0.5]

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
[a#4		=	LBS Gesperrt			]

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

	Alle Telegramme auf E7 werden immer 1 zu 1 auf Ausgang weitergeleitet.

A1 = Berechnete bzw. manuell vorgegebene Farbtemperatur
A2 = Wert 0-255 zwischen E4 und E3: 0 = Farbtemperatur von E4, 255 = Farbtemperatur von E3
A3 = Umgekehrt zu A2: 255 = Farbtemperatur von E3, 0 = Farbtemperatur von E4
     (A2 und A3 beziehen sich immer auf den aktuell auf A1 ausgegebenen Wert.
      Werte werden auf 0..255 begrenzt und auf ganze Zahlen gerundet.
      A2 + A3 ergeben immer genau 255.)
A4 = LBS Gesperrt (0 = Berechnung aktiv, 1 = gesperrt)

Changelog:
==========
v0.1: Erste Version
v0.2: Erste veröffentlichte Version
v0.3: Hilfe überarbeitet
v0.4: Ausgänge A2 (0%-100%) und A3 (100%-0%) ergänzt (ganze Zahlen), "LBS Gesperrt" von A2 auf A4 verschoben
v0.5: A2/A3 geben statt Prozent nun 0-255 bzw. 255-0 aus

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
				logic_setOutput($id,1,$Ausgabe);
			}

			if (logic_getVar($id,1)==0) {

				$Sonnenstand = $E[1]['value'];     // Eingang E1 / Sonnenstand

				$min= $E[2]['value'];     // Eingang E2 /  Kelvin bei Sonnenuntergang
				$max= $E[3]['value'];     // Eingang E3 / max Kelvim
				$minGrenze= $E[4]['value'];     // Eingang E4 / min Kelvin
				$maxElev= $E[5]['value'];     // 
				$manFarb= $E[7]['value'];     // 

				$Berechnung1= ($max-$min) / $maxElev * $Sonnenstand + $min;

			
				if ($Berechnung1<1) {
					$Berechnung1=1;
				}

				if ($Berechnung1<$minGrenze) {
					$Ausgabe = $minGrenze;
				}else{
					$Ausgabe = $Berechnung1;
				}

				logic_setOutput($id,1,$Ausgabe);
			}

			// A2 / A3: 0-255 bzw. 255-0 relativ zwischen E4 (0) und E3 (255)
			if ($Ausgabe !== null) {
				$pMin = $E[4]['value'];     // 0 entspricht der Farbtemperatur von E4
				$pMax = $E[3]['value'];     // 255 entspricht der Farbtemperatur von E3
				$pBereich = $pMax - $pMin;

				if ($pBereich == 0) {
					$wert256 = 0;
				}else{
					$wert256 = ($Ausgabe - $pMin) / $pBereich * 255;
				}

				if ($wert256 < 0) { $wert256 = 0; }
				if ($wert256 > 255) { $wert256 = 255; }

				$wert256 = round($wert256);    // ganze Zahlen 0..255

				logic_setOutput($id,2,$wert256);           // 0-255
				logic_setOutput($id,3,255 - $wert256);     // 255-0
			}

			logic_setOutput($id,4,logic_getVar($id,1));

		}
	}
?>
###[/LBS]###


###[EXEC]###
<?

?>
###[/EXEC]###
