<?php
use Illuminate\Http\Request;
use Illuminate\Log\Events\MessageLogged;

$errores = [];
Event::listen(MessageLogged::class, function ($e) use (&$errores) { if (in_array($e->level, ['error', 'critical', 'emergency'])) $errores[] = substr($e->message, 0, 260); });

$roles = ['SuperAdmin', 'Director', 'Secretaria', 'Docente', 'Auxiliar', 'Estudiante', 'Psicologia', 'CoordinadorGeneral', 'Contador', 'Bibliotecario', 'Administracion'];
$usuarios = [];
foreach ($roles as $r) { $u = \App\Models\User::role($r)->first(); if ($u) $usuarios[$r] = $u; }
echo 'roles con usuario: ' . implode(',', array_keys($usuarios)) . "\n";

$excluir = '~logout|backup|_ignition|sanctum|storage/|descargar|export|excel|pdf|csv|zip~i';
$rutas = collect(Route::getRoutes()->getRoutes())->filter(fn ($r) => in_array('GET', $r->methods()) && ! preg_match($excluir, $r->uri()));

// Muestra de IDs por clase de modelo segun el tipo del parametro del controlador
$muestra = [];
$resolver = function ($route) use (&$muestra) {
    $a = $route->getAction();
    $vals = [];
    if (! isset($a['controller'])) return $vals;
    [$cl, $m] = array_pad(explode('@', $a['controller']), 2, '__invoke');
    if (! method_exists($cl, $m)) return null;
    foreach ((new ReflectionMethod($cl, $m))->getParameters() as $p) {
        $t = $p->getType();
        if (! $t || $t->isBuiltin()) continue;
        $c = $t->getName();
        if (is_subclass_of($c, \Illuminate\Database\Eloquent\Model::class)) {
            $muestra[$c] ??= $c::withoutGlobalScopes()->orderBy($c::query()->getModel()->getKeyName())->first();
            if (! $muestra[$c]) return null;
            $vals[$p->getName()] = $muestra[$c]->getRouteKey();
        }
    }
    return $vals;
};

$res = [];
$total = 0;
foreach ($usuarios as $rol => $u) {
    foreach ($rutas as $ruta) {
        $params = $ruta->parameterNames();
        $vals = [];
        if ($params) {
            $m = $resolver($ruta);
            if ($m === null) continue;
            $ok = true;
            foreach ($params as $p) { if (isset($m[$p])) $vals[$p] = $m[$p]; elseif (isset($m[Str::camel($p)])) $vals[$p] = $m[Str::camel($p)]; else { $ok = false; } }
            if (! $ok) continue;
        }
        $uri = '/' . ltrim($ruta->uri(), '/');
        foreach ($vals as $k => $v) $uri = preg_replace('~\{' . preg_quote($k, '~') . '\??\}~', (string) $v, $uri);
        if (str_contains($uri, '{')) $uri = preg_replace('~/\{[^}]+\?\}~', '', $uri);
        if (str_contains($uri, '{')) continue;
        $errores = [];
        try {
            auth()->guard('web')->setUser($u);
            $req = Request::create($uri, 'GET');
            $req->setLaravelSession(app('session.store'));
            $resp = app()->handle($req);
            $c = $resp->getStatusCode();
        } catch (\Throwable $e) { $c = 599; $errores[] = get_class($e) . ': ' . substr($e->getMessage(), 0, 200); }
        $total++;
        if ($c >= 500 || $errores) $res[$uri . ' | ' . $ruta->getName()][] = $rol . '=' . $c . ' ' . ($errores[0] ?? '');
    }
}
echo "peticiones: $total\n";
echo count($res) . " rutas con error\n";
foreach ($res as $k => $v) echo "- $k\n    " . implode("\n    ", array_slice($v, 0, 2)) . "\n";
