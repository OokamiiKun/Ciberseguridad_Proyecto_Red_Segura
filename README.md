# Diseño, Auditoría y Hardenización de Infraestructura Web Segmentada

Proyecto integral de ciberseguridad defensiva y ofensiva (**Purple Team**) desplegado sobre **Proxmox VE**. Abarca desde el diseño de una red segmentada en 5 VLANs gestionada por **OPNsense**, hasta la auditoría pre-hardening de una aplicación web vulnerable (*CyberShop TFG*) y el bastinado completo de sistemas, comunicaciones y monitorización SIEM con **Wazuh** y Honeypot **Cowrie**.

---

## Arquitectura de Red y Segmentación VLAN

El entorno virtualizado se asienta sobre un hipervisor **Proxmox VE** con un *Linux Bridge* (`vmbr1`) configurado en modo *VLAN-aware* y enrutado centralmente por **OPNsense (Rohan)**.

```text
                        [ Internet / WAN ]
                                │
                            [ vmbr0 ]
                                │
                    ┌───────────┴───────────┐
                    │   OPNsense (Rohan)    │
                    │  Firewall / Router    │
                    └───────────┬───────────┘
                                │ (vmbr1 - Trunk 802.1Q)
     ┌──────────────┬───────────┴───┬───────────────┬──────────────┐
     ▼              ▼               ▼               ▼              ▼
┌─────────┐   ┌──────────┐   ┌─────────────┐   ┌─────────┐   ┌──────────┐
│ VLAN 10 │   │ VLAN 20  │   │   VLAN 30   │   │ VLAN 40 │   │ VLAN 50  │
│  ADMIN  │   │   DMZ    │   │  INTERNAL   │   │   SIEM  │   │ HONEYPOT │
└────┬────┘   └────┬─────┘   └──────┬──────┘   └────┬────┘   └────┬─────┘
     │             │                │               │             │
  Gondor        Mordor           Eriador         Beleriand       Rhûn
 (Kali)      (Nginx Proxy)     (Apache/PHP)       (Wazuh)      (Cowrie)
                                    │
                                Rhovanion
                                (MariaDB)
```

### Inventario de Máquinas Virtuales

| VLAN | Subred | Hostname | IP Asignada | Sistema Operativo | Rol / Servicios |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Trunk** | `192.168.12.0/24` | **Rohan** | `.127` / `.217` | FreeBSD (OPNsense) | Firewall perimetral, enrutamiento inter-VLAN, DHCP y CA interna |
| **VLAN 10** | `192.168.10.0/24` | **Gondor** | DHCP (`.10`) | Kali Linux 2026.1 | Estación de administración y auditoría ofensiva |
| **VLAN 20** | `192.168.20.0/24` | **Mordor** | `192.168.20.10` | Ubuntu Server 24.04 | Reverse Proxy (Nginx) en zona DMZ |
| **VLAN 30** | `192.168.30.0/24` | **Eriador** | `192.168.30.10` | Ubuntu Server 24.04 | Servidor Web (Apache 2.4.58 + PHP) |
| **VLAN 30** | `192.168.30.0/24` | **Rhovanion** | `192.168.30.20` | Ubuntu Server 24.04 | Servidor de Base de Datos (MariaDB 10.11) |
| **VLAN 40** | `192.168.40.0/24` | **Beleriand** | `192.168.40.10` | Ubuntu Server 24.04 | SIEM y Monitorización centralizada (Wazuh) |
| **VLAN 50** | `192.168.50.0/24` | **Rhûn** | `192.168.50.10` | Ubuntu Server 24.04 | Honeypot SSH/Telnet (Cowrie) |

---

## Fases del Proyecto (Documentación)

1. **[01 - Presentación y Objetivos](docs/01-presentacion-proyecto.md):** Alcance, requisitos y diseño teórico de defensa en profundidad.
2. **[02 - Montaje de Infraestructura](docs/02-montaje-infraestructura.md):** Instalación de Proxmox VE, creación de bridge VLAN-aware y despliegue de OPNsense.
3. **[03 - Preparación de Máquinas y Servicios](docs/03-preparacion-maquinas.md):** Despliegue de Nginx, Apache/PHP, MariaDB, Wazuh SIEM y Cowrie Honeypot.
4. **[04 - Reconocimiento y Auditoría Pre-Hardening](docs/04-reconocimiento-analisis.md):** Escaneos con OpenVAS, Nmap NSE, Nikto, OWASP ZAP, Burp Suite y SQLMap.
5. **[05 - Análisis de Vulnerabilidades](docs/05-analisis-vulnerabilidades.md):** Informe técnico de hallazgos, CVEs y revisión de código fuente PHP.
6. **[06 - Hardenización del Sistema](docs/06-hardenizacion-sistema.md):** Reglas estrictas inter-VLAN, PKI/HTTPS interno, SSH con Ed25519, MFA, agentes Wazuh y script automatizado.

---

## Resumen de Vulnerabilidades Detectadas (Pre-Hardening)

| Categoría | Hallazgo / CVE | Vector / Evidencia | Mitigación Aplicada |
| :--- | :--- | :--- | :--- |
| **Inyección SQL** | Bypass de autenticación en `login.php` y buscador en `tienda.php` | Concatenación directa (`' OR '1'='1`) en `mysqli_query` | Consultas preparadas (*Prepared Statements*) y hashing de contraseñas |
| **XSS Reflejado** | Ejecución JS en parámetro `buscar` (`tienda.php`) | `<script>alert(1)</script>` reflejado sin escapar | Sanitización con `htmlspecialchars()` y cabecera `Content-Security-Policy` |
| **Cabeceras y Cookies** | Ausencia de CSP, HSTS, `X-Frame-Options` y `HttpOnly` | Detectado por Nikto y OWASP ZAP en puerto `80/TCP` | Configuración de `security-headers.conf` y `session.cookie_httponly = On` |
| **Red y Control de Acceso** | Movimiento lateral permitido entre VLANs | Reglas permisivas iniciales en OPNsense y acceso a BBDD | ACLs estrictas por puerto/IP; bloqueo de acceso directo a `192.168.30.20:3306` |
| **Servicios y Cifrado** | Administración por HTTP y SSH con contraseña | Panel OPNsense sin certificado de confianza y `PasswordAuthentication yes` | Creación de Root CA propia (`TFG-ROOT-CA`), HTTPS obligatorio y claves `Ed25519` |
| **Firmware / Gestión** | Interfaz HP iLO 4 desactualizada (v1.30) | Exposición de panel de gestión fuera de banda | Actualización de firmware de iLO 4 a versión v2.82 |

---

## Estructura del Repositorio

```text
├── README.md
├── .gitignore
├── docs/                  # Guías paso a paso en Markdown con capturas
├── assets/images/         # Evidencias gráficas organizadas por fase (sanitizadas OPSEC)
├── scripts/               # Script Bash de bastinado automatizado (hardening.sh)
├── src-vulnerable/        # Código PHP de la aplicación auditada (CyberShop)
├── evidencias/            # Salidas crudas de Nmap (.nmap/.xml/.gnmap), Nikto y reporte OpenVAS
└── pdf-originales/        # Documentos originales en PDF de respaldo
```
