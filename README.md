# MoziJegy Pro

MoziJegy Pro egy online mozijegy-foglaló webalkalmazás. A projekt PHP 8.3, SQLite, saját REST API, reszponzív HTML/CSS/JavaScript frontend, Docker konténerizáció és GitHub Actions alapú automata tesztelés használatával készült.

A rendszer célja, hogy a felhasználó filmeket és vetítéseket böngésszen, időpontot válasszon, ülőhelyet foglaljon, majd a foglalásait a profil oldalon kezelje. Az admin felület filmek, vetítések, foglalások és statisztikák kezelésére szolgál.

## Beadandó Követelmények Teljesülése

| Követelmény | Állapot | Bizonyíték a projektben |
| --- | --- | --- |
| Online mozijegy-foglaló webalkalmazás | Teljesül | Filmek, vetítések, ülésválasztás, foglalás és profiloldal |
| Filmek megtekintése | Teljesül | `GET /api/movies`, filmkatalógus, film részletező oldal |
| Vetítések listázása | Teljesül | `GET /api/showtimes`, műsor oldal, filmhez tartozó vetítések |
| Jegyfoglalás kiválasztott időpontra | Teljesül | Ülésválasztás, zárolás, pénztár, `POST /api/bookings` |
| Legalább 2 API végpont | Teljesül | Több mint 20 API route található a `routes/api.php` fájlban |
| Reszponzív kliensoldal | Teljesül | Mobil hamburger menü, reszponzív grid/layout szabályok, 360px körüli mobilnézethez igazítva |
| Relációs adatbázisos adattárolás | Teljesül | SQLite, idegen kulcsok, indexek, migrációs SQL script |
| Legalább 2 unit vagy integrációs teszt | Teljesül | `tests/run.php`, jelenleg 10 integrációs teszt |
| Git verziókezelés | Teljesül | `.git` könyvtár megtalálható |
| Legalább 5 jól strukturált commit | Teljesül | Ellenőrzéskor 11 commit volt a repositoryban |
| Markdown dokumentáció | Teljesül | Ez a `README.md` tartalmazza a felépítést, futtatást, konfigurációt és végpontokat |

## Választott Kiegészítő Funkciók

A kötelezően választandó legalább 2 kiegészítő funkcióból ezek teljesülnek:

| Kiegészítő funkció | Pontérték | Állapot | Bizonyíték |
| --- | ---: | --- | --- |
| Konténerizáció | 15 pont | Teljesül | `Dockerfile` és `docker-compose.yml` |
| Autentikáció | 15 pont | Teljesül | Regisztráció, belépés, kijelentkezés, token alapú védelem, admin jogosultság |

További, részben vagy pluszban teljesülő elem:

| Kiegészítő funkció | Pontérték | Állapot | Megjegyzés |
| --- | ---: | --- | --- |
| CI/CD integráció | 10/15 pont | Részben teljesül | GitHub Actions pipeline buildel és tesztel. Deploy lépés nincs, ezért nem teljes 15 pontként számoljuk. |

Nem választott vagy nem megvalósított kiegészítő elemek:

- Media Capture and Streams API
- Offline mód / Service Worker
- ORM rendszer
- Redis vagy más caching
- OpenTelemetry monitoring
- Cloud szolgáltatás
- Aszinkron üzenetküldés

Pontozás szempontjából a két fő választott extra: konténerizáció és autentikáció. Ezek együtt lefedik a 30 pontos kiegészítő részt.

## Fő Funkciók

- Filmek listázása, keresése és részletező oldala
- Vetítések listázása mozival, teremmel, nyelvvel, formátummal és árral
- Interaktív ülésválasztás szabad, foglalt, zárolt és kiválasztott állapotokkal
- 5 perces ideiglenes ülészárolás foglalás előtt
- Jegytípusok kezelése: teljes árú, diák, gyerek, VIP
- Vendégfoglalás
- Regisztrált felhasználói foglalás
- Profil / Foglalásaim oldal
- Aktív foglalások lemondása
- Lemondott foglalások külön listázása
- Token alapú regisztráció, belépés és kijelentkezés
- Admin dashboard statisztikákkal
- Admin film CRUD
- Admin vetítés CRUD
- Admin foglaláslista
- Bemeneti validáció és jogosultságvédelem
- Biztonsági HTTP fejlécek
- Docker és GitHub Actions CI

## Technológiai Felépítés

```txt
MoziJegy Pro
├── app/
│   ├── Controllers/      API kontrollerek
│   └── Core/             Router, Request, Response, Database, Auth
├── bootstrap/            Betöltés, env kezelés, autoload
├── database/
│   ├── migrations/       SQL séma
│   └── seeders/          Demo adatok
├── public/               Frontend belépési pont, CSS, JS, képek
├── routes/               API route definíciók
├── scripts/              Migrációs parancs
├── storage/              SQLite adatbázis és lokális runtime fájlok
├── tests/                Integrációs tesztek
├── Dockerfile
├── docker-compose.yml
├── router.php            PHP built-in server router
└── README.md
```

## Rendszerkövetelmények

