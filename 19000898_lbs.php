###[DEF]###
[name		=Tageslichtberechnung V0.4]

[e#1		=Sonnenstand	]
[e#2		=Kelvin Temp bei Sonnenuntergang	#init=3000	]
[e#3		=max Kelvin	#init=6500]
[e#4		=min Kelvin	#init=2500]
[e#5		=Maximale Elevation in °	#init=65	]
[e#6		=Stopp	&ne;0 #init=0]
[e#7		=Manuelle Farbwahl	]

[a#1		=	Farbtemperatur			]
[a#2		=	0%-100%				]
[a#3		=	100%-0%				]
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
A2 = Prozentwert zwischen E4 und E3: 0% = Farbtemperatur von E4, 100% = Farbtemperatur von E3
A3 = Umgekehrt zu A2: 0% = Farbtemperatur von E3, 100% = Farbtemperatur von E4
     (A2 und A3 beziehen sich immer auf den aktuell auf A1 ausgegebenen Wert.
      Werte werden auf 0..100 begrenzt und auf ganze Zahlen gerundet.
      A2 + A3 ergeben immer genau 100.)
A4 = LBS Gesperrt (0 = Berechnung aktiv, 1 = gesperrt)

Changelog:
==========
v0.1: Erste Version
v0.2: Erste veröffentlichte Version
v0.3: Hilfe überarbeitet
v0.4: Ausgänge A2 (0%-100%) und A3 (100%-0%) ergänzt (ganze Zahlen), "LBS Gesperrt" von A2 auf A4 verschoben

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

			// A2 / A3: Prozentwerte relativ zwischen E4 (0%) und E3 (100%)
			if ($Ausgabe !== null) {
				$pMin = $E[4]['value'];     // 0% entspricht der Farbtemperatur von E4
				$pMax = $E[3]['value'];     // 100% entspricht der Farbtemperatur von E3
				$pBereich = $pMax - $pMin;

				if ($pBereich == 0) {
					$prozent = 0;
				}else{
					$prozent = ($Ausgabe - $pMin) / $pBereich * 100;
				}

				if ($prozent < 0) { $prozent = 0; }
				if ($prozent > 100) { $prozent = 100; }

				$prozent = round($prozent);    // ganze Zahlen 0..100

				logic_setOutput($id,2,$prozent);           // 0%-100%
				logic_setOutput($id,3,100 - $prozent);     // 100%-0%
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
