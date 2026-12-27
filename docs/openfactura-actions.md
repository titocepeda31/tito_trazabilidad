# OpenFactura sandbox oficial desde GitHub Actions

Workflow: **OpenFactura official sandbox**, `.github/workflows/openfactura-sandbox.yml`.

Ejecuta pruebas contra `https://dev-api.haulmer.com`. No necesita navegador, credenciales de Tito ni acceso a cPanel. No accede a la base de datos de la aplicación, no registra ventas/cobros/stock, no ejecuta migraciones productivas ni activa operaciones múltiples. Usa una base SQLite solo en memoria para que la NC reutilice la factura de laboratorio validada en esa ejecución.

## Perfil público oficial, sin Secrets

`credential_profile=public_demo` selecciona explícitamente la cuenta de desarrollo Haulmer y el receptor Hosty publicados por OpenFactura. La clave compartida fue verificada en la [documentación oficial](https://docsapi-openfactura.haulmer.com/) el 22-12-2026 y coincide con la captura aportada por Alejandro. `scripts/openfactura/public-demo.json` contiene exclusivamente esa clave/datos públicos y un transporte ficticio identificado como prueba; nunca la captura, config.php o datos privados del servidor.

Este perfil no necesita GitHub Secrets. El perfil `private` sigue siendo el predeterminado y falla si faltan sus Secrets; nunca cambia automáticamente a una cuenta pública. Ambos perfiles conservan host fijo de desarrollo, controles de identidad, confirmación manual, diario y recuperación sin reemisión. La clave pública solo autoriza pruebas en el sandbox compartido, no uso productivo ni consultas arbitrarias a documentos de otros usuarios.

Para que el agente ejecute las pruebas con la cuenta pública, los comandos del propietario en #97 son:

| Comando | Resultado |
| --- | --- |
| `/openfactura-sandbox public-connection` | Verificar organización pública sin emitir. |
| `/openfactura-sandbox public-suite` | Emitir la suite autorizada solo en desarrollo. |
| `/openfactura-sandbox public-recover 123` | Recuperar XML/PDF del run123 con perfil público, sin emitir. |

El emisor/receptor provienen de los ejemplos públicos oficiales. Contacto y transporte son datos de ensayo explícitos; no representan al usuario, a Don Roberto, a sus clientes ni un traslado real. Si el proveedor cambia la cuenta pública o rechaza un dato, conservar el resultado del intento y corregir solo el error demostrado; no repetir emisiones inciertas.

## Configuración única del perfil privado

1. Integrar el PR con autorización. GitHub requiere que el workflow manual exista en la rama predeterminada para mostrar **Run workflow**. Este workflow solo admite ejecución real desde `main`.
2. En el repositorio → **Settings → Secrets and variables → Actions → New repository secret**, crear los dos secretos de la tabla. La clave configurada en cPanel no se copia automáticamente a GitHub. No enviarla por chat, inputs del workflow, commits o archivos del repositorio.
3. Revisar y autorizar las identidades ficticias y el transporte del sandbox oficial. No usar clientes ni datos de producción. El emisor debe coincidir con la organización asociada a la clave de desarrollo; el runner lo comprueba antes de emitir.

| Secret | Contenido |
| --- | --- |
| `OPENFACTURA_SANDBOX_API_KEY` | Clave del sandbox oficial de OpenFactura, nunca la clave productiva. |
| `OPENFACTURA_SANDBOX_FIXTURE` | JSON con `test_only: true`, emisor/receptor de desarrollo y transporte ficticio autorizado. |

Plantilla del segundo secreto; sustituir los textos `REEMPLAZAR_...` con los datos autorizados por el proveedor. No es una ficha lista para emitir:

```json
{
  "test_only": true,
  "issuer": {
    "rut": "REEMPLAZAR_RUT_EMISOR_SANDBOX",
    "name": "REEMPLAZAR_RAZON_SOCIAL_DE_PRUEBA",
    "activity": "REEMPLAZAR_GIRO_DE_PRUEBA",
    "activity_code": "REEMPLAZAR_CODIGO_DE_6_DIGITOS",
    "address": "REEMPLAZAR_DIRECCION_FICTICIA",
    "commune": "REEMPLAZAR_COMUNA",
    "branch_code": "REEMPLAZAR_SUCURSAL_SII_DE_PRUEBA"
  },
  "recipient": {
    "rut": "REEMPLAZAR_RUT_RECEPTOR_SANDBOX_DISTINTO",
    "name": "REEMPLAZAR_RECEPTOR_DE_PRUEBA",
    "activity": "REEMPLAZAR_GIRO_DE_PRUEBA",
    "address": "REEMPLAZAR_DESTINO_FICTICIO",
    "commune": "REEMPLAZAR_COMUNA",
    "contact": "CONTACTO DE PRUEBA"
  },
  "transport": {
    "test_only": true,
    "carrier_rut": "REEMPLAZAR_RUT_TRANSPORTISTA_DE_PRUEBA",
    "driver_rut": "REEMPLAZAR_RUT_CONDUCTOR_DE_PRUEBA",
    "driver_name": "CONDUCTOR FICTICIO AUTORIZADO",
    "vehicle_plate": "REEMPLAZAR_PATENTE_FICTICIA"
  }
}
```

`transport` es obligatorio al elegir `suite` o `guide`. La ficha completa se valida antes de emitir; nombres/giros/direcciones no se infieren. Los RUT se validan por el código existente y deben corresponder a identidades de prueba autorizadas. El marcador `test_only` expresa esa autorización, no demuestra por sí solo que una identidad sea ficticia.

## Ejecución

Repositorio → **Actions → OpenFactura official sandbox → Run workflow**, rama `main`.

| Input | Valor inicial / uso |
| --- | --- |
| `credential_profile` | `private` por defecto (Secrets) o `public_demo` explícito (cuenta pública oficial). |
| `mode` | `connection` por defecto: GET organización, cotejo del emisor y cero emisiones. |
| `test_case` | `invoice` por defecto. En `emit`: `suite`, `invoice`, `receipt`, `credit30`, `credit60` o `guide`. |
| `confirmation` | Solo para `emit`, escribir exactamente `EMITIR SOLO SANDBOX`. |
| `source_run_id` | Solo para `recover`, ID de ejecución anterior del mismo workflow. |

Primero ejecutar `connection`. Después de confirmar conexión, usar `emit` con `suite` para comprobar hasta seis documentos de desarrollo, uno por uno:

| Caso | DTE | Verificación |
| --- | --- | --- |
| `invoice` | 33 | Factura afecta de prueba, total $1.190 CLP. |
| `receipt` | 39 | Boleta en efectivo, detalle bruto $1.190 e IVA consistente. |
| `credit30` | 33 | Forma de pago crédito y vencimiento a 30 días corridos. |
| `credit60` | 33 | Forma de pago crédito y vencimiento a 60 días corridos. |
| `guide` | 52 | Datos de transporte ficticio, fecha, unidad y valoración. |
| `credit_note` | 61 | Anulación de la factura 33 creada en esta misma suite; exige antes XML de esa factura cotejado. |

Cada POST requiere respuesta confirmada según el contrato existente (HTTP 2xx, TOKEN y folio válidos). Después recupera XML y PDF por emisor/tipo/folio. Coteja XML con la solicitud original: emisor, receptor, tipo, fecha, importes, detalle, condiciones de pago/referencias y transporte de guía. PDF: tamaño, formato y hash; no cotejo visual ni firma. No certifica aceptación SII ni habilita emisión productiva.

Se reutilizan los constructores/validadores del laboratorio del proyecto; los plazos reutilizan `dteInvoicePayment`. Esta prueba directa no acredita la UI, persistencia MariaDB, permisos/sesiones ni ventas reales del sistema; esas regresiones conservan su QA independiente.

## Resultados y errores

La pestaña **Summary** muestra solo el resultado, casos, tipos, estados y validación de XML/PDF. El artefacto `openfactura-sandbox-journal` conserva durante 7 días:

- `report.json`: estados, folios y tamaños/hashes de archivos.
- `summary.md`: resumen legible.
- `state.json`: solicitud ficticia, huella, ID idempotente, folio conocido y estado del intento, para recuperar sin reemitir.

Nunca guarda API keys, tokens del proveedor, respuestas crudas, XML o PDF en el artefacto. Los archivos se cotejan en memoria. El diario contiene la ficha ficticia autorizada: solo usar datos de prueba aptos para los lectores del repositorio. Se persiste antes de cada POST; `reserved` y `uncertain` jamás significan que el proveedor no emitió.

Una respuesta incierta, timeout, error/429, XML incompatible o recuperación fallida detiene la suite. No hay reintentos automáticos de emisión ni envío de los casos restantes tras un fallo. Solo GET de PDF admite hasta tres lecturas ante 0/404/429/500/502/503/504, con pausas de 3 y 8 segundos; nunca repite POST y conserva el mismo folio. Los detalles externos no se imprimen; el informe usa códigos fijos como `organization_issuer_mismatch`, `file_fetch_failed`, `local_contract_validation_failed` o `uncertain_requires_provider_reconciliation_no_resend`.

### Recuperar sin emitir otra vez

Ejecutar un **nuevo** workflow con `mode=recover` y el ID original en `source_run_id`. Solo descarga el diario de una ejecución completada de este mismo workflow en `main`, en el mismo repositorio; valida procedencia, huellas y emisor/receptor frente a la ficha privada. Hace GET de archivos y cotejo, nunca POST de emisión. Se pueden repetir estas lecturas sin duplicar documentos.

Los intentos `reserved`/`uncertain` sin folio confirmado requieren conciliación en el proveedor; la recuperación se detiene y no inventa un folio ni reemite. Si el archivo tarda en estar disponible, usar `recover`, no otra emisión. No se resuelve una incertidumbre generando una nueva clave idempotente.

**Re-run jobs de una ejecución `emit` queda bloqueado** por el número de intento de GitHub. Un nuevo `emit` confirmado representa una nueva batería intencional, no recuperación. La concurrencia impide dos suites activas a la vez. Si se cancela el job o el runner se pierde, el artefacto podría no llegar a publicarse: no asumir ausencia de emisión; conciliar con el proveedor antes de otra prueba. Conservar el diario si se necesita después de sus 7 días de retención.

## Validación del PR

En `pull_request` solo corre `validate`: PHP, transporte falso local, seis casos, vencimientos, cotejo XML/PDF, diario previo al POST, errores, ausencia de reenvío y recuperación GET-only. No recibe Secrets ni llama al proveedor. Technical checks también ejecuta el test, con SQLite en memoria. Las pruebas de PR no son evidencia de aceptación real de OpenFactura.

Fuentes oficiales consultadas: [API OpenFactura](https://docsapi-openfactura.haulmer.com/), [ejecución manual GitHub](https://docs.github.com/en/actions/how-tos/manage-workflow-runs/manually-run-a-workflow), [Secrets](https://docs.github.com/en/actions/how-tos/write-workflows/choose-what-workflows-do/use-secrets), [artefactos](https://docs.github.com/en/actions/how-tos/manage-workflow-runs/download-workflow-artifacts). El destino y las reglas de respuesta se verifican además contra el código existente, no se agrega soporte para producción.

## Ejecución asistida desde GitHub, sin navegador

El workflow `OpenFactura sandbox command` permite al asistente lanzar la prueba mediante un comentario en el issue de seguimiento #97, usando el conector GitHub. Solo admite comentarios nuevos del propietario del repositorio; valida además autor, asociación OWNER, número de issue, rama main y comando exacto. Ignora otros actores, PR y comentarios de progreso. No recibe la clave de OpenFactura.

| Comentario en #97 | Acción |
| --- | --- |
| `/openfactura-sandbox connection` | Lanza el workflow manual, modo conexión sin emitir. |
| `/openfactura-sandbox emit-suite` | Solicita la suite confirmada solo de sandbox, con la misma validación del runner. |
| `/openfactura-sandbox recover 123` | Recupera archivos del run 123, sin emisión. |

El puente tiene `actions: write` únicamente para solicitar `workflow_dispatch` del workflow fijo `openfactura-sandbox.yml`, siempre en main. No permite elegir otro workflow, rama, host o payload. La ejecución real sigue ocurriendo en el workflow de sandbox existente con Secrets privados. Los comentarios con comando de emisión solo deben publicarse como parte de una prueba autorizada; un comentario nuevo representa una nueva ejecución intencional. No usar `emit-suite` para recuperar una emisión incierta.


## Continuar una suite interrumpida sin duplicar documentos

Se comprobó en el sandbox real que una factura y su XML podían estar confirmados mientras el PDF aún no se recuperaba; un GET posterior del mismo folio obtuvo el PDF. La continuación resuelve esa interrupción del harness sin cambiar las reglas productivas.

`mode=continue`, `test_case=suite`, `source_run_id=<run previo>` y `confirmation=EMITIR SOLO SANDBOX` importan el diario completo. Exige que las operaciones existentes sean un prefijo exacto de la suite y que todas tengan folio confirmado. Recupera/coteja primero XML/PDF de los documentos existentes; solo después emite los casos pendientes. La NC conserva la factura original. Si ya existen los seis casos, no emite nada. Un estado incierto/reservado, hash incorrecto, fuente inválida o archivos aún incompatibles bloquea toda emisión adicional.

Comando asistido del propietario: `/openfactura-sandbox public-continue 123`. Este comando confirma solo los casos pendientes del run123, no vuelve a emitir los anteriores. También se bloquea Re-run jobs de una continuación. Las lecturas PDF tienen reintentos acotados por tratarse de una recuperación sin efectos de emisión; los POST siguen siendo de un único intento.

## Boleta: defecto de esquema comprobado y ensayo pendiente

El sandbox devolvió HTTP400/OF-08 al intentar la boleta del run51103274675. El diario conserva ese resultado como incierto y no se ha reemitido. Una repetición diagnóstica solicitada después fue bloqueada por revisión automática debido al riesgo de duplicación; no se obtuvo respuesta diagnóstica ni se levanta el bloqueo por este cambio.

Revisión offline con el ZIP enlazado por el [SII](https://www.sii.cl/servicios_online/3532-formato_xml-3811.html), [schema_envio_bol.zip](https://www.sii.cl/factura_electronica/factura_mercado/schema_envio_bol.zip): `EnvioBOLETA_v11.xsd`, nodo `Totales`, admite MntNeto/MntExe/IVA/MntTotal y campos complementarios; no admite TasaIVA. El constructor del laboratorio heredaba ese campo desde la factura33. Se elimina en boletas39/41 y el preflight lo rechaza expresamente. Los constructores comerciales de boleta ya omiten TasaIVA y no se cambian. Esta evidencia demuestra una deficiencia real; no demuestra que fuera el único campo del rechazo remoto, cuyo detalle no fue conservado.

El ensayo corregido de boleta queda pendiente de conciliación/autorización específica; no se presenta como validado externamente. Para completar trabajo independiente está disponible `/openfactura-sandbox public-independent 123`: únicamente crédito30,crédito60,guía52 y NC61, reutilizando la factura confirmada del diario123. Ese modo excluye completamente la boleta y no puede importar un prefijo con una boleta incierta. No reenvía ni modifica el intento bloqueado. Se conserva un solo POST por nuevo documento y todos los controles de identidad/archivo.

La solicitud corregida de una sola boleta queda preparada como `/openfactura-sandbox public-receipt` (un caso receipt, sin nueva factura ni suite). El agente NO la ejecutará sin autorización específica posterior al bloqueo de revisión automática. Su disponibilidad en código no concilia ni autoriza por sí sola el intento incierto anterior.

### Guía: defecto comprobado de ubicación de fechas

La ejecución real `51107651894` confirmó crédito 60 (folio 212071, XML/PDF),
pero guía 52 devolvió HTTP 400 / OF-08 sin folio confirmado. No se reintenta.
El esquema oficial SII `schema_dte.zip` (DTE_v10.xsd, consultado 22/12/2026,
SHA256 `59429e27879824e9eecb0942cee733f7cf93cb61f8b80d5f5a34bcd22b6c5bee`)
ubica `FchSalida`, `HraSalida` y `FchLlegada` en `Encabezado/Transporte`,
después de Aduana, y no en IdDoc. Se corrigen generadores comercial/laboratorio
y conciliación. La regresión cubre ubicación, fecha alterada, ausencia, duplicado,
campos opcionales y emisión comercial aún deshabilitada. No reescribir diarios
históricos ni afirmar que este fue el único motivo remoto. Nueva prueba de guía
pendiente de conciliación/autorización; NC sin ejecutar por detención de la suite.