Lokális futtatáshoz:

- PHP 8.3 vagy újabb
- `pdo` PHP extension
- `pdo_sqlite` PHP extension

Opcionálisan:

- Docker és Docker Compose
- Composer, ha a `composer run ...` script parancsokat szeretnéd használni

## Konfiguráció

A konfiguráció `.env` fájlból olvasható. Kiinduló minta:

```txt
APP_ENV=local
APP_URL=http://127.0.0.1:8000
DB_DATABASE=storage/database.sqlite
SEAT_LOCK_SECONDS=300
TOKEN_TTL_HOURS=12
```

Windows PowerShell:

```powershell
Copy-Item .env.example .env
```

Linux/macOS:

```bash
cp .env.example .env
```

## Futtatás Lokálisan

Adatbázis létrehozása és demo adatok betöltése:

```bash
php scripts/migrate.php --fresh --seed
```

Fejlesztői szerver indítása:

```bash
php -S 127.0.0.1:8000 -t public router.php
```

Ezután az alkalmazás itt érhető el:

```txt
http://127.0.0.1:8000
```

Composer script használatával:

```bash
composer run migrate
composer run serve
```

## Futtatás Dockerrel

```bash
docker compose up --build
```

Docker alatt az alkalmazás:

```txt
http://127.0.0.1:8000
```

A `docker-compose.yml` a lokális `storage` mappát volume-ként csatolja, ezért az SQLite adatbázis konténer újraindítás után is megmaradhat.

## Demo Fiókok

```txt
Admin: admin@mozijegy.test / Admin1234!
Felhasználó: user@mozijegy.test / User1234!
```

Belépés után:

- admin felhasználó automatikusan az admin felületre kerül
- normál felhasználó automatikusan a profil oldalra kerül

## Tesztek

A tesztek külön `storage/test.sqlite` adatbázist hoznak létre, így nem írják felül a lokális fejlesztői adatbázist.

```bash
php tests/run.php
```

Jelenleg ellenőrzött esetek:

- `GET /api/movies` filmeket ad vissza
- `POST /api/bookings` létrehoz foglalást zárolt ülésre
- foglalt széket nem lehet újra lefoglalni
- hibás e-mail validációs hibát ad
- bejelentkezett felhasználó le tudja mondani a foglalását
- admin tokennel elérhető a dashboard statisztika
- admin film CRUD működik
- admin vetítés CRUD működik
- hibás admin film és vetítés adatok validációs hibát adnak
- normál felhasználó nem fér hozzá admin végponthoz

Utolsó ellenőrzés eredménye:

```txt
Tests: 10 passed, 0 failed
```

## CI Pipeline

A GitHub Actions workflow helye:

```txt
.github/workflows/ci.yml
```

A pipeline:

1. Ubuntu környezetet indít.
2. Beállítja a PHP 8.3 környezetet.
3. Engedélyezi a `pdo_sqlite` extensiont.
4. Lefuttatja a migrációt seed adatokkal.
5. Lefuttatja az integrációs teszteket.

Ez a CI/CD kiegészítőből a build és teszt részt igazolja. Deploy lépés jelenleg nincs.

## Adatbázis

Az alkalmazás SQLite relációs adatbázist használ PDO kapcsolaton keresztül.

Adatbázis séma:

```txt
database/migrations/001_create_schema.sql
```

Seed adatok:

```txt
database/seeders/seed.php
```

Fő táblák:

- `users`
- `movies`
- `cinemas`
- `auditoriums`
- `seats`
- `showtimes`
- `bookings`
- `booking_items`
- `seat_locks`
- `auth_tokens`

Fontos adatbázis szabályok:

- idegen kulcsok be vannak kapcsolva
- foglalási ülések egyedisége: `booking_items(showtime_id, seat_id)`
- ülészárolás egyedisége: `seat_locks(showtime_id, seat_id)`
- lemondott foglalás státusza: `cancelled`
- csak `pending` és `confirmed` foglalás blokkol ülőhelyet

## API Végpontok

| Metódus | Útvonal | Leírás |
| --- | --- | --- |
| GET | `/api/health` | API állapotellenőrzés |
| GET | `/api/movies` | Filmek listázása |
| GET | `/api/movies/{id}` | Film részletei és vetítései |
| GET | `/api/showtimes` | Vetítések listázása |
| GET | `/api/showtimes/{id}` | Egy vetítés részletei |
| GET | `/api/showtimes/{id}/seats` | Ülésállapotok lekérése |
| POST | `/api/showtimes/{id}/locks` | Ülések ideiglenes zárolása |
| DELETE | `/api/showtimes/{id}/locks` | Ülés zárolás feloldása |
| POST | `/api/bookings` | Foglalás létrehozása |
| GET | `/api/me/bookings` | Saját foglalások listázása |
| POST | `/api/me/bookings/{id}/cancel` | Saját foglalás lemondása |
| POST | `/api/auth/register` | Regisztráció |
| POST | `/api/auth/login` | Belépés |
| POST | `/api/auth/logout` | Kijelentkezés |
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

