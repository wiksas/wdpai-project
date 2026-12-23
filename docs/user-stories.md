# Historyjki użytkownika

Format: *Jako [rola] chcę [cel], aby [korzyść].* Każda historyjka ma kryteria akceptacji i odnośnik do wymagań z [specification.md](specification.md). Wersja do druku i prezentacji: [user-stories/komorebi-user-stories.pdf](user-stories/komorebi-user-stories.pdf), generowana z tego pliku (`node docs/user-stories/build.mjs`).

Role:
- **Gość**: osoba niezalogowana, także ta, która właśnie zakłada konto.
- **Hodowca**: zalogowana osoba z potwierdzonym adresem e-mail, widzi własne dane i profile, które inni zgodzili się pokazać.
- **Użytkownik**: gość albo hodowca, gdy funkcja działa tak samo dla obu.
- **Administrator**: konto z rolą `admin`, zarządza kontami i ma też własną kolekcję.

## 1. Konto i dostęp

Od założenia konta do bezpiecznego wylogowania. Kolekcja jest prywatna, dopóki właściciel nie pokaże profilu.

### US-01 Rejestracja konta
Jako gość chcę założyć konto z własnym loginem, aby prowadzić własną kolekcję drzewek.

Kryteria akceptacji:
- Formularz zawiera login, imię, adres e-mail, hasło z powtórzeniem, poziom doświadczenia, gatunki (opcjonalnie) i zgodę.
- Login ma 3–30 znaków i zaczyna się literą; login i e-mail są unikalne bez względu na wielkość liter, a zajęte widać już podczas wpisywania.
- Hasło ma 8–128 znaków, a oba pola hasła są identyczne.
- Przy błędach formularz pokazuje ich listę z linkami do pól i zachowuje wpisane dane poza hasłami.
- Po wysłaniu konto czeka na potwierdzenie, a gość trafia na stronę „Sprawdź skrzynkę”.

Wymagania: FR-01, FR-02, FR-03.

### US-02 Potwierdzenie adresu e-mail
Jako gość chcę potwierdzić adres e-mail linkiem z wiadomości, aby aktywować konto.

Kryteria akceptacji:
- Po rejestracji na podany adres przychodzi wiadomość z linkiem aktywacyjnym.
- Link działa 24 godziny i potwierdza adres raz; kolejne kliknięcie tylko prowadzi do logowania.
- Po kliknięciu gość trafia na logowanie z wpisanym loginem.
- Wygasły link pokazuje „Link wygasł” i przycisk wysłania nowego, a błędny lub zastąpiony nowszym „Link nie działa”.

Wymagania: FR-04.

### US-03 Ponowne wysłanie linku
Jako gość chcę wysłać link aktywacyjny ponownie, aby dokończyć rejestrację, gdy wiadomość nie dotarła.

Kryteria akceptacji:
- Ponowna wysyłka jest na stronie „Sprawdź skrzynkę”, przy wygasłym linku i po próbie logowania na niepotwierdzone konto.
- Nowy link unieważnia poprzedni, a kolejny można wysłać najwcześniej po minucie.
- Odpowiedź jest taka sama bez względu na to, czy konto istnieje.

Wymagania: FR-04.

### US-04 Logowanie
Jako hodowca chcę zalogować się loginem albo adresem e-mail, aby wrócić do swojej kolekcji.

Kryteria akceptacji:
- Pole przyjmuje login albo e-mail, bez względu na wielkość liter.
- Błędne dane dają jeden komunikat „Nieprawidłowy login lub hasło”, który nie zdradza, czy konto istnieje.
- Po 5 nieudanych próbach w 15 minut logowanie jest wstrzymane i strona mówi, kiedy spróbować ponownie.
- Konto niepotwierdzone albo zablokowane nie zaloguje się, a przyczynę widać dopiero po poprawnym haśle.
- Po zalogowaniu hodowca trafia do kolekcji albo na stronę, z której został przekierowany.

Wymagania: FR-05.

### US-05 Wylogowanie
Jako hodowca chcę się wylogować z menu konta, aby nikt inny nie korzystał z mojej sesji.

Kryteria akceptacji:
- Po wylogowaniu strony aplikacji prowadzą do logowania, a przycisk Wstecz nie pokazuje danych.
- Sesja wygasa sama po 2 godzinach bezczynności i najpóźniej po 12 godzinach.

