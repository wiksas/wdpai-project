# Testy jednostkowe

Testy sprawdzają logikę backendu bez bazy danych, sieci i serwera HTTP. Projekt nie ma zależności zewnętrznych, więc zamiast PHPUnit działa własny, mały runner (`tests/run.php`).

## Uruchomienie

Przy działających kontenerach:

```bash
docker compose exec php php tests/run.php
# albo przez Composer
docker compose exec php composer test
```

Tylko wybrane klasy (fragment nazwy, bez rozróżniania wielkości liter):

```bash
docker compose exec php php tests/run.php ByteRange
```

Bez Dockera wystarczy PHP 8.2+ z `mbstring` i `pdo_sqlite`: `php tests/run.php` w katalogu projektu.

Runner wypisuje wynik każdego testu (`PASS`, `FAIL` przy niespełnionej asercji, `ERROR` przy wyjątku) i podsumowanie. Kod wyjścia to `1`, gdy którykolwiek test nie przejdzie albo nie znaleziono testów, więc komenda nadaje się do CI.

Przykładowy wynik:

```text
PASS  ByteRangeTest::testWithoutHeaderReturnsWholeFile
...
PASS  UserTest::testToViewDoesNotExposePasswordHash

Testy: 96, zaliczone: 96, niezaliczone: 0, asercje: 410 (0.31 s)
```

## Struktura

