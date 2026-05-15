<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use DateTimeImmutable;

final class ShowtimeController extends Controller
{
    public function index(Request $request, array $params): Response
    {
        $clauses = [];
        $bindings = [];

        if (($request->query['movie_id'] ?? '') !== '') {
            $clauses[] = 'showtimes.movie_id = :movie_id';
            $bindings['movie_id'] = (int) $request->query['movie_id'];
        }

        if (($request->query['date'] ?? '') !== '') {
            $clauses[] = 'date(showtimes.start_time) = :date';
            $bindings['date'] = $request->query['date'];
        }

        if (($request->query['format'] ?? '') !== '') {
            $clauses[] = 'showtimes.format = :format';
            $bindings['format'] = $request->query['format'];
        }

        $where = $clauses ? 'WHERE ' . implode(' AND ', $clauses) : '';
        $statement = $this->db->prepare(
            "SELECT showtimes.*, movies.title AS movie_title, movies.poster_url AS movie_poster_url,
                    auditoriums.name AS auditorium_name, cinemas.name AS cinema_name, cinemas.address AS cinema_address
             FROM showtimes
             JOIN movies ON movies.id = showtimes.movie_id
             JOIN auditoriums ON auditoriums.id = showtimes.auditorium_id
             JOIN cinemas ON cinemas.id = auditoriums.cinema_id
             {$where}
             ORDER BY showtimes.start_time ASC"
        );
        $statement->execute($bindings);

        return Response::json([
            'data' => array_map(fn (array $showtime): array => $this->showtimeResource($showtime), $statement->fetchAll()),
        ]);
    }

    public function show(Request $request, array $params): Response
    {
        $showtime = $this->findShowtime($this->intId($params));
        if (!$showtime) {
            return Response::json(['message' => 'Vetítés nem található.'], 404);
        }

        return Response::json(['data' => $this->showtimeResource($showtime)]);
    }

    public function seats(Request $request, array $params): Response
    {
        $showtime = $this->findShowtime($this->intId($params));
        if (!$showtime) {
            return Response::json(['message' => 'Vetítés nem található.'], 404);
        }

        $this->cleanupExpiredLocks();

        return Response::json([
            'showtime' => $this->showtimeResource($showtime),
            'seats' => $this->seatMap((int) $showtime['id'], (int) $showtime['auditorium_id']),
            'lock_seconds' => (int) env_value('SEAT_LOCK_SECONDS', 300),
        ]);
    }

    public function lockSeats(Request $request, array $params): Response
    {
        $showtime = $this->findShowtime($this->intId($params));
        if (!$showtime) {
            return Response::json(['message' => 'Vetítés nem található.'], 404);
        }

        $seatIds = array_values(array_unique(array_map('intval', $request->body['seats'] ?? [])));
        if (!$seatIds || count($seatIds) > 8) {
            return $this->validation(['seats' => '1 és 8 közötti ülés választható.']);
        }

        $token = $request->body['lock_token'] ?? bin2hex(random_bytes(16));
        $expiresAt = (new DateTimeImmutable('+' . (int) env_value('SEAT_LOCK_SECONDS', 300) . ' seconds'))->format(DATE_ATOM);
        $this->cleanupExpiredLocks();

        $this->db->beginTransaction();
        try {
            foreach ($seatIds as $seatId) {
                $check = $this->validateSeatForLock((int) $showtime['id'], (int) $showtime['auditorium_id'], $seatId, $token);
                if ($check instanceof Response) {
                    $this->db->rollBack();
                    return $check;
                }

                $this->db->prepare('DELETE FROM seat_locks WHERE showtime_id = :showtime_id AND seat_id = :seat_id AND token = :token')
                    ->execute(['showtime_id' => $showtime['id'], 'seat_id' => $seatId, 'token' => $token]);
                $this->db->prepare(
                    'INSERT INTO seat_locks (showtime_id, seat_id, token, expires_at, created_at)
                     VALUES (:showtime_id, :seat_id, :token, :expires_at, :created_at)'
                )->execute([
                    'showtime_id' => $showtime['id'],
                    'seat_id' => $seatId,
                    'token' => $token,
                    'expires_at' => $expiresAt,
                    'created_at' => $this->now(),
                ]);
            }

            $this->db->commit();
        } catch (\Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }

        return Response::json([
            'message' => 'Ülések ideiglenesen zárolva.',
            'lock_token' => $token,
            'expires_at' => $expiresAt,
            'seats' => $this->seatMap((int) $showtime['id'], (int) $showtime['auditorium_id']),
        ], 201);
    }

