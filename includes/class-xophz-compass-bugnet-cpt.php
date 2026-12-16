<?php

/**
 * Register the Custom Post Type for Bug Net
 *
 * @link       http://example.com
 * @since      1.0.0
 *
 * @package    Xophz_Compass_Bugnet
 * @subpackage Xophz_Compass_Bugnet/includes
 */

/**
 * Register the Custom Post Type for Bug Net.
 *
 * @package    Xophz_Compass_Bugnet
 * @subpackage Xophz_Compass_Bugnet/includes
 * @author     Xopher Pollard <email@example.com>
 */
class Xophz_Compass_Bugnet_CPT {

	const DEFAULT_GITHUB_OWNER = 'HalloftheGods';
	const DEFAULT_GITHUB_REPO  = 'elysium';

	/**
	 * The name of the custom post type.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $cpt_name    The name of the custom post type.
	 */
	private $cpt_name = 'compass_bug';

	/**
	 * Known short COMPASS plugin route slugs mapped to HalloftheGods/xophz-compass-<slug>.
	 */
	private const COMPASS_PLUGIN_SLUGS = array(
		'alphabet-soup', 'bazaar', 'bomb-bag', 'bugnet', 'bulletin-board',
		'card-vault', 'diego-lawfirm', 'enchanted-mirror', 'enchiridion',
		'event-horizon', 'fresh-mints', 'gale-boomerang', 'gatekeeper',
		'golden-keys', 'hookshot', 'lead-magnet', 'lit-lamp', 'magic-cloak',
		'magic-formula', 'magic-wand', 'midnight-nerd', 'mirror-shield',
		'moving-castle', 'pegasus-boots', 'phantom-zone', 'pixie-dust',
		'polos', 'produce', 'quests', 'silver-arrow', 'thors-hammer',
		'titans-mitt', 'treasure-map', 'treasure-trove', 'xp', 'yellow-links',
	);

	/**
	 * Non-standard plugin slug to owner/repo overrides.
	 */
	private const PLUGIN_REPO_ALIASES = array(
		'youmeos'                => array( 'owner' => 'YouMeOS', 'repo' => 'youmeos' ),
		'compass'                => array( 'owner' => '', 'repo' => 'xophz-compass' ),
		'xophz-compass'          => array( 'owner' => '', 'repo' => 'xophz-compass' ),
		'elysium'                => array( 'owner' => '', 'repo' => 'elysium' ),
		'kitchen-synk'           => array( 'owner' => '', 'repo' => 'xophz-kitchen-synk' ),
		'xophz-kitchen-synk'     => array( 'owner' => '', 'repo' => 'xophz-kitchen-synk' ),
		'nook-phone'             => array( 'owner' => '', 'repo' => 'xophz-nook-phone' ),
		'xophz-nook-phone'       => array( 'owner' => '', 'repo' => 'xophz-nook-phone' ),
		'water-me'               => array( 'owner' => '', 'repo' => 'xophz-water-me' ),
		'xophz-water-me'         => array( 'owner' => '', 'repo' => 'xophz-water-me' ),
		'thoth-reader'           => array( 'owner' => '', 'repo' => 'xophz-thoth-reader-wp' ),
		'xophz-thoth-reader-wp'  => array( 'owner' => '', 'repo' => 'xophz-thoth-reader-wp' ),
		'dodo-air'               => array( 'owner' => 'SuperNerdBros', 'repo' => 'super-nerd-bros-dodo-air' ),
		'super-nerd-bros-dodo-air' => array( 'owner' => 'SuperNerdBros', 'repo' => 'super-nerd-bros-dodo-air' ),
	);

	/**
	 * Return configured GitHub owner, falling back to DEFAULT_GITHUB_OWNER.
	 */
	public function get_configured_owner(): string {
		$stored = trim( (string) get_option( 'xophz_compass_bugnet_github_owner', '' ) );
		return '' !== $stored ? $stored : self::DEFAULT_GITHUB_OWNER;
	}

	/**
	 * Return configured default GitHub repository, falling back to DEFAULT_GITHUB_REPO.
	 */
	public function get_configured_repo(): string {
		$stored = trim( (string) get_option( 'xophz_compass_bugnet_github_repo', '' ) );
		return '' !== $stored ? $stored : self::DEFAULT_GITHUB_REPO;
	}

	/**
	 * Resolve a Bug Net plugin identifier or hash route slug to a canonical owner/repo pair.
	 *
	 * @return array{owner: string, repo: string}
	 */
	public static function resolve_plugin_repo_target( string $plugin, string $default_owner, string $default_repo ): array {
		$slug = strtolower( trim( $plugin ) );
		$ignored_slugs = array( 'unknown', 'n/a', 'none', 'general', 'root', 'home', 'welcome', 'dashboard', 'settings' );
		if ( '' === $slug || in_array( $slug, $ignored_slugs, true ) ) {
			return array( 'owner' => $default_owner, 'repo' => $default_repo );
		}

		if ( false !== strpos( $plugin, '/' ) ) {
			$parts = explode( '/', trim( $plugin ), 2 );
			$explicit_owner = trim( $parts[0] );
			$explicit_repo  = trim( $parts[1] );
			$is_valid_explicit = '' !== $explicit_owner
				&& '' !== $explicit_repo
				&& 1 === preg_match( '/^[A-Za-z0-9_.-]+$/', $explicit_owner )
				&& 1 === preg_match( '/^[A-Za-z0-9_.-]+$/', $explicit_repo );
			if ( $is_valid_explicit ) {
				return array( 'owner' => $explicit_owner, 'repo' => $explicit_repo );
			}
		}

		if ( isset( self::PLUGIN_REPO_ALIASES[ $slug ] ) ) {
			$alias = self::PLUGIN_REPO_ALIASES[ $slug ];
			return array(
				'owner' => '' !== $alias['owner'] ? $alias['owner'] : $default_owner,
				'repo'  => $alias['repo'],
			);
		}

		if ( in_array( $slug, self::COMPASS_PLUGIN_SLUGS, true ) ) {
			return array( 'owner' => $default_owner, 'repo' => 'xophz-compass-' . $slug );
		}

		if ( 0 === strpos( $slug, 'xophz-compass-' ) && 1 === preg_match( '/^[A-Za-z0-9_.-]+$/', $slug ) ) {
			return array( 'owner' => $default_owner, 'repo' => $slug );
		}

		return array( 'owner' => $default_owner, 'repo' => $default_repo );
	}

