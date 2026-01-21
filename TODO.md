# Technical Debt & Future Improvements

This file tracks known issues, deprecation warnings, and improvements to address in future updates.

---

## NPM Package Deprecations

The following npm packages show deprecation warnings during `npm install`. These should be addressed when updating dependencies:

### High Priority (Security/Breaking Changes Soon)

| Package | Current Version | Issue | Suggested Action |
|---------|-----------------|-------|------------------|
| `inflight` | 1.0.6 | No longer maintained | Replace or remove dependency |
| `rimraf` | 3.0.2 | Version < 4 deprecated | Upgrade to rimraf v4+ |
| `glob` | 7.2.3 | Version < 9 deprecated | Upgrade to glob v9+ |
| `uuid` | 3.4.0 | Version < 7 deprecated | Upgrade to uuid v9 |

### Medium Priority (Deprecated but Functional)

| Package | Issue | Notes |
|---------|-------|-------|
| `@humanwhocodes/config-array` | Deprecated | Used by ESLint - will resolve with ESLint upgrade |
| `@humanwhocodes/object-schema` | Deprecated | Used by ESLint - will resolve with ESLint upgrade |
| `eslint` | 8.57.1 | v8 works but v9 available | Wait for plugin compatibility |
| `sourcemap-codec` | Deprecated | Use `@jridgewell/sourcemap-codec` instead |
| `stable` | Deprecated | Use `Array.prototype.sort()` directly |
| `flatten` | Deprecated | Use `Array.prototype.flat()` directly |

### Low Priority (Legacy but Stable)

| Package | Issue | Notes |
|---------|-------|-------|
| `are-we-there-yet` | No longer maintained | Transitive dependency |
| `npmlog` | No longer maintained | Transitive dependency |
| `gauge` | No longer maintained | Transitive dependency |
| `osenv` | Deprecated | Transitive dependency |
| `request` | Deprecated | Use `node-fetch` or `axios` |
| `har-validator` | Deprecated | Transitive dep of `request` |
| `querystring` | Native API deprecated | Use `URLSearchParams` |

---

## Custom Module Development

### Payroll Canada Module (Priority: High)

Our custom Canadian payroll module needs several fixes:

- [x] **Rename module to avoid conflicts**: ~~Current module uses alias `payroll` which conflicts with official Akaunting Payroll module, causing unwanted update prompts.~~ Renamed to:
  - Folder: `PayrollCanada`
  - Alias: `payroll-canada`
  - Display name: "Payroll - Canada"

- [x] **Include Employees module as dependency**: ~~The Payroll module extends the Employees module but doesn't include it.~~ Bundled official Employees module (v2.0.29) from Akaunting marketplace in `modules/Employees/`. Updated `module.json` requires: `["employees"]`

- [ ] **Investigate web module installation failure**: Installing modules from the Apps store fails with:
  - `mkdir` permission denied errors
  - `Class Modules\Employees\Providers\Main not found` after partial download
  - Root cause: Bind-mounted modules directory has different ownership (host user vs www-data)
  - Possible fixes: Adjust entrypoint to chown modules dir, or document manual install process

- [ ] **Add PayrollCanada permissions seeder**: Create a database seeder to add proper permissions for PayrollCanada module:
  - `read-payroll-canada-payroll-runs`
  - `create-payroll-canada-payroll-runs`
  - `update-payroll-canada-payroll-runs`
  - `delete-payroll-canada-payroll-runs`
  - `read-payroll-canada-pay-stubs`
  - Currently using `read-employees-employees` as a workaround

### Currency/Company Setup Fixes (Priority: Medium)

- [ ] **Fix currency dropdown validation bug**: The company wizard currency selector reports "fields are empty" when changing from USD. Investigate Vue component in `resources/views/` or `resources/assets/`.

- [ ] **Add currency to install command**: Modify `app/Console/Commands/Install.php` to accept `--currency` option for automated setup.

---

## Dev Container Improvements

### Known Issues

- [ ] **Company ID mismatch after `artisan install`**: The install command creates a company with `id=2` but assigns the admin user to `company_id=1` in `ak_user_companies` table. This causes "No company assigned to your account" error on first login. Workaround: Run `UPDATE ak_user_companies SET company_id = 2 WHERE user_id = 1;` or investigate why company auto-increment starts at 2.

- [ ] **`artisan install` fails on module seeding**: The automated install command fails at `database/seeds/Modules.php:29` with error "Call to a member function get() on null" in `app/Abstracts/Commands/Module.php:67`. This appears to be an issue with `module($alias)->get('version')` returning null. Workaround: Use the web installer at `/install/language` instead.

- [ ] **"Not able to create a new user" error**: Sometimes the install fails with a plan/license limit check at `app/Jobs/Common/CreateCompany.php:61`. This may be related to the cloud/SaaS features in Akaunting.

- [ ] **VS Code Simple Browser CSRF issues**: The built-in Simple Browser doesn't properly handle cookies/sessions, causing 419 CSRF errors on form submissions. Workaround: Open `http://localhost:8080` in a real browser (Chrome, Firefox, etc.) instead.

### Future Enhancements

- [ ] **Install wizard env vars**: Add support for more environment variables to configure initial setup:
  - `DEFAULT_CURRENCY` - Set default currency code (e.g., CAD, EUR)
  - `DEFAULT_LOCALE` - Already supported via `LOCALE`
  - `COMPANY_COUNTRY` - Company country code
  - `COMPANY_TAX_NUMBER` - Company tax ID
  - `FISCAL_YEAR_START` - Fiscal year start month

- [ ] **Hot Module Replacement (HMR)**: Configure webpack-dev-server for faster frontend development
- [ ] **XDebug**: Add PHP debugging configuration for VS Code
- [ ] **Database GUI**: Consider adding Adminer or phpMyAdmin service
- [ ] **Mail testing**: Add Mailhog/Mailpit for email testing

### Known Limitations

- Database port 3306 exposed only for local development convenience
- No SSL/TLS configured (development only)
- Node modules volume is container-specific (rebuilt on container recreation)

---

## Codebase Modernization

### When Upgrading Laravel

- [ ] Review deprecated Laravel 10 features before Laravel 11 upgrade
- [ ] Update PHPUnit configuration for newer versions
- [ ] Consider migrating from Laravel Mix to Vite

### When Upgrading Vue

- [ ] Vue 2.7 is in maintenance mode - plan migration to Vue 3
- [ ] Replace Element UI with Element Plus (Vue 3 compatible)

---

## Notes

- **Last Updated**: January 2026
- **Created By**: Dev Container setup session
- **Review Frequency**: Quarterly or before major dependency updates

### How to Update This File

1. Run `npm outdated` to check for updates
2. Run `composer outdated` for PHP dependencies
3. Review GitHub Dependabot alerts
4. Update tables above with new deprecations or resolved items
