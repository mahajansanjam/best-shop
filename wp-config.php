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
define( 'DB_NAME', 'best' );

/** Database username */
define( 'DB_USER', 'root' );

/** Database password */
define( 'DB_PASSWORD', '' );

/** Database hostname */
define( 'DB_HOST', '127.0.0.1' );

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
define( 'AUTH_KEY',         'm&BW=~$VySj0^BPM~eB_UAGl3U/XDa![l+P21A)B[>bg8)_#PI|b,$_Ai}6?5^^l' );
define( 'SECURE_AUTH_KEY',  ',#BJ-e]=8a5DqP0tVoms&QUU#]>-^Y+(tssPQ.GB@,ucoG:%lH-RygfZeZnA3ctG' );
define( 'LOGGED_IN_KEY',    ']Ehi^OKo?I9jA91t|Y]qAhDUKwfdJ1^5gdg:=&Cz=]w23|)wvd+z}426<s_0lzYp' );
define( 'NONCE_KEY',        'k_5#cvDM9!OedZk?m]O>&R:)=Q7D_1jW2rX9J$&<uE5S}b&%lBc=[qc[i=4nr2P1' );
define( 'AUTH_SALT',        'CQY)=]m3joCP)0){(*3m;sX1Ip7Acg]&, (w=*(x.+>i%)P9gtOfqbsm=[p+&wZ!' );
define( 'SECURE_AUTH_SALT', '`WJG?3l9g ,3bQbqlhsHM+k=}H(6bGt;J7JiieLyP$h/SU8hx4wI`4I&NzEcp@BO' );
define( 'LOGGED_IN_SALT',   'DDy%/h#~1>Qz,j`P5$b%arsDv*FU=B*&yC&.OD<sylPhwm!=Xmh=&H)A9?w*3AX)' );
define( 'NONCE_SALT',       '>:-Ff[mEyA(&P 1v0i+Jm,twQxbRK  JW$=,MkV)u_Uf#xHE|FQo<7N7f:8q<SK+' );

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
