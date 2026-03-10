<?php
namespace EOM\Core;

class Activator
{
    public static function activate()
    {
        global $wpdb;
        $charset = $wpdb->get_charset_collate();
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        // Таблиця голосів
        dbDelta("
        CREATE TABLE {$wpdb->prefix}eom_votes (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            voter_email VARCHAR(255),
            voter_name VARCHAR(255),
            employee_email VARCHAR(255),
            month_key VARCHAR(7),
            ip_address VARCHAR(45),
            user_agent TEXT,
            fingerprint VARCHAR(255),
            is_anonymous TINYINT(1),
            created_at DATETIME,
            PRIMARY KEY (id),
            gratitude_text TEXT,
            value_type VARCHAR(20),
            KEY voter_email (voter_email),
            KEY employee_email (employee_email),
            KEY month_key (month_key),
            KEY ip_address (ip_address)
        ) $charset;
        ");

        // Таблиця результатів
        dbDelta("
        CREATE TABLE {$wpdb->prefix}eom_results (
            id BIGINT UNSIGNED AUTO_INCREMENT,
            month_key VARCHAR(7),
            employee_email VARCHAR(255),
            place INT,
            votes INT,
            PRIMARY KEY (id),
            KEY month_key (month_key)
        ) $charset;
        ");

        // Таблиця fraud log
        dbDelta("
        CREATE TABLE {$wpdb->prefix}eom_fraud_log (
            id BIGINT UNSIGNED AUTO_INCREMENT,
            voter_email VARCHAR(255),
            ip_address VARCHAR(45),
            reason VARCHAR(255),
            created_at DATETIME,
            PRIMARY KEY (id)
        ) $charset;
        ");
    }

    public static function deactivate()
    {
        wp_clear_scheduled_hook('eom_calculate_results');
    }
}
