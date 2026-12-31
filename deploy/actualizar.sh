#!/usr/bin/env bash
#
# Deploy de Cotizá en el hosting (sin sudo). Se sube a ~/cotiza/actualizar.sh.
# Guía de comandos: deploy/LEEME.md
#
#   actualizar.sh --primera-vez [paquete]      crea la estructura y el .env
#   actualizar.sh --publicar [--confirmo]      apunta la carpeta del subdominio a la app
#   actualizar.sh --ensayo <paquete>           revisa todo sin cambiar nada
#   actualizar.sh <paquete> [--log archivo]    actualiza; si algo falla, vuelve atrás
#
# Con --carpeta <ruta> se indica a mano la carpeta del subdominio.

set -uo pipefail

# Las variables COTIZA_* solo sirven para probar el script fuera del servidor.
BASE="${COTIZA_BASE:-$HOME/cotiza}"
PHP="${COTIZA_PHP:-/opt/alt/php84/usr/bin/php}"
PHP_MINIMO="${COTIZA_PHP_MINIMO:-80300}"
PERMITIR_HTTP="${COTIZA_PERMITIR_HTTP:-}"

COMPARTIDO="$BASE/shared"
ARCHIVO_ENV="$COMPARTIDO/.env"
CONFIGURACION="$COMPARTIDO/deploy.conf"
ACTUAL="$BASE/current"
EXTENSIONES="pdo_mysql mbstring dom gd bcmath zip fileinfo xml xmlreader xmlwriter simplexml zlib openssl tokenizer ctype"
RELEASES_A_CONSERVAR=3
BACKUPS_A_CONSERVAR=5

MODO=deploy
PAQUETE=""
LOG=""
CARPETA=""
CONFIRMO=""

while [ $# -gt 0 ]; do
    case "$1" in
        --primera-vez) MODO=primera ;;
        --publicar) MODO=publicar ;;
        --ensayo) MODO=ensayo ;;
        --confirmo) CONFIRMO=si ;;
        --log) LOG="${2:-}"; shift ;;
        --carpeta) CARPETA="${2:-}"; shift ;;
        -*) echo "Opción desconocida: $1"; exit 2 ;;
        *) PAQUETE="$1" ;;
    esac
    shift
done

# --- Mensajes ---------------------------------------------------------------

decir() { printf '%s %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$*"; }
# Antepone la fecha a la salida de un comando.
fechar() { while IFS= read -r linea || [ -n "$linea" ]; do decir "    $linea"; done; }
# Corre un comando con su salida fechada; devuelve su código.
correr() { "$@" </dev/null 2>&1 | fechar; }
fallar() { decir "ERROR: $*"; exit 1; }

PROBLEMAS=0
problema() { PROBLEMAS=$((PROBLEMAS + 1)); decir "PROBLEMA: $*"; }
aviso() { decir "AVISO: $*"; }
bien() { decir "ok: $*"; }

# --- Ayudante en PHP (lee el .env sin depender de vendor/) ------------------

TMP=""
preparar_tmp() {
    mkdir -p "$BASE/tmp" || fallar "no pude crear $BASE/tmp"
    TMP="$(mktemp -d "$BASE/tmp/trabajo.XXXXXX")" || fallar "no pude crear una carpeta temporal"

    cat > "$TMP/ayuda.php" <<'PHP'
<?php
function leerEnv(string $archivo): array {
    $env = [];
    foreach (file($archivo, FILE_IGNORE_NEW_LINES) ?: [] as $linea) {
        if (! preg_match('/^\s*([A-Z0-9_]+)\s*=\s*(.*?)\s*$/', $linea, $m)) continue;
        $valor = $m[2];
        if (preg_match("/^'(.*)'/", $valor, $q)) $valor = $q[1];
        elseif (preg_match('/^"((?:\\\\.|[^"\\\\])*)"/', $valor, $q)) $valor = stripcslashes($q[1]);
        else $valor = preg_replace('/\s+#.*$/', '', $valor);
        $env[$m[1]] = $valor;
    }
    return $env;
}
function base(array $env): PDO {
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $env['DB_HOST'] ?? 'localhost', $env['DB_PORT'] ?? '3306', $env['DB_DATABASE'] ?? '');
    return new PDO($dsn, $env['DB_USERNAME'] ?? '', $env['DB_PASSWORD'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 15]);
}
[, $que, $archivo] = $argv;
$env = leerEnv($archivo);
try {
    switch ($que) {
        case 'env':
            echo $env[$argv[3]] ?? '';
            break;
        case 'base':
            echo base($env)->query('SELECT DATABASE()')->fetchColumn();
            break;
        case 'usuarios':
            echo base($env)->query('SELECT COUNT(*) FROM users')->fetchColumn();
            break;
        case 'hay-migrations':
            echo base($env)->query("SHOW TABLES LIKE 'migrations'")->fetchColumn() === false ? 'no' : 'si';
            break;
        case 'pendientes':
            $db = base($env);
            $hechas = $db->query("SHOW TABLES LIKE 'migrations'")->fetchColumn() === false
                ? [] : $db->query('SELECT migration FROM migrations')->fetchAll(PDO::FETCH_COLUMN);
            foreach (glob($argv[3].'/*.php') as $m) {
                if (! in_array(basename($m, '.php'), $hechas, true)) echo basename($m, '.php'), "\n";
            }
            break;
        case 'opciones-mysql':
            $v = fn ($k, $d = '') => '"'.addcslashes($env[$k] ?? $d, "\\\"").'"';
            umask(0077);
            file_put_contents($argv[3], "[client]\nhost=".$v('DB_HOST', 'localhost')."\nport=".($env['DB_PORT'] ?? '3306')
                ."\nuser=".$v('DB_USERNAME')."\npassword=".$v('DB_PASSWORD')."\ndefault-character-set=utf8mb4\n");
            break;
    }
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage()."\n");
    exit(1);
}
PHP

    # "php" en el PATH es siempre el de esta versión (lo usa Composer).
    mkdir -p "$TMP/bin"
    printf '#!/bin/sh\nexec "%s" "$@"\n' "$PHP" > "$TMP/bin/php"
    chmod +x "$TMP/bin/php"
    export PATH="$TMP/bin:$PATH"
}

