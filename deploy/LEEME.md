# Deploy de Cotizá

PowerShell, **un comando por vez**, dejando **unos 30 segundos entre conexiones** al servidor. Si un paso no dice lo esperado, frená ahí.

`<paquete>` es el nombre que muestra el paso 1, por ejemplo `cotiza-1a2b3c4.tar.gz`.

---

## Actualización (lo de siempre)

### 0. Preparar y verificar

```powershell
cd C:\Users\MatiasPC\Desktop\cotiza
```

```powershell
$ssh = "C:\Windows\System32\OpenSSH\ssh.exe"
```

```powershell
git status
```

Tiene que decir `nothing to commit, working tree clean`.

```powershell
git log --oneline -3
```

El primero es lo que se va a publicar. Si tenés `npm run dev` corriendo, frenalo (Ctrl+C en su ventana).

### 1. Empaquetar y subir

```powershell
powershell -ExecutionPolicy Bypass -File deploy\empaquetar.ps1 -Subir
```

Tiene que decir `Subido a ~/cotiza/paquetes/` y el nombre del paquete. Si frena por cambios después del build, commiteá esos archivos y repetí.

### 2. Subir el script

```powershell
& "C:\Windows\System32\OpenSSH\scp.exe" -o BatchMode=yes -o IdentitiesOnly=yes deploy\actualizar.sh cotiza-hosting:cotiza/actualizar.sh
```

```powershell
& $ssh -o BatchMode=yes -o IdentitiesOnly=yes cotiza-hosting "chmod 700 ~/cotiza/actualizar.sh && echo Listo"
```

Tiene que decir `Listo`.

### 3. Ensayo (no cambia nada)

```powershell
[Console]::OutputEncoding = [Text.Encoding]::UTF8
```

```powershell
& $ssh -o BatchMode=yes -o IdentitiesOnly=yes cotiza-hosting "bash ~/cotiza/actualizar.sh --ensayo <paquete>"
```

Tiene que terminar en **`Sin problemas`**. Los renglones `AVISO:` no frenan.

En Hostinger es normal `AVISO: desactivadas en PHP: proc_open`: el deploy está preparado para eso.

### 4. Deploy real (en segundo plano)

```powershell
& $ssh -o BatchMode=yes -o IdentitiesOnly=yes cotiza-hosting "setsid nohup bash ~/cotiza/actualizar.sh <paquete> --log ~/cotiza/actualizar-salida.log > /dev/null 2>&1 < /dev/null & echo Lanzado"
```

Tiene que decir `Lanzado`. Sigue corriendo aunque se corte la conexión.

### 5. Seguimiento

Esperá 30 segundos y pegá esto entero:

```powershell
while ($true) {
    $salida = & $ssh -o BatchMode=yes -o IdentitiesOnly=yes cotiza-hosting "tail -n 40 ~/cotiza/actualizar-salida.log"
    Clear-Host
    $salida
    if ($salida -match "terminada|SE VOLVI") { break }
    Start-Sleep -Seconds 60
}
```

Termina solo cuando aparece:

- **`Actualización terminada`**: listo.
- **`SE VOLVIÓ ATRÁS`**: quedó la versión anterior (y la base, como estaba). El motivo está más arriba, en los renglones `FALLÓ` o `ERROR`.
- **`¡ATENCIÓN!`**: algo no se pudo deshacer. No relances nada: leé el log entero (`cat ~/cotiza/actualizar-salida.log`).

Si el log dice `Ya hay otra ejecución en curso` y no hay ninguna corriendo: `rmdir ~/cotiza/.en-curso`.

---

## Primera instalación

Antes, en hPanel:

1. Crear el subdominio `cotiza.<tu dominio>` y activar el **SSL**.
2. Elegir **PHP 8.4** para el subdominio.
3. Verificar que las subidas permitan 10 MB o más (`upload_max_filesize` y `post_max_size`).
4. Tener la base `u309866061_cotiza` creada, con su contraseña.

Después, en PowerShell (con `$ssh` y `OutputEncoding` de los pasos 0 y 3):

**A. Crear las carpetas**

```powershell
& $ssh -o BatchMode=yes -o IdentitiesOnly=yes cotiza-hosting "mkdir -p ~/cotiza/paquetes && echo Listo"
```

**B. Empaquetar, subir y subir el script:** pasos 1 y 2.

**C. Crear el `.env`**

```powershell
& $ssh -o BatchMode=yes -o IdentitiesOnly=yes cotiza-hosting "bash ~/cotiza/actualizar.sh --primera-vez"
```

Tiene que decir `FALTA QUE LO COMPLETES`.

**D. Completarlo en el servidor**

```powershell
& $ssh -o IdentitiesOnly=yes -t cotiza-hosting "nano ~/cotiza/shared/.env"
```

