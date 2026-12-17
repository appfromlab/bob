<?php
/**
 * Helper utilities for Bob plugin manager
 *
 * This class provides utility methods for managing WordPress plugin configuration,
 * file operations, and PHP-Scoper configuration for the Appfromlab Bob plugin manager.
 *
 * @package Appfromlab\Bob
 */

namespace Appfromlab\Bob;

use Appfromlab\Bob\HelperScoper;

/**
 * Helper class for tools
 *
 * Provides utility methods for file handling, configuration management, and plugin operations.
 */
class Helper {

	/**
	 * Find the composer.json path of the WordPress plugin
	 *
	 * Traverses up the directory tree to locate the composer.json file that contains
	 * the appfromlab/bob configuration.
	 *
	 * @return string The path to composer.json, or empty string if not found.
	 */
	public static function findComposerJsonPath() {

		$current_dir    = dirname( __DIR__ );
		$max_iterations = 6;
		$iteration      = 0;

		// Traverse up the directory tree looking for composer.json.
		while ( dirname( $current_dir ) !== $current_dir && $iteration < $max_iterations ) {

			$composer_json_path = $current_dir . DIRECTORY_SEPARATOR . 'composer.json';

			if ( file_exists( $composer_json_path ) ) {
				$composer = json_decode( file_get_contents( $composer_json_path ), true );

				// Check if this is the right composer.json with appfromlab/bob configuration.
				if ( ! empty( $composer ) && ! empty( $composer['extra']['appfromlab/bob'] ) ) {
					return $composer_json_path;
				}
			}

			// Go up one directory.
			$current_dir = dirname( $current_dir );

			++$iteration;
		}

		return '';
	}

	/**
	 * Get file and folder paths
	 *
	 * Returns an array of paths for plugin directories and files based on the
	 * composer.json configuration.
	 *
	 * @return array Associative array of path configurations.
	 */
	private static function getPaths() {

		$output = array();

		// assume this package is installed in plugin vendor folder.
		$composer_plugin_dir = dirname( __DIR__ ) . DIRECTORY_SEPARATOR;

		// find the WordPress plugin composer.json.
		$composer_json_file_path = self::findComposerJsonPath();

		if ( ! empty( $composer_json_file_path ) ) {
			$plugin_dir = dirname( $composer_json_file_path ) . DIRECTORY_SEPARATOR;

			$output = array(
				'root_dir'                          => $composer_plugin_dir,
				'template_dir'                      => $composer_plugin_dir . 'template' . DIRECTORY_SEPARATOR,
				'plugin_composer_file'              => $plugin_dir . 'composer.json',
				'plugin_composer_lock_file'         => $plugin_dir . 'composer.lock',
				'plugin_dir'                        => $plugin_dir,
				'plugin_file'                       => '',
				'plugin_bin_dir'                    => $plugin_dir . '.bin' . DIRECTORY_SEPARATOR,
				'plugin_extra_dir'                  => $plugin_dir . '.afl-extra' . DIRECTORY_SEPARATOR,
				'plugin_extra_config_dir'           => $plugin_dir . '.afl-extra' . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR,
				'plugin_extra_tools_dir'            => $plugin_dir . '.afl-extra' . DIRECTORY_SEPARATOR . 'tools' . DIRECTORY_SEPARATOR,
				'plugin_extra_readme_dir'           => $plugin_dir . '.afl-extra' . DIRECTORY_SEPARATOR . 'readme' . DIRECTORY_SEPARATOR,
				'plugin_language_dir'               => $plugin_dir . 'languages' . DIRECTORY_SEPARATOR,
				'plugin_readme_file'                => $plugin_dir . 'readme.txt',
				'plugin_vendor_dir'                 => $plugin_dir . 'vendor' . DIRECTORY_SEPARATOR,
				'plugin_vendor_prefixed_dir'        => $plugin_dir . 'vendor-prefixed' . DIRECTORY_SEPARATOR,
				'plugin_scoper_build_dir'           => dirname( $plugin_dir ) . DIRECTORY_SEPARATOR . '.afl-scoper-build' . DIRECTORY_SEPARATOR,
				'plugin_scoper_ignore_file'         => $plugin_dir . '.scoperignore',
				'plugin_scoper_stage_1_config_file' => $plugin_dir . '.scoper.1.php',
				'plugin_scoper_stage_2_config_file' => $plugin_dir . '.scoper.2.php',
				'plugin_distribution_dir'           => dirname( $plugin_dir ) . DIRECTORY_SEPARATOR . '.afl-dist' . DIRECTORY_SEPARATOR,
				'plugin_distribution_ignore_file'   => $plugin_dir . '.distignore',
				'plugin_boilerplate_pot_file'       => $plugin_dir . 'languages' . DIRECTORY_SEPARATOR . 'afl-plugin-boilerplate.pot',
				'plugin_boilerplate_main_file'      => $plugin_dir . 'afl-plugin-boilerplate.php',
			);
		}

		return $output;
	}

