# Accesos y recuperación — issue #53

Revisión sobre main ecf1c7c, 22-12-2026. Esta entrega simplifica los flujos existentes; no declara conformidad NIST ni incorpora recuperación pública.

## Implementado en esta rama

- Generador local con Web Crypto, 20 caracteres ASCII, sin persistencia, red, portapapeles automático ni fallback pseudoaleatorio. Solo genera al pulsar el botón; rellena la confirmación sin enviar el formulario.
- Mostrar/ocultar y autocompletado existentes conservados; frases y pegado permitidos. Validación UTF-8 consistente con el contrato PHP de 12–72 bytes, sin recortar ni normalizar contraseñas existentes.
- Reutilizado en alta, restablecimiento por administrador y cambio personal. Limpieza al salir de la ficha y después del éxito.
- Ayuda de recuperación en login, sin consultar si existe un correo: administrador de la propia empresa verifica identidad por canal habitual, restablece en Usuarios y entrega de forma privada. Trabajador cambia después en Mi cuenta. Único administrador deriva a responsable técnico por canal acordado; nunca se muestran claves existentes.

## Seguridad ya existente verificada en código

`backend/public/index.php`: login consulta usuarios activos, verifica `password_hash`, limita intentos con `throttleLogin`, vuelve a bloquear/verificar identidad antes de crear sesión de cuatro horas. Token aleatorio almacenado como hash.

`users_sales.php`: alta/restablecimiento requieren administrador; usuario se busca por empresa y queda bloqueado durante actualización; hash con `password_hash`, invalidación de todas las sesiones al restablecer. `pilot_completion.php`: cambio personal exige contraseña actual, verifica hash y revoca todas las sesiones. No se cambian esos contratos en este PR.

No se identificó un segundo factor en estas rutas. No afirmar que el sistema ofrece MFA. La validación local de formularios no sustituye controles de servidor.

## Evaluación de alternativas y pendientes explícitos

NIST SP 800-63B-4 vigente: https://pages.nist.gov/800-63-4/sp800-63b.html (consultado 22-12-2026): recomienda gestores, pegado y visualización; exige al menos 15 caracteres para contraseña de un solo factor y comprobación contra una lista de contraseñas comunes/comprometidas. El contrato actual de 12 bytes no es equivalente. Se conserva por instrucción de #53 hasta validar una política alternativa, sin debilitarlo ni introducir reglas de composición.

Recuperación/invitación por enlace de un solo uso: no existe actualmente contrato específico de tokens para usuarios. No reutilizar tokens de sesión ni enlaces de cotización. Requiere almacenamiento de token con hash, propósito, destinatario, expiración, consumo atómico, revocación, límites de intentos, respuesta uniforme y entrega privada validada. No está implementada en esta entrega. Tampoco hay lista de contraseñas comprometidas: necesita fuente y actualización documentadas y revisión del impacto en altas/cambios. Mantener #53 abierto hasta decidir y verificar esas alternativas y la política final; esta mejora permite marcha blanca supervisada con recuperación administrativa existente, sujeta a aceptación del responsable.

## Evidencia

`tests/passwordSetup.test.js`: límites UTF-8, espacios sin modificación, generación de 20 caracteres mediante Web Crypto, ausencia de fallback inseguro.

`tests/passwordSetup.browser.mjs`: escritorio/móvil sobre AccountPanel real con API ficticia, generación sin envío, mostrar, confirmación desigual y límite UTF-8 no envían, payload conserva espacios, campos limpiados y callback de cierre de sesión. No acredita comunicación privada, identidad del trabajador ni sesión autenticada real; verificar con administrador y cajero antes de uso operativo.
