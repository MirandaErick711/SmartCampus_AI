# SmartCampus AI

Plataforma web para **reportar, clasificar y atender incidencias** de una universidad (luminarias, redes, mobiliario, agua, seguridad…). Hecha con **Laravel 12** y MySQL, con diseño oscuro (OLED neón) responsivo y todo en español.

## ¿Qué hace?

- **Reportar incidencias** con ubicación (campus → pabellón → piso → aula), descripción y foto opcional.
- **Clasificación asistida:** sugiere categoría, subcategoría y prioridad. Por defecto usa un **motor de reglas** (palabras clave, `app/Services/MotorIA.php`; no analiza la foto). Si se activa **Gemini** (ver «Inteligencia artificial»), el texto y la foto se analizan con un modelo real y las reglas quedan como respaldo y línea base.
- **Ciclo de 6 estados:** Registrada → En evaluación → Asignada → En atención → Resuelta → Cerrada, con línea de tiempo e historial.
- **5 roles:** Docente y Administrativo (reportan), Operador (evalúa y asigna), Técnico (atiende) y Administrador (todo, incluidas las cuentas y el catálogo de ubicaciones).
- **Cuentas seguras:** registro con confirmación de correo, aprobación del administrador para Operador y Técnico, recuperación de contraseña por correo, bloqueo tras 5 intentos fallidos y relevo de administrador (solo hay uno activo).
- **Panel con gráficos**, **campana de notificaciones**, **auditoría** y **reportes** (con exportación a CSV).
- **Fotos privadas:** solo las ve quien tiene permiso sobre la incidencia.

## Requisitos

