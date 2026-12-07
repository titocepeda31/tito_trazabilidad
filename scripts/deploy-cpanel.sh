#!/usr/bin/env bash
set -Eeuo pipefail
umask 077

REPO="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd -P)"
HOME_DIR="$(cd -- "$HOME" && pwd -P)"
APP="$HOME_DIR/tito-trazabilidad-privado/api"
WEB="$HOME_DIR/public_html/tito-trazabilidad-api"
OLD="$HOME_DIR/tito-pos-privado/api"
PHPBIN="/opt/cpanel/ea-php83/root/usr/bin/php"
DB_NAME="$(id -un)_ttrazabilidad"
fail(){ echo "BLOQUEADO: $*" >&2; if [[ -n "${REPORT:-}" && -f "$REPORT" ]]; then printf '%s\n' "BLOQUEADO: $*" >> "$REPORT"; fi; exit 1; }

[[ "$REPO" == "$HOME_DIR/repositories/tito_trazabilidad" ]] || fail "ruta del repositorio inesperada"
[[ -x "$PHPBIN" ]] || fail "PHP 8.3 CLI no disponible"
[[ "$("$PHPBIN" -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')" == "8.3" ]] || fail "versión PHP CLI incorrecta"
[[ -d "$HOME_DIR/public_html" ]] || fail "public_html no encontrado"
for d in "$HOME_DIR/tito-trazabilidad-privado" "$APP" "$APP/private" "$APP/public" "$APP/migrations" "$APP/vendor" "$APP/runtime" "$APP/backups" "$WEB"; do
  [[ ! -L "$d" ]] || fail "enlace simbólico no permitido: $d"
done
mkdir -p "$APP/private" "$APP/public" "$APP/migrations" "$APP/runtime" "$APP/backups"
chmod 700 "$HOME_DIR/tito-trazabilidad-privado" "$APP" "$APP/private" "$APP/runtime" "$APP/backups"
LOCK="$APP/runtime/deploy.lock"
mkdir "$LOCK" 2>/dev/null || fail "otro despliegue en curso o bloqueo anterior"
# Informe privado de cada ejecución. No contiene configuración ni credenciales.
REPORT="$(mktemp "$APP/runtime/deploy-report-XXXXXXXX")"
STAGE="inicio"
VERIFIED=0
log(){ printf '%s\n' "$*" | tee -a "$REPORT"; }
finish(){
  local rc=$?
  trap - EXIT
  if [[ "$rc" -eq 0 ]]; then
    log "RESULTADO: OK | archivos verificados: $VERIFIED"
  else
    log "RESULTADO: ERROR | etapa: $STAGE | código: $rc"
  fi
  mv -fT -- "$REPORT" "$APP/runtime/deploy-last.txt" || rc=1
  rmdir "$LOCK" 2>/dev/null || true
  exit "$rc"
}
trap finish EXIT
STAGE="verificación del repositorio"
COMMIT="$(git -C "$REPO" rev-parse HEAD)"
log "Inicio UTC: $(date -u +%Y-%m-%dT%H:%M:%SZ)"
log "Commit: $COMMIT"
git -C "$REPO" diff --quiet HEAD -- backend deploy/public scripts/deploy-cpanel.sh .cpanel.yml || fail "archivos versionados del repositorio distintos de HEAD"
verify_file(){
  local source="$1" target="$2" name="$3" a b
  a="$(sha256sum -- "$source")"; a="${a%% *}"
  b="$(sha256sum -- "$target")"; b="${b%% *}"
  [[ "$a" == "$b" ]] || fail "SHA-256 no coincide: $name"
  VERIFIED=$((VERIFIED+1))
  log "VERIFICADO: $name | SHA-256: $a"
}
STAGE="dependencias"

# Solo lectura del proyecto original: copiar dependencias si coinciden.
if [[ ! -f "$APP/vendor/autoload.php" ]]; then
  [[ -f "$OLD/vendor/autoload.php" && -f "$OLD/composer.lock" ]] || fail "vendor o composer.lock de Tito POS ausentes; instalar dependencias por separado"
  cmp -s "$OLD/composer.lock" "$REPO/backend/composer.lock" || fail "composer.lock original no coincide; instalar dependencias por separado"
  cp -a "$OLD/vendor" "$APP/"
  install -m 600 "$REPO/backend/composer.lock" "$APP/composer.lock"
  install -m 600 "$REPO/backend/composer.json" "$APP/composer.json"
