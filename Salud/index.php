<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

require_once 'session.php'; 
require_once 'facade.php'; 
require_once 'mediator.php';
require_once 'decorator.php';

$session = SessionManager::getInstance();
$conn = getDBConnection();
$facade = new SystemFacade($conn);
$mediator = new UserHealthMediator($session, $facade);

$action = $_GET['action'] ?? '';
$input = json_decode(file_get_contents("php://input"));

switch($action) {
    case 'login':
        $user = $facade->authenticate($input->usuario, $input->contrasena);
        if ($user) {
            $session->login($user['idUsuario'], $user['usuario'], $user['nombreCompleto'], $user['tipo']);
            echo json_encode($session->getUser());
        } else {
            http_response_code(401); echo json_encode(["error" => "Credenciales inválidas"]);
        }
        break;
    
    case 'logout':
        $session->logout(); echo json_encode(["ok" => true]);
        break;

    case 'dashboard': // Usa Mediator para decidir qué enviar
        echo json_encode($mediator->getDashboardData());
        break;

    case 'nuevaReceta': // Usa Mediator para validar permisos
        echo json_encode($mediator->procesarNuevaReceta($input));
        break;

    case 'nuevaCita': // Usa Mediator para validar permisos
        echo json_encode($mediator->procesarCita($input));
        break;

    case 'nuevaAlarma':
        echo json_encode($mediator->procesarAlarma($input));
        break;

    default: echo json_encode(["error" => "Acción no válida"]);
}
?>