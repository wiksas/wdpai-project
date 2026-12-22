# Dostępność (WCAG 2.1 AA): raport z audytu

Data audytu: **2026-12-11**. Wersja aplikacji: gałąź `main` z tego dnia, uruchomiona lokalnie (`docker compose up`, adres `http://127.0.0.1:8080`).

## Narzędzia

| Narzędzie | Wersja | Do czego |
| --- | --- | --- |
| Lighthouse (Node, kategoria *Accessibility*) | 13.8.0 | wynik 0–100 dla każdej strony |
| axe-core przez `@axe-core/puppeteer` | 4.14.1 | lista naruszeń z selektorami, tagi `wcag2a`, `wcag2aa`, `wcag21a`, `wcag21aa`, `best-practice` |
| Google Chrome (headless, sterowany przez Puppeteer) | 158.0.8127.109 | przeglądarka dla obu narzędzi i przejścia klawiaturą |
| `check_contrast` (antislop) | – | kontrast par kolorów z tokenów `style.css` |

Lighthouse sam korzysta z axe, ale pokazuje tylko część reguł i nie ocenia `best-practice`. Dlatego każdą stronę sprawdzały oba narzędzia.

## Metoda

- 10 stron: `/`, `/login`, `/register` (gość) oraz `/collection`, `/collection/1`, `/collection/new`, `/studio`, `/clinic`, `/schedule`, `/admin/users?q=komorebi` (zalogowany `admin`, logowanie przez formularz). Filtr `q=komorebi` zostawia na liście tylko konta demonstracyjne.
- Każda strona w 4 wariantach: motyw jasny i ciemny (ciasteczko `theme`, tak jak ustawia je przełącznik) × desktop 1440×900 i telefon 360×740 (emulacja mobilna, DPR 2). Razem 40 przebiegów Lighthouse i 40 przebiegów axe.
- Dodatkowo axe (bez wyniku Lighthouse): strona 404, `/login` z błędem logowania, `/register` z błędami walidacji (wysłane bez JS, czyli komunikaty z serwera), `/collection/2`–`/collection/4`, `/collection?q=pin`, w jasnym motywie na desktopie i w ciemnym na 360 px.
- Przejście klawiaturą (Tab, Shift+Tab, Enter, Spacja, Escape, strzałki) na `/`, `/login`, `/collection`, `/schedule`, `/studio`, skryptem w Puppeteer, który przy każdym przystanku zapisuje element z fokusem i sprawdza, czy ma widoczny obrys.

Ręcznie dla jednej strony (zalogowane strony potrzebują ciasteczka `KOMOREBI_SID` z przeglądarki):

```bash
npx lighthouse http://localhost:8080/login --only-categories=accessibility --preset=desktop --view
npx lighthouse http://localhost:8080/collection --only-categories=accessibility --extra-headers="{\"Cookie\":\"KOMOREBI_SID=...; theme=dark\"}" --view
```

## Wyniki

Komórka: **wynik Lighthouse / liczba elementów z naruszeniem axe**, przed → po poprawkach.

| Strona | jasny, desktop | jasny, 360 px | ciemny, desktop | ciemny, 360 px |
| --- | --- | --- | --- | --- |
| `/` | 100 / 2 → 100 / 0 | 100 / 1 → 100 / 0 | 100 / 2 → 100 / 0 | 100 / 1 → 100 / 0 |
| `/login` | 100 / 0 → 100 / 0 | 100 / 0 → 100 / 0 | 100 / 0 → 100 / 0 | 100 / 0 → 100 / 0 |
| `/register` | 100 / 0 → 100 / 0 | 100 / 0 → 100 / 0 | 100 / 0 → 100 / 0 | 100 / 0 → 100 / 0 |
| `/collection` | 96 / 6 → 100 / 0 | 100 / 0 → 100 / 0 | 96 / 6 → 100 / 0 | 100 / 0 → 100 / 0 |
| `/collection/1` | 97 / 22 → 100 / 0 | 97 / 15 → 100 / 0 | 97 / 16 → 100 / 0 | 97 / 15 → 100 / 0 |
| `/collection/new` | 100 / 1 → 100 / 0 | 100 / 0 → 100 / 0 | 100 / 1 → 100 / 0 | 100 / 0 → 100 / 0 |
| `/studio` | 100 / 2 → 100 / 0 | 100 / 1 → 100 / 0 | 100 / 2 → 100 / 0 | 100 / 1 → 100 / 0 |
| `/clinic` | 100 / 1 → 100 / 0 | 100 / 0 → 100 / 0 | 100 / 1 → 100 / 0 | 100 / 0 → 100 / 0 |
| `/schedule` | 96 / 12 → 100 / 0 | 96 / 26 → 100 / 0 | 96 / 11 → 100 / 0 | 96 / 21 → 100 / 0 |
| `/admin/users?q=komorebi` | 100 / 1 → 100 / 0 | 100 / 0 → 100 / 0 | 100 / 1 → 100 / 0 | 100 / 0 → 100 / 0 |

