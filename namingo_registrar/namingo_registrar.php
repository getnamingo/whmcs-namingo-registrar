<?php

/*
 * Namingo Registrar
 *
 * Copyright (c) 2023-2026 Taras Kondratyuk
 * Copyright (c) 2025-2026 Namingo contributors
 * Copyright (c) 2026 Terbora Ltd.
 *
 * Licensed under the Apache License, Version 2.0.
 *
 * SPDX-License-Identifier: Apache-2.0
 */

if (!defined("WHMCS")) {
    exit("This file cannot be accessed directly");
}

use WHMCS\Database\Capsule;

function namingo_registrar_config(): array
{
    return [
        'name'        => 'Namingo Registrar for WHMCS',
        'description' => 'WHMCS module for Namingo Registrar implementing ICANN registrar technical requirements',
        'author'      => 'Namingo',
        'version'     => '1.2.9',
        'fields' => [
            'whoisServer' => [
                'FriendlyName' => 'WHOIS Server',
                'Type' => 'text',
                'Size' => '50',
                'Default' => 'whois.example.com',
                'Description' => 'Enter the WHOIS server hostname',
            ],
            'rdapServer' => [
                'FriendlyName' => 'RDAP Server',
                'Type' => 'text',
                'Size' => '50',
                'Default' => 'rdap.example.com',
                'Description' => 'Enter the RDAP server hostname',
            ],
            'contactLink' => [
                'FriendlyName' => 'Contact Form Link',
                'Type' => 'text',
                'Size' => '50',
                'Default' => '/index.php?m=namingo_registrar&page=contact&domain=',
                'Description' => 'Enter the URL for the contact form link',
            ],
            'tmch_username' => [
                'FriendlyName' => 'TMCH Username',
                'Type'         => 'text',
                'Size'         => '30',
                'Default'      => '',
                'Description'  => 'Username for TMCH authentication.',
            ],
            'tmch_password' => [
                'FriendlyName' => 'TMCH Password',
                'Type'         => 'password',
                'Size'         => '30',
                'Default'      => '',
                'Description'  => 'Password for TMCH authentication.',
            ],
            'tmch_test_server' => [
                'FriendlyName' => 'Use TMCH Test Server',
                'Type'         => 'yesno',
                'Default'      => '',
                'Description'  => 'Enable to use the TMCH test (OT&E) server instead of production.',
            ],
        ],
    ];
}

