<?php
/**
 * Grocy Configuration for Authentik LDAP SSO
 *
 * This configuration enables Grocy to authenticate users via Authentik's LDAP outpost.
 * Replace all {{ PLACEHOLDER }} values with your actual configuration.
 *
 * @see https://github.com/grocy/grocy
 * @see https://goauthentik.io/docs/providers/ldap/
 */

// =============================================================================
// BASIC SETTINGS
// =============================================================================

Setting('CULTURE', '{{ GROCY_CULTURE }}'); // e.g., 'en', 'de', 'fr'
Setting('CURRENCY', '{{ GROCY_CURRENCY }}'); // e.g., 'USD', 'EUR', 'GBP'
Setting('CALENDAR_FIRST_DAY_OF_WEEK', {{ GROCY_WEEK_START }}); // 0=Sunday, 1=Monday
Setting('FEATURE_FLAG_STOCK', {{ GROCY_FEATURE_STOCK }}); // true or false
Setting('FEATURE_FLAG_SHOPPINGLIST', {{ GROCY_FEATURE_SHOPPING }}); // true or false
Setting('FEATURE_FLAG_RECIPES', {{ GROCY_FEATURE_RECIPES }}); // true or false
Setting('FEATURE_FLAG_CHORES', {{ GROCY_FEATURE_CHORES }}); // true or false
Setting('FEATURE_FLAG_TASKS', {{ GROCY_FEATURE_TASKS }}); // true or false
Setting('FEATURE_FLAG_BATTERIES', {{ GROCY_FEATURE_BATTERIES }}); // true or false
Setting('FEATURE_FLAG_EQUIPMENT', {{ GROCY_FEATURE_EQUIPMENT }}); // true or false
Setting('FEATURE_FLAG_CALENDAR', {{ GROCY_FEATURE_CALENDAR }}); // true or false

// =============================================================================
// LDAP AUTHENTICATION (Authentik Integration)
// =============================================================================

// Enable LDAP authentication middleware
Setting('AUTH_CLASS', 'Grocy\Middleware\LdapAuthMiddleware');

// LDAP server address (Authentik LDAP outpost)
// For containerized deployments, use the service name or internal hostname
// Example: 'authentik-ldap' if running in same Docker network
// Example: '192.168.1.100' for LXC/VM deployments
Setting('LDAP_ADDRESS', '{{ AUTHENTIK_LDAP_HOST }}');

// LDAP server port
// 389 for LDAP (plaintext or STARTTLS)
// 636 for LDAPS (SSL/TLS)
Setting('LDAP_PORT', {{ AUTHENTIK_LDAP_PORT }});

// Use TLS for LDAP connection
// 'NONE' - no encryption (not recommended for production)
// 'STARTTLS' - upgrade connection to TLS (port 389)
// 'SSL' - use SSL/TLS from start (port 636)
Setting('LDAP_TLS', '{{ LDAP_TLS_MODE }}');

// Base DN for LDAP searches
// Authentik default: DC=ldap,DC=goauthentik,DC=io
Setting('LDAP_BASE_DN', 'DC=ldap,DC=goauthentik,DC=io');

// Bind DN for service account authentication
// Authentik format: cn=<service-account-name>,ou=serviceaccounts,DC=ldap,DC=goauthentik,DC=io
// Example: cn=grocy-ldap,ou=serviceaccounts,DC=ldap,DC=goauthentik,DC=io
Setting('LDAP_BIND_DN', '{{ LDAP_BIND_DN }}');

// Password for the service account
Setting('LDAP_BIND_PW', '{{ LDAP_BIND_PW }}');

// LDAP filter for user search
// This filter finds users in the Authentik LDAP directory
// Default Authentik user DN: cn=<username>,ou=users,DC=ldap,DC=goauthentik,DC=io
// The {uid} placeholder will be replaced with the username entered at login
Setting('LDAP_USER_FILTER', '(&(objectClass=user)(cn={uid}))');

// Unique identifier attribute for users
// Authentik uses 'cn' (common name) as the username
Setting('LDAP_UID_ATTR', 'cn');

// =============================================================================
// LDAP USER AUTO-CREATION
// =============================================================================

// Create Grocy user automatically on first LDAP login
Setting('LDAP_USER_AUTO_CREATE', {{ LDAP_AUTO_CREATE_USERS }}); // true or false

// LDAP attribute mapping for auto-created users
// Maps LDAP attributes to Grocy user fields
Setting('LDAP_USER_ATTRIBUTES_MAPPING', [
    'username' => 'cn',           // Common Name (username)
    'first_name' => 'givenName',  // First Name
    'last_name' => 'sn',          // Surname (last name)
    'mail' => 'mail'              // Email address
]);

// =============================================================================
// LDAP GROUP MAPPING (Optional)
// =============================================================================

