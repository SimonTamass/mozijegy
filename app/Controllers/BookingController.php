<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use PDOException;

final class BookingController extends Controller
{
    private const TICKET_TYPES = [
        'adult' => ['label' => 'Teljes árú', 'multiplier' => 1.0],
        'student' => ['label' => 'Diák', 'multiplier' => 0.82],
        'child' => ['label' => 'Gyerek', 'multiplier' => 0.65],
        'vip' => ['label' => 'VIP', 'multiplier' => 1.35],
    ];

    public function store(Request $request, array $params): Response
    {
        $missing = $this->missing($request->body, ['showtime_id', 'seats', 'customer_name', 'customer_email']);
        if ($missing) {
            return $this->validation(array_fill_keys($missing, 'Kötelező mező.'));
        }
        if (empty($request->body['accept_terms'])) {
            return $this->validation(['accept_terms' => 'A foglaláshoz el kell fogadni a feltételeket.']);
        }

        $showtime = $this->findShowtime((int) $request->body['showtime_id']);
        if (!$showtime) {
            return Response::json(['message' => 'Vetítés nem található.'], 404);
        }

        $customerEmail = strtolower(trim((string) $request->body['customer_email']));
        if (!filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
            return $this->validation(['customer_email' => 'Érvényes e-mail címet adj meg.']);
        }

        $seatIds = array_values(array_unique(array_map('intval', $request->body['seats'])));
        if (!$seatIds || count($seatIds) > 8) {
            return $this->validation(['seats' => '1 és 8 közötti ülés foglalható egyszerre.']);
        }

        $ticketTypes = $this->ticketTypesBySeat($seatIds, $request->body);
        $lockToken = (string) ($request->body['lock_token'] ?? '');
        $this->cleanupExpiredLocks();

        $authUser = $this->auth->user($request);
        $bookingCode = $this->bookingCode();
        $total = 0;
        $items = [];

        $this->db->beginTransaction();
        try {
            foreach ($seatIds as $seatId) {
                $validation = $this->validateSeatForBooking((int) $showtime['id'], (int) $showtime['auditorium_id'], $seatId, $lockToken);
                if ($validation instanceof Response) {
                    $this->db->rollBack();
                    return $validation;
                }

                $ticketType = $ticketTypes[$seatId] ?? 'adult';
                $price = $this->price((int) $showtime['base_price'], $ticketType);
                $total += $price;
                $items[] = ['seat_id' => $seatId, 'ticket_type' => $ticketType, 'price' => $price];
            }

            $booking = $this->db->prepare(
                'INSERT INTO bookings (user_id, showtime_id, status, total_price, booking_code, customer_name, customer_email, created_at, updated_at)
                 VALUES (:user_id, :showtime_id, :status, :total_price, :booking_code, :customer_name, :customer_email, :created_at, :updated_at)'
            );
            $booking->execute([
                'user_id' => $authUser['id'] ?? null,
                'showtime_id' => $showtime['id'],
                'status' => 'confirmed',
                'total_price' => $total,
                'booking_code' => $bookingCode,
                'customer_name' => trim((string) $request->body['customer_name']),
                'customer_email' => $customerEmail,
                'created_at' => $this->now(),
                'updated_at' => $this->now(),
            ]);
            $bookingId = (int) $this->db->lastInsertId();

            $itemInsert = $this->db->prepare(
                'INSERT INTO booking_items (booking_id, showtime_id, seat_id, ticket_type, price)
                 VALUES (:booking_id, :showtime_id, :seat_id, :ticket_type, :price)'
            );
            foreach ($items as $item) {
                $itemInsert->execute([
                    'booking_id' => $bookingId,
                    'showtime_id' => $showtime['id'],
                    'seat_id' => $item['seat_id'],
                    'ticket_type' => $item['ticket_type'],
                    'price' => $item['price'],
                ]);
            }

            if ($lockToken !== '') {
                $this->db->prepare('DELETE FROM seat_locks WHERE showtime_id = :showtime_id AND token = :token')
                    ->execute(['showtime_id' => $showtime['id'], 'token' => $lockToken]);
            }

            $this->db->commit();
        } catch (PDOException $exception) {
            $this->db->rollBack();
            if ($exception->getCode() === '23000') {
                return Response::json(['message' => 'Az egyik kiválasztott ülés közben foglalt lett.'], 409);
            }
            throw $exception;
        } catch (\Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }

        return Response::json([
            'message' => 'Sikeres foglalás.',
            'booking' => $this->bookingResource($bookingId),
        ], 201);
    }

    public function mine(Request $request, array $params): Response
    {
        $user = $this->auth->requireUser($request);
        if ($user instanceof Response) {
            return $user;
        }

        $statement = $this->db->prepare(
            'SELECT id FROM bookings WHERE user_id = :user_id ORDER BY created_at DESC'
        );
        $statement->execute(['user_id' => $user['id']]);

        return Response::json([
            'data' => array_map(fn (array $row): array => $this->bookingResource((int) $row['id']), $statement->fetchAll()),
        ]);
    }

