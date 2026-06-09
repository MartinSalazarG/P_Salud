const app = angular.module("appSalud", ["ngRoute"]);
const API = "index.php?action=";

app.config(function($routeProvider) {
    $routeProvider
    .when("/login", { 
        templateUrl: "vistas/login.html", 
        controller: "LoginCtrl" 
    })

    .when("/dashboard", { 
        templateUrl: "vistas/dashboard.html", 
        controller: "DashboardCtrl" 
    })
    
    .otherwise({ redirectTo: "/login" });
});

app.factory("Auth", function($http, $location, $rootScope) {
    return {
        login: function(creds) {
            return $http.post(API + 'login', creds).then(function(res) {
                $rootScope.usuario = res.data;
                $rootScope.usuario.logged = true;
                $location.path('/dashboard');
            });
        },
        logout: function() {
            // Se llama al logout del Presenter para limpiar temporizadores
            $rootScope.$broadcast('logout_app');
            return $http.get(API + 'logout').then(function() {
                $rootScope.usuario = { logged: false };
                $location.path('/login');
            });
        }
    };
});

// PRESENTER: Lógica de presentación y Manejo de Alarmas

app.factory("DashboardPresenter", function($http, $rootScope, $timeout) {
    let alarmTimers = []; // Almacenamiento para referencias de $timeout

    // Función para limpiar todos los temporizadores activos

    function clearTimers() {
        alarmTimers.forEach(function(timer) {
            $timeout.cancel(timer);
        });
        alarmTimers = [];
        console.log("Temporizadores de alarma limpiados.");
    }
    
    // Escuchar el logout global para limpiar temporizadores

    $rootScope.$on('logout_app', clearTimers);


    // Función principal que calcula y configura la alarma

    function setupAlarmTimers(alarmas) {
        clearTimers();

        alarmas.forEach(function(alarma) {
            var timeParts = alarma.hora.split(':');
            var targetHour = parseInt(timeParts[0]);
            var targetMinute = parseInt(timeParts[1]);

            var now = new Date();
            var targetTime = new Date(now.getFullYear(), now.getMonth(), now.getDate(), targetHour, targetMinute, 0, 0);

            var delayMs = targetTime.getTime() - now.getTime();

            // Si la hora ya pasó hoy se programa para 24 horas despues

            if (delayMs < 0) {
                delayMs += 24 * 60 * 60 * 1000;
                targetTime.setDate(targetTime.getDate() + 1);
            }
            
            console.log("Alarma '" + alarma.medicamento + "' programada a las " + alarma.hora + " (Delay: " + (delayMs / 1000).toFixed(0) + " segundos).");

            var timer = $timeout(function() {

                // Se lanza la alarma al acabar el tiempo

                alert("¡ALARMA MEDICAMENTO! Es hora de tomar: " + alarma.medicamento);
                
                // Vuelve a configurar la alarma para el día siguiente

                setupAlarmTimers([alarma]); 
            }, delayMs);

            alarmTimers.push(timer);
        });
    }

    return {

        // Carga de datos e inicia las alarmas

        loadData: function(scope) {
            $http.get(API + 'dashboard').then(function(res) {
                scope.data = res.data;
                if (res.data.rol === 'paciente' && res.data.alarmas && res.data.alarmas.length > 0) {
                    setupAlarmTimers(res.data.alarmas);
                }
            });
        },

        enviarReceta: function(scope, receta) {
            $http.post(API + 'nuevaReceta', receta).then(function(res) {
                alert(res.data.success || res.data.error);
                if(res.data.success) scope.nuevaReceta = {}; 
            });
        },
        pedirCita: function(scope, cita) {
            if (cita.fecha instanceof Date) {
                 cita.fecha = cita.fecha.toISOString().split('T')[0];
            }
            $http.post(API + 'nuevaCita', cita).then(function(res) {
                alert(res.data.success || res.data.error);
                if(res.data.success) scope.nuevaCita = {}; 
            });
        },
        crearAlarma: function(scope, alarma) {
            if (alarma.hora instanceof Date) {
                var horas = alarma.hora.getHours().toString().padStart(2, '0');
                var minutos = alarma.hora.getMinutes().toString().padStart(2, '0');
                alarma.hora = horas + ':' + minutos;
            }

            $http.post(API + 'nuevaAlarma', alarma).then(function(res) {
                if(!scope.data.alarmas) scope.data.alarmas = [];
                scope.data.alarmas.push(angular.copy(alarma)); 
                setupAlarmTimers(scope.data.alarmas);
                
                alert(res.data.success || res.data.error);
                scope.nuevaAlarma = {}; // Limpiamos el formulario
            });
        }
    };
});

// CONTROLADORES

// MainCtrl maneja el logout global
app.controller("MainCtrl", function($scope, $rootScope, Auth) {
    $rootScope.usuario = { logged: false };
    
    $scope.logout = function() {
        Auth.logout();
    };
});

// LoginCtrl

app.controller("LoginCtrl", function($scope, Auth) {
    $scope.creds = {};
    $scope.login = function() {
        Auth.login($scope.creds).catch(function() {
            alert("Error: Credenciales inválidas");
        });
    };
});

// DashboardCtrl
app.controller("DashboardCtrl", function($scope, DashboardPresenter) {

    // Inicializar objetos en el scope de la vista

    $scope.data = {};
    $scope.nuevaReceta = {};
    $scope.nuevaCita = {};
    $scope.nuevaAlarma = {};

    DashboardPresenter.loadData($scope);

    // Delegación de acciones al Presenter
    $scope.crearReceta = function() { 
        DashboardPresenter.enviarReceta($scope, $scope.nuevaReceta); 
    };

    $scope.solicitarCita = function() { 
        DashboardPresenter.pedirCita($scope, $scope.nuevaCita); 
    };

    $scope.guardarAlarma = function() { 
        DashboardPresenter.crearAlarma($scope, $scope.nuevaAlarma); 
    };
});