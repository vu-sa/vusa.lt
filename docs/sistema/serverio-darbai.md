---
doc_status: reviewed
title: Serverio darbai
last_reviewed: 2026-12-28
tests:
  - tests/Feature/Season/SendSeasonGreetingTest.php
---

# Serverio darbai

Šiems darbams reikia prieigos prie serverio. Jei jos neturi, kreipkis į IT.

## Pakeisti prieigos raktą {#raktai}

1. Entra administravimo centre, programos skiltyje *Certificates & secrets*, sukurk naują raktą.
2. Įrašyk jį serverio `.env` faile (`MICROSOFT_CLIENT_SECRET` arba `SHAREPOINT_CLIENT_SECRET`).
3. Serveryje atnaujink konfigūracijos talpyklą ir perkrauk eilės procesus.
4. Paprašyk superadministratoriaus [nustatymuose](/sistema/nustatymai#raktai) įrašyti naują galiojimo datą.

## Išsiųsti kalėdinį sveikinimą {#kaledinis-sveikinimas}

Pirmiausia superadministratorius paruošia [paveikslėlį laiškui](/sistema/nustatymai#kaledinis-sveikinimas). Jis tinka vieną parą.

1. Išsiųsk bandomąjį laišką sau, nurodyk savo paskyros el. paštą: `php artisan season:send-greeting --to=vardas@vusa.lt`.
2. Patikrink, kiek žmonių gaus laišką ir kurie sveikinimai bus cituojami: `php artisan season:send-greeting --dry-run`.
   Niekas nesiunčiama.
3. Paleisk `php artisan season:send-greeting`. Parodoma ta pati suvestinė, o patvirtinus sveikinimas išsiunčiamas.
   Paleidus dar kartą, jis pasiekia tik tuos, kurie jo dar negavo.
