<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;

final class AuthController extends Controller
{
    public function register(Request $request, array $params): Response
    {
        $missing = $this->missing($request->body, ['name', 'email', 'password']);
        if ($missing) {
            return $this->validation(array_fill_keys($missing, 'Kötelező mező.'));
        }

        $name = trim((string) $request->body['name']);
        $email = strtolower(trim((string) $request->body['email']));
        $password = (string) $request->body['password'];
        $errors = [];

        if (strlen($name) < 2) {
            $errors['name'] = 'A név legalább 2 karakter legyen.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Érvényes e-mail címet adj meg.';
        }
        if (strlen($password) < 8) {
            $errors['password'] = 'A jelszó legalább 8 karakter legyen.';
        }
        if ($errors) {
            return $this->validation($errors);
        }

        $exists = $this->db->prepare('SELECT id FROM users WHERE email = :email');
        $exists->execute(['email' => $email]);
        if ($exists->fetch()) {
            return Response::json(['message' => 'Ezzel az e-mail címmel már van fiók.'], 409);
        }

        $statement = $this->db->prepare(
            'INSERT INTO users (name, email, password_hash, role, created_at, updated_at)
             VALUES (:name, :email, :password_hash, :role, :created_at, :updated_at)'
        );
        $statement->execute([
            'name' => $name,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => 'user',
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ]);

        $userId = (int) $this->db->lastInsertId();
        $token = $this->auth->issueToken($userId);

        return Response::json([
            'message' => 'Sikeres regisztráció.',
            'token' => $token['token'],
            'expires_at' => $token['expires_at'],
            'user' => $this->publicUser($this->findUser($userId)),
        ], 201);
    }

    public function login(Request $request, array $params): Response
    {
        $missing = $this->missing($request->body, ['email', 'password']);
        if ($missing) {
            return $this->validation(array_fill_keys($missing, 'Kötelező mező.'));
        }

        $email = strtolower(trim((string) $request->body['email']));
        $statement = $this->db->prepare('SELECT * FROM users WHERE email = :email');
        $statement->execute(['email' => $email]);
        $user = $statement->fetch();

        if (!$user || !password_verify((string) $request->body['password'], $user['password_hash'])) {
            return Response::json(['message' => 'Hibás e-mail cím vagy jelszó.'], 401);
        }

        $token = $this->auth->issueToken((int) $user['id']);

        return Response::json([
            'message' => 'Sikeres belépés.',
            'token' => $token['token'],
            'expires_at' => $token['expires_at'],
            'user' => $this->publicUser($user),
        ]);
    }

    public function logout(Request $request, array $params): Response
    {
        $this->auth->revoke($request->bearerToken());
        return Response::json(['message' => 'Sikeres kijelentkezés.']);
    }

    private function findUser(int $id): array
    {
        $statement = $this->db->prepare('SELECT * FROM users WHERE id = :id');
        $statement->execute(['id' => $id]);
        return $statement->fetch();
    }

    private function publicUser(array $user): array
    {
        return [
            'id' => (int) $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];
    }
}

