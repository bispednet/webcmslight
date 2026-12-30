import fs from 'node:fs';
import path from 'node:path';

export function modeFor(args) {
  if (args.length > 1 || (args[0] && !['--offline', '--connected'].includes(args[0]))) {
    throw new Error('Scegli --offline oppure --connected.');
  }
  return args[0] === '--connected' ? 'connected' : 'offline';
}

// Recreate both INIs from the actual project location after a move.
export function runtimeProfile(root, config, mode) {
  if (!['offline','connected'].includes(mode)) throw new Error('Profilo sconosciuto.');
  const offline = mode === 'offline';
  const normalized = value => value.replaceAll('\\', '/');
  if (!root || /["\r\n]/.test(root)) throw new Error('Percorso locale non valido.');
  const ports = [8080, config.mysql_port, config.smtp_port, config.control_port];
  if (!offline) ports.push(config.proxy_port);
  if (new Set(ports).size !== ports.length || ports.some(n => !Number.isInteger(n) || n < 1 || n > 65535)) {
    throw new Error('Verificare le porte in .local/environment.json.');
  }
  if (config.local_url !== 'http://127.0.0.1:8080') throw new Error('Anteprima prevista su http://127.0.0.1:8080.');
  const local = path.join(root,'.local');
  const mysql = path.join(root,'runtime/mysql-8.0.45-winx64');
  const network = offline
    ? 'allow_url_fopen=Off\ndisable_functions=fsockopen,pfsockopen,stream_socket_client,socket_create,gethostbyname,gethostbynamel,dns_get_record,exec,passthru,shell_exec,system,popen,proc_open'
    : 'extension=curl\nextension=ftp';
  const phpIni = `[PHP]
extension_dir="${normalized(path.join(root, 'runtime/php/ext'))}"
${network}
extension=fileinfo
extension=gd
extension=intl
extension=mbstring
extension=mysqli
extension=openssl
extension=pdo_mysql
extension=zip
date.timezone=Europe/Rome
memory_limit=256M
max_execution_time=120
post_max_size=32M
upload_max_filesize=24M
display_errors=Off
log_errors=On
error_log="${normalized(path.join(local, 'logs/php.log'))}"
session.save_path="${normalized(path.join(local, 'sessions'))}"
session.use_strict_mode=1
SMTP=127.0.0.1
smtp_port=${config.smtp_port}
sendmail_from=noreply@bisped.local
mail.log="${normalized(path.join(local, 'logs/mail.log'))}"
curl.cainfo="${normalized(path.join(root, 'runtime/php/cacert.pem'))}"
openssl.cafile="${normalized(path.join(root, 'runtime/php/cacert.pem'))}"
`;
  const mysqlIni = `[mysqld]
basedir="${normalized(mysql)}"
datadir="${normalized(path.join(root, 'runtime/mysql-data'))}"
port=${config.mysql_port}
bind-address=127.0.0.1
mysqlx=0
skip-name-resolve=1
character-set-server=utf8mb4
collation-server=utf8mb4_unicode_ci
max_allowed_packet=64M
local-infile=0
log-error="${normalized(path.join(local, 'logs/mysql.log'))}"
`;
  return { mode, offline, ports, phpIni, mysqlIni, proxy: !offline, tunnel: !offline, runner: !offline && config.auto_catalog_sync !== false };
}

export function prepareRuntime(root, profile) {
  for (const dir of ['.local/logs','.local/sessions','.local/mail','.local/managed']) {
    fs.mkdirSync(path.join(root,dir),{ recursive:true });
  }
  const phpIni = path.join(root,'.local/managed/php.ini');
  const mysqlIni = path.join(root,'.local/managed/mysql.ini');
  fs.writeFileSync(phpIni,profile.phpIni);
  fs.writeFileSync(mysqlIni,profile.mysqlIni);
  return { phpIni, mysqlIni };
}
