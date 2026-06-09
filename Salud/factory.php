<?php
class Receta {
    public $id; public $medicamento; public $dosis; public $indicaciones; public $fecha;
    public function __construct($id, $med, $dos, $ind, $fec) {
        $this->id = $id; $this->medicamento = $med; $this->dosis = $dos; $this->indicaciones = $ind; $this->fecha = $fec;
    }
}

class Cita {
    public $id; public $pacienteNombre; public $fecha; public $motivo;
    public function __construct($id, $pac, $fec, $mot) {
        $this->id = $id; $this->pacienteNombre = $pac; $this->fecha = $fec; $this->motivo = $mot;
    }
}

class HealthFactory {
    public static function crearListaRecetas($result) {
        $lista = [];
        while ($row = $result->fetch_assoc()) {
            $lista[] = new Receta($row['idReceta'], $row['medicamento'], $row['dosis'], $row['indicaciones'], $row['fecha']);
        }
        return $lista;
    }

    public static function crearListaCitas($result) {
        $lista = [];
        while ($row = $result->fetch_assoc()) {
            $lista[] = new Cita($row['idCita'], $row['nombreCompleto'], $row['fechaCita'], $row['motivo']);
        }
        return $lista;
    }
}
?>