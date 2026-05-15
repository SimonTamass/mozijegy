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

echo PHP_EOL . "Tests: {$passed} passed, {$failed} failed" . PHP_EOL;
exit($failed > 0 ? 1 : 0);
