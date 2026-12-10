<?php
$rutas = collect(Route::getRoutes()->getRoutes());
echo "== RUTAS PUBLICAS (sin auth)\n";
foreach ($rutas as $r) {
    $mw = collect($r->gatherMiddleware())->map(fn ($m) => is_string($m) ? $m : 'closure');
    if ($mw->contains(fn ($m) => str_starts_with($m, 'auth'))) continue;
    if (str_starts_with($r->uri(), 'up') || str_starts_with($r->uri(), '_') || str_contains($r->uri(), 'storage')) continue;
    echo '  ' . str_pad(implode('|', $r->methods()), 14) . str_pad($r->uri(), 60) . ($r->getName() ?? '') . "\n";
}
echo "\n== RUTAS CON auth PERO SIN role/permission (cualquier usuario logueado, p.ej. un alumno)\n";
foreach ($rutas as $r) {
    $mw = collect($r->gatherMiddleware())->map(fn ($m) => is_string($m) ? $m : 'closure');
    if (! $mw->contains(fn ($m) => str_starts_with($m, 'auth'))) continue;
    if ($mw->contains(fn ($m) => str_starts_with($m, 'role') || str_starts_with($m, 'permission') || str_starts_with($m, 'can:'))) continue;
    $metodos = implode('|', array_diff($r->methods(), ['HEAD']));
    echo '  ' . str_pad($metodos, 8) . str_pad($r->uri(), 62) . ($r->getAction('controller') ? class_basename(explode('@', $r->getAction('controller'))[0]) . '@' . (explode('@', $r->getAction('controller'))[1] ?? '') : 'closure') . "\n";
}
