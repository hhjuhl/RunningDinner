# Changelog

Projektet følger [semantisk versionering](https://semver.org/lang/da/).

## 1.1.0 – 2026-12-25

### Ændret
- Antallet af værter beregnes nu altid på serveren
- PHP-udvidelsen `mbstring` er ikke længere nødvendig
- Felterne til værternes oplysninger er koblet til deres labels, så de er nemmere at bruge med skærmlæser og mus

### Fikset
- Værternes oplysninger går ikke længere tabt, hvis siden har været åben så længe, at sessionen er udløbet
- Ugyldige antal gæstepar og manglende navne eller adresser giver nu en fejlbesked i stedet for at få siden til at gå i stå eller vise en plan uden navne
- Skrifttypevalget viser ikke længere »forbudt«-markøren
- Fjernet ubrugt kode og ugyldig CSS

## 1.0.0 – 2026-07-26

### Tilføjet
- En mere guidet og overskuelig flow til at oprette en Running Dinner
- Validering af antal gæstepar og værter, så uforenelige indstillinger bliver fanget tidligt
- Automatisk generering af en gyldig køreplan

### Ændret
- Forbedret håndtering af fejl under planlægningen, så brugeren får bedre feedback
- Givet den samlede oplevelse et mere moderne og brugervenligt layout
- Udvidet support til at vælge skrifttype til udskriftssedler

### Fikset
- Sikret bedre beskyttelse mod CSRF-angreb ved formularindsendelser
- Rettet håndteringen af situationer, hvor planlægningen ikke kunne finde en gyldig køreplan
