<?php
interface Observer { public function update($data); }
interface Subject { public function attach(Observer $o); public function notify($data); }

class HealthNotifier implements Subject {
    private $observers = [];
    public function attach(Observer $o) { $this->observers[] = $o; }
    public function notify($data) {
        foreach ($this->observers as $o) $o->update($data);
    }
}

class DBLoggerObserver implements Observer {
    private $conn;
    public function __construct($conn) { $this->conn = $conn; }
    
    public function update($data) {
        // Registra notificación en la BD
        $stmt = $this->conn->prepare("INSERT INTO notificaciones (idUsuarioDestino, mensaje) VALUES (?, ?)");
        $stmt->bind_param("is", $data['idDestino'], $data['mensaje']);
        $stmt->execute();
    }
}
?>