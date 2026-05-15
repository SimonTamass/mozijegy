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
        ['sivatagi-birodalom', 'Sivatagi Birodalom', 'Egy távoli bolygó homokviharaiban egy fiatal pilóta dönti el egy birodalom sorsát.', 120, 'Sci-fi, Kaland', 6, 8.7, 'magyar szinkron', '/assets/posters/png/sivatagi-birodalom.png', '2026-05-09'],
        ['majmok-kiralysaga', 'A Majmok Királysága', 'Egy új vezér felemelkedése próbára teszi a törzs hűségét és az emberekkel kötött törékeny békét.', 125, 'Akció, Kaland', 12, 8.5, 'feliratos', '/assets/posters/png/majmok-kiralysaga.png', '2026-04-26'],
        ['rozsomakok', 'Rozsomákok', 'Két rivális különítmény egyetlen éjszaka alatt kénytelen együtt túlélni a város legveszélyesebb negyedét.', 130, 'Akció, Vígjáték', 16, 8.3, 'magyar szinkron', '/assets/posters/png/rozsomakok.png', '2026-05-01'],
        ['agymanok-2', 'Agymanók 2.', 'A családi animáció új érzelmekkel, nagyobb kalanddal és sok nevetéssel tér vissza.', 96, 'Animáció, Családi', 6, 8.1, 'magyar szinkron', '/assets/posters/png/agymanok-2.png', '2026-05-12'],
        ['viharvadaszok', 'Viharvadászok', 'Egy meteorológus csapat versenyt fut az idővel, amikor minden eddiginél nagyobb szupercella közeledik.', 112, 'Akció, Dráma', 12, 7.9, 'feliratos', '/assets/posters/png/viharvadaszok.png', '2026-04-19'],
        ['orok-hajtovadaszat', 'Örök Hajtóvadászat', 'Egy volt nyomozó rejtélyes üzenetek nyomán szembesül saját lezáratlan múltjával.', 118, 'Thriller', 16, 7.7, 'magyar szinkron', '/assets/posters/png/orok-hajtovadaszat.png', '2026-04-11'],
        ['galaxis-arnyai', 'Galaxis Árnyai', 'Egy csempészhajó legénysége olyan jelet fog, amely megváltoztathatja az emberiség helyét az univerzumban.', 142, 'Sci-fi', 12, 7.5, 'feliratos', '/assets/posters/png/galaxis-arnyai.png', '2026-05-03'],
        ['kalandorok', 'Kalandorok', 'Régi barátok indulnak kincsvadászatra, de a térkép többet rejt, mint amit bárki hitt volna.', 108, 'Kaland', 6, 7.3, 'magyar szinkron', '/assets/posters/png/kalandorok.png', '2026-03-28'],
        ['neon-varos', 'Neon Város', 'Egy futurisztikus metropoliszban egy futár véletlenül a legnagyobb vállalati összeesküvés közepébe kerül.', 124, 'Krimi, Akció', 16, 7.1, 'feliratos', '/assets/posters/png/neon-varos.png', '2026-05-15'],
        ['csaladi-kaland', 'Családi Kaland', 'Egy nyaralásnak induló hétvége váratlanul országos mentőakcióvá változik.', 101, 'Családi', 6, 6.9, 'magyar szinkron', '/assets/posters/png/csaladi-kaland.png', '2026-04-05'],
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
