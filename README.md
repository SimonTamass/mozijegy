# MoziJegy Pro

MoziJegy Pro egy online mozijegy-foglaló rendszer PHP 8.3, SQLite és reszponzív kliensoldali JavaScript alapon. A szerkezet Laravel-szerű: `app/Controllers`, `app/Core`, `routes/api.php`, migrációk, seed adatok, publikus frontend és teszt runner.

## Funkciók

- Filmek listázása, keresése és részletező oldala
- Vetítések listázása mozival, teremmel, nyelvvel, formátummal és árral
- Interaktív ülésválasztás szabad, foglalt, zárolt és kiválasztott állapotokkal
- 5 perces ideiglenes ülészárolás foglalás előtt
- Vendégfoglalás és regisztrált felhasználói foglalás
- Token alapú belépés, regisztráció, kijelentkezés
- Profil / Foglalásaim oldal
- Admin dashboard film- és vetítéskezeléssel, szerkesztéssel, törléssel, foglaláslistával és statisztikákkal
- Admin oldali validáció, jogosultságvédelem, biztonsági HTTP fejlécek
- SQLite relációs adatbázis migrációval és seed adatokkal
- Docker, CI workflow és automata API tesztek

## Futtatás lokálisan

```bash
php scripts/migrate.php --fresh --seed
php -S 127.0.0.1:8000 -t public public/router.php
```

Ezután az alkalmazás itt érhető el:

```txt
http://127.0.0.1:8000
```

## Demo fiókok

```txt
Admin: admin@mozijegy.test / Admin1234!
Felhasználó: user@mozijegy.test / User1234!
```

## Tesztek

```bash
php tests/run.php
```

A tesztek külön `storage/test.sqlite` adatbázist hoznak létre, és ellenőrzik többek között:

- `GET /api/movies` filmeket ad vissza
- `POST /api/bookings` létrehoz foglalást
- foglalt széket nem lehet újra lefoglalni
- hibás e-mail validációs hibát ad
- admin tokennel elérhető a statisztika
- admin film és vetítés CRUD működik
- hibás admin adatok validációs hibát adnak
- nem admin felhasználó nem fér hozzá az admin API-hoz

## Docker

```bash
docker compose up --build
```

## Fontos API végpontok

| Metódus | Útvonal | Leírás |
| --- | --- | --- |
| GET | `/api/movies` | Filmek listázása |
| GET | `/api/movies/{id}` | Film részletei és vetítései |
| GET | `/api/showtimes` | Vetítések listázása |
| GET | `/api/showtimes/{id}/seats` | Ülésállapotok lekérése |
| POST | `/api/showtimes/{id}/locks` | Ülések ideiglenes zárolása |
| POST | `/api/bookings` | Foglalás létrehozása |
| POST | `/api/auth/register` | Regisztráció |
| POST | `/api/auth/login` | Belépés |
| GET | `/api/me/bookings` | Saját foglalások |
| POST | `/api/me/bookings/{id}/cancel` | Saját foglalás lemondása |
| GET | `/api/admin/stats` | Admin statisztikák |
| GET | `/api/admin/movies` | Admin film lista |
| POST | `/api/admin/movies` | Film létrehozása |
| PUT | `/api/admin/movies/{id}` | Film szerkesztése |
| DELETE | `/api/admin/movies/{id}` | Film törlése |
| GET | `/api/admin/showtimes` | Admin vetítés lista |
| POST | `/api/admin/showtimes` | Vetítés létrehozása |
| PUT | `/api/admin/showtimes/{id}` | Vetítés szerkesztése |
| DELETE | `/api/admin/showtimes/{id}` | Vetítés törlése |
| GET | `/api/admin/bookings` | Admin foglaláslista |

## Adatmodell

A migráció az alábbi fő táblákat hozza létre:

`users`, `movies`, `cinemas`, `auditoriums`, `seats`, `showtimes`, `bookings`, `booking_items`, `seat_locks`, `auth_tokens`.

Az ülésfoglalás védelme két szinten történik:

- ideiglenes seat lock a `seat_locks` táblában lejárati idővel
- végleges egyediség a `booking_items(showtime_id, seat_id)` constrainttel

## Extra funkciók

- Token alapú autentikáció
- ORM nélküli, de PDO alapú repository-szerű adatkezelés
- Docker konténerizáció
- CI pipeline GitHub Actions alatt
- Ideiglenes ülészárolás valós idejű felületi frissítéssel
- Admin dashboard és statisztikák
- Induláskori Docker migráció volume használat mellett is
- Lejárt token kezelése a kliensoldalon
- Alap HTTP hardening: `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`
