<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;

final class MovieController extends Controller
{
    public function index(Request $request, array $params): Response
    {
        $clauses = [];
        $bindings = [];

        if (($request->query['q'] ?? '') !== '') {
            $clauses[] = '(movies.title LIKE :q OR movies.genre LIKE :q)';
            $bindings['q'] = '%' . $request->query['q'] . '%';
        }

        if (($request->query['genre'] ?? '') !== '') {
            $clauses[] = 'movies.genre LIKE :genre';
            $bindings['genre'] = '%' . $request->query['genre'] . '%';
        }

        if (($request->query['language'] ?? '') !== '') {
            $clauses[] = 'movies.language = :language';
            $bindings['language'] = $request->query['language'];
        }

        $where = $clauses ? 'WHERE ' . implode(' AND ', $clauses) : '';
        $sql = "SELECT movies.*, COUNT(showtimes.id) AS showtime_count, MIN(showtimes.start_time) AS next_showtime
                FROM movies
                LEFT JOIN showtimes ON showtimes.movie_id = movies.id AND showtimes.start_time >= datetime('now', '-1 day')
                {$where}
                GROUP BY movies.id
                ORDER BY movies.rating DESC, movies.title ASC";

        $statement = $this->db->prepare($sql);
        $statement->execute($bindings);

        return Response::json([
            'data' => array_map(fn (array $movie): array => $this->movieResource($movie), $statement->fetchAll()),
        ]);
    }

    public function show(Request $request, array $params): Response
    {
        $id = $this->intId($params);
        $statement = $this->db->prepare('SELECT * FROM movies WHERE id = :id');
        $statement->execute(['id' => $id]);
        $movie = $statement->fetch();

        if (!$movie) {
            return Response::json(['message' => 'Film nem található.'], 404);
        }

        $showtimes = $this->db->prepare(
            'SELECT showtimes.*, movies.title AS movie_title, movies.poster_url AS movie_poster_url,
                    auditoriums.name AS auditorium_name, cinemas.name AS cinema_name, cinemas.address AS cinema_address
             FROM showtimes
             JOIN movies ON movies.id = showtimes.movie_id
             JOIN auditoriums ON auditoriums.id = showtimes.auditorium_id
             JOIN cinemas ON cinemas.id = auditoriums.cinema_id
             WHERE showtimes.movie_id = :id
             ORDER BY showtimes.start_time ASC'
        );
        $showtimes->execute(['id' => $id]);

        return Response::json([
            'data' => $this->movieResource($movie),
            'showtimes' => array_map(fn (array $showtime): array => $this->showtimeResource($showtime), $showtimes->fetchAll()),
        ]);
    }
}

