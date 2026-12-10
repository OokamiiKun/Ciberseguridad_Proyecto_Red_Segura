# 05. Informe Técnico de Auditoría y Análisis de Vulnerabilidades

Este documento consolida los resultados obtenidos tras el análisis de red, firewall y aplicación web en el estado inicial (**Pre-Hardening**), clasificando cada hallazgo por criticidad, impacto y remediación recomendada.

---

## 1. Resumen Ejecutivo de Hallazgos

El escaneo de vulnerabilidades con **OpenVAS/GVM** (disponible íntegramente en `evidencias/reporte-openvas.pdf`) y **Nmap NSE** reveló un total de **31 hallazgos relevantes** distribuidos entre los nodos de la infraestructura, sumados a las vulnerabilidades críticas detectadas en el código fuente de la aplicación web **CyberShop** y la exposición administrativa de **OPNsense**:

| Host / Activo | IP | Críticas | Altas | Medias | Bajas | Observaciones Clave |
| :--- | :--- | :---: | :---: | :---: | :---: | :--- |
| **Mordor** (DMZ) | `192.168.20.10` | 0 | 0 | 0 | 3 | SSH con MACs débiles (`umac-64`), timestamps ICMP/TCP |
| **Eriador** (Web) | `192.168.30.10` | 0 | 0 | 0 | 3 | Apache 2.4.58 sin cabeceras de seguridad ni HTTPS |
| **Rhovanion** (BBDD) | `192.168.30.20` | 0 | 0 | 0 | 3 | Puerto `3306/TCP` alcanzable a nivel de red entre VLANs |
| **Beleriand** (SIEM) | `192.168.40.10` | 0 | 1 | 1 | 3 | `ossec-authd` (`1515/TCP`) expuesto sin restricción de origen |
| **Rhûn** (Honeypot) | `192.168.50.10` | 9 | 2 | 2 | 4 | Servicio señuelo Cowrie (`2222/TCP`) vulnerable intencionadamente |
| **Rohan** (Firewall) | `192.168.12.127` | 0 | 1 | 3 | 0 | Panel web expuesto por HTTP, certificado autofirmado, sin MFA |
| **CyberShop** (Web) | `192.168.30.10` | 2 | 1 | 3 | 1 | SQLi en Login y Buscador, XSS reflejado, credenciales en código |

---

## 2. Análisis por Segmento de Infraestructura

### 2.1 Nodos Productivos (`Mordor`, `Eriador`, `Rhovanion`)
En los servidores base Ubuntu 24.04 se detectaron tres debilidades recurrentes de severidad **Baja** que facilitan el reconocimiento y *fingerprinting* previo a un ataque:
* **Weak MAC Algorithms Supported (SSH - `22/TCP`):** Soporte activo para algoritmos `umac-64@openssh.com` y `umac-64-etm@openssh.com`, además de autenticación mediante contraseña habilitada (`PasswordAuthentication yes`).
* **ICMP Timestamp Reply Information Disclosure (`CVE-1999-0524`):** Respuesta a paquetes ICMP Type 13 permitiendo inferir la hora interna del sistema.
* **TCP Timestamps Information Disclosure (RFC 1323 / RFC 7323):** Permite calcular el *uptime* exacto del servidor.

### 2.2 Plataforma SIEM (`Beleriand` - VLAN 40)
* **Unprotected OSSEC/Wazuh `ossec-authd` (`1515/TCP`) [Criticidad: Alta - CVSS 7.5]:** El servicio de registro de agentes permite conexiones desde segmentos no restringidos si el firewall no filtra el origen, lo que permitiría registrar agentes falsos o saturar el SIEM.
* **SSL/TLS Renegotiation DoS (`CVE-2011-1473`, `CVE-2011-5094`) [Criticidad: Media - CVSS 5.0]:** Posibilidad de renegociación TLS iniciada por el cliente.

### 2.3 Honeypot (`Rhûn` - VLAN 50)
* **Servicios vulnerables en puerto `2222/TCP` [Criticidad: Controlada]:** OpenVAS reporta 9 hallazgos críticos (credenciales por defecto simuladas y firma de versión expuesta asociada a `CVE-2024-6387` *regreSSHion*). Dado que su propósito es atraer atacantes y capturar indicadores de compromiso (IoCs), estas vulnerabilidades **no se parchan**, sino que se mitiga el riesgo mediante **aislamiento total en OPNsense** para impedir cualquier movimiento lateral hacia VLANs internas o salida a Internet.

