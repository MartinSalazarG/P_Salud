<?php
class SessionManager {
    private static $instance = null;
    
    private function __construct() {
        if (session_status() == PHP_SESSION_NONE) session_start();
    }

    public static function getInstance() {
        if (self::$instance === null) self::$instance = new self();
        return self::$instance;
    }

    public function login($id, $user, $name, $type) {
        $_SESSION['user'] = ['id' => $id, 'username' => $user, 'name' => $name, 'type' => $type];
    }

    public function logout() {
        session_unset(); session_destroy();
    }

    public function getUser() {
        return $_SESSION['user'] ?? null;
    }
    
    public function requireLogin() {
        if (!$this->getUser()) {
            http_response_code(401); echo json_encode(["error" => "No autorizado"]); exit;
        }
    }
}
?>