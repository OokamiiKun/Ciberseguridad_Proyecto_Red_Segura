#!/bin/bash
# ==============================================================================
# Ubuntu Server Hardening Script - Proyecto Ciberseguridad
# ==============================================================================

if [ "$EUID" -ne 0 ]; then
  echo "Por favor, ejecuta este script como root (sudo ./hardening.sh)"
  exit 1
fi

echo "====================================="
echo " Ubuntu Server Hardening Script"
echo "====================================="

# 1. Actualización del sistema e instalación de herramientas de seguridad
apt update && apt upgrade -y
apt install -y \
  ufw \
  fail2ban \
  auditd \
  audispd-plugins \
  unattended-upgrades \
  apt-listchanges \
  curl wget vim git net-tools

# 2. Habilitar auditoría del sistema (auditd)
systemctl enable auditd
systemctl start auditd

# 3. Bastinado de SSH (Deshabilitar root, contraseñas y X11)
cp /etc/ssh/sshd_config /etc/ssh/sshd_config.bak
sed -i 's/^#*PermitRootLogin.*/PermitRootLogin no/' /etc/ssh/sshd_config
sed -i 's/^#*PasswordAuthentication.*/PasswordAuthentication no/' /etc/ssh/sshd_config
sed -i 's/^#*X11Forwarding.*/X11Forwarding no/' /etc/ssh/sshd_config

cat <<EOF >> /etc/ssh/sshd_config
MaxAuthTries 3
ClientAliveInterval 300
ClientAliveCountMax 2
EOF
systemctl restart ssh

# 4. Bastinado de Apache (si está instalado)
if [ -f /etc/apache2/conf-enabled/security.conf ]; then
  sed -i 's/ServerTokens OS/ServerTokens Prod/' /etc/apache2/conf-enabled/security.conf
  sed -i 's/ServerSignature On/ServerSignature Off/' /etc/apache2/conf-enabled/security.conf
  echo "TraceEnable Off" >> /etc/apache2/conf-enabled/security.conf

  a2enmod headers
  cat <<EOF > /etc/apache2/conf-available/security-headers.conf
Header always set X-Frame-Options "SAMEORIGIN"
Header always set X-Content-Type-Options "nosniff"
Header always set Referrer-Policy "strict-origin"
Header always set Content-Security-Policy "default-src 'self';"
EOF
  a2enconf security-headers
  systemctl restart apache2
fi

# 5. Bastinado de PHP (si está instalado)
PHPINI=$(find /etc/php/ -name php.ini 2>/dev/null | grep apache2/php.ini | head -n 1)
if [ -f "$PHPINI" ]; then
  sed -i 's/expose_php = On/expose_php = Off/' "$PHPINI"
  sed -i 's/display_errors = On/display_errors = Off/' "$PHPINI"
  cat <<EOF >> "$PHPINI"
session.cookie_httponly = On
session.cookie_secure = On
allow_url_include = Off
EOF
  systemctl restart apache2
fi

# 6. Endurecimiento de parámetros de red del Kernel (sysctl)
cat <<EOF >> /etc/sysctl.conf
net.ipv4.conf.all.rp_filter=1
net.ipv4.conf.all.accept_redirects=0
net.ipv6.conf.all.accept_redirects=0
net.ipv4.conf.all.accept_source_route=0
net.ipv4.tcp_syncookies=1
net.ipv4.conf.all.log_martians=1
EOF
sysctl -p

# 7. Protección contra fuerza bruta y actualizaciones automáticas
systemctl enable fail2ban
systemctl start fail2ban
dpkg-reconfigure -plow unattended-upgrades

# 8. Desactivar servicios innecesarios y asegurar permisos críticos
systemctl disable avahi-daemon 2>/dev/null
systemctl stop avahi-daemon 2>/dev/null
chmod 640 /etc/shadow
chmod 644 /etc/passwd

# 9. Persistencia de logs en journald
mkdir -p /var/log/journal
systemctl restart systemd-journald

echo "====================================="
echo " HARDENING COMPLETADO"
echo "====================================="
