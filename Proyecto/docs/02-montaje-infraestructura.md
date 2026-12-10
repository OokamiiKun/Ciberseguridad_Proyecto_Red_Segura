# 02. Montaje de la Infraestructura y Segmentación de Red

En esta fase se prepara el servidor físico, se instala el hipervisor **Proxmox VE**, se configura la red virtual troncal (`vmbr1` *VLAN-aware*) y se despliega el firewall **OPNsense** encargado de enrutar y aislar las 5 VLANs.

---

## 1. Instalación del Hipervisor Proxmox VE

### 1.1 Especificaciones del Servidor Físico
* **Equipo:** HPE ProLiant ML350e Gen8
* **Procesador:** 24 x Intel(R) Xeon(R) CPU E5-2420 @ 1.90 GHz (2 zócalos)
* **Memoria RAM:** 64 GB

### 1.2 Creación del Medio de Instalación y Despliegue
Se descarga la ISO oficial de Proxmox VE y se graba en una unidad USB mediante **Rufus** en modo GPT / UEFI:

![Creación de USB booteable con Rufus](../assets/images/02-infra/p03_img01.png)

Tras arrancar el servidor desde el USB, seleccionamos `Install Proxmox VE (Graphical)`:

![Menú de arranque del instalador de Proxmox VE](../assets/images/02-infra/p04_img01.png)

Seleccionamos el disco destino de instalación, la zona horaria (`Europe/Madrid`) y la distribución de teclado en español:

![Selección de disco destino](../assets/images/02-infra/p05_img01.jpg)
![Selección de país y zona horaria](../assets/images/02-infra/p05_img02.jpg)

Configuramos los parámetros de red de administración inicial del nodo (`rivendel.local` con IP `192.168.12.200/24`):

![Configuración de red de gestión en Proxmox](../assets/images/02-infra/p06_img01.jpg)

Una vez finalizada la instalación, accedemos a la interfaz web de administración a través de `https://192.168.12.200:8006` e iniciamos sesión con las credenciales de `root`:

![Pantalla de instalación completada](../assets/images/02-infra/p07_img01.jpg)
![Login en Proxmox VE](../assets/images/02-infra/p08_img02.png)
![Panel principal de Proxmox VE en el nodo Rivendel](../assets/images/02-infra/p09_img01.jpg)

---

## 2. Arquitectura de Red Virtual y Despliegue de OPNsense

### 2.1 Creación del Linux Bridge (`vmbr1` VLAN-aware)
Manteniendo `vmbr0` como interfaz de salida hacia Internet (WAN), creamos un segundo *Linux Bridge* (`vmbr1`) sin dirección IP asignada y marcando la casilla **Consciente de VLAN (*VLAN aware*)**, que actuará como switch virtual troncal (802.1Q) hacia OPNsense:

![Configuración de red actual en el nodo Rivendel](../assets/images/02-infra/p10_img01.png)
![Creación del Linux Bridge vmbr1 con soporte VLAN-aware](../assets/images/02-infra/p11_img01.png)

### 2.2 Instalación de OPNsense (`Rohan`)
Creamos una máquina virtual con **2 vCPU, 4 GB de RAM y 20 GB de disco** conectada a dos tarjetas de red: `NIC1` en `vmbr0` (WAN) y `NIC2` en `vmbr1` (Trunk LAN/VLANs).

Tras completar la instalación en disco, accedemos a la consola de OPNsense y seleccionamos la opción `1) Assign interfaces`:

![Consola inicial de OPNsense](../assets/images/02-infra/p12_img02.png)

Configuramos las 5 subinterfaces VLAN (`vtnet1_vlan10` a `vtnet1_vlan50`) sobre la interfaz troncal `vtnet1`, asignando `vtnet0` como WAN y las etiquetas VLAN como interfaces opcionales (`OPT1` a `OPT5`):

![Configuración de etiquetas VLAN en consola](../assets/images/02-infra/p12_img03.png)
![Asignación de interfaces WAN, LAN y VLANs](../assets/images/02-infra/p13_img01.png)
![Resumen de interfaces asignadas en OPNsense](../assets/images/02-infra/p13_img02.png)

