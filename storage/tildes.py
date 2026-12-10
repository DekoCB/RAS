import pathlib, re, sys

MAP = {
    'Observacion': 'Observación', 'Descripcion': 'Descripción', 'Direccion': 'Dirección', 'Telefono': 'Teléfono',
    'Codigo': 'Código', 'Accion': 'Acción', 'Seccion': 'Sección', 'Proxima': 'Próxima', 'Atencion': 'Atención',
    'Atenciones': 'Atenciones', 'Psicologia': 'Psicología', 'Informacion': 'Información', 'Titulo': 'Título',
    'Educacion': 'Educación', 'Matricula': 'Matrícula', 'Matriculas': 'Matrículas', 'Configuracion': 'Configuración',
    'Area': 'Área', 'Areas': 'Áreas', 'Ingles': 'Inglés', 'Ultimo': 'Último', 'Pagina': 'Página', 'Numero': 'Número',
    'Evaluacion': 'Evaluación', 'Gestion': 'Gestión', 'Administracion': 'Administración', 'Biblioteca': 'Biblioteca',
    'Inscripcion': 'Inscripción', 'Preinscripcion': 'Preinscripción', 'Admision': 'Admisión', 'Justificacion': 'Justificación',
    'Justificaciones': 'Justificaciones', 'Notificacion': 'Notificación', 'Relacion': 'Relación', 'Reunion': 'Reunión',
    'Revision': 'Revisión', 'Operacion': 'Operación', 'Opcion': 'Opción', 'Ubicacion': 'Ubicación', 'Fecha de Nacimiento': 'Fecha de nacimiento',
}

BASE = {'observacion':'observación','descripcion':'descripción','direccion':'dirección','telefono':'teléfono','codigo':'código','accion':'acción','seccion':'sección','proxima':'próxima','proximo':'próximo','atencion':'atención','psicologia':'psicología','informacion':'información','titulo':'título','educacion':'educación','matricula':'matrícula','matriculas':'matrículas','configuracion':'configuración','area':'área','areas':'áreas','ingles':'inglés','ultimo':'último','ultima':'última','pagina':'página','paginas':'páginas','numero':'número','numeros':'números','evaluacion':'evaluación','gestion':'gestión','administracion':'administración','inscripcion':'inscripción','preinscripcion':'preinscripción','admision':'admisión','justificacion':'justificación','notificacion':'notificación','relacion':'relación','reunion':'reunión','revision':'revisión','operacion':'operación','opcion':'opción','ubicacion':'ubicación','situacion':'situación','funcion':'función','sesion':'sesión','conexion':'conexión','dia':'día','dias':'días','tambien':'también','aqui':'aquí','busqueda':'búsqueda','categoria':'categoría','categorias':'categorías','leido':'leído','contrasena':'contraseña','periodo':'período','telefonos':'teléfonos','codigos':'códigos','direcciones':'direcciones','comunicacion':'comunicación','asignacion':'asignación','modificacion':'modificación','creacion':'creación','eliminacion':'eliminación','actualizacion':'actualización','generacion':'generación','validacion':'validación','verificacion':'verificación','aprobacion':'aprobación','calificacion':'calificación','calificaciones':'calificaciones','participacion':'participación','organizacion':'organización','promocion':'promoción','condicion':'condición','posicion':'posición','tecnologia':'tecnología','biologia':'biología','geografia':'geografía','historia':'historia','fisica':'física','quimica':'química','matematica':'matemática','ortografia':'ortografía','caligrafia':'caligrafía','computacion':'computación','razonamiento':'razonamiento','redaccion':'redacción','expresion':'expresión','produccion':'producción','trigonometria':'trigonometría','aritmetica':'aritmética','geometria':'geometría','psicologa':'psicóloga'}
for k, v in list(BASE.items()):
    if k != v:
        MAP.setdefault(k, v)
        MAP.setdefault(k.capitalize(), v.capitalize())

# palabras que son identificadores o nombres propios: no se tocan si van pegadas a _ . / -
PALABRA = re.compile(r'(?<![\w./\-_$])(' + '|'.join(sorted((k for k, v in MAP.items() if k != v), key=len, reverse=True)) + r')(?![\w./\-_(])')

def arreglar(texto):
    return PALABRA.sub(lambda m: MAP[m.group(1)], texto)

def nodo(m):
    inner = m.group(1)
    if not inner.strip() or any(c in inner for c in '{}@=$;()[]') or inner.lstrip().startswith('>'):
        return m.group(0)
    return '>' + arreglar(inner) + '<'

total = 0
cambios = {}
for f in pathlib.Path('resources/views').rglob('*.blade.php'):
    s = f.read_text(encoding='utf-8')
    # solo texto entre etiquetas; se ignoran <script>/<style>
    partes = re.split(r'(<script\b.*?</script>|<style\b.*?</style>)', s, flags=re.S | re.I)
    nuevo = []
    for p in partes:
        if re.match(r'<(script|style)\b', p, re.I):
            nuevo.append(p)
        else:
            nuevo.append(re.sub(r'(?<![-=?])>([^<>]*)<', nodo, p))
    t = ''.join(nuevo)
    if t != s:
        n = sum(1 for a, b in zip(re.findall(r'>[^<>]*<', s), re.findall(r'>[^<>]*<', t)) if a != b)
        cambios[str(f)] = n
        total += n
        if len(sys.argv) > 1 and sys.argv[1] == 'aplicar':
            f.write_text(t, encoding='utf-8', newline='')
print(total, 'textos en', len(cambios), 'archivos')
for k, v in sorted(cambios.items(), key=lambda x: -x[1])[:15]:
    print(' ', v, k)
