<?php
/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the website, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * ABSPATH
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'SuperEmployee' );

/** Database username */
define( 'DB_USER', 'supermployeedb' );

/** Database password */
define( 'DB_PASSWORD', 'mploy226270' );

/** Database hostname */
define( 'DB_HOST', 'localhost' );

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8mb4' );

/** The database collate type. Don't change this if in doubt. */
define( 'DB_COLLATE', '' );

/**#@+
 * Authentication unique keys and salts.
 *
 * Change these to different unique phrases! You can generate these using
 * the {@link https://api.wordpress.org/secret-key/1.1/salt/ WordPress.org secret-key service}.
 *
 * You can change these at any point in time to invalidate all existing cookies.
 * This will force all users to have to log in again.
 *
 * @since 2.6.0
 */
define( 'AUTH_KEY',         'G,tvZ}&,@6C@r&uUz%ULJ&xpO B#_uU~!KD 9oLMCPCb8+KeF!I<6w-OzCC&/0.i' );
define( 'SECURE_AUTH_KEY',  'ms1(#]NF)k^jy|!m^}M)EUrEt$]zi)!Nl{`?>*8TO5tQ5#}!,#=2v.,=:{We1bBu' );
define( 'LOGGED_IN_KEY',    '%8~z1[U%6-(t:w*_8el^RBHm+XO7cJJs9Y.!XeujW6UPC/?_4*2JRUz3fiO,.>Pz' );
define( 'NONCE_KEY',        'YcZT_30fXOQ>bj6?=l%a~Z.f{wAN|R0fWl1GfL?;#ro;;*QygcXQ]U&]Q!QX$X>c' );
define( 'AUTH_SALT',        '}}e$ozZ9FVWd`MWU!xB@uBHZ!#xe(0UCCn>85noB#%vnBdx,wHo?z<+rw4j(sm!^' );
define( 'SECURE_AUTH_SALT', 'WWp?z(t}/K1 .B@k>ez}g@HKrkiAr0!(q+&c]TsS~x)fT6@CC83~_I8d&qTrWHeC' );
define( 'LOGGED_IN_SALT',   'vI_pC=8g%0Fm&V[!(&3IY!D@4Y~%Rv>K=--3iJ=JZ[/F[>BPdm{VabJ(+Oo4@A5M' );
define( 'NONCE_SALT',       '2konL>HqOE0w|{>t#h9&IO?3Z[o1MMH ylD)t6?DD&ja)yLSowhf&s)vT_F6I$-P' );

/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 *
 * At the installation time, database tables are created with the specified prefix.
 * Changing this value after WordPress is installed will make your site think
 * it has not been installed.
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/#table-prefix
 */
$table_prefix = 'wp_';

/**
 * For developers: WordPress debugging mode.
 *
 * Change this to true to enable the display of notices during development.
 * It is strongly recommended that plugin and theme developers use WP_DEBUG
 * in their development environments.
 *
 * For information on other constants that can be used for debugging,
 * visit the documentation.
 *
 * @link https://developer.wordpress.org/advanced-administration/debug/debug-wordpress/
 */
define( 'WP_DEBUG', false );

/* Add any custom values between this line and the "stop editing" line. */



/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