Po poprawkach: **40/40 przebiegów z wynikiem 100 i bez naruszeń axe**. Dodatkowe strony i stany (404, błędy formularzy, pozostałe karty okazów, wyszukiwanie) też bez naruszeń.

![Zestawienie przed i po: Lighthouse i axe dla 10 stron w 4 wariantach](screenshots/wcag-axe-summary.png)

![Raport Lighthouse dla karty okazu /collection/1, desktop, motyw jasny: 100](screenshots/wcag-lighthouse-tree-card-desktop.png)

![Raport Lighthouse dla harmonogramu /schedule, 360 px, motyw ciemny: 100](screenshots/wcag-lighthouse-schedule-mobile-dark.png)

## Znalezione problemy i poprawki

| # | Reguła (kryterium) | Gdzie | Przyczyna | Poprawka |
| --- | --- | --- | --- | --- |
| 1 | `color-contrast` (1.4.3), 116 wystąpień w 40 przebiegach | `/collection`, `/collection/1`, `/schedule` | Odsłanianie przy przewijaniu (`sd-reveal`, `sd-reveal-left`, `sd-reveal-right`) zaczynało od `opacity: 0`. Treść w dolnej części ekranu i pod zgięciem była półprzezroczysta: tytuły, etykiety i przyciski miały kontrast od 1,2:1 do 4,4:1, dopóki użytkownik nie przewinął. | Klatki kluczowe animują tylko przesunięcie (`transform`), bez przenikania (`style.css`, sekcje 17 i 17b). Ruch zostaje, tekst ma od razu pełny kontrast. Kolory tokenów były w porządku, np. terakota `#944929` na `#fbf9f4` ma 6,15:1. |
| 2 | `label-content-name-mismatch` (2.5.3), 44 wystąpienia razem z punktem 3 | znak KOMOREBI w nagłówku, pasku górnym, panelu bocznym i stopce | `aria-label="KOMOREBI, strona główna"` nie zawierał widocznego podpisu „木漏れ日 · Bonsai”, więc sterowanie głosem („kliknij KOMOREBI Bonsai”) mogło nie trafić. | Bez `aria-label`: widoczny napis ma `aria-hidden`, a nazwa linku to ukryty wizualnie tekst `chrome.brandHome` („KOMOREBI, strona główna” / „KOMOREBI, home page”). Panel boczny i pasek górny brały wcześniej polski tekst na sztywno, teraz tłumaczą go jak reszta. |
| 3 | `label-content-name-mismatch` (2.5.3), dni tygodnia | `/schedule`, pasek tygodnia | `aria-label` dnia („Poniedziałek, 7: 6 zabiegów, do zrobienia 6”) nie zawierał skrótu „Pn” widocznego na przycisku. | Opis dnia jest ukrytym wizualnie tekstem w linku (`data-day-name`); `schedule.js` po zapisaniu zadania aktualizuje ten tekst zamiast atrybutu. |
| 4 | `landmark-unique` | `/` (gość) | Nawigacja „Po zalogowaniu” w treści i kolumna stopki „Po zalogowaniu” miały tę samą nazwę, czytnik pokazywał dwa identyczne punkty orientacyjne. | Nawigacja w treści ma własną nazwę `home.tools.navLabel` („Narzędzia aplikacji” / „App tools”). |
| 5 | `nested-interactive` (4.1.2) | `/studio`, próbne cięcie | `<svg role="img">` z gałęziami-przyciskami w środku: rola `img` ukrywa dzieci przed czytnikiem, więc przyciski gałęzi były niedostępne. | `role="group"` z tą samą etykietą: rysunek jest grupą, a przyciski gałęzi zostają w drzewie dostępności. |
| 6 | 2.4.1 Pomijanie bloków (przegląd ręczny) | wszystkie układy | Brak linku do treści: na stronach aplikacji do treści prowadziło 11 przystanków Tab (konto administratora: znak, 6 pozycji menu, wyszukiwarka, motyw, dzwonek, konto). | Link „Przejdź do treści” / „Skip to content” (`chrome.skipToContent`) jako pierwszy element `<body>` w układach `app`, `site` i `auth`; prowadzi do `<main id="main-content">`, widoczny dopiero z fokusem. |
| 7 | 2.4.7 Widoczny fokus (przegląd ręczny) | wyszukiwarka w nagłówku i pasku górnym | Pole ma `outline: none`, a fokus zmieniał tylko kolor ramki na szarozielony. | Ramka wyszukiwarki dostaje ten sam pierścień co reszta (`outline: 2px` w kolorze `--c-tertiary`) przez `.search:has(.search__input:focus-visible)`. |

