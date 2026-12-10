# 06. Hardenización de la Infraestructura y Sistemas

Para mitigar los riesgos identificados en la fase de auditoría, se aplican controles de seguridad por capas sobre el firewall perimetral, las comunicaciones internas, los servidores Linux, la monitorización SIEM y el hardware de gestión remota.

---

## 1. Segmentación Estricta y Reglas Firewall en OPNsense

Se sustituyen las reglas permisivas iniciales por listas de control de acceso (ACLs) basadas en el **principio de mínimo privilegio** para bloquear cualquier movimiento lateral entre VLANs:

### 1.1 VLAN 10 — Administración (`Gondor`)
* Se autoriza acceso SSH (`22/TCP`) y gestión web (`80/443/5601`) exclusivamente desde la IP de administración (`192.168.10.10`) hacia los nodos autorizados.
* Se **bloquea explícitamente** el acceso directo al puerto `3306/TCP` de la base de datos (`192.168.30.20`).

![Reglas de Firewall para VLAN 10 ADMIN](../assets/images/06-hardening/p04_img01.png)

### 1.2 VLAN 20 — DMZ (`Mordor`)
* El Reverse Proxy solo puede iniciar conexiones hacia el servidor web interno (`192.168.30.10`) por los puertos `80/TCP` y `443/TCP`, además de reportar telemetría al SIEM (`1514/UDP` y `1515/TCP`).
* Se bloquea cualquier conexión desde la DMZ hacia la base de datos (`192.168.30.20`) y hacia la red de Honeypot.

![Reglas de Firewall para VLAN 20 DMZ](../assets/images/06-hardening/p04_img02.png)

### 1.3 VLAN 30 — Red Interna (`Eriador` y `Rhovanion`)
* Únicamente el servidor web (`192.168.30.10`) tiene permitido conectar con el servidor MariaDB (`192.168.30.20`) en el puerto `3306/TCP`.
* Se bloquea el tráfico SSH lateral entre el servidor web y el servidor de base de datos, así como el acceso directo desde la WAN.

![Reglas de Firewall para VLAN 30 INTERNAL](../assets/images/06-hardening/p05_img01.png)

### 1.4 VLAN 40 (`Beleriand` SIEM) y VLAN 50 (`Rhûn` Honeypot)
* **Monitoring:** Solo recibe tráfico de agentes en `1514/UDP` y `1515/TCP`, y acceso HTTPS (`443/5601`) desde `ADMIN`.
* **Honeypot:** Se bloquea su salida a Internet y cualquier acceso hacia redes internas, permitiéndole únicamente enviar registros al servidor Wazuh (`192.168.40.10`).

![Reglas de Firewall para VLAN 40 MONITORING](../assets/images/06-hardening/p05_img02.png)
![Reglas de Firewall para VLAN 50 HONEYPOT](../assets/images/06-hardening/p05_img03.png)

---

## 2. Infraestructura de Clave Pública (PKI) Interna y HTTPS

Para eliminar el uso de HTTP en claro y los avisos de certificados autofirmados en el panel de OPNsense:
1. Creamos una Autoridad de Certificación interna (`TFG-CA` / `TFG-ROOT-CA`) con clave **RSA-4096** y algoritmo **SHA-512** en *System → Trust → Authorities*.
2. Emitimos un certificado de servidor (`OPNsense-HTTPS`) firmado por `TFG-CA` y lo asignamos en *System → Settings → Administration* forzando **HTTPS**.
3. Exportamos el certificado raíz e importamos `TFG-ROOT-CA` en el almacén de confianza del navegador en la estación administrativa.

![Creación de Autoridad Certificadora interna TFG-CA](../assets/images/06-hardening/p06_img02.png)
![Emisión de certificado de servidor OPNsense-HTTPS](../assets/images/06-hardening/p07_img02.png)
![Aplicación del certificado HTTPS en la administración de OPNsense](../assets/images/06-hardening/p08_img02.png)
![Descarga del certificado raíz desde OPNsense](../assets/images/06-hardening/p08_img03.png)
![Importación de TFG-ROOT-CA en el navegador](../assets/images/06-hardening/p09_img02.png)
![Conexión HTTPS verificada sin advertencias de seguridad](../assets/images/06-hardening/p09_img03.png)

---

## 3. Autenticación SSH mediante Claves Criptográficas (`Ed25519`)

Generamos un par de claves de curva elíptica **Ed25519** en la estación administrativa `Gondor`, desplegamos la clave pública en todos los servidores mediante `ssh-copy-id` y deshabilitamos el acceso con contraseña (`PasswordAuthentication no`) y el login directo de `root` (`PermitRootLogin no`):

