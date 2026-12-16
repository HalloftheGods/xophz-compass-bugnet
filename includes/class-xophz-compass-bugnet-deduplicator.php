<?php
/**
 * Server-side deduplication and occurrence tracking for Bug-Catching Net.
 *
 * Groups repeat runtime errors under a single canonical `compass_bug` post using a
 * normalized error fingerprint, maintaining `bug_occurrences`, `bug_first_seen`,
 * `bug_last_seen`, and `bug_occurrence_log`.
 *
 * @package    Xophz_Compass_Bugnet
 * @subpackage Xophz_Compass_Bugnet/includes
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

class Xophz_Compass_Bugnet_Deduplicator {

	const CPT_NAME = 'compass_bug';
	const MAX_LOG_ENTRIES = 50;
	const MAX_DETAIL_CHARS = 1000;
	const GH_SYNC_THROTTLE_SECONDS = 900;

	const PRIORITY_RANK = array( 'low' => 1, 'medium' => 2, 'high' => 3, 'critical' => 4 );

	const GENERIC_TITLES = array(
		'',
		'uncaught error',
		'script error',
		'script error.',
		'unknown error',
		'vue: unknown error',
		'unhandled promise: undefined',
		'unhandled promise: [object object]',
	);

	/** @var Xophz_Compass_Bugnet_CPT */
	private $cpt;

	public function __construct( Xophz_Compass_Bugnet_CPT $cpt ) {
		$this->cpt = $cpt;
	}

	/** Normalize error text so UAs, Vite hashes, query strings, line numbers, and IDs collapse cleanly. */
	public static function normalize_text( string $raw ): string {
		$stripped = function_exists( 'wp_strip_all_tags' ) ? wp_strip_all_tags( $raw ) : strip_tags( $raw );
		$decoded  = html_entity_decode( $stripped, ENT_QUOTES, 'UTF-8' );
		$no_tag   = preg_replace( '/^\[(?:auto|security)\]\s*/i', '', trim( $decoded ) );
		$lower    = strtolower( (string) $no_tag );
		$no_query = preg_replace( '/\?[^\s)]*/', '', $lower );
		$no_lines = preg_replace( '/:[0-9]+(?::[0-9]+)?\b/', '', (string) $no_query );
		$no_hash  = preg_replace( '/(?:-[a-z0-9_-]{8})\.(js|mjs|css)\b/i', '.$1', (string) $no_lines );
		$no_ids   = preg_replace( '/\b[0-9]{4,}\b/', '<id>', (string) $no_hash );
		$compact  = preg_replace( '/\s+/', ' ', (string) $no_ids );

		return trim( (string) $compact );
	}

	/** Build a canonical signature string for a bug report. */
	public static function normalize_signature( string $title, string $content = '', string $plugin = '' ): string {
		$norm_title = self::normalize_text( $title );
		if ( ! in_array( $norm_title, self::GENERIC_TITLES, true ) ) {
			return $norm_title;
		}

		$stripped_content = function_exists( 'wp_strip_all_tags' ) ? wp_strip_all_tags( $content ) : strip_tags( $content );
		$decoded_content  = html_entity_decode( $stripped_content, ENT_QUOTES, 'UTF-8' );
		$lines            = preg_split( '/\r\n|\r|\n/', $decoded_content );
		$first_line       = '';

		if ( is_array( $lines ) ) {
			foreach ( $lines as $line ) {
				$trimmed = trim( $line );
				if ( '' !== $trimmed ) {
					$first_line = $trimmed;
					break;
				}
			}
		}

		$without_origin = preg_replace( '#https?://[^/\s]+#i', '', $first_line );
		$norm_line      = self::normalize_text( (string) $without_origin );
		$norm_plugin    = strtolower( trim( $plugin ) );

		return "{$norm_title}::{$norm_line}::{$norm_plugin}";
	}

	/** Compute the 32-char SHA-256 fingerprint for a bug report. */
	public static function compute_fingerprint( string $title, string $content = '', string $plugin = '' ): string {
		return substr( hash( 'sha256', self::normalize_signature( $title, $content, $plugin ) ), 0, 32 );
	}

	/** Register Bug Net deduplication REST endpoints. */
	public function register_routes() {
		register_rest_route(
			'bugnet/v1',
			'/deduplicate',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'handle_deduplicate_existing' ),
				'permission_callback' => function () {
					return current_user_can( 'manage_options' );
				},
			)
		);
	}

	/** Intercept REST `POST /wp/v2/compass_bug` calls when an identical bug already exists. */
	public function intercept_duplicate_rest_create( $response, $handler, $request ) {
		if ( null !== $response || ! ( $request instanceof WP_REST_Request ) ) {
			return $response;
		}
		if ( 'POST' !== $request->get_method() || '/wp/v2/' . self::CPT_NAME !== $request->get_route() ) {
			return $response;
		}

		$title   = $this->extract_rest_text( $request->get_param( 'title' ) );
		$content = $this->extract_rest_text( $request->get_param( 'content' ) );
		$plugin  = sanitize_text_field( (string) $request->get_param( 'bug_plugin' ) );
		if ( '' === trim( wp_strip_all_tags( $title ) ) ) {
			return $response;
		}

		$fingerprint = self::compute_fingerprint( $title, $content, $plugin );
		$existing    = $this->find_existing_bug( $fingerprint, $title );
		if ( ! $existing ) {
			return $response;
		}

		$this->record_occurrence(
			(int) $existing->ID,
			array(
				'environment' => (string) $request->get_param( 'bug_environment' ),
				'url'         => (string) $request->get_param( 'bug_url' ),
				'plugin'      => $plugin,
				'detail'      => $content,
				'priority'    => (string) $request->get_param( 'bug_priority' ),
				'occurrences' => (int) $request->get_param( 'occurrences' ),
			)
		);

		$controller = new WP_REST_Posts_Controller( self::CPT_NAME );
		$rest_res   = $controller->prepare_item_for_response( get_post( $existing->ID ), $request );
		$data       = $rest_res->get_data();
		if ( is_array( $data ) ) {
			$data['deduplicated'] = true;
			$rest_res->set_data( $data );
		}
		$rest_res->set_status( 200 );
		$rest_res->header( 'X-Bugnet-Deduplicated', 'true' );
		return $rest_res;
	}

	/** Initialize fingerprint and occurrence tracking metadata when a new bug is created via REST. */
	public function initialize_new_bug_tracking( $post, $request, $creating ) {
		if ( ! $creating || ! ( $post instanceof WP_Post ) || self::CPT_NAME !== $post->post_type ) {
			return;
		}

		$plugin      = (string) ( $request->get_param( 'bug_plugin' ) ?? get_post_meta( $post->ID, 'bug_plugin', true ) );
		$environment = (string) ( $request->get_param( 'bug_environment' ) ?? get_post_meta( $post->ID, 'bug_environment', true ) );
		$url         = (string) ( $request->get_param( 'bug_url' ) ?? get_post_meta( $post->ID, 'bug_url', true ) );
		$count       = max( 1, (int) $request->get_param( 'occurrences' ) );
		$fingerprint = self::compute_fingerprint( $post->post_title, $post->post_content, $plugin );
		$now_iso     = gmdate( 'c' );

		update_post_meta( $post->ID, 'bug_fingerprint', $fingerprint );
		update_post_meta( $post->ID, 'bug_occurrences', $count );
		update_post_meta( $post->ID, 'bug_first_seen', $now_iso );
		update_post_meta( $post->ID, 'bug_last_seen', $now_iso );

		$entry = $this->build_log_entry(
			array(
				'timestamp'   => $now_iso,
				'environment' => $environment,
				'url'         => $url,
				'plugin'      => $plugin,
				'detail'      => $post->post_content,
				'count'       => $count,
				'reopened'    => false,
			)
		);
		$this->save_occurrence_log( $post->ID, array( $entry ) );
	}

	/** Merge existing duplicate `compass_bug` posts into canonical tickets (moving duplicates to Trash). */
	public function handle_deduplicate_existing( WP_REST_Request $request ) {
		$query = new WP_Query( array(
			'post_type'      => self::CPT_NAME,
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'ID',
			'order'          => 'ASC',
		) );

		$groups = array();
		foreach ( $query->posts as $post ) {
			$plugin      = (string) get_post_meta( $post->ID, 'bug_plugin', true );
			$fingerprint = (string) get_post_meta( $post->ID, 'bug_fingerprint', true );
			if ( '' === $fingerprint ) {
				$fingerprint = self::compute_fingerprint( $post->post_title, $post->post_content, $plugin );
				update_post_meta( $post->ID, 'bug_fingerprint', $fingerprint );
			}
			$groups[ $fingerprint ][] = $post;
		}

		$merged_groups      = 0;
		$trashed_duplicates = 0;
		foreach ( $groups as $fingerprint => $posts ) {
			if ( count( $posts ) <= 1 ) {
				continue;
			}
			$canonical = $this->select_canonical_post( $posts );
			$this->merge_duplicate_group( $canonical, $posts, $fingerprint );
			$merged_groups++;

			foreach ( $posts as $post ) {
				if ( (int) $post->ID !== (int) $canonical->ID ) {
					wp_trash_post( $post->ID );
					$trashed_duplicates++;
				}
			}
		}

		$counts         = wp_count_posts( self::CPT_NAME );
		$remaining_bugs = isset( $counts->publish ) ? (int) $counts->publish : 0;

		return new WP_REST_Response( array(
			'success'            => true,
			'merged_groups'      => $merged_groups,
			'trashed_duplicates' => $trashed_duplicates,
			'remaining_bugs'     => $remaining_bugs,
		), 200 );
	}

	/** Find an existing published bug matching a fingerprint (preferring open tickets). */
	private function find_existing_bug( string $fingerprint, string $raw_title ) {
		$fp_query = new WP_Query( array(
			'post_type'      => self::CPT_NAME,
			'post_status'    => 'publish',
			'meta_key'       => 'bug_fingerprint',
			'meta_value'     => $fingerprint,
			'posts_per_page' => 20,
			'orderby'        => 'ID',
			'order'          => 'ASC',
		) );
		if ( ! empty( $fp_query->posts ) ) {
			return $this->pick_preferred_post( $fp_query->posts );
		}

		$title_query = new WP_Query( array(
			'post_type'      => self::CPT_NAME,
			'post_status'    => 'publish',
			'title'          => $raw_title,
			'posts_per_page' => 10,
			'orderby'        => 'ID',
			'order'          => 'ASC',
		) );
		$legacy_matches = array();
		foreach ( $title_query->posts as $candidate ) {
			$plugin  = (string) get_post_meta( $candidate->ID, 'bug_plugin', true );
			$cand_fp = self::compute_fingerprint( $candidate->post_title, $candidate->post_content, $plugin );
			if ( $cand_fp === $fingerprint ) {
				update_post_meta( $candidate->ID, 'bug_fingerprint', $fingerprint );
				$legacy_matches[] = $candidate;
			}
		}
		if ( ! empty( $legacy_matches ) ) {
			return $this->pick_preferred_post( $legacy_matches );
		}

		$untagged_query = new WP_Query( array(
			'post_type'      => self::CPT_NAME,
			'post_status'    => 'publish',
			'posts_per_page' => 50,
			'orderby'        => 'ID',
			'order'          => 'ASC',
			'meta_query'     => array( array( 'key' => 'bug_fingerprint', 'compare' => 'NOT EXISTS' ) ),
		) );
		$untagged_matches = array();
		foreach ( $untagged_query->posts as $candidate ) {
			$plugin  = (string) get_post_meta( $candidate->ID, 'bug_plugin', true );
			$cand_fp = self::compute_fingerprint( $candidate->post_title, $candidate->post_content, $plugin );
			update_post_meta( $candidate->ID, 'bug_fingerprint', $cand_fp );
			if ( $cand_fp === $fingerprint ) {
				$untagged_matches[] = $candidate;
			}
		}

		return ! empty( $untagged_matches ) ? $this->pick_preferred_post( $untagged_matches ) : null;
	}

	private function pick_preferred_post( array $posts ): WP_Post {
		foreach ( $posts as $post ) {
			$status = get_post_meta( $post->ID, 'bug_status', true ) ?: 'new';
			if ( in_array( $status, array( 'new', 'in-progress' ), true ) ) {
				return $post;
			}
		}
		return $posts[0];
	}

	private function record_occurrence( int $post_id, array $incoming ): void {
		$delta   = max( 1, (int) ( $incoming['occurrences'] ?? 1 ) );
		$current = max( 1, (int) get_post_meta( $post_id, 'bug_occurrences', true ) );
		$now_iso = gmdate( 'c' );

		update_post_meta( $post_id, 'bug_occurrences', $current + $delta );
		if ( '' === (string) get_post_meta( $post_id, 'bug_first_seen', true ) ) {
			update_post_meta( $post_id, 'bug_first_seen', get_post_time( 'c', true, $post_id ) ?: $now_iso );
		}
		update_post_meta( $post_id, 'bug_last_seen', $now_iso );
		$this->maybe_escalate_priority( $post_id, (string) ( $incoming['priority'] ?? '' ) );

		$current_status = (string) ( get_post_meta( $post_id, 'bug_status', true ) ?: 'new' );
		$reopened       = false;
		if ( 'resolved' === $current_status ) {
			update_post_meta( $post_id, 'bug_status', 'new' );
			$reopened = true;
		}

		if ( '' === (string) get_post_meta( $post_id, 'bug_environment', true ) && ! empty( $incoming['environment'] ) ) {
			update_post_meta( $post_id, 'bug_environment', sanitize_text_field( (string) $incoming['environment'] ) );
		}
		if ( '' === (string) get_post_meta( $post_id, 'bug_url', true ) && ! empty( $incoming['url'] ) ) {
			update_post_meta( $post_id, 'bug_url', esc_url_raw( (string) $incoming['url'] ) );
		}

		$log = self::read_occurrence_log( $post_id );
		array_unshift(
			$log,
			$this->build_log_entry(
				array(
					'timestamp'   => $now_iso,
					'environment' => (string) ( $incoming['environment'] ?? '' ),
					'url'         => (string) ( $incoming['url'] ?? '' ),
					'plugin'      => (string) ( $incoming['plugin'] ?? '' ),
					'detail'      => (string) ( $incoming['detail'] ?? '' ),
					'count'       => $delta,
					'reopened'    => $reopened,
				)
			)
		);
		$this->save_occurrence_log( $post_id, $log );

		if ( ! empty( get_post_meta( $post_id, 'bug_github_issue_id', true ) ) ) {
			$throttle_key = 'bugnet_gh_sync_throttle_' . $post_id;
			if ( ! get_transient( $throttle_key ) ) {
				set_transient( $throttle_key, 1, self::GH_SYNC_THROTTLE_SECONDS );
				$this->cpt->do_github_sync( $post_id );
			}
		}
	}

	private function select_canonical_post( array $posts ): WP_Post {
		foreach ( $posts as $post ) {
			if ( ! empty( get_post_meta( $post->ID, 'bug_github_issue_id', true ) ) ) {
				return $post;
			}
		}
		return $posts[0];
	}

	private function merge_duplicate_group( WP_Post $canonical, array $posts, string $fingerprint ): void {
		$total_occurrences = 0;
		$earliest_ts       = null;
		$latest_ts         = null;
		$merged_entries    = array();
		$seen_keys         = array();

		foreach ( $posts as $post ) {
			$post_count         = max( 1, (int) get_post_meta( $post->ID, 'bug_occurrences', true ) );
			$total_occurrences += $post_count;
			$fallback           = get_post_time( 'c', true, $post->ID ) ?: gmdate( 'c' );
			$first_candidate    = (string) ( get_post_meta( $post->ID, 'bug_first_seen', true ) ?: $fallback );
			$last_candidate     = (string) ( get_post_meta( $post->ID, 'bug_last_seen', true ) ?: $fallback );

			if ( null === $earliest_ts || strtotime( $first_candidate ) < strtotime( $earliest_ts ) ) {
				$earliest_ts = $first_candidate;
			}
			if ( null === $latest_ts || strtotime( $last_candidate ) > strtotime( $latest_ts ) ) {
				$latest_ts = $last_candidate;
			}
			$this->maybe_escalate_priority( (int) $canonical->ID, (string) get_post_meta( $post->ID, 'bug_priority', true ) );

			$post_log = self::read_occurrence_log( (int) $post->ID );
			if ( empty( $post_log ) ) {
				$post_log = array(
					$this->build_log_entry( array(
						'timestamp'   => $fallback,
						'environment' => (string) get_post_meta( $post->ID, 'bug_environment', true ),
						'url'         => (string) get_post_meta( $post->ID, 'bug_url', true ),
						'plugin'      => (string) get_post_meta( $post->ID, 'bug_plugin', true ),
						'detail'      => $post->post_content,
						'count'       => $post_count,
						'user_id'     => (int) $post->post_author,
						'reopened'    => false,
					) ),
				);
			}

			foreach ( $post_log as $entry ) {
				$dedup_key = ( $entry['timestamp'] ?? '' ) . '|' . ( $entry['environment'] ?? '' ) . '|' . ( $entry['url'] ?? '' );
				if ( isset( $seen_keys[ $dedup_key ] ) ) {
					continue;
				}
				$seen_keys[ $dedup_key ] = true;
				$merged_entries[]        = $entry;
			}

			if ( (int) $post->ID !== (int) $canonical->ID ) {
				foreach ( get_comments( array( 'post_id' => $post->ID ) ) as $comment ) {
					wp_update_comment( array( 'comment_ID' => (int) $comment->comment_ID, 'comment_post_ID' => (int) $canonical->ID ) );
				}
			}
		}

		usort( $merged_entries, function ( $a, $b ) {
			return strtotime( (string) ( $b['timestamp'] ?? '' ) ) <=> strtotime( (string) ( $a['timestamp'] ?? '' ) );
		} );

		update_post_meta( $canonical->ID, 'bug_fingerprint', $fingerprint );
		update_post_meta( $canonical->ID, 'bug_occurrences', $total_occurrences );
		update_post_meta( $canonical->ID, 'bug_first_seen', $earliest_ts ?: gmdate( 'c' ) );
		update_post_meta( $canonical->ID, 'bug_last_seen', $latest_ts ?: gmdate( 'c' ) );
		$this->save_occurrence_log( (int) $canonical->ID, $merged_entries );
	}

	private function maybe_escalate_priority( int $post_id, string $incoming_priority ): void {
		$incoming_key = strtolower( trim( $incoming_priority ) );
		if ( ! isset( self::PRIORITY_RANK[ $incoming_key ] ) ) {
			return;
		}
		$stored_key  = strtolower( trim( (string) ( get_post_meta( $post_id, 'bug_priority', true ) ?: 'medium' ) ) );
		$stored_rank = self::PRIORITY_RANK[ $stored_key ] ?? 2;
		if ( self::PRIORITY_RANK[ $incoming_key ] > $stored_rank ) {
			update_post_meta( $post_id, 'bug_priority', $incoming_key );
		}
	}

	private function build_log_entry( array $raw ): array {
		$detail_clean = trim( html_entity_decode( wp_strip_all_tags( (string) ( $raw['detail'] ?? '' ) ), ENT_QUOTES, 'UTF-8' ) );
		if ( strlen( $detail_clean ) > self::MAX_DETAIL_CHARS ) {
			$detail_clean = substr( $detail_clean, 0, self::MAX_DETAIL_CHARS ) . '...';
		}

		return array(
			'timestamp'   => (string) ( $raw['timestamp'] ?? gmdate( 'c' ) ),
			'environment' => sanitize_text_field( (string) ( $raw['environment'] ?? '' ) ),
			'url'         => esc_url_raw( (string) ( $raw['url'] ?? '' ) ),
			'plugin'      => sanitize_text_field( (string) ( $raw['plugin'] ?? '' ) ),
			'detail'      => $detail_clean,
			'count'       => max( 1, (int) ( $raw['count'] ?? 1 ) ),
			'user_id'     => isset( $raw['user_id'] ) ? (int) $raw['user_id'] : get_current_user_id(),
			'reopened'    => ! empty( $raw['reopened'] ),
		);
	}

	public static function read_occurrence_log( int $post_id ): array {
		$raw = get_post_meta( $post_id, 'bug_occurrence_log', true );
		if ( is_array( $raw ) ) {
			return $raw;
		}
		if ( ! is_string( $raw ) || '' === trim( $raw ) ) {
			return array();
		}
		$decoded = json_decode( $raw, true );
		return is_array( $decoded ) ? $decoded : array();
	}

	private function save_occurrence_log( int $post_id, array $entries ): void {
		$capped = array_slice( array_values( $entries ), 0, self::MAX_LOG_ENTRIES );
		update_post_meta( $post_id, 'bug_occurrence_log', wp_slash( wp_json_encode( $capped ) ) );
	}

	private function extract_rest_text( $value ): string {
		if ( is_array( $value ) ) {
			return (string) ( $value['raw'] ?? ( $value['rendered'] ?? '' ) );
		}
		return is_scalar( $value ) ? (string) $value : '';
	}
}
