# DESIGN.md

Kierunek wizualny KOMOREBI. Przed praca nad wygladem przeczytaj ten plik, a potem zasady antislop (filtr). Kazda decyzja ponizej ma jednozdaniowy powod.

## Design Read

Aplikacja do pielegnacji bonsai (publiczna strona glowna + narzedzia po zalogowaniu) dla polskich hobbystow, w stylu papier washi i tusz: lesna zielen jako tusz, jeden akcent terakoty.

Dial: ENERGY 2 / RHYTHM 2 / MOTION 2. Strona glowna ma MOTION 3 (parallax warstw tla zamowiony przez wlasciciela projektu).

## Paleta (role, nie dekoracja)

| Rola | Jasny | Ciemny | Powod |
| --- | --- | --- | --- |
| Tlo `--c-surface` | `#fbf9f4` papier washi | `#141512` tusz sumi | cieply papier zamiast sterylnej bieli; w nocy tlem jest czern, ktora w dzien pisze sie tekst (`--c-on-surface`), prawie bez nasycenia, zeby motyw byl ciemny, a nie zielony |
| Tusz `--c-primary` | `#072417` | `#b3d1bf` | tekst, naglowki, glowny przycisk w kolorze igiel sosny |
| Mech `--c-secondary` | `#486554` | `#a6c8b3` | kicker, stan zdrowy, drugorzedne informacje |
| Akcent `--c-tertiary` | `#944929` | `#f2a886` | terakota donicy: tylko glowna akcja, ostrzezenie, stan pilny |
| Pas `--c-band` | `#072417` | `#252622` | ciemna sekcja (protokol ratunkowy), ciemna w obu motywach; w nocy o ton jasniejsza od tla |

- Dwie warstwy w `:root` (sekcja 1 `public/css/style.css`): paleta `--p-*` (kazda barwa zapisana raz) i role `--c-*`, ktore z niej biora. Dzien i noc zamieniaja te same barwy miejscami: sumi `--p-sumi` to tekst dnia i tlo nocy, `--p-linen` to ciemniejszy papier dnia i tekst nocy, `--p-forest`, `--p-lichen`, `--p-graphite`, `--p-dew` i `--p-sage` tez pracuja w obu motywach. Odcien potrzebny w jednej roli (np. karta nocy `#1d1e1b`) zostaje literalem przy tej roli.
- W nocy zielen jest tylko akcentem (naglowki, przyciski, zaznaczenie w menu), nigdy duza powierzchnia. Powod: zdjecia drzewek najlepiej wygladaja na neutralnej ciemnej szarosci, a zielone tlo gasilo zielen lisci. Czysta czern odrzucona: za ostry kontrast z jasnymi zdjeciami.
- Najwyzej 2 kolory rdzenia (tusz, mech) + 1 akcent (terakota); neutralne nie licza sie do palety.
- Akcent pojawia sie w jednym, dwoch miejscach na ekranie. Kicker, ikona i ramka nie dostaja terakoty "dla ozdoby".
- W komponentach kolory tylko przez role `--c-*`. Literal koloru wolno uzyc tylko dla tekstu na zdjeciu (`#fff` na przyciemnieniu).

## Typografia

- Naglowki: Noto Serif (prawdziwa kursywa i polskie znaki) z Zen Old Mincho jako zrodlem kanji. Powod: kontrast kreski jak w japonskim Mincho, czyli pedzel na papierze.
- Tekst: Zen Kaku Gothic New. Powod: japonski grotesk rysowany dla kanji i lacinki z polskimi znakami, wiec 木漏れ日 i polski tekst maja jeden glos.
- Kicker (`.eyebrow`): zwykla wielkosc liter, 14 px, kolor mchu. Bez wersalikow z rozstrzeleniem.

## Motyw tozsamosci

Termin japonski obok polskiego: romaji kursywa szeryfowa + kanji w Mincho (`.term`), np. `Moyogi 模様木`, `Shunbun 春分`. Uzywany tam, gdzie tresc naprawde ma japonska nazwe (style formowania, pory sekki, znak marki), nigdy jako ozdobnik bez znaczenia.

## Znak marki

