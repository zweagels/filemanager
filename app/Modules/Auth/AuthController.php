<?php
// app/Modules/Auth/AuthController.php

require_once __DIR__ . '/UserModel.php';
require_once __DIR__ . '/../../Core/Auth.php';

class AuthController {
    private $userModel;

    public function __construct() {
        $this->userModel = new UserModel();
    }

    // 1. Toon het inlog formulier (GET)
    public function showLoginForm() {
        // LOOP FIX: Als je al ingelogd bent, toon dan GEEN redirect, maar een bericht.
        if (Auth::check()) {
            header("Location: " . APP_URL . "/");
            exit;
        }
        // NIEUW: Genereer token voor het formulier
        Auth::generateCsrfToken();
        require_once __DIR__ . '/../../../app/Views/auth/login.php';
    }

    // 2. Verwerk de inlog data (POST)
    public function handleLogin() {
        // NIEUW: CSRF validatie
        Auth::validateCsrfToken($_POST['csrf_token'] ?? '');
        
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';

        $user = $this->userModel->findByEmail($email);

        if ($user && $this->userModel->verifyPassword($password, $user['password'])) {
            if ($user['status'] === 'banned') {
                $error = "Dit account is geblokkeerd.";
                Auth::logActivity(null, 'LOGIN_FAILED', 'Geblokkeerd account probeerde in te loggen: ' . $email);
                require_once __DIR__ . '/../../../app/Views/auth/login.php';
                return;
            }

            Auth::login($user);
            // NIEUW: Log succesvolle login
            Auth::logActivity($user['id'], 'LOGIN_SUCCESS', 'Gebruiker succesvol ingelogd.');
            header("Location: " . APP_URL . "/"); // Dit stuurt je naar de homepage
            exit;
        } else {
            // NIEUW: Log mislukte login
            Auth::logActivity(null, 'LOGIN_FAILED', 'Mislukte inlogpoging voor e-mail: ' . $email);
            $error = "Ongeldig e-mailadres of wachtwoord.";
            require_once __DIR__ . '/../../../app/Views/auth/login.php';
        }
    }

    // 3. Toon het registratie formulier (GET)
    public function showRegisterForm() {
        if (Auth::check()) {
            header("Location: " . APP_URL . "/");
            exit;
        }
        // NIEUW: Genereer token voor het formulier
        Auth::generateCsrfToken();
        require_once __DIR__ . '/../../../app/Views/auth/register.php';
    }

    // 4. Verwerk registratie (POST)
    public function handleRegister() {
        // NIEUW: CSRF validatie
        Auth::validateCsrfToken($_POST['csrf_token'] ?? '');
        
        $username = $_POST['username'];
        $email = $_POST['email'];
        $password = $_POST['password'];
        $firstName = $_POST['first_name'];
        $lastName = $_POST['last_name'];

        try {
            $userId = $this->userModel->create($username, $email, $password, $firstName, $lastName);
            // NIEUW: Log succesvolle registratie
            Auth::logActivity($userId, 'REGISTER_SUCCESS', 'Nieuwe gebruiker succesvol geregistreerd: ' . $username);
            header("Location: " . APP_URL . "/login?registered=1");
            exit;

        } catch (Exception $e) {
            $error = $e->getMessage(); 
            Auth::logActivity(null, 'REGISTER_FAILED', 'Registratie mislukt voor e-mail: ' . $email . '. Fout: ' . $error);
            require_once __DIR__ . '/../../../app/Views/auth/register.php';
        }
    }

    // 5. Uitloggen
    public function logout() {
        // Log voordat de sessie vernietigd wordt
        Auth::logActivity(Auth::id(), 'LOGOUT', 'Gebruiker succesvol uitgelogd.');
        Auth::logout();
        header("Location: " . APP_URL . "/login");
        exit;
    }
}