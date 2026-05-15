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
        ['duneho-ebredes', 'Dűnehő Ébredés', 'A vörös homok alatt ősi energia ébred, és egy száműzött pilóta dönti el, hogy fegyver vagy menedék lesz belőle.', 166, 'Akció, Kaland, Sci-fi', 16, 8.7, 'magyar szinkron', '/assets/production/filmek-page/posters/duneho-ebredes.webp', '2026-05-09'],
        ['elveszett-birodalom', 'Az Elveszett Birodalom', 'Egy expedíció rejtett romvárosba jut, ahol minden kapu új próbatételt és egy rég elfeledett titkot nyit meg.', 145, 'Akció, Kaland, Dráma', 12, 8.2, 'feliratos', '/assets/production/filmek-page/posters/elveszett-birodalom.webp', '2026-04-26'],
        ['ket-balkezes', 'Két Balkézes és egy Balhé', 'Két ügyetlen zseni, egy ellopott táska és egy városnyi félreértés indítja be az év legpörgősebb hajszáját.', 127, 'Akció, Vígjáték, Kaland', 16, 8.1, 'magyar szinkron', '/assets/production/filmek-page/posters/ket-balkezes.webp', '2026-05-01'],
        ['moka-szigete', 'Móka Szigete', 'Egy vidám sziget lakói összefognak, amikor a nevetést tápláló fénytorony váratlanul kialszik.', 96, 'Animáció, Vígjáték, Családi', 6, 7.9, 'magyar szinkron', '/assets/production/filmek-page/posters/moka-szigete.webp', '2026-05-12'],
        ['viharzona', 'Viharzóna', 'Egy kutatócsapat a vihar szemében találja meg azt a jelet, amely egy egész város jövőjét megváltoztatja.', 122, 'Akció, Kaland, Dráma', 12, 7.6, 'feliratos', '/assets/production/filmek-page/posters/viharzona.webp', '2026-04-19'],
        ['hamuvilag', 'Hamuvilág Újraszületés', 'A hamuval borított város peremén egy futár olyan üzenetet visz, amely lázadást indíthat a túlélők között.', 148, 'Akció, Thriller', 16, 8.0, 'magyar szinkron', '/assets/production/filmek-page/posters/hamuvilag.webp', '2026-04-11'],
        ['cirmos-kalandok', 'Cirmos Kalandok', 'Három kíváncsi kis hős egy elveszett csillag nyomába ered, hogy visszahozza az esti mesék fényét.', 101, 'Animáció, Családi', 6, 7.2, 'magyar szinkron', '/assets/production/filmek-page/posters/cirmos-kalandok.webp', '2026-05-03'],
        ['vegzet-utjai', 'Végzet Útjai', 'Egy magányos sofőr utolsó megbízása veszélyes szövetségeket és rég lezárt bűnöket hoz felszínre.', 115, 'Akció, Bűnügyi', 16, 7.1, 'magyar szinkron', '/assets/production/filmek-page/posters/vegzet-utjai.webp', '2026-03-28'],
        ['panda-mentoakcio', 'Panda Mentőakció', 'Egy félénk panda véletlenül hős lesz, amikor barátaival meg kell mentenie az erdei fesztivált.', 94, 'Animáció, Akció, Vígjáték', 6, 6.9, 'feliratos', '/assets/production/filmek-page/posters/panda-mentoakcio.webp', '2026-05-15'],
        ['kaiju-haboru', 'Kaiju Háború', 'Óriási lények ébrednek a tenger mélyén, és egy fiatal kadét kapja az utolsó működő védelmi rendszert.', 115, 'Akció, Kaland, Sci-fi', 12, 6.6, 'magyar szinkron', '/assets/production/filmek-page/posters/kaiju-haboru.webp', '2026-04-05'],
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
