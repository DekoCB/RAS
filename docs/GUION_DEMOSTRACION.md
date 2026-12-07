# Guion de demostración: cómo se conectan los roles

Las cuentas de prueba usan una clave común que se entrega aparte (no se guarda en este documento). El usuario se escribe en el campo "DNI o usuario".

## Cómo abrir varios roles a la vez en la misma PC

1. Inicia sesión con el primer usuario (por ejemplo `luis.mamani`).
2. Abre el menú de tu perfil (arriba a la derecha) → **Agregar otra cuenta** → entra con otro usuario (por ejemplo `estudiante`).
3. Desde ese mismo menú aparece **Cuentas abiertas en este equipo**: con un clic cambias de un rol a otro sin escribir la clave.
4. **Cerrar esta sesión** cierra solo la cuenta actual; **Cerrar todas las sesiones** cierra todas.

Para ver dos roles *al mismo tiempo en pantalla* usa dos ventanas del navegador: una normal y otra de incógnito (o dos perfiles de Chrome).

## Los datos de prueba

Son datos ficticios que llevan el apellido **PRUEBA**, separados de los alumnos oficiales:

| Familia | Alumno | Usuario | Sección |
|---|---|---|---|
| Prueba García | PRUEBA GARCÍA ESTUDIANTE | `estudiante` | 3.º de Secundaria A |
| Prueba García | PRUEBA GARCÍA HERMANO MENOR | `hermano` | 4.º de Primaria A |
| Prueba López | PRUEBA LÓPEZ NIÑA INICIAL | `inicial` | Inicial 5 años A |
| Prueba López | PRUEBA LÓPEZ JOVEN SECUNDARIA | `secundaria` | 1.º de Secundaria B |

Los dos apoderados (padre García y madre López) están vinculados a sus hijos, así que se ve el caso de **hermanos** (descuento por hermano menor).

Lo que tiene el alumno `estudiante` y quién lo registró:

- **Cursos y docentes reales** de 3.º A (los del horario): Inglés y Literatura con Luis Mamani, Educación Física con Romario Díaz, Ciencia y Tecnología con Juvenal Pino, etc.
- **Notas** en cada curso para tres evaluaciones (Mensual 1, Bimestre 1, Mensual 2).
- **Asistencia** de los últimos 20 días hábiles (presentes, tardanzas, faltas y una justificación).
- **Pagos**: 4 cuotas pagadas (efectivo, Yape, transferencia, Plin) y 8 pendientes.
- **Incidencias**: 3, reportadas por Juvenal Pino, Luis Mamani y Romario Díaz.
- **Citaciones**: una pendiente, una realizada y una confirmada.
- **Psicología** (confidencial), **pastoral**, **biblioteca**, **comedor**.

## Guion sugerido (10 minutos)

| Paso | Quién | Qué hace | Dónde se ve el efecto |
|---|---|---|---|
| 1 | `luis.mamani` (docente) | Notas → 3.º de Secundaria A → Inglés → pone o cambia la nota de "Mensual 1" del alumno | `estudiante` → **Notas**: la nota cambia al recargar |
| 2 | `luis.mamani` | Incidencias → registra una incidencia al alumno | `estudiante` → **Incidencias** y Secretaría → Alumnos → botón de incidencias |
| 3 | `luis.mamani` | Citaciones → cita al apoderado | `estudiante` → **Citaciones** |
| 4 | `luis.mamani` | Asistencias → toma asistencia de 3.º A | `estudiante` → **Asistencias**; Secretaría → Asistencias |
| 5 | Secretaría | Pagos → busca al alumno → cobra una pensión pendiente (efectivo o Yape) e imprime el **recibo en 80 mm** | `estudiante` → **Deudas**: baja la deuda; `contador` → Ingresos: aparece el cobro |
| 6 | Secretaría | Alumnos/Padres → ficha → sube la **foto** del alumno → Carnet | `estudiante` → carnet con su foto |
| 7 | `psicologia` | Registra una atención confidencial | La ve Psicología (y el SuperAdmin); el Director no |
| 8 | Director | Personal → Ficha, Asistencias y Pagos del docente (adelantos, descuentos por tardanza o falta) | `contador` → Egresos: el adelanto aparece como egreso de salarios |
| 9 | SuperAdmin | Credenciales → ve y restablece claves de cualquier usuario, incluidos estudiantes | — |

Los padres de familia entran con la cuenta del estudiante: ven lo mismo que el alumno.
