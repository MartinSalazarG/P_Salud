<?php

// Componente (Interfaz común)
interface DashboardResult {
    public function getData();
}
// Componente Concreto (Los datos base)
class BaseDashboardData implements DashboardResult {
    private $data;

    public function __construct($data) {
        $this->data = $data;
    }

    public function getData() {
        return $this->data;
    }
}
// Decorador Base
abstract class DashboardDecorator implements DashboardResult {
    protected $component;

    public function __construct(DashboardResult $component) {
        $this->component = $component;
    }

    public function getData() {
        return $this->component->getData();
    }
}
// Decorador Concreto - Extrae medicamentos para el Select
class SelectMedicamentosDecorator extends DashboardDecorator {
    
    public function getData() {
        // Obtenemos los datos originales
        $data = $this->component->getData();
        
        // Lógica "Decorativa"
        // Analizamos las recetas y extraemos solo los nombres de los medicamentos
        $medicamentosSelect = [];
        
        if (isset($data['recetas']) && is_array($data['recetas'])) {
            foreach ($data['recetas'] as $receta) {
                if (!in_array($receta->medicamento, $medicamentosSelect)) {
                    $medicamentosSelect[] = $receta->medicamento;
                }
            }
        }
        
        // Se agrega esta nueva lista a la respuesta
        $data['opcionesMedicamentos'] = $medicamentosSelect;
        
        return $data;
    }
}
?>