Wymagania: FR-06.

### US-06 Ochrona prywatnych stron
Jako hodowca chcę, aby moja kolekcja, zdjęcia i harmonogram były dostępne tylko po zalogowaniu, aby nikt obcy ich nie oglądał.

Kryteria akceptacji:
- Gość wchodzący na stronę aplikacji trafia na logowanie.
- Adres cudzej karty drzewka, skanu albo pliku nie pokazuje danych, tylko błąd „Nie znaleziono”. Wyjątkiem jest profil pokazany za zgodą (US-33).

Wymagania: FR-06, FR-11.

## 2. Wygląd i język

Ustawienia działają na każdej stronie, także przed zalogowaniem.

### US-07 Motyw jasny i ciemny
Jako użytkownik chcę mieć motyw zgodny z ustawieniem komputera i móc go przełączyć, aby wygodnie czytać w dzień i w nocy.

Kryteria akceptacji:
- Bez wyboru strona używa motywu systemu i zmienia się razem z nim.
- Przełącznik zapamiętuje inny motyw na rok, a powrót do motywu systemu usuwa ten wybór.
- Przełącznik działa także bez JavaScriptu.

Wymagania: FR-20.

### US-25 Język polski i angielski
Jako użytkownik chcę przełączyć stronę na angielski, aby korzystać z niej bez znajomości polskiego.

Kryteria akceptacji:
- Zmieniają się teksty strony, komunikaty i daty, a wpisane przez hodowcę nazwy i notatki zostają bez zmian.
- Po zmianie zostaję na tej samej stronie, a wybór jest pamiętany przez rok.

Wymagania: FR-24.

## 3. Strona publiczna

Gość dostaje pomoc od razu, zanim zdecyduje się na konto.

### US-08 Szybka ocena ryzyka
Jako gość chcę ocenić ryzyko uschnięcia drzewka na podstawie gatunku, podłoża, podlewania i światła, aby wiedzieć, co poprawić.

Kryteria akceptacji:
- Wynik w procentach, poziom ryzyka, główne czynniki i zalecana akcja zmieniają się od razu po zmianie odpowiedzi.
- Bez JavaScriptu formularz pokazuje wartości domyślne i prowadzi do Kliniki.

Wymagania: FR-07.

### US-09 Pierwsza pomoc i style formowania
Jako gość chcę przeczytać protokół ratunkowy i opis klasycznych stylów, aby zareagować na objawy i poznać podstawy.

Kryteria akceptacji:
- Strona główna opisuje przyczyny usychania, kroki pierwszej pomocy i style formowania.
- Sekcja „Pytania” odpowiada na pytania o pielęgnację i działanie aplikacji.

Wymagania: FR-07.

## 4. Kolekcja i karta okazu

Najpilniejsze drzewko jest zawsze na górze, a każde ma własną kartę.

### US-10 Przegląd kolekcji
Jako hodowca chcę zobaczyć, które drzewka wymagają teraz zabiegu, aby zacząć od najpilniejszych.

Kryteria akceptacji:
- Sekcja „Wymaga zabiegu teraz” pokazuje drzewka do podlania lub korekty drutu, a najpilniejsze jest największe.
- Galeria wszystkich okazów pokazuje zdjęcie, wilgotność podłoża, stan i ostatnie podlanie.
- Panel boczny podaje zdrowie kolekcji i liczbę drzewek do podlania.

Wymagania: FR-08.

### US-11 Filtrowanie i wyszukiwanie
Jako hodowca chcę filtrować kolekcję i szukać po nazwie, gatunku, stylu lub donicy, aby szybko znaleźć drzewko.

Kryteria akceptacji:
- Filtry: wszystkie, iglaste, liściaste, wymagające uwagi. Działają także bez JavaScriptu.
- Wyszukiwarka w górnym pasku podpowiada drzewka podczas pisania na każdej stronie aplikacji.
- Gdy nic nie pasuje, strona podaje przyczynę i drogę powrotu do pełnej listy.

Wymagania: FR-08.

### US-26 Własne drzewka
Jako hodowca chcę dodać, poprawić i usunąć własne drzewko, aby aplikacja prowadziła moją prawdziwą kolekcję.