### 2.3 Asignación de Subredes e Interfaces Web
Conectando una máquina temporal al bridge `vmbr1`, accedemos al panel web de OPNsense (`https://192.168.1.1`) para renombrar las interfaces (`ADMIN`, `DMZ`, `INTERNAL`, `MONITORING`, `HONEYPOT`) y asignar sus puertas de enlace estáticas:

![Acceso web inicial a OPNsense](../assets/images/02-infra/p14_img02.png)
![Dashboard de OPNsense](../assets/images/02-infra/p15_img01.png)
![Asignación y renombrado de interfaces VLAN](../assets/images/02-infra/p16_img01.png)

| Interfaz | Etiqueta VLAN | Dirección Gateway | Uso |
| :--- | :---: | :--- | :--- |
| `ADMIN` | VLAN 10 | `192.168.10.1/24` | Administración y auditoría |
| `DMZ` | VLAN 20 | `192.168.20.1/24` | Reverse Proxy expuesto |
| `INTERNAL` | VLAN 30 | `192.168.30.1/24` | Servidor Web y Base de Datos |
| `MONITORING` | VLAN 40 | `192.168.40.1/24` | Plataforma SIEM (Wazuh) |
| `HONEYPOT` | VLAN 50 | `192.168.50.1/24` | Entorno señuelo (Cowrie) |

### 2.4 Configuración del Servicio DHCP (`Dnsmasq`)
Activamos **Dnsmasq DNS & DHCP** en modo autoritativo y definimos los rangos de asignación dinámica (`.100` a `.200`) para las redes internas, verificando la obtención de IP desde un cliente conectado a la VLAN 10:

![Configuración general de Dnsmasq DHCP](../assets/images/02-infra/p17_img01.png)
![Definición de rangos DHCP por VLAN](../assets/images/02-infra/p18_img01.png)
![Verificación de concesión DHCP mediante dhclient](../assets/images/02-infra/p19_img02.png)

---

## 3. Despliegue de las Máquinas Virtuales

### 3.1 Estación de Administración y Auditoría (`Gondor` - Kali Linux)
Creamos la VM `Gondor` (4 vCPU, 8 GB RAM) conectada al puente `vmbr1` con etiqueta **VLAN 10**. Durante la instalación de Kali Linux se configura el particionado con **LVM cifrado (LUKS)** y entorno de escritorio Xfce:

![Parámetros de hardware y VLAN 10 para Gondor](../assets/images/02-infra/p21_img01.png)
![Configuración de red de Gondor en VLAN 10](../assets/images/02-infra/p21_img04.png)
![Configuración de hostname en Kali Linux](../assets/images/02-infra/p22_img01.png)
![Particionado con LVM cifrado](../assets/images/02-infra/p23_img01.png)
![Selección de entorno gráfico Xfce](../assets/images/02-infra/p24_img01.png)

### 3.2 Plantilla Base Ubuntu Server (`Mordor`) y Clonación de Nodos
Instalamos **Ubuntu Server 24.04 LTS** con servicio OpenSSH habilitado para `Mordor` (asignado a la **VLAN 20**) y configuramos Netplan para obtener dirección por DHCP inicialmente:

![Instalación de Ubuntu Server](../assets/images/02-infra/p25_img01.png)
![Resumen de almacenamiento LVM en Ubuntu Server](../assets/images/02-infra/p26_img01.png)
![Asignación de VLAN 20 en interfaz de red de Mordor](../assets/images/02-infra/p27_img02.png)

A partir de esta instalación base se clonan el resto de servidores (`Eriador`, `Rhovanion`, `Beleriand` y `Rhûn`), asignando a cada uno su etiqueta VLAN correspondiente en Proxmox y regenerando su identidad única en el sistema:

```bash
sudo hostnamectl set-hostname <nuevo-hostname>
sudo rm /etc/machine-id
sudo systemd-machine-id-setup
```

### 3.3 Topología Lógica Desplegada

![Diagrama lógico final de la red segmentada](../assets/images/02-infra/p28_img01.png)
