# Przegląd projektu

## `db.php`

-   Tworzy połączenie PDO do MySQL (host lokalny, baza `mapy_project`, charset `utf8mb4`).
-   Jeżeli baza nie istnieje – zakłada ją i wykonuje skrypt `setup.sql` tworzący tabele.
-   Dodaje ewentualnie brakujące kolumny/klucze obce w `places` i `ratings` (migracja w locie, ignoruje błąd gdy kolumny już są).

## `setup.sql`

-   Definiuje schemat bazy: tabele `users`, `places`, `ratings` z relacjami i unikalnością (jeden użytkownik może ocenić dane miejsce tylko raz).

## `api.php`

-   Startuje sesję i zwraca odpowiedzi jako JSON.
-   Obsługuje akcje przez `action` w query string i metodę HTTP:
    -   `POST register` – rejestracja użytkownika, hasła hashowane.
    -   `POST login` – logowanie i zapis `user_id`/`username` w sesji.
    -   `POST logout` – zakończenie sesji.
    -   `GET check_auth` – sprawdzenie, czy użytkownik jest zalogowany.
    -   `GET get_places` – lista miejsc z nazwą twórcy i agregacją ocen (`avg_rating`, `rating_count`).
    -   `POST add_place` – dodanie miejsca (wymaga logowania); zapis `name`, `category`, `lat`, `lng`, `description`.
    -   `POST rate_place` – dodanie/aktualizacja oceny użytkownika dla miejsca (ON DUPLICATE KEY UPDATE).
-   Funkcje pomocnicze: `getJsonInput()` (parsing JSON), `requireAuth()` (wymusza zalogowanie – 401 gdy brak).

## `index.php`

-   Strona główna z kontenerem mapy (`#map`) i bocznym panelem.
-   Szablony `<template>` dla logowania/rejestracji, formularza dodania miejsca i widoku szczegółów miejsca (wykorzystywane przez JS).
-   Ładuje Leaflet CSS/JS, Google Fonts, własny `style.css` oraz logikę `script.js`.

## `script.js`

-   Inicjalizuje mapę Leaflet, próbuje ustawić widok na geolokalizacji użytkownika.
-   Stan w pamięci: lista markerów, tymczasowy marker dodawania, `currentUser`.
-   Autoryzacja: `checkAuth`, `updateAuthUI`, logowanie/wylogowanie, przełączanie formularzy login/rejestracja, zapis sesji w backendzie.
-   Wyszukiwanie miast przez API Nominatim, centrowanie mapy na wyniku.
-   Zarządzanie miejscami: `loadPlaces` pobiera listę, renderuje markery i top 5 w sidebarze; klik na mapie otwiera formularz dodawania (tylko po zalogowaniu).
-   Formularz dodawania miejsca – zapis via `add_place`, odświeżenie listy markerów.
-   Szczegóły miejsca – pokazuje kategorię, opis, średnią ocenę i liczbę ocen; pozwala ocenić (`rate_place`) z gwiazdkami i odświeża dane.
-   `resetSidebar` przywraca kartę powitalną.

## `style.css`

-   Zmienne CSS dla kolorów/rozmiarów; układ flex: mapa + panel boczny.
-   Styl wyszukiwarki, przycisków, kart, listy miejsc, formularzy, gwiazdek ocen i animacji w sidebarze.

## `api.php` ↔ front

-   Front wywołuje endpointy `api.php` opisane powyżej; sesja PHP decyduje o autoryzacji.
-   Odpowiedzi zawsze w JSON; błędy HTTP 400/401/404/500 w zależności od przypadku.
