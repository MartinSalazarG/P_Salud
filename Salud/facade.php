<?php
require_once 'database.php'; 
require_once 'factory.php'; 
require_once 'observer.php';

class SystemFacade {
    private $conn;
    private $notifier;

    public function __construct($conn) {
        $this->conn = $conn;
        $this->notifier = new HealthNotifier();
        $this->notifier->attach(new DBLoggerObserver($this->conn));
    }

    public function authenticate($user, $pass) {
        $stmt = $this->conn->prepare("SELECT * FROM usuarios WHERE usuario=? AND contrasena=?");
        $stmt->bind_param("ss", $user, $pass);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // Para PACIENTES: Ver recetas
    public function getRecetasPaciente($idPaciente) {
        $stmt = $this->conn->prepare("SELECT * FROM recetas WHERE idPaciente = ? ORDER BY fecha DESC");
        $stmt->bind_param("i", $idPaciente);
        $stmt->execute();
        return HealthFactory::crearListaRecetas($stmt->get_result());
    }

    // Para MÉDICOS: Ver citas
    public function getCitasMedico() {

        $sql = "SELECT c.*, u.nombreCompleto FROM citas c JOIN usuarios u ON c.idPaciente = u.idUsuario ORDER BY c.fechaCita ASC";
        $res = $this->conn->query($sql);
        return HealthFactory::crearListaCitas($res);
    }

    // Para MÉDICOS: Crear receta
    public function crearReceta($idMedico, $idPaciente, $med, $dosis, $ind) {
        $stmt = $this->conn->prepare("INSERT INTO recetas (idMedico, idPaciente, medicamento, dosis, indicaciones) VALUES (?,?,?,?,?)");
        $stmt->bind_param("iisss", $idMedico, $idPaciente, $med, $dosis, $ind);
        
        if ($stmt->execute()) {
            // Notificar al paciente via Observer
            $this->notifier->notify([
                'idDestino' => $idPaciente,
                'mensaje' => "El médico te ha recetado: $med ($dosis)."
            ]);
            return true;
        }
        return false;
    }

    // Para PACIENTES: Solicitar cita
    public function solicitarCita($idPaciente, $fecha, $motivo) {
        $stmt = $this->conn->prepare("INSERT INTO citas (idPaciente, fechaCita, motivo) VALUES (?,?,?)");
        $stmt->bind_param("iss", $idPaciente, $fecha, $motivo);
        return $stmt->execute();
    }
    
    // Obtener lista de pacientes para el select del médico
    public function getListaPacientes() {
        $res = $this->conn->query("SELECT idUsuario, nombreCompleto FROM usuarios WHERE tipo='paciente'");
        return $res->fetch_all(MYSQLI_ASSOC);
    }
    
    // Obtener alarmas
    public function getAlarmas($idPaciente) {
        $stmt = $this->conn->prepare("SELECT * FROM alarmas WHERE idPaciente=?");
        $stmt->bind_param("i", $idPaciente);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    
    public function crearAlarma($idPaciente, $med, $hora) {
        $stmt = $this->conn->prepare("INSERT INTO alarmas (idPaciente, medicamento, hora) VALUES (?,?,?)");
        $stmt->bind_param("iss", $idPaciente, $med, $hora);
        return $stmt->execute();
    }
}
?>