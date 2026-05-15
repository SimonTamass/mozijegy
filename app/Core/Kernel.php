<?php
declare(strict_types=1);

namespace App\Core;

use Throwable;

final class Kernel
{
    private Database $database;
    private Auth $auth;
    private Router $router;

    public function __construct(?string $databasePath = null)
    {
        $this->database = new Database($databasePath);
        $this->auth = new Auth($this->database->pdo());
        $this->router = new Router();

        foreach (require base_path('routes/api.php') as [$method, $pattern, $handler]) {
            $this->router->add($method, $pattern, $handler);
        }
    }

    public function handle(Request $request): Response
    {
        if (!str_starts_with($request->path, '/api')) {
            return Response::html((string) file_get_contents(base_path('public/index.html')));
        }

        $match = $this->router->match($request);
        if (!$match) {
            return Response::json(['message' => 'API végpont nem található.'], 404);
        }

        [$handler, $params] = $match;
        [$class, $method] = explode('@', $handler, 2);
        $controller = new $class($this->database->pdo(), $this->auth);

        try {
            return $controller->{$method}($request, $params);
        } catch (Throwable $exception) {
            $debug = env_value('APP_ENV', 'local') === 'local';
            return Response::json([
                'message' => 'Váratlan szerverhiba történt.',
                'error' => $debug ? $exception->getMessage() : null,
            ], 500);
        }
    }
}

