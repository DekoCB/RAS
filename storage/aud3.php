<?php
$vistas = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(base_path('resources/views')));
foreach ($it as $f) if ($f->isFile() && str_ends_with($f, '.php')) $vistas[] = (string) $f;

echo "== assets locales referenciados que no existen (url()/asset())\n";
$falta = [];
foreach ($vistas as $f) {
    $t = file_get_contents($f);
    if (preg_match_all("~(?:url|asset)\(\s*'((?:css|js|images|img|videos|fonts|vendor|assets|build)/[^'\"\$\{\}]+?)'~", $t, $m)) {
        foreach ($m[1] as $a) { $p = explode('?', $a)[0]; if (! file_exists(public_path($p))) $falta[$p][] = basename($f); }
    }
}
foreach ($falta as $a => $fs) echo "  $a <- " . implode(',', array_unique($fs)) . "\n";

echo "== permisos usados (@can/can:/permission:) que no existen en BD\n";
$perms = \Spatie\Permission\Models\Permission::pluck('name')->flip();
$usados = [];
foreach (array_merge($vistas, glob(base_path('routes/*.php')), glob(base_path('app/Http/Controllers/*/*.php')), glob(base_path('app/Http/Controllers/*.php'))) as $f) {
    $t = file_get_contents($f);
    if (preg_match_all("~(?:@can\(|@canany\(\[?|can:|permission:|->can\(|hasPermissionTo\()\s*'([a-z0-9_.\-]+)'~i", $t, $m)) foreach ($m[1] as $p) $usados[$p][] = basename($f);
}
foreach ($usados as $p => $fs) if (! isset($perms[$p])) echo "  $p <- " . implode(',', array_unique($fs)) . "\n";

echo "== roles usados en middleware/hasRole que no existen\n";
$roles = \Spatie\Permission\Models\Role::pluck('name')->flip();
$ru = [];
foreach (array_merge($vistas, glob(base_path('routes/*.php')), glob(base_path('app/Http/Controllers/*/*.php')), glob(base_path('app/Http/Controllers/*.php')), glob(base_path('app/*/*.php'))) as $f) {
    $t = file_get_contents($f);
    if (preg_match_all("~(?:role:|hasRole\(|hasAnyRole\(\[?|@role\(|@hasrole\()\s*'([A-Za-z|]+)'~", $t, $m)) foreach ($m[1] as $x) foreach (explode('|', $x) as $r) $ru[$r][] = basename($f);
}
foreach ($ru as $r => $fs) if (! isset($roles[$r])) echo "  $r <- " . implode(',', array_slice(array_unique($fs), 0, 4)) . "\n";

echo "== integridad de datos\n";
$q = fn ($sql) => \DB::select($sql);
$chk = [
 'usuarios sin ningun rol' => "select count(*) c from users u where not exists (select 1 from model_has_roles m where m.model_id=u.id and m.model_type like '%User')",
 'estudiantes sin usuario' => "select count(*) c from estudiantes where user_id is null",
 'estudiantes con user inexistente' => "select count(*) c from estudiantes e left join users u on u.id=e.user_id where e.user_id is not null and u.id is null",
 'matriculas sin estudiante' => "select count(*) c from matriculas m left join estudiantes e on e.id=m.estudiante_id where e.id is null",
 'matriculas con seccion de otro grado' => "select count(*) c from matriculas m join secciones s on s.id=m.seccion_id where s.grado_id<>m.grado_id",
 'matriculas con seccion de otro anio' => "select count(*) c from matriculas m join secciones s on s.id=m.seccion_id where s.anio_escolar_id<>m.anio_escolar_id",
 'estudiantes activos sin matricula activa' => "select count(*) c from estudiantes e where coalesce(e.estado,'activo')<>'inactivo' and not exists (select 1 from matriculas m where m.estudiante_id=e.id and m.estado='activa')",
 'estudiantes con 2+ matriculas activas mismo anio' => "select count(*) c from (select estudiante_id,anio_escolar_id from matriculas where estado='activa' group by 1,2 having count(*)>1) x",
 'DNI de estudiante repetido' => "select count(*) c from (select dni from estudiantes where dni is not null and dni<>'' group by dni having count(*)>1) x",
 'DNI de usuario repetido' => "select count(*) c from (select dni from users where dni is not null and dni<>'' group by dni having count(*)>1) x",
 'email de usuario repetido' => "select count(*) c from (select lower(email) e from users group by 1 having count(*)>1) x",
 'docentes con user inexistente' => "select count(*) c from docentes d left join users u on u.id=d.user_id where d.user_id is not null and u.id is null",
 'usuarios Docente sin ficha docentes' => "select count(*) c from users u join model_has_roles m on m.model_id=u.id join roles r on r.id=m.role_id and r.name='Docente' where not exists (select 1 from docentes d where d.user_id=u.id)",
 'secciones sin cursos asignados' => "select count(*) c from secciones s where not exists (select 1 from seccion_curso sc where sc.seccion_id=s.id)",
 'seccion_curso sin docente' => "select count(*) c from seccion_curso where docente_id is null",
 'asistencias de seccion inexistente' => "select count(*) c from asistencias a left join secciones s on s.id=a.seccion_id where s.id is null",
 'asistencias duplicadas (seccion, alumno, fecha)' => "select count(*) c from (select seccion_id,estudiante_id,fecha from asistencias group by 1,2,3 having count(*)>1) x",
 'asistencias de alumno no matriculado en la seccion' => "select count(*) c from asistencias a where not exists (select 1 from matriculas m where m.estudiante_id=a.estudiante_id and m.seccion_id=a.seccion_id)",
 'justificaciones aprobadas sin resolutor' => "select count(*) c from asistencias where justificacion_estado='aprobada' and justificacion_resuelta_por is null",
 'justificadas=1 sin estado aprobado' => "select count(*) c from asistencias where justificada=1 and coalesce(justificacion_estado,'')<>'aprobada'",
 'notas fuera de 0-20' => "select count(*) c from registro_notas where valor<0 or valor>20",
 'registro_notas de capacidad inexistente' => "select count(*) c from registro_notas r left join capacidades c on c.id=r.capacidad_id where c.id is null",
 'competencias sin capacidades' => "select count(*) c from competencias k where not exists (select 1 from capacidades c where c.competencia_id=k.id)",
 'pagos con estudiante inexistente' => "select count(*) c from pagos p left join estudiantes e on e.id=p.estudiante_id where p.estudiante_id is not null and e.id is null",
 'apoderados sin ningun alumno' => "select count(*) c from apoderados a where not exists (select 1 from apoderado_estudiante x where x.apoderado_id=a.id)",
 'alumnos activos sin apoderado' => "select count(*) c from estudiantes e where coalesce(e.estado,'activo')<>'inactivo' and not exists (select 1 from apoderado_estudiante x where x.estudiante_id=e.id)",
 'anios escolares activos (debe ser 1)' => "select count(*) c from anios_escolares where activo=1",
];
foreach ($chk as $n => $sql) { try { $c = $q($sql)[0]->c; echo '  ' . str_pad($n, 55) . $c . "\n"; } catch (\Throwable $e) { echo '  ' . str_pad($n, 55) . 'ERR ' . substr($e->getMessage(), 0, 90) . "\n"; } }
