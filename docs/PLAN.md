# Plan de programación — Planta de lácteos

Basado en el flujo acordado con la ingeniera: [Flujo de la planta de lácteos](https://claude.ai/artifact/EdktVaeGdrjfcnC9bMTqLJ) (copia local: `docs/flujo-planta.html`).

**Regla para todo el plan:** cada fase termina con algo que funciona, sus tests en Pest en verde y un commit en git. No se pasa a la siguiente fase con la anterior a medias.

**Forma de trabajo:** se sigue el orden de la guía del profesor (`make:model -mfs`, migración, modelo, factory, seeder) con las mejoras de Laravel 13 (atributos `#[Fillable]`, `casts()`, `foreignId()->constrained()`, Form Objects de Livewire, servicios con `DB::transaction`).

---

## Fase 0 — Preparación del proyecto

Objetivo: dejar el proyecto listo antes de escribir el primer módulo.

- [ ] `git init` y primer commit con el proyecto tal como viene.
- [ ] Base de datos MySQL `planta_lacteos` en Laragon (`.env`: `DB_CONNECTION=mysql`).
- [ ] Español: `APP_LOCALE=es`, `APP_FAKER_LOCALE=es_PE`, `php artisan lang:publish`, `APP_NAME="Planta de Lácteos"`, zona horaria `America/Lima`.
- [ ] `Pluralizer::useLanguage('spanish')` en `AppServiceProvider` (tablas `unidades`, `proveedores`, etc. bien escritas).
- [ ] Desactivar el registro público (`Features::registration()`): los usuarios los crea la ingeniera.
- [ ] Decidir qué hacer con la verificación de correo y con los equipos (teams) del starter kit.
- [ ] Layout con menú lateral vacío y las secciones del sistema.

**Termina cuando:** se puede iniciar sesión, el sistema está en español y `php artisan test` pasa.

## Fase 1 — Diseño de la base de datos

Los nombres de las tablas y sus campos los define el usuario con la ingeniera; Claude solo revisa y sugiere.

- [ ] Lista de tablas y campos del usuario.
- [ ] Revisión contra el flujo (lote, quién entrega, quién recibe, observación en cada etapa).
- [ ] Diagrama de la base de datos para la ingeniera.

**Termina cuando:** la ingeniera aprueba el diagrama. Los nombres de tablas que aparecen en las fases siguientes son solo propuestas.

## Fase 2 — Usuarios, roles y auditoría

Va primero para no tener que tocar todos los módulos al final, como pasó en La_Sallito.

- [ ] Roles: **administrador** (ingeniera), **técnico**, **almacén** (enum `Rol` en `users`).
- [ ] Módulo Usuarios: crear, editar, activar o desactivar y asignar rol (solo administrador).
- [ ] Permisos por rol en el menú y en las rutas (Gates o Policies).
- [ ] Auditoría automática: trait `Auditable` que guarda quién creó, editó o anuló qué.

**Tablas:** `users` (+ `rol`, `activo`), `auditorias`.
**Termina cuando:** cada rol ve solo su menú y los cambios quedan auditados.

## Fase 3 — Catálogos

Son los datos base que usan las tres etapas.

- [ ] Unidades de medida y categorías.
- [ ] Proveedores (ganaderos, insumos, materiales).
- [ ] **Productos**: una sola tabla con `tipo` = materia prima · insumo · material · producto terminado. En el menú se ven como 4 módulos separados (Materia Prima, Insumos, Materiales, Productos), como pidió la ingeniera.
- [ ] **Equipos e instrumentos**: una tabla con `tipo` = equipo · instrumento, más mantenimientos y calibraciones con próxima fecha.

**Tablas:** `unidades`, `categorias`, `proveedores`, `productos`, `equipos`, `mantenimientos`.
**Termina cuando:** la ingeniera puede cargar su catálogo real.
**Depende de:** qué son los "Materiales" (pregunta pendiente). No frena la fase: es un valor más de `tipo`.

## Fase 4 — Etapa 1: almacén de materia prima

Aquí nace el corazón del sistema: lotes, movimientos y observaciones.

- [ ] `InventarioService`: la **única** forma de mover stock (entrada, salida por vencimiento más próximo, ajuste), siempre dentro de `DB::transaction`.
- [ ] Entrada: proveedor, producto, cantidad, vencimiento, aceptado o rechazado con motivo, quién recibe. Crea el lote.
- [ ] Salida a producción: lote(s), cantidad, quién entrega y quién recibe.
- [ ] Observaciones con tipo y gravedad, reutilizables en todas las etapas.
- [ ] Kardex: historial de movimientos por producto y por lote.

**Tablas:** `lotes`, `movimientos` (lote, tipo, cantidad, entregó, recibió), `observaciones` (polimórfica: se cuelga de cualquier registro).
**Termina cuando:** el stock de materia prima cuadra con el kardex.

## Fase 5 — Etapa 2: producción

- [ ] Elaboración: producto, lotes de materia prima consumidos (desde lo recibido), equipos usados, responsable.
- [ ] Resultado: cantidad obtenida, rendimiento y merma (los anota el técnico), contramuestra.
- [ ] Se crea el lote de producto con vencimiento, en estado **por liberar**.
- [ ] Liberar o retirar el lote (si la ingeniera aprueba este paso).

**Tablas:** `producciones`, `produccion_consumos` (qué lote de MP y cuánto), `produccion_equipo`.
**Termina cuando:** una producción descuenta materia prima y crea su lote de producto.

## Fase 6 — Etapa 3: almacén de producto terminado

- [ ] Entrada desde producción: lote, cantidad, ubicación, quién entrega y quién recibe.
- [ ] Salida a la tienda La Sallito: solo lotes liberados, el que vence primero sale primero, quién entrega.
- [ ] Estado del lote pasa a **despachado** cuando sale completo.

**Termina cuando:** se puede seguir un queso desde la leche hasta la tienda.

## Fase 7 — Trazabilidad y reclamos

- [ ] Buscador por número de lote: historial hacia atrás (etapa 3 → 2 → 1 → proveedor) y hacia adelante (qué otros lotes usaron la misma materia prima).
- [ ] Reclamos: registro, revisión con el historial, dictamen, lote **retirado**.

**Tablas:** `reclamos`.
**Termina cuando:** el ejemplo del queso con hongos se puede hacer completo en el sistema.

## Fase 8 — Etiquetas y código de barras

- [ ] Número de lote con formato acordado (propuesta: `PT-QF-261210-01`).
- [ ] Etiqueta imprimible con código de barras (JsBarcode o similar).
- [ ] Campos que aceptan el lector: el lector USB escribe como teclado, así que basta con un campo enfocado.

**Termina cuando:** se registra una entrada y una salida escaneando.

## Fase 9 — Inicio con alertas y reportes

- [ ] Inicio: lotes por vencer, stock bajo, lotes por liberar, mantenimientos y calibraciones vencidas, reclamos abiertos.
- [ ] Reportes: stock actual, producción del mes (rendimiento y merma), despachos a la tienda, reclamos, mermas.
- [ ] Exportar a PDF o Excel (si la ingeniera lo pide).

## Fase 10 — Cierre

- [ ] Revisión completa de tests y datos de prueba (`migrate:fresh --seed`).
- [ ] Carga de datos reales de la planta.
- [ ] Manual de usuario corto y capacitación a la ingeniera y al técnico.
- [ ] Decidir dónde corre el sistema: en una PC de la planta o en un hosting.

---

## Avances sugeridos para el profesor

| Avance | Fases | Qué se muestra |
|---|---|---|
| 1 | 0 a 3 | Base de datos aprobada, login, roles y catálogos |
| 2 | 4 a 6 | Las tres etapas funcionando de punta a punta |
| 3 | 7 a 10 | Trazabilidad, reclamos, código de barras, alertas y reportes |

## Pendientes con la ingeniera

1. Qué son los "Materiales" (fases 1 y 3).
2. Si guardan contramuestra (Fase 5).
3. Si aprueba el paso de "liberar el lote" y quién lo hace (Fase 5).
4. Si hay una tercera persona y qué rol tendría (Fase 2).
5. Formato del número de lote (Fase 8).
