<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Response;
use DateTimeImmutable;
use PDO;

abstract class Controller
{
    public function __construct(protected readonly PDO $db, protected readonly Auth $auth)
    {
    }

    protected function now(): string
    {
        return (new DateTimeImmutable())->format(DATE_ATOM);
    }

    protected function intId(array $params, string $key = 'id'): int
    {
        return max(0, (int) ($params[$key] ?? 0));
    }

    protected function missing(array $body, array $fields): array
    {
        return array_values(array_filter($fields, static fn (string $field): bool => !isset($body[$field]) || $body[$field] === ''));
    }

    protected function cleanupExpiredLocks(): void
    {
        $statement = $this->db->prepare('DELETE FROM seat_locks WHERE expires_at <= :now');
        $statement->execute(['now' => $this->now()]);
    }

    protected function slug(string $value): string
    {
        $value = strtolower(trim($value));
        $value = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) ?: $value;
        $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?: 'film';
        return trim($value, '-') ?: 'film';
    }

    protected function movieResource(array $movie): array
    {
        return [
            'id' => (int) $movie['id'],
            'slug' => $movie['slug'],
            'title' => $movie['title'],
            'description' => $movie['description'],
            'duration_minutes' => (int) $movie['duration_minutes'],
            'genre' => $movie['genre'],
            'age_rating' => (int) $movie['age_rating'],
            'rating' => (float) $movie['rating'],
            'language' => $movie['language'],
            'poster_url' => $movie['poster_url'],
            'release_date' => $movie['release_date'],
            'trailer_url' => $movie['trailer_url'],
            'showtime_count' => isset($movie['showtime_count']) ? (int) $movie['showtime_count'] : null,
            'next_showtime' => $movie['next_showtime'] ?? null,
        ];
    }

    protected function showtimeResource(array $showtime): array
    {
        return [
            'id' => (int) $showtime['id'],
            'movie_id' => (int) $showtime['movie_id'],
            'movie_title' => $showtime['movie_title'] ?? null,
            'movie_poster_url' => $showtime['movie_poster_url'] ?? null,
            'auditorium_id' => (int) $showtime['auditorium_id'],
            'auditorium_name' => $showtime['auditorium_name'] ?? null,
            'cinema_name' => $showtime['cinema_name'] ?? null,
            'cinema_address' => $showtime['cinema_address'] ?? null,
            'start_time' => $showtime['start_time'],
            'language' => $showtime['language'],
            'format' => $showtime['format'],
            'base_price' => (int) $showtime['base_price'],
        ];
    }

    protected function validation(array $errors): Response
    {
        return Response::json(['message' => 'Validációs hiba.', 'errors' => $errors], 422);
    }
}

