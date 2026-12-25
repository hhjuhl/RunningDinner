<?php

session_start();

// Skrifttyper til udskriftssedler
$skrifttyper = [
    'System-UI' => '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif',
    'Arial'   => 'Arial, sans-serif',
    'Garamond' => 'Garamond, serif',
    'Georgia' => 'Georgia, serif',
    'Times'   => "'Times New Roman', Times, serif",
    'Verdana' => 'Verdana, Geneva, sans-serif',
    'Cursive'  => "Cursive, sans-serif",
    'Fantasy'  => "Fantasy, sans-serif",
];
$skrifttype_standard = 'System-UI';

class RunningDinnerApp
{
    private int $gaesteParPrVaert;
    private array $retter = ['Forret', 'Hovedret', 'Dessert'];

    public function __construct(int $gaesteParPrVaert)
    {
        $this->gaesteParPrVaert = $gaesteParPrVaert;
    }

    /**
     * Validerer om antal par og værter går op.
     */
    public function validerTilmeldte(int $antalPar, int $antalVaerter): array
    {
        $fejl = [];
        $pkr = $this->gaesteParPrVaert;

        if ($antalPar % $pkr !== 0) {
            $forventet = (int)(ceil($antalPar / $pkr) * $pkr);
            $fejl[] = "Antal tilmeldte par ($antalPar) skal gå op med $pkr gæstepar pr. vært. Nærmeste fungerende antal er $forventet par.";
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
    public function genererSchema(int $antalPar): array
    {
        $antalBorde = (int)($antalPar / $this->gaesteParPrVaert);
        $maxForsog = 1000;

        for ($forsog = 0; $forsog < $maxForsog; $forsog++) {
            $schema = $this->proevTilfaeldigRute($antalPar, $antalBorde);
            if ($schema !== null) {
                return $schema; // Succes!
            }
        }

        throw new Exception("Kunne ikke finde en køreplan der overholder alle regler. Prøv at klikke 'Generér' igen.");
    }

    private function proevTilfaeldigRute(int $antalPar, int $antalBorde): ?array
    {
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

    private function fordelRetTilfaeldigt(int $ret, int $parIndex, array &$schema, array &$moedtePar, array &$besoegteBorde, int $antalBorde, array &$parListe): bool
    {
        if ($parIndex >= count($parListe)) {
            return true;
        }

        $par = $parListe[$parIndex];
        $borde = range(0, $antalBorde - 1);
        shuffle($borde);

        foreach ($borde as $bord) {
            if (count($schema[$ret][$bord]) < $this->gaesteParPrVaert && $this->erPlaceringGyldig($par, $ret, $bord, $schema, $moedtePar, $besoegteBorde)) {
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

    private function erPlaceringGyldig(int $par, int $ret, int $bord, array $schema, array $moedtePar, array $besoegteBorde): bool
    {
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

// Initialisér CSRF-token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Validér CSRF-token ved POST-anmodning
$token = $_POST['csrf_token'] ?? '';
$tokenGyldigt = is_string($token) && hash_equals($_SESSION['csrf_token'], $token);

$step = (int)($_POST['step'] ?? 1);
if (!in_array($step, [1, 2, 3], true)) {
    $step = 1;
}
$fejl = [];
$parRute = [];
$schema = [];

// Fast ratio: 3 gæstepar pr. vært
$gaesteParPrVaert = 3;
$gyldigeAntal = range(12, 60, $gaesteParPrVaert);

$app = new RunningDinnerApp($gaesteParPrVaert);

// Kun antal fra dropdown-menuen accepteres
$antalPar = (int)($_POST['antal_par'] ?? 12);
if (!in_array($antalPar, $gyldigeAntal, true)) {
    $fejl[] = 'Vælg et gyldigt antal gæstepar.';
    $antalPar = 12;
    $step = 1;
}

// Antal værter beregnes altid på serveren
$antalVaerter = intdiv($antalPar, $gaesteParPrVaert);

// Læs kun de forventede værter og felter
$vaerterInput = $_POST['vaerter'] ?? [];
$vaerterData = [];
for ($i = 0; $i < $antalVaerter; $i++) {
    $navn = $vaerterInput[$i]['navn'] ?? '';
    $adresse = $vaerterInput[$i]['adresse'] ?? '';
    $vaerterData[$i] = [
        'navn' => is_string($navn) ? trim($navn) : '',
        'adresse' => is_string($adresse) ? trim($adresse) : '',
        'transport' => ($vaerterInput[$i]['transport'] ?? 'nej') === 'ja' ? 'ja' : 'nej',
    ];
}

// Udløbet session: vis trin 2 igen med de indtastede oplysninger og et nyt token
if ($step === 3 && !$tokenGyldigt) {
    $fejl[] = 'Siden har været åben for længe. Dine oplysninger er bevaret. Tryk på »Generér« igen.';
    $step = 2;
}

if ($step === 3) {
    foreach ($vaerterData as $i => $vaert) {
        if ($vaert['navn'] === '' || $vaert['adresse'] === '') {
            $fejl[] = 'Vært #' . ($i + 1) . ' mangler navn eller adresse.';
            $step = 2;
        }
    }
}

if ($step === 3) {
    try {
        $schema = $app->genererSchema($antalPar);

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

?>
<!DOCTYPE html>
<html lang="da">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hans' magiske »Running Dinner«-generator</title>
    <style>
        /* Design tokens and font switching */
        :root {
            --farve-accent: #0056b3;
            --farve-tekst: #000;
            --farve-kanter: #ccc;
            --farve-accent-bg: #e3f2fd;
            --skrifttype: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            --seddel-skrifttype: var(--skrifttype);
            font-size: 12pt;
        }

        <?php foreach ($skrifttyper as $skrifttype => $font_stack) : ?>
        body:has(input[value="<?= htmlspecialchars($skrifttype) ?>"]:checked) {
            --seddel-skrifttype: <?= $font_stack ?>;
        }
        <?php endforeach; ?>

        /* Base document styles */
        body {
            background: hsl(from var(--farve-accent) h s calc(l - 10%));
            font-family: var(--skrifttype);
            margin: 30px;
            color: var(--farve-tekst);
        }

        p, li {
            text-wrap: pretty;
        }

        h2,
        h3,
        h4 {
            color: var(--farve-tekst);
            text-wrap: balance;
        }

        h1 {
            text-shadow: 0 0 0.05lh #00d4ff, 0 0 0.10lh #ff005e, 0 0 0.20lh #ff005e, 0 0 0.40lh #00d4ff, 0 0 0.8lh #00d4ff;
            color: #fefefe;
            font-size: clamp(2em, 4vw, 3em);
            margin-bottom: 1lh;
        }

        /* Page structure and layout components */
        .card {
            background: var(--farve-accent-bg);
            border: 1px solid var(--farve-kanter);
            border-left: 4px solid var(--farve-accent);
            padding: 20px;
            border-radius: 6px;
            margin-bottom: 20px;
        }

        .card h2,
        .card h3,
        .card h4 {
            margin-top: 0;
            color: var(--farve-accent);
        }

        .vaert-card {
            border-bottom: 1px solid var(--farve-kanter);
            padding-bottom: 10px;
            margin-bottom: 10px;
        }

        article {
            border: 1px solid var(--farve-kanter);
            padding: 0;
            margin-bottom: 1lh;
            height: auto;
            display: grid;
            align-content: space-evenly;
        }

        article > header {
            margin: 6pt;
        }

        article .seddel {
            display: grid;
            align-content: space-around;
        }

        nav {
            position: sticky;
            top: 0;
            background: #fff;
        }

        hr {
            border: 2pt solid var(--farve-accent);
            margin: 2lh auto;
            width: 100%;
        }
        footer {
            font-size: 0.8em;
            color: #666;
            margin: 2lh;
            text-wrap: balance;
            width: clamp(20ch, 80%, 120ch);
        }

        /* Forms, inputs and interactive controls */
        .form-group {
            margin-bottom: 15px;
        }

        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }

        select,
        input[type="text"],
        input[type="number"] {
            box-sizing: border-box;
            width: 100%;
            max-width: 50ch;
            min-height: 44px;
            padding: 8px;
            border: 1px solid var(--farve-kanter);
            border-radius: 4px;
            background: #fff;
        }

        input.readonly-input {
            background-color: #f5f5f5;
            color: #707070;
            cursor: not-allowed;
        }

        button {
            background: var(--farve-accent);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            margin-top: 10px;
            min-height: 44px;
        }

        button:hover {
            background-color: color-mix(in srgb, var(--farve-accent), #000 10%);
        }

        .returknapper {
            button {
                padding: 6px 12px;
                background: var(--farve-accent-bg);
                font-size: 0.9em;
                color: var(--farve-accent);
                border: 1pt solid var(--farve-accent);
            }

            button:hover {
                background-color: color-mix(in srgb, var(--farve-accent-bg), #000 10%);
            }
        }

        .helper-text {
            display: block;
            margin-top: 5px;
            color: #666;
        }

        .font-option {
            font-family: inherit;
        }

        .transport-valg {
            border: 0;
            padding: 0;
            margin-inline: 0;
        }

        .transport-valg legend {
            padding: 0;
            margin-bottom: 5px;
            font-weight: bold;
        }

        .transport-options {
            display: flex;
            gap: 15px;
            margin-top: 5px;
        }

        .transport-option {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-weight: normal;
            cursor: pointer;
        }

        .transport-option input[type="radio"] {
            cursor: pointer;
        }

        .transport-icon {
            font-size: 2lh;
            font-family: inherit;
            float:right;
            line-height: 1;
            margin:0;
        }

        .transport-note {
            margin-top: 8px;
            font-size: 0.95em;
            font-style: italic;
            color: #555;
        }

        .seddel-vaert {
            font-size: 1.2em;
        }

        h4 {
            margin-top: 0;
        }

        /* Feedback, notices and text helpers */
        .error-list {
            margin: 0;
            padding-left: 20px;
        }

        .fejl {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #721c24;
            padding: 12px;
            border-radius: 4px;
            margin-bottom: 20px;
        }

        .instruktion {
            font-size: 0.9em;
            font-style: italic;
        }

        /* Data presentation */
        table {
            border-collapse: collapse;
            width: 100%;
            margin: 15px 0;
            box-sizing: border-box;
        }

        th,
        td {
            border: 2px solid var(--farve-tekst);
            padding: 8px 12px;
            text-align: left;
        }

        thead {
            background-color: #eee;
        }

        /* Printed documents and notices */
        .seddel {
            border: 2px dashed #666;
            padding: 15px;
            margin: 15px 0;
            background: #fff;
            page-break-inside: avoid;
            text-align: center;
            font-size: 14pt;
            font-family: var(--seddel-skrifttype);
        }

        details summary {
            cursor: pointer;
            font-weight: bold;
            margin-bottom: 1lh;
            text-align: right;
        }

        /* details[open] summary::after {
            content: " (klik for at skjule)";
            font-weight: normal;
        }
        details summary::after {
            content: " (klik for at vise)";
            font-weight: normal;
        }    */
        details {
            font-size: 0.9em;
            margin-top: 10px;
            float: right;
            width: 30ch;
        }

        details fieldset {
            border: 1px solid var(--farve-kanter);
            padding: 10px;
            border-radius: 4px;
            font-size: 13pt;
            line-height: 1;
        }

        .neon-text {
            font-size: 1.1em;
            text-shadow: 0 0 0.05lh #ff005e, 0 0 0.10lh #ff005e, 0 0 0.20lh #ff005e, 0 0 0.40lh #ff005e, 0 0 0.8lh #ff005e;
            animation: glow 6s infinite alternate;
        }

        @keyframes glow {
            0% {
                text-shadow: 0 0 0.05lh #ff005e, 0 0 0.10lh #ff005e, 0 0 0.20lh #ff005e, 0 0 0.40lh #ff005e, 0 0 0.8lh #00d4ff;
            }
            100% {
                text-shadow: 0 0 0.10lh #00d4ff, 0 0 0.20lh #00d4ff, 0 0 0.40lh #00d4ff, 0 0 0.8lh #00d4ff, 0 0 1lh #00d4ff;
            }
        }

        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        @media print {
            .no-print {
                display: none !important;
            }

            .page-break {
                page-break-before: always;
            }

            body {
                margin: 0;
                font-size: 12pt;
                color: #000 !important;
            }

            .seddel {
                page-break-inside: avoid;
                height: auto;
                margin: 0;
                padding-inline: 8mm;
                border-inline: 0;
            }

            article {
                box-sizing: border-box;
                width: 100%;
                min-height: 0;
                display: flex;
                flex-direction: column;
                page-break-inside: avoid;
                margin: 0;
            }

            article > header {
                flex: 0 0 auto;
                margin: 0 0 1mm;
            }

            article .seddel {
                box-sizing: border-box;
                flex: 0 0 auto;
                min-height: 78mm;
                padding-block: 4mm;
            }

            article .seddel > * {
                margin-block: 1.5mm;
            }
        }
    </style>
</head>

<body>

    <header class="no-print">
        <h1>Hans' magiske »<span class="neon-text">Running Dinner</span>«-generator</h1>
        <?php if (!empty($fejl)) : ?>
            <aside class="fejl">
                <ul class="error-list">
                    <?php foreach ($fejl as $f) : ?>
                        <li><?= htmlspecialchars($f) ?></li>
                    <?php endforeach; ?>
                </ul>
            </aside>
        <?php endif; ?>
    </header>

    <!-- TRIN 1: INDTAST ANTAL PAR OG VÆRTER -->
    <?php if ($step == 1) : ?>
        <article class="card no-print">
            <h2>1. Vælg antal deltagere</h2>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <input type="hidden" name="step" value="2">

                <div class="form-group">
                    <label for="antal_par">Antal tilmeldte gæstepar i alt:</label>
                    <select id="antal_par" name="antal_par" required>
                        <?php foreach ($gyldigeAntal as $antal) : ?>
                            <option value="<?= $antal ?>" <?= $antal == $antalPar ? 'selected' : '' ?>>
                                <?= $antal ?> gæstepar
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="antal_vaerter">Antal tilmeldte værter i alt:</label>
                    <input type="number" id="antal_vaerter" name="antal_vaerter" value="<?= $antalVaerter ?>" min="4" required class="readonly-input" readonly>
                    <small class="helper-text">Beregnes automatisk baseret på antal gæstepar</small>
                </div>

                <button type="submit">Næste: Indtast værter &rarr;</button>
            </form>
            <script>
                // Find HTML-elementerne
                const dropdownPar = document.getElementById('antal_par');
                const inputVaerter = document.getElementById('antal_vaerter');

                // Funktion der beregner antallet af værter
                function beregnVaerter() {
                    const antalPar = parseInt(dropdownPar.value);

                    // Stop hvis der ikke er valgt en gyldig værdi
                    if (isNaN(antalPar)) {
                        inputVaerter.value = '';
                        return;
                    }

                    // Alle valg bruger 3 par pr. vært
                    inputVaerter.value = antalPar / 3;
                }

                // 1. Kør beregningen med det samme når siden loader (hvis et par allerede er 'selected' via PHP)
                beregnVaerter();

                // 2. Lyt efter når brugeren ændrer valg i dropdown-menuen
                dropdownPar.addEventListener('change', beregnVaerter);
            </script>
        </article>
         <aside class="no-print card">
            <h3>Hvad er Running Dinner?</h3>
            <p>Running Dinner er et sjovt middagsselskab, hvor man kommer rundt i byen og mødes med flest mulige mennesker. Hver ret spises hos tre forskellige værter, så I møder nye mennesker hele aftenen.</p>
            <h4>Sådan virker denne generator:</h4>
            <ol>
                <li>Vælg antal gæstepar som deltager. Antallet skal gå op i 3</li>
                <li>Indtast navne og adresser på værterne</li>
                <li>Markér om der er behov for at arrangere transport, hvis en vært bor uden for gåafstand</li>
                <li>Systemet genererer en plan, hvor alle par møder nye mennesker til hver ret</li>
                <li>Udskriv kuvertsedler som par og værter kan bruge</li>
            </ol>
            <h4>Hvad gør denne generator ikke for jer:</h4>
            <ol>
                <li>Laver invitationer</li>
                <li>Fastsætter billetpriser og budget</li>
                <li>Laver sedler med information til værterne</li>
                <li>Pynter forsamlingshuset op til fest</li>
                <li>Smager sovsen til</li>
            </ol>
        </aside>
    <?php endif; ?>

    <!-- TRIN 2: INDTAST VÆRTERNES OPLYSNINGER -->
    <?php if ($step == 2) : ?>
        <article class="card no-print">
            <h2>2. Indtast navne og adresser på værterne</h2>
            <p class="instruktion">Systemet har beregnet, at med <strong><?= $antalPar ?> gæstepar</strong> i alt, skal der bruges <strong><?= $antalVaerter ?> værter</strong>, som får <strong><?= $gaesteParPrVaert ?> gæstepar</strong> til bords per ret.</p>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <input type="hidden" name="step" value="3">
                <input type="hidden" name="antal_par" value="<?= $antalPar ?>">
                <input type="hidden" name="antal_vaerter" value="<?= $antalVaerter ?>">

                <?php for ($i = 0; $i < $antalVaerter; $i++) : ?>
                    <div class="vaert-card">
                        <h3>Vært #<?= $i + 1 ?></h3>
                        <div class="form-group">
                            <label for="vaert_<?= $i ?>_navn">Navn(e):</label>
                            <input type="text" id="vaert_<?= $i ?>_navn" name="vaerter[<?= $i ?>][navn]" value="<?= htmlspecialchars($vaerterData[$i]['navn'] ?? 'Vært ' . ($i + 1)) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="vaert_<?= $i ?>_adresse">Adresse:</label>
                            <input type="text" id="vaert_<?= $i ?>_adresse" name="vaerter[<?= $i ?>][adresse]" value="<?= htmlspecialchars($vaerterData[$i]['adresse'] ?? 'Vejnavn ' . ($i + 1)) ?>" required>
                        </div>
                        <fieldset class="form-group transport-valg">
                            <legend>Er der behov for transport?</legend>
                            <div class="transport-options">
                                <label class="transport-option">
                                    <input type="radio" name="vaerter[<?= $i ?>][transport]" value="nej" <?= (($vaerterData[$i]['transport'] ?? 'nej') === 'nej') ? 'checked' : '' ?>>
                                    Nej
                                </label>
                                <label class="transport-option">
                                    <input type="radio" name="vaerter[<?= $i ?>][transport]" value="ja" <?= (($vaerterData[$i]['transport'] ?? 'nej') === 'ja') ? 'checked' : '' ?>>
                                    Ja
                                </label>
                            </div>
                        </fieldset>
                    </div>
                <?php endfor; ?>

                <button type="submit">Generér »Running Dinner«-plan &rarr;</button>
                <br>
                <div class="returknapper">
                    <button type="button" onclick="if(confirm('Alle oplysninger går tabt. Sikker?')) window.location='?';">⟳ Fortryd og start forfra</button>
                </div>
            </form>
        </article>
    <?php endif; ?>

    <!-- TRIN 3: VISNING AF KØREPLAN OG PRINT-SEDLER -->
    <?php if ($step == 3) : ?>
        <nav class="no-print">
            <details>
                <summary>Justér skrifttype på sedler</summary>
                <fieldset>
                    <legend>Skrifttyper</legend>
                    <?php foreach ($skrifttyper as $skrifttype => $font_stack) : ?>
                    <label style="font-family: <?= htmlspecialchars($font_stack) ?>;">
                        <input 
                        type="radio" 
                        name="skrifttype_valg" 
                        value="<?= htmlspecialchars($skrifttype) ?>" 
                        <?= $skrifttype === $skrifttype_standard ? 'checked' : '' ?>
                        >
                        <?= htmlspecialchars($skrifttype) ?>
                    </label>
                    <?php endforeach; ?>
                </fieldset>
            </details>
            <button onclick="window.print()">&#128438; Udskriv oversigt & kuvertsedler</button>
            <section class="returknapper">
            <form method="post" style="display: inline;">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <input type="hidden" name="step" value="2">
                <input type="hidden" name="antal_par" value="<?= htmlspecialchars((string)$antalPar) ?>">
                <input type="hidden" name="antal_vaerter" value="<?= htmlspecialchars((string)$antalVaerter) ?>">
                <?php for ($i = 0; $i < $antalVaerter; $i++) : ?>
                    <input type="hidden" name="vaerter[<?= $i ?>][navn]" value="<?= htmlspecialchars($vaerterData[$i]['navn'] ?? '') ?>">
                    <input type="hidden" name="vaerter[<?= $i ?>][adresse]" value="<?= htmlspecialchars($vaerterData[$i]['adresse'] ?? '') ?>">
                    <input type="hidden" name="vaerter[<?= $i ?>][transport]" value="<?= htmlspecialchars($vaerterData[$i]['transport'] ?? 'nej') ?>">
                <?php endfor; ?>
                <button type="submit">&#9100; Gå tilbage til værter</button>
            </form>
            <button type="button" onclick="if(confirm('Alle oplysninger går tabt. Sikker?')) window.location='?';">&#10227; Start forfra</button>
            </section>
            
                
            <hr>
        </nav>

        <!-- ARRANGØROVERSIGT -->
        <h2>»Running Dinner«-plan (Fortrolig)</h2>
        <p class="instruktion">Oversigt til arrangørerne over <?= $antalPar ?> gæstepar fordelt hos <?= $antalVaerter ?> værter (<?= $gaesteParPrVaert ?> gæstepar pr. vært).</p>
        <table>
            <thead>
                <tr>
                    <th>Gæstepar</th>
                    <th>1. Forret</th>
                    <th>2. Hovedret</th>
                    <th>3. Dessert</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($parRute as $parId => $rute) : ?>
                    <tr>
                        <td><strong>Par #<?= $parId ?></strong></td>
                        <?php foreach ($rute as $retIdx => $vIdx) : ?>
                            <td>
                                <?php if (($vaerterData[$vIdx]['transport'] ?? 'nej') === 'ja') : ?>
                                    <span class="transport-icon" aria-label="Transport nødvendig">&#x1F695;&#xFE0E;</span>
                                <?php endif; ?>
                                <strong><?= htmlspecialchars($vaerterData[$vIdx]['navn']) ?></strong>
                                <br>
                                <small><?= htmlspecialchars($vaerterData[$vIdx]['adresse']) ?></small>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="page-break"></div>

        <!-- 1: STARTKUVERTER TIL ARRANGØREN -->
        <header class="no-print">
            <hr>
            <h2>1. Start-kuverter (Udleveres af arrangøren i starten)</h2>
            <p class="instruktion">Disse udleveres tilfældigt til gæsterne ved start. De fortæller, hvor der skal spises forret.</p>
        </header>

        <?php foreach ($parRute as $parId => $rute) :
            $startVaertIdx = $rute[0];
            $startVaert = $vaerterData[$startVaertIdx];
            ?>
            <section class="seddel">
                <h3>Velkommen til Running Dinner!</h3>
                <p>I er nu <strong>Par #<?= $parId ?></strong>. Vi lægger ud med <strong>forretten</strong>, som I vil få serveret hos:</p>
                <p class="seddel-vaert">
                    <strong><?= htmlspecialchars($startVaert['navn']) ?></strong><br>
                    <?= htmlspecialchars($startVaert['adresse']) ?>
                </p>
                <?php if (($startVaert['transport'] ?? 'nej') === 'ja') : ?>
                                <p class="transport-note">I bliver hentet her ved forsamlingshuset</p>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>

        <!--        <div class="page-break"></div>-->

        <!-- 2: VÆRTSKUVERTER TIL UNDERVEJS -->
        <header class="no-print">
            <hr>
            <h2>2. Værts-kuverter (Udleveres af værterne)</h2>
            <p class="instruktion">Særskilte sedler som værterne skal have på forhånd i kuverter og udlevere til gæsteparrene ved afslutningen af hver ret.</p>
        </header>

        <?php
        $retter = ['Forret', 'Hovedret', 'Dessert'];

        foreach ($schema as $retIdx => $borde) :
            if ($retIdx >= 2) {
                continue;
            }

            $retNavn = $retter[$retIdx];
            $naesteRetNavn = $retter[$retIdx + 1];
            ?>
            <h3 class="no-print">Kuverter der skal åbnes efter: <?= htmlspecialchars($retNavn) ?></h3>

            <?php foreach ($borde as $vaertIdx => $parListe) : ?>
                <div class="page-break"></div>
                <?php $nuvaerendeVaert = $vaerterData[$vaertIdx]; ?>

                <article>
                    <header>
                        <h4>Mappe/Kuverter til vært: <?= htmlspecialchars($nuvaerendeVaert['navn']) ?></h4>
                        <p class="instruktion">Udleveres til gæsterne, når de er færdige med <strong><?= htmlspecialchars(mb_strtolower($retNavn)) ?>ten</strong>:</p>
                    </header>

                    <?php foreach ($parListe as $parId) : ?>
                        <?php
                        $naesteVaertIdx = $parRute[$parId][$retIdx + 1];
                        $naesteVaert = $vaerterData[$naesteVaertIdx];

                        // Al transport går via forsamlingshuset
                        $transportFra = $nuvaerendeVaert['transport'] === 'ja';
                        $transportTil = $naesteVaert['transport'] === 'ja';
                        $transportTekst = match (true) {
                            $transportFra && $transportTil => 'I bliver hentet her og kørt til forsamlingshuset, hvor I bliver hentet igen og kørt til jeres næste vært.',
                            $transportFra => 'I bliver hentet her og kørt til forsamlingshuset. Derfra går I selv til jeres næste vært.',
                            $transportTil => 'Gå til forsamlingshuset, hvor I bliver hentet og kørt til jeres næste vært.',
                            default => '',
                        };
                        ?>
                        <section class="seddel">
                            <h3>Kære Par #<?= $parId ?></h3>
                            <p>Vi håber at I nød <?= htmlspecialchars(mb_strtolower($retNavn)) ?>ten. I skal nu videre til <strong><?= htmlspecialchars(mb_strtolower($naesteRetNavn)) ?></strong> hos:</p>
                            <p class="seddel-vaert">
                                <strong><?= htmlspecialchars($naesteVaert['navn']) ?></strong><br>
                                <?= htmlspecialchars($naesteVaert['adresse']) ?>
                            </p>
                            <?php if ($transportTekst !== '') : ?>
                                <p class="transport-note"><?= htmlspecialchars($transportTekst) ?></p>
                            <?php endif; ?>
                        </section>
                    <?php endforeach; ?>
                </article>
            <?php endforeach; ?>

            <!--<div class="page-break"></div>-->
        <?php endforeach; ?>

    <?php endif; ?>
<footer class="no-print">
        <hr>
        <p>Generatoren er udviklet af <a href="https://github.com/hhjuhl/" target="_blank">Hans Henrik Juhl</a>. Den oprindelige kode blev lavet i 2019 som et bash-script, der spyttede en csv-fil ud til brevfletning. I 2026 blev den opdateret til PHP og fik noget så eksotisk som en brugerflade, så almindelige dødelige også kan være med.</p>
</footer>
</body>

</html>
