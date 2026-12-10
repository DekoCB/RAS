<?php
$rutas = collect(Route::getRoutes()->getRoutes());
echo "rutas: " . $rutas->count() . "\n";
$nombres = $rutas->map(fn ($r) => $r->getName())->filter()->flip();

echo "== controladores/metodos inexistentes\n";
foreach ($rutas as $r) {
    $a = $r->getAction();
    if (! isset($a['controller'])) continue;
    [$cl, $m] = array_pad(explode('@', $a['controller']), 2, '__invoke');
    if (! class_exists($cl)) { echo "  clase falta: $cl (" . $r->uri() . ")\n"; continue; }
    if (! method_exists($cl, $m)) echo "  metodo falta: $cl@$m (" . $r->uri() . ")\n";
}

echo "== route('x') en vistas/controladores que no existen\n";
$faltan = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(base_path('resources/views')));
$archivos = [];
foreach ($it as $f) if ($f->isFile() && str_ends_with($f, '.php')) $archivos[] = (string) $f;
foreach (glob(base_path('app/Http/Controllers/*.php')) as $f) $archivos[] = $f;
foreach (glob(base_path('app/Http/Controllers/*/*.php')) as $f) $archivos[] = $f;
foreach ($archivos as $f) {
    $t = file_get_contents($f);
    if (preg_match_all("~route\(\s*'([a-zA-Z0-9_.\-]+)'~", $t, $m)) {
        foreach (array_unique($m[1]) as $n) {
            if (! isset($nombres[$n])) $faltan[$n][] = str_replace(base_path() . DIRECTORY_SEPARATOR, '', $f);
        }
    }
}
foreach ($faltan as $n => $fs) echo "  $n -> " . implode(', ', array_slice(array_unique($fs), 0, 3)) . "\n";

echo "== routeIs() con patrones que no coinciden con ninguna ruta\n";
$todos = $nombres->keys();
$pat = [];
foreach ($archivos as $f) {
    if (preg_match_all("~routeIs\(\s*'([^']+)'~", file_get_contents($f), $m)) foreach ($m[1] as $p) $pat[$p][] = basename($f);
}
foreach ($pat as $p => $fs) {
    $re = '~^' . str_replace('\*', '.*', preg_quote($p, '~')) . '$~';
    if (! $todos->contains(fn ($n) => preg_match($re, $n))) echo "  $p (" . implode(',', array_unique($fs)) . ")\n";
}
