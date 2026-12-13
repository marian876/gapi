<?php

spl_autoload_register(function (string $clase) {
    $directorios = [
        __DIR__ . '/../Modelos/',
        __DIR__ . '/../Controladores/',
        __DIR__ . '/../Controladores/M1/',
        __DIR__ . '/../Controladores/M2/',
        __DIR__ . '/../Controladores/M3/',
        __DIR__ . '/../Controladores/M4/',
        __DIR__ . '/../Controladores/M5/',
        __DIR__ . '/../Controladores/M6/',
        __DIR__ . '/../Controladores/M7/',
        __DIR__ . '/../Controladores/M8/',
        __DIR__ . '/../config/',
    ];

    foreach ($directorios as $dir) {
        $archivo = $dir . $clase . '.php';
        if (file_exists($archivo)) {
            require_once $archivo;
            return;
        }
    }
});

// ControladorBase no está en una subcarpeta de módulo — cargarlo explícitamente
require_once __DIR__ . '/../Controladores/ControladorBase.php';
