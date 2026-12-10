# 04. Reconocimiento y Auditoría Pre-Hardening

Antes de aplicar medidas de bastinado, se ejecuta una auditoría de seguridad desde la estación **Gondor (Kali Linux)** evaluando tanto la superficie de exposición de los servidores como la aplicación web **CyberShop**.

---

## 1. Preparación de Herramientas en Kali Linux

Se instalan y verifican las herramientas de auditoría de red y aplicaciones web:
* **OpenVAS / Greenbone Vulnerability Management (GVM):** Escaneo autenticado/no autenticado de CVEs y puntuación CVSS.
* **Nmap + NSE:** Enumeración exhaustiva de puertos TCP, versiones de servicios y scripts de vulnerabilidades (`default,vuln,auth,discovery,safe`).
* **OWASP ZAP & Burp Suite:** Interceptación de tráfico HTTP, arañado (*spidering*) y detección de fallos web.
* **Nikto, WhatWeb, Gobuster y SQLMap:** Fingerprinting tecnológico, enumeración de directorios y explotación automatizada de SQLi.

```bash
sudo apt update && sudo apt upgrade -y
sudo apt install gvm zaproxy -y
sudo gvm-setup
sudo gvm-check-setup
sudo gvm-start
```

![Configuración inicial de GVM / OpenVAS (credenciales sanitizadas)](../assets/images/04-analisis/p05_img01.png)
![Acceso al portal web de OpenVAS en puerto 9392](../assets/images/04-analisis/p06_img03.png)
![Verificación de versión de Nmap 7.99](../assets/images/04-analisis/p07_img01.png)

---

## 2. Escaneo de Infraestructura con OpenVAS / GVM

Creamos el grupo de objetivos `Infraestructura_TFG` incluyendo las 5 máquinas de servicio (`192.168.20.10`, `192.168.30.10`, `192.168.30.20`, `192.168.40.10` y `192.168.50.10`) y lanzamos una tarea de tipo **Full and fast**:

![Creación de Target en OpenVAS](../assets/images/04-analisis/p08_img01.png)
![Configuración de lista de puertos IANA TCP](../assets/images/04-analisis/p09_img01.png)
![Target Infraestructura_TFG guardado](../assets/images/04-analisis/p09_img02.png)
![Creación de la tarea Escaneo_Infraestructura](../assets/images/04-analisis/p09_img03.png)
![Selección de perfil Full and fast](../assets/images/04-analisis/p10_img01.png)
![Tarea creada en estado New](../assets/images/04-analisis/p10_img03.png)
![Tarea solicitada y en progreso](../assets/images/04-analisis/p10_img05.png)
![Resultados consolidados del escaneo OpenVAS](../assets/images/04-analisis/p11_img02.png)

---

## 3. Enumeración Profunda con Nmap + Scripts NSE

Ejecutamos un escaneo completo de los 65.535 puertos TCP sobre todos los nodos internos y sobre el firewall OPNsense, exportando los resultados en los tres formatos estándar (`-oA`) disponibles en `evidencias/nmap/`:

```bash
sudo nmap -Pn -A -T3 -p- --script "default,vuln,auth,discovery,safe" \
  192.168.20.10 192.168.30.10 192.168.30.20 192.168.40.10 192.168.50.10 \
  -oA Resultado_NMAP_T2.txt
```

![Ejecución del escaneo Nmap NSE contra los hosts internos](../assets/images/04-analisis/p12_img01.png)

---

## 4. Auditoría Web (OWASP ZAP, Burp Suite, SQLMap y Explotación Manual)

### 4.1 Escaneo Automatizado con OWASP ZAP y Nikto
Lanzamos un escaneo automatizado contra `http://192.168.30.10` con política *Dev Full* y *AJAX Spider*, complementado con `whatweb` y `nikto`:

![Configuración de Automated Scan en OWASP ZAP](../assets/images/04-analisis/p12_img02.png)
![Alertas de seguridad detectadas por OWASP ZAP](../assets/images/04-analisis/p13_img01.png)
![Generación de informe en OWASP ZAP](../assets/images/04-analisis/p13_img02.png)

### 4.2 Interceptación con Burp Suite y Pruebas con SQLMap
Configuramos **FoxyProxy** en el navegador para enrutar las peticiones a través de **Burp Suite** (`127.0.0.1:8080`), interceptamos la petición `POST /login.php`, la guardamos en `request.txt` y ejecutamos **SQLMap**:

```bash
sqlmap -r request.txt --batch
```

![Activación de proxy en Burp Suite](../assets/images/04-analisis/p13_img03.png)
![Selección de perfil en FoxyProxy](../assets/images/04-analisis/p14_img01.png)
![Petición POST interceptada en Burp Suite](../assets/images/04-analisis/p14_img02.png)

### 4.3 Validación Manual de Vulnerabilidades Críticas

1. **Cross-Site Scripting Reflejado (XSS):** Al introducir `<script>alert(1)</script>` en el buscador de `tienda.php`, el código JavaScript se ejecuta directamente en el navegador debido a la falta de escape HTML y ausencia de cabecera CSP:

![Explotación manual de XSS reflejado en tienda.php](../assets/images/04-analisis/p15_img03.jpg)

2. **SQL Injection (Bypass de Autenticación):** Al introducir `' OR '1'='1` en el formulario de inicio de sesión (`login.php`), se altera la lógica de la consulta SQL y se obtiene acceso autenticado sin conocer ninguna contraseña:

![Payload SQLi introducido en login.php](../assets/images/04-analisis/p16_img01.png)
![Acceso exitoso tras bypass de autenticación por SQLi](../assets/images/04-analisis/p16_img02.jpg)