- **PHP 8.2 o superior** y **MySQL** (por ejemplo con [XAMPP](https://www.apachefriends.org/) o [Laragon](https://laragon.org/)), con la extensión `pdo_sqlite` activa (la usan las pruebas automáticas).
- [Composer](https://getcomposer.org/) 2.
- [Git](https://git-scm.com/).
- **Python 3** *(opcional, solo para calcular métricas de evaluación)* con `pandas` y `scikit-learn`:
  ```powershell
  pip install pandas scikit-learn
  ```
- No hace falta Node ni npm.

## Instalación reproducible (desde cero)

1. **Clonar** el repositorio y entrar a la carpeta:
   ```powershell
   git clone URL-DEL-REPOSITORIO
   cd SmartCampus_AI
   ```
2. **Instalar dependencias:**
   ```powershell
   composer install
   ```
3. **Crear tu `.env`** a partir de la plantilla y generar la clave de la aplicación:
   ```powershell
   Copy-Item .env.example .env
   php artisan key:generate
   ```
   *(En Linux/Mac: `cp .env.example .env`.)*
4. **Crear la base de datos.** En phpMyAdmin (<http://localhost/phpmyadmin>) o HeidiSQL (Laragon) crea una base vacía llamada `smartcampus` con cotejamiento `utf8mb4_unicode_ci`. Asegúrate de que MySQL esté iniciado.
5. **Configurar tu `.env`** con, como mínimo:
   - `DB_DATABASE`, `DB_USERNAME` y `DB_PASSWORD` (según tu MySQL local).
   - `SC_ADMIN_EMAIL`: tu correo real (será el administrador inicial y recibirá enlaces de recuperación).
   - `SC_ADMIN_NOMBRE`: nombre visible del administrador.
   - *(Opcional)* `SC_ADMIN_CLAVE`: clave temporal propia antes de sembrar la BD.
   - *(Opcional)* `IA_PROVEEDOR=gemini`, `IA_API_KEY` e `IA_MODELO` si usarás clasificación real con Gemini.
6. **Crear tablas, catálogos y administrador inicial:**
   ```powershell
   php artisan migrate:fresh --seed
   ```
   *(Usa `migrate:fresh --seed` solo en una instalación nueva o cuando quieras reiniciar la BD; borra datos existentes.)*
7. **Iniciar el sistema:**
   ```powershell
   php artisan serve
   ```
   y abrir <http://127.0.0.1:8000>.

> Cada persona tiene **su propio `.env`**. Ese archivo **nunca se sube a Git** (ya está excluido en `.gitignore`) ni se comparte por chat: contiene claves personales.

## Primer ingreso

1. Pulsa **Acceder** e inicia sesión con el correo de `SC_ADMIN_EMAIL` y la clave `Admin2026*` (o la de `SC_ADMIN_CLAVE`).
2. El sistema te obliga a **cambiar esa clave temporal** antes de seguir.
3. En **Usuarios y roles** puedes invitar gente o aprobar solicitudes. En **Ubicaciones**, agregar pabellones y aulas.

## Correos

El sistema envía correos para confirmar cuentas, recuperar contraseñas e invitar usuarios.

### Para probar sin correo real (por defecto)

Con `MAIL_MAILER=log` no se envía nada: cada correo queda escrito en `storage/logs/laravel.log`. Abre ese archivo, busca el enlace (por ejemplo `.../correo/verificar/...`) y ábrelo en el navegador. Sirve para probar con correos inventados.

### Correos reales con Gmail

1. En tu cuenta de Google activa la **verificación en dos pasos** (Seguridad).
2. En la misma sección crea una **contraseña de aplicación** (*Contraseñas de aplicaciones*). Google te muestra **16 letras** una sola vez; cópialas **sin espacios**. No es la clave normal de tu Gmail.
3. En tu `.env`:
   ```
   MAIL_MAILER=smtp
   MAIL_HOST=smtp.gmail.com
   MAIL_PORT=587
   MAIL_USERNAME=tucorreo@gmail.com
   MAIL_PASSWORD=las16letrassinespacios
   MAIL_FROM_ADDRESS=tucorreo@gmail.com
   ```
4. Ejecuta `php artisan config:clear` y reinicia `php artisan serve`.
5. **Prueba:** cierra sesión → **¿Olvidaste tu contraseña?** → escribe tu correo. Debe llegar un correo de SmartCampus AI (revisa *Spam*).

**Importante:** que `APP_URL` en el `.env` sea `http://127.0.0.1:8000` (o la dirección con la que abres el sistema). Los botones de los correos usan esa dirección; si está mal, el botón dice "no se puede acceder a este sitio".

## Inteligencia artificial (Google Gemini)

La clasificación sugerida (categoría, subcategoría y prioridad) la hace uno de estos métodos, elegido en el `.env`:

| `IA_PROVEEDOR` | Método | Necesita |
|---|---|---|
| `reglas` (por defecto) | Palabras clave | Nada |
| `gemini` | Gemini analiza el reporte según lo que traiga (ver tabla siguiente) | `IA_API_KEY` |

Con Gemini activo, el mismo prompt fijo (catálogo, criterios de prioridad, salida JSON) se usa en tres modos:

| El reporte trae | Modo | Qué recibe la IA | Notas |
|---|---|---|---|
| Solo texto | `texto` | Título, descripción y ubicación | Si falla, respaldo con reglas |
| Texto + foto | `texto_imagen` (`gemini_multimodal`) | Lo anterior y la foto | El texto sirve de contexto a la imagen |
| Solo foto | `imagen` (`gemini_imagen`) | La foto y la orden de clasificar solo con ella | La IA **genera el título y la descripción** (se marcan «generado por IA»). La confianza se limita a `IA_MAX_CONFIANZA_IMAGEN` (70). Si la IA falla no se crea una incidencia vacía: se pide escribir una descripción. |

El operador siempre puede validar o reclasificar. El motor de reglas no lee imágenes, por lo que el modo solo-foto requiere Gemini.

**Activarlo**

1. Crea una clave en <https://aistudio.google.com/apikey> (la API es independiente de la suscripción de la app de Gemini).
2. En tu `.env`: `IA_PROVEEDOR=gemini`, `IA_API_KEY=...`, `IA_MODELO=<modelo flash vigente en AI Studio>`. **La clave va solo en `.env`**, que Git ignora.
3. `php artisan config:clear` y reinicia `php artisan serve`. Crea una incidencia y mira «Clasificación IA».
4. Para la evaluación, fija un modelo concreto (no `...-latest`) y anótalo en el informe.

**Cómo funciona**

- `ClasificadorGemini` envía solo título, descripción, ubicación/área y la foto, con correos, teléfonos, DNI y códigos ya ocultos (`Privacidad::limpiar`). Pide JSON con esquema y valida la respuesta contra el catálogo.
- Si Gemini falla (cuota, red, JSON inválido), se usa el motor de reglas y la falla queda registrada.
- Cada llamada se guarda en la tabla `ia_interacciones`: método, modelo, entrada depurada, salida, tokens, tiempo en ms y error. No se guarda la clave ni datos del usuario.
- La confianza que muestra Gemini es la que declara el modelo; no está calibrada.

**Evaluación experimental reproducible (`evaluacion/`)**

> **Aviso de datos sintéticos:** `evaluacion/dataset_prueba.csv` contiene **35 casos sintéticos** (`tipo_dato = sintetico`, 5 por cada una de las 7 categorías reales y balanceados entre las 4 prioridades). No son incidencias reales ni contienen datos personales; sus métricas no deben generalizarse directamente a producción.

> **Tope de confianza en solo imagen:** cuando el análisis se realiza en modalidad `imagen` (sin título ni descripción), `ClasificadorGemini` aplica el tope post-procesado `max_confianza_imagen = 70` (configurable con `IA_MAX_CONFIANZA_IMAGEN`). Ese valor ya recortado es el que se almacena en `ia_interacciones.confianza`; la confianza cruda declarada por el modelo queda registrada en la columna JSON `salida`.

1. **Probar conectividad y formato con 3 casos (solo texto):**
   ```powershell
   php artisan smartcampus:evaluar-ia --modalidad=texto --limite=3 --pausa=2
   ```
2. **Ejecutar el lote completo** por modalidad (todas las llamadas reales se guardan en `ia_interacciones` con `origen = 'evaluacion'`):
   ```powershell
   php artisan smartcampus:evaluar-ia --modalidad=reglas
   php artisan smartcampus:evaluar-ia --modalidad=texto --pausa=2
   # Solo para filas que tengan ruta_imagen válida:
   php artisan smartcampus:evaluar-ia --modalidad=multimodal --pausa=4
   php artisan smartcampus:evaluar-ia --modalidad=imagen --pausa=4
   ```
   Si ocurre un error de red/API (por ejemplo HTTP 503 o límite de cuota 429), el comando registra el fallo con `exitosa = 0`, realiza una espera adicional y continúa con el resto del lote sin detenerse.
3. **Exportar resultados de `ia_interacciones` a CSV:**
   ```powershell
   php artisan smartcampus:exportar-eval
   ```
   Esto genera `evaluacion/resultados_ia.csv`.
4. **Calcular métricas (`n`, fallidos, tiempos, matriz de confusión, Precision/Recall/F1 macro y weighted, y comparativa entre modalidades):**
   ```powershell
   python evaluacion/calcular_metricas.py
   ```

*(También se mantiene el comando previo `php artisan ia:evaluar` que utiliza `database/evaluacion/casos_sinteticos.csv` y escribe resúmenes en `storage/app/evaluacion/`.)*

## Pruebas automáticas

```
php artisan test
```

Usan una base de datos temporal en memoria y no tocan tu MySQL. **Antes de la primera vez**, abre `phpunit.xml` y comprueba que estas dos líneas estén **activas** (sin `<!-- -->`):

```xml
<env name="DB_CONNECTION" value="sqlite"/>
<env name="DB_DATABASE" value=":memory:"/>
```

Si estuvieran comentadas, las pruebas se ejecutarían contra tu MySQL y **borrarían tus datos**.

## Problemas frecuentes

| Qué ves | Qué hacer |
|---|---|
| `ERR_CONNECTION_REFUSED` en el navegador | `php artisan serve` no está corriendo. Ábrelo de nuevo. |
| Error de conexión a la base de datos | Enciende MySQL en XAMPP y revisa que exista la base `smartcampus` y los datos `DB_*` del `.env`. |
| `could not find driver` al probar | En `C:\xampp\php\php.ini` quita el `;` de `extension=pdo_sqlite` y reinicia. |
| Error de certificado al enviar correo (`unable to get local issuer certificate`) | En `php.ini`: `openssl.cafile="C:\xampp\apache\bin\curl-ca-bundle.crt"` y reinicia. |
| El botón del correo no abre | Revisa `APP_URL` y que el servidor esté corriendo (ver sección Correos). |
| No puedo entrar con la clave del administrador | Utiliza **¿Olvidaste tu contraseña?** para recuperar el acceso. Si es una instalación nueva y todavía no existe el administrador, verifica `SC_ADMIN_EMAIL` y ejecuta `php artisan db:seed --class=AdministradorSeeder`. No utilices `migrate:fresh` en una base de datos con información que quieras conservar. |
| `php artisan db:show` falla en XAMPP | Es un problema conocido de XAMPP; no afecta al sistema. |


## Estructura

```
app/Console/Commands   comandos Artisan (smartcampus:evaluar-ia, smartcampus:exportar-eval, ia:evaluar)
app/Http/Controllers   controladores (acceso, incidencias, panel, reportes…)
app/Services           reglas de negocio (IncidenciaService, MotorIA, Estadisticas…)
app/Models, Enums      modelos y estados/prioridades
app/Policies           quién puede ver cada incidencia
database/migrations    tablas      database/seeders   roles, administrador y catálogos
evaluacion             dataset_prueba.csv (sintético) y calcular_metricas.py
resources/views        pantallas (Blade)
public/css, public/js  diseño y comportamiento
tests                  pruebas automáticas
```

## Seguridad

Consultas preparadas (Eloquent), escape automático de textos y cabecera CSP contra scripts ajenos, token CSRF en cada formulario, contraseñas cifradas, bloqueo por intentos, respuestas que no revelan si un correo existe, enlaces de correo firmados y con vencimiento, roles validados en el servidor y fotos en disco privado con verificación del contenido real.

## Trabajo en equipo (Git)

- Nunca subas `.env`, `vendor/` ni `storage/logs/`. Antes de cada commit, mira `git status`.
- Trabaja en una **rama propia** y abre un *Pull Request* hacia `main`.
- Si cambias la base de datos, hazlo con una **migración nueva**, no editando las anteriores.

## Publicarlo en un servidor

Usa `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` con tu dominio **https**, `SESSION_SECURE_COOKIE=true` y un usuario de MySQL propio (no `root`). Apunta el servidor web a la carpeta `public/`. Instala con `composer install --no-dev --optimize-autoloader`, ejecuta `php artisan migrate --force` (**nunca** `migrate:fresh`) y `php artisan config:cache`. Conserva la carpeta `storage/app/private` (fotos) y haz copias de respaldo de la base.

- Entorno local y pruebas revisadas por Janei.