// If you want to map Authentik groups to Grocy permissions:
// 1. Create groups in Authentik (e.g., 'grocy-admins', 'grocy-users')
// 2. Assign users to groups
// 3. Configure group-based permissions below

// Base DN for group searches
// Authentik groups DN: ou=groups,DC=ldap,DC=goauthentik,DC=io
Setting('LDAP_GROUP_BASE_DN', 'ou=groups,DC=ldap,DC=goauthentik,DC=io');

// LDAP filter for group search
// Find groups where the user is a member
Setting('LDAP_GROUP_FILTER', '(&(objectClass=group)(member={userdn}))');

// Attribute containing group name
Setting('LDAP_GROUP_NAME_ATTR', 'cn');

// Map LDAP groups to Grocy permissions
// Example: users in 'grocy-admins' group get admin privileges
// Setting('LDAP_GROUP_ROLE_MAPPING', [
//     'grocy-admins' => 'admin',
//     'grocy-users' => 'user'
// ]);

// =============================================================================
// SESSION & SECURITY SETTINGS
// =============================================================================

// Session lifetime in seconds (default: 2592000 = 30 days)
Setting('SESSION_LIFETIME', {{ SESSION_LIFETIME }});

// Require HTTPS for cookies (set to true in production)
Setting('SESSION_COOKIE_SECURE', {{ SESSION_COOKIE_SECURE }}); // true or false

// Prevent JavaScript access to session cookie
Setting('SESSION_COOKIE_HTTPONLY', true);

// SameSite cookie policy
// 'Lax' - cookies sent on top-level navigation
// 'Strict' - cookies only sent to same site
// 'None' - cookies sent with all requests (requires HTTPS)
Setting('SESSION_COOKIE_SAMESITE', '{{ SESSION_COOKIE_SAMESITE }}');

// =============================================================================
// LOGGING & DEBUGGING
// =============================================================================

// Enable debug logging for LDAP authentication
// Set to true to troubleshoot LDAP connection issues
// WARNING: Logs may contain sensitive information
Setting('LDAP_DEBUG', {{ LDAP_DEBUG }}); // true or false

// =============================================================================
// DATABASE SETTINGS
// =============================================================================

// Database type: sqlite (default) or mysql/mariadb
Setting('DB_TYPE', '{{ DB_TYPE }}');

// For SQLite (default)
Setting('DB_PATH', '/var/www/data/grocy.db');

// For MySQL/MariaDB (uncomment and configure if using)
// Setting('DB_HOST', '{{ DB_HOST }}');
// Setting('DB_PORT', {{ DB_PORT }});
// Setting('DB_NAME', '{{ DB_NAME }}');
// Setting('DB_USER', '{{ DB_USER }}');
// Setting('DB_PASSWORD', '{{ DB_PASSWORD }}');

// =============================================================================
// ADDITIONAL SETTINGS
// =============================================================================

// Base URL for Grocy (used for generating links)
// Example: https://grocy.household.local
Setting('BASE_URL', '{{ GROCY_BASE_URL }}');

// Timezone for date/time handling
// Example: 'America/New_York', 'Europe/London', 'UTC'
Setting('TIMEZONE', '{{ GROCY_TIMEZONE }}');

// Default user to use for stock automation/API
// Not required for LDAP auth, but useful for automated tasks
// Setting('DEFAULT_USER_ID', 1);

// =============================================================================
// END OF CONFIGURATION
// =============================================================================

/**
 * TROUBLESHOOTING NOTES:
 *
 * 1. LDAP connection fails:
 *    - Verify LDAP_ADDRESS and LDAP_PORT are correct
 *    - Check network connectivity: telnet {{ AUTHENTIK_LDAP_HOST }} {{ AUTHENTIK_LDAP_PORT }}
 *    - Verify Authentik LDAP outpost is running
 *
 * 2. Authentication fails with "Invalid credentials":
 *    - Verify LDAP_BIND_DN format: cn=<name>,ou=serviceaccounts,DC=ldap,DC=goauthentik,DC=io
 *    - Verify LDAP_BIND_PW is correct
 *    - Test bind manually: ldapsearch -x -H ldap://{{ AUTHENTIK_LDAP_HOST }} -D "{{ LDAP_BIND_DN }}" -w "{{ LDAP_BIND_PW }}" -b "DC=ldap,DC=goauthentik,DC=io"
 *
 * 3. User not found:
 *    - Verify LDAP_USER_FILTER matches Authentik user structure
 *    - Check LDAP_UID_ATTR is 'cn' (not 'uid')
 *    - Verify user exists in Authentik
 *
 * 4. TLS/SSL errors:
 *    - For self-signed certificates, you may need to disable certificate validation
 *    - Use STARTTLS (port 389) if SSL/TLS (port 636) fails
 *    - Check Authentik LDAP outpost TLS settings
 *
 * 5. Enable LDAP_DEBUG = true and check Grocy logs for detailed error messages
 */