else
  [[ -f "$APP/composer.lock" ]] && cmp -s "$APP/composer.lock" "$REPO/backend/composer.lock" || fail "dependencias cambiaron; revisar Composer antes de publicar"
fi

STAGE="validación de PHP"
# Validar PHP antes de publicar y no ejecutar migraciones.
for file in "$REPO"/backend/private/*.php "$REPO"/backend/migrations/*.php "$REPO/backend/public/index.php" "$REPO/deploy/public/index.php"; do
  "$PHPBIN" -l "$file" >/dev/null || fail "PHP inválido: $file"
done

STAGE="validación de configuración"
# Inicializar configuración solo si no existe. No se imprime ni versiona.
[[ ! -L "$APP/private/config.php" ]] || fail "config.php es enlace simbólico"
if [[ ! -f "$APP/private/config.php" ]]; then
  [[ -f "$OLD/private/config.php" ]] || fail "config.php original no encontrado; crear config.php nuevo manualmente"
  "$PHPBIN" "$REPO/deploy/init-config.php" "$OLD/private/config.php" "$APP/private/config.php" "$DB_NAME"
fi
chmod 600 "$APP/private/config.php"
"$PHPBIN" "$REPO/deploy/check-config.php" "$APP/private/config.php" "$DB_NAME"
"$PHPBIN" -r 'require $argv[1]; if (!class_exists("Slim\\Factory\\AppFactory")) exit(1);' "$APP/vendor/autoload.php" || fail "Slim no disponible"

STAGE="respaldo"
# Respaldo únicamente del proyecto nuevo. Excluye credenciales y vendor.
BACKUP="$(mktemp -d "$APP/backups/deploy-XXXXXXXX")"
for d in private migrations public; do
  mkdir -p "$BACKUP/$d"
  for file in "$REPO"/backend/"$d"/*.php; do
    name="$(basename "$file")"
    if [[ -f "$APP/$d/$name" ]]; then cp -p "$APP/$d/$name" "$BACKUP/$d/$name"; fi
  done
done
for f in composer.json composer.lock; do
  if [[ -f "$APP/$f" ]]; then cp -p "$APP/$f" "$BACKUP/$f"; fi
done
STAGE="publicación de API"
for d in private migrations public; do
  for file in "$REPO"/backend/"$d"/*.php; do
    name="$(basename "$file")"
    [[ "$name" != "config.php" && "$name" != *_local.php ]] || fail "archivo de configuración local no permitido"
    [[ ! -L "$APP/$d/$name" ]] || fail "destino es enlace simbólico"
    install -m 600 "$file" "$APP/$d/$name.new"
    mv -f "$APP/$d/$name.new" "$APP/$d/$name"
    verify_file "$file" "$APP/$d/$name" "backend/$d/$name"
  done
done
install -m 600 "$REPO/backend/composer.json" "$APP/composer.json"
install -m 600 "$REPO/backend/composer.lock" "$APP/composer.lock"

verify_file "$REPO/backend/composer.json" "$APP/composer.json" "composer.json"
verify_file "$REPO/backend/composer.lock" "$APP/composer.lock" "composer.lock"

STAGE="publicación del punto de entrada"
# Solo el punto de entrada queda dentro de public_html.
mkdir -p "$WEB"
chmod 755 "$WEB"
for f in index.php .htaccess; do
  [[ ! -L "$WEB/$f" ]] || fail "destino público es enlace simbólico"
  if [[ -f "$WEB/$f" ]]; then cp -p "$WEB/$f" "$BACKUP/$f"; fi
  install -m 644 "$REPO/deploy/public/$f" "$WEB/$f.new"
  mv -f "$WEB/$f.new" "$WEB/$f"
  verify_file "$REPO/deploy/public/$f" "$WEB/$f" "public_html/$f"
done
STAGE="verificación final"
log "OK: API Tito Trazabilidad desplegada. Base verificada: $DB_NAME. Sin migraciones ni modificaciones en Tito POS."
log "Informe privado: runtime/deploy-last.txt"
echo "CORS: https://titotrazabilidad.vercel.app autorizado por la aplicación."
echo "Siguiente: comprobar /tito-trazabilidad-api/health y el acceso desde Vercel."