ayuda() { "$PHP" "$TMP/ayuda.php" "$@"; }
del_env() { ayuda env "$ARCHIVO_ENV" "$1"; }

composer_() {
    export COMPOSER_NO_INTERACTION=1
    local ruta="${COTIZA_COMPOSER:-$(command -v composer2 || command -v composer)}"
    [ -n "$ruta" ] || { echo "No encontré composer."; return 127; }
    if head -c 200 "$ruta" | grep -qE '<\?php|env php'; then "$PHP" "$ruta" --no-ansi "$@"; else "$ruta" --no-ansi "$@"; fi
}

# Los scripts de composer.json necesitan proc_open, que el hosting tiene
# desactivado: Composer corre con --no-scripts y lo que hacían se corre directo.
# De post-autoload-dump solo hace falta package:discover (el otro paso, de
# Laravel, borra cachés que en una versión nueva no existen).
instalar_dependencias() { # carpeta, [opciones de composer...]
    local carpeta="$1"
    shift
    (cd "$carpeta" && correr composer_ install --no-dev --optimize-autoloader --no-scripts --no-interaction --no-progress --prefer-dist "$@") \
        && (cd "$carpeta" && correr "$PHP" artisan package:discover --no-ansi --no-interaction)
}

# --- .env, dirección del sitio y carpeta del subdominio ---------------------

revisar_env() {
    local falta=""
    [ -f "$ARCHIVO_ENV" ] || { echo "no existe $ARCHIVO_ENV (corré --primera-vez)"; return 1; }
    [ "$(del_env APP_ENV)" = production ] || falta="$falta APP_ENV=production;"
    [ "$(del_env APP_DEBUG)" = false ] || falta="$falta APP_DEBUG=false;"
    case "$(del_env APP_URL)" in
        https://*) ;;
        http://*) [ -n "$PERMITIR_HTTP" ] || falta="$falta APP_URL con https://;" ;;
        *) falta="$falta APP_URL con https://;" ;;
    esac
    [ -n "$(del_env APP_KEY)" ] || falta="$falta APP_KEY;"
    for clave in DB_DATABASE DB_USERNAME DB_PASSWORD; do
        [ -n "$(del_env $clave)" ] || falta="$falta $clave;"
    done
    case "$(del_env MAIL_MAILER)" in log | "") ;; *) false ;; esac || aviso "MAIL_MAILER no es log: revisá que el correo esté configurado." >&2
    [ -z "$falta" ] || { echo "falta completar en $ARCHIVO_ENV:$falta"; return 1; }
}

direccion() { local u; u="$(del_env APP_URL)"; echo "${u%/}"; }

leer_configuracion() {
    [ -f "$CONFIGURACION" ] || return 1
    CARPETA_PUBLICA="$(sed -n 's/^CARPETA_PUBLICA=//p' "$CONFIGURACION")"
    METODO="$(sed -n 's/^METODO=//p' "$CONFIGURACION")"
    [ -n "$CARPETA_PUBLICA" ] && [ -n "$METODO" ]
}