	/**
	 * Get general plugin configuration
	 *
	 * Loads and validates the plugin configuration from composer.json extra section.
	 * Exits with error if configuration is missing or invalid.
	 *
	 * @return array Plugin configuration array with paths and settings.
	 */
	public static function getConfig() {

		// Check if composer.json exists.
		$paths = self::getPaths();

		if ( ! empty( $paths['plugin_composer_file'] ) && file_exists( $paths['plugin_composer_file'] ) ) {
			$composer = json_decode(
				file_get_contents( $paths['plugin_composer_file'] ),
				true
			);
		} else {
			echo "ERROR: composer.json not found.\n";
			exit( 1 );
		}

		if (
			empty( $composer )
			|| ! is_array( $composer )
			|| ! isset( $composer['extra'] )
			|| ! is_array( $composer['extra'] )
			|| ! isset( $composer['extra']['appfromlab/bob'] )
			|| ! is_array( $composer['extra']['appfromlab/bob'] )
		) {
			echo "Composer.json ['extra']['appfromlab/bob'] not setup.\n";
			exit( 1 );
		}

		$must_have_keys = array(
			'plugin_folder_name' => true,
			'plugin_version_constant' => true,
			'plugin_tested_up_to' => true,
			'plugin_stable_tag' => false,
		);

		foreach ( $must_have_keys as $tmp_config_key => $tmp_must_have_key ) {
			if ( $tmp_must_have_key ) {
				if ( empty( $composer['extra']['appfromlab/bob'][ $tmp_config_key ] ) ) {
					echo "ERROR: Missing composer.json ['extra']['appfromlab/bob']['{$tmp_config_key}'].\n";
					exit( 1 );
				}
			} else {
				$composer['extra']['appfromlab/bob'][ $tmp_config_key ] = '';
			}
		}

		// Tested up to must be major.minor only (e.g. 6.9).
		if ( ! preg_match( '/^\d+\.\d+$/', trim( (string) $composer['extra']['appfromlab/bob']['plugin_tested_up_to'] ) ) ) {
			echo "ERROR: composer.json ['extra']['appfromlab/bob']['plugin_tested_up_to'] must be in X.Y format (e.g. 6.9).\n";
			exit( 1 );
		}

		$config          = $composer['extra']['appfromlab/bob'];
		$config['paths'] = $paths;

		// Generate path to main plugin file.
		$config['paths']['plugin_file'] = $config['paths']['plugin_dir'] . $config['plugin_folder_name'] . '.php';

		// Setup additional paths that depend on plugin_folder_name.
		$config['paths']['plugin_scoper_build_dir'] = $config['paths']['plugin_scoper_build_dir'] . $config['plugin_folder_name'] . DIRECTORY_SEPARATOR;
		$config['paths']['plugin_distribution_dir'] = $config['paths']['plugin_distribution_dir'] . $config['plugin_folder_name'] . DIRECTORY_SEPARATOR;

		return $config;
	}

	/**
	 * Get the plugin header data in associative array
	 *
	 * Extracts standard WordPress plugin headers from the main plugin file.
	 *
	 * @param string $plugin_file Path to the main plugin file.
	 * @return array Plugin header data.
	 */
	public static function getPluginHeaders( $plugin_file ) {

		$default_headers = array(
			'Plugin Name'       => '',
			'Plugin URI'        => '',
			'Version'           => '',
			'Description'       => '',
			'Author'            => '',
			'Author URI'        => '',
			'Text Domain'       => '',
			'Domain Path'       => '',
			'Network'           => '',
			'Requires at least' => '',
			'Requires PHP'      => '',
			'Update URI'        => '',
			'Requires Plugins'  => '',
			'License'           => '',
			'License URI'       => '',
			'Tags'              => '',
		);

		return self::getFileData( $plugin_file, $default_headers );
	}