Kryteria akceptacji:
- Formularz przyjmuje nazwę, wiek, gatunek, rodzaj, styl oraz opcjonalnie donicę, miejsce na mapie i zdjęcie.
- Nowe drzewko od razu ma kartę, zadania w harmonogramie i model w Studiu.
- Kolekcja mieści 12 drzewek; po zapełnieniu aplikacja o tym mówi.
- Usunięcie drzewka usuwa też jego zdjęcia i skany.

Wymagania: FR-21.

### US-27 Rok drzewka na karcie
Jako hodowca chcę zobaczyć na karcie drzewka terminy zabiegów na cały rok i zadania na 7 dni, aby wiedzieć, co robić z tym konkretnym okazem.

Kryteria akceptacji:
- Karta otwiera się zdjęciem, wilgotnością podłoża i stanem na dziś.
- Pierścienie wokół zdjęcia pokazują miesiące zabiegów, a lista obok podaje te same terminy słowami.
- Zadania z najbliższych 7 dni można odhaczyć na karcie.
- Kartę można wydrukować.

Wymagania: FR-25.

### US-12 Rejestrowanie zabiegów
Jako hodowca chcę zapisać podlanie albo korektę drutu, aby stan drzewka i harmonogram były aktualne.

Kryteria akceptacji:
- Po zapisie zmienia się wilgotność, stan i data podlania, a także podsumowanie kolekcji i liczba powiadomień.
- Zapis nie przeładowuje strony, a bez JavaScriptu działa zwykły formularz.

Wymagania: FR-09.

### US-13 Dziennik obserwacji
Jako hodowca chcę zapisywać krótkie notatki o kolekcji, aby śledzić zmiany w czasie.

Kryteria akceptacji:
- Wpis ma 3–500 znaków, a dziennik przechowuje 200 ostatnich wpisów.
- Pusty dziennik mówi, gdzie pojawi się pierwszy wpis.

Wymagania: FR-10.

### US-14 Zdjęcia i filmy okazu
Jako hodowca chcę dodawać zdjęcia i krótkie filmy do karty drzewka, aby porównywać jego wygląd w kolejnych sezonach.

Kryteria akceptacji:
- Zdjęcie JPG, PNG lub WebP ma do 2 MB, a film MP4 lub WebM do 20 MB. Duże zdjęcia zmniejsza przeglądarka.
- Konto mieści 60 plików, a każdy można usunąć.
- Pliki dodane na karcie widzi tylko ich właściciel.

Wymagania: FR-11.

### US-28 Czujnik wilgotności
Jako hodowca chcę podłączyć czujnik w donicy, aby karta pokazywała prawdziwą wilgotność podłoża.

Kryteria akceptacji:
- Jedno drzewko ma jeden czujnik, a jego klucz dostępu widać tylko raz, przy dodaniu.
- Kalibracja ma dwa punkty: odczyt w suchym i w mokrym podłożu.
- Odczyt młodszy niż 12 godzin zastępuje wilgotność startową, a wynik poniżej 40% dodaje drzewko do pilnych.
- Czujnik można odłączyć albo wystawić mu nowy klucz.

Wymagania: FR-22.

## 5. Studio formowania

Próba na modelu, zanim nożyce dotkną gałęzi.

### US-15 Style klasyczne
Jako hodowca chcę porównać pięć klasycznych stylów, aby wybrać kierunek formowania drzewka.

Kryteria akceptacji:
- Chokkan, Moyogi, Shakan, Kengai i Fukinagashi mają rysunek z trójkątem korony, opis i polecane gatunki.
- Rysunek wskazuje wierzchołek, nasadę i gałąź dominującą.

Wymagania: FR-12.

### US-16 Kalendarz zabiegów gatunku
Jako hodowca chcę zobaczyć, w których miesiącach wykonać zabiegi dla danego gatunku, aby nie ciąć w złym terminie.

Kryteria akceptacji:
- Kalendarz odróżnia najlepsze i możliwe miesiące dla każdego zabiegu i zaznacza bieżący.
- Wskazówka dotyczy bieżącego miesiąca, a pilne ostrzeżenie jest wyróżnione.
- Kalendarz można wydrukować.

Wymagania: FR-12.

### US-17 Dobór drutu i kąt owijania
Jako hodowca chcę dobrać grubość drutu do średnicy gałęzi i sprawdzić kąt owijania, aby drut nie wrósł w korę.