function namingo_registrar_activate(): array
{
    try {
        $sql = "

        -- Contact Table
        CREATE TABLE IF NOT EXISTS `namingo_contact` (
            `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
            `identifier` varchar(255) NOT NULL,
            `voice` varchar(17) default NULL,
            `fax` varchar(17) default NULL,
            `email` varchar(255) NOT NULL,
            `name` varchar(255) NOT NULL,
            `org` varchar(255) default NULL,
            `street1` varchar(255) default NULL,
            `street2` varchar(255) default NULL,
            `street3` varchar(255) default NULL,
            `city` varchar(255) NOT NULL,
            `sp` varchar(255) default NULL,
            `pc` varchar(16) default NULL,
            `cc` char(2) NOT NULL,
            `clid` int(10) unsigned NOT NULL,
            `crdate` datetime(3) NOT NULL,
            `upid` int(10) unsigned default NULL,
            `lastupdate` datetime(3) default NULL,
            `disclose_voice` enum('0','1') NOT NULL default '1',
            `disclose_fax` enum('0','1') NOT NULL default '1',
            `disclose_email` enum('0','1') NOT NULL default '1',
            `disclose_name_int` enum('0','1') NOT NULL default '1',
            `disclose_org_int` enum('0','1') NOT NULL default '1',
            `disclose_addr_int` enum('0','1') NOT NULL default '1',
            `nin` varchar(255) default NULL,
            `nin_type` enum('personal','business') default NULL,
            `validation` enum('0','1','2','3','4') DEFAULT '0',
            `validation_stamp` datetime(3) default NULL,
            `validation_log` varchar(255) DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `identifier` (`identifier`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

        -- Domain Table
        CREATE TABLE IF NOT EXISTS `namingo_domain` (
            `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
            `name` varchar(68) NOT NULL,
            `registry_domain_id` varchar(68) NOT NULL,
            `registrant` int(10) unsigned default NULL,
            `admin` int(10) unsigned default NULL,
            `tech` int(10) unsigned default NULL,
            `billing` int(10) unsigned default NULL,
            `ns1` varchar(68) default NULL,
            `ns2` varchar(68) default NULL,
            `ns3` varchar(68) default NULL,
            `ns4` varchar(68) default NULL,
            `ns5` varchar(68) default NULL,
            `crdate` datetime(3) NOT NULL,
            `exdate` datetime(3) NOT NULL,
            `lastupdate` datetime(3) default NULL,
            `clid` int(10) unsigned NOT NULL,
            `crid` int(10) unsigned NOT NULL,
            `upid` int(10) unsigned default NULL,
            `trdate` datetime(3) default NULL,
            `trstatus` enum('clientApproved','clientCancelled','clientRejected','pending','serverApproved','serverCancelled') default NULL,
            `reid` int(10) unsigned default NULL,
            `redate` datetime(3) default NULL,
            `acid` int(10) unsigned default NULL,
            `acdate` datetime(3) default NULL,
            `transfer_exdate` datetime(3) default NULL,
            `idnlang` varchar(16) default NULL,
            `delTime` datetime(3) default NULL,
            `resTime` datetime(3) default NULL,
            `rgpstatus` enum('addPeriod','autoRenewPeriod','renewPeriod','transferPeriod','pendingDelete','pendingRestore','redemptionPeriod') default NULL,
            `rgppostData` text default NULL,
            `rgpdelTime` datetime(3) default NULL,
            `rgpresTime` datetime(3) default NULL,
            `addPeriod` tinyint(3) unsigned default NULL,
            `autoRenewPeriod` tinyint(3) unsigned default NULL,
            `renewPeriod` tinyint(3) unsigned default NULL,
            `transferPeriod` tinyint(3) unsigned default NULL,
            `renewedDate` datetime(3) default NULL,
            `agp_exempted` tinyint(1) DEFAULT 0,
            `agp_request` datetime(3) default NULL,
            `agp_grant` datetime(3) default NULL,
            `agp_reason` text default NULL,
            `agp_status` varchar(30) default NULL,
            `tm_notice_accepted` datetime(3) default NULL,
            `tm_notice_expires` datetime(3) default NULL,
            `tm_notice_id` varchar(150) default NULL,
            `tm_notice_validator` varchar(30) default NULL,
            `tm_smd_id` text default NULL,
            `tm_phase` VARCHAR(100) NOT NULL DEFAULT 'NONE',
            `phase_name` VARCHAR(75) DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `name` (`name`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

        -- Domain Status Table
        CREATE TABLE IF NOT EXISTS `namingo_domain_status` (
            `id` int(10) NOT NULL AUTO_INCREMENT,
            `domain_id` int(10) NOT NULL,
            `status` varchar(100) NOT NULL,
            `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `domain_status_unique` (`domain_id`, `status`),
            CONSTRAINT `domain_status_ibfk_1` FOREIGN KEY (`domain_id`) REFERENCES `tbldomains`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

        -- DNSSEC Table
        CREATE TABLE IF NOT EXISTS `namingo_domain_dnssec` (
            `id` int(10) NOT NULL AUTO_INCREMENT,
            `domain_id` int(10) NOT NULL,
            `key_tag` int(11) NOT NULL,
            `algorithm` varchar(10) NOT NULL,
            `digest_type` varchar(10) NOT NULL,
            `digest` text NOT NULL,
            `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `key_tag` (`key_tag`),
            CONSTRAINT `domain_dnssec_ibfk_1` FOREIGN KEY (`domain_id`) REFERENCES `tbldomains`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";

        Capsule::unprepared($sql);
        namingo_registrar_install_v120_tables();
        namingo_registrar_upgrade_contact_validation_schema();
        namingo_registrar_install_v123_tables();
        namingo_registrar_install_v129_tables();

        return [
            'status' => 'success',
            'description' => 'Module activated successfully.',
        ];
    } catch (Throwable $e) {
        return [
            'status' => 'error',
            'description' => 'Activation failed: ' . $e->getMessage(),
        ];
    }
}

function namingo_registrar_install_v120_tables(): void
{
    $sql = "

    -- Resellers Table
    CREATE TABLE IF NOT EXISTS `namingo_resellers` (
        `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
        `identifier` varchar(100) NOT NULL,
        `name` varchar(255) NOT NULL,
        `email` varchar(255) DEFAULT NULL,
        `url` varchar(255) DEFAULT NULL,
        `country` char(2) DEFAULT NULL,
        `status` enum('active','suspended','terminated') NOT NULL DEFAULT 'active',
        `notes` text DEFAULT NULL,
        `created_at` datetime(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
        `updated_at` datetime(3) DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP(3),
        PRIMARY KEY (`id`),
        UNIQUE KEY `identifier` (`identifier`),
        KEY `status` (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- Reseller Domain Mapping Table
    CREATE TABLE IF NOT EXISTS `namingo_reseller_domains` (
        `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
        `reseller_id` int(10) unsigned NOT NULL,
        `domain` varchar(255) NOT NULL,
        `whmcs_domain_id` int(10) unsigned DEFAULT NULL,
        `created_at` datetime(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
        `updated_at` datetime(3) DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP(3),
        PRIMARY KEY (`id`),
        UNIQUE KEY `domain` (`domain`),
        KEY `reseller_id` (`reseller_id`),
        KEY `whmcs_domain_id` (`whmcs_domain_id`),
        CONSTRAINT `reseller_domains_reseller_fk`
            FOREIGN KEY (`reseller_id`) REFERENCES `namingo_resellers`(`id`)
            ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- ICANN / NIS2 Contact Validation Table
    CREATE TABLE IF NOT EXISTS `namingo_contact_validation` (
        `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
        `client_id` int(10) NOT NULL,
        `contact_id` int(10) unsigned NOT NULL DEFAULT 0,
        `is_validated` tinyint(1) unsigned NOT NULL DEFAULT 0,
        `validation_checked_at` datetime(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
        `validation_method` varchar(100) DEFAULT NULL,
        `validation_token` varchar(255) DEFAULT NULL,
        `validation_log` text DEFAULT NULL,
        `created_at` datetime(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
        `updated_at` datetime(3) DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP(3),
        PRIMARY KEY (`id`),
        UNIQUE KEY `client_contact` (`client_id`, `contact_id`),
        KEY `is_validated` (`is_validated`),
        KEY `validation_checked_at` (`validation_checked_at`),
        KEY `validation_token` (`validation_token`),
        CONSTRAINT `contact_validation_client_fk`
            FOREIGN KEY (`client_id`) REFERENCES `tblclients`(`id`)
            ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";

    Capsule::unprepared($sql);
}

function namingo_registrar_install_v123_tables(): void
{
    $sql = "

    -- Registrar Compliance Notifications
    CREATE TABLE IF NOT EXISTS `namingo_registrar_notifications` (
        `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        `domain_id` int(10) unsigned DEFAULT NULL,
        `domain` varchar(255) NOT NULL,
        `type` varchar(32) NOT NULL,
        `recipient` varchar(255) NOT NULL,
        `subject` varchar(255) DEFAULT NULL,
        `body` mediumtext NOT NULL,
        `metadata` json DEFAULT NULL,
        `sent_at` datetime(3) NOT NULL,
        `created_at` datetime(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
        PRIMARY KEY (`id`),
        KEY `domain_id` (`domain_id`),
        KEY `domain` (`domain`),
        KEY `type` (`type`),
        KEY `sent_at` (`sent_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    CREATE TABLE IF NOT EXISTS namingo_domain_validation (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        backend VARCHAR(32) NOT NULL,
        domain_id INT(10) UNSIGNED NOT NULL,
        domain_name VARCHAR(253) NOT NULL,
        verification_key VARCHAR(191) NOT NULL,
        contact_data_hash CHAR(64) NOT NULL,
        registrant_data_hash CHAR(64) NOT NULL,
        trigger_type ENUM(
            'registration',
            'transfer_in',
            'registrant_change',
            'contact_change',
            'bounce',
            'inaccuracy',
            'manual'
        ) NOT NULL,
        triggered_at DATETIME(3) NOT NULL,
        deadline_at DATETIME(3) NOT NULL,
        status ENUM('pending', 'verified', 'suspended', 'inactive') NOT NULL DEFAULT 'pending',
        token_hash CHAR(64) DEFAULT NULL,
        token_issued_at DATETIME(3) DEFAULT NULL,
        email_sent_at DATETIME(3) DEFAULT NULL,
        reminder_sent_at DATETIME(3) DEFAULT NULL,
        verified_at DATETIME(3) DEFAULT NULL,
        verification_method VARCHAR(32) DEFAULT NULL,
        verification_note TEXT DEFAULT NULL,
        client_hold_added TINYINT(1) NOT NULL DEFAULT 0,
        client_transfer_prohibited_added TINYINT(1) NOT NULL DEFAULT 0,
        suspended_at DATETIME(3) DEFAULT NULL,
        restored_at DATETIME(3) DEFAULT NULL,
        last_error TEXT DEFAULT NULL,
        is_current TINYINT(1) DEFAULT 1,
        ended_at DATETIME(3) DEFAULT NULL,
        created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
        updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
        PRIMARY KEY (id),
        UNIQUE KEY uq_domain_validation_current (backend, domain_id, is_current),
        KEY ix_domain_validation_deadline (status, deadline_at),
        KEY ix_domain_validation_hash (contact_data_hash, status),
        KEY ix_domain_validation_key (backend, verification_key, is_current)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";

    Capsule::unprepared($sql);
}

function namingo_registrar_install_v129_tables(): void
{
    $sql = "
    CREATE TABLE IF NOT EXISTS `namingo_reseller_rdds` (
        `domain` VARCHAR(253) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        `iana_id` INT UNSIGNED NOT NULL,
        `reseller_id` BIGINT UNSIGNED DEFAULT NULL,
        `mapping_id` BIGINT UNSIGNED DEFAULT NULL,
        `registrar_expires_at` CHAR(20) DEFAULT NULL,
        `public_rdds` JSON NOT NULL,
        `synced_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`domain`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ";

    Capsule::unprepared($sql);
}

function namingo_registrar_upgrade($vars): void
{
    $currentlyInstalledVersion = $vars['version'] ?? '1.2.1';

    if (version_compare($currentlyInstalledVersion, '1.2.0', '<')) {
        namingo_registrar_install_v120_tables();
    }

    if (version_compare($currentlyInstalledVersion, '1.2.2', '<')) {
        namingo_registrar_upgrade_contact_validation_schema();
    }

    if (version_compare($currentlyInstalledVersion, '1.2.3', '<')) {
        namingo_registrar_install_v123_tables();
    }

    if (version_compare($currentlyInstalledVersion, '1.2.9', '<')) {
        namingo_registrar_install_v129_tables();
    }
}

function namingo_registrar_deactivate(): array
{
    try {
        return [
            'status' => 'success',
            'description' => 'Module deactivated successfully. Data tables were preserved.',
        ];
    } catch (Throwable $e) {
        return [
            'status' => 'error',
            'description' => 'Deactivation failed: ' . $e->getMessage(),
        ];
    }
}

/**
 * Client area entrypoint
 */
function namingo_registrar_clientarea(array $vars): array
{
    if (isset($_GET['action']) && $_GET['action'] === 'check') {
        header('X-Content-Type-Options: nosniff');
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Invalid request method.']);
            exit;
        }

        $whoisServer = Capsule::table('tbladdonmodules')
            ->where('module', 'namingo_registrar')
            ->where('setting', 'whoisServer')
            ->value('value');

        $rdapServer = Capsule::table('tbladdonmodules')
            ->where('module', 'namingo_registrar')
            ->where('setting', 'rdapServer')
            ->value('value');

        $contactLink = Capsule::table('tbladdonmodules')
            ->where('module', 'namingo_registrar')
            ->where('setting', 'contactLink')
            ->value('value');

        // Prepare parameters for the handler function
        $params = array_merge($_POST, [
            'whoisServer' => $whoisServer,
            'rdapServer' => $rdapServer,
            'contactLink' => $contactLink,
        ]);

        $output = whois_check_handler($params);
        echo $output;
        exit;
    }

    $page = isset($_GET['page']) ? (string)$_GET['page'] : 'validation';

    // Basic allowlist so no one can request arbitrary template file names
    $routes = [
        'validation' => 'validation',
        'tmch'  => 'tmch',
        'whois'  => 'whois',
        'contact'  => 'contact',
    ];

    if (!isset($routes[$page])) {
        return [
            'pagetitle'    => 'Not found',
            'templatefile' => 'error',
            'requirelogin' => false,
            'vars'         => [
                'errorTitle' => 'Page not found',
                'errorMsg'   => 'Unknown page.',
            ],
        ];
    }

    if ($page === 'validation') {
        $message = '';
        $isError = false;
        $template = $vars['template'];

        $token = isset($_GET['token']) ? trim((string)$_GET['token']) : '';
        $token = preg_replace('/[^A-Za-z0-9_\-]/', '', $token);

        if ($token) {
            try {
                $validation = Capsule::table('namingo_contact_validation')
                    ->where('validation_token', $token)
                    ->first();

                if ($validation) {
                    if ((int) $validation->is_validated === 0) {
                        Capsule::table('namingo_contact_validation')
                            ->where('id', $validation->id)
                            ->update([
                                'is_validated' => 1,
                                'validation_checked_at' => Capsule::raw('CURRENT_TIMESTAMP(3)'),
                                'validation_method' => $validation->validation_method ?: 'email',
                                'validation_token' => null,
                                'validation_log' => trim(
                                    ((string) ($validation->validation_log ?? '')) .
                                    "\nValidated by email token on " . date('c')
                                ),
                            ]);

                        $message = 'Contact information validated successfully!';
                    } else {
                        $message = 'Error: Contact information is already validated.';
                        $isError = true;
                    }
                } else {
                    $client = Capsule::table('namingo_contact')
                        ->where('validation_log', $token)
                        ->first();

                    if ($client && (string) $client->validation === '0') {
                        Capsule::table('namingo_contact')
                            ->where('id', $client->id)
                            ->update([
                                'validation' => 1,
                                'validation_stamp' => Capsule::raw('CURRENT_TIMESTAMP(3)'),
                            ]);

                        $message = 'Contact information validated successfully!';
                    } else {
                        $message = 'Error: Invalid or already validated validation token.';
                        $isError = true;
                    }
                }
            } catch (Throwable $e) {
                $message = 'Error: ' . $e->getMessage();
                $isError = true;
            }
        } else {
            $message = 'Please provide a validation token.';
            $isError = true;
        }

        return [
            'pagetitle' => 'Contact Validation',
            'breadcrumb' => ['index.php?m=namingo_registrar&page=validation' => 'Contact Validation'],
            'templatefile' => 'validation',
            'requirelogin' => false,
            'vars' => [
                'message' => $message,
                'isError' => $isError,
                'template' => $template,
            ],
        ];
    }

    if ($page === 'tmch') {
        $modulelink = $vars['modulelink'];
        $systemUrl = $vars['systemurl'];
        $tmchUser = $vars['tmch_username'] ?? '';
        $tmchPass = $vars['tmch_password'] ?? '';
        $useTest  = !empty($vars['tmch_test_server']);

        $lookupKey = isset($_GET['lookupKey']) ? trim((string)$_GET['lookupKey']) : '';
        $domain = isset($_GET['domain']) ? strtolower(trim((string)$_GET['domain'])) : '';
        if ($domain === '' || !filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
            throw new Exception('Invalid domain');
        }

        if ($lookupKey === '' || strpos($lookupKey, '..') !== false || strpos($lookupKey, '\\') !== false
            || preg_match("/[\r\n]/", $lookupKey)) {
            throw new Exception('Invalid lookupKey');
        }

        $lookupKey = implode('/', array_map('rawurlencode', explode('/', $lookupKey)));

        if ($lookupKey) {
            $baseUrl = $useTest
                ? 'https://test.tmcnis.org/cnis/'
                : 'https://tmcnis.org/cnis/';

            $url = $baseUrl . $lookupKey . '.xml';

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_TIMEOUT, 20);
            curl_setopt($ch, CURLOPT_USERPWD, $tmchUser . ":" . $tmchPass);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_SSLVERSION, CURL_SSLVERSION_TLSv1_2);
            curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
            curl_setopt($ch, CURLOPT_HEADER, 0);
            $xml = curl_exec($ch);

            if (curl_errno($ch)) {
                $error = curl_error($ch);
            }
            $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($xml && str_starts_with(ltrim($xml), '<')) {
                libxml_use_internal_errors(true);

                $xml_object = simplexml_load_string($xml);

                if ($xml_object === false) {
                    $error = 'Error parsing claims notice';
                    return [
                        'pagetitle' => 'TMCH Claims Notice',
                        'breadcrumb' => ['index.php?m=namingo_registrar&page=tmch' => 'TMCH Claims Notice'],
                        'templatefile' => 'tmch',
                        'modulelink' => $modulelink,
                        'systemurl' => $systemUrl,
                        'requirelogin' => false,
                        'vars' => [
                            'error' => htmlspecialchars($error),
                        ],
                    ];
                }

                libxml_clear_errors();

                $xml_object->registerXPathNamespace("tmNotice", "urn:ietf:params:xml:ns:tmNotice-1.0");
                $claims = $xml_object->xpath('//tmNotice:claim');

                $noticeIdNodes = $xml_object->xpath('//tmNotice:id');
                $notAfterNodes = $xml_object->xpath('//tmNotice:notAfter');

                $noticeID = !empty($noticeIdNodes) ? trim((string)$noticeIdNodes[0]) : '';
                $notAfter = !empty($notAfterNodes) ? trim((string)$notAfterNodes[0]) : '';

                if (!isset($_SESSION['namingo_tmch_claims'][$domain])) {
                    $_SESSION['namingo_tmch_claims'][$domain] = [];
                }

                if ($noticeID !== '') {
                    $_SESSION['namingo_tmch_claims'][$domain]['noticeID'] = $noticeID;
                }
                if ($notAfter !== '') {
                    $_SESSION['namingo_tmch_claims'][$domain]['notAfter'] = $notAfter;
                }

                $note = "This message is a notification that you have applied for a domain name that matches a trademark record submitted to the Trademark Clearinghouse. Your eligibility to register this domain name will depend on your intended use and if it is similar or relates to the trademarks listed below." . PHP_EOL;

                $note .= "Please be aware that your rights to register this domain name may not be protected as a noncommercial use or 'fair use' in accordance with the laws of your country. It is crucial that you read and understand the trademark information provided, including the trademarks, jurisdictions, and goods and services for which the trademarks are registered." . PHP_EOL;

                $note .= "It's also important to note that not all jurisdictions review trademark applications closely, so some of the trademark information may exist in a national or regional registry that does not conduct a thorough review of trademark rights prior to registration. If you have any questions, it's recommended that you consult with a legal expert or attorney on trademarks and intellectual property for guidance." . PHP_EOL;

                $note .= "By continuing with this registration, you're representing that you have received this notice and understand it and, to the best of your knowledge, your registration and use of the requested domain name will not infringe on the trademark rights listed below." . PHP_EOL;

                $note .= "The following " . count($claims) . " marks are listed in the Trademark Clearinghouse:" . PHP_EOL;

                $note .= PHP_EOL;

                foreach ($claims as $claim) {
                    $elements = $claim->xpath('.//*');
                    $firstHolder = true;
                    $firstContact = true;
                    foreach ($elements as $element) {
                        $elementName = trim($element->getName());
                        $elementText = trim((string) $element);
                        if (!empty($elementName) && !empty($elementText)) {
                            if ($element->xpath('..')[0]->getName() == "holder" && $firstHolder) {
                                $note .= "Trademark Registrant: " . PHP_EOL;
                                $firstHolder = false;
                            }
                            if ($element->xpath('..')[0]->getName() == "contact" && $firstContact) {
                                $note .= "Trademark Contact: " . PHP_EOL;
                                $firstContact = false;
                            }
                            $note .= $elementName . ": " . $elementText . PHP_EOL;
                        }
                    }
                    $note .= PHP_EOL;
                }

                return [
                    'pagetitle' => 'TMCH Claims Notice',
                    'breadcrumb' => ['index.php?m=namingo_registrar&page=tmch' => 'TMCH Claims Notice'],
                    'templatefile' => 'tmch',
                    'modulelink' => $modulelink,
                    'systemurl' => $systemUrl,
                    'requirelogin' => false,
                    'vars' => [
                        'note' => nl2br(htmlspecialchars($note)),
                    ],
                ];
            } else {
                $error = 'No claims notice loaded';
                return [
                    'pagetitle' => 'TMCH Claims Notice',
                    'breadcrumb' => ['index.php?m=namingo_registrar&page=tmch' => 'TMCH Claims Notice'],
                    'templatefile' => 'tmch',
                    'modulelink' => $modulelink,
                    'systemurl' => $systemUrl,
                    'requirelogin' => false,
                    'vars' => [
                        'error' => htmlspecialchars($error),
                    ],
                ];
            }
        } else {
            return [
                'pagetitle' => 'TMCH Claims Notice',
                'breadcrumb' => ['index.php?m=namingo_registrar&page=tmch' => 'TMCH Claims Notice'],
                'templatefile' => 'tmch',
                'requirelogin' => false,
            ];
        }
    }

    if ($page === 'whois') {
        $modulelink = $vars['modulelink'];
        $systemUrl = $vars['systemurl'];
        $whoisServer = $vars['whoisServer'];
        $rdapServer = $vars['rdapServer'];
        $contactLink = $vars['contactLink'];

        return [
            'pagetitle' => 'Domain Lookup',
            'breadcrumb' => ['index.php?m=whois' => 'Domain Lookup'],
            'templatefile' => 'whois',
            'requirelogin' => false,
            'vars' => [
                'modulelink' => $modulelink,
                'systemurl' => $systemUrl,
                'whoisServer' => $whoisServer,
                'rdapServer' => $rdapServer,
                'contactLink' => $contactLink,
            ],
        ];
    }

    if ($page === 'contact') {
        $modulelink = $vars['modulelink'];
        $systemUrl = $vars['systemurl'];
        $domain = is_string($_GET['domain'] ?? null) ? trim($_GET['domain']) : '';
        if (str_ends_with($domain, '.')) {
            $domain = substr($domain, 0, -1);
        }

        $success = null;
        $error = null;

        if ($domain === '') {
            $error = "Error: You must specify a domain.";
        } elseif (strlen($domain) > 1024) {
            $domain = '';
            $error = "Error: Invalid domain format.";
        } else {
            // Prefer a local registration, including an IDN stored in Unicode.
            $local = Capsule::table('tbldomains')->where('domain', $domain)->exists();
            if (!$local && preg_match('/[^\x00-\x7f]/', $domain)) {
                $domain = idn_to_ascii($domain, IDNA_NONTRANSITIONAL_TO_ASCII, INTL_IDNA_VARIANT_UTS46) ?: '';
                $local = $domain !== '' && Capsule::table('tbldomains')->where('domain', $domain)->exists();
            }
            if (!$local) {
                // Only redirect an initial visit. Never forward a submitted message.
                if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($url = namingo_registrar_reseller_contact_url(strtolower($domain))) !== null) {
                    header('Location: ' . $url, true, 302);
                    exit;
                }
                $domain = '';
                $error = "Error: The specified domain does not exist.";
            }
        }

        if (!$error && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $submissionResult = contact_handleSubmission($domain);
            if ($submissionResult === true) {
                $success = "Your message has been sent successfully!";
            } else {
                $error = $submissionResult;
            }
        }

        return [
            'pagetitle' => 'Domain Registrant Contact',
            'breadcrumb' => ['index.php?m=contact' => 'Domain Registrant Contact'],
            'templatefile' => 'contact',
            'requirelogin' => false,
            'vars' => [
                'modulelink' => $modulelink,
                'systemurl' => $systemUrl,
                'domain' => $domain,
                'success' => $success,
                'error' => $error,
            ],
        ];
    }

    // fallback
    return [
        'pagetitle'    => 'Error',
        'templatefile' => 'error',
        'requirelogin' => false,
        'vars'         => [
            'errorTitle' => 'Error',
            'errorMsg'   => 'Unhandled route.',
        ],
    ];
}

function whois_check_handler($params)
{
    $whoisServer = $params['whoisServer'];
    $rdapServer = 'https://' . $params['rdapServer'] . '/domain/';

    $domain = $params['domain'] ?? null;
    $type = $params['type'] ?? null;

    if (!is_string($domain) || !is_string($type) ||
        $domain === '' || strlen($domain) > 253 ||
        !in_array($type, ['whois', 'rdap'], true)) {
        http_response_code(400);
        return json_encode(['error' => 'Invalid input.']);
    }

    if (mb_check_encoding($domain, 'UTF-8') &&
        !filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
        $domain = idn_to_ascii($domain, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
    }

    if (!$domain || !filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
        http_response_code(400);
        return json_encode(['error' => 'Invalid domain.']);
    }

    if ($type === 'whois') {
        $output = '';
        $socket = @fsockopen($whoisServer, 43, $errno, $errstr, 5);

        if (!$socket) {
            http_response_code(502);
            return json_encode(['error' => "Error fetching WHOIS data."]);
        }
        
        stream_set_timeout($socket, 2);
        $deadline = microtime(true) + 10;

        if (fwrite($socket, $domain . "\r\n") === false) {
            fclose($socket);
            http_response_code(502);
            return json_encode(['error' => 'WHOIS query failed.']);
        }

        while (!feof($socket) && microtime(true) < $deadline) {
            $chunk = fread($socket, min(8192, 1048577 - strlen($output)));
            if ($chunk === false || stream_get_meta_data($socket)['timed_out']) {
                break;
            }
            $output .= $chunk;
            if (strlen($output) > 1048576) {
                break;
            }
        }
        $complete = feof($socket);
        fclose($socket);
        
        if (!$complete || strlen($output) > 1048576) {
            http_response_code(502);
            return json_encode(['error' => 'WHOIS timeout or response too large.']);
        }

        header('Content-Type: text/plain; charset=utf-8');
    } elseif ($type === 'rdap') {
        $ch = curl_init();
        $output = '';
        $tooLarge = false;
        curl_setopt($ch, CURLOPT_URL, $rdapServer . rawurlencode($domain));
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_PROTOCOLS_STR, 'HTTPS');
        curl_setopt($ch, CURLOPT_WRITEFUNCTION, static function ($ch, $data) use (&$output, &$tooLarge) {
            if (strlen($output) + strlen($data) > 1048576) {
                $tooLarge = true;
                return 0;
            }
            $output .= $data;
            return strlen($data);
        });

        $result = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($result === false || ($status !== 404 && ($status < 200 || $status >= 300))) {
            http_response_code(502);
            return json_encode(['error' => $tooLarge ? 'RDAP response too large.' : 'Error fetching RDAP data.']);
        }

        if (!$output) {
            http_response_code(502);
            return json_encode(['error' => 'Error fetching RDAP data.']);
        }

        header('Content-Type: application/rdap+json; charset=utf-8');
    }

    return $output;
}

function namingo_registrar_reseller_contact_url(string $domain): ?string
{
    if (!str_contains($domain, '.') || str_ends_with($domain, '.')
        || !filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) || filter_var($domain, FILTER_VALIDATE_IP)) {
        return null;
    }

    $path = getenv('NAMINGO_REGISTRAR_CONFIG') ?: '/opt/registrar/automation/config.php';
    if (!is_readable($path)) {
        return null;
    }

    $config = [];
    try {
        require $path;
    } catch (Throwable) {
        return null;
    }

    $reseller = $config['rdds']['reseller'] ?? [];
    $iana = filter_var($config['escrow']['ianaID'] ?? null, FILTER_VALIDATE_INT);
    $url = $reseller['contact_url'] ?? '';
    if (($reseller['enabled'] ?? false) !== true || $iana < 1
        || strtolower($config['escrow']['backend'] ?? '') !== 'whmcs'
        || !is_string($url) || !filter_var($url, FILTER_VALIDATE_URL)
        || parse_url($url, PHP_URL_SCHEME) !== 'https' || strpbrk($url, '?#@') !== false
        || !Capsule::schema()->hasTable('namingo_reseller_rdds')) {
        return null;
    }

    $imported = Capsule::table('namingo_reseller_rdds')
        ->where('domain', $domain)
        ->where('iana_id', $iana)
        ->whereRaw('synced_at >= CURRENT_TIMESTAMP - INTERVAL 1 HOUR')
        ->exists();

    return $imported ? $url . '?domain=' . rawurlencode($domain) : null;
}

function contact_handleSubmission(string $domain): bool|string
{
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $message = trim((string) ($_POST['message'] ?? ''));

    if ($name === '' || $email === '' || $message === '') {
        return 'Error: All fields are required.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Error: Please enter a valid email address.';
    }

    $domainRecord = Capsule::table('tbldomains')
        ->select(['id', 'userid', 'domain', 'status'])
        ->where('domain', $domain)
        ->first();

    if (!$domainRecord) {
        return 'Error: The specified domain does not exist.';
    }

    $result = localAPI('SendEmail', [
        'id' => (int) $domainRecord->id,
        'customtype' => 'domain',
        'customsubject' => 'Contact Form Submission for Domain: ' . $domain,
        'custommessage' => nl2br(
            htmlspecialchars(
                "Name: {$name}\nEmail: {$email}\nMessage:\n{$message}",
                ENT_QUOTES | ENT_SUBSTITUTE,
                'UTF-8'
            )
        ),
    ]);

    if (($result['result'] ?? '') === 'success') {
        return true;
    }

    return $result['message'] ?? 'Error: Unable to send the message.';
}

function namingo_registrar_upgrade_contact_validation_schema(): void
{
    if (!Capsule::schema()->hasTable('namingo_contact_validation')) {
        return;
    }

    if (!Capsule::schema()->hasColumn('namingo_contact_validation', 'contact_id')) {
        Capsule::statement(
            "ALTER TABLE `namingo_contact_validation`
             ADD `contact_id` int(10) unsigned NOT NULL DEFAULT 0
             AFTER `client_id`"
        );
    }

    $pairIndex = Capsule::select(
        "SHOW INDEX FROM `namingo_contact_validation`
         WHERE Key_name = 'client_contact'"
    );

    if (!$pairIndex) {
        Capsule::statement(
            "ALTER TABLE `namingo_contact_validation`
             ADD UNIQUE KEY `client_contact` (`client_id`, `contact_id`)"
        );
    }

    $legacyIndex = Capsule::select(
        "SHOW INDEX FROM `namingo_contact_validation`
         WHERE Key_name = 'client_id'"
    );

    if ($legacyIndex) {
        Capsule::statement(
            "ALTER TABLE `namingo_contact_validation`
             DROP INDEX `client_id`"
        );
    }
}