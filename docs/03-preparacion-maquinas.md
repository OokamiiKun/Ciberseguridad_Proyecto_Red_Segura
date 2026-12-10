# 03. Preparación de Máquinas y Despliegue de Servicios

En esta fase se asignan direcciones IP estáticas mediante **Netplan** a cada nodo de servidor y se despliegan los servicios correspondientes a cada segmento de red: Reverse Proxy, Servidor Web, Base de Datos, SIEM y Honeypot.

---

## 1. Reverse Proxy en DMZ (`Mordor` - `192.168.20.10`)

Configuramos la interfaz de red `ens18` con dirección estática en la VLAN 20 (`192.168.20.10/24`), actualizamos el sistema e instalamos **Nginx**:

```bash
sudo apt update -y && sudo apt upgrade -y
sudo apt install nginx -y
systemctl status nginx
```

![Configuración Netplan en Mordor](../assets/images/03-maquinas/p03_img02.png)
![Verificación de conectividad a Internet](../assets/images/03-maquinas/p03_img04.png)
![Estado del servicio Nginx activo](../assets/images/03-maquinas/p04_img03.png)
![Comprobación de acceso web desde Gondor](../assets/images/03-maquinas/p04_img05.jpg)

---

## 2. Servidor Web (`Eriador` - `192.168.30.10`)

Asignamos la IP fija `192.168.30.10/24` en la VLAN 30 e instalamos **Apache2**, **PHP** y el conector **php-mysql** (separando la base de datos en un servidor independiente):

```bash
sudo apt install apache2 php libapache2-mod-php php-mysql mariadb-client -y
sudo chown -R www-data:www-data /var/www/html/
sudo chmod -R 755 /var/www/html/
```

Desplegamos los archivos fuente de la aplicación **CyberShop TFG** (`tienda.php`, `login.php`, `carrito.php`, `ver_carrito.php`, `limpiar.php`, `logout.php`) y verificamos la carga inicial desde la red administrativa:

![Configuración IP estática en Eriador](../assets/images/03-maquinas/p05_img02.png)
![Archivos desplegados en /var/www/html](../assets/images/03-maquinas/p06_img02.png)
![Vista inicial de CyberShop TFG](../assets/images/03-maquinas/p06_img04.png)

---

## 3. Servidor de Base de Datos (`Rhovanion` - `192.168.30.20`)

Configuramos la IP fija `192.168.30.20/24` en la VLAN 30 e instalamos **MariaDB Server**. Exportamos la base de datos `tfg_db` desde la máquina de origen (`isengard`) y la importamos en `Rhovanion`:

```bash
# Volcado e importación de la base de datos
mysqldump -u root -p tfg_db > tfg_db.sql
scp tfg_db.sql administrador@192.168.30.20:/home/administrador
sudo mysql -e "CREATE DATABASE tfg_db;"
sudo mysql tfg_db < tfg_db.sql
```

Creamos el usuario de aplicación restringido únicamente a la IP del servidor web (`192.168.30.10`) y configuramos `bind-address = 192.168.30.20` en `/etc/mysql/mariadb.conf.d/50-server.cnf`:

```sql
CREATE USER 'db_user'@'192.168.30.10' IDENTIFIED BY 'password123';
GRANT ALL PRIVILEGES ON tfg_db.* TO 'db_user'@'192.168.30.10';
FLUSH PRIVILEGES;
```

![Configuración de red en Rhovanion](../assets/images/03-maquinas/p07_img02.png)
![Transferencia del dump SQL mediante SCP](../assets/images/03-maquinas/p08_img02.jpg)
![Verificación de tablas importadas en MariaDB](../assets/images/03-maquinas/p09_img01.png)
![Actualización de cadena de conexión en archivos PHP](../assets/images/03-maquinas/p09_img03.png)
![Creación de usuario MySQL restringido por IP](../assets/images/03-maquinas/p10_img01.png)
![Tienda CyberShop conectada a MariaDB mostrando catálogo](../assets/images/03-maquinas/p10_img04.jpg)

---

## 4. Servidor de Monitorización / SIEM (`Beleriand` - `192.168.40.10`)

Configuramos `192.168.40.10/24` en la VLAN 40 y desplegamos la plataforma **Wazuh** (Manager, Indexer y Dashboard) mediante su instalador oficial automatizado:

```bash
curl -sO https://packages.wazuh.com/4.7/wazuh-install.sh
sudo chmod +x wazuh-install.sh
sudo ./wazuh-install.sh -a
```

Verificamos que los tres servicios principales (`wazuh-manager`, `wazuh-indexer` y `wazuh-dashboard`) estén operativos y accedemos al panel web en `https://192.168.40.10`:

![Configuración Netplan en Beleriand](../assets/images/03-maquinas/p11_img01.png)
![Descarga del instalador de Wazuh](../assets/images/03-maquinas/p12_img01.png)
![Instalación completada de Wazuh (credenciales sanitizadas)](../assets/images/03-maquinas/p12_img04.png)
![Estado activo de wazuh-manager](../assets/images/03-maquinas/p13_img02.png)
![Estado activo de wazuh-dashboard](../assets/images/03-maquinas/p14_img01.png)
![Estado activo de wazuh-indexer](../assets/images/03-maquinas/p14_img03.png)
![Interfaz web principal de Wazuh SIEM](../assets/images/03-maquinas/p15_img01.png)

---

## 5. Honeypot SSH/Telnet (`Rhûn` - `192.168.50.10`)

Asignamos la IP `192.168.50.10/24` en la VLAN 50 y desplegamos **Cowrie** bajo un usuario sin privilegios (`cowrie`) y un entorno virtual de Python aislado para capturar intentos de intrusión y comandos maliciosos:

```bash
sudo apt install git python3-venv libssl-dev libffi-dev build-essential python3-minimal authbind -y
sudo adduser --disabled-password cowrie
sudo su - cowrie
git clone https://github.com/cowrie/cowrie
cd cowrie && python3 -m venv cowrie-env
source cowrie-env/bin/activate
pip install --upgrade pip && pip install -r requirements.txt
cp etc/cowrie.cfg.dist etc/cowrie.cfg
pip install -e .
cowrie start
```

![Configuración Netplan en Rhûn](../assets/images/03-maquinas/p15_img03.png)
![Creación de usuario aislado cowrie](../assets/images/03-maquinas/p16_img04.png)
![Clonación del repositorio de Cowrie](../assets/images/03-maquinas/p17_img02.png)
![Instalación de dependencias en entorno virtual Python](../assets/images/03-maquinas/p17_img05.png)
![Arranque del servicio Cowrie](../assets/images/03-maquinas/p18_img01.png)

---

## 6. Estado Final de Direccionamiento

| VLAN | Hostname | Rol | Dirección IP |
| :--- | :--- | :--- | :--- |
| **VLAN 10** | `Gondor` | Administración / Kali Linux | DHCP (`192.168.10.100-200`) |
| **VLAN 20** | `Mordor` | Reverse Proxy / DMZ | `192.168.20.10` |
| **VLAN 30** | `Eriador` | Web Server (Apache + PHP) | `192.168.30.10` |
| **VLAN 30** | `Rhovanion` | Database Server (MariaDB) | `192.168.30.20` |
| **VLAN 40** | `Beleriand` | Monitoring / SIEM (Wazuh) | `192.168.40.10` |
| **VLAN 50** | `Rhûn` | Honeypot (Cowrie) | `192.168.50.10` |
| **TRUNK** | `Rohan` | Firewall / Router (OPNsense) | `192.168.12.127` |
