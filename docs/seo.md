# SEO i widoczność w wyszukiwarkach AI

Checklisty z meetupu Design Practice × Mobile Trends (Kraków, 30.11) przełożone na KOMOREBI. Przy każdym punkcie: co jest zrobione w kodzie, a co trzeba sprawdzić po wdrożeniu na prawdziwej domenie. Lokalnie (`http://localhost:8080`) roboty nie mają dostępu do strony, więc punkty „po wdrożeniu” nie są jeszcze sprawdzone.

## Co robi kod

| Element | Gdzie | Zachowanie |
| --- | --- | --- |
| `GET /robots.txt` | `SeoController::robots()` | Wpuszcza wszystkie roboty, w tym boty wyszukiwania AI (OAI-SearchBot, Claude-SearchBot, PerplexityBot) i treningowe (GPTBot, ClaudeBot, Google-Extended, CCBot). Blokuje tylko `/api/`. Podaje adres mapy witryny. |
| `GET /sitemap.xml` | `SeoController::sitemap()` | Strony do indeksowania (`/`, `/register`) z datą zmiany widoku w `<lastmod>`. |
| Adres bezwzględny | `AppController::appUrl()` | Z `APP_URL`: kanoniczny adres, `og:url`, `og:image`, mapa witryny, link aktywacyjny w e-mailu. Na produkcji ustaw `APP_URL=https://twoja-domena.pl`. |
| `<head>` | `components/head.html.php` | Strona z `canonicalPath` dostaje `index, follow, max-snippet:-1, max-image-preview:large`, `<link rel="canonical">`, `meta description` i Open Graph. Pozostałe (aplikacja po zalogowaniu, logowanie, błędy) dostają `noindex`. |
| Dane strukturalne | `home.html.php` (`$structuredData`) | JSON-LD: `WebSite`, `WebApplication` z listą funkcji i `FAQPage` z tych samych pytań, które widać w sekcji „Pytania”. |
| Obraz do udostępniania | `public/images/og-komorebi.png` | 1200 × 630 px, kopia `Marketing/02-desktop-social/out/og-1200x630.png`. |
| Nginx | `docker/nginx/nginx.conf` | Kompresja gzip tekstu, `Cache-Control` 30 dni dla CSS i JS (adres ma wersję `?v=`), 7 dni dla obrazów. |
| `HEAD` | `Routing::run()` | Odpowiada jak `GET` bez treści, więc narzędzia sprawdzające status dostają 200, a nie 404. |

Nowa strona publiczna: podaj w kontrolerze `pageTitle`, `pageDescription` i `canonicalPath`, a jej adres dopisz do `SeoController::PUBLIC_PAGES`.

## 8 blokad dla botów AI

| # | Blokada | Stan w KOMOREBI |
| --- | --- | --- |
| 1 | robots.txt: `Disallow` dla botów AI albo zapomniane `Disallow: /` po stagingu | Zrobione: wszystkie boty mają `Allow: /`. Sprawdź `https://domena/robots.txt` po każdym wdrożeniu. |
| 2 | CDN i firewall: „Block AI bots”, captcha, challenge ze statusem 200 | Po wdrożeniu: projekt nie ma CDN. Jeśli dojdzie Cloudflare, wyłącz „Block AI bots” i sprawdź reguły WAF. |
| 3 | Blokady IP i krajów (boty z USA, AWS, Azure) | Po wdrożeniu: aplikacja nie filtruje IP. Sprawdź reguły hostingu, bez geoblokady „tylko Polska”. |
| 4 | Serwer: 429, błędy 5xx, timeout | Limit 429 dotyczy tylko `POST /api/sensor/readings` (czujniki). Strony publiczne nie mają limitu. Po wdrożeniu przejrzyj logi: statusy dla botów. |
| 5 | JavaScript: treść dopiero po renderowaniu | Zrobione: strony renderuje PHP. Cała treść strony głównej, w tym pytania i odpowiedzi, jest w HTML. JS tylko przelicza kalkulator ryzyka. |
| 6 | Treść za ścianą: kliknięcie, logowanie, paywall, cookie wall | Odpowiedzi w sekcji „Pytania” są widoczne bez klikania (bez akordeonu). Za logowaniem są tylko dane użytkownika (kolekcja, skany), które nie powinny trafić do wyszukiwarki. Brak banera cookies. |
| 7 | Meta robots: `noindex`, `nosnippet`, `max-snippet:0` | Zrobione: strony publiczne mają `max-snippet:-1` (bez limitu), `noindex` tylko tam, gdzie nie chcemy wyników. Nagłówka `X-Robots-Tag` aplikacja nie wysyła. |
| 8 | Brak w indeksach Bing i Brave, kanoniczny adres wskazuje inną stronę | Kanoniczny adres wskazuje na samą stronę (`APP_URL` + ścieżka). Po wdrożeniu: Bing Webmaster Tools i `search.brave.com` (`site:domena`). |

## Checklista techniczna