| Plik | Rola |
| --- | --- |
| `tests/run.php` | Runner: wczytuje `tests/Unit/*Test.php`, uruchamia publiczne metody `test…` |
| `tests/bootstrap.php` | Autoloader aplikacji i klas `Tests\`, strefa czasowa, ostrzeżenia PHP zamieniane na wyjątki |
| `tests/TestCase.php` | Klasa bazowa z asercjami (`assertSame`, `assertTrue`, `assertNull`, `assertMatches`…) |
| `tests/AssertionFailed.php` | Wyjątek niespełnionej asercji |
| `tests/Support/FakePdo.php`, `FakeStatement.php` | Zastępstwo PDO dla repozytoriów: zamiast PostgreSQL odpowiada funkcja testu i zapisuje zapytania |
| `tests/Unit/*Test.php` | Testy, jedna klasa na testowaną klasę |

Izolacja: każda metoda testowa dostaje nowy obiekt klasy testowej (`setUp()` przed, `tearDown()` po), testy z sesją czyszczą `$_SESSION`. Test bez żadnej asercji jest liczony jako niezaliczony. Ostrzeżenie PHP w testowanym kodzie (np. brakujący klucz tablicy) kończy test błędem.

## Co jest pokryte

Każda klasa testowa sprawdza przypadki poprawne i niepoprawne.

| Klasa testowa | Testowany kod | Przypadki poprawne | Przypadki niepoprawne |
| --- | --- | --- | --- |
| `RegistrationRulesTest` | `App\Service\RegistrationRules` | normalizacja loginu i e-maila, wolny login i e-mail, granice długości loginu (3 i 30 znaków) | zajęty login i e-mail, loginy zastrzeżone (`admin`, `root`…), zły format loginu (cyfra na początku, `@`, spacja, polskie znaki, za krótki, za długi), zły lub za długi e-mail; przy złym formacie baza nie jest pytana |
| `ByteRangeTest` | `App\Support\ByteRange` (nagłówek `Range` w `MediaController`) | cały plik bez nagłówka, przedział zamknięty, otwarty (`500-`), sufiks (`-200`), koniec za plikiem przycięty | zakres poza plikiem i odwrócony (416), pusty sufiks, nagłówek błędny lub z kilkoma przedziałami (cały plik) |
| `PolishDateTest` | `App\Support\PolishDate` | parsowanie `Y-m-d` w strefie Europe/Warsaw | daty nieistniejące i w złym formacie |
| `UserTest` | `App\Model\User` | `fromRow()`, flagi weryfikacji i blokady, `isAdmin()`, inicjały (także z polską literą) | rola inna niż `admin`, puste imię („?”), `toView()` bez hasha hasła |
| `ProfileInputTest` | `App\Service\ProfileInput` | puste pola opcjonalne, czyszczenie odstępów i znaków sterujących, limity liczone w znakach, lata graniczne | za długie miejsce i opis, rok spoza zakresu i w złym formacie, nieznany poziom i gatunek, tablica zamiast tekstu |
| `ImageMetadataTest` | `App\Support\ImageMetadata` | JPEG, PNG i WebP bez EXIF, XMP i komentarzy, obraz i profil kolorów bez zmian | plik niebędący obrazem i urwany plik (nie jest pokazywany) |
| `TreeTest` | `App\Model\Tree` | `fromRow()` z rzutowaniem typów, `toRecord()` ze stanowiskiem i zdjęciem, `withDetails()` | brak zdjęcia (obraz domyślny), brak stanowiska, tylko jedna współrzędna (brak lokalizacji), okaz przed zapisem |
| `CollectionServiceTest` | `App\Service\CollectionService::detachTasks()` | własne zabiegi usuniętego okazu zostają bez przypisania, odhaczenia jego zadań znikają | zabiegi i odhaczenia innych okazów (także z podobnym numerem), zadania ogólne i własne bez zmian |
| `ScheduleServiceTest` | `App\Service\ScheduleService` | własny zabieg ma zdjęcie i nazwę swojego drzewka, `forTree()` dodaje zabiegi zaplanowane po 7 dniach, od najbliższego | zabieg bez drzewka i z drzewkiem spoza kolekcji, zabiegi innych okazów, błędna data |
| `PlantVisionTest` | `App\Service\PlantVision` | `diagnose()`: zdrowe drzewko, przesuszenie, przelanie, opis właściciela rozstrzygający niejasny wynik; `normalize()` z przycinaniem wartości; `cleanNote()` | brak rośliny na zdjęciu, sprzeczne objawy, zaprzeczony opis („nie przelewam”), nieostre zdjęcie, niekompletne lub nieznane dane w `normalize()`, nie-tekst w `cleanNote()` |
| `SecurityHeadersTest` | `App\Service\SecurityHeaders::policy()` | nonce (16 bajtów, base64, stały w żądaniu) w `script-src`, `frame-src` tylko OpenStreetMap | brak `'unsafe-inline'` i `*` w `script-src`, `frame-ancestors 'none'`, `object-src 'none'` |
| `LoginThrottleTest` | `App\Service\LoginThrottle` | brak blokady poniżej limitu, czas oczekiwania do wyjścia najstarszej próby z okna, normalizacja loginu w zapytaniu, `clientIp()` dla IPv4 i IPv6 | dłuższa z blokad (login, IP), minimum 1 s, błędny lub brakujący `REMOTE_ADDR` |
| `EmailVerificationTest` | `App\Service\EmailVerification` | pierwsze kliknięcie linku potwierdza adres, drugie prowadzi do logowania i niczego nie zmienia | link wygasły i nieznany nie potwierdza adresu |
| `EmailTemplateTest` | `App\Service\EmailTemplate` | link w wersji tekstowej i HTML, lista drzewek z wilgotnością, odmiana liczby drzewek, wersja angielska bez polskich tekstów, plik osadzonego logo | znaczniki HTML w imieniu, loginie i nazwie drzewka, wilgotność 0% i 100% |
| `CsrfTest` | `App\Service\Csrf` z `App\Service\Session` | token 64 znaki hex zapisany w sesji, ten sam w kolejnych wywołaniach, poprawny token przyjęty | brak tokenu, pusty, inna wielkość liter, ucięty, token z innej sesji, stary token po `rotate()` |

Repozytoria `UserRepository` i `LoginAttemptRepository` dostają `FakePdo`, więc testy `RegistrationRules` i `LoginThrottle` sprawdzają logikę serwisu i parametry zapytań, ale nie samo SQL. Zapytania do PostgreSQL, kontrolery i widoki sprawdza się ręcznie w działającej aplikacji (komendy `curl` w [security.md](security.md)).

## Nowy test

Plik `tests/Unit/NazwaTest.php` z klasą `Tests\Unit\NazwaTest extends Tests\TestCase`; każda publiczna metoda zaczynająca się od `test` jest osobnym testem. Runner znajdzie go sam.