	/**
	 * Extract File Header Data based on headers given
	 *
	 * Reads the first 8KB of a file and extracts header data based on the provided
	 * header keys using regex pattern matching.
	 *
	 * @param string $file      Path to the file to read.
	 * @param array  $headers   Associative array of headers to extract.
	 * @return array Associative array with extracted header data.
	 */
	public static function getFileData( $file, $headers ) {

		// Pull only the first 8 KB of the file in.
		$file_data = file_get_contents( $file, false, null, 0, 8 * 1024 );

		if ( false === $file_data ) {
			$file_data = '';
		}

		// Make sure we catch CR-only line endings.
		$file_data = str_replace( "\r", "\n", $file_data );

		if ( empty( $headers ) ) {
			$headers = array();
		}

		foreach ( $headers as $field => $field_value ) {
			if ( preg_match( '/^(?:[ \t]*<\?php)?[ \t\/*#@]*' . preg_quote( $field, '/' ) . ':(.*)$/mi', $file_data, $match ) && $match[1] ) {
				$headers[ $field ] = trim( $match[1] );
			} else {
				$headers[ $field ] = '';
			}
		}

		return $headers;
	}

	/**
	 * Replace a file content based on regex pattern
	 *
	 * Performs regex-based find and replace on one or more files and outputs the results.
	 * Exits with error if pattern match fails.
	 *
	 * @param array $files_regex_pattern Associative array with format: 'file_path' => array( 'regex_pattern', 'replacement_value' ).
	 * @return void
	 */
	public static function replaceFileContentWithRegex( $files_regex_pattern ) {

		foreach ( $files_regex_pattern as $file => $replacements ) {
			if ( ! file_exists( $file ) ) {
				echo "ERROR: File not found: {$file}\n";
				exit( 1 );
			}

			$existing_content = file_get_contents( $file );
			$updated_content  = $existing_content;

			if ( ! is_array( $replacements[0] ) ) {
				$replacements = array( $replacements );
			}

			foreach ( $replacements as [$pattern, $replacement] ) {
				$updated_content = preg_replace( $pattern, $replacement, $updated_content, -1, $count );

				if ( $count === 0 ) {
					echo "ERROR: No match for pattern in {$file}: {$pattern}\n";
					exit( 1 );
				} else {
					echo $replacement . "\n";
				}
			}

			if ( $updated_content !== $existing_content ) {
				file_put_contents( $file, $updated_content );

				echo "File Updated: {$file}\n\n";
			}
		}
	}

	/**
	 * Recursively copy a directory and its contents
	 *
	 * Uses OS-native tools for cross-platform support:
	 * - rsync on Linux/macOS
	 * - robocopy on Windows
	 *
	 * @param string $src  Source directory path.
	 * @param string $dest Destination directory path.
	 * @return bool True on success, false on failure.
	 */
	public static function copyDirectory( $src, $dest, $options = array() ) {

		$src  = rtrim( $src, DIRECTORY_SEPARATOR ) . DIRECTORY_SEPARATOR;
		$dest = rtrim( $dest, DIRECTORY_SEPARATOR ) . DIRECTORY_SEPARATOR;

		if ( ! is_dir( $src ) ) {
			return false;
		}

		if ( ! is_dir( $dest ) ) {
			mkdir( $dest, 0774, true );
		}

		if ( $options['cwd'] ?? false ) {
			$cwd = $options['cwd'];
		} else {
			$cwd = null;
		}

		$exclude_from_file_path = '';

		if ( $options['exclude_from'] ?? false ) {
			$exclude_from_file_path = $options['exclude_from'];

			if ( ! file_exists( $exclude_from_file_path ) ) {
				return false;
			}
		}

		if ( 'Darwin' === PHP_OS_FAMILY || 'Linux' === PHP_OS_FAMILY ) {

			$copy_process_commands = array(
				'rsync',
				'-r', // recursive
				// '--no-perms',
				// '--no-times',
				// '--omit-dir-times',
			);

			if ( $exclude_from_file_path ?? false ) {
				$copy_process_commands[] = '--exclude-from=' . $exclude_from_file_path;
			}

			$copy_process_commands[] = $src; // Trailing slash on source copies contents into destination (mirrors original rsync -a behaviour).
			$copy_process_commands[] = $dest;

			$copy_process = new \Symfony\Component\Process\Process(
				$copy_process_commands,
				$cwd // set current working directory.
			);

			$exit_code = $copy_process->run();

			return 0 === $exit_code;
		} else {
			// Windows - fail.
			echo "\r\n" . '<error>Windows not supported. Install wsl and run commands there.</error>' . "\r\n";
			return false;
		}

		return false;
	}