### 2.4 Firewall Perimetral (`Rohan` - OPNsense)
El escaneo Nmap sobre OPNsense detectó abiertos los puertos `53/TCP` (Unbound DNS), `80/TCP` (HTTP), `443/TCP` (HTTPS) y `53053/TCP`:
* **Exposición de la interfaz administrativa [Alta]:** Accesible desde redes no administrativas y sin autenticación multifactor (MFA).
* **Certificado TLS autofirmado y ausencia de HSTS [Media]:** Genera advertencias de confianza en el navegador y permite ataques de degradación (*downgrade*).
* **Divulgación de versión DNS Unbound `1.24.2` [Media]:** Respuesta activa a consultas `NSID` / `version.bind`.

---

## 3. Auditoría de Código Fuente de la Aplicación Web (`CyberShop`)

La revisión manual de los archivos alojados en `src-vulnerable/` confirmó fallos críticos explotables de forma remota:

### 3.1 SQL Injection en Autenticación (`src-vulnerable/login.php`) — Crítica (CVSS 9.8)
Las variables `$_POST['usuario']` y `$_POST['password']` se concatenan directamente en la consulta SQL sin sanitización ni consultas preparadas:

```php
// Código vulnerable en login.php (líneas 5-8)
$user = $_POST['usuario'];
$pass = $_POST['password'];
$query = "SELECT * FROM usuarios WHERE nombre = '$user' AND password = '$pass'";
$result = mysqli_query($conn, $query);
```

* **Vector de explotación:** Introducir `' OR '1'='1` en el campo usuario evade la comprobación de contraseña e inicia sesión automáticamente.
* **Remediación:** Emplear **Prepared Statements** (`$conn->prepare()`) y almacenar contraseñas mediante `password_hash()` / `password_verify()`.

### 3.2 SQL Injection en Buscador (`src-vulnerable/tienda.php`) — Crítica (CVSS 9.1)
El parámetro `GET` `buscar` se inserta sin filtrar dentro de una cláusula `LIKE`:

```php
// Código vulnerable en tienda.php (líneas 65-69)
$busqueda = isset($_GET['buscar']) ? $_GET['buscar'] : '';
$query = "SELECT * FROM productos WHERE nombre LIKE '%$busqueda%'";
$result = mysqli_query($conn, $query);
```

* **Remediación:** Utilizar parámetros vinculados (`bind_param("s", $search)`) y restringir los permisos del usuario `db_user` en MariaDB únicamente a operaciones `SELECT`.

### 3.3 Cross-Site Scripting Reflejado (`src-vulnerable/tienda.php`) — Alta (CVSS 8.0)
Cuando una búsqueda no arroja resultados, la aplicación imprime el valor del parámetro `buscar` directamente en el DOM HTML:

```php
// Código vulnerable en tienda.php (línea 96)
echo "<div class='col-12 text-center py-5'><h3>No hay resultados para '$busqueda'</h3></div>";
```

* **Vector de explotación:** `http://192.168.30.10/tienda.php?buscar=<script>alert(1)</script>`.
* **Remediación:** Escapar toda salida dinámica con `htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8')` y configurar la cabecera `Content-Security-Policy`.

### 3.4 Credenciales Hardcodeadas y Gestión Insegura de Sesiones — Media-Alta
* **Credenciales en código fuente:** La cadena `mysqli_connect("192.168.30.20", "db_user", "password123", "tfg_db")` aparece repetida en texto claro en `login.php` y `tienda.php`. Deben trasladarse a variables de entorno (`.env`) fuera del directorio web público.
* **Cabeceras y Cookies (Nikto):** El análisis de Nikto (`evidencias/analisis_web.txt`) confirmó la ausencia de `Strict-Transport-Security`, `Content-Security-Policy`, `X-Content-Type-Options`, `Referrer-Policy`, divulgación de inodos vía `ETag` (`CVE-2003-1418`) y creación de la cookie `PHPSESSID` sin los atributos `HttpOnly` ni `Secure`.