    public function cancel(Request $request, array $params): Response
    {
        $user = $this->auth->requireUser($request);
        if ($user instanceof Response) {
            return $user;
        }

        $bookingId = (int) ($params['id'] ?? 0);
        $statement = $this->db->prepare(
            'SELECT id, status FROM bookings WHERE id = :id AND user_id = :user_id'
        );
        $statement->execute([
            'id' => $bookingId,
            'user_id' => $user['id'],
        ]);
        $booking = $statement->fetch();

        if (!$booking) {
            return Response::json(['message' => 'Foglalás nem található.'], 404);
        }

        if ($booking['status'] === 'cancelled') {
            return Response::json([
                'message' => 'Ez a foglalás már le van mondva.',
                'booking' => $this->bookingResource($bookingId),
            ]);
        }

        $update = $this->db->prepare(
            "UPDATE bookings SET status = 'cancelled', updated_at = :updated_at WHERE id = :id"
        );
        $update->execute([
            'id' => $bookingId,
            'updated_at' => $this->now(),
        ]);

        return Response::json([
            'message' => 'A foglalást lemondtuk.',
            'booking' => $this->bookingResource($bookingId),
        ]);
    }

    private function findShowtime(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT showtimes.*, movies.title AS movie_title, auditoriums.name AS auditorium_name, cinemas.name AS cinema_name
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

    private function validateSeatForBooking(int $showtimeId, int $auditoriumId, int $seatId, string $lockToken): true|Response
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
        if ($existing && $existing['token'] !== $lockToken) {
            return Response::json(['message' => "A(z) {$seatId} ülés másik aktív foglalási folyamatban van."], 409);
        }

        return true;
    }

    private function ticketTypesBySeat(array $seatIds, array $body): array
    {
        $types = [];
        foreach (($body['tickets'] ?? []) as $ticket) {
            $seatId = (int) ($ticket['seat_id'] ?? 0);
            $type = (string) ($ticket['type'] ?? 'adult');
            if (in_array($seatId, $seatIds, true) && isset(self::TICKET_TYPES[$type])) {
                $types[$seatId] = $type;
            }
        }

        $fallback = (string) ($body['ticket_type'] ?? 'adult');
        if (!isset(self::TICKET_TYPES[$fallback])) {
            $fallback = 'adult';
        }

        foreach ($seatIds as $seatId) {
            $types[$seatId] ??= $fallback;
        }

        return $types;
    }

    private function price(int $basePrice, string $ticketType): int
    {
        $multiplier = self::TICKET_TYPES[$ticketType]['multiplier'] ?? 1.0;
        return (int) round($basePrice * $multiplier);
    }

    private function bookingCode(): string
    {
        do {
            $code = 'MJP-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
            $statement = $this->db->prepare('SELECT id FROM bookings WHERE booking_code = :code');
            $statement->execute(['code' => $code]);
        } while ($statement->fetch());

        return $code;
    }

    private function bookingResource(int $bookingId): array
    {
        $booking = $this->db->prepare(
            'SELECT bookings.*, showtimes.start_time, showtimes.language, showtimes.format,
                    movies.title AS movie_title, movies.poster_url AS movie_poster_url,
                    auditoriums.name AS auditorium_name, cinemas.name AS cinema_name
             FROM bookings
             JOIN showtimes ON showtimes.id = bookings.showtime_id
             JOIN movies ON movies.id = showtimes.movie_id
             JOIN auditoriums ON auditoriums.id = showtimes.auditorium_id
             JOIN cinemas ON cinemas.id = auditoriums.cinema_id
             WHERE bookings.id = :id'
        );
        $booking->execute(['id' => $bookingId]);
        $row = $booking->fetch();

        $items = $this->db->prepare(
            'SELECT booking_items.*, seats.row_label, seats.seat_number, seats.type AS seat_type
             FROM booking_items
             JOIN seats ON seats.id = booking_items.seat_id
             WHERE booking_items.booking_id = :booking_id
             ORDER BY seats.row_label, seats.seat_number'
        );
        $items->execute(['booking_id' => $bookingId]);

        return [
            'id' => (int) $row['id'],
            'booking_code' => $row['booking_code'],
            'status' => $row['status'],
            'total_price' => (int) $row['total_price'],
            'customer_name' => $row['customer_name'],
            'customer_email' => $row['customer_email'],
            'created_at' => $row['created_at'],
            'showtime' => [
                'id' => (int) $row['showtime_id'],
                'movie_title' => $row['movie_title'],
                'movie_poster_url' => $row['movie_poster_url'],
                'cinema_name' => $row['cinema_name'],
                'auditorium_name' => $row['auditorium_name'],
                'start_time' => $row['start_time'],
                'language' => $row['language'],
                'format' => $row['format'],
            ],
            'items' => array_map(static fn (array $item): array => [
                'seat_id' => (int) $item['seat_id'],
                'seat' => $item['row_label'] . $item['seat_number'],
                'seat_type' => $item['seat_type'],
                'ticket_type' => $item['ticket_type'],
                'ticket_label' => self::TICKET_TYPES[$item['ticket_type']]['label'] ?? 'Teljes árú',
                'price' => (int) $item['price'],
            ], $items->fetchAll()),
            'qr_placeholder_url' => null,
        ];
    }
}
