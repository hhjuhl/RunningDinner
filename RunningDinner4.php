<?php

class RunningDinnerApp {
    private int $parPrBord = 4;
    private array $retter = ['Forret', 'Hovedret', 'Dessert'];

    /**
     * Validerer om antal par og værter går op.
     */
    public function validerTilmeldte(int $antalPar, int $antalVaerter): array {
        $fejl = [];
        $pkr = $this->parPrBord;

        if ($antalPar % $pkr !== 0) {
            $forventet = (int)(ceil($antalPar / $pkr) * $pkr);
            $fejl[] = "Antal tilmeldte par ($antalPar) skal gå op med $pkr. Nærmeste fungerende antal er $forventet par.";
        }

        $paakraevetVaerterPrRet = $antalPar / $pkr;
        if ($antalVaerter < $paakraevetVaerterPrRet) {
            $fejl[] = "Der skal bruges mindst $paakraevetVaerterPrRet værter pr. ret til $antalPar par. Du har angivet $antalVaerter værter.";
        }

        return $fejl;
    }

    /**
     * Genererer en gyldig køreplan via randomiserede forsøg (Las Vegas algoritme).
     * Undgår server-timeout ved at starte forfra i stedet for at grave sig ned i blindgyder.
     */
    public function genererSchema(int $antalPar): array {
        $antalBorde = (int)($antalPar / $this->parPrBord);
        $maxForsog = 2000; // Tillader mange lynhurtige forsøg

        for ($forsog = 0; $forsog < $maxForsog; $forsog++) {
            $schema = $this->proevTilfaeldigRute($antalPar, $antalBorde);
            if ($schema !== null) {
                return $schema; // Succes! Vi fandt en valid sammensætning.
            }
        }

        throw new Exception("Kunne ikke finde en køreplan der overholder alle regler. Dette kan ske, hvis matematikken for det valgte antal par simpelthen ikke kan gå op uden at folk møder hinanden to gange.");
    }

    private function proevTilfaeldigRute(int $antalPar, int $antalBorde): ?array {
        $schema = [];
        $moedtePar = [];
        $besoegteBorde = [];

        for ($r = 0; $r < count($this->retter); $r++) {
            $schema[$r] = array_fill(0, $antalBorde, []);

            // Randomiser rækkefølgen af par, før de fordeles
            $parListe = range(1, $antalPar);
            shuffle($parListe);

            // Prøv at fordele parrene for denne ene ret
            if (!$this->fordelRetTilfaeldigt($r, 0, $schema, $moedtePar, $besoegteBorde, $antalBorde, $parListe)) {
                return null; // Blindgyde ramt - kassér hele køreplanen og start forfra
            }
        }

        return $schema;
    }

    private function fordelRetTilfaeldigt(int $ret, int $parIndex, array &$schema, array &$moedtePar, array &$besoegteBorde, int $antalBorde, array &$parListe): bool {
        // Hvis alle par i listen er placeret, er retten færdig
        if ($parIndex >= count($parListe)) {
            return true;
        }

        $par = $parListe[$parIndex];

        // Prøv bordene i en tilfældig rækkefølge
        $borde = range(0, $antalBorde - 1);
        shuffle($borde);

        foreach ($borde as $bord) {
            if (count($schema[$ret][$bord]) < $this->parPrBord && $this->erPlaceringGyldig($par, $ret, $bord, $schema, $moedtePar, $besoegteBorde)) {

                // Foretag midlertidig placering
                $schema[$ret][$bord][] = $par;
                $besoegteBorde[$par][$ret][$bord] = true;

                $tilfoejetMoeder = [];
                foreach ($schema[$ret][$bord] as $eksisterendePar) {
                    if ($eksisterendePar !== $par) {
                        $moedtePar[$par][$eksisterendePar] = true;
                        $moedtePar[$eksisterendePar][$par] = true;
                        $tilfoejetMoeder[] = $eksisterendePar;
                    }
                }

                // Gå videre til næste par
                if ($this->fordelRetTilfaeldigt($ret, $parIndex + 1, $schema, $moedtePar, $besoegteBorde, $antalBorde, $parListe)) {
                    return true;
                }

                // Backtrack: Fortryd placeringen, hvis resten af kabalen ikke gik op
                array_pop($schema[$ret][$bord]);
                unset($besoegteBorde[$par][$ret][$bord]);
                foreach ($tilfoejetMoeder as $m) {
                    unset($moedtePar[$par][$m]);
                    unset($moedtePar[$m][$par]);
                }
            }
        }

        return false; // Parret kunne ikke placeres ved noget bord (blindgyde)
    }

    private function erPlaceringGyldig(int $par, int $ret, int $bord, array $schema, array $moedtePar, array $besoegteBorde): bool {
        // Må ikke have været hos denne vært før (undtagen hvis der er færre værter end retter)
        for ($r = 0; $r < $ret; $r++) {
            if (isset($besoegteBorde[$par][$r][$bord])) {
                return false;
            }
        }

        // Må ikke have mødt nogen af de eksisterende par ved bordet før
        foreach ($schema[$ret][$bord] as $eksisterendePar) {
            if (isset($moedtePar[$par][$eksisterendePar])) {
                return false;
            }
        }

        return true;
    }
}