Completar `APP_URL`, `DB_PASSWORD`, `SUPERADMIN_NAME`, `SUPERADMIN_EMAIL` y `SUPERADMIN_PASSWORD`. Poné **comillas simples** en la contraseña de la base, la del superadmin y el nombre:

```
APP_URL=https://cotiza.tudominio.com
DB_PASSWORD='...'
SUPERADMIN_NAME='Nombre Apellido'
```

Guardar con Ctrl+O, Enter, y salir con Ctrl+X. Lo demás ya viene puesto.

**E. Revisar y detectar la carpeta del subdominio**

```powershell
& $ssh -o BatchMode=yes -o IdentitiesOnly=yes cotiza-hosting "bash ~/cotiza/actualizar.sh --primera-vez"
```

Muestra la carpeta que detectó y lo que tiene adentro. **Mirá que sea la del subdominio y no la de tu sitio principal.** Si no la encuentra, repetí agregando `--carpeta /home/.../public_html/cotiza` (también en el paso F).

**F. Publicar** (mueve esa carpeta a `~/cotiza/backups/`, no la borra)

```powershell
& $ssh -o BatchMode=yes -o IdentitiesOnly=yes cotiza-hosting "bash ~/cotiza/actualizar.sh --publicar --confirmo"
```

Tiene que decir `FUNCIONA CON: enlace simbólico` (o `.htaccess`).

**G. Ensayo y deploy:** pasos 3, 4 y 5. Con la base vacía el ensayo dice `base vacía: se van a crear todas las tablas`.

**H. Crear el superadmin y los dos preciarios vacíos**

```powershell
& $ssh -o BatchMode=yes -o IdentitiesOnly=yes cotiza-hosting "cd ~/cotiza/current && /opt/alt/php84/usr/bin/php artisan db:seed --force"
```

**I. Sacar la contraseña del superadmin del `.env`:** abrilo como en D, dejá `SUPERADMIN_PASSWORD=` vacío y guardá. Después, el comando de "Después de tocar el `.env`".

**J. Entrar a la app**, y cargar los Excel desde **Preciarios → Cargar archivo**: primero Obra, después Fondo Compensador.

---

## El hosting no tiene `proc_open`

El PHP de consola de Hostinger no puede lanzar otros programas. Por eso:

- El script corre `composer install --no-scripts` y después `artisan package:discover`. **No corras `composer install` a mano sin `--no-scripts`.**
- El enlace `public/storage` lo crea el script; `artisan storage:link` puede fallar.
- Si algún día configurás un cron, que llame al comando directo y **no** a `schedule:run` (que necesita `proc_open`):

  ```
  0 4 * * * cd ~/cotiza/current && /opt/alt/php84/usr/bin/php artisan cotiza:limpiar-importaciones
  ```

- Para el correo, usar `MAIL_MAILER=smtp`, no `sendmail`.

## Si alguien olvida la contraseña

Mientras no haya correo (`COTIZA_CORREO_ACTIVO=false`): en la app, **Contratistas → la cuenta → Reenviar invitación**, copiar el enlace y pasárselo.

Cuando el correo funcione: completar `MAIL_*` y poner `COTIZA_CORREO_ACTIVO=true` en el `.env`, y después el comando de abajo.

## Después de tocar el `.env`

La app usa una copia de la configuración: hay que rehacerla.

```powershell
& $ssh -o BatchMode=yes -o IdentitiesOnly=yes cotiza-hosting "cd ~/cotiza/current && /opt/alt/php84/usr/bin/php artisan config:cache"
```

## Limpieza manual

No hay cron: cada tanto, borrar las cargas de preciarios sin terminar o descartadas de hace más de 7 días.

```powershell
& $ssh -o BatchMode=yes -o IdentitiesOnly=yes cotiza-hosting "cd ~/cotiza/current && /opt/alt/php84/usr/bin/php artisan cotiza:limpiar-importaciones"
```

Los paquetes viejos se pueden borrar (la app no los usa):

```powershell
& $ssh -o BatchMode=yes -o IdentitiesOnly=yes cotiza-hosting "rm -f ~/cotiza/paquetes/cotiza-*"
```

## Qué hay en el servidor

| Carpeta en `~/cotiza/` | Qué es |
| --- | --- |
| `releases/` | Las últimas 3 versiones |
| `current` | Enlace a la versión activa |
| `shared/.env` y `shared/storage/` | Configuración y archivos, compartidos entre versiones |
| `backups/` | Últimos 5 backups de la base (y la carpeta original del subdominio) |
| `paquetes/` | Lo que se sube desde la PC |

**Restaurar un backup a mano** (solo si hace falta): desde phpMyAdmin en hPanel, vaciar la base e importar el `.sql.gz` de `~/cotiza/backups/`.