	/**
	 * Resolve the canonical GitHub target for an issue or comment sync operation.
	 *
	 * @return array{owner: string, repo: string}
	 */
	private function resolve_sync_target( int $post_id ): array {
		$stored_repo = trim( (string) get_post_meta( $post_id, 'bug_github_repo', true ) );
		$github_id   = get_post_meta( $post_id, 'bug_github_issue_id', true );
		if ( '' !== $stored_repo && ! empty( $github_id ) && false !== strpos( $stored_repo, '/' ) ) {
			return self::resolve_plugin_repo_target(
				$stored_repo,
				$this->get_configured_owner(),
				$this->get_configured_repo()
			);
		}

		$plugin_slug = (string) ( get_post_meta( $post_id, 'bug_plugin', true ) ?: get_post_meta( $post_id, '_bug_plugin', true ) );
		return self::resolve_plugin_repo_target(
			$plugin_slug,
			$this->get_configured_owner(),
			$this->get_configured_repo()
		);
	}

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 */
	public function __construct() {
	}

	/**
	 * Register the Custom Post Type.
	 *
	 * @since    1.0.0
	 */
	public function register_cpt() {

		$labels = array(
			'name'                  => _x( 'Bugs', 'Post Type General Name', 'xophz-compass-bugnet' ),
			'singular_name'         => _x( 'Bug', 'Post Type Singular Name', 'xophz-compass-bugnet' ),
			'menu_name'             => __( 'Bug Net', 'xophz-compass-bugnet' ),
			'name_admin_bar'        => __( 'Bug', 'xophz-compass-bugnet' ),
			'archives'              => __( 'Bug Archives', 'xophz-compass-bugnet' ),
			'attributes'            => __( 'Bug Attributes', 'xophz-compass-bugnet' ),
			'parent_item_colon'     => __( 'Parent Bug:', 'xophz-compass-bugnet' ),
			'all_items'             => __( 'All Bugs', 'xophz-compass-bugnet' ),
			'add_new_item'          => __( 'Add New Bug', 'xophz-compass-bugnet' ),
			'add_new'               => __( 'Add New', 'xophz-compass-bugnet' ),
			'new_item'              => __( 'New Bug', 'xophz-compass-bugnet' ),
			'edit_item'             => __( 'Edit Bug', 'xophz-compass-bugnet' ),
			'update_item'           => __( 'Update Bug', 'xophz-compass-bugnet' ),
			'view_item'             => __( 'View Bug', 'xophz-compass-bugnet' ),
			'view_items'            => __( 'View Bugs', 'xophz-compass-bugnet' ),
			'search_items'          => __( 'Search Bugs', 'xophz-compass-bugnet' ),
			'not_found'             => __( 'Not found', 'xophz-compass-bugnet' ),
			'not_found_in_trash'    => __( 'Not found in Trash', 'xophz-compass-bugnet' ),
			'featured_image'        => __( 'Featured Image', 'xophz-compass-bugnet' ),
			'set_featured_image'    => __( 'Set featured image', 'xophz-compass-bugnet' ),
			'remove_featured_image' => __( 'Remove featured image', 'xophz-compass-bugnet' ),
			'use_featured_image'    => __( 'Use as featured image', 'xophz-compass-bugnet' ),
			'insert_into_item'      => __( 'Insert into bug', 'xophz-compass-bugnet' ),
			'uploaded_to_this_item' => __( 'Uploaded to this bug', 'xophz-compass-bugnet' ),
			'items_list'            => __( 'Bugs list', 'xophz-compass-bugnet' ),
			'items_list_navigation' => __( 'Bugs list navigation', 'xophz-compass-bugnet' ),
			'filter_items_list'     => __( 'Filter bugs list', 'xophz-compass-bugnet' ),
		);
		$args = array(
			'label'                 => __( 'Bug', 'xophz-compass-bugnet' ),
			'description'           => __( 'Bugs and Issues for the Bug Net system', 'xophz-compass-bugnet' ),
			'labels'                => $labels,
			'supports'              => array( 'title', 'editor', 'author', 'custom-fields', 'comments' ),
			'taxonomies'            => array(),
			'hierarchical'          => false,
			'public'                => false,
			'show_ui'               => true,
			'show_in_menu'          => true,
			'menu_position'         => 6,
			'show_in_admin_bar'     => true,
			'show_in_nav_menus'     => false,
			'can_export'            => true,
			'has_archive'           => false,
			'exclude_from_search'   => true,
			'publicly_queryable'    => false,
			'capability_type'       => 'post',
			'show_in_rest'          => true,
			'menu_icon'             => plugins_url( '../icon.svg', __FILE__ ),
		);
		register_post_type( $this->cpt_name, $args );

	}

	public function disable_gutenberg( $use_block_editor, $post_type ) {
		$isBugPost = $post_type === $this->cpt_name;
		return $isBugPost ? false : $use_block_editor;
	}

	/**
	 * Add Meta Boxes
	 */
	public function add_meta_boxes() {
		add_meta_box(
			'compass_bug_settings',
			'Bug Details',
			array( $this, 'render_meta_box' ),
			$this->cpt_name,
			'normal',
			'high'
		);
	}