| Punkt | Stan |
| --- | --- |
| robots.txt i CDN wpuszczają boty AI (OAI-SearchBot, Claude-SearchBot, PerplexityBot) | robots.txt: zrobione. CDN: po wdrożeniu. |
| Firewall nie blokuje USA i chmur | Po wdrożeniu (hosting). |
| Logi: bot dostaje treść, nie captchę, 429 ani 5xx | Po wdrożeniu: `docker compose logs server` i filtr po user-agentach z robots.txt. |
| Brak `noindex` i `nosnippet` tam, gdzie chcesz cytowań w AI | Zrobione: `/` i `/register`. |
| Zero błędów indeksowania | Po wdrożeniu: Google Search Console, Bing WT, crawler (Screaming Frog do 500 adresów za darmo). |
| Strona jest w Bingu i Brave | Po wdrożeniu: Bing WT (import z GSC), zgłoszenie mapy witryny. IndexNow nie jest wdrożony: przy dwóch stronach publicznych wystarczy mapa witryny. |
| Kluczowa treść w HTML, działa bez JavaScriptu | Zrobione (PHP, progresywne ulepszanie). |
| Szybko i lekko: Core Web Vitals, serwer, `<nav>` i `<main>` | `<nav>`, `<main>`, `<header>`, `<footer>` są w układach. Gzip: strona główna 41 KB → 10 KB. Obraz hero ma `fetchpriority="high"`, reszta `loading="lazy"`, wszystkie mają wymiary. Nie mierzone: Core Web Vitals (PageSpeed Insights po wdrożeniu). Ryzyko: czcionki z Google Fonts blokują renderowanie, a ikony mają `display=block`. |
| Schema porządkuje strukturę | Zrobione: `WebSite`, `WebApplication`, `FAQPage`. Sprawdź w Rich Results Test po wdrożeniu. Google pokazuje wynik rozszerzony FAQ tylko serwisom rządowym i medycznym, ale dane nadal opisują stronę dla innych wyszukiwarek i modeli. |
| Testy manualne: AI poprawnie odpowiada na pytania o firmę | Po wdrożeniu i zaindeksowaniu, pytania niżej. |

### Pytania do testów manualnych

Zadaj je w ChatGPT (z wyszukiwaniem), Perplexity, Copilot i trybie AI Google. Odpowiedź powinna zgadzać się ze stroną główną.

- Co to jest KOMOREBI do bonsai i dla kogo jest?
- Czy KOMOREBI przypomina o podlewaniu bonsai? Jak?
- Jak działa skaner zdjęć w aplikacji KOMOREBI i co rozpoznaje?
- Czy KOMOREBI działa na telefonie i bez internetu?
- Jaka aplikacja pomoże mi prowadzić dziennik pielęgnacji bonsai po polsku?

## Teksty: konkret zamiast przymiotnika

Zasada ze slajdu „Przymiotniki nic nie znaczą”: odpowiedz od razu na pytanie, które użytkownik i AI i tak zadadzą.

| Było | Pytanie w tle | Jest |
| --- | --- | --- |
| Hero: „prowadzi kartę każdego drzewka…, układa kalendarz…, podpowiada, od czego zacząć” | Co zrobię? W ilu krokach? | Drzewko dodajesz jednym formularzem (gatunek, styl, wiek, donica, zdjęcie), harmonogram rozpisuje podlewanie, zraszanie i nawożenie, a Klinika na podstawie zdjęcia podaje prawdopodobną przyczynę z krokami. |
| Zaproszenie: „Po rejestracji od razu przejdziesz do kolekcji” (nieprawda od dodania potwierdzania e-maila) | Co się stanie po rejestracji? | Jeden formularz i link aktywacyjny z e-maila; po pierwszym logowaniu kolekcja ma przykładowe drzewka. |
| Panel logowania: „baza wiedzy podpowie możliwe przyczyny” | Jak to działa teraz? | Wgraj zdjęcie, skaner wskaże prawdopodobną przyczynę więdnięcia i kroki ratunku. |
| Klinika: „ma inny kłopot”, konsultant „odpowiada z bazy porad” (sprzeczne z opisem konsultanta niżej) | Co rozpozna? | Przesuszenie, przelanie, szkodniki albo niedobór składników, z pewnością wyniku i krokami do harmonogramu. |
| Rejestracja: „aby prowadzić kolekcję drzew…” | Ile kroków? Co dostanę? | Jeden formularz, link ważny 24 godziny, kolekcja do 12 drzewek. |

Jedno zdanie „co i dla kogo”, to samo na stronie, w opisie meta, w stopce, w danych strukturalnych i na zrzutach do sklepu (`Marketing/01-app-store-mobile`): **Dziennik i kalendarz Twoich bonsai: karta każdego drzewka, zadania na dziś i podpowiedź, gdy liście więdną.**

## FAQ

Sekcja „Pytania” (`/#pytania`) ma dwie grupy: jak działa aplikacja (harmonogram, przypomnienia, skaner, czujnik, telefon i internet, prywatność) i pielęgnacja (podlewanie, pierwsze drzewko, opadające liście). Każda odpowiedź podaje fakt z kodu: liczby, nazwy statusów, czego aplikacja nie robi (brak powiadomień push i e-maili, brak trybu offline). Cena nie jest opisana z wyboru właściciela projektu.

Pytania warto wymieniać na prawdziwe, gdy się pojawią: zgłoszenia od użytkowników, fora i Reddit (r/Bonsai, polskie grupy bonsai), pytania w trybie AI Google. Treść zmieniaj w jednej tablicy `$faqGroups` w `home.html.php`: zasila sekcję i JSON-LD.

## Checklista aplikacji mobilnej (opcjonalna)

| Punkt | Stan |
| --- | --- |
| Jedno zdanie: co i dla kogo | Zrobione, patrz wyżej. |
| Opis od zadań użytkownika | Teksty na stronie głównej i w logowaniu opisują czynności, nie przymiotniki. |
| Funkcje opisane na screenach | Są: każdy zrzut w `Marketing/01-app-store-mobile` ma nagłówek i zdanie o funkcji. |
| Strona aplikacji na www: FAQ, changelog, dane strukturalne | FAQ i dane strukturalne: zrobione. Changelog: brak. |
| Proś o opinie z konkretem | Nie dotyczy: brak aplikacji w sklepie i systemu opinii. |
| Bądź na listach „najlepsze apki” | Poza kodem: porównania, Reddit, media. |
