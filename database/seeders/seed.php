<?php
declare(strict_types=1);

return static function (PDO $db): void {
    $now = (new DateTimeImmutable())->format(DATE_ATOM);

    $users = [
        ['Admin Felhasználó', 'admin@mozijegy.test', 'Admin1234!', 'admin'],
        ['Demo Felhasználó', 'user@mozijegy.test', 'User1234!', 'user'],
    ];
    $userInsert = $db->prepare(
        'INSERT OR IGNORE INTO users (name, email, password_hash, role, created_at, updated_at)
         VALUES (:name, :email, :password_hash, :role, :created_at, :updated_at)'
    );
    foreach ($users as [$name, $email, $password, $role]) {
        $userInsert->execute([
            'name' => $name,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => $role,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    $movies = [
        ['dune-masodik-resz', 'Dűne: Második rész', 'A sivatag nem felejt. Paul Atreides és Chani útja egyre veszélyesebb, miközben a bolygó sorsa eldől.', 166, 'Sci-fi, Kaland', 12, 8.7, 'magyar szinkron', '/assets/production/poster-dune-legacy.webp', '2026-05-09'],
        ['az-elveszett-vilag', 'Az elveszett világ', 'Egy expedíció ősi romok és vízesések között talál rá arra a titokra, amelyet senkinek sem lett volna szabad felébresztenie.', 125, 'Akció, Kaland', 12, 8.5, 'feliratos', '/assets/production/poster-lost-world.webp', '2026-04-26'],
        ['rosszfiuk-ujra-akcioban', 'Rosszfiúk újra akcióban', 'Két nyomozó, egy rosszabb terv és egy város, amely egyetlen éjszaka alatt lángba borulhat.', 130, 'Akció, Vígjáték', 16, 8.3, 'magyar szinkron', '/assets/production/poster-bad-boys.webp', '2026-05-01'],
        ['lumi-varazserdo', 'Lumi varázserdő', 'Kicsi hősök nagy kalandban: Lumi és barátai megmentik a színekből épült erdei királyságot.', 96, 'Animáció, Családi', 6, 8.1, 'magyar szinkron', '/assets/production/poster-lumi.webp', '2026-05-12'],
        ['viharzona', 'Viharzóna', 'Az ég dühös, nincs hova menekülni. Egy kutatócsapat minden korábbinál nagyobb viharral néz szembe.', 112, 'Akció, Dráma', 12, 7.9, 'feliratos', '/assets/production/poster-viharzona.webp', '2026-04-19'],
        ['vegzet-utjai', 'Végzet útjai', 'A hamvak földjén egy magányos túlélő olyan útvonalat talál, amely visszavezeti az elveszett otthonokhoz.', 118, 'Akció, Dráma', 16, 7.7, 'magyar szinkron', '/assets/production/poster-vegzet-utjai.webp', '2026-04-11'],
        ['milo-es-a-titkos-terkep', 'Milo és a titkos térkép', 'Egy kíváncsi macska és apró társa olyan térképet követ, amely minden állomáson újabb csodát rejt.', 92, 'Animáció, Családi', 6, 7.5, 'magyar szinkron', '/assets/production/poster-milo.webp', '2026-05-03'],
        ['ket-balkezes-es-egy-balhe', 'Két balkezes és egy balhé', 'Két zseni, egy balhé, nulla esély. A félresikerült akcióból az év legnagyobb üldözése lesz.', 108, 'Vígjáték, Akció', 12, 7.3, 'magyar szinkron', '/assets/production/poster-balhe.webp', '2026-03-28'],
        ['vegzetes-vihar', 'Végzetes vihar', 'Az idő ellen nincs menekvés: egy család egyetlen éjszaka alatt próbál kijutni a lezárt városból.', 124, 'Thriller, Akció', 16, 7.1, 'feliratos', '/assets/production/poster-vegzetes-vihar.webp', '2026-05-15'],
        ['az-elveszett-birodalom', 'Az elveszett birodalom', 'A dzsungel mélyén rejtőző birodalom csak azoknak tárul fel, akik vállalják az utolsó próbát.', 101, 'Kaland, Családi', 6, 6.9, 'magyar szinkron', '/assets/production/poster-elveszett-birodalom.webp', '2026-04-05'],
    ];
    $movieInsert = $db->prepare(
        'INSERT OR IGNORE INTO movies (slug, title, description, duration_minutes, genre, age_rating, rating, language, poster_url, release_date, trailer_url, created_at, updated_at)
         VALUES (:slug, :title, :description, :duration_minutes, :genre, :age_rating, :rating, :language, :poster_url, :release_date, :trailer_url, :created_at, :updated_at)'
    );
    foreach ($movies as [$slug, $title, $description, $duration, $genre, $ageRating, $rating, $language, $poster, $releaseDate]) {
        $movieInsert->execute([
            'slug' => $slug,
            'title' => $title,
            'description' => $description,
            'duration_minutes' => $duration,
            'genre' => $genre,
            'age_rating' => $ageRating,
            'rating' => $rating,
            'language' => $language,
            'poster_url' => $poster,
            'release_date' => $releaseDate,
            'trailer_url' => '#',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    $db->exec("INSERT OR IGNORE INTO cinemas (id, name, address) VALUES
        (1, 'MoziJegy Palace', 'Budapest, Andrássy út 24.'),
        (2, 'Duna IMAX Center', 'Budapest, Váci út 178.')");

    $db->exec("INSERT OR IGNORE INTO auditoriums (id, cinema_id, name, capacity) VALUES
        (1, 1, 'Rubin terem', 80),
        (2, 1, 'Arany terem', 80),
        (3, 2, 'IMAX nagyterem', 80)");

    $seatInsert = $db->prepare(
        'INSERT OR IGNORE INTO seats (auditorium_id, row_label, seat_number, type)
         VALUES (:auditorium_id, :row_label, :seat_number, :type)'
    );
    foreach ([1, 2, 3] as $auditoriumId) {
        foreach (range('A', 'H') as $row) {
            foreach (range(1, 10) as $number) {
                $type = in_array($row, ['G', 'H'], true) ? 'vip' : 'standard';
                if ($row === 'A' && in_array($number, [1, 10], true)) {
                    $type = 'accessible';
                }
                $seatInsert->execute([
                    'auditorium_id' => $auditoriumId,
                    'row_label' => $row,
                    'seat_number' => $number,
                    'type' => $type,
                ]);
            }
        }
    }

    $showtimeInsert = $db->prepare(
        'INSERT OR IGNORE INTO showtimes (id, movie_id, auditorium_id, start_time, language, format, base_price, created_at, updated_at)
         VALUES (:id, :movie_id, :auditorium_id, :start_time, :language, :format, :base_price, :created_at, :updated_at)'
    );
    $baseDay = new DateTimeImmutable('today');
    $showtimes = [
        [1, 1, 1, '+0 days 17:30', 'magyar szinkron', '2D', 2490],
        [2, 1, 3, '+0 days 20:45', 'feliratos', 'IMAX', 3990],
        [3, 2, 2, '+0 days 18:15', 'feliratos', '3D', 2990],
        [4, 3, 1, '+1 days 19:00', 'magyar szinkron', '2D', 2690],
        [5, 4, 2, '+1 days 15:00', 'magyar szinkron', '2D', 2190],
        [6, 5, 3, '+1 days 21:15', 'feliratos', 'IMAX', 3890],
        [7, 6, 1, '+2 days 20:00', 'magyar szinkron', '2D', 2690],
        [8, 7, 3, '+2 days 18:00', 'feliratos', 'IMAX', 4090],
        [9, 8, 2, '+2 days 16:30', 'magyar szinkron', '2D', 2290],
        [10, 9, 1, '+3 days 21:00', 'feliratos', '3D', 2990],
        [11, 10, 2, '+3 days 14:45', 'magyar szinkron', '2D', 2090],
        [12, 2, 3, '+4 days 20:30', 'magyar szinkron', 'IMAX', 3990],
    ];
    foreach ($showtimes as [$id, $movieId, $auditoriumId, $offset, $language, $format, $price]) {
        $showtimeInsert->execute([
            'id' => $id,
            'movie_id' => $movieId,
            'auditorium_id' => $auditoriumId,
            'start_time' => $baseDay->modify($offset)->format('Y-m-d H:i:s'),
            'language' => $language,
            'format' => $format,
            'base_price' => $price,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
};