Kryteria akceptacji:
- Kalkulator podaje grubość drutu z aluminium lub miedzi, czas do kontroli i sposób zakotwiczenia.
- Wzorzec kąta ostrzega przed owinięciem zbyt ciasnym (poniżej 30°) i zbyt luźnym (powyżej 55°).

Wymagania: FR-13.

### US-18 Model własnego drzewka
Jako hodowca chcę formować model mojego drzewka zbudowany z jego zdjęcia, aby zobaczyć skutek cięcia i drutowania, zanim dotknę rośliny.

Kryteria akceptacji:
- Model ma pień, gałęzie, kolory i donicę ze zdjęcia, a źle odczytane punkty można przesunąć.
- Gałąź można wygiąć, skrócić, prześwietlić, usunąć lub zamienić w jin, a każdą zmianę cofnąć.
- Wskazówki mają uzasadnienie i dobry miesiąc, a każdą można zastosować na modelu.
- Usunięcie ponad 1/3 ulistnienia daje ostrzeżenie.
- Model czeka przy kolejnej wizycie, a plan trafia do harmonogramu jednym przyciskiem.
- Aplikacja mówi wprost, że tył drzewka jest przybliżony, bo nie widać go na zdjęciu.

Wymagania: FR-14.

## 6. Klinika

Zdjęcie, prawdopodobna przyczyna i kroki, które można zapisać w harmonogramie.

### US-19 Skan zdjęcia
Jako hodowca chcę wgrać zdjęcie chorego drzewka, aby poznać prawdopodobną przyczynę i kroki ratunku.

Kryteria akceptacji:
- Wynik zawiera przyczynę, pewność, objawy widoczne na zdjęciu, kroki i sposób sprawdzenia diagnozy.
- Opis ostatnich zdarzeń (do 500 znaków) pomaga wybrać przyczynę, a wynik pokazuje, co z niego wynikło.
- Wynik jest nazwany podpowiedzią, nie diagnozą.
- Gdy model wizyjny nie odpowiada, przeglądarka ocenia samą barwę liści.

Wymagania: FR-15.

### US-29 Postęp między skanami
Jako hodowca chcę przypisać skan do drzewka i porównać go z poprzednim, aby wiedzieć, czy leczenie działa.

Kryteria akceptacji:
- Skan przypisany do drzewka widać na jego karcie, razem ze zmianą kondycji od poprzedniego skanu.
- Zdjęcie skanu można powiększyć, ocenić ponownie albo usunąć.
- Historia przechowuje 30 ostatnich skanów.

Wymagania: FR-15.

### US-20 Pytanie do konsultanta
Jako hodowca chcę zapytać o objawy lub zabieg własnymi słowami, aby dostać poradę dla mojego drzewka.

Kryteria akceptacji:
- Pytanie ma 3–300 znaków, a konsultant pamięta wcześniejszą rozmowę.
- W pytaniu o konkretne drzewko odpowiedź uwzględnia jego stan i wilgotność podłoża.
- Konsultant nie zgaduje wilgotności powietrza, bo aplikacja jej nie mierzy.
- Gdy model językowy nie odpowiada, porada pochodzi z bazy wiedzy.

Wymagania: FR-16.

### US-21 Protokół ratunkowy do harmonogramu
Jako hodowca chcę jednym przyciskiem dodać kroki protokołu ratunkowego do harmonogramu, aby nie zapomnieć o żadnym.

Kryteria akceptacji:
- Protokół dotyczy najsuchszego drzewka w kolekcji.
- Trzy kroki trafiają do zadań na dziś przy tym drzewku.

Wymagania: FR-16.

## 7. Harmonogram i powiadomienia

Co zrobić dziś, co w tym tygodniu i o czym aplikacja przypomni sama.

### US-22 Zadania dnia
Jako hodowca chcę zobaczyć zadania na wybrany dzień i odhaczać wykonane, aby trzymać się planu pielęgnacji.

Kryteria akceptacji:
- Każdy dzień tygodnia pokazuje liczbę i rodzaj zabiegów, a tydzień można przewijać.
- Zadania wynikają ze stanu drzewek i pory roku albo są dodane przez hodowcę.
- Odhaczenie zapisuje się na stałe.
- Strona pokazuje bieżącą z 24 pór roku sekki i trwające okno sezonowe.

Wymagania: FR-17.

### US-23 Własne zabiegi
Jako hodowca chcę dodać własny zabieg z nazwą, opisem, godziną i rodzajem, aby harmonogram obejmował też moje plany.