- Znak laczy nazwe z drzewkiem: 木漏れ日 (komorebi) to slonce przeswitujace miedzy liscmi, wiec na bonsai w stylu moyogi male slonce zaglada miedzy gorna i prawa korone. Promienie wychodza ze slonca, ale widac je tylko w przeswitach (korony i pien je zaslaniaja), a czesci koron najblizej slonca jasnieja jak liscie pod swiatlo. Drzewko: zwezajacy sie pien w ksztalcie litery S (jedna bryla), trzy splaszczone korony w trojkacie nierownobocznym (szczyt, prawa, nizsza lewa), niska donica. Bez cieniowania, blyskow, galazek i faktury: kazda czesc ma jedna barwe (faktury koron, luki i linie, odrzucone, bo zasmiecaly sylwetke).
- Barwy: tokeny rysunkow (`--c-bark`, `--c-needle`, `--c-pot`) plus dwa tokeny znaku: `--c-sun` (slonce, promienie z przezroczystoscia 0.3) i `--c-needle-sunlit` (liscie pod swiatlo). To ten sam wyjatek od palety co ilustracje: drzewko i swiatlo maja wygladac naturalnie, a zolc slonca pojawia sie tylko w znaku, w przelaczniku motywu i na drodze slonca w harmonogramie. Kafelek ma papierowe tlo (`--c-surface-lowest`) z cienka linia, wiec zielen i terakota czytaja sie w obu motywach. Panel logowania jest ciemny w obu motywach, dlatego jego kafelek ma `color-scheme: light`.
- Zrodlo: `public/views/components/logo-mark.html.php` (SVG wpisany raz, wstawiany `include` w naglowkach, panelu bocznym, stopce i stronach logowania; kazdy egzemplarz dostaje losowe `id` przyciecia koron, bo znak bywa kilka razy na stronie), reguly `.logo-*` w sekcji 11 `style.css`. Ikona karty przegladarki `public/favicon.svg` ma te same ksztalty ze stalymi barwami wersji jasnej (nie czyta tokenow), wiec zmieniajac znak popraw oba pliki. Wersja do druku i prezentacji: `public/images/komorebi-logo.jpg` (1024 x 1024 px, tlo papieru `#fbf9f4`, eksport `favicon.svg`); po zmianie znaku wyeksportuj ja ponownie.
- Czytelnosc: znak zajmuje caly kafelek 40 px z marginesem ok. 3 px; korony i donica sa duzymi, plaskimi bryłami, bo cienkie detale znikaja w tej skali (przy 16 px promienie zanikaja, a slonce zostaje jako zolta kropka przy koronach). Nie dodawaj mu cienia, poswiaty ani gradientu.

## Zdjecia

- Prawdziwe bonsai, najlepiej na jasnej scianie: tlo gra z papierem washi, a drzewko zostaje jedynym bohaterem kadru. Gatunek i styl na zdjeciu zgadzaja sie z opisem okazu.
- Strona glowna ma jedno zdjecie na sekcje i kazde cos mowi: hero (temat), korzenie (przelanie), trzy style. Obok nich sa prawdziwe ekrany aplikacji (`public/images/app/<ekran>-<jezyk>-<motyw>.webp`), bo gosc musi zobaczyc, co dostaje. Po zmianie wygladu kolekcji albo harmonogramu zrob je ponownie na koncie `hodowca` (1200 x 840 px i 390 x 740 px).
- WebP, co najmniej 2x szerokosci wyswietlania. Zrodlo: Wikimedia Commons (CC0, domena publiczna, CC BY); autor i licencja trafiaja do listy w `components/site-footer.html.php`.
- Plansza projektu (kolory z udzialami, kroje, ekrany): `docs/mockup/komorebi-mockup.pdf`, zrodlo `docs/mockup/index.html`.
- Historyjki uzytkownika i przypadki uzycia w PDF: `docs/user-stories/komorebi-user-stories.pdf`, `docs/use-cases/komorebi-use-cases.pdf`. Tresc zmieniaj w `docs/user-stories.md` i `docs/use-cases.md`, potem uruchom `node docs/user-stories/build.mjs` i `node docs/use-cases/build.mjs` (wspolny wyglad: `docs/pdf/`). Po zmianie wygladu aplikacji odswiez najpierw zrzuty README, planszy i PDF-ow: `node docs/pdf/capture.mjs`. Kryteria maja kwadraty do odhaczenia, bo dzialaja jak zadania w harmonogramie; terakota oznacza odstepstwo od glownego przebiegu.

## Kolekcja i harmonogram

- Drzewko widac zawsze, gdy jest o nim mowa: duze zdjecie najpilniejszego, galeria okazow, zdjecie przy zadaniu i miniatura przy najblizszym zabiegu. Powod: to aplikacja o drzewkach, a lista bez zdjec wygladala jak tabela.
- W galerii okaz stoi na pasku swojej wilgotnosci jak na polce: jedna linia jest i podstawa zdjecia, i danymi.
- Droga slonca (`partials/season-arc.html.php`) to 24 pory sekki nad bonsai ze znaku marki, ze sloncem w miejscu liczonym z daty (najwyzej Geshi, najnizej Toji). Tlo `--c-sky`, slonce `--c-sun`: to trzecie miejsce na zolc slonca, obok znaku i przelacznika motywu, bo pokazuje to samo slonce. Po zmianie dnia w harmonogramie slonce jedzie po luku z miejsca, w ktorym jest, i rozblyska, a nowa pora zaznacza sie obraczka wokol kropki. Czwarte i ostatnie to punkty pnia w Studiu.
- Gdy nic nie czeka na zabieg, miejsce listy zajmuje zdjecie drzewka z kolekcji, codziennie innego. Spokojny dzien ma wygladac jak nagroda, nie jak brak danych.