	/**
	 * Render Meta Box content
	 */
	public function render_meta_box( $post ) {
		// retrieve the metadata values if they exist
		$status = get_post_meta( $post->ID, 'bug_status', true ) ?: 'new';
		$priority = get_post_meta( $post->ID, 'bug_priority', true ) ?: 'medium';
		$environment = get_post_meta( $post->ID, 'bug_environment', true );
		$url = get_post_meta( $post->ID, 'bug_url', true );
		$plugin = get_post_meta( $post->ID, 'bug_plugin', true );
		$emoji = get_post_meta( $post->ID, 'bug_emoji', true );
		$bug_type = get_post_meta( $post->ID, 'bug_type', true );

		// Nonce field for security
		wp_nonce_field( 'xophz_compass_bugnet_save_meta_box', 'xophz_compass_bugnet_meta_box_nonce' );

		?>
		<p>
			<label for="bug_status" style="display:block; font-weight:bold;">Status</label>
			<select id="bug_status" name="bug_status" style="width:100%;">
				<option value="new" <?php selected( $status, 'new' ); ?>>New</option>
				<option value="in-progress" <?php selected( $status, 'in-progress' ); ?>>In Progress</option>
				<option value="resolved" <?php selected( $status, 'resolved' ); ?>>Resolved</option>
				<option value="closed" <?php selected( $status, 'closed' ); ?>>Closed</option>
			</select>
		</p>
		<p>
			<label for="bug_priority" style="display:block; font-weight:bold;">Priority</label>
			<select id="bug_priority" name="bug_priority" style="width:100%;">
				<option value="low" <?php selected( $priority, 'low' ); ?>>Low</option>
				<option value="medium" <?php selected( $priority, 'medium' ); ?>>Medium</option>
				<option value="high" <?php selected( $priority, 'high' ); ?>>High</option>
				<option value="critical" <?php selected( $priority, 'critical' ); ?>>Critical</option>
			</select>
		</p>
		<p>
			<label for="bug_environment" style="display:block; font-weight:bold;">Environment Info</label>
			<input type="text" id="bug_environment" name="bug_environment" value="<?php echo esc_attr( $environment ); ?>" style="width:100%;" placeholder="e.g., Chrome 120, MacOS, Vue 3">
			<span class="description">Information about the browser, OS, and app context.</span>
		</p>
		<p>
			<label for="bug_url" style="display:block; font-weight:bold;">URL / Route</label>
			<input type="text" id="bug_url" name="bug_url" value="<?php echo esc_attr( $url ); ?>" style="width:100%;" placeholder="e.g., http://compass/#/bugnet">
			<span class="description">The URL where the error occurred.</span>
		</p>
		<p>
			<label for="bug_plugin" style="display:block; font-weight:bold;">Plugin</label>
			<input type="text" id="bug_plugin" name="bug_plugin" value="<?php echo esc_attr( $plugin ); ?>" style="width:100%;" placeholder="e.g., bugnet">
			<span class="description">The active plugin when the error happened.</span>
		</p>
		<p>
			<label for="bug_emoji" style="display:block; font-weight:bold;">Bug Emoji</label>
			<input type="text" id="bug_emoji" name="bug_emoji" value="<?php echo esc_attr( $emoji ); ?>" style="width:100%;" placeholder="e.g., 🦋">
			<span class="description">The caught bug emoji for gamification.</span>
		</p>
		<p>
			<label for="bug_type" style="display:block; font-weight:bold;">Bug Type (Species)</label>
			<input type="text" id="bug_type" name="bug_type" value="<?php echo esc_attr( $bug_type ); ?>" style="width:100%;" placeholder="e.g., butterfly">
			<span class="description">The species identifier for this bug.</span>
		</p>
		<?php
	}