# Deja en CARPETA la carpeta del subdominio, o explica qué hacer.
detectar_carpeta() {
    [ -n "$CARPETA" ] && return 0

    local host sub dominio candidata
    local -a encontradas=()
    host="$(direccion)"; host="${host#*://}"; host="${host%%[/:]*}"
    sub="${host%%.*}"; dominio="${host#*.}"

    for candidata in "$HOME/domains/$dominio/public_html/$sub" "$HOME/domains/$host/public_html"; do
        [ -e "$candidata" ] && encontradas+=("$candidata")
    done
    if [ ${#encontradas[@]} -eq 0 ]; then
        for candidata in "$HOME"/domains/*/public_html/cotiza "$HOME"/domains/cotiza.*/public_html; do
            [ -e "$candidata" ] && encontradas+=("$candidata")
        done
    fi

    if [ ${#encontradas[@]} -ne 1 ]; then
        decir "No pude decidir cuál es la carpeta del subdominio (encontré ${#encontradas[@]}: ${encontradas[*]:-ninguna})."
        decir "Carpetas que hay:"
        ls -d "$HOME"/domains/* "$HOME"/domains/*/public_html/* 2>/dev/null | fechar
        decir "Indicala con --carpeta <ruta>."
        return 1
    fi
    CARPETA="${encontradas[0]}"
}

# --- Consultas al sitio por la web ------------------------------------------

pedir() { curl -sS --max-time 30 "$@"; }

# Pide al servidor WEB que diga qué versión ve y cómo está su PHP. Deja un
# archivo temporal de nombre imposible de adivinar y lo borra enseguida.
sonda_web() {
    local nombre archivo salida
    nombre="_sonda-$("$PHP" -r 'echo bin2hex(random_bytes(16));').php"
    archivo="$ACTUAL/public/$nombre"

    cat > "$archivo" <<PHP
<?php
header('Cache-Control: no-store');
if (function_exists('opcache_reset')) @opcache_reset();
clearstatcache(true);
@ini_set('memory_limit', '512M');
echo "release=", basename(dirname(__DIR__)), "\n";
echo "php=", PHP_VERSION_ID, "\n";
echo "memory=", ini_get('memory_limit'), "\n";
echo "upload=", ini_get('upload_max_filesize'), "\n";
echo "post=", ini_get('post_max_size'), "\n";
echo "compartido=", is_readable('$ARCHIVO_ENV') ? 'si' : 'no', "\n";
echo "faltan=", implode(' ', array_filter(explode(' ', '$EXTENSIONES'), fn (\$e) => ! extension_loaded(\$e))), "\n";
PHP
    salida="$(pedir -f "$(direccion)/$nombre" 2>/dev/null)"
    rm -f "$archivo"
    printf '%s\n' "$salida"
    case "$salida" in release=*) return 0 ;; *) return 1 ;; esac
}

dato() { printf '%s\n' "$1" | sed -n "s/^$2=//p"; }

en_megas() {
    local v="${1^^}"
    case "$v" in
        -1) echo 1000000 ;;
        *G) echo $((${v%G} * 1024)) ;;
        *M) echo "${v%M}" ;;
        *K) echo $((${v%K} / 1024)) ;;
        *) echo $((${v:-0} / 1048576)) ;;
    esac
}

# Problemas y avisos del PHP que usa la web (puede no ser el de la consola).
revisar_php_web() {
    local s="$1" v
    v="$(dato "$s" php)"
    [ "${v:-0}" -ge "$PHP_MINIMO" ] || problema "la web usa PHP $v: elegí PHP 8.4 para el subdominio en hPanel."
    [ -z "$(dato "$s" faltan)" ] || problema "a la web le faltan extensiones de PHP: $(dato "$s" faltan)"
    [ "$(dato "$s" compartido)" = si ] || problema "la web no puede leer $ARCHIVO_ENV (¿open_basedir?)."
    v="$(dato "$s" memory)"
    [ "$(en_megas "$v")" -ge 512 ] || aviso "memory_limit máximo $v: PDF y Excel piden 512M. Alcanza con 256M (pico medido: 128 MB)."
    for clave in upload post; do
        v="$(dato "$s" $clave)"
        [ "$(en_megas "$v")" -ge 10 ] || problema "la web acepta subidas de $v ($clave): subilo a 10M o más en hPanel."
    done
}

# --- Primera vez ------------------------------------------------------------

paquete_mas_nuevo() { ls -t "$BASE"/paquetes/cotiza-*.tar.gz 2>/dev/null | head -n 1; }

resolver_paquete() {
    [ -n "$PAQUETE" ] || return 1
    [ -f "$PAQUETE" ] || PAQUETE="$BASE/paquetes/$PAQUETE"
    [ -f "$PAQUETE" ]
}

poner() { # clave valor archivo
    if grep -q "^$1=" "$3"; then sed -i "s|^$1=.*|$1=$2|" "$3"; else printf '%s=%s\n' "$1" "$2" >> "$3"; fi
}

crear_estructura() {
    local carpeta
    for carpeta in releases backups paquetes shared/well-known shared/storage/app/private shared/storage/app/public \
        shared/storage/framework/cache/data shared/storage/framework/sessions shared/storage/framework/views \
        shared/storage/logs shared/storage/fonts; do
        mkdir -p "$BASE/$carpeta" || fallar "no pude crear $BASE/$carpeta"
    done
    chmod 700 "$COMPARTIDO" "$BASE/backups"
}

primera_vez() {
    crear_estructura
    bien "estructura creada en $BASE"

    if [ ! -f "$ARCHIVO_ENV" ]; then
        [ -n "$PAQUETE" ] || PAQUETE="$(paquete_mas_nuevo)"
        resolver_paquete || fallar "subí primero un paquete a $BASE/paquetes/ (de ahí sale .env.example)."
        # Se arma aparte: si algo falla no queda un .env a medias.
        local final="$ARCHIVO_ENV"
        ARCHIVO_ENV="$TMP/env.nuevo"
        tar -xzOf "$PAQUETE" .env.example > "$ARCHIVO_ENV" && [ -s "$ARCHIVO_ENV" ] || fallar "no pude sacar .env.example del paquete."

        # Lo que en producción es siempre igual ya queda puesto.
        local par
        for par in APP_ENV=production APP_DEBUG=false APP_URL= LOG_STACK=daily LOG_LEVEL=warning \
            DB_HOST=localhost DB_DATABASE=u309866061_cotiza DB_USERNAME=u309866061_cotiza DB_PASSWORD= \
            SESSION_SECURE_COOKIE=true QUEUE_CONNECTION=sync MAIL_MAILER=log COTIZA_CORREO_ACTIVO=false; do
            poner "${par%%=*}" "${par#*=}" "$ARCHIVO_ENV"
        done
        poner APP_KEY "base64:$("$PHP" -r 'echo base64_encode(random_bytes(32));')" "$ARCHIVO_ENV"
        cp "$ARCHIVO_ENV" "$final" && chmod 600 "$final" || fallar "no pude crear $final"
        ARCHIVO_ENV="$final"

        decir "Creé $ARCHIVO_ENV (con APP_KEY)."
        decir "FALTA QUE LO COMPLETES: APP_URL (https://...), DB_PASSWORD, SUPERADMIN_NAME, SUPERADMIN_EMAIL y SUPERADMIN_PASSWORD."
        decir "Después volvé a correr --primera-vez."
        exit 1
    fi

    if [ -z "$(del_env APP_KEY)" ]; then
        poner APP_KEY "base64:$("$PHP" -r 'echo base64_encode(random_bytes(32));')" "$ARCHIVO_ENV"
        bien "generé APP_KEY"
    fi

    local motivo
    motivo="$(revisar_env)" || fallar "$motivo"
    bien ".env completo"

    # Versión provisoria para poder probar la carpeta antes del primer deploy.
    if [ ! -e "$ACTUAL" ]; then
        local inicial="$BASE/releases/00000000-000000-inicial"
        mkdir -p "$inicial/public"
        printf '<!doctype html><meta charset="utf-8"><title>Cotizá</title><p>Cotizá se está instalando.</p>\n' > "$inicial/public/index.html"
        ln -s "$inicial" "$ACTUAL" || fallar "no pude crear el enlace $ACTUAL"
        bien "current apunta a una página provisoria"
    fi

    detectar_carpeta || exit 1
    decir "Carpeta del subdominio: $CARPETA"
    if [ -L "$CARPETA" ]; then
        decir "Ya es un enlace a: $(readlink "$CARPETA")"
    elif [ -d "$CARPETA" ]; then
        decir "Hoy tiene esto:"
        ls -A "$CARPETA" | fechar
    else
        decir "Todavía no existe."
    fi
    decir "Con --publicar --confirmo se MUEVE (no se borra) a $BASE/backups/ y en su lugar queda un enlace a $ACTUAL/public."
    decir "No toqué la carpeta."
}

# --- Publicar la carpeta del subdominio -------------------------------------

probar_carpeta() {
    local s intento
    for intento in 1 2 3; do
        if s="$(sonda_web)"; then SONDA="$s"; return 0; fi
        sleep "${COTIZA_ESPERA:-5}"
    done
    return 1
}

publicar() {
    local motivo original=""
    motivo="$(revisar_env)" || fallar "$motivo"
    [ -d "$ACTUAL/public" ] || fallar "no existe $ACTUAL: corré --primera-vez."
    detectar_carpeta || exit 1
    case "$CARPETA" in "$HOME"/*) ;; *) fallar "la carpeta tiene que estar dentro de tu home." ;; esac

    if [ -z "$CONFIRMO" ]; then
        decir "Voy a mover $CARPETA a $BASE/backups/ y poner en su lugar un enlace a $ACTUAL/public."
        decir "Si es correcto, repetí con --publicar --confirmo. No cambié nada."
        return 0
    fi

    if [ -e "$CARPETA" ] || [ -L "$CARPETA" ]; then
        original="$BASE/backups/carpeta-publica-$(date '+%Y%m%d-%H%M%S')"
        [ -d "$CARPETA/.well-known" ] && cp -R "$CARPETA/.well-known/." "$COMPARTIDO/well-known/"
        mv "$CARPETA" "$original" || fallar "no pude mover $CARPETA"
        decir "La carpeta anterior quedó guardada en $original"
    fi
    [ -e "$ACTUAL/public/.well-known" ] || ln -s "$COMPARTIDO/well-known" "$ACTUAL/public/.well-known"

    local metodo=""
    if ln -s "$ACTUAL/public" "$CARPETA" && probar_carpeta; then
        metodo=enlace
    else
        decir "El enlace simbólico no funciona acá; pruebo con .htaccess."
        [ -L "$CARPETA" ] && rm -f "$CARPETA"
        mkdir -p "$CARPETA" && ln -s "$ACTUAL/public" "$CARPETA/_app" && cat > "$CARPETA/.htaccess" <<'HTACCESS'
# Cotizá: la app vive fuera de esta carpeta; todo pasa por el enlace _app.
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteRule ^_app/ - [L]
    RewriteRule ^(.*)$ _app/$1 [L]
</IfModule>
HTACCESS
        probar_carpeta && metodo=htaccess
    fi

    if [ -z "$metodo" ]; then
        [ -L "$CARPETA" ] && rm -f "$CARPETA"
        [ -d "$CARPETA" ] && { rm -f "$CARPETA/_app" "$CARPETA/.htaccess"; rmdir "$CARPETA"; }
        [ -n "$original" ] && mv "$original" "$CARPETA"
        fallar "ninguna de las dos formas respondió en $(direccion). Dejé la carpeta como estaba. Revisá el SSL y la versión de PHP del subdominio."
    fi

    printf 'CARPETA_PUBLICA=%s\nMETODO=%s\n' "$CARPETA" "$metodo" > "$CONFIGURACION"
    revisar_php_web "$SONDA"
    decir "FUNCIONA CON: $([ $metodo = enlace ] && echo 'enlace simbólico' || echo '.htaccess')"
    [ "$PROBLEMAS" -eq 0 ] || exit 1
}

# --- Revisiones comunes del paquete -----------------------------------------

# Descomprime en $1 y revisa que esté todo.
descomprimir() {
    local destino="$1" falta=""
    if [ -f "$PAQUETE.sha256" ]; then
        [ "$(sha256sum "$PAQUETE" | cut -d' ' -f1)" = "$(cut -d' ' -f1 "$PAQUETE.sha256")" ] || { echo "el paquete llegó incompleto o dañado (no coincide el sha256): subilo de nuevo."; return 1; }
    fi
    mkdir -p "$destino" && tar -xzf "$PAQUETE" -C "$destino" || { echo "no pude descomprimir el paquete."; return 1; }
    for archivo in artisan composer.json composer.lock .env.example public/index.php public/.htaccess public/sw.js \
        public/offline.html public/manifest.webmanifest public/iconos/icono-192.png public/build/manifest.json resources/pdf/paleta.json; do
        [ -s "$destino/$archivo" ] || falta="$falta $archivo"
    done
    [ -z "$falta" ] || { echo "al paquete le faltan:$falta"; return 1; }
    falta="$("$PHP" -r '
        $b = $argv[1];
        foreach (json_decode(file_get_contents("$b/manifest.json"), true) as $e) {
            foreach ([$e["file"], ...($e["css"] ?? [])] as $f) if (! is_file("$b/$f")) echo " $f";
        }' "$destino/public/build")"
    [ -z "$falta" ] || { echo "al paquete le faltan assets:$falta"; return 1; }
}

# --- Ensayo -----------------------------------------------------------------

ensayo() {
    local motivo v nueva="$TMP/release" hay_env=""
    decir "ENSAYO: no se cambia nada."

    v="$("$PHP" -r 'echo PHP_VERSION_ID;' 2>/dev/null)"
    if [ "${v:-0}" -ge "$PHP_MINIMO" ]; then bien "PHP $("$PHP" -r 'echo PHP_VERSION;')"; else problema "hace falta PHP 8.3 o más en $PHP."; fi
    v="$("$PHP" -r 'echo implode(" ", array_filter(array_slice($argv, 1), fn ($e) => ! extension_loaded($e)));' $EXTENSIONES)"
    if [ -z "$v" ]; then bien "extensiones de PHP"; else problema "faltan extensiones de PHP: $v"; fi
    v="$("$PHP" -r 'echo implode(" ", array_filter(["proc_open", "exec", "shell_exec", "symlink"], fn ($f) => ! function_exists($f)));')"
    if [ -z "$v" ]; then bien "PHP puede lanzar procesos"; else aviso "desactivadas en PHP: $v. El deploy no las necesita; schedule:run (cron) y el correo por sendmail sí usan proc_open."; fi
    for v in curl tar sha256sum gzip; do command -v $v >/dev/null || problema "falta el comando $v"; done
    command -v mysqldump >/dev/null || command -v mariadb-dump >/dev/null || problema "falta mysqldump"
    command -v mysql >/dev/null || command -v mariadb >/dev/null || problema "falta el cliente mysql"

    v="$(df -Pk "$BASE" | awk 'NR==2 {print int($4 / 1024)}')"
    if [ "${v:-0}" -ge 500 ]; then bien "espacio libre: $v MB"; else problema "quedan $v MB libres (hacen falta 500)."; fi

    if motivo="$(revisar_env)"; then bien ".env completo"; hay_env=si; else problema "$motivo"; fi

    if [ -n "$hay_env" ]; then
        if motivo="$(ayuda base "$ARCHIVO_ENV" 2>&1)"; then bien "conexión a la base $motivo"; else problema "no me pude conectar a la base: $motivo"; hay_env=""; fi
    fi

    for v in "$COMPARTIDO/storage/app/private" "$COMPARTIDO/storage/framework/views" "$COMPARTIDO/storage/framework/cache/data" \
        "$COMPARTIDO/storage/framework/sessions" "$COMPARTIDO/storage/logs" "$COMPARTIDO/storage/fonts"; do
        [ -d "$v" ] && [ -w "$v" ] || problema "no se puede escribir en $v"
    done

    if ! resolver_paquete; then
        problema "no encuentro el paquete ${PAQUETE:-(no lo indicaste)}."
    elif ! motivo="$(descomprimir "$nueva")"; then
        problema "$motivo"
    else
        bien "paquete completo: $(basename "$PAQUETE")"
        [ -w "$nueva/bootstrap/cache" ] || problema "no se puede escribir en bootstrap/cache"

        decir "composer install --dry-run:"
        # Sin la lista de paquetes, uno por renglón.
        if (cd "$nueva" && composer_ install --no-dev --no-scripts --dry-run --no-interaction --no-progress </dev/null 2>&1 | grep -v '^ *- ' | fechar) \
            && (cd "$nueva" && correr composer_ check-platform-reqs --lock --no-dev --no-interaction); then
            bien "las dependencias se pueden instalar"
        else
            problema "composer no puede instalar las dependencias (ver arriba)."
        fi

        [ -n "$hay_env" ] && ensayar_migraciones "$nueva"
    fi

    revisar_publicacion

    if [ "$PROBLEMAS" -eq 0 ]; then
        decir "Sin problemas"
    else
        decir "Hay $PROBLEMAS problema(s): no actualices hasta resolverlos."
        exit 1
    fi
}

ensayar_migraciones() {
    local nueva="$1" pendientes cantidad
    pendientes="$(ayuda pendientes "$ARCHIVO_ENV" "$nueva/database/migrations" 2>&1)" || { problema "no pude leer las migraciones: $pendientes"; return; }
    if [ -z "$pendientes" ]; then bien "no hay migraciones pendientes"; return; fi
    cantidad="$(printf '%s\n' "$pendientes" | wc -l | tr -d ' ')"
    decir "Migraciones pendientes: $cantidad"
    printf '%s\n' "$pendientes" | fechar

    # migrate --pretend crea la tabla "migrations" si no existe: con la base
    # vacía no se usa, para no cambiar nada.
    if [ "$(ayuda hay-migrations "$ARCHIVO_ENV")" = no ]; then
        bien "base vacía: se van a crear todas las tablas"
        return
    fi

    decir "Preparando una copia temporal para ver el SQL (no toca la base)..."
    ln -s "$ARCHIVO_ENV" "$nueva/.env"
    if instalar_dependencias "$nueva" --quiet \
        && (cd "$nueva" && correr "$PHP" artisan migrate --pretend --force --no-interaction); then
        bien "migrate --pretend"
    else
        problema "migrate --pretend falló (ver arriba)."
    fi
    rm -f "$nueva/.env"
}

revisar_publicacion() {
    local destino="" sonda
    if ! leer_configuracion; then
        problema "la carpeta del subdominio todavía no apunta a la app: corré --publicar."
        return
    fi
    [ "$METODO" = enlace ] && destino="$CARPETA_PUBLICA" || destino="$CARPETA_PUBLICA/_app"
    if [ -L "$destino" ] && [ "$(readlink "$destino")" = "$ACTUAL/public" ]; then
        bien "la carpeta del subdominio apunta a current/public ($METODO)"
    else
        problema "$destino ya no apunta a $ACTUAL/public: corré --publicar."
        return
    fi
    if sonda="$(sonda_web)"; then
        bien "el sitio responde en $(direccion)"
        revisar_php_web "$sonda"
    else
        problema "no responde PHP en $(direccion) (¿SSL?, ¿versión de PHP del subdominio?)."
    fi
}

# --- Actualización ----------------------------------------------------------

NUEVA=""
ANTERIOR=""
BACKUP=""
CAMBIADO=""
MIGRADO=""
MANTENIMIENTO=""
TERMINADO=""
SECRETO=""

cambiar_actual() {
    # Atómico: el enlace nuevo se arma al lado y se renombra encima del viejo.
    ln -sfn "$1" "$ACTUAL.nuevo" && mv -Tf "$ACTUAL.nuevo" "$ACTUAL"
}

borrar_release() {
    # Primero los enlaces, para no tocar nunca lo compartido.
    rm -f "$1/.env" "$1/storage" "$1/public/storage" "$1/public/.well-known" 2>/dev/null
    rm -rf "$1"
}

cliente_mysql() { command -v mariadb || command -v mysql; }
volcador_mysql() { command -v mariadb-dump || command -v mysqldump; }

hacer_backup() {
    BACKUP="$BASE/backups/base-$(date '+%Y%m%d-%H%M%S').sql.gz"
    ayuda opciones-mysql "$ARCHIVO_ENV" "$TMP/mysql.cnf" || return 1
    local sql="$TMP/base.sql" estado=0
    "$(volcador_mysql)" --defaults-file="$TMP/mysql.cnf" --single-transaction --no-tablespaces --hex-blob \
        "$(del_env DB_DATABASE)" > "$sql" 2> "$TMP/dump.err" || estado=1
    rm -f "$TMP/mysql.cnf"
    fechar < "$TMP/dump.err"
    [ $estado -eq 0 ] && tail -n 1 "$sql" | grep -q 'Dump completed' || return 1
    (umask 077; gzip -c "$sql" > "$BACKUP") && gzip -t "$BACKUP" || return 1
    rm -f "$sql"
}

restaurar_backup() {
    # Primero se vacía: una migración puede haber creado tablas que el backup no tiene.
    (cd "$NUEVA" && correr "$PHP" artisan db:wipe --force --no-interaction) || return 1
    ayuda opciones-mysql "$ARCHIVO_ENV" "$TMP/mysql.cnf" || return 1
    local estado=0
    gzip -dc "$BACKUP" | "$(cliente_mysql)" --defaults-file="$TMP/mysql.cnf" "$(del_env DB_DATABASE)" 2>&1 | fechar || estado=1
    rm -f "$TMP/mysql.cnf"
    return $estado
}

salir_de_mantenimiento() {
    [ -n "$MANTENIMIENTO" ] || return 0
    (cd "$NUEVA" && correr "$PHP" artisan up --no-interaction) \
        || rm -f "$COMPARTIDO/storage/framework/down" "$COMPARTIDO/storage/framework/maintenance.php"
    MANTENIMIENTO=""
}

volver_atras() {
    local nota=""
    decir "Algo falló: volviendo atrás..."
    if [ -n "$CAMBIADO" ]; then
        if cambiar_actual "$ANTERIOR"; then decir "current vuelve a $(basename "$ANTERIOR")"; else nota=" ¡ATENCIÓN!: no pude volver current a $ANTERIOR."; fi
    else
        decir "La versión activa no se había cambiado."
    fi
    if [ -n "$MIGRADO" ]; then
        decir "Restaurando la base desde $BACKUP..."
        if restaurar_backup; then
            decir "Base restaurada."
        else
            decir "SE VOLVIÓ ATRÁS solo en parte. ¡ATENCIÓN!: la base no se restauró. El sitio queda en mantenimiento. Backup: $BACKUP"
            return
        fi
    fi
    salir_de_mantenimiento
    [ -n "$CAMBIADO" ] && sonda_web >/dev/null
    [ -n "$NUEVA" ] && borrar_release "$NUEVA"
    decir "SE VOLVIÓ ATRÁS.$nota"
}

tamanos_de_logs() {
    local f
    for f in "$COMPARTIDO"/storage/logs/*.log; do
        [ -f "$f" ] && printf '%s %s\n' "$(wc -c < "$f" | tr -d ' ')" "$f"
    done > "$TMP/logs.antes"
}

errores_nuevos() {
    local f antes
    for f in "$COMPARTIDO"/storage/logs/*.log; do
        [ -f "$f" ] || continue
        antes="$(awk -v f="$f" '{t = $1; sub(/^[0-9]+ /, ""); if ($0 == f) print t}' "$TMP/logs.antes")"
        tail -c +$((${antes:-0} + 1)) "$f" | grep -E '^\[.*\.(ERROR|CRITICAL|ALERT|EMERGENCY):'
    done | cut -c 1-300
}

verificar() {
    local url jar="$TMP/galletas" codigo cabeceras version
    url="$(direccion)"

    if [ -n "$MANTENIMIENTO" ]; then
        pedir -c "$jar" -b "$jar" -o /dev/null "$url/$SECRETO" || { decir "No pude entrar al modo mantenimiento."; return 1; }
    fi

    codigo="$(pedir -b "$jar" -o /dev/null -w '%{http_code}' "$url/login")"
    [ "$codigo" = 200 ] || { decir "9a FALLÓ: $url/login respondió $codigo"; return 1; }
    bien "9a $url/login responde 200"

    cabeceras="$(pedir -D - -o /dev/null "$url/manifest.webmanifest" | tr -d '\r' | tr '[:upper:]' '[:lower:]')"
    grep -q '^http/[0-9.]* 200' <<< "$cabeceras" && grep -q '^content-type:.*application/manifest+json' <<< "$cabeceras" \
        && grep -q '^cache-control:.*no-cache' <<< "$cabeceras" \
        || { decir "9b FALLÓ: /manifest.webmanifest"; printf '%s\n' "$cabeceras" | fechar; return 1; }
    cabeceras="$(pedir -D - -o "$TMP/sw.js" "$url/sw.js" | tr -d '\r' | tr '[:upper:]' '[:lower:]')"
    grep -q '^http/[0-9.]* 200' <<< "$cabeceras" && grep -q '^content-type:.*javascript' <<< "$cabeceras" \
        && grep -q '^cache-control:.*no-cache' <<< "$cabeceras" \
        || { decir "9b FALLÓ: /sw.js"; printf '%s\n' "$cabeceras" | fechar; return 1; }
    version="$(grep '^const VERSION' "$NUEVA/public/sw.js")"
    grep -qF "$version" "$TMP/sw.js" || { decir "9b FALLÓ: /sw.js no es el de esta versión"; return 1; }
    bien "9b manifest y service worker con sus cabeceras"

    version="$(ayuda usuarios "$ARCHIVO_ENV" 2>&1)" || { decir "9c FALLÓ: $version"; return 1; }
    bien "9c la base responde ($version usuarios)"

    for version in $("$PHP" -r '
        foreach (json_decode(file_get_contents($argv[1]), true) as $k => $e) {
            if ($k === "resources/js/app.jsx" || $k === "resources/css/app.css") echo $e["file"], " ";
        }' "$NUEVA/public/build/manifest.json"); do
        codigo="$(pedir -o /dev/null -w '%{http_code}' "$url/build/$version")"
        [ "$codigo" = 200 ] || { decir "9d FALLÓ: /build/$version respondió $codigo"; return 1; }
    done
    bien "9d los assets compilados se sirven"

    version="$(errores_nuevos)"
    [ -z "$version" ] || { decir "9e FALLÓ: errores nuevos en el log de Laravel:"; printf '%s\n' "$version" | fechar; return 1; }
    bien "9e sin errores nuevos en el log"

    codigo="$(sonda_web)" || { decir "9f FALLÓ: PHP no responde"; return 1; }
    [ "$(dato "$codigo" release)" = "$(basename "$NUEVA")" ] || { decir "9f FALLÓ: la web todavía ve $(dato "$codigo" release)"; return 1; }
    bien "9f la web ejecuta la versión nueva (opcache reseteado)"
}

actualizar() {
    local motivo commit nombre pendientes intento

    motivo="$(revisar_env)" || fallar "$motivo"
    resolver_paquete || fallar "no encuentro el paquete ${PAQUETE:-(no lo indicaste)}."
    leer_configuracion || fallar "la carpeta del subdominio no está configurada: corré --publicar."
    ANTERIOR="$(readlink "$ACTUAL")"
    [ -n "$ANTERIOR" ] && [ -d "$ANTERIOR" ] || fallar "$ACTUAL no apunta a ninguna versión: corré --primera-vez."
    crear_estructura
    tamanos_de_logs

    commit="$(basename "$PAQUETE" .tar.gz)"
    nombre="$(date '+%Y%m%d-%H%M%S')-${commit#cotiza-}"

    decir "1. Descomprimiendo en releases/$nombre"
    NUEVA="$BASE/releases/$nombre"
    motivo="$(descomprimir "$NUEVA")" || fallar "$motivo"

    decir "2. Enlazando .env y storage compartidos"
    rm -rf "$NUEVA/storage"
    ln -s "$COMPARTIDO/storage" "$NUEVA/storage" || fallar "no pude enlazar storage"
    ln -s "$ARCHIVO_ENV" "$NUEVA/.env" || fallar "no pude enlazar .env"
    ln -s "$COMPARTIDO/well-known" "$NUEVA/public/.well-known"
    mkdir -p "$NUEVA/bootstrap/cache"

    decir "3. composer install (puede tardar unos minutos)"
    instalar_dependencias "$NUEVA" || fallar "composer install o package:discover"

    pendientes="$(ayuda pendientes "$ARCHIVO_ENV" "$NUEVA/database/migrations" 2>&1)" || fallar "no pude leer la base: $pendientes"
    if [ -n "$pendientes" ]; then
        # Con el sitio en mantenimiento, volver al backup no pierde nada de nadie.
        decir "Hay migraciones: el sitio queda en mantenimiento mientras tanto."
        SECRETO="$("$PHP" -r 'echo bin2hex(random_bytes(16));')"
        MANTENIMIENTO=si
        (cd "$NUEVA" && "$PHP" artisan down --secret="$SECRETO" --retry=60 --no-interaction >/dev/null 2>&1) \
            || fallar "no pude poner el sitio en mantenimiento"
    fi

    decir "4. Backup de la base"
    hacer_backup || fallar "no se pudo hacer el backup: no se toca la base."
    bien "$BACKUP"

    decir "5. Migraciones"
    [ -n "$pendientes" ] && MIGRADO=si
    (cd "$NUEVA" && correr "$PHP" artisan migrate --force --no-interaction) || fallar "migrate"

    decir "6. Enlace public/storage y cachés"
    # Con la consola y no con artisan storage:link: si PHP no puede crear enlaces,
    # el intento deja un ERROR en el log y la verificación 9e volvería atrás.
    ln -sfn "$COMPARTIDO/storage/app/public" "$NUEVA/public/storage" || fallar "no pude enlazar public/storage"
    for intento in config:cache route:cache view:cache; do
        (cd "$NUEVA" && correr "$PHP" artisan $intento --no-interaction) || fallar "artisan $intento"
    done

    decir "7. Cambiando la versión activa"
    CAMBIADO=si
    cambiar_actual "$NUEVA" || fallar "no pude cambiar current"

    decir "8. Esperando que la web vea la versión nueva"
    for intento in $(seq 1 15); do
        motivo="$(sonda_web)" && [ "$(dato "$motivo" release)" = "$nombre" ] && break
        sleep "${COTIZA_ESPERA:-10}"
    done

    decir "9. Verificaciones"
    verificar || fallar "una verificación no pasó"

    salir_de_mantenimiento
    TERMINADO=si

    # De las viejas quedan las últimas; la activa no se borra nunca.
    ls -1d "$BASE"/releases/*/ | sort -r | tail -n +$((RELEASES_A_CONSERVAR + 1)) | while read -r intento; do
        intento="${intento%/}"
        [ "$intento" != "$NUEVA" ] && borrar_release "$intento" && decir "borrada la versión vieja $(basename "$intento")"
    done
    ls -1 "$BASE"/backups/base-*.sql.gz 2>/dev/null | sort -r | tail -n +$((BACKUPS_A_CONSERVAR + 1)) | while read -r intento; do
        rm -f "$intento"
    done
    rm -f "$BASE"/paquetes/_sonda-* 2>/dev/null

    decir "Actualización terminada"
}

# --- Arranque ---------------------------------------------------------------

CERRADURA="$BASE/.en-curso"
TOMADA=""

al_salir() {
    local estado=$?
    trap - EXIT
    trap '' INT TERM HUP
    if [ "$MODO" = deploy ] && [ -z "$TERMINADO" ]; then
        if [ -n "$NUEVA" ]; then volver_atras; else decir "SE VOLVIÓ ATRÁS (no se llegó a cambiar nada)."; fi
    fi
    [ -n "$TMP" ] && rm -rf "$TMP"
    [ -n "$TOMADA" ] && rmdir "$CERRADURA" 2>/dev/null
    exit $estado
}

mkdir -p "$BASE" || { echo "No pude crear $BASE"; exit 1; }

if [ "$MODO" != ensayo ]; then
    if ! mkdir "$CERRADURA" 2>/dev/null; then
        mensaje="Ya hay otra ejecución en curso. Si se cortó y no queda ninguna, borrá $CERRADURA."
        echo "$mensaje"
        [ -n "$LOG" ] && decir "$mensaje" >> "$LOG"
        exit 1
    fi
    TOMADA=si
fi

# Log nuevo en cada corrida (el anterior queda al lado), para no confundir finales.
if [ -n "$LOG" ]; then
    [ -f "$LOG" ] && mv -f "$LOG" "$LOG.anterior"
    exec >> "$LOG" 2>&1
fi

trap al_salir EXIT
trap 'exit 130' INT TERM HUP

preparar_tmp

case "$MODO" in
    primera) primera_vez ;;
    publicar) publicar ;;
    ensayo) ensayo ;;
    deploy) actualizar ;;
esac
