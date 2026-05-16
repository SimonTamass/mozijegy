<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use PDOException;

final class AdminController extends Controller
{
    public function stats(Request $request, array $params): Response
    {
        $admin = $this->auth->requireAdmin($request);
        if ($admin instanceof Response) {
            return $admin;
        }

        $stats = [
            'movies' => (int) $this->db->query('SELECT COUNT(*) FROM movies')->fetchColumn(),
            'showtimes' => (int) $this->db->query('SELECT COUNT(*) FROM showtimes')->fetchColumn(),
            'bookings' => (int) $this->db->query("SELECT COUNT(*) FROM bookings WHERE status IN ('pending', 'confirmed')")->fetchColumn(),
            'revenue' => (int) $this->db->query("SELECT COALESCE(SUM(total_price), 0) FROM bookings WHERE status = 'confirmed'")->fetchColumn(),
        ];

        $popular = $this->db->query(
            "SELECT movies.title, COUNT(booking_items.id) AS tickets
             FROM booking_items
             JOIN showtimes ON showtimes.id = booking_items.showtime_id
             JOIN movies ON movies.id = showtimes.movie_id
             GROUP BY movies.id
             ORDER BY tickets DESC
             LIMIT 5"
        )->fetchAll();

        return Response::json(['data' => $stats, 'popular_movies' => $popular]);
    }

    public function movies(Request $request, array $params): Response
    {
        $admin = $this->auth->requireAdmin($request);
        if ($admin instanceof Response) {
            return $admin;
        }

        $statement = $this->db->query('SELECT * FROM movies ORDER BY title ASC');
        return Response::json(['data' => array_map(fn (array $movie): array => $this->movieResource($movie), $statement->fetchAll())]);
    }

    public function createMovie(Request $request, array $params): Response
    {
        $admin = $this->auth->requireAdmin($request);
        if ($admin instanceof Response) {
            return $admin;
        }

        $missing = $this->missing($request->body, ['title', 'description', 'duration_minutes', 'genre', 'age_rating']);
        if ($missing) {
            return $this->validation(array_fill_keys($missing, 'Kötelező mező.'));
        }
        $errors = $this->validateMoviePayload($request->body);
        if ($errors) {
            return $this->validation($errors);
        }

        $slug = $this->uniqueSlug((string) $request->body['title']);
        $statement = $this->db->prepare(
            'INSERT INTO movies (slug, title, description, duration_minutes, genre, age_rating, rating, language, poster_url, release_date, trailer_url, created_at, updated_at)
             VALUES (:slug, :title, :description, :duration_minutes, :genre, :age_rating, :rating, :language, :poster_url, :release_date, :trailer_url, :created_at, :updated_at)'
        );
        $statement->execute($this->moviePayload($request->body, $slug));

        return Response::json(['message' => 'Film létrehozva.', 'data' => $this->findMovie((int) $this->db->lastInsertId())], 201);
    }

    public function updateMovie(Request $request, array $params): Response
    {
        $admin = $this->auth->requireAdmin($request);
        if ($admin instanceof Response) {
            return $admin;
        }

        $id = $this->intId($params);
        $existing = $this->findMovie($id);
        if (!$existing) {
            return Response::json(['message' => 'Film nem található.'], 404);
        }

        $body = array_merge($existing, $request->body);
        $errors = $this->validateMoviePayload($body);
        if ($errors) {
            return $this->validation($errors);
        }
        $statement = $this->db->prepare(
            'UPDATE movies
             SET title = :title, description = :description, duration_minutes = :duration_minutes, genre = :genre,
                 age_rating = :age_rating, rating = :rating, language = :language, poster_url = :poster_url,
                 release_date = :release_date, trailer_url = :trailer_url, updated_at = :updated_at
             WHERE id = :id'
        );
        $payload = $this->moviePayload($body, $existing['slug']);
        unset($payload['slug'], $payload['created_at']);
        $payload['id'] = $id;
        $statement->execute($payload);

        return Response::json(['message' => 'Film frissítve.', 'data' => $this->findMovie($id)]);
    }

    public function deleteMovie(Request $request, array $params): Response
    {
        $admin = $this->auth->requireAdmin($request);
        if ($admin instanceof Response) {
            return $admin;
        }

        try {
            $statement = $this->db->prepare('DELETE FROM movies WHERE id = :id');
            $statement->execute(['id' => $this->intId($params)]);
        } catch (PDOException) {
            return Response::json(['message' => 'A filmhez vetítések tartoznak, ezért nem törölhető.'], 409);
        }

        return Response::json(['message' => 'Film törölve.']);
    }