    public function releaseSeats(Request $request, array $params): Response
    {
        $showtime = $this->findShowtime($this->intId($params));
        if (!$showtime) {
            return Response::json(['message' => 'Vetítés nem található.'], 404);
        }

        $token = (string) ($request->body['lock_token'] ?? '');
        if ($token === '') {
            return $this->validation(['lock_token' => 'A zárolási token kötelező.']);
        }

        $statement = $this->db->prepare('DELETE FROM seat_locks WHERE showtime_id = :showtime_id AND token = :token');
        $statement->execute(['showtime_id' => $showtime['id'], 'token' => $token]);

        return Response::json(['message' => 'Zárolás feloldva.']);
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

        return $showtime ?: null;
    }

    private function seatMap(int $showtimeId, int $auditoriumId): array
    {
        $booked = $this->db->prepare(
            "SELECT seat_id FROM booking_items
             JOIN bookings ON bookings.id = booking_items.booking_id
             WHERE booking_items.showtime_id = :showtime_id AND bookings.status IN ('pending', 'confirmed')"
        );
        $booked->execute(['showtime_id' => $showtimeId]);
        $bookedIds = array_flip(array_map('intval', array_column($booked->fetchAll(), 'seat_id')));

        $locks = $this->db->prepare(
            'SELECT seat_id, expires_at FROM seat_locks WHERE showtime_id = :showtime_id AND expires_at > :now'
        );
        $locks->execute(['showtime_id' => $showtimeId, 'now' => $this->now()]);
        $locked = [];
        foreach ($locks->fetchAll() as $lock) {
            $locked[(int) $lock['seat_id']] = $lock['expires_at'];
        }

        $seats = $this->db->prepare(
            'SELECT * FROM seats WHERE auditorium_id = :auditorium_id ORDER BY row_label ASC, seat_number ASC'
        );
        $seats->execute(['auditorium_id' => $auditoriumId]);

        return array_map(static function (array $seat) use ($bookedIds, $locked): array {
            $id = (int) $seat['id'];
            $status = isset($bookedIds[$id]) ? 'booked' : (isset($locked[$id]) ? 'locked' : 'free');
            return [
                'id' => $id,
                'row' => $seat['row_label'],
                'number' => (int) $seat['seat_number'],
                'type' => $seat['type'],
                'status' => $status,
                'locked_until' => $locked[$id] ?? null,
            ];
        }, $seats->fetchAll());
    }

    private function validateSeatForLock(int $showtimeId, int $auditoriumId, int $seatId, string $token): true|Response
    {
        $seat = $this->db->prepare('SELECT id FROM seats WHERE id = :id AND auditorium_id = :auditorium_id');
        $seat->execute(['id' => $seatId, 'auditorium_id' => $auditoriumId]);
        if (!$seat->fetch()) {
            return Response::json(['message' => "A(z) {$seatId} ülés nem ehhez a teremhez tartozik."], 400);
        }

        $booked = $this->db->prepare(
            "SELECT booking_items.id FROM booking_items
             JOIN bookings ON bookings.id = booking_items.booking_id
             WHERE booking_items.showtime_id = :showtime_id AND booking_items.seat_id = :seat_id
             AND bookings.status IN ('pending', 'confirmed')"
        );
        $booked->execute(['showtime_id' => $showtimeId, 'seat_id' => $seatId]);
        if ($booked->fetch()) {
            return Response::json(['message' => "A(z) {$seatId} ülés már foglalt."], 409);
        }

        $lock = $this->db->prepare(
            'SELECT token FROM seat_locks WHERE showtime_id = :showtime_id AND seat_id = :seat_id AND expires_at > :now'
        );
        $lock->execute(['showtime_id' => $showtimeId, 'seat_id' => $seatId, 'now' => $this->now()]);
        $existing = $lock->fetch();
        if ($existing && $existing['token'] !== $token) {
            return Response::json(['message' => "A(z) {$seatId} ülés jelenleg más felhasználónál van zárolva."], 409);
        }

        return true;
    }
}