// --------------------------------------------------------------------------
// LOGIK TIL HÅNDTERING AF FORMULAR/DATA
// --------------------------------------------------------------------------

$app = new RunningDinnerApp();
$step = $_POST['step'] ?? 1;
$fejl = [];

$antalPar = (int)($_POST['antal_par'] ?? 12);
$antalVaerter = (int)($_POST['antal_vaerter'] ?? 3);
$vaerterData = $_POST['vaerter'] ?? [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($step == 2) {
        // Valider basisdata
        $fejl = $app->validerTilmeldte($antalPar, $antalVaerter);
        if (empty($vaerterData)) {
            // Generer tomme felter til oprettelse af værter
            for ($i = 0; $i < $antalVaerter; $i++) {
                $vaerterData[$i] = ['navn' => '', 'adresse' => ''];
            }
        }
    } elseif ($step == 3) {
        // Generer køreplan
        try {
            $schema = $app->genererSchema($antalPar);

            // Kortlæg parrenes ruter i forhold til vært-index
            $parRute = []; // $parRute[par_id][ret_index] = vaert_index
            foreach ($schema as $retIdx => $borde) {
                foreach ($borde as $vaertIdx => $parListe) {
                    foreach ($parListe as $parId) {
                        $parRute[$parId][$retIdx] = $vaertIdx;
                    }
                }
            }
            ksort($parRute);
        } catch (Exception $e) {
            $fejl[] = $e->getMessage();
            $step = 2;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="da">
<head>
    <meta charset="UTF-8">
    <title>Running Dinner Generator</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; margin: 30px; color: #222; }
        h1, h2, h3 { color: #111; }
        .card { background: #f9f9f9; border: 1px solid #ddd; padding: 20px; border-radius: 6px; margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input[type="text"], input[type="number"] { width: 100%; max-width: 400px; padding: 8px; border: 1px solid #ccc; border-radius: 4px; }
        .fejl { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; padding: 12px; border-radius: 4px; margin-bottom: 20px; }
        button { background: #0056b3; color: white; border: none; padding: 10px 20px; border-radius: 4px; cursor: pointer; font-size: 16px; }
        button:hover { background: #003d80; }

        table { border-collapse: collapse; width: 100%; margin: 15px 0; }
        th, td { border: 1px solid #ccc; padding: 8px 12px; text-align: left; }
        th { background-color: #eee; }

        .seddel {
            border: 2px dashed #444;
            padding: 15px;
            margin: 15px 0;
            background: #fff;
            page-break-inside: avoid;
        }

        @media print {
            .no-print { display: none !important; }
            .page-break { page-break-after: always; }
            body { margin: 0; }
        }
    </style>
</head>
<body>

    <div class="no-print">
        <h1>Running Dinner Generator</h1>
        <?php if (!empty($fejl)): ?>
            <div class="fejl">
                <ul>
                    <?php foreach ($fejl as $f): ?>
                        <li><?= htmlspecialchars($f) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>

    <!-- TRIN 1: INDTAST ANTAL PAR OG VÆRTER -->
    <?php if ($step == 1): ?>
        <div class="card no-print">
            <h2>1. Vælg antal tilmeldte</h2>
            <form method="post">
                <input type="hidden" name="step" value="2">
                <div class="form-group">
                    <label for="antal_par">Antal tilmeldte par i alt:</label>
                    <input type="number" id="antal_par" name="antal_par" value="<?= $antalPar ?>" step="4" min="16" required>
                    <small style="display:block; color:#666;">Skal gå op i 4 (f.eks. 16, 20, 24, 28...)</small>
                </div>
                <div class="form-group">
                    <label for="antal_vaerter">Antal tilmeldte værter i alt:</label>
                    <input type="number" id="antal_vaerter" name="antal_vaerter" value="<?= max(3, $antalPar / 4) ?>" min="4" required>
                    <small style="display:block; color:#666;">Der skal bruges minimum <?= (int)ceil($antalPar / 4) ?> værter pr. ret.</small>
                </div>
                <button type="submit">Næste: Indtast oplysninger om værter &rarr;</button>
            </form>
        </div>
    <?php endif; ?>

    <!-- TRIN 2: INDTAST VÆRTERNES OPLYSNINGER -->
    <?php if ($step == 2): ?>
        <div class="card no-print">
            <h2>2. Indtast navne og adresser på værterne</h2>
            <form method="post">
                <input type="hidden" name="step" value="3">
                <input type="hidden" name="antal_par" value="<?= $antalPar ?>">
                <input type="hidden" name="antal_vaerter" value="<?= $antalVaerter ?>">

                <?php for ($i = 0; $i < $antalVaerter; $i++): ?>
                    <div style="border-bottom: 1px solid #ccc; padding-bottom: 10px; margin-bottom: 10px;">
                        <strong>Vært #<?= $i + 1 ?></strong>
                        <div class="form-group">
                            <label>Navn(e):</label>
                            <input type="text" name="vaerter[<?= $i ?>][navn]" value="<?= htmlspecialchars($vaerterData[$i]['navn'] ?? 'Vært ' . ($i + 1)) ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Adresse:</label>
                            <input type="text" name="vaerter[<?= $i ?>][adresse]" value="<?= htmlspecialchars($vaerterData[$i]['adresse'] ?? 'Vejnavn ' . ($i + 1)) ?>" required>
                        </div>
                    </div>
                <?php endfor; ?>

                <button type="submit">Generér køreplan og print &rarr;</button>
            </form>
        </div>
    <?php endif; ?>

    <!-- TRIN 3: VISNING AF KØREPLAN OG PRINT-SEDLER -->
    <?php if ($step == 3): ?>
        <div class="no-print">
            <button onclick="window.print()">Udskriv køreplan & kuvertsedler</button>
            <a href="" style="margin-left: 15px;">Start forfra</a>
            <hr>
        </div>

        <!-- ARRANGØROVERSIGT -->
        <h2>Arrangøroversigt (Fortrolig)</h2>
        <table>
            <thead>
                <tr>
                    <th>Par-nr.</th>
                    <th>1. Forret</th>
                    <th>2. Hovedret</th>
                    <th>3. Dessert</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($parRute as $parId => $rute): ?>
                    <tr>
                        <td><strong>Par #<?= $parId ?></strong></td>
                        <?php foreach ($rute as $retIdx => $vIdx): ?>
                            <td>
                                <strong><?= htmlspecialchars($vaerterData[$vIdx]['navn']) ?></strong><br>
                                <small><?= htmlspecialchars($vaerterData[$vIdx]['adresse']) ?></small>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="page-break"></div>

       <div class="page-break"></div>

        <!-- 1: STARTKUVERTER TIL ARRANGØREN -->
        <h2>1. Start-kuverter (Udleveres af arrangøren i starten)</h2>
        <p><em>Disse udleveres til parrene ved start. De fortæller, hvor parret skal spise forret.</em></p>

        <?php foreach ($parRute as $parId => $rute):
            $startVaertIdx = $rute[0];
            $startVaert = $vaerterData[$startVaertIdx];
        ?>
            <div class="seddel">
                <p><strong>Kære Par #<?= $parId ?></strong></p>
                <p>Velkommen til Running Dinner! I skal starte med <strong>forret</strong> hos:</p>
                <p style="font-size: 1.2em; margin-left: 10px;">
                    <strong><?= htmlspecialchars($startVaert['navn']) ?></strong><br>
                    <?= htmlspecialchars($startVaert['adresse']) ?>
                </p>
            </div>
        <?php endforeach; ?>

        <div class="page-break"></div>

        <!-- 2: VÆRTSKUVERTER TIL UNDERVEJS -->
        <h2>2. Værts-kuverter (Udleveres af værterne)</h2>
        <p><em>Særskilte sedler som værterne skal have på forhånd og udlevere til gæsteparrene ved afslutningen af hver ret.</em></p>

        <?php
        // Definer retterne lokalt i HTML-visningen
        $retter = ['Forret', 'Hovedret', 'Dessert'];

        // Generer kuverter grupperet efter den vært, der skal udlevere sedlen
        foreach ($schema as $retIdx => $borde):
            // Hvis det er sidste ret (Dessert), skal der ikke udleveres instruktioner om næste sted
            if ($retIdx >= 2) continue;

            $retNavn = $retter[$retIdx];
            $naesteRetNavn = $retter[$retIdx + 1];
        ?>
            <h3>Kuverter der skal udleveres efter <?= htmlspecialchars(mb_strtolower($retNavn)) ?>ten</h3>

            <?php foreach ($borde as $vaertIdx => $parListe): ?>
                <?php $nuvaerendeVaert = $vaerterData[$vaertIdx]; ?>

                <div style="border: 1px solid #999; padding: 15px; margin-bottom: 20px;">
                    <h4 style="margin-top: 0;">
                        Mappe/Kuverter til Vært: <?= htmlspecialchars($nuvaerendeVaert['navn']) ?>
                    </h4>
                    <p><small>Udleveres til gæsterne, når de er færdige med <?= htmlspecialchars(mb_strtolower($retNavn)) ?>ten:</small></p>

                    <?php foreach ($parListe as $parId): ?>
                        <?php
                        // Find hvor dette specifikke par skal hen i NÆSTE ret
                        $naesteVaertIdx = $parRute[$parId][$retIdx + 1];
                        $naesteVaert = $vaerterData[$naesteVaertIdx];
                        ?>
                        <div class="seddel">
                            <p><strong>TIL: Par #<?= $parId ?></strong></p>
                            <p>I skal videre til <strong><?= htmlspecialchars(mb_strtolower($naesteRetNavn) ?></strong> hos:</p>
                            <p style="font-size: 1.2em; margin-left: 10px;">
                                <strong><?= htmlspecialchars($naesteVaert['navn']) ?></strong><br>
                                <?= htmlspecialchars($naesteVaert['adresse']) ?>
                            </p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>

            <div class="page-break"></div>
        <?php endforeach; ?>
    <?php endif; ?>

</body>
</html>