## Karta okazu

- Otwiera ja portret drzewka na pasku wilgotnosci, tak jak w galerii kolekcji, a obok pionowy zwoj z japonska nazwa drzewka (albo stylu). Dane stoja obok zdjecia, nie na nim. Powod: tak wyglada tokonoma, a zdjecie i liczby nie walcza o miejsce.
- Rok drzewka (`partials/passport-year.html.php`) to sloje: wokol zdjecia pierscien na kazdy zabieg z kalendarza gatunku, z zaznaczonym biezacym miesiacem. Te same terminy sa na liscie obok, wiec kolo nie jest jedynym zrodlem informacji.
- Harmonogram i historia to wiersze przedzielone liniami, bez ramek; w historii rok stoi duzy z lewej. Ramke ma tylko rok drzewka.
- Pusta sekcja jest od razu miejscem na dzialanie (pole dodawania zdjecia), a historia wlasnego drzewka zaczyna sie od dnia, w ktorym trafilo do kolekcji.

## Profil

- Portret otaczaja sloje: jeden pierscien za kazdy rok z bonsai, najnowszy najgrubszy, a liczba lat stoi pod spodem. Powod: tak liczy sie wiek drzewa, wiec staz hodowcy mowi jezykiem aplikacji. Bez podanego roku slojow nie ma.
- Sloje narastaja od srodka raz po wejsciu na strone (do 720 ms), a awatar z menu rosnie w portret. Powod: strone otwiera sie rzadko, a ruch tlumaczy, czym sa pierscienie.
- Drzewka sa tu portretami od najstarszego, bez wilgotnosci i stanu, bo profil mowi o hodowcy, nie o zadaniach.
- Strona mowi wprost, kto widzi profil, i prowadzi do przelacznika. Domyslnie nikt poza wlascicielem.
- Lista hodowcow to portrety w slojach obok siebie, jak przekroje pni, bez ramek i bez animacji slojow. Powod: roznice stazu widac na pierwszy rzut oka, a lista nie miga.

## Klinika

- Skaner ma obok siebie kadr, a nie pusta liste: jedno zdjecie klonu (`exam-maple.webp`), po ktorym obiektyw przejezdza (700 ms) do wybranej czesci: liscie, kora, podloze; drut ma osobne zdjecie. Narozniki celownika mowia, ze tak ma wygladac zdjecie do skanera, a pod kadrem sa objawy i ich znaczenie. Powod: prawa strona ma pomagac takze komus, kto nie ma jeszcze zadnego skanu. Dziala samym CSS (`:has()`).
- Drzewko wybiera sie ze zdjecia, najslabsze pierwsze, z wilgotnoscia w kolorze ostrzezenia. Powod: hodowca poznaje drzewko, nie pozycje listy.
- Zdjecie skanu stoi na pasku kondycji, jak okaz w kolekcji na pasku wilgotnosci. Najnowszy skan jest duzy i mowi, co zrobic, starsze obok pokazuja postep.
- Konsultant podpowiada pytania o drzewka z kolekcji, a protokol ratunkowy pokazuje najsuchsze z nich i zapisuje kroki przy tym okazie. Gdy zadne nie jest przesuszone, pas zostaje bez zdjecia.

## Studio

- Najpierw warsztat, potem wiedza: model wlasnego drzewka jest pod naglowkiem, a style, kalendarz i drut nizej. Powod: sama lektura byla poradnikiem, nie studiem.
- Model stoi na tle nieba (`--c-sky`) bez ramek i siatki 3D, a liscie, kora i donica to wycinki zdjecia, nie rysunek i nie paleta: hodowca ma rozpoznac swoje drzewko. Ziemia to osobne ziarna podloza i mech w proporcji i kolorze ze zdjecia. Male zdjecie zostaje w rogu do porownania.
- Zmiany wygladaja jak w pracowni: wygieta galaz dostaje miedziany drut, usunieta zostawia jasny sek, jin zostaje bez kory. Dlatego nie trzeba dymkow z potwierdzeniem.
- Punkty na pniu sa w kolorze slonca (`--c-sun`), zeby odroznic je od numerow galezi. Panel obok to jedna kolumna przedzielona liniami.
- Na telefonie model jest przyklejony u gory, a suwaki przewijaja sie pod nim.

## Ksztalt i glebia

