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
define( 'DB_NAME', 'newsupdb' );

/** Database username */
define( 'DB_USER', 'newsupuser' );

/** Database password */
define( 'DB_PASSWORD', '123456' );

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
define( 'AUTH_KEY',         'I9nHFz%rA3rT/J)O|cx!|#}o#[@8]_zx<(b~;w%viq_]YN/.n9f~dkC9K. v<S2r' );
define( 'SECURE_AUTH_KEY',  'oZXp{|~PugFUhyS8wh0v +C+/=!X[K?Bf !@5!;/oUGYFXu+RW=pJ@KOBKrK./P&' );
define( 'LOGGED_IN_KEY',    'd*g=j/%^tPL+!LSiPabsV ]4DD|y!d);M!mXkn2;^YIQOz(0%Djst_3F7y22?o7J' );
define( 'NONCE_KEY',        'lw*}ROMat`A-w{x:DA]WN$G*WTl~[6(btn|zx[R.kP^]77FaCXC`M1bi$ i8p-_ ' );
define( 'AUTH_SALT',        'pRFv9W/RNB}ycx i5H C2VKJdWTK8|GFY!p>>%2;D*V7gji2EkflyL*WXtCyo;I=' );
define( 'SECURE_AUTH_SALT', '+;JD{j`X<6-Hgyj;<B^aZl47P:ap!)=NN_Aj&9@6n3{2/ya//k2u:5c0dDQajrvB' );
define( 'LOGGED_IN_SALT',   'D-Uq@r`X}rBAw:x+]#gb:t^nnd[y/gdoQ!;Ab 9m]%_<vc=3*=a1&zV:?oSDz/#p' );
define( 'NONCE_SALT',       '{s;p|&:4Kc)g9cgFcf7$}N1JYsUmTT]EhaRXk25xces5l.TwyG&P~/t?Xq^4=}hH' );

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