```bash
ssh-keygen -t ed25519 -C "admin@gondor"
ssh-copy-id administrador@192.168.20.10
```

![Generación de par de claves Ed25519 en Gondor](../assets/images/06-hardening/p10_img02.png)
![Despliegue de clave pública en servidores mediante ssh-copy-id](../assets/images/06-hardening/p11_img02.png)

---

## 4. Script Automatizado de Hardening para Servidores Ubuntu

Se desarrolló el script [`scripts/hardening.sh`](../scripts/hardening.sh) para estandarizar el bastinado en los nodos Linux de la infraestructura, aplicando:
* Actualización de parches del sistema operativo y activación de `unattended-upgrades`.
* Instalación y habilitación de **Auditd** (auditoría de eventos críticos) y **Fail2Ban** (mitigación de fuerza bruta).
* Endurecimiento de `sshd_config` (`PermitRootLogin no`, `PasswordAuthentication no`, `X11Forwarding no`, `MaxAuthTries 3`, timeouts de inactividad).
* Bastinado de **Apache2** (`ServerTokens Prod`, `ServerSignature Off`, `TraceEnable Off`) e inyección de cabeceras HTTP seguras (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Content-Security-Policy`).
* Bastinado de **PHP** (`expose_php = Off`, `display_errors = Off`, `session.cookie_httponly = On`, `session.cookie_secure = On`, `allow_url_include = Off`).
* Endurecimiento de red a nivel de Kernel mediante `sysctl` (protección contra *IP spoofing* con `rp_filter=1`, bloqueo de redirecciones ICMP, *SYN cookies* y registro de paquetes *martians*).
* Desactivación de servicios innecesarios (`avahi-daemon`), permisos estrictos en `/etc/shadow` (`640`) y persistencia de logs en `systemd-journald`.

![Permisos de ejecución del script Hardening.sh](../assets/images/06-hardening/p19_img01.jpg)
![Ejecución del script de bastinado en servidor](../assets/images/06-hardening/p19_img02.jpg)
![Confirmación de hardening completado](../assets/images/06-hardening/p19_img03.jpg)

---

## 5. Creación de Usuario Administrativo con MFA (TOTP) en OPNsense

Para evitar el uso cotidiano de la cuenta `root`, se crea un usuario nominal (`Alexander`) perteneciente al grupo `admins` con autenticación multifactor basada en tiempo (**TOTP / Google Authenticator**):

![Creación de usuario administrativo nominal en OPNsense](../assets/images/06-hardening/p20_img02.png)
![Configuración de privilegios y semilla OTP (sanitizada OPSEC)](../assets/images/06-hardening/p21_img01.jpg)

---

## 6. Despliegue de Agentes Wazuh SIEM en Toda la Infraestructura

Se instala y registra el agente de **Wazuh** apuntando al Manager (`192.168.40.10`) en todos los nodos (`gondor`, `mordor`, `eriador`, `rhovanion` y `rhun`), logrando una cobertura de monitorización del **100 %**:

```bash
wget https://packages.wazuh.com/4.x/apt/pool/main/w/wazuh-agent/wazuh-agent_4.8.2-1_amd64.deb
sudo WAZUH_MANAGER='192.168.40.10' dpkg -i ./wazuh-agent_4.8.2-1_amd64.deb
sudo systemctl enable --now wazuh-agent
```

![Descarga del paquete agente de Wazuh](../assets/images/06-hardening/p21_img03.jpg)
![Instalación y vinculación con el Manager 192.168.40.10](../assets/images/06-hardening/p21_img04.jpg)
![Panel de Wazuh mostrando los 5 agentes activos al 100%](../assets/images/06-hardening/p22_img02.png)

---

## 7. Actualización de Firmware de Gestión Fuera de Banda (HP iLO 4)

Finalmente, a nivel de hardware del servidor físico HPE ProLiant, se detectó que la interfaz de gestión remota **iLO 4** ejecutaba una versión obsoleta (`v1.30`), procediendo a su actualización a la versión `v2.82` para mitigar vulnerabilidades conocidas en el controlador BMC:

![Interfaz HP iLO 4 en versión vulnerable 1.30](../assets/images/06-hardening/p23_img01.jpg)
![Carga del paquete de actualización de firmware iLO 4](../assets/images/06-hardening/p23_img02.png)
![Verificación de firmware iLO 4 actualizado a versión 2.82](../assets/images/06-hardening/p23_img03.png)
