# Authentik LDAP Outpost Setup Guide

This guide walks through setting up an Authentik LDAP outpost for Grocy SSO authentication.

## Table of Contents

1. [Prerequisites](#prerequisites)
2. [Create LDAP Provider](#create-ldap-provider)
3. [Create LDAP Outpost](#create-ldap-outpost)
4. [Create Service Account](#create-service-account)
5. [Configure Users and Groups](#configure-users-and-groups)
6. [Verify Configuration](#verify-configuration)
7. [Troubleshooting](#troubleshooting)

---

## Prerequisites

- Authentik instance running and accessible (version 2023.x or later)
- Admin access to Authentik web interface
- Network connectivity between Grocy and Authentik LDAP outpost
- (Optional) DNS records for LDAP outpost if using hostname

---

## Create LDAP Provider

The LDAP provider defines how Authentik exposes directory services.

### Step 1: Navigate to Providers

1. Log in to Authentik admin interface
2. Click **Applications** → **Providers** in the left sidebar
3. Click **Create** button

### Step 2: Configure LDAP Provider

1. **Type**: Select `LDAP Provider`
2. **Name**: `grocy-ldap-provider` (or your preferred name)
3. **Authorization flow**: Select `default-authentication-flow` (or your custom flow)
4. **Search group**: Leave empty to allow all users, or select a specific group (e.g., `grocy-users`)

### Step 3: LDAP Settings

Configure the following LDAP-specific settings:

| Setting | Value | Description |
|---------|-------|-------------|
| **Base DN** | `DC=ldap,DC=goauthentik,DC=io` | Default Authentik LDAP base DN (leave as-is) |
| **Certificate** | Select if using LDAPS | Optional: Choose TLS certificate for encrypted connections |
| **TLS Server Name** | `ldap.yourdomain.com` | Optional: SNI for TLS (if using certificate) |
| **UID start number** | `2000` | Default: Starting UID for LDAP users |
| **GID start number** | `4000` | Default: Starting GID for LDAP groups |

### Step 4: Save Provider

Click **Create** to save the LDAP provider.

**Note the Provider Name** — you'll need it when creating the outpost.

---

## Create LDAP Outpost

The outpost is the actual LDAP server that Grocy will connect to.

### Step 1: Navigate to Outposts

1. Click **System** → **Outposts** in the left sidebar
2. Click **Create** button

### Step 2: Configure Outpost

1. **Name**: `grocy-ldap-outpost` (or your preferred name)
2. **Type**: Select `LDAP`
3. **Integration**:
   - For Docker deployments: Select `Local Docker connection` or your Docker integration
   - For Kubernetes: Select your Kubernetes integration
   - For embedded: Select `Embedded Outpost`

### Step 3: Select Provider

1. **Applications**: Select the `grocy-ldap-provider` created in the previous step
2. **Configuration**: Leave default unless you need custom settings

### Step 4: Advanced Settings (Optional)

Expand **Advanced settings** if you need to customize:

| Setting | Default | Description |
|---------|---------|-------------|
| **Container image** | `ghcr.io/goauthentik/ldap` | LDAP outpost Docker image |
| **Port bindings** | `389:3389` (LDAP), `636:6636` (LDAPS) | Map container ports to host ports |
| **Environment variables** | — | Custom environment variables |

### Step 5: Save Outpost

Click **Create** to deploy the LDAP outpost.

### Step 6: Verify Outpost is Running

1. Navigate to **System** → **Outposts**
2. Check that `grocy-ldap-outpost` shows **Status: Healthy** (green)
3. Note the **Ports**:
   - LDAP: `389` (or your custom port)
   - LDAPS: `636` (or your custom port)

---

## Create Service Account

Grocy needs a dedicated service account to bind to the LDAP directory.

### Step 1: Create Service Account User

1. Click **Directory** → **Users** in the left sidebar
2. Click **Create** → **Create Service Account**

### Step 2: Configure Service Account

1. **Username**: `grocy-ldap` (or your preferred name)
2. **Name**: `Grocy LDAP Service Account`
3. **Create group**: Leave unchecked
4. **Expiring**: Leave unchecked (service accounts should not expire)

### Step 3: Save Service Account

Click **Create** to save the service account.

### Step 4: Generate Service Account Token/Password

Authentik automatically generates a token for service accounts.

1. Click on the newly created `grocy-ldap` user
2. Navigate to the **Tokens & App passwords** tab
3. Note the **App password** — this is your `LDAP_BIND_PW`
4. **IMPORTANT**: Copy this password immediately — you cannot retrieve it later

If you need to generate a new password:

1. Click **Create** → **App password**
2. **Description**: `Grocy LDAP Bind`
3. **Expiring**: Leave unchecked
4. Click **Create** and copy the password

### Step 5: Determine Bind DN

The LDAP bind DN for the service account follows this format:

```
cn=<username>,ou=serviceaccounts,DC=ldap,DC=goauthentik,DC=io
```

For the `grocy-ldap` service account:

```
cn=grocy-ldap,ou=serviceaccounts,DC=ldap,DC=goauthentik,DC=io
```

**Save this Bind DN** — you'll use it in Grocy's `config.php` as `LDAP_BIND_DN`.

---

## Configure Users and Groups

### Users

Authentik users will be accessible via LDAP at:

```
cn=<username>,ou=users,DC=ldap,DC=goauthentik,DC=io
```

**No special configuration needed** — all Authentik users are automatically exposed via LDAP.

### Groups (Optional)

If you want to control Grocy access by group:

#### Step 1: Create Grocy User Group

1. Click **Directory** → **Groups** in the left sidebar
2. Click **Create**
3. **Name**: `grocy-users`
4. **Parent**: Leave empty (unless using nested groups)
5. Click **Create**

#### Step 2: Add Users to Group

1. Click on the `grocy-users` group
2. Navigate to the **Users** tab
3. Click **Add existing user**
4. Select users who should have Grocy access
5. Click **Add**

#### Step 3: Restrict LDAP Provider to Group

1. Navigate to **Applications** → **Providers**
2. Click on `grocy-ldap-provider`
3. **Search group**: Select `grocy-users`
4. Click **Update**

Now only users in the `grocy-users` group will be visible via LDAP.

### Groups for Permissions (Optional)

You can create groups to map to Grocy admin roles:

1. Create group `grocy-admins` for admin users
2. Create group `grocy-users` for regular users
3. Add users to appropriate groups
4. Configure `LDAP_GROUP_ROLE_MAPPING` in Grocy's `config.php` (see config file for example)

---

## Verify Configuration

### Test LDAP Connectivity

From the Grocy server, test LDAP connectivity:

```bash
# Test plain LDAP connection
telnet <authentik-host> 389

# Test LDAPS connection
openssl s_client -connect <authentik-host>:636
```

### Test LDAP Bind

Test authentication with the service account:

```bash
ldapsearch -x \
  -H ldap://<authentik-host>:389 \
  -D "cn=grocy-ldap,ou=serviceaccounts,DC=ldap,DC=goauthentik,DC=io" \
  -w "<service-account-password>" \
  -b "DC=ldap,DC=goauthentik,DC=io" \
  "(objectClass=*)"
```

**Expected output**: List of LDAP entries (users, groups, etc.)

**Common errors**:
- `ldap_bind: Invalid credentials (49)` — Wrong bind DN or password
- `ldap_bind: Can't contact LDAP server` — Network connectivity issue

### Test User Search

Search for a specific user:

```bash
ldapsearch -x \
  -H ldap://<authentik-host>:389 \
  -D "cn=grocy-ldap,ou=serviceaccounts,DC=ldap,DC=goauthentik,DC=io" \
  -w "<service-account-password>" \
  -b "DC=ldap,DC=goauthentik,DC=io" \
  "(cn=username)"
```

Replace `username` with an actual Authentik username.

**Expected output**: LDAP entry for that user with attributes (cn, mail, givenName, sn, etc.)

---

## Troubleshooting

### Outpost Status: Unhealthy

**Symptoms**: Outpost shows red "Unhealthy" status

**Causes**:
- Docker container not running
- Port conflicts (389/636 already in use)
- Network connectivity issues

**Solutions**:
1. Check container status:
   ```bash
   docker ps -a | grep ldap
   ```
2. Check container logs:
   ```bash
   docker logs authentik-ldap-outpost
   ```
3. Restart outpost from Authentik UI: **System** → **Outposts** → Click outpost → **Restart**

### LDAP Connection Refused

**Symptoms**: `ldapsearch` or Grocy fails with "Can't contact LDAP server"

**Causes**:
- Firewall blocking ports 389/636
- LDAP outpost not listening on correct interface
- Wrong hostname/IP

**Solutions**:
1. Verify outpost is listening:
   ```bash
   netstat -tuln | grep -E '389|636'
   ```
2. Check firewall rules (open ports 389/636)
3. Verify hostname resolves correctly:
   ```bash
   nslookup <authentik-host>
   ```

### Invalid Credentials (49)

**Symptoms**: `ldap_bind: Invalid credentials (49)`

**Causes**:
- Wrong bind DN format
- Incorrect service account password
- Service account disabled or deleted

**Solutions**:
1. Verify bind DN format: `cn=<username>,ou=serviceaccounts,DC=ldap,DC=goauthentik,DC=io`
2. Generate a new service account password in Authentik
3. Check service account is active in Authentik UI

### User Not Found

**Symptoms**: User login fails in Grocy, LDAP search returns empty

**Causes**:
- User not in allowed group (if search group is set)
- Wrong LDAP_USER_FILTER in Grocy config
- User doesn't exist in Authentik

**Solutions**:
1. Verify user exists: **Directory** → **Users**
2. If using search group, verify user is in the group
3. Check LDAP_USER_FILTER matches Authentik user structure:
   ```
   (&(objectClass=user)(cn={uid}))
   ```
4. Test with `ldapsearch`:
   ```bash
   ldapsearch -x -H ldap://<host>:389 \
     -D "cn=grocy-ldap,ou=serviceaccounts,DC=ldap,DC=goauthentik,DC=io" \
     -w "<password>" \
     -b "ou=users,DC=ldap,DC=goauthentik,DC=io" \
     "(cn=username)"
   ```

### TLS/SSL Certificate Errors

**Symptoms**: LDAPS connection fails with certificate validation errors

**Causes**:
- Self-signed certificate
- Certificate doesn't match hostname
- CA certificate not trusted

**Solutions**:
1. Use STARTTLS (port 389) instead of LDAPS (port 636)
2. Add CA certificate to Grocy server's trusted CA store
3. For testing only: Disable certificate validation (not recommended for production)

### Performance Issues / Slow Logins

**Symptoms**: LDAP authentication takes >5 seconds

**Causes**:
- Large number of users/groups in LDAP directory
- Inefficient LDAP filter
- Network latency

**Solutions**:
1. Optimize LDAP_USER_FILTER to be more specific
2. Use search group to limit exposed users
3. Enable LDAP result caching in Grocy (if available)
4. Check network latency between Grocy and Authentik

---

## Configuration Summary

After completing this guide, you should have:

✅ LDAP provider created (`grocy-ldap-provider`)
✅ LDAP outpost running and healthy (`grocy-ldap-outpost`)
✅ Service account created (`grocy-ldap`)
✅ Service account bind DN: `cn=grocy-ldap,ou=serviceaccounts,DC=ldap,DC=goauthentik,DC=io`
✅ Service account password (app password)
✅ LDAP connection verified via `ldapsearch`

**Next Steps**: Configure Grocy with these LDAP settings (see `config/grocy-config.php`)

---

## Additional Resources

- [Authentik LDAP Provider Documentation](https://goauthentik.io/docs/providers/ldap/)
- [Authentik Outpost Documentation](https://goauthentik.io/docs/outposts/)
- [Grocy LDAP Authentication Documentation](https://github.com/grocy/grocy#authentication)
- [LDAP Protocol Reference](https://ldap.com/)

---

## Security Recommendations

1. **Use LDAPS (port 636)** or **STARTTLS** in production
2. **Rotate service account passwords** periodically
3. **Restrict LDAP provider** to specific groups (`grocy-users`)
4. **Enable Authentik audit logging** to monitor LDAP access
5. **Use strong passwords** for all Authentik users
6. **Limit service account permissions** (read-only access to directory)
7. **Keep Authentik updated** to the latest stable version

---

**Last Updated**: 2026-03-10
**Authentik Version**: 2024.x+
**Grocy Version**: 4.x+
