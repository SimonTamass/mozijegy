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
        ['duneak-az-elveszett-vilag', 'Dűnék: Az elveszett világ', 'A homok mélyén ébredő ősi jel egy egész kolónia sorsát fordítja meg, miközben a túlélőknek választaniuk kell hűség és szabadság között.', 142, 'Sci-fi, Kaland', 12, 8.7, 'magyar szinkron', '/assets/reference-crops/posters/duneak-az-elveszett-vilag.png', '2026-05-09'],
        ['az-elveszett-zafir-kincse', 'Az elveszett zafír kincse', 'Legendák, dzsungelromok és egy eltűnt ereklye vezetik a csapatot egy olyan útra, ahol minden térkép csak félig mond igazat.', 118, 'Kaland', 12, 8.5, 'feliratos', '/assets/reference-crops/posters/az-elveszett-zafir-kincse.png', '2026-04-26'],
        ['vegjatek-paros', 'Végjáték páros', 'Két külön világú nyomozó egyetlen napra kap közös ügyet, de a városban senki sem játszik tiszta lapokkal.', 127, 'Akció, Vígjáték', 16, 8.3, 'magyar szinkron', '/assets/reference-crops/posters/vegjatek-paros.png', '2026-05-01'],
        ['csillagkod-a-kicsi-hosok', 'Csillagköd: A kicsi hősök', 'Egy lebegő kastély apró hősei váratlan kalandra indulnak, hogy megmentsék a csillagköd varázsát.', 104, 'Animáció, Családi', 6, 8.1, 'magyar szinkron', '/assets/reference-crops/posters/csillagkod-a-kicsi-hosok.png', '2026-05-12'],
        ['vegso-felhoszakadas', 'Végső felhőszakadás', 'Egy viharvadász csapat a pusztító tölcsér útjába kerül, amikor a figyelmeztetések már túl későn érkeznek.', 121, 'Akció, Dráma', 12, 7.9, 'feliratos', '/assets/reference-crops/posters/vegso-felhoszakadas.png', '2026-04-19'],
        ['hamuvilag-2047', 'Hamuvilág 2047', 'Üzemanyag, törvény és bizalom nélkül maradt vidéken egy futár utolsó szállítmánya egész városokat tehet szabaddá.', 132, 'Akció, Sci-fi', 16, 7.7, 'magyar szinkron', '/assets/reference-crops/posters/hamuvilag-2047.png', '2026-04-11'],
        ['macsek-a-film', 'Macsek: A film', 'Egy elkényeztetett kandúr és egy túl lelkes egér mentőakciója teljes káoszba fordítja a lakást.', 96, 'Animáció, Családi', 6, 7.5, 'magyar szinkron', '/assets/reference-crops/posters/macsek-a-film.png', '2026-05-03'],
        ['kek-vonal-bevetes', 'Kék Vonal: Bevetés', 'Egy elit egységnek egyetlen éjszaka alatt kell bizonyítania, hogy a rend nem ajándék, hanem döntések sorozata.', 136, 'Krimi, Akció', 16, 7.3, 'feliratos', '/assets/reference-crops/posters/kek-vonal-bevetes.png', '2026-03-28'],
        ['kung-fu-nagypapi', 'Kung-fu Nagypapi és az unoka', 'Egy nyugdíjas mester az unokájával együtt tanulja újra a régi trükköket, amikor a családi étterem veszélybe kerül.', 109, 'Családi, Akció', 6, 7.1, 'magyar szinkron', '/assets/reference-crops/posters/kung-fu-nagypapi.png', '2026-05-15'],
        ['az-egbe-toro-titanok', 'Az égbe törő titánok', 'Az óriások újra ébrednek, és egy magányos vándor az egyetlen, aki megértheti, miért törnek az ég felé.', 149, 'Fantasy, Kaland', 12, 6.9, 'feliratos', '/assets/reference-crops/posters/az-egbe-toro-titanok.png', '2026-04-05'],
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