    public function showtimes(Request $request, array $params): Response
    {
        $admin = $this->auth->requireAdmin($request);
        if ($admin instanceof Response) {
            return $admin;
        }

        $statement = $this->db->query(
            'SELECT showtimes.*, movies.title AS movie_title, movies.poster_url AS movie_poster_url,
                    auditoriums.name AS auditorium_name, cinemas.name AS cinema_name, cinemas.address AS cinema_address
             FROM showtimes
             JOIN movies ON movies.id = showtimes.movie_id
             JOIN auditoriums ON auditoriums.id = showtimes.auditorium_id
             JOIN cinemas ON cinemas.id = auditoriums.cinema_id
             ORDER BY showtimes.start_time DESC'
        );

        return Response::json(['data' => array_map(fn (array $showtime): array => $this->showtimeResource($showtime), $statement->fetchAll())]);
    }

    public function createShowtime(Request $request, array $params): Response
    {
        $admin = $this->auth->requireAdmin($request);
        if ($admin instanceof Response) {
            return $admin;
        }

        $missing = $this->missing($request->body, ['movie_id', 'auditorium_id', 'start_time', 'language', 'format', 'base_price']);
        if ($missing) {
            return $this->validation(array_fill_keys($missing, 'Kötelező mező.'));
        }
        $errors = $this->validateShowtimePayload($request->body);
        if ($errors) {
            return $this->validation($errors);
        }

        $statement = $this->db->prepare(
            'INSERT INTO showtimes (movie_id, auditorium_id, start_time, language, format, base_price, created_at, updated_at)
             VALUES (:movie_id, :auditorium_id, :start_time, :language, :format, :base_price, :created_at, :updated_at)'
        );
        $statement->execute($this->showtimePayload($request->body));

        return Response::json(['message' => 'Vetítés létrehozva.', 'data' => $this->findShowtime((int) $this->db->lastInsertId())], 201);
    }

    public function updateShowtime(Request $request, array $params): Response
    {
        $admin = $this->auth->requireAdmin($request);
        if ($admin instanceof Response) {
            return $admin;
        }

        $id = $this->intId($params);
        $existing = $this->db->prepare('SELECT * FROM showtimes WHERE id = :id');
        $existing->execute(['id' => $id]);
        $row = $existing->fetch();
        if (!$row) {
            return Response::json(['message' => 'Vetítés nem található.'], 404);
        }

        $payload = $this->showtimePayload(array_merge($row, $request->body));
        $errors = $this->validateShowtimePayload($payload);
        if ($errors) {
            return $this->validation($errors);
        }
        $payload['id'] = $id;
        $statement = $this->db->prepare(
            'UPDATE showtimes
             SET movie_id = :movie_id, auditorium_id = :auditorium_id, start_time = :start_time,
                 language = :language, format = :format, base_price = :base_price, updated_at = :updated_at
             WHERE id = :id'
        );
        unset($payload['created_at']);
        $statement->execute($payload);

        return Response::json(['message' => 'Vetítés frissítve.', 'data' => $this->findShowtime($id)]);
    }

    public function deleteShowtime(Request $request, array $params): Response
    {
        $admin = $this->auth->requireAdmin($request);
        if ($admin instanceof Response) {
            return $admin;
        }

        try {
            $statement = $this->db->prepare('DELETE FROM showtimes WHERE id = :id');
            $statement->execute(['id' => $this->intId($params)]);
        } catch (PDOException) {
            return Response::json(['message' => 'A vetítéshez foglalások tartoznak, ezért nem törölhető.'], 409);
        }

        return Response::json(['message' => 'Vetítés törölve.']);
    }

    public function bookings(Request $request, array $params): Response
    {
        $admin = $this->auth->requireAdmin($request);
        if ($admin instanceof Response) {
            return $admin;
        }

        $statement = $this->db->query(
            'SELECT bookings.*, movies.title AS movie_title, showtimes.start_time, cinemas.name AS cinema_name
             FROM bookings
             JOIN showtimes ON showtimes.id = bookings.showtime_id
             JOIN movies ON movies.id = showtimes.movie_id
             JOIN auditoriums ON auditoriums.id = showtimes.auditorium_id
             JOIN cinemas ON cinemas.id = auditoriums.cinema_id
             ORDER BY bookings.created_at DESC
             LIMIT 100'
        );

        return Response::json(['data' => $statement->fetchAll()]);
    }

    private function moviePayload(array $body, string $slug): array
    {
        $posterUrl = trim((string) ($body['poster_url'] ?? ''));
        $releaseDate = trim((string) ($body['release_date'] ?? ''));
        $rating = $body['rating'] ?? null;

        return [
            'slug' => $slug,
            'title' => trim((string) $body['title']),
            'description' => trim((string) $body['description']),
            'duration_minutes' => (int) $body['duration_minutes'],
            'genre' => trim((string) $body['genre']),
            'age_rating' => (int) $body['age_rating'],
            'rating' => $rating === null || $rating === '' ? 7.5 : (float) $rating,
            'language' => trim((string) ($body['language'] ?? 'magyar szinkron')),
            'poster_url' => $posterUrl !== '' ? $posterUrl : '/assets/reference-crops/posters/duneak-az-elveszett-vilag.png',
            'release_date' => $releaseDate !== '' ? $releaseDate : date('Y-m-d'),
            'trailer_url' => trim((string) ($body['trailer_url'] ?? '#')),
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ];
    }

