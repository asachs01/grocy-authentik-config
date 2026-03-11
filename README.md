# Grocy + Authentik LDAP SSO Configuration Reference

Complete reference implementation for connecting [Grocy](https://github.com/grocy/grocy) to [Authentik](https://goauthentik.io/) for LDAP-based SSO authentication.

**Use Case**: Per-household Grocy instances (Proxmox LXC, Docker, or bare metal) authenticating against Authentik's LDAP outpost for centralized user management.

---

## Table of Contents

1. [Overview](#overview)
2. [How It Works](#how-it-works)
3. [Prerequisites](#prerequisites)
4. [Quick Start](#quick-start)
5. [Configuration Reference](#configuration-reference)
6. [Deployment Scenarios](#deployment-scenarios)
7. [Troubleshooting](#troubleshooting)
8. [Alternative: Forward Auth with Caddy](#alternative-forward-auth-with-caddy)
9. [Security Considerations](#security-considerations)
10. [Contributing](#contributing)
11. [License](#license)

---

## Overview

This repository provides production-ready configurations for integrating Grocy with Authentik LDAP:

- **`config/grocy-config.php`** — Fully documented Grocy configuration with LDAP settings
- **`authentik/ldap-outpost.md`** — Step-by-step Authentik LDAP outpost setup guide
- **`docker-compose.yml`** — Example Docker Compose stack with Grocy + LDAP
- **`ansible/`** — Ansible role for automated deployment and configuration
- **Complete documentation** for troubleshooting, security, and deployment

**Hearthstone Project Context**: Each household runs its own Grocy instance (LXC or Docker). Users authenticate via their Authentik credentials instead of managing separate Grocy passwords.

---

## How It Works

```
┌─────────────────┐
│  User Browser   │
└────────┬────────┘
         │ 1. Login (username/password)
         ▼
┌─────────────────┐
│  Grocy Instance │
│  (Web App)      │
└────────┬────────┘
         │ 2. LDAP bind + user search
         ▼
┌─────────────────┐
│ Authentik LDAP  │
│   Outpost       │
└────────┬────────┘
         │ 3. Verify credentials
         ▼
┌─────────────────┐
│ Authentik Core  │
│ (User Database) │
└─────────────────┘
```

### Key Components

1. **Grocy**: Uses `LdapAuthMiddleware` (built-in LDAP support)
2. **Authentik LDAP Outpost**: Exposes Authentik users via LDAP protocol
3. **Service Account**: Grocy binds to LDAP using a dedicated service account
4. **User Mapping**: LDAP attributes (cn, mail, givenName, sn) map to Grocy user fields

### Why LDAP (Not OIDC)?

Grocy does **not** natively support OIDC/OAuth2. Options:

- ✅ **LDAP** (this repo): Native Grocy support, simple configuration
- ⚠️ **Forward Auth** (Caddy/Traefik + Authentik Proxy): Requires reverse proxy config (see [Alternative section](#alternative-forward-auth-with-caddy))

---

## Prerequisites

### Authentik

- Authentik instance running (version 2023.x or later)
- Admin access to Authentik web UI
- LDAP outpost configured (see [`authentik/ldap-outpost.md`](authentik/ldap-outpost.md))

### Grocy

- Grocy installed (version 4.x or later)
- Access to Grocy `config.php` (data directory)
- PHP LDAP extension installed (`php-ldap`)

### Network

- Grocy can reach Authentik LDAP outpost on port `389` (LDAP) or `636` (LDAPS)
- Firewall rules allow LDAP traffic

---

## Quick Start

### 1. Configure Authentik LDAP Outpost

Follow the complete setup guide: [`authentik/ldap-outpost.md`](authentik/ldap-outpost.md)

**Summary**:
1. Create LDAP Provider in Authentik
2. Create LDAP Outpost and connect to provider
3. Create service account (e.g., `grocy-ldap`)
4. Note service account bind DN and password

**Expected Outputs**:
- LDAP server: `authentik.yourdomain.com:389`
- Bind DN: `cn=grocy-ldap,ou=serviceaccounts,DC=ldap,DC=goauthentik,DC=io`
- Bind password: (app password from Authentik)

### 2. Configure Grocy

**Option A: Manual Configuration**

1. Copy template to Grocy data directory:
   ```bash
   cp config/grocy-config.php /path/to/grocy/data/config.php
   ```

2. Edit `config.php` and replace all `{{ PLACEHOLDERS }}`:
   ```php
   Setting('LDAP_ADDRESS', 'authentik.yourdomain.com');
   Setting('LDAP_PORT', 389);
   Setting('LDAP_BIND_DN', 'cn=grocy-ldap,ou=serviceaccounts,DC=ldap,DC=goauthentik,DC=io');
   Setting('LDAP_BIND_PW', 'your-service-account-password');
   ```

3. Set basic settings:
   ```php
   Setting('CULTURE', 'en');
   Setting('CURRENCY', 'USD');
   Setting('TIMEZONE', 'America/New_York');
   Setting('BASE_URL', 'https://grocy.household.local');
   ```

4. Restart Grocy (Docker: `docker restart grocy`, systemd: `systemctl restart grocy`)

**Option B: Docker Compose**

1. Copy `docker-compose.yml` to your project directory
2. Edit `config/grocy-config.php` with your settings
3. Run:
   ```bash
   docker-compose up -d
   ```

**Option C: Ansible**

1. Configure inventory:
   ```yaml
   # inventory/hosts.yml
   grocy_servers:
     hosts:
       household1:
         authentik_ldap_host: authentik.household1.local
         authentik_ldap_port: 389
         ldap_bind_dn: cn=grocy-ldap,ou=serviceaccounts,DC=ldap,DC=goauthentik,DC=io
         ldap_bind_pw: !vault |
           $ANSIBLE_VAULT;1.1;AES256...
         grocy_data_dir: /opt/grocy/data
         grocy_base_url: https://grocy.household1.local
   ```

2. Run playbook:
   ```bash
   ansible-playbook -i inventory/hosts.yml playbook.yml
   ```

See [`ansible/`](ansible/) for complete role documentation.

### 3. Test Login

1. Navigate to Grocy: `http://your-grocy-instance`
2. Log in with Authentik username and password
3. If `LDAP_USER_AUTO_CREATE` is enabled, user will be created automatically
4. Check Grocy admin panel → Users to verify user creation

---

## Configuration Reference

### Variable Reference Table

| Variable | Description | Example | Required |
|----------|-------------|---------|----------|
| `AUTHENTIK_LDAP_HOST` | Authentik LDAP server hostname/IP | `authentik.local` | ✅ |
| `AUTHENTIK_LDAP_PORT` | LDAP port (389 plaintext, 636 SSL) | `389` | ✅ |
| `LDAP_BIND_DN` | Service account bind DN | `cn=grocy-ldap,ou=serviceaccounts,DC=ldap,DC=goauthentik,DC=io` | ✅ |
| `LDAP_BIND_PW` | Service account password | `P@ssw0rd!` | ✅ |
| `LDAP_TLS_MODE` | TLS mode: NONE, STARTTLS, SSL | `STARTTLS` | ✅ |
| `LDAP_AUTO_CREATE_USERS` | Auto-create users on first login | `true` | ❌ |
| `GROCY_BASE_URL` | Grocy public URL | `https://grocy.local` | ✅ |
| `GROCY_TIMEZONE` | Timezone | `America/New_York` | ✅ |
| `GROCY_CURRENCY` | Currency code | `USD` | ✅ |
| `GROCY_CULTURE` | Locale | `en` | ✅ |
| `SESSION_LIFETIME` | Session lifetime (seconds) | `2592000` (30 days) | ❌ |
| `SESSION_COOKIE_SECURE` | Require HTTPS for cookies | `true` | ❌ |
| `LDAP_DEBUG` | Enable LDAP debug logging | `false` | ❌ |

### Authentik LDAP DN Structure

```
DC=ldap,DC=goauthentik,DC=io
├── ou=users
│   ├── cn=alice
│   ├── cn=bob
│   └── cn=charlie
├── ou=groups
│   ├── cn=grocy-admins
│   └── cn=grocy-users
└── ou=serviceaccounts
    └── cn=grocy-ldap
```

### LDAP Attribute Mapping

| Grocy Field | LDAP Attribute | Description |
|-------------|----------------|-------------|
| `username` | `cn` | Common Name (username) |
| `first_name` | `givenName` | First name |
| `last_name` | `sn` | Surname (last name) |
| `mail` | `mail` | Email address |

---

## Deployment Scenarios

### Scenario 1: Docker with External Authentik

**Use Case**: Grocy in Docker, Authentik on separate host/VM

```yaml
# docker-compose.yml
services:
  grocy:
    image: lscr.io/linuxserver/grocy:latest
    volumes:
      - ./config/grocy-config.php:/config/data/config.php:ro
    environment:
      - TZ=America/New_York
```

**Config**:
```php
Setting('LDAP_ADDRESS', '192.168.1.100');  // Authentik host IP
Setting('LDAP_PORT', 389);
```

### Scenario 2: Docker with Embedded LDAP Outpost

**Use Case**: Grocy + Authentik LDAP in same Docker network

```yaml
services:
  grocy:
    networks:
      - grocy-net

  authentik-ldap:
    image: ghcr.io/goauthentik/ldap:latest
    environment:
      AUTHENTIK_HOST: https://authentik.yourdomain.com
      AUTHENTIK_TOKEN: your-outpost-token
    networks:
      - grocy-net
```

**Config**:
```php
Setting('LDAP_ADDRESS', 'authentik-ldap');  // Container name
Setting('LDAP_PORT', 3389);  // Container port
```

### Scenario 3: LXC with Shared Authentik

**Use Case**: Multiple household Grocy LXCs, one Authentik instance

```
┌────────────────┐
│  Authentik LXC │
│  (192.168.1.10)│
│  LDAP: 389     │
└────────┬───────┘
         │
    ┌────┴────┬────────┬────────┐
    ▼         ▼        ▼        ▼
┌─────┐   ┌─────┐  ┌─────┐  ┌─────┐
│Grocy│   │Grocy│  │Grocy│  │Grocy│
│ LXC1│   │ LXC2│  │ LXC3│  │ LXC4│
└─────┘   └─────┘  └─────┘  └─────┘
```

All Grocy instances use same LDAP config:
```php
Setting('LDAP_ADDRESS', '192.168.1.10');
Setting('LDAP_PORT', 389);
Setting('LDAP_BIND_DN', 'cn=grocy-ldap,ou=serviceaccounts,DC=ldap,DC=goauthentik,DC=io');
```

### Scenario 4: Ansible-Managed Fleet

**Use Case**: Automated deployment of multiple Grocy instances

```bash
# Deploy to all households
ansible-playbook -i inventory/households.yml deploy-grocy.yml

# Deploy to specific household
ansible-playbook -i inventory/households.yml deploy-grocy.yml --limit household1
```

See [`ansible/`](ansible/) for role documentation.

---

## Troubleshooting

### LDAP Connection Issues

**Symptom**: Login fails with "Cannot connect to LDAP server"

**Diagnosis**:
```bash
# Test connectivity
telnet authentik.local 389

# Test LDAPS (SSL)
openssl s_client -connect authentik.local:636
```

**Solutions**:
- Verify `LDAP_ADDRESS` and `LDAP_PORT` are correct
- Check firewall rules (allow port 389/636)
- Verify Authentik LDAP outpost is running (Authentik UI → System → Outposts)
- Check network connectivity from Grocy host

### Authentication Failures

**Symptom**: Login fails with "Invalid credentials" or "LDAP bind failed"

**Diagnosis**:
```bash
# Test LDAP bind
ldapsearch -x \
  -H ldap://authentik.local:389 \
  -D "cn=grocy-ldap,ou=serviceaccounts,DC=ldap,DC=goauthentik,DC=io" \
  -w "password" \
  -b "DC=ldap,DC=goauthentik,DC=io" \
  "(objectClass=*)"
```

**Solutions**:
- Verify `LDAP_BIND_DN` format: `cn=<name>,ou=serviceaccounts,DC=ldap,DC=goauthentik,DC=io`
- Verify `LDAP_BIND_PW` is correct (check Authentik service account)
- Regenerate service account password in Authentik if needed
- Check service account is active (not disabled/expired)

### User Not Found

**Symptom**: Login fails with "User not found" or "LDAP search returned no results"

**Diagnosis**:
```bash
# Search for user
ldapsearch -x \
  -H ldap://authentik.local:389 \
  -D "cn=grocy-ldap,ou=serviceaccounts,DC=ldap,DC=goauthentik,DC=io" \
  -w "password" \
  -b "ou=users,DC=ldap,DC=goauthentik,DC=io" \
  "(cn=username)"
```

**Solutions**:
- Verify user exists in Authentik (Directory → Users)
- If using search group, verify user is in the group
- Check `LDAP_USER_FILTER` matches Authentik structure: `(&(objectClass=user)(cn={uid}))`
- Verify `LDAP_UID_ATTR` is `cn` (not `uid`)

### TLS/SSL Certificate Errors

**Symptom**: LDAPS connection fails with "certificate verify failed"

**Solutions**:
- Use STARTTLS (port 389) instead of SSL (port 636)
- Add Authentik CA certificate to Grocy host trusted CA store
- For development only: Use `LDAP_TLS` = `NONE` (not recommended for production)

### Slow Login Performance

**Symptom**: Login takes >5 seconds

**Diagnosis**:
- Check network latency: `ping authentik.local`
- Check LDAP query performance (enable `LDAP_DEBUG` in config.php)

**Solutions**:
- Optimize `LDAP_USER_FILTER` to be more specific
- Use search group to limit exposed users
- Check Authentik LDAP outpost performance (System → Tasks)

### Enable Debug Logging

Set in `config.php`:
```php
Setting('LDAP_DEBUG', true);
```

Check Grocy logs:
```bash
# Docker
docker logs grocy

# Systemd
journalctl -u grocy -f

# Manual
tail -f /var/log/grocy/error.log
```

---

## Alternative: Forward Auth with Caddy

If you prefer OIDC authentication over LDAP, use Caddy with Authentik forward auth.

### How It Works

```
User → Caddy (forward auth) → Authentik Proxy → Grocy
```

Caddy checks authentication with Authentik before proxying to Grocy. Grocy receives user info in headers.

### Setup

#### 1. Create Authentik Proxy Provider

1. Authentik UI → Applications → Providers → Create
2. Type: **Proxy Provider**
3. Name: `grocy-proxy`
4. Authorization flow: `default-authentication-flow`
5. External host: `https://grocy.yourdomain.com`
6. Forward auth mode: ✅ **Enable**

#### 2. Create Authentik Application

1. Applications → Applications → Create
2. Name: `Grocy`
3. Provider: `grocy-proxy`

#### 3. Configure Caddy

```caddyfile
grocy.yourdomain.com {
    # Forward auth to Authentik
    forward_auth authentik:9000 {
        uri /outpost.goauthentik.io/auth/caddy
        copy_headers X-Authentik-Username X-Authentik-Groups X-Authentik-Email X-Authentik-Name
    }

    # Proxy to Grocy
    reverse_proxy grocy:80
}
```

#### 4. Configure Grocy for Header Auth

Edit `config.php`:
```php
Setting('AUTH_CLASS', 'Grocy\Middleware\RemoteUserAuthMiddleware');
Setting('REMOTE_USER_HEADER', 'X-Authentik-Username');
Setting('REMOTE_USER_AUTO_CREATE', true);
```

### Pros and Cons

| Method | Pros | Cons |
|--------|------|------|
| **LDAP** | ✅ Native Grocy support<br>✅ Simple config<br>✅ No reverse proxy required | ❌ LDAP protocol (not modern OIDC) |
| **Forward Auth** | ✅ Uses OIDC (modern)<br>✅ Centralized auth at proxy layer | ❌ Requires reverse proxy (Caddy/Traefik)<br>❌ More complex setup |

**Recommendation**: Use LDAP for simplicity. Use forward auth if you already have Caddy/Traefik and want centralized auth.

---

## Security Considerations

### Production Deployment Checklist

- [ ] **Use LDAPS or STARTTLS** — Encrypt LDAP traffic
  ```php
  Setting('LDAP_TLS', 'STARTTLS');  // or 'SSL'
  ```

- [ ] **Restrict service account permissions** — Read-only access to LDAP directory

- [ ] **Use search groups** — Limit exposed users in Authentik LDAP provider
  ```
  Authentik → Providers → grocy-ldap-provider → Search group: grocy-users
  ```

- [ ] **Rotate service account passwords** — Periodically regenerate `LDAP_BIND_PW`

- [ ] **Enable HTTPS for Grocy** — Set `SESSION_COOKIE_SECURE = true`
  ```php
  Setting('SESSION_COOKIE_SECURE', true);
  ```

- [ ] **Disable LDAP debug logging** — Logs may contain sensitive info
  ```php
  Setting('LDAP_DEBUG', false);
  ```

- [ ] **Use Ansible Vault for secrets** — Encrypt `ldap_bind_pw` in playbooks
  ```bash
  ansible-vault encrypt_string 'P@ssw0rd!' --name ldap_bind_pw
  ```

- [ ] **Enable Authentik audit logging** — Monitor LDAP access
  ```
  Authentik → Events → Enable audit log
  ```

- [ ] **Keep Authentik and Grocy updated** — Apply security patches

### Secure LDAP Password Storage

**Docker Compose** (use Docker secrets):
```yaml
services:
  grocy:
    secrets:
      - ldap_bind_pw

secrets:
  ldap_bind_pw:
    file: ./secrets/ldap_bind_pw.txt
```

**Ansible** (use Vault):
```yaml
# group_vars/all.yml
ldap_bind_pw: !vault |
  $ANSIBLE_VAULT;1.1;AES256
  ...encrypted password...
```

**Manual** (restrict file permissions):
```bash
chmod 640 /path/to/grocy/config.php
chown www-data:www-data /path/to/grocy/config.php
```

---

## Repository Structure

```
grocy-authentik-config/
├── README.md                       # This file
├── LICENSE                         # MIT License
├── config/
│   └── grocy-config.php            # Grocy LDAP config template
├── authentik/
│   └── ldap-outpost.md             # Authentik LDAP setup guide
├── docker-compose.yml              # Docker Compose example
└── ansible/
    ├── tasks/
    │   └── main.yml                # Ansible tasks
    ├── templates/
    │   └── grocy-config.php.j2     # Jinja2 template
    └── defaults/
        └── main.yml                # Default variables
```

---

## Contributing

Contributions welcome! Please:

1. Fork this repository
2. Create a feature branch (`git checkout -b feature/new-deployment-scenario`)
3. Commit changes (`git commit -m 'Add new deployment scenario'`)
4. Push to branch (`git push origin feature/new-deployment-scenario`)
5. Open a Pull Request

### Areas for Contribution

- Additional deployment scenarios (Kubernetes, Proxmox, etc.)
- Integration with other reverse proxies (Traefik, Nginx)
- Improved Ansible role (handlers, idempotency)
- Troubleshooting guides
- Security hardening recommendations

---

## License

MIT License — see [LICENSE](LICENSE) file for details.

Copyright (c) 2026 Aaron Sachs

---

## Acknowledgments

- [Grocy](https://github.com/grocy/grocy) — ERP for your kitchen
- [Authentik](https://goauthentik.io/) — Open-source identity provider
- **Hearthstone Project** — Per-household infrastructure automation

---

## Support

- **Issues**: [GitHub Issues](https://github.com/yourusername/grocy-authentik-config/issues)
- **Discussions**: [GitHub Discussions](https://github.com/yourusername/grocy-authentik-config/discussions)
- **Grocy Documentation**: https://grocy.info/
- **Authentik Documentation**: https://goauthentik.io/docs/

---

**Last Updated**: 2026-03-10
**Tested Versions**:
- Grocy: 4.x
- Authentik: 2024.x
- Docker: 24.x
- Ansible: 2.15+
