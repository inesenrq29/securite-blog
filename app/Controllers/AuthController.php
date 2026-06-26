<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\User;
use App\config\Database;

class AuthController extends Controller
{

    public function register()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = $_POST['username'] ?? '';
            $password = $_POST['password'] ?? '';

            if ($username && $password) {
                $user = new User();
                $user->create($username, $password);
                set_flash('success', 'Inscription réussie, vous pouvez vous connecter.');
                header(REDIRECT_HEADER . base_url('auth/login'));
                exit;
            }
        }

        $this->render('auth/register');
    }

    public function login()
{
    $error = null;
    $remainSeconds = 0;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

        if ($this->isLoginLocked($username, $ip, $remainSeconds)) {
            $error = "Trop de tentatives échouées. Réessayez dans " . ceil($remainSeconds / 60) . " minute(s).";
        } else {
            $user = new User();
            $result = $user->login($username, $password);

            if ($result) {
                $this->resetLoginAttempts($username, $ip);

                session_regenerate_id(true);
                $_SESSION['user'] = $result;

                setcookie('user_role', $result['role'], time() + 3600, '/');

                set_flash('success', 'Connexion réussie !');
                header(REDIRECT_HEADER . base_url());
                exit;
            } else {
                $remainingSeconds = $this->registerFailedLogin($username, $ip);

                if ($remainingSeconds > 0) {
                    $error = "Trop de tentatives échouées. Compte bloqué pendant 5 minutes.";
                } else {
                    $error = "Identifiants invalides.";
                }
            }
        }
    }

    $this->render('auth/login', [
        'error' => $error,
        'remainingSeconds' => $remainingSeconds
    ]);
}


    public function logout()
    {
        set_flash('success', 'Vous avez été déconnecté.');
        session_destroy();
        header(REDIRECT_HEADER . base_url());
        exit;
    }

    private function isLoginLocked(string $username, string $ip, int &$remainingSeconds): bool
{
    if ($username === '') {
        return false;
    }

    $db = Database::getConnection();

    $stmt = $db->prepare("
        SELECT locked_until
        FROM login_attempts
        WHERE username = :username AND ip_address = :ip
    ");

    $stmt->execute([
        'username' => $username,
        'ip' => $ip
    ]);

    $attempt = $stmt->fetch();

    if (!$attempt || empty($attempt['locked_until'])) {
        return false;
    }

    $lockedUntil = strtotime($attempt['locked_until']);

    if ($lockedUntil > time()) {
        $remainingSeconds = $lockedUntil - time();
        return true;
    }

    $this->resetLoginAttempts($username, $ip);
    return false;
}

private function registerFailedLogin(string $username, string $ip): int
{
    if ($username === '') {
        return 0;
    }

    $db = Database::getConnection();

    $stmt = $db->prepare("
        SELECT attempts
        FROM login_attempts
        WHERE username = :username AND ip_address = :ip
    ");

    $stmt->execute([
        'username' => $username,
        'ip' => $ip
    ]);

    $attempt = $stmt->fetch();

    if ($attempt) {
        $newAttempts = (int) $attempt['attempts'] + 1;

        if ($newAttempts >= 5) {
            $lockedUntil = date('Y-m-d H:i:s', time() + 300);

            $update = $db->prepare("
                UPDATE login_attempts
                SET attempts = :attempts,
                    locked_until = :locked_until,
                    last_attempt = NOW()
                WHERE username = :username AND ip_address = :ip
            ");

            $update->execute([
                'attempts' => $newAttempts,
                'locked_until' => $lockedUntil,
                'username' => $username,
                'ip' => $ip
            ]);

            return 300;
        }

        $update = $db->prepare("
            UPDATE login_attempts
            SET attempts = :attempts,
                last_attempt = NOW()
            WHERE username = :username AND ip_address = :ip
        ");

        $update->execute([
            'attempts' => $newAttempts,
            'username' => $username,
            'ip' => $ip
        ]);

        return 0;
    }

    $insert = $db->prepare("
        INSERT INTO login_attempts (username, ip_address, attempts)
        VALUES (:username, :ip, 1)
    ");

    $insert->execute([
        'username' => $username,
        'ip' => $ip
    ]);

    return 0;
}

private function resetLoginAttempts(string $username, string $ip): void
{
    $db = Database::getConnection();

    $stmt = $db->prepare("
        DELETE FROM login_attempts
        WHERE username = :username AND ip_address = :ip
    ");

    $stmt->execute([
        'username' => $username,
        'ip' => $ip
    ]);
}
}