	/**
	 * Save Meta Box
	 */
	public function save_meta_box( $post_id ) {
		// Check nonce
		if ( ! isset( $_POST['xophz_compass_bugnet_meta_box_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( $_POST['xophz_compass_bugnet_meta_box_nonce'], 'xophz_compass_bugnet_save_meta_box' ) ) {
			return;
		}

		// Check autosave
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		// Check permissions
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// Save fields
		if ( isset( $_POST['bug_status'] ) ) {
			update_post_meta( $post_id, 'bug_status', sanitize_text_field( $_POST['bug_status'] ) );
		}
		if ( isset( $_POST['bug_priority'] ) ) {
			update_post_meta( $post_id, 'bug_priority', sanitize_text_field( $_POST['bug_priority'] ) );
		}
		if ( isset( $_POST['bug_environment'] ) ) {
			update_post_meta( $post_id, 'bug_environment', sanitize_text_field( $_POST['bug_environment'] ) );
		}
		if ( isset( $_POST['bug_url'] ) ) {
			update_post_meta( $post_id, 'bug_url', sanitize_url( $_POST['bug_url'] ) );
		}
		if ( isset( $_POST['bug_plugin'] ) ) {
			update_post_meta( $post_id, 'bug_plugin', sanitize_text_field( $_POST['bug_plugin'] ) );
		}
		if ( isset( $_POST['bug_emoji'] ) ) {
			update_post_meta( $post_id, 'bug_emoji', sanitize_text_field( $_POST['bug_emoji'] ) );
		}
		if ( isset( $_POST['bug_type'] ) ) {
			update_post_meta( $post_id, 'bug_type', sanitize_text_field( $_POST['bug_type'] ) );
		}
	}

	/**
	 * Register REST API Fields
	 * This makes custom meta available directly in the JSON response
	 */
	public function register_rest_fields() {
		$fields = array(
			'bug_status',
			'bug_priority',
			'bug_environment',
			'bug_url',
			'bug_plugin',
			'bug_emoji',
			'bug_type',
			'bug_species_name',
			'bug_fingerprint',
			'bug_occurrences',
			'bug_first_seen',
			'bug_last_seen',
			'bug_occurrence_log',
		);

		foreach ( $fields as $field ) {
			register_rest_field(
				$this->cpt_name,
				$field,
				array(
					'get_callback'    => array( $this, 'get_rest_meta_value' ),
					'update_callback' => array( $this, 'update_rest_meta_value' ),
					'schema'          => null,
				)
			);
		}
	}

	public function get_rest_meta_value( $object, $field_name, $request ) {
		$post_id = (int) $object['id'];
		if ( 'bug_occurrences' === $field_name ) {
			return max( 1, (int) get_post_meta( $post_id, 'bug_occurrences', true ) );
		}
		if ( 'bug_occurrence_log' === $field_name ) {
			return Xophz_Compass_Bugnet_Deduplicator::read_occurrence_log( $post_id );
		}
		if ( 'bug_first_seen' === $field_name || 'bug_last_seen' === $field_name ) {
			$stored = (string) get_post_meta( $post_id, $field_name, true );
			return '' !== $stored ? $stored : (string) ( get_post_time( 'c', true, $post_id ) ?: '' );
		}
		return get_post_meta( $post_id, $field_name, true );
	}

	public function update_rest_meta_value( $value, $object, $field_name ) {
		return update_post_meta( $object->ID, $field_name, $value );
	}

	/**
	 * Trigger GitHub Sync on REST API Insert
	 */
	public function sync_to_github_rest( $post, $request, $creating ) {
		if ( $post->post_status === 'publish' || $post->post_status === 'trash' ) {
			$this->do_github_sync( $post->ID );
		}
	}

	/**
	 * Trigger GitHub Sync on Admin Save
	 */
	public function sync_to_github_admin( $post_id, $post, $update ) {
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return; // Handled by sync_to_github_rest after meta is saved
		}
		if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( $post->post_status === 'publish' ) {
			$this->do_github_sync( $post_id );
		}
	}

	/**
	 * Performs the actual GitHub API Request
	 */
	public function do_github_sync( $post_id ) {
		$github_id = get_post_meta( $post_id, 'bug_github_issue_id', true );
		$is_update = ! empty( $github_id );

		$global_repo = $this->get_configured_repo();
		$target      = $this->resolve_sync_target( (int) $post_id );
		$owner       = $target['owner'];
		$repo        = $target['repo'];
		$token       = Xophz_Compass_Bugnet_GitHub_Token::get();
		$plugin_repo = get_post_meta( $post_id, 'bug_plugin', true );

		if ( '' === $token ) {
			return new WP_Error(
				'missing_github_token',
				'GitHub token is not configured. Add the github_token connector in COMPASS Connectors or Settings > Connectors.',
				array( 'status' => 400 )
			);
		}

		if ( empty( $owner ) || empty( $repo ) ) {
			return new WP_Error( 'not_configured', 'GitHub sync repository owner or name is missing.', array( 'status' => 400 ) );
		}

		$post = get_post( $post_id );

		// Prepare payload
		$priority    = get_post_meta( $post_id, 'bug_priority', true ) ?: 'medium';
		$environment = get_post_meta( $post_id, 'bug_environment', true ) ?: 'N/A';
		$url         = get_post_meta( $post_id, 'bug_url', true ) ?: 'N/A';
		$plugin      = get_post_meta( $post_id, 'bug_plugin', true ) ?: 'N/A';
		$bug_type    = get_post_meta( $post_id, 'bug_type', true ) ?: 'unknown';
		
		$emoji_map = array(
			'microbe'     => '🦠',
			'lady-bug'    => '🐞',
			'butterfly'   => '🦋',
			'ant'         => '🐜',
			'cricket'     => '🦗',
			'fly'         => '🪰',
			'mosquito'    => '🦟',
			'beetle'      => '🪲',
			'snail'       => '🐌',
			'caterpillar' => '🐛',
			'cockroach'   => '🪳',
			'spider'      => '🕷️',
			'worm'        => '🪱',
			'bee'         => '🐝',
			'scorpion'    => '🦂',
		);
		$bug_emoji = get_post_meta( $post_id, 'bug_emoji', true );
		if ( empty( $bug_emoji ) ) {
			$bug_emoji = isset( $emoji_map[ $bug_type ] ) ? $emoji_map[ $bug_type ] : '🐛';
		}

		$bug_name    = get_post_meta( $post_id, 'bug_species_name', true ) ?: ucfirst( $bug_type );

		$bug_status  = get_post_meta( $post_id, 'bug_status', true ) ?: 'new';

		$occurrences = max( 1, (int) get_post_meta( $post_id, 'bug_occurrences', true ) );
		$first_seen  = (string) ( get_post_meta( $post_id, 'bug_first_seen', true ) ?: get_post_time( 'c', true, $post_id ) );
		$last_seen   = (string) ( get_post_meta( $post_id, 'bug_last_seen', true ) ?: $first_seen );

		$body = $post->post_content . "\n\n" .
				"**Species:** " . $bug_emoji . " " . $bug_name . "\n" .
				"**Priority:** " . esc_html( $priority ) . "\n" .
				"**Environment:** " . esc_html( $environment ) . "\n" .
				"**URL/Route:** " . esc_url( $url ) . "\n" .
				"**Plugin:** " . esc_html( $plugin ) . "\n" .
				"**Occurrences:** " . $occurrences . "\n" .
				"**First Seen:** " . esc_html( $first_seen ) . "\n" .
				"**Last Seen:** " . esc_html( $last_seen ) . "\n" .
				"**Reporter:** " . esc_html( get_the_author_meta( 'display_name', $post->post_author ) );

		$labels = array( 'bug', 'priority: ' . $priority );
		if ( ! empty( $bug_name ) && $bug_name !== 'Unknown' ) {
			$labels[] = $bug_emoji . ' ' . $bug_name;
		}
		if ( ! empty( $plugin_repo ) && 'unknown' !== strtolower( trim( (string) $plugin_repo ) ) && $plugin_repo !== $global_repo ) {
			$labels[] = substr( 'plugin: ' . trim( (string) $plugin_repo ), 0, 50 );
		}

		$title = $post->post_title;
		if ( strpos( $title, $bug_emoji ) !== 0 ) {
			$title = $bug_emoji . ' ' . $title;
		}

		$payload = array(
			'title'  => $title,
			'body'   => $body,
			'labels' => $labels,
			'state'  => ( in_array( $bug_status, array('resolved', 'closed', 'trash') ) || $post->post_status === 'trash' ) ? 'closed' : 'open'
		);

		if ( $is_update ) {
			$api_url = "https://api.github.com/repos/{$owner}/{$repo}/issues/{$github_id}";
			$method = 'PATCH';
		} else {
			$api_url = "https://api.github.com/repos/{$owner}/{$repo}/issues";
			$method = 'POST';
		}

		$response = wp_remote_request( $api_url, array(
			'method'      => $method,
			'headers' => array(
				'Authorization' => 'Bearer ' . $token,
				'Accept'        => 'application/vnd.github.v3+json',
				'Content-Type'  => 'application/json',
				'User-Agent'    => 'Xophz-COMPASS/1.0',
			),
			'body'        => wp_json_encode( $payload ),
			'data_format' => 'body',
		) );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$response_code = wp_remote_retrieve_response_code( $response );
		if ( 201 === $response_code || 200 === $response_code ) {
			$res_body = wp_remote_retrieve_body( $response );
			$data = json_decode( $res_body );
			if ( ! $is_update && isset( $data->number ) ) {
				update_post_meta( $post_id, 'bug_github_issue_id', $data->number );
				update_post_meta( $post_id, 'bug_github_issue_url', $data->html_url );
			}
			update_post_meta( $post_id, 'bug_github_repo', "{$owner}/{$repo}" );
			if ( isset( $data->title ) && $data->title !== $post->post_title ) {
				global $wpdb;
				$wpdb->update(
					$wpdb->posts,
					array( 'post_title' => $data->title ),
					array( 'ID' => $post_id ),
					array( '%s' ),
					array( '%d' )
				);
			}
			return true;
		} else {
			$res_body  = wp_remote_retrieve_body( $response );
			$err_json  = json_decode( $res_body );
			$gh_msg    = is_object( $err_json ) && ! empty( $err_json->message ) ? $err_json->message : 'Unexpected GitHub response';
			$error_msg = "GitHub API ({$response_code}) for {$owner}/{$repo}: {$gh_msg}";
			$http_code = ( $response_code >= 400 && $response_code < 500 ) ? 400 : 503;
			error_log( "GitHub Sync Failed for Post {$post_id}. Status: {$response_code}. Repo: {$owner}/{$repo}. Body: " . print_r( $res_body, true ) );
			return new WP_Error( 'github_api_error', $error_msg, array( 'status' => $http_code ) );
		}
		
		return new WP_Error( 'unknown_error', 'Unknown error occurred during GitHub sync.', array( 'status' => 500 ) );
	}

	/**
	 * Register REST API Endpoints
	 */
	public function register_webhook_route() {
		register_rest_route( 'bugnet/v1', '/github-webhook', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'handle_github_webhook' ),
			'permission_callback' => '__return_true', // GitHub sends no WP auth, verify via payload if needed
		) );
		
