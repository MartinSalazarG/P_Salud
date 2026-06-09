<?php

require_once 'session.php'; 
require_once 'facade.php'; 
require_once 'decorator.php';

class UserHealthMediator {
    private $session;
    private $facade;

    public function __construct($session, $facade) {
        $this->session = $session;
        $this->facade = $facade;
    }

    public function getDashboardData() {
        $this->session->requireLogin();
        $user = $this->session->getUser();
        
        // Datos base
        $rawData = ['rol' => $user['type'], 'usuario' => $user];

        if ($user['type'] === 'medico') {
            $rawData['citas'] = $this->facade->getCitasMedico();
            $rawData['listaPacientes'] = $this->facade->getListaPacientes();
            
            // Retornamos directo para el médico (sin decorar)
            return $rawData; 
            
        } else {
            // Lógica para Paciente
            $rawData['recetas'] = $this->facade->getRecetasPaciente($user['id']);
            $rawData['alarmas'] = $this->facade->getAlarmas($user['id']);

            // --- APLICACIÓN DEL PATRÓN DECORATOR ---
            
            // Envolvemos los datos crudos en el objeto base
            $baseData = new BaseDashboardData($rawData);
            
            // Decoramos el objeto para agregar la lista del Select
            $decoratedData = new SelectMedicamentosDecorator($baseData);
            
            // Retornamos la versión "mejorada" de los datos
            return $decoratedData->getData();
        }
    }

    // Filtra la acción de crear receta (Solo Médicos)
    public function procesarNuevaReceta($data) {
        $this->session->requireLogin();
        $user = $this->session->getUser();

        if ($user['type'] !== 'medico') return ['error' => 'No tienes permisos de médico'];

        $ok = $this->facade->crearReceta($user['id'], $data->idPaciente, $data->medicamento, $data->dosis, $data->indicaciones);
        return $ok ? ['success' => 'Receta enviada y paciente notificado'] : ['error' => 'Error en BD'];
    }

    // Filtra la acción de pedir cita (Solo Pacientes)
    public function procesarCita($data) {
        $this->session->requireLogin();
        $user = $this->session->getUser();

        if ($user['type'] !== 'paciente') return ['error' => 'Solo pacientes piden citas'];

        $ok = $this->facade->solicitarCita($user['id'], $data->fecha, $data->motivo);
        return $ok ? ['success' => 'Cita solicitada'] : ['error' => 'Error al solicitar'];
    }
    
    public function procesarAlarma($data) {
        $this->session->requireLogin();
        $user = $this->session->getUser();
        if ($user['type'] !== 'paciente') return ['error' => 'Solo pacientes crean alarmas'];
        
        $ok = $this->facade->crearAlarma($user['id'], $data->medicamento, $data->hora);
        return $ok ? ['success' => 'Alarma guardada'] : ['error' => 'Error BD'];
    }
}
?>