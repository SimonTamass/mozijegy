<?php
declare(strict_types=1);

namespace App\Core;

use DateTimeImmutable;
use PDO;

final class Auth
{
    public function __construct(private readonly PDO $db)
    {
    }

    public function user(Request $request): ?array
    {
        $token = $request->bearerToken();
        if (!$token) {
            return null;
        }

        $hash = hash('sha256', $token);
        $statement = $this->db->prepare(
            'SELECT users.* FROM auth_tokens
             JOIN users ON users.id = auth_tokens.user_id
             WHERE auth_tokens.token_hash = :hash AND auth_tokens.expires_at > :now'
        );
        $statement->execute([
            'hash' => $hash,
            'now' => (new DateTimeImmutable())->format(DATE_ATOM),
        ]);

        return $statement->fetch() ?: null;
    }

    public function requireUser(Request $request): array|Response
    {
        $user = $this->user($request);
        if (!$user) {
            return Response::json(['message' => 'Bejelentkezés szükséges.'], 401);
        }

        return $user;
    }

    public function requireAdmin(Request $request): array|Response
    {
        $user = $this->requireUser($request);
        if ($user instanceof Response) {
            return $user;
        }

        if (($user['role'] ?? 'user') !== 'admin') {
            return Response::json(['message' => 'Admin jogosultság szükséges.'], 403);
        }

        return $user;
    }

    public function issueToken(int $userId): array
    {
        $token = bin2hex(random_bytes(32));
        $ttl = (int) env_value('TOKEN_TTL_HOURS', 12);
        $expiresAt = (new DateTimeImmutable("+{$ttl} hours"))->format(DATE_ATOM);

        $statement = $this->db->prepare(
            'INSERT INTO auth_tokens (user_id, token_hash, expires_at, created_at)
             VALUES (:user_id, :token_hash, :expires_at, :created_at)'
        );
        $statement->execute([
            'user_id' => $userId,
            'token_hash' => hash('sha256', $token),
            'expires_at' => $expiresAt,
            'created_at' => (new DateTimeImmutable())->format(DATE_ATOM),
        ]);

        return ['token' => $token, 'expires_at' => $expiresAt];
    }

    public function revoke(?string $token): void
    {
        if (!$token) {
            return;
        }

        $statement = $this->db->prepare('DELETE FROM auth_tokens WHERE token_hash = :hash');
        $statement->execute(['hash' => hash('sha256', $token)]);
    }
}

