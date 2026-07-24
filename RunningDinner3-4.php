<?php

class RunningDinnerApp {
    private int $parPrBord;
    private array $retter = ['Forret', 'Hovedret', 'Dessert'];

    public function __construct(int $parPrBord = 4) {
        $this->parPrBord = $parPrBord;
    }

    /**
     * Validerer om antal par og værter går op, og om minimumskravene er overholdt.
     */
    public function validerTilmeldte(int $antalPar, int $antalVaerter): array {
        $fejl = [];
        $pkr = $this->parPrBord;

        // Tjek absolut matematisk minimum (Duehulsprincippet)
        $minKrav = ($pkr === 4) ? 16 : 9;
        if ($antalPar < $minKrav) {
            $fejl[] = "For at undgå at par møder hinanden to gange, kræver konceptet minimum $minKrav par, når der sidder $pkr par ved hvert bord.";
        }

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
     */
    public function genererSchema(int $antalPar): array {
        $antalBorde = (int)($antalPar / $this->parPrBord);
        $maxForsog = 2000;

        for ($forsog = 0; $forsog < $maxForsog; $forsog++) {
            $schema = $this->proevTilfaeldigRute($antalPar, $antalBorde);
            if ($schema !== null) {
                return $schema; // Succes! Vi fandt en valid sammensætning.
            }
        }

        throw new Exception("Kunne ikke finde en køreplan der overholder alle regler. Prøv at klikke 'Generer' igen, eller juster antallet af par.");
    }

    private function proevTilfaeldigRute(int $antalPar, int $antalBorde): ?array {
        $schema = [];
        $moedtePar = [];
        $besoegteBorde = [];

        for ($r = 0; $r < count($this->retter); $r++) {
            $schema[$r] = array_fill(0, $antalBorde, []);

            $parListe = range(1, $antalPar);
            shuffle($parListe);

            if (!$this->fordelRetTilfaeldigt($r, 0, $schema, $moedtePar, $besoegteBorde, $antalBorde, $parListe)) {
                return null;
            }
        }

        return $schema;
    }

    private function fordelRetTilfaeldigt(int $ret, int $parIndex, array &$schema, array &$moedtePar, array &$besoegteBorde, int $antalBorde, array &$parListe): bool {
        if ($parIndex >= count($parListe)) {
            return true;
        }

        $par = $parListe[$parIndex];
        $borde = range(0, $antalBorde - 1);
        shuffle($borde);

        foreach ($borde as $bord) {
            if (count($schema[$ret][$bord]) < $this->parPrBord && $this->erPlaceringGyldig($par, $ret, $bord, $schema, $moedtePar, $besoegteBorde)) {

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

                if ($this->fordelRetTilfaeldigt($ret, $parIndex + 1, $schema, $moedtePar, $besoegteBorde, $antalBorde, $parListe)) {
                    return true;
                }

                array_pop($schema[$ret][$bord]);
                unset($besoegteBorde[$par][$ret][$bord]);
                foreach ($tilfoejetMoeder as $m) {
                    unset($moedtePar[$par][$m]);
                    unset($moedtePar[$m][$par]);
                }
            }
        }

        return false;
    }

    private function erPlaceringGyldig(int $par, int $ret, int $bord, array $schema, array $moedtePar, array $besoegteBorde): bool {
        for ($r = 0; $r < $ret; $r++) {
            if (isset($besoegteBorde[$par][$r][$bord])) {
                return false;
            }
        }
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

$step = $_POST['step'] ?? 1;
$fejl = [];

$parPrBord = (int)($_POST['par_pr_bord'] ?? 4); // Standard er 4 par pr. bord
$app = new RunningDinnerApp($parPrBord);

$antalPar = (int)($_POST['antal_par'] ?? ($parPrBord === 4 ? 16 : 9));
$antalVaerter = (int)($_POST['antal_vaerter'] ?? (int)ceil($antalPar / $parPrBord));
$vaerterData = $_POST['vaerter'] ?? [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($step == 2) {
        $fejl = $app->validerTilmeldte($antalPar, $antalVaerter);
        if (empty($fejl) && empty($vaerterData)) {
            for ($i = 0; $i < $antalVaerter; $i++) {
                $vaerterData[$i] = ['navn' => '', 'adresse' => ''];
            }
        } elseif (!empty($fejl)) {
            $step = 1; // Gå tilbage hvis der er valideringsfejl
        }
    } elseif ($step == 3) {
        try {
            $schema = $app->genererSchema($antalPar);

            $parRute = [];
            foreach ($schema as $retIdx => $borde) {
                foreach ($borde as $vaertIdx => $parListe) {
                    foreach ($parListe as $parId) {
                        $parRute[$parId][$retIdx] = $vaertIdx;
                    }
                }
            }
            ksort($parRute); // Sorterer arrayet efter par ID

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
        select, input[type="text"], input[type="number"] { width: 100%; max-width: 400px; padding: 8px; border: 1px solid #ccc; border-radius: 4px; }
        .fejl { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; padding: 12px; border-radius: 4px; margin-bottom: 20px; }
        button { background: #0056b3; color: white; border: none; padding: 10px 20px; border-radius: 4px; cursor: pointer; font-size: 16px; margin-top: 10px; }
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
                <ul style="margin: 0; padding-left: 20px;">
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
            <h2>1. Vælg opsætning og tilmeldte</h2>
            <form method="post">
                <input type="hidden" name="step" value="2">

                <div class="form-group">
                    <label for="par_pr_bord">Bordsstørrelse (Antal par pr. vært):</label>
                    <select id="par_pr_bord" name="par_pr_bord">
                        <option value="4" <?= $parPrBord == 4 ? 'selected' : '' ?>>4 par pr. bord (inkl. evt. værtspar)</option>
                        <option value="3" <?= $parPrBord == 3 ? 'selected' : '' ?>>3 par pr. bord (inkl. evt. værtspar)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="antal_par">Antal tilmeldte par i alt:</label>
                    <input type="number" id="antal_par" name="antal_par" value="<?= $antalPar ?>" min="9" required>
                    <small style="display:block; color:#666;">Skal kunne deles med bordsstørrelsen (fx 9, 12, 15, 16, 20...)</small>
                </div>

                <div class="form-group">
                    <label for="antal_vaerter">Antal tilmeldte værter i alt:</label>
                    <input type="number" id="antal_vaerter" name="antal_vaerter" value="<?= $antalVaerter ?>" min="3" required>
                </div>

                <button type="submit">Næste: Indtast værter &rarr;</button>
            </form>
        </div>
    <?php endif; ?>

    <!-- TRIN 2: INDTAST VÆRTERNAS OPPLYSNINGER -->
    <?php if ($step == 2): ?>
        <div class="card no-print">
            <h2>2. Indtast navne og adresser på værterne</h2>
            <form method="post">
                <input type="hidden" name="step" value="3">
                <input type="hidden" name="antal_par" value="<?= $antalPar ?>">
                <input type="hidden" name="antal_vaerter" value="<?= $antalVaerter ?>">
                <input type="hidden" name="par_pr_bord" value="<?= $parPrBord ?>"> <!-- Sender valget videre -->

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

                <button type="submit">Generer køreplan og print &rarr;</button>
                <br><br>
                <a href="?">Fortryd og start forfra</a>
            </form>
        </div>
    <?php endif; ?>

    <!-- TRIN 3: VISNING AF KØREPLAN OG PRINT-SEDLER -->
    <?php if ($step == 3): ?>
        <div class="no-print">
            <button onclick="window.print()">Print Køreplan & Sedler</button>
            <a href="?" style="margin-left: 15px;">Start forfra</a>
            <hr>
        </div>

        <!-- ARRANGØROVERSIGT -->
        <h2>Arrangøroversigt (Fortrolig)</h2>
        <p>Overblik over <?= $antalPar ?> par fordelt hos <?= $antalVaerter ?> værter (<?= $parPrBord ?> par pr. bord).</p>
        <table>
            <thead>
                <tr>
                    <th>Par ID</th>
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

        <!-- 1: STARTKUVERTER TIL ARRANGØREN -->
        <h2>1. Start-kuverter (Udleveres af arrangøren i starten)</h2>
        <p><em>Disse udleveres til parrene ved start. De fortæller, hvor parret skal spise forret.</em></p>

        <?php foreach ($parRute as $parId => $rute):
            $startVaertIdx = $rute[0];
            $startVaert = $vaerterData[$startVaertIdx];
        ?>
            <div class="seddel">
                <p><strong>TIL: Par #<?= $parId ?></strong></p>
                <p>Velkommen til Running Dinner! I skal starte med <strong>Forret</strong> hos:</p>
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

        foreach ($schema as $retIdx => $borde):
            if ($retIdx >= 2) continue;

            $retNavn = $retter[$retIdx];
            $naesteRetNavn = $retter[$retIdx + 1];
        ?>
            <h3>Kuverter der skal åbnes efter: <?= htmlspecialchars($retNavn) ?></h3>

            <?php foreach ($borde as $vaertIdx => $parListe): ?>
                <?php $nuvaerendeVaert = $vaerterData[$vaertIdx]; ?>

                <div style="border: 1px solid #999; padding: 15px; margin-bottom: 20px;">
                    <h4 style="margin-top: 0;">
                        Mappe/Kuverter til Vært: <?= htmlspecialchars($nuvaerendeVaert['navn']) ?>
                    </h4>
                    <p><small>Udleveres til gæsterne, når de er færdige med <?= htmlspecialchars(mb_strtolower($retNavn)) ?>en:</small></p>

                    <?php foreach ($parListe as $parId): ?>
                        <?php
                        $naesteVaertIdx = $parRute[$parId][$retIdx + 1];
                        $naesteVaert = $vaerterData[$naesteVaertIdx];
                        ?>
                        <div class="seddel">
                            <p><strong>TIL: Par #<?= $parId ?></strong></p>
                            <p>I skal videre til <strong><?= htmlspecialchars($naesteRetNavn) ?></strong> hos:</p>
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
