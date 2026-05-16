<?php
declare(strict_types=1);

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\BookingController;
use App\Controllers\HealthController;
use App\Controllers\MovieController;
use App\Controllers\ShowtimeController;

return [
    ['GET', '/api/health', HealthController::class . '@show'],
    ['GET', '/api/movies', MovieController::class . '@index'],
    ['GET', '/api/movies/{id}', MovieController::class . '@show'],
    ['GET', '/api/showtimes', ShowtimeController::class . '@index'],
    ['GET', '/api/showtimes/{id}', ShowtimeController::class . '@show'],
    ['GET', '/api/showtimes/{id}/seats', ShowtimeController::class . '@seats'],
    ['POST', '/api/showtimes/{id}/locks', ShowtimeController::class . '@lockSeats'],
    ['DELETE', '/api/showtimes/{id}/locks', ShowtimeController::class . '@releaseSeats'],
    ['POST', '/api/bookings', BookingController::class . '@store'],
    ['GET', '/api/me/bookings', BookingController::class . '@mine'],
    ['POST', '/api/me/bookings/{id}/cancel', BookingController::class . '@cancel'],
    ['POST', '/api/auth/register', AuthController::class . '@register'],
    ['POST', '/api/auth/login', AuthController::class . '@login'],
    ['POST', '/api/auth/logout', AuthController::class . '@logout'],
    ['GET', '/api/admin/stats', AdminController::class . '@stats'],
    ['GET', '/api/admin/movies', AdminController::class . '@movies'],
    ['POST', '/api/admin/movies', AdminController::class . '@createMovie'],
    ['PUT', '/api/admin/movies/{id}', AdminController::class . '@updateMovie'],
    ['DELETE', '/api/admin/movies/{id}', AdminController::class . '@deleteMovie'],
    ['GET', '/api/admin/showtimes', AdminController::class . '@showtimes'],
    ['POST', '/api/admin/showtimes', AdminController::class . '@createShowtime'],
    ['PUT', '/api/admin/showtimes/{id}', AdminController::class . '@updateShowtime'],
    ['DELETE', '/api/admin/showtimes/{id}', AdminController::class . '@deleteShowtime'],
    ['GET', '/api/admin/bookings', AdminController::class . '@bookings'],
];