		register_rest_route( 'bugnet/v1', '/sync/(?P<id>\d+)', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'handle_manual_sync' ),
			'permission_callback' => function () {
				return current_user_can( 'edit_posts' );
			},
		) );

		register_rest_route( 'bugnet/v1', '/settings', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'handle_get_settings' ),
				'permission_callback' => function () {
					return current_user_can( 'manage_options' );
				},
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'handle_save_settings' ),
				'permission_callback' => function () {
					return current_user_can( 'manage_options' );
				},
			),
		) );

		register_rest_route( 'bugnet/v1', '/test-github', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'handle_test_github' ),
			'permission_callback' => function () {
				return current_user_can( 'manage_options' );
			},
		) );

		register_rest_route( 'bugnet/v1', '/repos', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'handle_get_repos' ),
			'permission_callback' => function () {
				return is_user_logged_in();
			},
		) );

		register_rest_route( 'bugnet/v1', '/dispatch/(?P<id>\d+)', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'handle_agent_dispatch' ),
			'permission_callback' => function () {
				return current_user_can( 'manage_options' );
			},
		) );
	}

	/**
	 * Return the repository hosting the central bugnet-agent-dispatch workflow.
	 */
	public function resolve_dispatch_repo(): string {
		return $this->get_configured_owner() . '/' . $this->get_configured_repo();
	}

	/**
	 * Resolve a BugNet plugin slug to its target GitHub repository.
	 */
	public function resolve_agent_repo( string $plugin ): string {
		$target = self::resolve_plugin_repo_target(
			$plugin,
			$this->get_configured_owner(),
			$this->get_configured_repo()
		);
		return $target['owner'] . '/' . $target['repo'];
	}

	/**
	 * Build an actionable error message when GitHub rejects a repository_dispatch call.
	 */
	private function format_dispatch_error( string $dispatch_repo, int $code, string $gh_msg ): string {
		if ( 401 === $code ) {
			return "GitHub authentication failed for {$dispatch_repo} (HTTP 401: {$gh_msg}). Verify the github_token connector.";
		}
		if ( 403 === $code ) {
			return "GitHub denied agent dispatch to {$dispatch_repo} (HTTP 403: {$gh_msg}). Fine-grained PATs require Contents: Read and write (classic PATs require repo scope) on {$dispatch_repo}.";
		}
		if ( 404 === $code ) {
			return "GitHub repository {$dispatch_repo} not found or token lacks access (HTTP 404: {$gh_msg}).";
		}
		return "GitHub dispatch failed for {$dispatch_repo} (HTTP {$code}: {$gh_msg}).";
	}

	/**
	 * Dispatch a BugNet ticket to GitHub Actions via repository_dispatch (`bugnet-agent-task`).
	 */
	public function handle_agent_dispatch( WP_REST_Request $request ) {
		$post_id = (int) $request->get_param( 'id' );
		$post    = get_post( $post_id );

		if ( ! $post || 'compass_bug' !== $post->post_type ) {
			return new WP_REST_Response( array(
				'success' => false,
				'message' => 'Bug ticket not found.',
			), 404 );
		}

		$token = Xophz_Compass_Bugnet_GitHub_Token::get();
		if ( '' === $token ) {
			return new WP_REST_Response( array(
				'success' => false,
				'message' => 'GitHub token is not configured in Settings > Connectors.',
			), 400 );
		}

		$plugin        = (string) ( get_post_meta( $post_id, 'bug_plugin', true ) ?: get_post_meta( $post_id, '_bug_plugin', true ) );
		$params        = $request->get_json_params();
		$dispatch_repo = is_array( $params ) && ! empty( $params['repo'] )
			? sanitize_text_field( (string) $params['repo'] )
			: $this->resolve_dispatch_repo();
		$target_repo   = $this->resolve_agent_repo( $plugin );

		$payload = array(
			'event_type'     => 'bugnet-agent-task',
			'client_payload' => array(
				'bug_id'      => $post_id,
				'title'       => $post->post_title,
				'description' => wp_strip_all_tags( $post->post_content ),
				'plugin'      => $plugin,
				'target_repo' => $target_repo,
				'occurrences' => max( 1, (int) get_post_meta( $post_id, 'bug_occurrences', true ) ),
				'priority'    => (string) ( get_post_meta( $post_id, 'bug_priority', true ) ?: get_post_meta( $post_id, '_bug_priority', true ) ),
				'bug_type'    => (string) ( get_post_meta( $post_id, 'bug_type', true ) ?: get_post_meta( $post_id, '_bug_type', true ) ),
				'url'         => (string) ( get_post_meta( $post_id, 'bug_url', true ) ?: get_post_meta( $post_id, '_bug_url', true ) ),
				'site_url'    => home_url(),
			),
		);

		$response = wp_remote_post(
			"https://api.github.com/repos/{$dispatch_repo}/dispatches",
			array(
				'timeout' => 15,
				'headers' => array(
					'Accept'        => 'application/vnd.github+json',
					'Authorization' => 'Bearer ' . $token,
					'User-Agent'    => 'XophzCompass-BugNet/1.0',
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode( $payload ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_REST_Response( array(
				'success' => false,
				'message' => 'GitHub request failed: ' . $response->get_error_message(),
			), 503 );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( ! in_array( $code, array( 200, 201, 204 ), true ) ) {
			$gh_body = wp_remote_retrieve_body( $response );
			$gh_json = json_decode( $gh_body );
			$gh_msg  = is_object( $gh_json ) && ! empty( $gh_json->message ) ? (string) $gh_json->message : 'Unexpected GitHub response';
			error_log( "BugNet agent dispatch failed for Post {$post_id}. Repo: {$dispatch_repo}. Status: {$code}. Body: " . print_r( $gh_body, true ) );

			return new WP_REST_Response( array(
				'success'       => false,
				'message'       => $this->format_dispatch_error( $dispatch_repo, $code, $gh_msg ),
				'repo'          => $dispatch_repo,
				'github_status' => $code,
			), 422 );
		}

		$dispatched_at = gmdate( 'c' );
		update_post_meta( $post_id, 'bug_status', 'in-progress' );
		update_post_meta( $post_id, '_bug_agent_repo', $dispatch_repo );
		update_post_meta( $post_id, '_bug_agent_dispatched_at', $dispatched_at );

		return new WP_REST_Response( array(
			'success'       => true,
			'repo'          => $dispatch_repo,
			'target_repo'   => $target_repo,
			'dispatched_at' => $dispatched_at,
		), 200 );
	}

	/**
	 * Handle manual sync request from the frontend
	 */
	public function handle_manual_sync( WP_REST_Request $request ) {
		$post_id = $request->get_param( 'id' );
		$result = $this->do_github_sync( $post_id );
		
		if ( is_wp_error( $result ) ) {
			return new WP_REST_Response( array(
				'success' => false,
				'message' => $result->get_error_message(),
			), $result->get_error_data()['status'] ?? 500 );
		}
		
		return new WP_REST_Response( array(
			'success' => true,
			'message' => 'Successfully synced to GitHub.',
			'github_issue_id' => get_post_meta( $post_id, 'bug_github_issue_id', true ),
			'github_issue_url' => get_post_meta( $post_id, 'bug_github_issue_url', true )
		), 200 );
	}

	/**
	 * Validate and normalize a GitHub owner or repository slug.
	 *
	 * @param mixed $value Raw slug input.
	 * @return string|WP_Error
	 */
	private function sanitize_github_slug( $value ) {
		$clean = trim( sanitize_text_field( (string) $value ) );
		if ( '' !== $clean && ! preg_match( '/^[A-Za-z0-9_.-]+$/', $clean ) ) {
			return new WP_Error(
				'invalid_github_slug',
				'GitHub owner and repository names may only contain letters, numbers, hyphens, underscores, and periods.'
			);
		}
		return $clean;
	}

	/**
	 * Build the REST response payload for Bug Net GitHub sync settings.
	 */
	private function build_settings_payload(): array {
		$raw_owner = trim( (string) get_option( 'xophz_compass_bugnet_github_owner', '' ) );
		$raw_repo  = trim( (string) get_option( 'xophz_compass_bugnet_github_repo', '' ) );

		return array(
			'owner'            => $this->get_configured_owner(),
			'repo'             => $this->get_configured_repo(),
			'default_owner'    => self::DEFAULT_GITHUB_OWNER,
			'default_repo'     => self::DEFAULT_GITHUB_REPO,
			'using_defaults'   => '' === $raw_owner && '' === $raw_repo,
			'token_configured' => Xophz_Compass_Bugnet_GitHub_Token::is_configured(),
			'webhook_url'      => rest_url( 'bugnet/v1/github-webhook' ),
			'connectors_url'   => Xophz_Compass_Bugnet_GitHub_Token::connectors_url(),
		);
	}

	/**
	 * Return Bug Net GitHub sync settings (never returns the raw token).
	 */
	public function handle_get_settings( WP_REST_Request $request ) {
		return new WP_REST_Response( $this->build_settings_payload(), 200 );
	}

	/**
	 * Persist Bug Net GitHub repository owner and default repository name.
	 */
	public function handle_save_settings( WP_REST_Request $request ) {
		$owner = $this->sanitize_github_slug( $request->get_param( 'owner' ) );
		if ( is_wp_error( $owner ) ) {
			return new WP_REST_Response( array(
				'success' => false,
				'message' => $owner->get_error_message(),
			), 400 );
		}

		$repo = $this->sanitize_github_slug( $request->get_param( 'repo' ) );
		if ( is_wp_error( $repo ) ) {
			return new WP_REST_Response( array(
				'success' => false,
				'message' => $repo->get_error_message(),
			), 400 );
		}

		update_option( 'xophz_compass_bugnet_github_owner', $owner );
		update_option( 'xophz_compass_bugnet_github_repo', $repo );

		return new WP_REST_Response(
			array_merge(
				array(
					'success' => true,
					'message' => 'GitHub sync settings saved.',
				),
				$this->build_settings_payload()
			),
			200
		);
	}

	/**
	 * Handle GitHub Connection Test
	 */
	public function handle_test_github( WP_REST_Request $request ) {
		$raw_owner = $request->get_param( 'owner' );
		$raw_repo  = $request->get_param( 'repo' );

		$owner_override = null !== $raw_owner ? $this->sanitize_github_slug( $raw_owner ) : '';
		if ( is_wp_error( $owner_override ) ) {
			return new WP_REST_Response( array(
				'success' => false,
				'message' => $owner_override->get_error_message(),
			), 400 );
		}

		$repo_override = null !== $raw_repo ? $this->sanitize_github_slug( $raw_repo ) : '';
		if ( is_wp_error( $repo_override ) ) {
			return new WP_REST_Response( array(
				'success' => false,
				'message' => $repo_override->get_error_message(),
			), 400 );
		}

		$owner = '' !== $owner_override ? $owner_override : $this->get_configured_owner();
		$repo  = '' !== $repo_override ? $repo_override : $this->get_configured_repo();
		$token = Xophz_Compass_Bugnet_GitHub_Token::get();

		if ( ! $owner || ! $repo || ! $token ) {
			return new WP_REST_Response( array(
				'success' => false,
				'message' => 'Missing GitHub Owner, Repo, or Token. Set the token in Settings > Connectors.'
			), 400 );
		}

		$api_url = "https://api.github.com/repos/{$owner}/{$repo}";
		$args = array(
			'headers' => array(
				'Authorization' => 'Bearer ' . $token,
				'Accept'        => 'application/vnd.github.v3+json',
				'User-Agent'    => 'WordPress/Xophz-COMPASS-Bugnet',
			),
			'timeout' => 15,
		);

		$response = wp_remote_get( $api_url, $args );

		if ( is_wp_error( $response ) ) {
			return new WP_REST_Response( array(
				'success' => false,
				'message' => 'HTTP request failed: ' . $response->get_error_message()
			), 500 );
		}

		$response_code = wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ) );

		if ( $response_code === 200 ) {
			return new WP_REST_Response( array(
				'success' => true,
				'message' => 'Connection successful! Verified access to ' . $body->full_name . ' (Permissions: ' . (isset($body->permissions->push) && $body->permissions->push ? 'Write' : 'Read-only') . ')'
			), 200 );
		} else {
			return new WP_REST_Response( array(
				'success' => false,
				'message' => 'GitHub API Error ' . $response_code . ': ' . ($body->message ?? 'Unknown Error')
			), 400 );
		}
	}

	/**
	 * Fetch installed COMPASS plugins locally
	 */
	public function handle_get_repos( WP_REST_Request $request ) {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		
		$installed_plugins = get_plugins();
		$repos = array();
		
		foreach ( $installed_plugins as $plugin_file => $plugin_data ) {
			$slug = dirname( $plugin_file );
			if ( strpos( $slug, 'xophz-compass' ) === 0 ) {
				$name = $plugin_data['Name'];
				// Clean up the name
				$name = str_replace( 'Xophz COMPASS - ', '', $name );
				$name = str_replace( 'Xophz COMPASS', 'COMPASS Core Suite', $name );
				$name = str_replace( 'Xophz ', '', $name );
				
				$repos[] = array(
					'name'        => $name,
					'value'       => $slug,
					'description' => $plugin_data['Description']
				);
			}
		}

		return new WP_REST_Response( $repos, 200 );
	}

	/**
	 * Handle incoming GitHub Webhook
	 */
	public function handle_github_webhook( WP_REST_Request $request ) {
		$event = $request->get_header( 'x_github_event' );
		$payload = json_decode( $request->get_body() );

		if ( ! $payload || ! isset( $payload->issue ) ) {
			return new WP_REST_Response( 'Invalid payload', 400 );
		}

		$issue_id = $payload->issue->number;

		// Find the corresponding compass_bug post
		$args = array(
			'post_type'  => $this->cpt_name,
			'meta_key'   => 'bug_github_issue_id',
			'meta_value' => $issue_id,
			'posts_per_page' => 1,
			'post_status' => 'any'
		);
		$query = new WP_Query( $args );

		if ( ! $query->have_posts() ) {
			return new WP_REST_Response( 'Issue not found', 404 );
		}

		$post_id = $query->posts[0]->ID;

		// Handle Issue Status Changes
		if ( $event === 'issues' && isset( $payload->action ) ) {
			if ( $payload->action === 'closed' ) {
				update_post_meta( $post_id, 'bug_status', 'resolved' );
			} elseif ( $payload->action === 'reopened' ) {
				update_post_meta( $post_id, 'bug_status', 'in-progress' );
			}

			if ( in_array( $payload->action, array( 'edited', 'opened', 'reopened' ) ) && isset( $payload->issue->title ) ) {
				$post_title = get_the_title( $post_id );
				if ( $post_title !== $payload->issue->title ) {
					global $wpdb;
					$wpdb->update(
						$wpdb->posts,
						array( 'post_title' => $payload->issue->title ),
						array( 'ID' => $post_id ),
						array( '%s' ),
						array( '%d' )
					);
				}
			}
		}

		// Handle Issue Comments
		if ( $event === 'issue_comment' && isset( $payload->action ) ) {
			if ( $payload->action === 'created' ) {
				$comment_content = $payload->comment->body;
				$author_name = $payload->comment->user->login;
				
				// Optional: map GitHub users to WP users if possible
				$commentdata = array(
					'comment_post_ID'      => $post_id,
					'comment_author'       => 'GitHub: ' . $author_name,
					'comment_author_email' => 'github@example.com',
					'comment_content'      => $comment_content,
					'comment_type'         => 'comment',
					'comment_parent'       => 0,
					'user_id'              => 0,
					'comment_approved'     => 1,
				);
				wp_insert_comment( $commentdata );
			}
		}

		return new WP_REST_Response( 'Webhook processed', 200 );
	}

	public function sync_comment_to_github( $comment_id, $comment_approved ) {
		if ( $comment_approved !== 1 && $comment_approved !== '1' ) {
			return;
		}

		$comment = get_comment( $comment_id );
		if ( ! $comment ) {
			return;
		}

		$this->do_github_comment_sync( $comment );
	}

	public function sync_comment_to_github_rest( $comment, $request, $creating ) {
		if ( ! $creating ) {
			return;
		}
		$approved = $comment->comment_approved;
		if ( $approved == 1 || $approved === '1' ) {
			$this->do_github_comment_sync( $comment );
		}
	}

	private function do_github_comment_sync( $comment ) {
		$post_id   = $comment->comment_post_ID;
		$post_type = get_post_type( $post_id );
		$isNotBugPost = $post_type !== $this->cpt_name;
		if ( $isNotBugPost ) {
			return;
		}

		$isFromGitHub = strpos( $comment->comment_author, 'GitHub:' ) === 0;
		if ( $isFromGitHub ) {
			return;
		}

		$github_issue_id = get_post_meta( $post_id, 'bug_github_issue_id', true );
		$hasNoGitHubLink = empty( $github_issue_id );
		if ( $hasNoGitHubLink ) {
			return;
		}

		$target = $this->resolve_sync_target( (int) $post_id );
		$owner  = $target['owner'];
		$repo   = $target['repo'];
		$token  = Xophz_Compass_Bugnet_GitHub_Token::get();

		$isMissingConfig = empty( $owner ) || empty( $repo ) || empty( $token );
		if ( $isMissingConfig ) {
			return;
		}

		$user_id      = $comment->user_id;
		$display_name = ! empty( $user_id ) ? get_the_author_meta( 'display_name', $user_id ) : $comment->comment_author;
		$email        = ! empty( $user_id ) ? get_the_author_meta( 'user_email', $user_id ) : $comment->comment_author_email;
		$avatar_url   = get_avatar_url( $email, array( 'size' => 50 ) );
		$content      = $comment->comment_content;
		$quote_block  = "";

		if ( ! empty( $comment->comment_parent ) ) {
			$parent_comment = get_comment( $comment->comment_parent );
			if ( $parent_comment ) {
				$parent_author = str_replace( 'GitHub: ', '', $parent_comment->comment_author );
				$parent_text   = $parent_comment->comment_content;
				
				$quote_block = ">> **Replying to {$parent_author}:**\n"
					. ">> *" . str_replace( "\n", "*\n>> *", $parent_text ) . "*\n\n";
			}
		}

		$site_domain  = wp_parse_url( home_url(), PHP_URL_HOST );

		$body = "<img src=\"{$avatar_url}\" style=\"vertical-align:middle;\" align=\"right\" height=\"100\"/> "
			. "**{$display_name}** commented - via My Compass @ {$site_domain}\n\n"
			. $quote_block
			. "> " . str_replace( "\n", "\n> ", $content );

		$api_url = "https://api.github.com/repos/{$owner}/{$repo}/issues/{$github_issue_id}/comments";

		wp_remote_post( $api_url, array(
			'headers' => array(
				'Authorization' => 'Bearer ' . $token,
				'Accept'        => 'application/vnd.github.v3+json',
				'Content-Type'  => 'application/json',
				'User-Agent'    => 'Xophz-COMPASS/1.0',
			),
			'body'        => wp_json_encode( array( 'body' => $body ) ),
			'data_format' => 'body',
		) );
	}
}