Kryteria akceptacji:
- Nazwa ma 3–80 znaków, opis do 240, a rodzaj to nawadnianie, cięcie i formowanie albo pielęgnacja.
- Zabieg można przypisać do drzewka z kolekcji, także prosto z jego karty, na dowolny dzień.
- Konto mieści 100 własnych zabiegów, a każdy można usunąć.

Wymagania: FR-17.

### US-24 Powiadomienia
Jako hodowca chcę widzieć w dzwonku powiadomienia o podlewaniu, zadaniach i oknach sezonowych, aby nic mi nie umknęło.

Kryteria akceptacji:
- Powiadomienia wynikają z bieżących danych, a licznik pokazuje nieprzeczytane.
- Można oznaczyć jedno albo wszystkie jako przeczytane.
- Panel zamyka klawisz Escape i kliknięcie poza nim.

Wymagania: FR-18.

## 8. Profil i hodowcy

Kilka słów o sobie i lista osób, które zgodziły się pokazać swoje drzewka.

### US-32 Własny profil
Jako hodowca chcę uzupełnić profil o zdjęcie, miejsce, staż i kilka zdań o sobie, aby aplikacja pokazywała, kto opiekuje się kolekcją.

Kryteria akceptacji:
- Profil pokazuje dane hodowcy i jego drzewka od najstarszego.
- Każdy rok z bonsai to jeden słój wokół zdjęcia, do 40 słojów. Bez zdjęcia widać inicjały.
- Zmienić można imię, zdjęcie, miejsce, rok początku, opis do 300 znaków, poziom i gatunki. Login, e-mail i hasło zostają bez zmian.
- Przy błędach formularz pokazuje ich listę i zachowuje wpisane dane, a zdjęcie trzeba wskazać ponownie.

Wymagania: FR-26.

### US-33 Widoczność profilu
Jako hodowca chcę sam zdecydować, czy inni zobaczą mój profil, aby pokazać drzewka bez ujawniania prywatnych danych.

Kryteria akceptacji:
- Profil jest ukryty, dopóki hodowca nie zaznaczy zgody, i można go ukryć w każdej chwili.
- Pokazany profil widzą tylko zalogowani: dane z formularza oraz nazwę, gatunek, wiek i zdjęcie własnych drzewek.
- Login, e-mail, stanowisko drzewek i zabiegi nie są pokazywane.
- Zdjęcia wysyłane innym nie zawierają miejsca wykonania ani innych danych z aparatu.

Wymagania: FR-27.

### US-34 Przeglądanie hodowców
Jako hodowca chcę obejrzeć profile innych hodowców, aby zobaczyć, jakie drzewka prowadzą i od ilu lat.

Kryteria akceptacji:
- Lista zaczyna się od najdłuższego stażu i pokazuje do 24 osób na stronie.
- Profil hodowcy pokazuje drzewka, które sam dodał, bez przykładowych okazów.
- Profil ukryty, konto zablokowane i nieistniejące dają tę samą stronę „Nie znaleziono”.
- Gość, który otworzy listę, trafia na logowanie.

Wymagania: FR-27.

## 9. Administracja

Konta pod kontrolą, a każda zmiana zostaje w dzienniku.

### US-30 Lista kont
Jako administrator chcę przeglądać i wyszukiwać konta, aby szybko znaleźć osobę, która potrzebuje pomocy.

Kryteria akceptacji:
- Lista pokazuje rolę, stan konta, liczbę drzewek i ostatnie logowanie.
- Szukać można po loginie, imieniu i adresie e-mail, a wynik zawęzić do roli.
- Hodowca, który wpisze adres panelu, dostaje odmowę dostępu.

Wymagania: FR-23.

### US-31 Rola, blokada i usunięcie konta
Jako administrator chcę zmienić rolę, zablokować albo usunąć konto, aby chronić aplikację i dane hodowców.

Kryteria akceptacji:
- Zmiana roli i blokada działają od następnego kliknięcia tej osoby, także gdy jest zalogowana.
- Administrator nie zmieni ani nie usunie własnego konta, a ostatni aktywny administrator zawsze zostaje.
- Usunięcie konta usuwa jego drzewka i zdjęcia.
- Dziennik zapisuje, kto, kiedy i co zmienił.

Wymagania: FR-23.
