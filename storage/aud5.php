<?php
use Illuminate\Http\Request;

$roles = ['SuperAdmin', 'Director', 'Secretaria', 'Docente', 'Auxiliar', 'Estudiante', 'Psicologia', 'Contador', 'Bibliotecario'];
$us = []; foreach ($roles as $r) { $u = \App\Models\User::role($r)->first(); if ($u) $us[$r] = $u; }
$excluir = '~logout|backup|_ignition|sanctum|storage/|descargar|export|excel|pdf|csv|zip|api/|mobile-login|\{~i';
$rutas = collect(Route::getRoutes()->getRoutes())->filter(fn ($r) => in_array('GET', $r->methods()) && ! preg_match($excluir, $r->uri()));
$dueno = ['admin-sistema' => ['SuperAdmin'], 'director' => ['SuperAdmin', 'Director'], 'secretaria' => ['SuperAdmin', 'Secretaria'], 'docente' => ['Docente'], 'auxiliar' => ['Auxiliar'], 'estudiante' => ['Estudiante']];
$mal = [];
foreach ($rutas as $ruta) {
    $pref = explode('/', $ruta->uri())[0];
    if (! isset($dueno[$pref])) continue;
    foreach ($us as $rol => $u) {
        if (in_array($rol, $dueno[$pref])) continue;
        auth()->guard('web')->setUser($u);
        $req = Request::create('/' . $ruta->uri(), 'GET'); $req->setLaravelSession(app('session.store'));
        try { $c = app()->handle($req)->getStatusCode(); } catch (\Throwable $e) { $c = 599; }
        if ($c === 200) $mal[$ruta->uri()][] = $rol;
    }
}
echo count($mal) . " rutas accesibles por roles ajenos a su prefijo\n";
foreach ($mal as $u => $r) echo "  /$u  <- " . implode(',', $r) . "\n";
