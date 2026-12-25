# »Running Dinner«-generator

En lille web-app, der genererer en gyldig køreplan til et »Running Dinner«-arrangement.

## Hvad er dette?

Hvis du skal planlægge en Running Dinner, kan denne app hjælpe dig med at:
- få et overskueligt antal gæster og værter ind i systemet
- få genereret en køreplan automatisk
- undgå, at de samme gæster mødes flere gange.
- undgå at gæster besøger den samme vært mere end en enkelt gang.
- udskrive færdige sedler til værter og gæster

## Ja ja, men hvad er »Running Dinner«?

Running Dinner er et sjovt middagsselskab, hvor man kommer rundt i byen og mødes med flest mulige mennesker. Hver ret spises hos tre forskellige værter, så I møder nye mennesker hele aftenen.

## Sådan virker denne generator

1. Vælg antal gæstepar som deltager. Antallet skal gå op i 3
2. Indtast navne og adresser på værterne
3. Markér om der er behov for at arrangere transport, hvis en vært bor uden for gåafstand
4. Systemet genererer en plan, hvor alle par møder nye mennesker til hver ret
5. Udskriv kuvertsedler som par og værter kan bruge

## Hvad gør denne generator ikke?

1. Laver invitationer
2. Fastsætter billetpriser og budget
3. Laver sedler med information til værterne
4. Pynter forsamlingshuset op til fest
5. Smager sovsen til


## Hvad kan du forvente?

- en nem guide gennem processen
- automatisk kontrol af dine oplysninger
- en mere brugervenlig oplevelse end at lave planen manuelt
- mulighed for at vælge skrifttype på sedlerne
- en virkeligt grim overskrift på appen, som heldigvis ikke kommer med på udskrifter

## Teknisk
### Funktioner

- Multi-step formular til indtastning af data
- Validering af antal gæstepar og værter
- Automatisk generering af en gyldig køreplan
- Udskriftsvenlige sedler til værter og gæster
- Valg af skrifttype til sedlerne
- CSRF-beskyttelse på formularindsendelser

### Krav

Du skal have:
- en moderne webbrowser
- PHP installeret på din server eller lokale maskine
- PHP med sessionsunderstøttelse.

### Sådan kører du projektet

1. Gå ind i projektmappen.
2. Start en lokal server:

```bash
php -S localhost:8000
```

3. Åbn derefter denne side i din browser:

```text
http://localhost:8000/RunningDinner.php
```

## Projektoversigt
### Filer

- [RunningDinner.php](RunningDinner.php) — hovedprogrammet
- [changelog.md](changelog.md) — oversigt over ændringer

### Om generatoren
Generatoren er udviklet af Hans Henrik Juhl. Den oprindelige kode blev lavet i 2019 som et lille bash-script, der spyttede en csv-fil ud til brevfletning. Det var der næppe andre end Hans, der forstod at bruge. I 2026 blev den opdateret til PHP og fik noget så eksotisk som en brugerflade, så almindelige dødelige også kan være med.

Den store kunstige elektronhjerne har hjulpet med at finde fejl, men ellers er dette projekt skrevet på den klassiske »sammenstyk bidder som andre har lavet, søg på StackExchange, råb af skærmen«-metode.

## Licens

Copyright © 2019-2026 Hans Henrik Juhl

Generatoren er fri software og udgives under [GNU General Public License version 3](LICENSE). Du må bruge, ændre og dele den, men deler du en ændret udgave, skal den også udgives under GPL version 3.