    private function validateMoviePayload(array $body): array
    {
        $errors = [];
        $title = trim((string) ($body['title'] ?? ''));
        $description = trim((string) ($body['description'] ?? ''));
        $duration = (int) ($body['duration_minutes'] ?? 0);
        $ageRating = (int) ($body['age_rating'] ?? -1);
        $rating = $body['rating'] ?? '';
        $posterUrl = trim((string) ($body['poster_url'] ?? ''));
        $releaseDate = trim((string) ($body['release_date'] ?? ''));

        if (strlen($title) < 2 || strlen($title) > 120) {
            $errors['title'] = 'A cím 2 és 120 karakter között legyen.';
        }
        if (strlen($description) < 10) {
            $errors['description'] = 'A leírás legalább 10 karakter legyen.';
        }
        if ($duration < 1 || $duration > 400) {
            $errors['duration_minutes'] = 'A játékidő 1 és 400 perc között lehet.';
        }
        if ($ageRating < 0 || $ageRating > 18) {
            $errors['age_rating'] = 'A korhatár 0 és 18 között legyen.';
        }
        if ($rating !== '' && ((float) $rating < 0 || (float) $rating > 10)) {
            $errors['rating'] = 'Az értékelés 0 és 10 között lehet.';
        }
        if ($posterUrl !== '' && !str_starts_with($posterUrl, '/assets/') && !filter_var($posterUrl, FILTER_VALIDATE_URL)) {
            $errors['poster_url'] = 'A poszter legyen /assets/ útvonal vagy teljes URL.';
        }
        if ($releaseDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $releaseDate)) {
            $errors['release_date'] = 'A premier dátuma ÉÉÉÉ-HH-NN formátumú legyen.';
        }

        return $errors;
    }

    private function validateShowtimePayload(array $body): array
    {
        $errors = [];
        $movieId = (int) ($body['movie_id'] ?? 0);
        $auditoriumId = (int) ($body['auditorium_id'] ?? 0);
        $startTime = trim((string) ($body['start_time'] ?? ''));
        $format = trim((string) ($body['format'] ?? ''));
        $basePrice = (int) ($body['base_price'] ?? 0);

        if (!$this->exists('movies', $movieId)) {
            $errors['movie_id'] = 'Nem létező film.';
        }
        if (!$this->exists('auditoriums', $auditoriumId)) {
            $errors['auditorium_id'] = 'Nem létező terem.';
        }
        if (!in_array($format, ['2D', '3D', 'IMAX'], true)) {
            $errors['format'] = 'Érvényes formátum: 2D, 3D vagy IMAX.';
        }
        if ($basePrice < 500 || $basePrice > 50000) {
            $errors['base_price'] = 'Az alapár 500 és 50 000 Ft között legyen.';
        }
        if ($startTime === '' || strtotime($startTime) === false) {
            $errors['start_time'] = 'Érvényes vetítési időpont szükséges.';
        }

        return $errors;
    }

    private function exists(string $table, int $id): bool
    {
        if (!in_array($table, ['movies', 'auditoriums'], true) || $id < 1) {
            return false;
        }

        $statement = $this->db->prepare("SELECT id FROM {$table} WHERE id = :id");
        $statement->execute(['id' => $id]);
        return (bool) $statement->fetch();
    }

    private function showtimePayload(array $body): array
    {
        return [
            'movie_id' => (int) $body['movie_id'],
            'auditorium_id' => (int) $body['auditorium_id'],
            'start_time' => trim((string) $body['start_time']),
            'language' => trim((string) $body['language']),
            'format' => trim((string) $body['format']),
            'base_price' => (int) $body['base_price'],
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ];
    }

    private function uniqueSlug(string $title): string
    {
        $base = $this->slug($title);
        $slug = $base;
        $counter = 2;
        while (true) {
            $statement = $this->db->prepare('SELECT id FROM movies WHERE slug = :slug');
            $statement->execute(['slug' => $slug]);
            if (!$statement->fetch()) {
                return $slug;
            }
            $slug = $base . '-' . $counter++;
        }
    }

    private function findMovie(int $id): ?array
    {
        $statement = $this->db->prepare('SELECT * FROM movies WHERE id = :id');
        $statement->execute(['id' => $id]);
        $movie = $statement->fetch();

        return $movie ? $this->movieResource($movie) : null;
    }

    private function findShowtime(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT showtimes.*, movies.title AS movie_title, movies.poster_url AS movie_poster_url,
                    auditoriums.name AS auditorium_name, cinemas.name AS cinema_name, cinemas.address AS cinema_address
             FROM showtimes
             JOIN movies ON movies.id = showtimes.movie_id
             JOIN auditoriums ON auditoriums.id = showtimes.auditorium_id
             JOIN cinemas ON cinemas.id = auditoriums.cinema_id
             WHERE showtimes.id = :id'
        );
        $statement->execute(['id' => $id]);
        $showtime = $statement->fetch();

        return $showtime ? $this->showtimeResource($showtime) : null;
    }
}
