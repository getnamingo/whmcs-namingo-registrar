# Namingo Registrar for WHMCS
WHMCS modules for Namingo Registrar, implementing the technical requirements for ICANN-accredited registrars.

> [!IMPORTANT]
> This repository is part of [Namingo Registrar](https://github.com/getnamingo/registrar) and is intended to be used exclusively with it. It is not designed for standalone use.

[![StandWithUkraine](https://raw.githubusercontent.com/vshymanskyy/StandWithUkraine/main/badges/StandWithUkraine.svg)](https://github.com/vshymanskyy/StandWithUkraine/blob/main/docs/README.md)

[![SWUbanner](https://raw.githubusercontent.com/vshymanskyy/StandWithUkraine/main/banner2-direct.svg)](https://github.com/vshymanskyy/StandWithUkraine/blob/main/docs/README.md)

## Installation

```bash
git clone --depth 1 --branch v1.2.9 https://github.com/getnamingo/whmcs-namingo-registrar
mv whmcs-namingo-registrar/namingo_registrar /var/www/whmcs/modules/addons
chown -R www-data:www-data /var/www/whmcs/modules/addons/namingo_registrar
chmod -R 755 /var/www/whmcs/modules/addons/namingo_registrar
```

- Go to **Settings → Apps & Integrations** in the WHMCS admin area, search for **“Namingo Registrar”**, activate the module, and then configure it from its respective configuration menu.

- Add the following rules to the **very top** of your WHMCS `.htaccess` file (before the WHMCS-managed section):  

```bash
<IfModule mod_rewrite.c>
RewriteCond %{REQUEST_URI} ^/lookup [NC]
RewriteRule ^lookup$ ./index.php?m=namingo_registrar&page=whois [L,QSA]

RewriteCond %{REQUEST_URI} ^/claims [NC]
RewriteRule ^claims$ ./index.php?m=namingo_registrar&page=tmch [L,QSA]
</IfModule>
```

- After each WHMCS update, **verify that these rules are still present**, as WHMCS updates may overwrite or regenerate the `.htaccess` file.

## Upgrade

Before upgrading, back up the WHMCS database:

```bash
mysqldump -u root -p WHMCS_DATABASE_NAME > /root/whmcs-before-namingo-registrar-1.2.3.sql
```

Upgrade the module:

```bash
cd /tmp
rm -rf /tmp/whmcs-namingo-registrar
cp -a /var/www/whmcs/modules/addons/namingo_registrar /var/www/whmcs/modules/addons/namingo_registrar.backup-1.2.3
git clone --depth 1 --branch v1.2.9 https://github.com/getnamingo/whmcs-namingo-registrar
rm -rf /var/www/whmcs/modules/addons/namingo_registrar
mv whmcs-namingo-registrar/namingo_registrar /var/www/whmcs/modules/addons/namingo_registrar
chown -R www-data:www-data /var/www/whmcs/modules/addons/namingo_registrar
chmod -R 755 /var/www/whmcs/modules/addons/namingo_registrar
rm -rf /tmp/whmcs-namingo-registrar
```

Finally, log in to the WHMCS admin area. WHMCS will detect the new module version and run the `v1.2.9` upgrade routine automatically.

### Notes for upgrading from v1.1.0

Version `1.2.0` adds database support for reseller management and better ICANN/NIS2 contact validation.

Existing data is preserved. Deactivating the module no longer drops database tables.

After upgrading, verify that these tables exist:

- `namingo_resellers`
- `namingo_reseller_domains`
- `namingo_contact_validation`

If they were not created automatically, create them manually using the SQL from `namingo_registrar_install_v120_tables()` in `namingo_registrar.php`.

### From v1.0.0 or earlier (`whmcs_registrar` module)

- **Back up your WHMCS database** (and optionally the full WHMCS directory).

- **Deactivate the following addon modules** (make sure to **copy/save their current settings** first):
  - Domain Contact Verification  
  - TMCH Claims Notice Support  
  - WHOIS & RDAP Client  
  - Domain Registrant Contact

- Edit:
  `/var/www/whmcs/modules/addons/whmcs_registrar/whmcs_registrar.php`  
  In the `_deactivate()` function, **remove** the following lines (to prevent dropping Namingo tables):
  ```php
  Capsule::schema()->dropIfExists('namingo_contact');
  Capsule::schema()->dropIfExists('namingo_domain');
  Capsule::schema()->dropIfExists('namingo_domain_dnssec');
  Capsule::schema()->dropIfExists('namingo_domain_status');
  ```
  
- **Deactivate** the **ICANN Registrar** module.

- Install the new module (as described in the installation section), but **do not activate it yet**.

- Edit `/var/www/whmcs/modules/addons/namingo_registrar/namingo_registrar.php`  
  In the `_activate()` function, **comment out** the line `Capsule::unprepared($sql);`.
  
- Now **activate the new module** and **reconfigure it** using the settings you saved from the old modules.

- Add the following rules to the **very top** of your WHMCS `.htaccess` file (before the WHMCS-managed section):  

```bash
<IfModule mod_rewrite.c>
RewriteCond %{REQUEST_URI} ^/lookup [NC]
RewriteRule ^lookup$ ./index.php?m=namingo_registrar&page=whois [L,QSA]

RewriteCond %{REQUEST_URI} ^/claims [NC]
RewriteRule ^claims$ ./index.php?m=namingo_registrar&page=tmch [L,QSA]
</IfModule>
```

## Optional reseller contact routing

Keep the WHOIS and RDAP `contact_uri` set to the WHMCS base URL.
With [reseller RDDS sync](https://github.com/getnamingo/registrar/blob/main/docs/configuration.md) enabled, add the public [Reseller contact form](https://github.com/getnamingo/reseller/blob/main/docs/panel.md#public-registrant-contact-relay) URL inside `rdds.reseller` in Registrar's `automation/config.php`:

```php
'contact_url' => 'https://panel.example.com/contact',
```

Use the Reseller panel in registrar mode with SMTP configured. Direct domains
stay in WHMCS. For a matching IANA ID and a snapshot no older than one
hour, WHMCS redirects visitors to the panel with only the domain name.
The panel resolves the registrant and sends the message.

The WHMCS addon reads `/opt/registrar/automation/config.php` by default.
For a separate billing host or restricted permissions, set `NAMINGO_REGISTRAR_CONFIG`
in PHP-FPM to a local PHP file outside the web root that sets only
`$config['escrow']['backend']`, `$config['escrow']['ianaID']`,
`$config['rdds']['reseller']['enabled']` and `$config['rdds']['reseller']['contact_url']`.
Keep these settings in sync with Registrar. No API token is needed.
Omitting the URL or disabling the integration leaves the local form in place for direct domains.

## Support

Your feedback and inquiries are invaluable to Namingo's evolutionary journey. If you need support, have questions, or want to contribute your thoughts:

- **Email**: Feel free to reach out directly at [help@namingo.org](mailto:help@namingo.org).

- **Discord**: Or chat with us on our [Discord](https://discord.gg/97R9VCrWgc) channel.
  
- **GitHub Issues**: For bug reports or feature requests, please use the [Issues](https://github.com/getnamingo/whmcs-namingo-registrar/issues) section of our GitHub repository.

We appreciate your involvement and patience as Namingo continues to grow and adapt.

## Support This Project

If you find Namingo Registrar for WHMCS useful, consider donating:

- [Donate via Stripe](https://donate.stripe.com/7sI2aI4jV3Offn28ww)
- BTC: `bc1q9jhxjlnzv0x4wzxfp8xzc6w289ewggtds54uqa`
- ETH: `0x330c1b148368EE4B8756B176f1766d52132f0Ea8`

## Licensing

Namingo Registrar for WHMCS is licensed under the Apache License 2.0.