## HTTP Státuszkódok És Validáció

Az API JSON választ ad. Tipikus státuszkódok:

| Státusz | Jelentés | Példa |
| ---: | --- | --- |
| 200 | Sikeres lekérés vagy módosítás | Film lista, admin update |
| 201 | Sikeres létrehozás | Regisztráció, foglalás, seat lock |
| 400 | Hibás kérés | Nem megfelelő ülés |
| 401 | Bejelentkezés szükséges vagy hibás belépés | Védett profil/admin művelet |
| 403 | Jogosultság hiányzik | Nem admin felhasználó admin végponton |
| 404 | Erőforrás nem található | Nem létező film, vetítés, foglalás |
| 409 | Ütközés | Már foglalt ülés, duplikált e-mail |
| 422 | Validációs hiba | Hibás e-mail, rossz admin mezők |

Validált területek:

- regisztrációs név, e-mail és jelszó
- belépési adatok
- foglaláshoz szükséges mezők
- e-mail formátum
- ülés darabszám
- seat lock token
- admin film mezők
- admin vetítés mezők
- admin jogosultság

## Frontend Működés

A frontend a `public/app.js` fájlban található kliensoldali JavaScript alkalmazás.

Fontos kliensoldali elemek:

- hash alapú navigáció
- REST API hívások `fetch` segítségével
- filmkatalógus szűrők
- vetítési műsor
- film részletező oldal
- interaktív ülésrács
- jegytípus alapú árkalkuláció
- pénztár oldal
- profil oldal aktív és lemondott foglalásokkal
- admin dashboard
- mobil hamburger menü

Reszponzív elrendezés:

- mobilon a navigáció hamburger menübe kerül
- filmkatalógus desktop nézetben 4 oszlopos
- profil oldal mobilon egyoszlopos
- foglaláskártyák mobilon egymás alá törnek
- 360px körüli mobilnézetre és 1366px desktop nézetre optimalizált CSS szabályok

## Biztonsági Megoldások

- jelszavak `password_hash` használatával tárolódnak
- tokenek csak SHA-256 hashként kerülnek adatbázisba
- token lejárati idő konfigurálható
- admin végpontok admin jogosultságot kérnek
- foglalásnál szerveroldali ülésvalidáció történik
- foglaltságot adatbázis constraint is védi
- alap HTTP hardening fejlécek:
  - `X-Content-Type-Options`
  - `X-Frame-Options`
  - `Referrer-Policy`
  - `Permissions-Policy`

## Git Ellenőrzés

Ellenőrző parancsok:

```bash
git rev-list --count HEAD
git log --oneline -n 10
```

Ellenőrzéskor a repository 11 committal rendelkezett, így a legalább 5 commit követelmény teljesül.

## Beadandó Csomag Ellenőrzése

| Beadandó elem | Állapot | Helye |
| --- | --- | --- |
| Forráskód | Megvan | `app`, `public`, `routes`, `bootstrap`, `scripts` |
| `.git` könyvtár | Megvan | `.git` |
| SQL script | Megvan | `database/migrations/001_create_schema.sql` |
| Dokumentáció | Megvan | `README.md` |
| Docker bizonyíték | Megvan | `Dockerfile`, `docker-compose.yml` |
| CI bizonyíték | Megvan | `.github/workflows/ci.yml` |

Képernyőképek nem kötelezőek a választott két fő kiegészítő funkcióhoz, mert a konténerizáció és az autentikáció forrásfájllal és működő kóddal igazolható. CI/CD bizonyítékként a workflow fájl szerepel; ha az oktató kéri, GitHub Actions futásról képernyőkép csatolható.

## Gyors Átadás Előtti Checklist

Ezeket érdemes beadás előtt még egyszer lefuttatni:

```bash
php scripts/migrate.php --fresh --seed
php tests/run.php
php -S 127.0.0.1:8000 -t public router.php
```

Kézi ellenőrzés:

- főoldal betölt
- filmek oldala betölt
- műsor oldala betölt
- film részletező oldal működik
- ülésválasztás működik
- jegytípus váltás módosítja az árat
- foglalás létrehozható
- felhasználói belépés után a profil oldal nyílik meg
- profil oldalon a foglalás lemondható
- admin belépés után az admin felület nyílik meg
- admin film/vetítés létrehozás, szerkesztés, törlés működik
- mobilon nem lóg ki a fejléc, profil oldal vagy filmkatalógus

## Összegzés Pontozáshoz

Alapfunkcionalitás:

- Backend API: teljesül
- Adattárolás: teljesül
- Kliensoldal: teljesül
- Automatizált tesztek: teljesül
- Verziókezelés: teljesül
- Dokumentáció: teljesül

Kiegészítő funkciók:

- Konténerizáció: teljesül, 15 pont
- Autentikáció: teljesül, 15 pont
- CI/CD build és teszt pipeline: részben pluszban teljesül

A projekt a beadandó követelményrendszere alapján teljesíti a kötelező alapokat, rendelkezik a szükséges dokumentációval, és legalább két, bizonyítható kiegészítő funkcióval.
