<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap/bootstrap.php';

use App\Core\Kernel;
use App\Core\Request;
use App\Core\Response;

$testDatabase = base_path('storage/test.sqlite');
if (is_file($testDatabase)) {
    unlink($testDatabase);
}

$database = new App\Core\Database($testDatabase);
$pdo = $database->pdo();
$pdo->exec((string) file_get_contents(base_path('database/migrations/001_create_schema.sql')));
$seed = require base_path('database/seeders/seed.php');
$seed($pdo);

$kernel = new Kernel($testDatabase);
$passed = 0;
$failed = 0;

function request(Kernel $kernel, string $method, string $path, array $body = [], array $headers = []): Response
{
    return $kernel->handle(new Request($method, $path, [], $body, $headers));
}

function assertTrue(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function test(string $name, callable $callback): void
{
    global $passed, $failed;
    try {
        $callback();
        $passed++;
        echo "[PASS] {$name}" . PHP_EOL;
    } catch (Throwable $exception) {
        $failed++;
        echo "[FAIL] {$name}: {$exception->getMessage()}" . PHP_EOL;
    }
}

test('GET /api/movies visszaadja a filmeket', function () use ($kernel): void {
    $response = request($kernel, 'GET', '/api/movies');
    assertTrue($response->status === 200, '200-as státuszkódot vártunk.');
    assertTrue(count($response->body['data']) >= 10, 'Legalább 10 seedelt film kell.');
});

test('POST /api/bookings létrehoz foglalást zárolt ülésre', function () use ($kernel): void {
    $seats = request($kernel, 'GET', '/api/showtimes/1/seats');
    $freeSeatIds = array_slice(array_column(array_filter($seats->body['seats'], fn (array $seat): bool => $seat['status'] === 'free'), 'id'), 0, 2);
    assertTrue(count($freeSeatIds) === 2, 'Két szabad ülés szükséges a teszthez.');

    $lock = request($kernel, 'POST', '/api/showtimes/1/locks', ['seats' => $freeSeatIds]);
    assertTrue($lock->status === 201, 'A zárolásnak sikerülnie kell.');

    $booking = request($kernel, 'POST', '/api/bookings', [
        'showtime_id' => 1,
        'seats' => $freeSeatIds,
        'ticket_type' => 'adult',
        'customer_name' => 'Teszt Elek',
        'customer_email' => 'teszt@example.com',
        'accept_terms' => true,
        'lock_token' => $lock->body['lock_token'],
    ]);

    assertTrue($booking->status === 201, 'A foglalásnak létre kell jönnie.');
    assertTrue(str_starts_with($booking->body['booking']['booking_code'], 'MJP-'), 'Foglalási kódot kell kapnunk.');
});

test('Nem lehet már foglalt széket újra lefoglalni', function () use ($kernel): void {
    $response = request($kernel, 'POST', '/api/bookings', [
        'showtime_id' => 1,
        'seats' => [1],
        'ticket_type' => 'adult',
        'customer_name' => 'Második Teszt',
        'customer_email' => 'masodik@example.com',
        'accept_terms' => true,
    ]);

    assertTrue($response->status === 409, 'Dupla foglalásra 409-et várunk.');
});

test('Hibás e-mail validációs hibát ad', function () use ($kernel): void {
    $response = request($kernel, 'POST', '/api/bookings', [
        'showtime_id' => 2,
        'seats' => [161],
        'ticket_type' => 'adult',
        'customer_name' => 'Hibás Email',
        'customer_email' => 'nem-email',
        'accept_terms' => true,
    ]);

    assertTrue($response->status === 422, 'Hibás e-mailre 422-es státuszt várunk.');
});

test('Bejelentkezett felhasználó le tudja mondani a foglalását', function () use ($kernel): void {
    $login = request($kernel, 'POST', '/api/auth/login', [
        'email' => 'user@mozijegy.test',
        'password' => 'User1234!',
    ]);
    assertTrue($login->status === 200, 'Felhasználói belépés sikertelen.');
    $headers = ['authorization' => 'Bearer ' . $login->body['token']];

    $seats = request($kernel, 'GET', '/api/showtimes/2/seats');
    $seatId = (int) array_values(array_column(array_filter($seats->body['seats'], fn (array $seat): bool => $seat['status'] === 'free'), 'id'))[0];

    $booking = request($kernel, 'POST', '/api/bookings', [
        'showtime_id' => 2,
        'seats' => [$seatId],
        'ticket_type' => 'student',
        'customer_name' => 'Demo Felhasználó',
        'customer_email' => 'user@mozijegy.test',
        'accept_terms' => true,
    ], $headers);
    assertTrue($booking->status === 201, 'A felhasználói foglalásnak létre kell jönnie.');

    $cancel = request($kernel, 'POST', "/api/me/bookings/{$booking->body['booking']['id']}/cancel", [], $headers);
    assertTrue($cancel->status === 200, 'A lemondásnak sikerülnie kell.');
    assertTrue($cancel->body['booking']['status'] === 'cancelled', 'Lemondott státuszt várunk.');

    $mine = request($kernel, 'GET', '/api/me/bookings', [], $headers);
    $cancelled = array_values(array_filter($mine->body['data'], fn (array $item): bool => $item['id'] === $booking->body['booking']['id']));
    assertTrue(($cancelled[0]['status'] ?? '') === 'cancelled', 'A saját foglalások között lemondottként kell szerepelnie.');

    $updatedSeats = request($kernel, 'GET', '/api/showtimes/2/seats');
    $seat = array_values(array_filter($updatedSeats->body['seats'], fn (array $seat): bool => (int) $seat['id'] === $seatId))[0] ?? null;
    assertTrue(($seat['status'] ?? '') === 'free', 'Lemondás után az ülésnek újra szabadnak kell lennie.');
});

test('Admin tokennel elérhető a dashboard statisztika', function () use ($kernel): void {
    $login = request($kernel, 'POST', '/api/auth/login', [
        'email' => 'admin@mozijegy.test',
        'password' => 'Admin1234!',
    ]);
    assertTrue($login->status === 200, 'Admin belépés sikertelen.');

    $stats = request($kernel, 'GET', '/api/admin/stats', [], [
        'authorization' => 'Bearer ' . $login->body['token'],
    ]);
    assertTrue($stats->status === 200, 'Admin statisztikának elérhetőnek kell lennie.');
    assertTrue($stats->body['data']['movies'] >= 10, 'Admin statisztikában film darabszámot várunk.');
});

test('Admin film CRUD működik', function () use ($kernel): void {
    $login = request($kernel, 'POST', '/api/auth/login', [
        'email' => 'admin@mozijegy.test',
        'password' => 'Admin1234!',
    ]);
    $headers = ['authorization' => 'Bearer ' . $login->body['token']];

    $create = request($kernel, 'POST', '/api/admin/movies', [
        'title' => 'Admin Teszt Film',
        'description' => 'Ideiglenes admin CRUD teszt film.',
        'duration_minutes' => 99,
        'genre' => 'Teszt',
        'age_rating' => 12,
        'rating' => '',
        'poster_url' => '',
        'release_date' => '',
    ], $headers);
    assertTrue($create->status === 201, 'Admin film létrehozásnak sikerülnie kell.');
    $id = $create->body['data']['id'];
    assertTrue($create->body['data']['rating'] === 7.5, 'Üres értékelésre alapértéket várunk.');

    $update = request($kernel, 'PUT', "/api/admin/movies/{$id}", [
        'title' => 'Admin Teszt Film Frissítve',
        'duration_minutes' => 101,
    ], $headers);
    assertTrue($update->status === 200, 'Admin film frissítésnek sikerülnie kell.');
    assertTrue($update->body['data']['title'] === 'Admin Teszt Film Frissítve', 'Frissített címet várunk.');

    $delete = request($kernel, 'DELETE', "/api/admin/movies/{$id}", [], $headers);
    assertTrue($delete->status === 200, 'Admin film törlésnek sikerülnie kell.');
});

test('Admin vetítés CRUD működik', function () use ($kernel): void {
    $login = request($kernel, 'POST', '/api/auth/login', [
        'email' => 'admin@mozijegy.test',
        'password' => 'Admin1234!',
    ]);
    $headers = ['authorization' => 'Bearer ' . $login->body['token']];

    $create = request($kernel, 'POST', '/api/admin/showtimes', [
        'movie_id' => 1,
        'auditorium_id' => 1,
        'start_time' => '2099-05-15 20:30',
        'language' => 'magyar szinkron',
        'format' => '2D',
        'base_price' => 3330,
    ], $headers);
    assertTrue($create->status === 201, 'Admin vetítés létrehozásnak sikerülnie kell.');
    $id = $create->body['data']['id'];

    $update = request($kernel, 'PUT', "/api/admin/showtimes/{$id}", [
        'format' => 'IMAX',
        'base_price' => 4440,
    ], $headers);
    assertTrue($update->status === 200, 'Admin vetítés frissítésnek sikerülnie kell.');
    assertTrue($update->body['data']['format'] === 'IMAX', 'Frissített formátumot várunk.');
    assertTrue($update->body['data']['base_price'] === 4440, 'Frissített árat várunk.');

    $delete = request($kernel, 'DELETE', "/api/admin/showtimes/{$id}", [], $headers);
    assertTrue($delete->status === 200, 'Admin vetítés törlésnek sikerülnie kell.');
});

test('Admin validáció elutasít hibás film és vetítés adatokat', function () use ($kernel): void {
    $login = request($kernel, 'POST', '/api/auth/login', [
        'email' => 'admin@mozijegy.test',
        'password' => 'Admin1234!',
    ]);
    $headers = ['authorization' => 'Bearer ' . $login->body['token']];

    $movie = request($kernel, 'POST', '/api/admin/movies', [
        'title' => 'A',
        'description' => 'rövid',
        'duration_minutes' => 0,
        'genre' => 'Teszt',
        'age_rating' => 30,
        'rating' => 11,
        'poster_url' => 'nem-url',
    ], $headers);
    assertTrue($movie->status === 422, 'Hibás filmadatokra 422-t várunk.');
    assertTrue(isset($movie->body['errors']['duration_minutes']), 'Játékidő validációt várunk.');

    $showtime = request($kernel, 'POST', '/api/admin/showtimes', [
        'movie_id' => 9999,
        'auditorium_id' => 9999,
        'start_time' => 'nem-datum',
        'language' => 'magyar szinkron',
        'format' => '4DX',
        'base_price' => 100,
    ], $headers);
    assertTrue($showtime->status === 422, 'Hibás vetítésadatokra 422-t várunk.');
    assertTrue(isset($showtime->body['errors']['movie_id']), 'Film id validációt várunk.');
});

test('Admin végpont felhasználói tokennel tiltott', function () use ($kernel): void {
    $login = request($kernel, 'POST', '/api/auth/login', [
        'email' => 'user@mozijegy.test',
        'password' => 'User1234!',
    ]);

    $response = request($kernel, 'GET', '/api/admin/stats', [], [
        'authorization' => 'Bearer ' . $login->body['token'],
    ]);
    assertTrue($response->status === 403, 'Nem admin felhasználóra 403-at várunk.');
});

echo PHP_EOL . "Tests: {$passed} passed, {$failed} failed" . PHP_EOL;
exit($failed > 0 ? 1 : 0);
