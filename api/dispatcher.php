<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

/**
 * Dispatch to a controller class if it exists and method is callable.
 * Returns controller method result or null if not handled.
 */
function dispatch_to_controller(string $class, string $method, array $params = []) {
    $classFile = __DIR__ . '/controllers/' . $class . '.php';
    if (file_exists($classFile)) {
        require_once $classFile;
    }
    if (!class_exists($class)) {
        return null;
    }
    try {
        $pdo = get_pdo();
        $instance = new $class($pdo);
        if (!method_exists($instance, $method)) {
            return null;
        }
        return $instance->$method($params);
    } catch (Throwable $e) {
        // Allow API files to use their native SQL fallback when legacy controllers fail.
        app_log_error('CONTROLLER_DISPATCH_FAILED', $e->getMessage(), [
            'class' => $class,
            'method' => $method,
        ]);
        return null;
    }
}

?>
