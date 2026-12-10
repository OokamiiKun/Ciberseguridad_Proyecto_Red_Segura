# 01. Presentación y Arquitectura del Proyecto

## 1. Introducción y Objetivos

### 1.1 Objetivo General
Diseñar, desplegar y bastinar una infraestructura web empresarial basada en **segmentación de red (VLANs)**, **virtualización** y **hardening de sistemas**, protegiendo una aplicación web frente a accesos no autorizados, explotación de vulnerabilidades y movimiento lateral, garantizando la confidencialidad, integridad y disponibilidad de los datos alojados.

### 1.2 Objetivos Específicos
* Diseñar una arquitectura segmentada mediante máquinas virtuales independientes para aislar cada capa de servicio.
* Implementar un firewall perimetral con **OPNsense** para filtrar y controlar todo el tráfico inter-VLAN.
* Desplegar una **DMZ** (zona desmilitarizada) para aislar los servicios expuestos frente a redes internas.
* Separar el servidor web, el servidor de bases de datos, el SIEM y el honeypot en nodos independientes.
* Aplicar técnicas de *hardening* en servidores Linux (SSH por clave pública, deshabilitación de `root`, *sysctl*, cabeceras HTTP seguras, Fail2Ban).
* Auditar el código fuente y el despliegue de la aplicación web (*CyberShop*) bajo criterios **OWASP Top 10** (SQLi, XSS, gestión de sesiones).
* Centralizar la recolección de logs y detección de intrusiones mediante **Wazuh SIEM** y un honeypot **Cowrie**.

### 1.3 Escenario y Alcance
El proyecto simula el encargo de una empresa que necesita publicar su aplicación web de comercio electrónico (*CyberShop*) en Internet partiendo de una máquina de desarrollo sin medidas de seguridad. El alcance cubre la planificación de red, despliegue del hipervisor, puesta en marcha de servicios, auditoría de vulnerabilidades pre-hardening, aplicación de contramedidas y validación final.

---

## 2. Arquitectura General y Principios de Diseño

La infraestructura se fundamenta en el principio de **Defensa en Profundidad** y **Denegación por Defecto**, asegurando que el compromiso de un componente expuesto no permita comprometer los activos internos críticos.

### 2.1 Flujo de Comunicación

```text
Internet (WAN)
      │
      ▼
┌─────────────────────┐
│  OPNsense Firewall  │  (Rohan - Enrutamiento y filtrado inter-VLAN)
└──────────┬──────────┘
           │
     ┌─────┴─────┐
     ▼           ▼
┌─────────┐ ┌──────────┐
│  Proxy  │ │ Honeypot │  (VLAN 20 DMZ / VLAN 50 Deception)
│ (Nginx) │ │ (Cowrie) │
└────┬────┘ └──────────┘
     │
     ▼
┌─────────────────────┐
│    Servidor Web     │  (Eriador - VLAN 30 Internal)
│   (Apache + PHP)    │
└──────────┬──────────┘
           │ (Solo puerto 3306/TCP)
           ▼
┌─────────────────────┐
│    Base de Datos    │  (Rhovanion - VLAN 30 Internal)
│      (MariaDB)      │
└─────────────────────┘
```

### 2.2 Zonas de Seguridad y Segmentación VLAN

| Segmento / VLAN | Red Asignada | Función y Política de Seguridad |
| :--- | :--- | :--- |
| **WAN** | Externa | Tráfico no confiable procedente de Internet; filtrado estricto en perímetro. |
| **VLAN 10 (ADMIN)** | `192.168.10.0/24` | Estación de administración y auditoría (*Gondor*). Único origen autorizado para gestión SSH y paneles web. |
| **VLAN 20 (DMZ)** | `192.168.20.0/24` | Aloja el Reverse Proxy (*Mordor*). Solo puede comunicarse con el servidor web interno por HTTP/HTTPS. |
| **VLAN 30 (INTERNAL)** | `192.168.30.0/24` | Aloja el Servidor Web (*Eriador*) y la Base de Datos (*Rhovanion*). Sin acceso directo desde Internet. |
| **VLAN 40 (MONITORING)** | `192.168.40.0/24` | Servidor SIEM (*Beleriand*). Recibe eventos de los agentes (puertos `1514/UDP` y `1515/TCP`). |
| **VLAN 50 (HONEYPOT)** | `192.168.50.0/24` | Entorno aislado de decepción (*Rhûn*). Bloqueado hacia redes internas y salida a Internet. |

---

## 3. Especificación de Recursos Virtualizados

Todas las máquinas virtuales se despliegan sobre el hipervisor **Proxmox VE 9.1.1** (nodo `rivendel`):

| Máquina Virtual | Hostname | Rol Principal | Software Base | vCPU | RAM | Disco |
| :--- | :--- | :--- | :--- | :---: | :---: | :---: |
| **Firewall / Router** | `Rohan` | Perímetro, NAT y VLANs | OPNsense 26.1 | 2 | 4 GB | 20 GB |
| **Reverse Proxy** | `Mordor` | Terminación TLS y proxy | Ubuntu + Nginx | 1 | 2 GB | 20 GB |
| **Web Server** | `Eriador` | Backend PHP de la tienda | Ubuntu + Apache2 | 2 | 4 GB | 40 GB |
| **Database Server** | `Rhovanion` | Persistencia de datos | Ubuntu + MariaDB | 2 | 4 GB | 50 GB |
| **SIEM / Monitoring** | `Beleriand` | Logs, alertas e integridad | Ubuntu + Wazuh | 4 | 8 GB | 20 GB |
| **Honeypot** | `Rhûn` | Señuelo SSH/Telnet | Ubuntu + Cowrie | 1 | 2 GB | 20 GB |
| **Administración** | `Gondor` | Gestión y pentesting | Kali Linux 2026.1 | 4 | 8 GB | 20 GB |

---

## 4. Stack Tecnológico y Metodología

### 4.1 Herramientas Empleadas
* **Virtualización y Red:** Proxmox VE 9.1.1, OPNsense, Nginx.
* **Defensa y Monitorización:** Wazuh SIEM (Manager, Indexer, Dashboard), Cowrie Honeypot, Fail2Ban, Auditd, UFW.
* **Auditoría Ofensiva y Análisis:** Nmap + NSE, OpenVAS / Greenbone (GVM), OWASP ZAP, Burp Suite, Nikto, Gobuster, SQLMap, WhatWeb.

### 4.2 Metodología Incremental en 7 Fases
1. **Análisis y planificación:** Definición de requisitos, topología y matriz de riesgos.
2. **Preparación del hipervisor:** Instalación de Proxmox VE y creación del *bridge* `vmbr1` con soporte *VLAN-aware*.
3. **Despliegue de infraestructura:** Configuración de OPNsense, VLANs, DHCP y aprovisionamiento de las 6 VMs.
4. **Auditoría Pre-Hardening:** Escaneo de red, detección de CVEs y explotación controlada de la aplicación web.
5. **Hardening y securización:** Aplicación de ACLs inter-VLAN, PKI interna (HTTPS), claves SSH `Ed25519`, MFA y script de bastinado.
6. **Monitorización y validación:** Despliegue de agentes Wazuh en todos los nodos y verificación de alertas.
7. **Documentación técnica:** Consolidación de evidencias, informes y recomendaciones.