- Promienie: 2 px przyciski i pola (ciete jak papier), 12 px karty i panele, pelne zaokraglenie tylko dla awatarow i przelacznikow. Powod: roznica promienia odroznia akcje od pojemnika.
- Karty leza plasko: tlo `--c-surface-lowest` + linia `--c-divider`. Cien (`--shadow-md/lg`) tylko dla warstw nad trescia: menu konta, panel powiadomien, toast, okno dialogowe.
- Rozmycie (`backdrop-filter`) tylko na przyklejonym naglowku strony publicznej.

## Ruch

- Im czesciej cos widac, tym mniej sie rusza: wcisniecie 160 ms, panele 200 ms, przejscie miedzy stronami 220 ms, skroty klawiaturowe i podpowiedzi wyszukiwarki bez animacji. Krzywe tylko z tokenow (`--ease-out`, `--ease-in-out`, `--ease-drawer`), nigdy `ease-in`.
- Odslanianie przy przewijaniu (sekcja 17 `style.css`) prowadzi wzrok do kolejnej sekcji; parallax tylko na stronie glownej. W aplikacji po zalogowaniu przesuniecie jest krotsze (20 px), bo tam sie czyta i klika.
- To, co uzytkownik moze kliknac dwa razy szybko (panele, toasty, przelaczniki), uzywa przejsc, a nie klatek kluczowych, zeby zawracalo z miejsca, w ktorym jest. Wyjscie jest krotsze niz wejscie.
- Bez petli (wyjatek: wskaznik trwajacej pracy). Dzwonek dzwoni tylko, gdy przybylo powiadomien.
- Zmiana motywu to komorebi: swiatlo rozlewa sie od przelacznika na cala strone miekkim brzegiem, a przy ciemnym motywie cofa sie do niego (sekcja 21 `style.css`, `switchTheme()` w `app.js`, 900 ms). Bez ostrych plam i stromej krzywej: pol ekranu bielalo wtedy w jednej klatce i wygladalo to jak blad. Powod: rzadki moment, ktory opowiada nazwe marki. Na ekranie dotykowym motywy tylko sie przenikaja (`opacity`, 480 ms), a slonce i ksiezyc w przelaczniku graja dalej: maska na caly ekran blyskala na telefonie biela.
- Przejscie na inna strone mowi, dokad sie idzie: zaznaczenie w menu przesuwa sie na nowa pozycje, tresc wjezdza z tej samej strony (16-20 px, 220 ms), a zdjecie drzewka rosnie z listy w karte okazu (300 ms) i z niej wraca.
- Zmiana jezyka: nowa wersja odslania stara w strone, w ktora idzie suwak PL / EN (500 ms), w tym samym miejscu strony. Powod: uklad jest ten sam, zmieniaja sie tylko slowa.
- `prefers-reduced-motion`: znika przesuwanie, zostaje przenikanie i kolor; motyw zmienia sie od razu.

## Tresc

- Liczby tylko z danych aplikacji (kolekcja, harmonogram, skany). Bez wymyslonych statystyk, opinii, liczby uzytkownikow, numerow telefonu i nazw "silnikow".
- Konsultant w klinice to po prostu konsultant: nie reklamujemy modelu, ktory za nim stoi, i nie obiecujemy diagnozy.
- Bez myslnika em (—) w tekstach interfejsu; uzywaj przecinka, dwukropka lub nawiasu.
- Przyciski mowia, co sie stanie ("Zapisz zabieg", "Sprawdz ryzyko"), nie "Dowiedz sie wiecej".

## Motyw jasny i ciemny

- Przelacznik to okienko z sosna ze znaku marki: w dzien slonce z lewej, w nocy ksiezyc i gwiazdy; slonce zachodzi za drzewko, a zza niego wschodzi ksiezyc. Barwy `--c-sun`, `--c-moon`, `--c-sky`, `--c-needle`, `--c-bark`; stan liczy zmienna `--night` (0 lub 1) z motywu na ekranie, wiec obrazek jest poprawny bez JS.
- Domyslnie motyw systemu (`prefers-color-scheme`), zmieniany na zywo razem z ustawieniem komputera. Przelacznik (`components/theme-toggle.html.php`) wymusza motyw inny niz systemowy i zapisuje go w ciasteczku `theme` przez `POST /theme`; wybranie z powrotem motywu systemowego usuwa ciasteczko. Dziala bez JS, a `app.js` zmienia motyw bez przeladowania i zapisuje go tez w `localStorage` (`komorebi-theme`). Skrypt w `<head>` naklada zapisany motyw przed pierwszym renderem (bez migniecia), gdy serwer nie zna wyboru; wybor z ciasteczka ma pierwszenstwo i nadpisuje `localStorage`, otwarte karty przelaczaja sie razem przez zdarzenie `storage`.
- Kazdy nowy styl sprawdz w obu motywach (kontrast WCAG AA: 4.5:1 tekst, 3:1 duzy tekst i ikony).
