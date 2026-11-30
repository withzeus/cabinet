<?php

declare(strict_types=1);

namespace App\Services;

use App\Http\HttpException;
use App\Repositories\UserRepository;
use PDO;

final class AuthService
{
    public function __construct(private PDO $db, private UserRepository $users)
    {
    }

    public function authenticate(string $email, string $password, string $ip): array
    {
        $email = strtolower(trim($email));
        $bucket = hash('sha256', $ip);
        $s = $this->db->prepare(
            'SELECT COUNT(*) FROM login_attempts WHERE bucket = ? AND created_at > DATE_SUB(UTC_TIMESTAMP(), INTERVAL 15 MINUTE)',
        );
        $s->execute([$bucket]);
        if ((int) $s->fetchColumn() >= 10) {
            throw new HttpException(429, 'Too many sign-in attempts. Try again in 15 minutes.');
        }
        $user = strlen($email) <= 190 ? $this->users->findByEmail($email) : null;
        $valid = password_verify(
            $password,
            $user['password_hash'] ??
                '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.',
        );
        if (!$user || !$valid || strlen($password) > 72 || $password === '') {
            $s = $this->db->prepare('INSERT INTO login_attempts (bucket) VALUES (?)');
            $s->execute([$bucket]);
            throw new HttpException(422, 'The email and password do not match.', [
                'email' => 'Check your email and password and try again.',
            ]);
        }

        return $this->users->find((int) $user['id']);
    }

    public function sessionUser(): ?array
    {
        $id = (int) ($_SESSION['user']['id'] ?? 0);
        $user = $id ? $this->users->find($id) : null;
        if ($user) {
            $_SESSION['user'] = $user;
        } else {
            unset($_SESSION['user']);
        }

        return $user;
    }

    public function tokenUser(string $authorization): ?array
    {
        if (!preg_match('/^Bearer ([a-f0-9]{64})$/D', $authorization, $match)) {
            return null;
        }
        $s = $this->db->prepare(
            'SELECT user_id FROM api_tokens WHERE token_hash = ? AND expires_at > UTC_TIMESTAMP()',
        );
        $s->execute([hash('sha256', $match[1])]);
        $id = $s->fetchColumn();

        return $id ? $this->users->find((int) $id) : null;
    }

    public function issueToken(int $userId): array
    {
        $token = bin2hex(random_bytes(32));
        $s = $this->db->prepare(
            'INSERT INTO api_tokens (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 1 HOUR))',
        );
        $s->execute([$userId, hash('sha256', $token)]);

        return ['access_token' => $token, 'token_type' => 'Bearer', 'expires_in' => 3600];
    }

    public function revokeToken(string $authorization): void
    {
        $s = $this->db->prepare('DELETE FROM api_tokens WHERE token_hash = ?');
        $s->execute([hash('sha256', substr($authorization, 7))]);
    }
}