Kontrast nowych i sprawdzanych par (narzędzie `check_contrast`):

| Para | Jasny | Ciemny |
| --- | --- | --- |
| pierścień fokusu `--c-tertiary` na `--c-surface` | 6,15:1 | 9,26:1 |
| link „Przejdź do treści”: `--c-on-primary` na `--c-primary` | 16,49:1 | 10,38:1 |
| placeholder `--c-outline` na tle pola `--c-surface-low` | 5,33:1 | 5,64:1 |

## Klawiatura

| Sprawdzenie | Wynik |
| --- | --- |
| Pierwszy Tab na każdej stronie trafia na „Przejdź do treści”, link pojawia się w lewym górnym rogu; Enter i kolejny Tab przenoszą fokus do pierwszego elementu w `<main>` | tak (`/`, `/login`, `/collection`, `/schedule`) |
| Każdy przystanek Tab ma widoczny obrys (30 przystanków na `/`, `/login`, `/collection`; 14 na `/collection` przy 360 px) | tak, 0 przystanków bez obrysu po poprawce 7 |
| Kolejność Tab zgodna z kolejnością wizualną: znak → menu → wyszukiwarka → motyw → dzwonek → konto → treść | tak |
| Menu konta i dzwonek (`<details>`): Enter otwiera, Tab wchodzi do panelu, Escape zamyka i oddaje fokus przyciskowi | tak |
| Wyszukiwarka (combobox): wpisanie frazy otwiera listę, strzałka w dół ustawia `aria-activedescendant`, Escape zamyka listę | tak |
| Harmonogram: strzałki lewo/prawo przechodzą między dniami tygodnia | tak |
| Studio: numer gałęzi na modelu ma fokus, Enter wybiera gałąź (`aria-pressed`), strzałki ją wyginają, Delete usuwa; każde ustawienie ma też suwak | tak |
| Formularze (`/login`, `/register`, `/collection/new`): każde pole ma powiązaną etykietę `<label>` | tak; `/login` i `/register` sprawdzone też w stanie z błędami z serwera (axe: 0 naruszeń) |
| Brak pułapki fokusu: Tab po ostatnim elemencie wychodzi do paska przeglądarki i wraca na początek | tak |

## Pozostałe znane problemy

- Narzędzia automatyczne pokrywają tylko część kryteriów WCAG. Strony nie zostały przetestowane z czytnikiem ekranu (NVDA, VoiceOver); kolejność odczytu i komunikaty `aria-live` (toasty, wyniki wyszukiwania) są sprawdzone tylko w kodzie.
- axe zostawia do ręcznej oceny („incomplete”) napis na zdjęciu w nagłówku karty okazu (`#passport-name`, `.passport-hero__meta`): tło to fotografia z gradientem, więc kontrastu nie da się policzyć. Na zrzutach biały tekst leży na ciemnym gradiencie i jest czytelny, ale jasne zdjęcie wgrane przez użytkownika może ten kontrast obniżyć.
- axe nie rozstrzyga też nazwy przycisku konta: widać inicjał („A”), a nazwa to „Menu konta: Admin”. Inicjał jest pierwszą literą nazwy, więc sterowanie głosem zadziała, ale tylko po imieniu.
- Treść aplikacji po zalogowaniu jest tylko po polsku; w wersji angielskiej `<main>` ma `lang="pl"`, więc czytnik przełącza wymowę poprawnie, ale użytkownik nieznający polskiego nie zrozumie treści.
- Nie sprawdzono: `/collection/{id}/edit`, wyników skanu kliniki (`/clinic/scans/{id}`), `/verify-email` oraz e-maili wysyłanych przez aplikację.
- Poprawka 1 zmienia wygląd odsłaniania: sekcje wjeżdżają ruchem, bez rozjaśniania. Przy `prefers-reduced-motion: reduce` animacji nie ma wcale (bez zmian).