	/**
	 * Safe file deletion check with security validation
	 *
	 * @param string $file_path Full file path to check.
	 * @param string $base_file_name File name to verify against.
	 * @param string $allowed_dir Optional: restrict deletion to this directory (prevents root drive deletion).
	 * @return bool True only if file is safe to delete
	 */
	public static function safeToDelete( $file_path, $base_file_name = 'xxx.php', $allowed_dir = '' ) {

		// Basic validation.
		if ( empty( $allowed_dir ) || ! file_exists( $file_path ) || basename( $file_path ) !== $base_file_name ) {
			return false;
		}

		// Prevent path traversal.
		if ( false !== strpos( $file_path, '..' ) ) {
			return false;
		}

		// Resolve real path to prevent symlink attacks.
		$real_path = realpath( $file_path );

		if ( false === $real_path ) {
			return false;
		}

		// If allowed_dir is specified, verify file is within it.
		if ( ! empty( $allowed_dir ) ) {
			$allowed_real_path = realpath( $allowed_dir );

			if ( false === $allowed_real_path ) {
				return false;
			}

			// Ensure the file is within the allowed directory.
			if ( 0 !== strpos( $real_path, $allowed_real_path ) ) {
				return false;
			}
		}

		// Prevent deletion of files in root directory.
		$parent_dir = dirname( $real_path );

		// Windows root drives: C:\, D:\, etc.
		if ( preg_match( '/^[a-z]:\\$/i', $parent_dir ) ) {
			return false;
		}

		// Unix/Linux/macOS root directory ( / ).
		if ( '/' === $parent_dir ) {
			return false;
		}

		$command = '';

		if ( 'Windows' === PHP_OS_FAMILY ) {

			if ( is_dir( $real_path ) ) {
				$command = 'rmdir /s /q ' . escapeshellarg( $real_path );
			} else {
				$command = 'del ' . escapeshellarg( $real_path );
			}
		} elseif ( 'Darwin' === PHP_OS_FAMILY || 'Linux' === PHP_OS_FAMILY ) {

			$command = 'rm -rf ' . escapeshellarg( $real_path );
		}

		$exit_code = 0;

		if ( ! empty( $command ) ) {
			passthru(
				escapeshellcmd( $command ),
				$exit_code
			);
		}

		return $exit_code ? false : true;
	}

	/**
	 * Verify plugin version format and match against current plugin version
	 *
	 * Validates that the provided version string follows semantic versioning format
	 * and matches the current plugin version defined in the main plugin file.
	 *
	 * @param string $version Version string to verify.
	 * @return bool True if version is valid and matches current plugin version, false otherwise.
	 */
	public static function verify_plugin_version( $version ) {

		// Basic validation for semantic versioning format (e.g., 1.0.0, 2.1.3-beta, etc.).
		if ( empty( $version ) || ! preg_match( '/^\d+\.\d+\.\d+(-[A-Za-z0-9]+)?$/', $version ) ) {
			return false;
		}

		// Get configuration.
		$config = self::getConfig();

		// Check against the current plugin version to ensure it is equal.
		return self::get_plugin_version() === $version;
	}

	/**
	 * Get the current plugin version from the main plugin file
	 *
	 * Extracts the Version header from the main plugin file to determine the current plugin version.
	 *
	 * @return string|null The current plugin version, or null if not found.
	 */
	public static function get_plugin_version() {

		// Get configuration.
		$config = self::getConfig();

		return self::getPluginHeaders( $config['paths']['plugin_file'] )['Version'] ?? null;
	}

	/**
	 * Get process timeout duration based on key
	 *
	 * Returns the timeout duration in seconds for different types of processes.
	 *
	 * @param string $key Key to identify the type of process (e.g., 'default', 'scope').
	 * @return int Timeout duration in seconds.
	 */
	public static function get_process_timeout( $key ) {

		$config = self::getConfig();

		if ( ! empty( $config['process_timeout'] ) && is_array( $config['process_timeout'] ) && isset( $config['process_timeout'][ $key ] ) ) {
			return (int) $config['process_timeout'][ $key ];
		}

		// Default timeout if not specified in config.
		$default_timeouts = array(
			'default'    => 120, // 2 minutes.
			'install'    => 300, // 5 minutes (for composer install or wp-cli install).
			'lint'       => 300, // 5 minutes (scanning can take longer).
			'php-scoper' => 900, // 15 minutes (scoping can take longer).
			'make-pot'   => 300, // 5 minutes (generating POT file can take longer).
			'zip'        => 300, // 5 minutes (zipping files can take longer).
		);

		return $default_timeouts[ $key ] ?? $default_timeouts['default'];
	}
}
