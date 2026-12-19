<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\BaseController;
use App\Core\Database;

class AuthController extends BaseController
{
    public function login(array $params = []): void
    {
        $body = $this->getBody();
        $email = trim($body['email'] ?? '');
        $password = $body['password'] ?? '';

        if (empty($email) || empty($password)) {
            $this->json(['error' => 'メールアドレスとパスワードを入力してください'], 400);
            return;
        }

        $db = $this->db();
        $stmt = $db->prepare('SELECT * FROM users WHERE email = ? AND is_active = true');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $this->json(['error' => 'メールアドレスまたはパスワードが正しくありません'], 401);
            return;
        }

        $token = Auth::generateToken([
            'user_id' => $user['id'],
            'email' => $user['email'],
            'role' => $user['role'],
            'name' => $user['name'],
        ]);

        $this->json([
            'token' => $token,
            'user' => [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role'],
                'avatar' => $user['avatar'] ?? null,
            ]
        ]);
    }

    public function logout(array $params = []): void
    {
        $this->json(['message' => 'ログアウトしました']);
    }

    public function me(array $params = []): void
    {
        $user = Auth::requireAuth();

        $db = $this->db();
        $stmt = $db->prepare('SELECT id, name, email, role, avatar FROM users WHERE id = ?');
        $stmt->execute([$user['user_id']]);
        $userData = $stmt->fetch();

        if (!$userData) {
            $this->json(['error' => 'ユーザーが見つかりません'], 404);
            return;
        }

        $this->json(['user' => $userData]);
    }
}